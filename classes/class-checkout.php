<?php

/**
 * Set namespace.
 */
namespace Nvm\Timologio;

/**
 * Prevent direct access to the file.
 */
if ( ! defined( 'ABSPATH' ) ) {
	die( 'We\'re sorry, but you cannot directly access this file.' );
}

/**
 * Manages WooCommerce checkout customization for Greek invoices and receipts.
 *
 * This class handles the display, validation, and storage of additional
 * checkout fields required for Greek tax documentation (Timologio/Apodeixi).
 * Supports both classic and block-based WooCommerce checkout experiences.
 *
 * @package Nvm\Timologio
 * @since 1.0.0
 */
class Checkout {

	// Constants
	const FIELD_TYPE_ORDER = 'type_of_order';
	const TYPE_TIMOLOGIO   = 'timologio';
	const TYPE_APODEIXI    = 'apodeixi';

	/**
	 * Required fields for timologio (invoice) form.
	 *
	 * @var array
	 */
	private $required_timologio_fields;

	/**
	 * Required fields for timologio (invoice) form.
	 *
	 * @var array
	 */
	private $required_timologio_keys;

	private $tax_offices;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->required_timologio_fields = array(
			'billing_vat'      => __( 'ΑΦΜ', 'nevma' ),
			'billing_irs_id'   => __( 'ΔΟΥ', 'nevma' ),
			'billing_company'  => __( 'Επωνυμία εταιρίας', 'nevma' ),
			'billing_activity' => __( 'Δραστηριότητα', 'nevma' ),
		);

		$this->required_timologio_keys = array(
			'billing_vat',
			'billing_irs_id',
			'billing_company',
			'billing_activity',
		);

		$this->load_tax_offices();
		$this->register_hooks();
	}

	/**
	 * Load tax offices from JSON file.
	 */
	private function load_tax_offices() {
		$file_path = \Nvm\Timologio::$plugin_dir . 'data/tax-offices.json';
		if ( file_exists( $file_path ) ) {
			$json_data         = file_get_contents( $file_path );
			$this->tax_offices = json_decode( $json_data, true );
			// Sort alphabetically by name while preserving keys.
			asort( $this->tax_offices, SORT_LOCALE_STRING );
		} else {
			$this->tax_offices = array();
		}
	}

	/**
	 * Register hooks and filters.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'order_show_timologio_fields' ) );
		add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'save_timologio_data' ) );

		add_filter( 'woocommerce_checkout_fields', array( $this, 'customize_checkout_fields' ) );
		add_action( 'woocommerce_checkout_process', array( $this, 'validate_timologio_fields' ) );
		add_filter( 'woocommerce_form_field', array( $this, 'customize_form_field' ), 10, 4 );

		add_action( 'woocommerce_init', array( $this, 'block_checkout' ) );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'save_block_checkout_fields' ), 10, 2 );
		add_filter( 'woocommerce_store_api_checkout_validate_fields', array( $this, 'validate_block_checkout_fields' ), 10, 3 );
		add_action( 'woocommerce_blocks_enqueue_checkout_block_scripts_after', array( $this, 'enqueue_block_interactivity' ) );
	}


	/**
	 * Enqueues interactivity script for block-based checkout.
	 *
	 * This hook fires when WooCommerce blocks checkout is rendering.
	 * Enqueues the WordPress Interactivity API script for handling
	 * dynamic field interactions on the checkout page.
	 *
	 * @return void
	 */
	public function enqueue_block_interactivity() {
		// Use simple fallback script without Interactivity API dependency
		// This ensures compatibility across all WordPress versions
		wp_enqueue_script(
			'nvm-checkout-fallback',
			\Nvm\Timologio::$plugin_url . 'js/nvm-checkout-fallback.js',
			array(),
			\Nvm\Timologio::$plugin_version,
			true
		);

		// Localize script for AJAX
		wp_localize_script(
			'nvm-checkout-fallback',
			'nvmCheckoutData',
			array(
				'ajax_url'    => admin_url( 'admin-ajax.php' ),
				'ajax_nonce'  => wp_create_nonce( 'nvm_secure_nonce' ),
				'tax_offices' => $this->tax_offices,
			)
		);
	}

	/**
	 * Customize checkout fields.
	 *
	 * @param array $fields The existing fields.
	 *
	 * @return array
	 */
	public function customize_checkout_fields( $fields ) {
		// Get the selected value for the tax_type field.
		$chosen = WC()->session->get( 'tax_type' );
		$chosen = empty( $chosen ) ? WC()->checkout->get_value( 'tax_type' ) : $chosen;
		$chosen = empty( $chosen ) ? self::TYPE_APODEIXI : $chosen;

		// Add the custom radio field directly to the billing section.
		$fields['billing'][ self::FIELD_TYPE_ORDER ] = array(
			'type'     => 'radio',
			'class'    => array( 'form-row-wide', self::FIELD_TYPE_ORDER ),
			'options'  => array(
				self::TYPE_APODEIXI  => __( 'Απόδειξη', 'nevma' ),
				self::TYPE_TIMOLOGIO => __( 'Τιμολόγιο', 'nevma' ),
			),
			'default'  => $chosen,
			'priority' => 27, // Ensure it appears after "Last Name".
		);

		// Define default values for Timologio fields.
		$billing_defaults = array(
			'billing_vat'      => WC()->checkout->get_value( 'billing_vat' ),
			'billing_irs_id'   => WC()->checkout->get_value( 'billing_irs_id' ),
			'billing_company'  => WC()->checkout->get_value( 'billing_company' ),
			'billing_activity' => WC()->checkout->get_value( 'billing_activity' ),
		);

		// Prepare tax office options for dropdown.
		$tax_office_options = array( '' => __( 'Επιλέξτε ΔΟΥ', 'nevma' ) );
		if ( ! empty( $this->tax_offices ) ) {
			foreach ( $this->tax_offices as $id => $name ) {
				$tax_office_options[ $id ] = $name;
			}
		}

		// Add additional fields for Timologio (invoice).
		$timologia_fields = array(
			'billing_vat'      => $this->get_field_config(
				__( 'ΑΦΜ', 'nevma' ),
				array( 'form-row-wide' ),
				28,
				$billing_defaults['billing_vat'],
				__( 'Αριθμός Φορολογικού Μητρώου (VAT number)', 'nevma' )
			),
			'billing_company'  => $this->get_field_config(
				__( 'Επωνυμία Εταιρίας', 'nevma' ),
				array( 'form-row-wide' ),
				29,
				$billing_defaults['billing_company']
			),
			'billing_activity' => $this->get_field_config(
				__( 'Δραστηριότητα', 'nevma' ),
				array( 'form-row-wide' ),
				30,
				$billing_defaults['billing_activity']
			),
			'billing_irs_id'   => array(
				'label'    => __( 'ΔΟΥ', 'nevma' ),
				'required' => false,
				'type'     => 'select',
				'class'    => array( 'form-row-wide', 'form-row', 'timologio' ),
				'options'  => $tax_office_options,
				'priority' => 31,
				'default'  => $billing_defaults['billing_irs_id'],
			),
		);

		// Merge custom fields with existing billing fields, preserving order.
		$fields['billing'] = array_merge( $fields['billing'], $timologia_fields );

		return $fields;
	}

	// Remove the Optional note and show it with a star
	public function customize_form_field( $field, $key, $args, $value ) {

		$keys = $this->required_timologio_keys;

		if ( in_array( $key, $keys, true ) ) {

			$field = preg_replace( '/<span class="optional">.*?<\/span>/', '', $field );

			$field = preg_replace(
				'/<label(.*?)>(.*?)<\/label>/',
				'<label$1>$2 <abbr class="required" title="required">*</abbr></label>',
				$field
			);
		}
		return $field;
	}


	/**
	 * Get field configuration for billing fields.
	 *
	 * @param string $label     The field label.
	 * @param array  $css_class Additional CSS classes for the field.
	 * @param int    $priority  The field priority.
	 * @param mixed  $default   The default value for the field.
	 *
	 * @return array
	 */
	private function get_field_config( $label, $css_class = array(), $priority = 28, $default = '', $description = '' ) {
		$pre_class = array( 'form-row', 'timologio' );

		if ( ! empty( $css_class ) ) {
			$pre_class = array_merge( $css_class, $pre_class );
		}

		$config = array(
			'label'    => $label,
			'required' => false,
			'type'     => 'text',
			'class'    => $pre_class,
			'priority' => $priority,
			'default'  => $default,
		);

		if ( ! empty( $description ) ) {
			$config['description'] = $description;
		}

		return $config;
	}

	/**
	 * Validate required fields for timologio.
	 *
	 * @return void
	 */
	public function validate_timologio_fields() {
		if ( isset( $_POST[ self::FIELD_TYPE_ORDER ] ) && self::TYPE_TIMOLOGIO === $_POST[ self::FIELD_TYPE_ORDER ] ) {
			foreach ( $this->required_timologio_fields as $field => $label ) {
				if ( empty( $_POST[ $field ] ) ) {
					wc_add_notice( sprintf( __( 'Please fill in the %s field.', 'nevma' ), esc_html( $label ) ), 'error' );
				}
			}
		}
	}

	/**
	 * Save timologio data to the order and the user profile.
	 *
	 * @param int $order_id The order ID.
	 *
	 * @return void
	 */
	public function save_timologio_data( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( $order ) {
			$user_id        = $order->get_user_id();
			$fields_to_save = $this->required_timologio_keys;

			foreach ( $fields_to_save as $post_key ) {
				if ( isset( $_POST[ $post_key ] ) ) {
					$sanitized_value = sanitize_text_field( wp_unslash( $_POST[ $post_key ] ) );

					// Save to order meta.
					$order->update_meta_data( $post_key, $sanitized_value );

					// Save to user meta if user is logged in.
					if ( $user_id ) {
						update_user_meta( $user_id, $post_key, $sanitized_value );
					}
				}
			}

			$order->save();
		}
	}


	/**
	 * Show timologio fields in the admin order view.
	 *
	 * @param \WC_Order $order The order object.
	 *
	 * @return void
	 */
	public function order_show_timologio_fields( $order ) {
		$fields_to_display = $this->required_timologio_fields;

		foreach ( $fields_to_display as $meta_key => $label ) {
			$value = $order->get_meta( $meta_key );

			if ( ! empty( $value ) ) {
				// For billing_irs_id, show the tax office name instead of the ID.
				if ( 'billing_irs_id' === $meta_key && isset( $this->tax_offices[ $value ] ) ) {
					$value = $this->tax_offices[ $value ] . ' (' . $value . ')';
				}
				printf( '<p><strong>%s:</strong> %s</p>', esc_html( $label ), esc_html( $value ) );
			}
		}
	}

	/**
	 * Show timologio fields in the admin order view.
	 *
	 * @param \WC_Order $order The order object.
	 *
	 * @return void
	 */
	public function user_show_timologio_fields( $order ) {
		// Fields to display for the order.
		$fields_to_display = $this->required_timologio_fields;

		foreach ( $fields_to_display as $meta_key => $label ) {
			$value = $order->get_meta( $meta_key );

			if ( ! empty( $value ) ) {
				// For billing_irs_id, show the tax office name instead of the ID.
				if ( 'billing_irs_id' === $meta_key && isset( $this->tax_offices[ $value ] ) ) {
					$value = $this->tax_offices[ $value ] . ' (' . $value . ')';
				}
				printf( '<p><strong>%s:</strong> %s</p>', esc_html( $label ), esc_html( $value ) );
			}
		}

		// Fetch and display user-specific timologio fields.
		$user_id = $order->get_user_id();
		if ( $user_id ) {
			echo '<h4>' . esc_html__( 'User Timologio Fields', 'nevma' ) . '</h4>';

			foreach ( $fields_to_display as $meta_key => $label ) {
				$user_value = get_user_meta( $user_id, $meta_key, true );

				if ( ! empty( $user_value ) ) {
					// For billing_irs_id, show the tax office name instead of the ID.
					if ( 'billing_irs_id' === $meta_key && isset( $this->tax_offices[ $user_value ] ) ) {
						$user_value = $this->tax_offices[ $user_value ] . ' (' . $user_value . ')';
					}
					printf( '<p><strong>%s:</strong> %s</p>', esc_html( $label ), esc_html( $user_value ) );
				}
			}
		}
	}

	/**
	 * Validate block checkout fields.
	 *
	 * @param \WP_Error      $errors  The errors object.
	 * @param \WP_REST_Request $request The request object.
	 * @return \WP_Error The errors object.
	 */
	public function validate_block_checkout_fields( $errors, $request ) {
		$extensions = $request->get_param( 'extensions' );

		if ( ! empty( $extensions['nvm/invoice_or_timologio'] ) ) {
			$required_fields = array(
				'nvm/billing_vat'      => __( 'ΑΦΜ', 'nevma' ),
				'nvm/billing_irs_id'   => __( 'ΔΟΥ', 'nevma' ),
				'nvm/billing_company'  => __( 'Επωνυμία εταιρίας', 'nevma' ),
				'nvm/billing_activity' => __( 'Δραστηριότητα', 'nevma' ),
			);

			foreach ( $required_fields as $field_key => $field_label ) {
				if ( empty( $extensions[ $field_key ] ) ) {
					$errors->add(
						'required_' . $field_key,
						sprintf( __( 'Please fill in the %s field.', 'nevma' ), esc_html( $field_label ) )
					);
				}
			}
		}

		return $errors;
	}

	/**
	 * Save block checkout fields to order meta.
	 *
	 * @param \WC_Order        $order   The order object.
	 * @param \WP_REST_Request $request The request object.
	 * @return void
	 */
	public function save_block_checkout_fields( $order, $request ) {
		$data = $request->get_param( 'extensions' );

		if ( empty( $data ) ) {
			return;
		}

		// Save invoice or receipt type
		if ( isset( $data['nvm/invoice_or_timologio'] ) ) {
			$order->update_meta_data( 'invoice_or_timologio', $data['nvm/invoice_or_timologio'] ? 'timologio' : 'apodeixi' );
		}

		// Save timologio fields
		$fields_to_save = array(
			'nvm/billing_vat'      => 'billing_vat',
			'nvm/billing_irs_id'   => 'billing_irs_id',
			'nvm/billing_company'  => 'billing_company',
			'nvm/billing_activity' => 'billing_activity',
		);

		foreach ( $fields_to_save as $field_key => $meta_key ) {
			if ( isset( $data[ $field_key ] ) && ! empty( $data[ $field_key ] ) ) {
				$order->update_meta_data( $meta_key, sanitize_text_field( $data[ $field_key ] ) );

				// Save to user meta if user is logged in
				$user_id = $order->get_user_id();
				if ( $user_id ) {
					update_user_meta( $user_id, $meta_key, sanitize_text_field( $data[ $field_key ] ) );
				}
			}
		}

		$order->save();
	}

	public function block_checkout() {

		woocommerce_register_additional_checkout_field(
			array(
				'id'            => 'nvm/invoice_or_timologio',
				'label'         => __( 'Απόδειξη ή Τιμολόγιο', 'nevma' ),
				'location'      => 'contact',
				'type'          => 'checkbox',
				'optionalLabel' => __( 'Απόδειξη ή Τιμολόγιο', 'nevma' ),
				'attributes'    => array(
					'data-nvm' => 'nvm-checkbox',
				),
			)
		);

		woocommerce_register_additional_checkout_field(
			array(
				'id'            => 'nvm/billing_vat',
				'label'         => __( 'ΑΦΜ (Αρ. Φορολογικού Μητρώου)', 'nevma' ),
				'helpText'      => __( 'Αριθμός Φορολογικού Μητρώου (VAT number)', 'nevma' ),
				'location'      => 'contact',
				'type'          => 'text',
				'optionalLabel' => __( 'ΑΦΜ', 'nevma' ),
				'attributes'    => array(
					'data-nvm' => 'timologio',
				),
				'show_in_order' => true,
			)
		);

		woocommerce_register_additional_checkout_field(
			array(
				'id'            => 'nvm/billing_company',
				'label'         => __( 'Επωνυμία εταιρίας', 'nevma' ),
				'location'      => 'contact',
				'type'          => 'text',
				'optionalLabel' => __( 'Επωνυμία εταιρίας', 'nevma' ),
				'attributes'    => array(
					'data-nvm' => 'timologio',
				),
				'show_in_order' => true,
			)
		);

		woocommerce_register_additional_checkout_field(
			array(
				'id'            => 'nvm/billing_activity',
				'label'         => __( 'Δραστηριότητα', 'nevma' ),
				'location'      => 'contact',
				'type'          => 'text',
				'optionalLabel' => __( 'Δραστηριότητα', 'nevma' ),
				'attributes'    => array(
					'data-nvm' => 'timologio',
				),
				'show_in_order' => true,
			)
		);

		// Prepare tax office options for block checkout.
		$tax_office_options = array();
		if ( ! empty( $this->tax_offices ) ) {
			foreach ( $this->tax_offices as $id => $name ) {
				$tax_office_options[] = array(
					'value' => $id,
					'label' => $name,
				);
			}
		}

		woocommerce_register_additional_checkout_field(
			array(
				'id'            => 'nvm/billing_irs_id',
				'label'         => __( 'ΔΟΥ', 'nevma' ),
				'location'      => 'contact',
				'type'          => 'select',
				'options'       => $tax_office_options,
				'optionalLabel' => __( 'ΔΟΥ', 'nevma' ),
				'attributes'    => array(
					'data-nvm' => 'timologio',
				),
				'show_in_order' => true,
			)
		);
	}
}

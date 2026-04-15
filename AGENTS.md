# AGENTS.md

## Project Overview

WooCommerce Plugin for Timologio is a Greek tax compliance plugin that extends WooCommerce checkout to support "Timologio" (invoice) or "Apodeixi" (receipt) selection. It validates VAT numbers against AADE (Greek Tax Authority) and VIES (EU VAT) services and auto-fills company information.

**Requirements:** WooCommerce 4.0+, PHP with SOAP extension (for VIES)
**Version:** 1.1.2 (defined in `package.json`)

---

## Architecture

### Directory Structure

```
nvm-timologio/
├── nvm-timologio.php          # Main plugin entry point
├── classes/                   # PHP classes (core functionality)
│   ├── class-checkout.php    # Checkout customization
│   ├── class-aade.php        # Greek VAT validation
│   ├── class-vies.php        # EU VAT validation
│   └── class-settings.php    # Admin settings page
├── js/                       # JavaScript files
│   ├── timologio.js          # Classic checkout interactivity
│   ├── nvm-checkout-fallback.js  # Block checkout fallback
│   ├── block-vat-validation.js
│   └── nvm-checkout-interactivity.js
├── css/
│   └── style.css             # Plugin styles
├── prefixed/vendor/          # Composer dependencies (prefixed namespaces)
├── tests/                    # PHPUnit tests
│   ├── bootstrap.php
│   └── Unit/
├── build/                    # Build output directory
└── package.json              # NPM configuration
```

### Namespace & Autoloading

- **Main namespace:** `Nvm\Timologio`
- **Custom autoloader** in `nvm-timologio.php` maps `Nvm\Timologio\ClassName` to `classes/class-classname.php`
- Dependencies in `prefixed/vendor/` have namespaces prefixed to avoid conflicts

### Core Classes

| Class | File | Purpose |
|-------|------|---------|
| `Timologio` | `nvm-timologio.php` | Main plugin class, handles initialization, hooks, autoloading |
| `Checkout` | `classes/class-checkout.php` | Adds invoice/receipt radio fields, timologio fields to checkout. Handles both classic and block-based checkout |
| `Aade` | `classes/class-aade.php` | SOAP integration with Greek AADE API for VAT validation. AJAX handler: `fetch_vat_details` |
| `Vies` | `classes/class-vies.php` | SOAP integration with EU VIES API for non-Greek EU VAT validation. AJAX handler: `nvm_fetch_vat_details` |
| `Settings` | `classes/class-settings.php` | Adds "Nevma Settings" tab under WooCommerce settings for AADE/VIES credentials |

---

## Coding Conventions

### PHP

1. **Follow WordPress Coding Standards (WPCS)**
   - Run PHPCodeSniffer with WooCommerce rules before commits
   - Use `npm run php:lint` to check
   - Use `npm run php:fix` to auto-fix

2. **Namespace Convention**
   - Use `namespace Nvm\Timologio;` for all classes
   - File header must include `@package Nvm\Timologio` in docblock

3. **Class Structure**
   ```php
   <?php
   namespace Nvm\Timologio;

   if ( ! defined( 'ABSPATH' ) ) {
       die( 'We\'re sorry, but you cannot directly access this file.' );
   }

   /**
    * Class description.
    *
    * @package Nvm\Timologio
    * @since 1.0.0
    */
   class ClassName {
       // Constants first
       const CONSTANT_NAME = 'value';

       // Properties
       private $property_name;

       // Constructor
       public function __construct() {
           $this->register_hooks();
       }

       // Hooks
       public function register_hooks() {
           add_action( 'hook_name', array( $this, 'method_name' ) );
       }

       // Public methods
       public function public_method() {}

       // Private methods
       private function private_method() {}
   }
   ```

4. **Security**
   - Always sanitize input: `sanitize_text_field()`, `sanitize_email()`, etc.
   - Always escape output: `esc_html()`, `esc_attr()`, `esc_url()`, etc.
   - Use `wp_create_nonce()` and `check_ajax_referer()` for AJAX

5. **WordPress Integration**
   - Use `WC()` helper for WooCommerce functions
   - Use `$order->update_meta_data()` for order meta (supports HPOS)
   - Use `$order->get_meta()` for retrieving meta

### JavaScript

1. **ESLint Configuration**
   - Uses `@woocommerce/eslint-plugin` and `@wordpress/eslint-plugin`
   - Run `npm run js:lint` to check
   - Run `npm run js:fix` to auto-fix

2. **Variable Naming**
   - Use camelCase: `invoiceCheckbox`, `toggleFields`
   - Use `const` by default, `let` when reassignment needed

3. **DOM Manipulation**
   - Use vanilla JavaScript (no jQuery unless required for compatibility)
   - Use `addEventListener` for events
   - Use `MutationObserver` for dynamic content (block checkout)

### CSS

1. **Stylelint Configuration**
   - Uses `@wordpress/stylelint-config`
   - Run `npm run css:lint` to check
   - Run `npm run css:fix` to auto-fix

2. **Class Naming**
   - Prefix classes with `nvm-` or `timologio-` to avoid conflicts

---

## Development Commands

### NPM Scripts

```bash
# Linting
npm run php:lint     # Check PHP code style
npm run js:lint      # Check JavaScript code style
npm run css:lint     # Check CSS code style
npm run lint         # Run all linters

# Fixing
npm run php:fix      # Auto-fix PHP code style
npm run js:fix       # Auto-fix JavaScript code style
npm run css:fix      # Auto-fix CSS code style
npm run fix          # Auto-fix all

# Building
npm run copy         # Copy vendor and run Grunt copy
npm run build        # Full build (optimize autoloader + Grunt)
npm run watch        # Watch for file changes
```

### Composer Commands

```bash
# Run from project root
composer dumpautoload -o --no-dev  # Regenerate autoloader
```

---

## Key Flows

### Classic Checkout Flow

1. User selects "Τιμολόγιο" (invoice) radio button
2. JavaScript (`timologio.js`) shows timologio fields
3. User enters VAT number and loses focus
4. AJAX call to `fetch_vat_details` action
5. Backend detects VAT type (Greek 9-digit → AADE, EU prefix → VIES)
6. SOAP request to AADE/VIES API
7. Results cached as transients (1 hour)
8. Response auto-fills: company name, activity, address, tax office (DOY)

### Block Checkout Flow

1. User checks "Απόδειξη ή Τιμολόγιο" checkbox
2. JavaScript (`nvm-checkout-fallback.js`) shows timologio fields
3. VAT validation uses `nvm_fetch_vat_details` AJAX action
4. Uses `setReactValue()` helper for React-compatible field filling

### AJAX Security

- All AJAX endpoints use `wp_create_nonce('nvm_secure_nonce')`
- Verify with `check_ajax_referer('nvm_secure_nonce', 'security')`

---

## Settings Options

| Option Key | Type | Description |
|------------|------|-------------|
| `timologio_source` | select | Validation service: 'none' \| 'vies' \| 'aade' |
| `timologio_aade_user` | text | AADE API username |
| `timologio_aade_pass` | text | AADE API password |
| `timologio_vies_user` | text | VIES API username |

---

## Order Meta Keys

Saved to both order and user meta:

- `billing_vat` - VAT number (ΑΦΜ)
- `billing_irs` - Tax office/IRS (ΔΟΥ)
- `billing_company` - Company name (Επωνυμία)
- `billing_activity` - Business activity (Δραστηριότητα)
- `invoice_or_timologio` - 'timologio' or 'apodeixi' (block checkout only)

---

## Block Checkout Integration

Uses WooCommerce's `woocommerce_register_additional_checkout_field()` API:

```php
woocommerce_register_additional_checkout_field(
    array(
        'id'         => 'nvm/invoice_or_timologio',
        'label'      => __( 'Απόδειξη ή Τιμολόγιο', 'nevma' ),
        'location'   => 'contact',
        'type'       => 'checkbox',
        'attributes' => array(
            'data-nvm' => 'nvm-checkbox',
        ),
    )
);
```

**Data attributes for JS targeting:**
- `data-nvm="nvm-checkbox"` - Invoice/receipt toggle
- `data-nvm="timologio"` - Conditionally shown invoice fields
- `data-nvm="nvm-first-row"` / `data-nvm="nvm-last-row"` - Layout hints

---

## Testing

### PHPUnit Tests

- Location: `tests/Unit/`
- Bootstrap: `tests/bootstrap.php`
- Run: `composer test` or directly via PHPUnit

### Test Naming

- Test files: `Test.php` (e.g., `AadeTest.php`)
- Test class: `Test_ClassName`
- Test method: `test_method_name`

---

## Build Process

### Grunt Tasks

- `grunt copy:all` - Copy files to build directory
- `grunt watch:all` - Watch for changes

### Vendor Prefixing

Dependencies in `prefixed/vendor/` have their namespaces prefixed with `Humbug` to avoid conflicts with other plugins using the same libraries.

---

## Common Tasks

### Adding a New Class

1. Create file: `classes/class-newclass.php`
2. Add namespace: `namespace Nvm\Timologio;`
3. Add docblock with `@package Nvm\Timologio`
4. Add ABSPATH check at top
5. Instantiate in `nvm-timologio.php` or via existing class

### Adding AJAX Endpoint

1. Register hook: `add_action( 'wp_ajax_your_action', callback )`
2. Add nonce verification
3. Sanitize input
4. Return JSON: `wp_send_json_success()` or `wp_send_json_error()`
5. Add frontend AJAX call

### Adding Checkout Field (Classic)

1. Use `woocommerce_checkout_fields` filter in `Checkout` class
2. Add field to `$fields['billing']` array
3. Add validation in `validate_timologio_fields()`
4. Add saving in `save_timologio_data()`

### Adding Checkout Field (Block)

1. Use `woocommerce_init` hook with `woocommerce_register_additional_checkout_field()`
2. Add `data-nvm` attributes for JS targeting
3. Validate in `woocommerce_store_api_validate_add_to_cart`
4. Save in `woocommerce_store_api_checkout_update_order_from_request`

---

## References

- [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/)
- [WooCommerce Code Standards](https://github.com/woocommerce/woocommerce-coding-standards)
- [WooCommerce Blocks Documentation](https://github.com/woocommerce/woocommerce-blocks)
- [WordPress AJAX Documentation](https://developer.wordpress.org/plugins/javascript/ajax/)
- [AADE API Documentation](https://www.aade.gr/) (Greek Tax Authority)
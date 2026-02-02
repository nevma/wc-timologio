document.addEventListener('DOMContentLoaded', function () {
	// Select all radio buttons with the name 'type_of_order'
	const orderTypeRadios = document.querySelectorAll(
		'input[name="type_of_order"]'
	);

	// Function to update the display of .timologio elements
	function updateDisplay() {
		// Get the selected radio button
		const selectedRadio = document.querySelector(
			'input[name="type_of_order"]:checked'
		);

		// Check if a radio button is selected
		if (selectedRadio) {
			const selectedValue = selectedRadio.value;

			// Show or hide .timologio elements based on the selected value
			document.querySelectorAll('.timologio').forEach((el) => {
				el.style.display = selectedValue === 'timologio' ? 'block' : 'none';
			});
		} else {
			// If no radio button is selected, hide all .timologio elements
			document.querySelectorAll('.timologio').forEach((el) => {
				el.style.display = 'none';
			});
		}
	}

	// Initial call to set the correct display on page load
	updateDisplay();

	// Add event listeners to each radio button to detect changes
	orderTypeRadios.forEach((radio) =>
		radio.addEventListener('change', updateDisplay)
	);
});

document.addEventListener('DOMContentLoaded', function () {
	function initInvoiceCheckbox() {
		const invoiceCheckbox = document.querySelector(
			'#contact-nvm-invoice_or_timologio'
		);

		if (invoiceCheckbox) {
			// Target timologio fields by their specific IDs
			const timologioFieldIds = [
				'contact-nvm-billing_vat',
				'contact-nvm-billing_irs_id',
				'contact-nvm-billing_company',
				'contact-nvm-billing_activity'
			];

			function toggleInvoiceFields() {
				timologioFieldIds.forEach((fieldId) => {
					const field = document.getElementById(fieldId);
					if (field) {
						// Find the closest form row container
						const container = field.closest('.wc-block-components-text-input') ||
							field.closest('.wc-block-components-select-input') ||
							field.closest('.wc-block-components-combobox') ||
							field.closest('.wc-block-components-form-row');

						if (container) {
							if (invoiceCheckbox.checked) {
								container.style.display = 'block';
							} else {
								container.style.display = 'none';
							}
						}
					}
				});
			}

			toggleInvoiceFields();
			invoiceCheckbox.addEventListener('change', toggleInvoiceFields);
		}
	}

	// Detect if the content loads dynamically
	const observer = new MutationObserver(initInvoiceCheckbox);
	observer.observe(document.body, { childList: true, subtree: true });

	// Initial call in case content is already loaded
	initInvoiceCheckbox();
});

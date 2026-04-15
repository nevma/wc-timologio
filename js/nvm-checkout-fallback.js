// Fallback VAT lookup for when Interactivity API is not available
(function () {
	"use strict";

	// Helper to set input value for React/WooCommerce blocks
	function setReactValue(element, value) {
		const nativeInputValueSetter = Object.getOwnPropertyDescriptor(
			window.HTMLInputElement.prototype,
			"value"
		).set;
		nativeInputValueSetter.call(element, value);

		// Trigger all events that React/WooCommerce might listen to
		const events = ["input", "change", "blur"];
		events.forEach((eventType) => {
			const event = new Event(eventType, { bubbles: true });
			element.dispatchEvent(event);
		});
	}

	// Show success/error message below VAT input
	function showMessage(container, message, type, onRetry) {
		// Remove any existing messages
		const existingMessage = container.querySelector('.nvm-vat-message');
		if (existingMessage) {
			existingMessage.remove();
		}

		// Create new message element
		const messageEl = document.createElement('div');
		messageEl.className = `nvm-vat-message ${type}`;
		messageEl.textContent = message;

		// Add retry button if function provided
		if (type === 'error' && typeof onRetry === 'function') {
			const retryBtn = document.createElement('button');
			retryBtn.className = 'nvm-retry-btn';
			retryBtn.textContent = 'Δοκιμή ξανά';
			retryBtn.addEventListener('click', function (e) {
				e.preventDefault();
				onRetry();
			});
			messageEl.appendChild(retryBtn);
		}

		// Insert after the input container
		container.parentNode.insertBefore(messageEl, container.nextSibling);

		// Auto-dismiss after 8 seconds for success (longer to read)
		if (type === 'success') {
			setTimeout(() => {
				messageEl.classList.add('fade-out');
				setTimeout(() => {
					if (messageEl.parentNode) {
						messageEl.remove();
					}
				}, 500);
			}, 8000);
		}
	}

	// Detect VAT type: AADE (Greek) or VIES (EU)
	function detectVatType(vat) {
		const cleaned = vat.trim().toUpperCase();

		// Greek VAT patterns (for AADE) - Check FIRST for Greek VAT
		const greekPatterns = [
			/^(\d{9})$/, // 9 digits
			/^EL(\d{9})$/, // EL + 9 digits
			/^GR(\d{9})$/, // GR + 9 digits
		];

		for (const pattern of greekPatterns) {
			if (pattern.test(cleaned)) {
				return {
					isValid: true,
					type: "aade",
					country: "GR",
					cleanVat: cleaned.replace(/^(EL|GR)/, ""),
				};
			}
		}

		// EU VAT pattern: 2-letter country code + alphanumeric
		const euPattern = /^([A-Z]{2})([A-Z0-9]{2,12})$/;
		const euMatch = cleaned.match(euPattern);

		if (euMatch) {
			const country = euMatch[1];
			if (country !== "EL" && country !== "GR") {
				return {
					isValid: true,
					type: "vies",
					country: country,
					cleanVat: cleaned,
				};
			}
		}

		return {
			isValid: false,
			type: null,
			country: null,
			cleanVat: cleaned,
		};
	}

	// Store current VAT lookup context for retry
	let currentVatInfo = null;
	let currentVatInput = null;

	// Perform VAT lookup AJAX call
	function performVatLookup(vatInfo, inputContainer, onComplete) {
		const ajaxUrl =
			typeof nvmCheckoutData !== "undefined" ? nvmCheckoutData.ajax_url : "";
		const ajaxNonce =
			typeof nvmCheckoutData !== "undefined"
				? nvmCheckoutData.ajax_nonce
				: "";

		if (!ajaxUrl || !ajaxNonce) {
			return;
		}

		// Add loading class to show spinner
		if (inputContainer) {
			inputContainer.classList.add('nvm-vat-loading');
		}

		// Make AJAX request
		const formData = new FormData();
		formData.append("action", "fetch_vat_details");
		formData.append("vat_number", vatInfo.cleanVat);
		formData.append("vat_type", vatInfo.type);
		formData.append("country", vatInfo.country);
		formData.append("security", ajaxNonce);

		fetch(ajaxUrl, {
			method: "POST",
			body: formData,
		})
			.then((response) => response.json())
			.then((data) => {
				// Remove loading class
				if (inputContainer) {
					inputContainer.classList.remove('nvm-vat-loading');
				}

				if (onComplete) {
					onComplete(data);
				}
			})
			.catch((error) => {
				// Remove loading class on error
				if (inputContainer) {
					inputContainer.classList.remove('nvm-vat-loading');
				}

				// Show error message for network/fetch errors
				if (inputContainer) {
					const retryLookup = function () {
						if (currentVatInfo && currentVatInput) {
							const container = currentVatInput.closest('.wc-block-components-text-input');
							performVatLookup(currentVatInfo, container, handleVatResponse);
						}
					};
					showMessage(inputContainer, 'Σφάλμα σύνδεσης. Παρακαλώ δοκιμάστε ξανά.', 'error', retryLookup);
				}
			});
	}

	// Handle VAT response
	function handleVatResponse(data) {
		const inputContainer = currentVatInput.closest('.wc-block-components-text-input');

		if (!inputContainer) {
			return;
		}

		// Retry lookup function
		const retryLookup = function () {
			if (currentVatInfo && currentVatInput) {
				const container = currentVatInput.closest('.wc-block-components-text-input');
				performVatLookup(currentVatInfo, container, handleVatResponse);
			}
		};

		if (data.success) {
			// Helper function to find and update field
			function updateField(selectors, value) {
				if (!value) return;

				for (const selector of selectors) {
					const input = document.querySelector(selector);
					if (input) {
						setReactValue(input, value);
						// Make field readonly after auto-fill
						input.readOnly = true;
						input.classList.add('nvm-autofilled');
						return true;
					}
				}
				return false;
			}

			// Update company name field
			updateField(
				[
					"#contact-nvm-billing_company",
					'input[id*="billing_company"]',
					'input[name*="billing_company"]',
				],
				data.data.epwnymia
			);

			// Update IRS/DOY field
			updateField(
				[
					"#contact-nvm-billing_irs",
					'input[id*="billing_irs"]',
					'input[name*="billing_irs"]',
				],
				data.data.doy
			);

			// Update activity field
			const activity = Array.isArray(data.data.drastiriotita)
				? data.data.drastiriotita.join(", ")
				: data.data.drastiriotita;
			updateField(
				[
					"#contact-nvm-billing_activity",
					'input[id*="billing_activity"]',
					'input[name*="billing_activity"]',
				],
				activity
			);

			// Update address fields
			const addressInput = document.querySelector('input[name="billing_address_1"]');
			if (addressInput && data.data.address) {
				setReactValue(addressInput, data.data.address);
			}

			const cityInput = document.querySelector('input[name="city"]');
			if (cityInput && data.data.city) {
				setReactValue(cityInput, data.data.city);
			}

			const postcodeInput = document.querySelector('input[name="postcode"]');
			if (postcodeInput && data.data.postcode) {
				setReactValue(postcodeInput, data.data.postcode);
			}

			const countryInput = document.querySelector('select[name="country"]');
			if (countryInput && data.data.country) {
				countryInput.value = data.data.country;
				countryInput.dispatchEvent(new Event("change", { bubbles: true }));
				countryInput.dispatchEvent(new Event("input", { bubbles: true }));
			}

			// Add click-to-edit for autofilled fields
			function addClickToEdit(selector) {
				const input = document.querySelector(selector);
				if (input && input.value) {
					input.readOnly = true;
					input.classList.add('nvm-autofilled');
					input.addEventListener('click', function() {
						if (this.readOnly) {
							this.readOnly = false;
							this.classList.remove('nvm-autofilled');
							const msg = 'Κάντε κλικ για να επεξεργαστείτε';
							const container = this.closest('.wc-block-components-text-input');
							if (container && !container.querySelector('.nvm-edit-hint')) {
								const hint = document.createElement('span');
								hint.className = 'nvm-edit-hint';
								hint.textContent = msg;
								container.appendChild(hint);
								setTimeout(() => hint.remove(), 3000);
							}
						}
					});
				}
			}

			addClickToEdit('input[name="billing_company"]');
			addClickToEdit('input[name="billing_irs"]');
			addClickToEdit('input[name="billing_activity"]');
			addClickToEdit('input[name="billing_address_1"]');
			addClickToEdit('input[name="city"]');
			addClickToEdit('input[name="postcode"]');

			// Show success message
			const companyName = data.data.epwnymia || '';
			const successMsg = companyName
				? `Επιτυχής επαλήθευση ΑΦΜ: ${companyName}`
				: 'Το ΑΦΜ επαληθεύτηκε επιτυχώς';
			showMessage(inputContainer, successMsg, 'success');
		} else {
			// Show error message with retry button
			const errorMsg = data.data && data.data.message
				? data.data.message
				: 'Μη έγκυρο ΑΦΜ ή αδυναμία ανάκτησης στοιχείων';
			showMessage(inputContainer, errorMsg, 'error', retryLookup);
		}
	}

	// Create tooltip icon next to VAT field
	function createVatTooltip() {
		const vatInput = document.getElementById("contact-nvm-billing_vat");
		if (!vatInput) return;

		const wrapper = vatInput.closest(".wc-block-components-text-input");
		if (!wrapper) return;

		if (wrapper.querySelector(".nvm-tooltip-wrapper")) return;

		const tooltipWrapper = document.createElement("span");
		tooltipWrapper.className = "nvm-tooltip-wrapper";

		const tooltipIcon = document.createElement("span");
		tooltipIcon.className = "nvm-tooltip-icon";
		tooltipIcon.textContent = "i";

		const tooltipText = document.createElement("span");
		tooltipText.className = "nvm-tooltip-text";
		tooltipText.textContent = "Αριθμός Φορολογικού Μητρώου (VAT number)";

		tooltipWrapper.appendChild(tooltipIcon);
		tooltipWrapper.appendChild(tooltipText);
		wrapper.appendChild(tooltipWrapper);
	}

	// Initialize VAT lookup
	function initVatLookup() {
		const vatInput = document.getElementById("contact-nvm-billing_vat");

		if (!vatInput) {
			setTimeout(initVatLookup, 500);
			return;
		}

		createVatTooltip();
		currentVatInput = vatInput;

		vatInput.addEventListener("focusout", function () {
			const vatValue = this.value;

			// Detect VAT type
			const vatInfo = detectVatType(vatValue);

			if (!vatInfo.isValid) {
				return;
			}

			// Store for retry
			currentVatInfo = vatInfo;

			// Get input container
			const inputContainer = vatInput.closest('.wc-block-components-text-input');

			// Make AJAX request
			performVatLookup(vatInfo, inputContainer, handleVatResponse);
		});
	}

	// Initialize when DOM is ready
	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", initVatLookup);
	} else {
		initVatLookup();
	}
})();
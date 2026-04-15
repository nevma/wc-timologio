# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

WooCommerce Plugin for Timologio - A Greek tax compliance plugin that extends WooCommerce checkout to support "Timologio" (invoice) or "Apodeixi" (receipt) selection. It validates VAT numbers against AADE (Greek Tax Authority) and VIES (EU VAT) services and auto-fills company information.

**Requirements:** WooCommerce 4.0+, PHP with SOAP extension (for VIES)

## Architecture

### Namespace & Autoloading
- Main namespace: `Nvm\Timologio`
- Custom autoloader in `nvm-timologio.php` maps `Nvm\Timologio\ClassName` to `classes/class-classname.php`
- Dependencies in `prefixed/vendor/` have namespaces prefixed to avoid conflicts

### Core Classes (classes/)

| Class | Purpose |
|-------|---------|
| `Checkout` | Adds invoice/receipt radio fields, timologio fields (VAT, IRS/DOY, company, activity) to checkout. Handles both classic shortcode and block-based checkout |
| `Aade` | SOAP integration with Greek AADE API for VAT validation. AJAX handler: `fetch_vat_details` |
| `Vies` | SOAP integration with EU VIES API for non-Greek EU VAT validation. AJAX handler: `nvm_fetch_vat_details` |
| `Settings` | Adds "Nevma Settings" tab under WooCommerce settings for AADE/VIES credentials |

### Frontend (js/)

| File | Purpose |
|------|---------|
| `timologio.js` | Classic checkout: toggles timologio fields visibility based on radio selection. Block checkout: toggles via checkbox using MutationObserver |
| `nvm-checkout-fallback.js` | Block checkout VAT lookup. Detects VAT type (AADE vs VIES by pattern), makes AJAX calls, auto-fills fields using React-compatible `setReactValue()` helper |

### Key Data Flow

1. User enters VAT number in checkout
2. Frontend detects type: Greek 9-digit → AADE, EU prefix → VIES
3. AJAX to `fetch_vat_details` (AADE) or `nvm_fetch_vat_details` (VIES)
4. Backend validates via SOAP, caches results as transients (1 hour)
5. Response auto-fills: company name, activity, address, tax office (DOY)

## Settings Options

- `timologio_source`: 'none' | 'aade' | 'vies' - Which validation service to use
- `timologio_aade_user` / `timologio_aade_pass`: AADE API credentials

## Block Checkout Integration

Uses WooCommerce's `woocommerce_register_additional_checkout_field()` API for block checkout fields. Fields use `data-nvm` attributes for JS targeting:
- `data-nvm="nvm-checkbox"` - Invoice/receipt toggle
- `data-nvm="timologio"` - Conditionally shown invoice fields
- `data-nvm="nvm-first-row"` / `data-nvm="nvm-last-row"` - Layout hints

## Order Meta Keys

Saved to both order and user meta:
- `billing_vat`, `billing_irs`, `billing_company`, `billing_activity`
- `invoice_or_timologio` (block checkout only): 'timologio' | 'apodeixi'

## AJAX Security

All AJAX endpoints use `wp_create_nonce('nvm_secure_nonce')` and verify with `check_ajax_referer()`.

# WooCommerce Timologio Plugin

A Greek tax compliance plugin for WooCommerce that extends the checkout process to support "Timologio" (Invoice) or "Apodeixi" (Receipt).

[![Plugin Version](https://img.shields.io/badge/version-1.1.2-blue.svg)](https://github.com/nevma/nvm-timologio)
[![WooCommerce Version](https://img.shields.io/badge/WooCommerce-4.0%2B-green.svg)](https://woocommerce.com)
[![PHP Version](https://img.shields.io/badge/PHP-7.4%2B-green.svg)](https://php.net)
[![License](https://img.shields.io/badge/license-GPL--2.0%2B-red.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

---

## Description

The **WooCommerce Timologio Plugin** is a WordPress plugin for WooCommerce that extends the checkout process to support Greek tax requirements, specifically the issuance of "Timologio" (invoice) or "Apodeixi" (receipt).

The plugin integrates with the Greek Tax Authority's (AADE) web services to validate VAT numbers and automatically populate company information on the checkout page. It also provides an option to use the European VIES service for VAT validation for other EU countries.

### Key Features

- Selection between **Timologio** (Invoice) and **Apodeixi** (Receipt) at checkout
- Automatic **VAT** validation via AADE (Greece)
- Automatic **VAT** validation via VIES (EU)
- Automatic population of company details
- Support for **Classic** and **Block** checkout
- **HPOS** (High-Performance Order Storage) compatible

---

## Requirements

- WordPress 5.6+
- WooCommerce 4.0+
- PHP 7.4+ with SOAP extension (for VIES)
- XML extension

---

## Installation

### Automatic Installation

1. Go to **Plugins > Add New** in your WordPress dashboard
2. Search for "WooCommerce Timologio" or "Nevma"
3. Install and activate the plugin

### Manual Installation

1. Download the plugin files
2. Copy the `nvm-timologio` folder to `wp-content/plugins/`
3. Activate the plugin from the WordPress dashboard

### API Configuration

For automatic VAT validation to work:

1. Go to **WooCommerce > Settings > Nevma Settings**
2. Select the data source:
   - **AADE (Greece)** - For Greek VAT numbers
   - **VIES (EU)** - For EU VAT numbers from other countries
3. Enter your AADE credentials (username/password)
4. Save settings

---

## Usage

### For Customers

1. Add products to cart
2. Go to checkout
3. Select **Timologio** (Invoice) or **Apodeixi** (Receipt)
4. If you select Timologio:
   - Enter your Tax ID (ΑΦΜ)
   - Company details are auto-populated
   - You can edit fields by clicking on them

### VAT Number Formats

**Greek VAT (9 digits):**
- `123456789`
- `EL123456789`
- `GR123456789`

**EU VAT (2-letter country code + number):**
- `DE123456789` (Germany)
- `FR12345678901` (France)
- `IT12345678900` (Italy)

---

## For Developers

### File Structure

```
nvm-timologio/
├── nvm-timologio.php          # Main plugin file
├── classes/                   # PHP classes
│   ├── class-checkout.php    # Checkout customization
│   ├── class-aade.php      # AADE integration
│   ├── class-vies.php      # VIES integration
│   └── class-settings.php  # Admin settings
├── js/                      # JavaScript files
│   ├── timologio.js        # Classic checkout
│   └── nvm-checkout-fallback.js  # Block checkout
├── css/
│   └── style.css         # Plugin styles
├── prefixed/vendor/      # Composer dependencies
├── tests/              # PHPUnit tests
├── build/            # Build output
└── package.json      # NPM configuration
```

### Namespace

- Main namespace: `Nvm\Timologio`
- Autoloader: `Nvm\Timologio\ClassName` → `classes/class-classname.php`

### Order Meta Keys

| Key | Description |
|-----|-------------|
| `billing_vat` | VAT Number (ΑΦΜ) |
| `billing_irs` | Tax Office (ΔΟΥ) |
| `billing_company` | Company Name |
| `billing_activity` | Business Activity |
| `invoice_or_timologio` | timologio/apodeixi (block only) |

### Hooks

```php
// Adding your own field
add_filter('woocommerce_checkout_fields', 'your_function');

// AJAX endpoint
add_action('wp_ajax_your_action', 'your_callback');
add_action('wp_ajax_nopriv_your_action', 'your_callback');
```

---

## Development Commands

### Bun Scripts

```bash
# Linting
bun run php:lint     # Check PHP code style
bun run js:lint      # Check JavaScript code style
bun run css:lint     # Check CSS code style
bun run lint         # Run all linters

# Fixing
bun run php:fix      # Auto-fix PHP code style
bun run js:fix       # Auto-fix JavaScript code style
bun run css:fix      # Auto-fix CSS code style
bun run fix          # Auto-fix all

# Building
bun run copy         # Copy vendor
bun run build        # Full build
bun run watch        # Watch for changes
```

### Composer

```bash
composer dumpautoload -o --no-dev  # Regenerate autoloader
```

---

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for a complete list of changes per version.

---

## License

This plugin is distributed under **GPL-2.0+** license. See [LICENSE.md](LICENSE.md) for details.

---

## Author

**Nevma** - https://nevma.gr

- Website: https://nevma.gr
- Email: info@nevma.gr
- Github: https://github.com/nevma
- Facebook: https://facebook.com/nevma.gr
- Instagram: https://www.instagram.com/nevmagr

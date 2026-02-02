# GEMINI.md

## Project Overview

This project is a WordPress plugin for WooCommerce named "WooCommerce Plugin for Timologio". Its primary purpose is to extend the WooCommerce checkout process to support Greek tax requirements, specifically the issuance of a "Timologio" (invoice) or an "Apodeixi" (receipt).

The plugin integrates with the Greek tax authority's (AADE) web services to validate VAT numbers and automatically fill in company details on the checkout page. It also provides an option to use the European VIES service for VAT validation.

**Key Technologies:**

*   **Backend:** PHP
*   **Framework:** WordPress, WooCommerce
*   **Frontend:** JavaScript (including integration with the WordPress Interactivity API)
*   **Dependencies:** Composer for PHP dependency management.

**Architecture:**

The plugin follows a standard WordPress plugin structure.

*   `nvm-timologio.php`: The main plugin file that bootstraps the plugin, registers hooks, and loads other components.
*   `classes/`: Contains the core PHP classes for the plugin's functionality.
    *   `class-aade.php`: Handles communication with the AADE VAT validation service.
    *   `class-vies.php`: Handles communication with the VIES VAT validation service.
    *   `class-checkout.php`: Customizes the WooCommerce checkout experience, adding new fields and validation logic.
    *   `class-settings.php`: Creates a settings page within WooCommerce for plugin configuration.
*   `js/`: Contains JavaScript files for frontend interactivity on the checkout page.
*   `css/`: Contains stylesheets for the plugin.
*   `prefixed/vendor/`: Contains PHP dependencies managed by Composer, with namespaces prefixed to avoid conflicts.

## Building and Running

This is a WordPress plugin and should be installed and managed like any other WordPress plugin.

**Installation:**

1.  Place the plugin's folder in the `wp-content/plugins` directory of a WordPress installation.
2.  Activate the plugin from the WordPress admin dashboard.

**Dependencies:**

*   The plugin requires WooCommerce to be installed and activated.
*   PHP dependencies are managed with Composer. Running `composer install` within the project's root directory will install the required libraries into the `vendor` directory. The existing `prefixed/vendor` directory suggests a build process may be in place to prefix namespaces of dependencies.

**Configuration:**

After activation, a "Nevma Settings" tab will appear in the WooCommerce settings section of the WordPress admin. Here, you can configure the AADE credentials and other plugin settings.

## Development Conventions

*   **PHP:** The code follows WordPress coding standards. It uses namespaces for organization (`Nvm\Timologio`). Classes are loaded using a custom autoloader.
*   **JavaScript:** The JavaScript is used to enhance the user experience on the checkout page. There is evidence of integration with the modern WordPress Interactivity API (`wp.interactivity`).
*   **Testing:** There are no explicit test files in the provided structure, but the code includes validation and error handling, particularly for API responses and checkout form submissions.
*   **Versioning:** The plugin version is specified in the main plugin file `nvm-timologio.php`.

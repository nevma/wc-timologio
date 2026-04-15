# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.2] - 2026-04-15

### Added
- AI rulesets for development (AGENTS.md)
- wp-env support for local development
- README documentation

### Changed
- Switched from npm to bun for package management
- Removed vendor dependencies and build artifacts from repository

### Removed
- Unused files and build artifacts

## [1.1.1] - 2025-10-19

### Added
- AADE username field in settings
- VAT number caching for VIES validation results (1 hour)
- Loading spinner and success/error messages for VAT lookup

### Changed
- Refactor VAT validation and AJAX handling for AADE and VIES
- Default source option set to 'none'
- Improved VAT type detection logic

## [1.1.0] - 2025-10-18

### Added
- Block-based checkout support using WooCommerce Interactivity API
- VAT lookup functionality for Greek invoices
- Optional labels for VAT and IRS fields

### Changed
- Refactored script enqueuing for checkout pages
- Improved block interactivity script loading
- Enhanced JavaScript for field visibility logic

## [1.0.2] - 2025-01-09

### Added
- AADE class for Greek VAT validation via SOAP
- VIES class for EU VAT validation
- Settings page with validation source selection (none/vies/aade)
- Additional checkout fields: company, activity, tax office (DOY), address

### Changed
- Renamed namespace from Nvm\Donor to Nvm\Timologio
- Updated PHP compatibility to 7.4+
- Refactored checkout class structure

### Fixed
- CSS for VAT and IRS fields inline display

## [1.0.1] - 2025-01-07

### Added
- Script and style enqueuing for cart and checkout pages

### Changed
- Improved WooCommerce HPOS compatibility

## [1.0.0] - 2025-01-05

### Added
- Initial release
- Classic checkout support with invoice/receipt selection
- Basic checkout field customization 
# Variable to Simple Converter for WooCommerce

A powerful tool to convert variable product variations into individual simple products, with detailed control and logging.

---

## Description

Tired of managing countless variations? The Variable to Simple Converter for WooCommerce plugin is your ultimate solution for restructuring your product catalog. With a single click, you can convert all variations of a variable product into new, individual simple products.

This plugin is designed for efficiency, featuring bulk conversion capabilities with AJAX-powered batch processing to handle large catalogs without server timeouts. Each newly created simple product intelligently inherits data from its source variation, including price, SKU, stock status, images, and attributes.

### Key Features:

* **One-Click Conversion:** A dedicated tab on the product edit page to convert a single variable product.
* **Bulk Conversion:** A powerful admin page to filter, select, and convert multiple variable products at once.
* **AJAX Batch Processing:** Robustly handles large conversion tasks without overloading your server.
* **Smart Data Migration:** New simple products inherit name, SKU, price, stock, images, descriptions, and attributes.
* **Advanced Filtering:** The bulk converter page includes filters for product name, category, and stock status.
* **Detailed Logging:** A complete log of all conversion activities provides a full audit trail.
* **Granular Control:** Settings to define the final status of new products, what happens to the original variable product, and more.
* **Internationalized & Ready for Translation.**

---

## Installation

1.  Upload the plugin folder to the `/wp-content/plugins/` directory, or install the plugin through the WordPress plugins screen directly.
2.  Activate the plugin through the 'Plugins' menu in WordPress.
3.  Navigate to the new "Variation Converter" menu in your WordPress admin sidebar.
4.  Configure the plugin options under the "Settings" submenu.
5.  Use the "Bulk Converter" page or the tab on a product's edit page for conversions.

---

## Frequently Asked Questions

### What happens to the original variable product?

You can control this! In the plugin's "Settings" page, you can choose to do nothing, change the original product's status to "Draft" or "Private", or delete it entirely after the conversion.

### Can I convert only specific variations of a product?

Currently, the plugin converts all variations of a selected product. The ability to select specific variations is a planned future feature.

### Is there a log of the conversions?

Yes! The plugin features a detailed "Conversion Log" accessible from the admin menu. It records every successful, skipped, and failed conversion attempt.

---

## Changelog

### 1.1.2
* Fix: Corrected all text domains to match the new plugin slug.
* Fix: Added translator comments for strings with placeholders.
* Fix: Hardened database queries in the admin log table for better security.
* Fix: Escaped an attribute in the admin table display.
* Tweak: Declared High-Performance Order Storage (HPOS) compatibility.
* Tweak: Updated 'Tested up to' version to 6.8 and corrected plugin tags.

### 1.1.0
* Feature: Added a detailed Conversion Log to track all conversion activities.
* Feature: Implemented AJAX Batch Processing for stable bulk conversions.
* And many other enhancements and fixes.

### 1.0.0
* Initial release.

=== WooCommerce Variable to Simple Converter ===
Contributors: [Your-WordPress.org-Username]
Donate link: [https://your-donation-link.com/]
Tags: woocommerce, products, variations, variable product, simple product
Requires at least: 5.8
Tested up to: 6.6
Stable tag: 1.1.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A powerful tool to convert variable product variations into individual simple products in bulk, with detailed control and logging.

== Description ==

Tired of managing countless variations? The WooCommerce Variable to Simple Converter plugin is your ultimate solution for restructuring your product catalog. With a single click, you can convert all variations of a variable product into new, individual simple products. This plugin is designed for efficiency, featuring bulk conversion capabilities with AJAX-powered batch processing to handle large catalogs without server timeouts.

Each newly created simple product intelligently inherits data from its source variation, including price, SKU, stock status, images, and attributes. With a comprehensive settings panel, you have granular control over the entire conversion process.

**Key Features:**

* **One-Click Conversion:** A dedicated tab on the product edit page to convert a single variable product.
* **Bulk Conversion:** A powerful admin page to filter, select, and convert multiple variable products at once.
* **AJAX Batch Processing:** Robustly handles large conversion tasks without overloading your server.
* **Smart Data Migration:** New simple products inherit name, SKU, price (regular and sale), stock, images, descriptions, and attributes.
* **Advanced Filtering:** The bulk converter page includes filters for product name, category, and stock status to easily find the products you need.
* **Detailed Logging:** A complete log of all conversion activities (success, skipped, error) provides a full audit trail.
* **Granular Control:** Settings to define the final status of new products, what happens to the original variable product, how new product names and descriptions are constructed, and more.
* **Internationalized & Ready for Translation.**

This plugin is a must-have for any store manager looking to simplify their product management, clean up complex variable products, or prepare products for other platforms like Google Shopping or Facebook Catalogs where simple products are often preferred.

== Installation ==

1.  Upload the `woocommerce-variable-to-simple-converter` folder to the `/wp-content/plugins/` directory via FTP, or upload the ZIP file through the WordPress plugins screen (Plugins > Add New).
2.  Activate the plugin through the 'Plugins' menu in WordPress.
3.  Navigate to the new "Variation Converter" menu in your WordPress admin sidebar.
4.  Configure the plugin options under the "Settings" submenu.
5.  Use the "Bulk Converter" page to convert multiple products, or visit a variable product's edit page and use the "Variation Converter" tab for individual conversions.

== Frequently Asked Questions ==

= What happens to the original variable product? =

You can control this! In the plugin's "Settings" page, you can choose to do nothing, change the original product's status to "Draft" or "Private", or delete it entirely after the conversion.

= Are the original variations deleted from the parent product? =

By default, the variations on the parent product remain untouched unless you choose to delete the parent product itself in the settings.

= Can I convert only specific variations of a product? =

Currently, the plugin converts all variations of a selected product. The ability to select specific variations for conversion is a planned future feature.

= Is there a log of the conversions? =

Yes! The plugin features a detailed "Conversion Log" accessible from the "Variation Converter" admin menu. It records every successful, skipped (e.g., duplicate), and failed conversion attempt.

== Screenshots ==

1.  The powerful Bulk Variation Converter page with filters for name, category, and stock status.
2.  The dedicated "Variation Converter" tab on the product edit page for quick individual conversions.
3.  The comprehensive settings panel for granular control over data migration and post-conversion actions.
4.  The detailed conversion log providing a full audit trail of all activities.
5.  An example of a new simple product created from a variation, inheriting the correct data.

(To add screenshots, create an `/assets` directory in your plugin folder. Place your screenshots there, named `screenshot-1.png` (or .jpg, .gif), `screenshot-2.png`, etc. The descriptions above will automatically become the captions.)

== Changelog ==

= 1.1.0 =
* Feature: Added a detailed Conversion Log to track all conversion activities.
* Feature: Implemented AJAX Batch Processing for stable bulk conversions on large sites.
* Feature: Added advanced filters (by name, category, stock status) to the Bulk Converter page.
* Feature: Added a new "Variation Attributes" column to the Bulk Converter table to show which attributes are used for variations.
* Feature: Added granular settings for controlling new product name format and description inheritance.
* Enhancement: Consolidated all admin pages under a new top-level "Variation Converter" menu for easier access.
* Enhancement: Moved the single product converter tool to its own dedicated tab on the product edit page.
* Fix: Resolved various bugs related to AJAX processing and PHP notices for a more stable experience.
* Standardization: Improved code to meet WordPress.org i18n and security standards.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.1.0 =
This version introduces major new features including batch processing, a conversion log, and advanced filtering. It is highly recommended to update for improved stability and functionality.
<?php
/**
 * Uninstall WooCommerce Variable to Simple Converter
 *
 * Deletes plugin options and potentially other data if configured.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Delete plugin settings
delete_option( 'vts_converter_settings' );

// Here you could add more cleanup, like deleting meta keys if you were certain
// they wouldn't be needed or if the user explicitly opted for full data removal.
// For example:
// global $wpdb;
// $wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_converted_from_variation_id' ) );
// $wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_converted_from_parent_product_id' ) );
// However, this is generally destructive. For now, just settings removal is safer.
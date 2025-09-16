<?php
/**
 * Plugin Name:         WooCommerce Variable to Simple Converter
 * Plugin URI:          https://your-plugin-homepage.com/
 * Description:         Converts variations of a variable product into individual simple products with a single click, featuring bulk conversion, AJAX processing, and detailed logging.
 * Version:             1.1.0
 * Author:              muharramnia
 * Author URI:          https://haamdast.ir/
 * License:             GPLv2 or later
 * License URI:         https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:         woocommerce-variable-to-simple-converter
 * Domain Path:         /languages
 * WC requires at least: 5.0
 * WC tested up to:     8.9
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'VTS_CONVERTER_VERSION', '1.0.6' );
define( 'VTS_CONVERTER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'VTS_CONVERTER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'VTS_CONVERTER_PLUGIN_FILE', __FILE__ );
define( 'VTS_CONVERTER_TOP_LEVEL_SLUG', 'vts-variation-converter' );

if ( ! in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) {
    add_action( 'admin_notices', 'vts_woocommerce_inactive_notice' );
    return;
}

function vts_woocommerce_inactive_notice() {
    ?>
    <div class="error">
        <p><?php esc_html_e( 'WooCommerce Variable to Simple Converter requires WooCommerce to be active. Please activate WooCommerce.', 'woocommerce-variable-to-simple-converter' ); ?></p>
    </div>
    <?php
}

function vts_load_textdomain_action() { 
    load_plugin_textdomain( 
        'woocommerce-variable-to-simple-converter', 
        false, 
        dirname( plugin_basename( VTS_CONVERTER_PLUGIN_FILE ) ) . '/languages/' 
    );
}
add_action( 'plugins_loaded', 'vts_load_textdomain_action' );

function vts_include_files() {
    global $wpdb; 
    if (!defined('VTS_LOG_TABLE_NAME')) {
        define( 'VTS_LOG_TABLE_NAME', $wpdb->prefix . 'vts_conversion_log' );
    }

    require_once VTS_CONVERTER_PLUGIN_DIR . 'includes/vts-functions.php'; 
    require_once VTS_CONVERTER_PLUGIN_DIR . 'includes/class-vts-converter.php';
    require_once VTS_CONVERTER_PLUGIN_DIR . 'includes/class-vts-ajax-handler.php';
    
    if ( is_admin() ) {
        require_once VTS_CONVERTER_PLUGIN_DIR . 'admin/class-vts-admin.php'; // باید قبل از فراخوانی instance باشد
        require_once VTS_CONVERTER_PLUGIN_DIR . 'admin/class-vts-settings.php'; // باید قبل از فراخوانی instance باشد
        require_once VTS_CONVERTER_PLUGIN_DIR . 'admin/class-vts-conversion-log-list-table.php';

        // اطمینان از اینکه کلاس VTS_Ajax_Handler نیز include شده قبل از instance
        // (بالا include شده است)

        VTS_Admin::instance();
        VTS_Settings::instance(); 
        VTS_Ajax_Handler::instance();
    }
}
// تغییر اولویت به ۱۰ یا بالاتر برای اطمینان از بارگذاری سایر موارد ضروری قبل از include های ما
add_action( 'plugins_loaded', 'vts_include_files', 10 ); 

function vts_create_conversion_log_table() {
    global $wpdb;
    $table_name = defined('VTS_LOG_TABLE_NAME') ? VTS_LOG_TABLE_NAME : $wpdb->prefix . 'vts_conversion_log';
    if (!defined('VTS_LOG_TABLE_NAME')) { 
        define('VTS_LOG_TABLE_NAME', $table_name);
    }

    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE " . $table_name . " (
        log_id BIGINT(20) NOT NULL AUTO_INCREMENT,
        conversion_time DATETIME NOT NULL,
        user_id BIGINT(20) UNSIGNED NULL,
        parent_product_id BIGINT(20) UNSIGNED NOT NULL,
        parent_product_name TEXT NULL,
        variation_id BIGINT(20) UNSIGNED NOT NULL,
        variation_attributes TEXT NULL,
        new_simple_product_id BIGINT(20) UNSIGNED NULL,
        new_simple_product_name TEXT NULL,
        status VARCHAR(20) NOT NULL,
        message TEXT NULL,
        PRIMARY KEY  (log_id),
        KEY parent_product_id (parent_product_id),
        KEY variation_id (variation_id),
        KEY new_simple_product_id (new_simple_product_id),
        KEY status (status)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql ); 
}

function vts_activate() {
    $default_settings = [
        'action_on_variable'            => 'do_nothing',
        'new_product_status'            => 'publish',
        'sku_prefix'                    => '',
        'sku_suffix'                    => '-sc',
        'new_product_name_format'       => 'parent_plus_attributes',
        'description_inheritance'       => 'variation_else_parent',
        'short_description_inheritance' => 'parent_short',
    ];
    
    $current_settings = get_option( 'vts_converter_settings' );
    if ( false === $current_settings ) { 
        update_option( 'vts_converter_settings', $default_settings );
    } else { 
        $new_current_settings = $current_settings; 
        $settings_changed = false;
        if (isset($new_current_settings['plugin_language'])) {
            unset($new_current_settings['plugin_language']);
            $settings_changed = true; 
        }
        
        foreach ($default_settings as $key => $value) {
            if ( ! array_key_exists($key, $new_current_settings) ) { 
                $new_current_settings[$key] = $value;
                $settings_changed = true;
            }
        }

        if ($settings_changed) {
            update_option('vts_converter_settings', $new_current_settings);
        }
    }
    vts_create_conversion_log_table();
}
register_activation_hook( __FILE__, 'vts_activate' );

function vts_deactivate() {
}
register_deactivation_hook( __FILE__, 'vts_deactivate' );
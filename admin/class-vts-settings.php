<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class VTS_Settings {

    private static $_instance = null;
    private $settings_group = 'vts_converter_settings_group';
    private $settings_page_slug = 'vts-converter-settings'; 
    private $option_name = 'vts_converter_settings';

    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_filter( 'plugin_action_links_' . plugin_basename( VTS_CONVERTER_PLUGIN_FILE ), array( $this, 'add_settings_link_to_plugins_page' ) );
    }
    
    public function add_settings_link_to_plugins_page( $links ) { 
        $settings_link = '<a href="' . admin_url( 'admin.php?page=' . $this->settings_page_slug ) . '">' . __( 'Settings', 'woocommerce-variable-to-simple-converter' ) . '</a>';
        array_unshift( $links, $settings_link );
        return $links;
    }

    public function add_settings_page() {
        add_submenu_page(
            VTS_CONVERTER_TOP_LEVEL_SLUG, 
            __( 'Converter Settings', 'woocommerce-variable-to-simple-converter' ), 
            __( 'Settings', 'woocommerce-variable-to-simple-converter' ),    
            'manage_woocommerce', 
            $this->settings_page_slug, 
            array( $this, 'render_settings_page' ) 
        );
    }

    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( $this->settings_group );
                do_settings_sections( $this->settings_page_slug ); 
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    public function register_settings() {
        register_setting( $this->settings_group, $this->option_name, array( $this, 'sanitize_settings' ) );

        add_settings_section(
            'vts_general_settings_section',
            __( 'General Settings', 'woocommerce-variable-to-simple-converter' ),
            null,
            $this->settings_page_slug
        );
        add_settings_field( 
            'action_on_variable',
            __( 'Action on Original Variable Product', 'woocommerce-variable-to-simple-converter' ),
            array( $this, 'render_action_on_variable_field' ),
            $this->settings_page_slug, 
            'vts_general_settings_section'
        );
        add_settings_field( 
            'new_product_status',
            __( 'New Simple Product Status', 'woocommerce-variable-to-simple-converter' ),
            array( $this, 'render_new_product_status_field' ),
            $this->settings_page_slug, 
            'vts_general_settings_section'
        );

        add_settings_section(
            'vts_data_migration_settings_section',
            __( 'Data Migration Settings', 'woocommerce-variable-to-simple-converter' ),
            function() {
                echo '<p>' . esc_html__( 'Control how data is transferred from variations to new simple products.', 'woocommerce-variable-to-simple-converter' ) . '</p>';
            },
            $this->settings_page_slug
        );
        add_settings_field( 
            'new_product_name_format',
            __( 'New Product Name Format', 'woocommerce-variable-to-simple-converter' ),
            array( $this, 'render_new_product_name_format_field' ),
            $this->settings_page_slug,
            'vts_data_migration_settings_section'
        );
        add_settings_field( 
            'description_inheritance',
            __( 'Main Description Content', 'woocommerce-variable-to-simple-converter' ),
            array( $this, 'render_description_inheritance_field' ),
            $this->settings_page_slug,
            'vts_data_migration_settings_section'
        );
        add_settings_field( 
            'short_description_inheritance',
            __( 'Short Description Content', 'woocommerce-variable-to-simple-converter' ),
            array( $this, 'render_short_description_inheritance_field' ),
            $this->settings_page_slug,
            'vts_data_migration_settings_section'
        );
        
        add_settings_section(
            'vts_sku_settings_section',
            __( 'SKU Settings', 'woocommerce-variable-to-simple-converter' ),
            function() {
                echo '<p>' . esc_html__( 'These settings apply if a variation SKU is empty or if you need to ensure unique SKUs for the new simple products.', 'woocommerce-variable-to-simple-converter' ) . '</p>';
            },
            $this->settings_page_slug 
        );
        add_settings_field( 
            'sku_prefix',
            __( 'SKU Prefix for new products', 'woocommerce-variable-to-simple-converter' ),
            array( $this, 'render_sku_prefix_field' ),
            $this->settings_page_slug, 
            'vts_sku_settings_section'
        );
        add_settings_field( 
            'sku_suffix',
            __( 'SKU Suffix for new products', 'woocommerce-variable-to-simple-converter' ),
            array( $this, 'render_sku_suffix_field' ),
            $this->settings_page_slug, 
            'vts_sku_settings_section'
        );
    }

    public function sanitize_settings( $input ) {
        $sanitized_input = array();
        $defaults = vts_get_settings(); 

        $sanitized_input['action_on_variable'] = isset( $input['action_on_variable'] ) && array_key_exists( $input['action_on_variable'], $this->get_valid_action_options()) ? sanitize_key( $input['action_on_variable'] ) : $defaults['action_on_variable'];
        $sanitized_input['new_product_status'] = isset( $input['new_product_status'] ) && array_key_exists( $input['new_product_status'], $this->get_valid_status_options()) ? sanitize_key( $input['new_product_status'] ) : $defaults['new_product_status'];
        
        $sanitized_input['new_product_name_format'] = isset( $input['new_product_name_format'] ) && array_key_exists( $input['new_product_name_format'], $this->get_valid_name_format_options()) ? sanitize_key( $input['new_product_name_format'] ) : $defaults['new_product_name_format'];
        $sanitized_input['description_inheritance'] = isset( $input['description_inheritance'] ) && array_key_exists( $input['description_inheritance'], $this->get_valid_description_inheritance_options()) ? sanitize_key( $input['description_inheritance'] ) : $defaults['description_inheritance'];
        $sanitized_input['short_description_inheritance'] = isset( $input['short_description_inheritance'] ) && array_key_exists( $input['short_description_inheritance'], $this->get_valid_short_desc_inheritance_options()) ? sanitize_key( $input['short_description_inheritance'] ) : $defaults['short_description_inheritance'];

        $sanitized_input['sku_prefix'] = isset( $input['sku_prefix'] ) ? sanitize_text_field( $input['sku_prefix'] ) : $defaults['sku_prefix'];
        $sanitized_input['sku_suffix'] = isset( $input['sku_suffix'] ) ? sanitize_text_field( $input['sku_suffix'] ) : $defaults['sku_suffix'];
        
        if ( 'delete' === $sanitized_input['action_on_variable'] ) {
             add_settings_error(
                'vts_settings_notices', 
                'delete_warning',       
                __( 'Warning: Selecting "Delete" for the original variable product is a destructive action and cannot be undone. Please be cautious.', 'woocommerce-variable-to-simple-converter' ), 
                'warning'               
            );
        }
        
        return $sanitized_input;
    }

    private function get_valid_action_options() {
        return array('do_nothing' => 1, 'draft' => 1, 'private' => 1, 'delete' => 1);
    }
    private function get_valid_status_options() {
        return array('publish' => 1, 'draft' => 1, 'pending' => 1);
    }
    private function get_valid_name_format_options() {
        return array('parent_plus_attributes' => 1, 'parent_only' => 1, 'attributes_only' => 1, 'parent_attributes_in_parentheses' => 1);
    }
    private function get_valid_description_inheritance_options() {
        return array('variation_else_parent' => 1, 'variation_only' => 1, 'parent_only' => 1, 'empty' => 1);
    }
    private function get_valid_short_desc_inheritance_options() {
        return array('parent_short' => 1, 'empty' => 1, 'variation_description_as_short' => 1);
    }

    public function render_action_on_variable_field() {
        $options = vts_get_settings();
        $value = isset($options['action_on_variable']) ? $options['action_on_variable'] : 'do_nothing';
        ?>
        <select name="<?php echo esc_attr( $this->option_name ); ?>[action_on_variable]">
            <option value="do_nothing" <?php selected( $value, 'do_nothing' ); ?>><?php esc_html_e( 'Do Nothing', 'woocommerce-variable-to-simple-converter' ); ?></option>
            <option value="draft" <?php selected( $value, 'draft' ); ?>><?php esc_html_e( 'Change Status to Draft', 'woocommerce-variable-to-simple-converter' ); ?></option>
            <option value="private" <?php selected( $value, 'private' ); ?>><?php esc_html_e( 'Change Status to Private', 'woocommerce-variable-to-simple-converter' ); ?></option>
            <option value="delete" <?php selected( $value, 'delete' ); ?>><?php esc_html_e( 'Delete (Caution: Data Loss!)', 'woocommerce-variable-to-simple-converter' ); ?></option>
        </select>
        <p class="description">
            <?php esc_html_e( 'What should happen to the original variable product after all its variations are processed?', 'woocommerce-variable-to-simple-converter' ); ?>
            <?php if ('delete' === $value) : ?>
                <br><strong style="color:red;"><?php esc_html_e( 'Deleting the original product is irreversible.', 'woocommerce-variable-to-simple-converter' ); ?></strong>
            <?php endif; ?>
        </p>
        <?php
    }

    public function render_new_product_status_field() {
        $options = vts_get_settings();
        $value = isset($options['new_product_status']) ? $options['new_product_status'] : 'publish';
        ?>
        <select name="<?php echo esc_attr( $this->option_name ); ?>[new_product_status]">
            <option value="publish" <?php selected( $value, 'publish' ); ?>><?php esc_html_e( 'Published', 'woocommerce-variable-to-simple-converter' ); ?></option>
            <option value="draft" <?php selected( $value, 'draft' ); ?>><?php esc_html_e( 'Draft', 'woocommerce-variable-to-simple-converter' ); ?></option>
            <option value="pending" <?php selected( $value, 'pending' ); ?>><?php esc_html_e( 'Pending Review', 'woocommerce-variable-to-simple-converter' ); ?></option>
        </select>
        <p class="description"><?php esc_html_e( 'Default status for newly created simple products.', 'woocommerce-variable-to-simple-converter' ); ?></p>
        <?php
    }

    public function render_new_product_name_format_field() {
        $options = vts_get_settings();
        $value = isset($options['new_product_name_format']) ? $options['new_product_name_format'] : 'parent_plus_attributes';
        ?>
        <select name="<?php echo esc_attr( $this->option_name ); ?>[new_product_name_format]">
            <option value="parent_plus_attributes" <?php selected( $value, 'parent_plus_attributes' ); ?>><?php esc_html_e( 'Parent Name - Attributes (e.g., T-Shirt - Color: Blue)', 'woocommerce-variable-to-simple-converter' ); ?></option>
            <option value="parent_only" <?php selected( $value, 'parent_only' ); ?>><?php esc_html_e( 'Parent Name Only (e.g., T-Shirt)', 'woocommerce-variable-to-simple-converter' ); ?></option>
            <option value="attributes_only" <?php selected( $value, 'attributes_only' ); ?>><?php esc_html_e( 'Attributes Only (e.g., Color: Blue - Size: Large)', 'woocommerce-variable-to-simple-converter' ); ?></option>
            <option value="parent_attributes_in_parentheses" <?php selected( $value, 'parent_attributes_in_parentheses' ); ?>><?php esc_html_e( 'Parent Name (Attributes) (e.g., T-Shirt (Color: Blue))', 'woocommerce-variable-to-simple-converter' ); ?></option>
        </select>
        <p class="description"><?php esc_html_e( 'Select how the name for the new simple products should be constructed.', 'woocommerce-variable-to-simple-converter' ); ?></p>
        <?php
    }

    public function render_description_inheritance_field() {
        $options = vts_get_settings();
        $value = isset($options['description_inheritance']) ? $options['description_inheritance'] : 'variation_else_parent';
        ?>
        <select name="<?php echo esc_attr( $this->option_name ); ?>[description_inheritance]">
            <option value="variation_else_parent" <?php selected( $value, 'variation_else_parent' ); ?>><?php esc_html_e( 'Use Variation Description (fallback to Parent if empty)', 'woocommerce-variable-to-simple-converter' ); ?></option>
            <option value="variation_only" <?php selected( $value, 'variation_only' ); ?>><?php esc_html_e( 'Use Variation Description Only (can be empty)', 'woocommerce-variable-to-simple-converter' ); ?></option>
            <option value="parent_only" <?php selected( $value, 'parent_only' ); ?>><?php esc_html_e( 'Always Use Parent Description', 'woocommerce-variable-to-simple-converter' ); ?></option>
            <option value="empty" <?php selected( $value, 'empty' ); ?>><?php esc_html_e( 'Leave Main Description Empty', 'woocommerce-variable-to-simple-converter' ); ?></option>
        </select>
        <p class="description"><?php esc_html_e( 'Select the source for the main description of the new simple products.', 'woocommerce-variable-to-simple-converter' ); ?></p>
        <?php
    }

    public function render_short_description_inheritance_field() {
        $options = vts_get_settings();
        $value = isset($options['short_description_inheritance']) ? $options['short_description_inheritance'] : 'parent_short';
        ?>
        <select name="<?php echo esc_attr( $this->option_name ); ?>[short_description_inheritance]">
            <option value="parent_short" <?php selected( $value, 'parent_short' ); ?>><?php esc_html_e( 'Use Parent\'s Short Description', 'woocommerce-variable-to-simple-converter' ); ?></option>
            <option value="empty" <?php selected( $value, 'empty' ); ?>><?php esc_html_e( 'Leave Short Description Empty', 'woocommerce-variable-to-simple-converter' ); ?></option>
            <option value="variation_description_as_short" <?php selected( $value, 'variation_description_as_short' ); ?>><?php esc_html_e( 'Use Variation\'s Main Description as Short Description', 'woocommerce-variable-to-simple-converter' ); ?></option>
        </select>
        <p class="description"><?php esc_html_e( 'Select the source for the short description of the new simple products.', 'woocommerce-variable-to-simple-converter' ); ?></p>
        <?php
    }

    public function render_sku_prefix_field() {
        $options = vts_get_settings();
        $value = isset($options['sku_prefix']) ? $options['sku_prefix'] : '';
        ?>
        <input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[sku_prefix]" value="<?php echo esc_attr( $value ); ?>" class="regular-text" />
        <p class="description"><?php esc_html_e( 'Prefix for generated SKUs (e.g., if variation SKU is empty).', 'woocommerce-variable-to-simple-converter' ); ?></p>
        <?php
    }

    public function render_sku_suffix_field() {
        $options = vts_get_settings();
        $value = isset($options['sku_suffix']) ? $options['sku_suffix'] : '-sc';
        ?>
        <input type="text" name="<?php echo esc_attr( $this->option_name ); ?>[sku_suffix]" value="<?php echo esc_attr( $value ); ?>" class="regular-text" />
        <p class="description"><?php esc_html_e( 'Suffix for generated SKUs (e.g., to ensure uniqueness). Example: "-SC" for Simple Converted.', 'woocommerce-variable-to-simple-converter' ); ?></p>
        <?php
    }

}
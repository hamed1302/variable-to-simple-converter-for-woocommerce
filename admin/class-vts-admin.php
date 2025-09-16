<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class VTS_Admin {

    private static $_instance = null;
    private $bulk_converter_hook_suffix = '';
    private $product_edit_tab_target = 'vts_converter_product_data_panel';
    private $log_page_hook_suffix = '';

    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_pages' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        
        add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_converter_product_data_tab' ) );
        add_action( 'woocommerce_product_data_panels', array( $this, 'converter_product_data_panel_content' ) );
    }

    public function add_admin_pages() {
        $this->bulk_converter_hook_suffix = add_menu_page(
            __( 'Variation Converter', 'woocommerce-variable-to-simple-converter' ),
            __( 'Variation Converter', 'woocommerce-variable-to-simple-converter' ),
            'manage_woocommerce',
            VTS_CONVERTER_TOP_LEVEL_SLUG,
            array( $this, 'render_bulk_converter_page' ),
            'dashicons-randomize',
            58
        );

        add_submenu_page(
            VTS_CONVERTER_TOP_LEVEL_SLUG,
            __( 'Bulk Converter', 'woocommerce-variable-to-simple-converter' ),
            __( 'Bulk Converter', 'woocommerce-variable-to-simple-converter' ),
            'manage_woocommerce',
            VTS_CONVERTER_TOP_LEVEL_SLUG,
            array( $this, 'render_bulk_converter_page' )
        );

        $this->log_page_hook_suffix = add_submenu_page(
            VTS_CONVERTER_TOP_LEVEL_SLUG,
            __( 'Conversion Log', 'woocommerce-variable-to-simple-converter' ),
            __( 'Conversion Log', 'woocommerce-variable-to-simple-converter' ),
            'manage_woocommerce',
            'vts-conversion-log',
            array( $this, 'render_conversion_log_page' )
        );
    }
    
    public function enqueue_scripts( $hook_suffix ) {
        global $post_type, $post;

        if ( ('post.php' === $hook_suffix && isset($post->post_type) && 'product' === $post->post_type) || 
             ('post-new.php' === $hook_suffix && isset($_GET['post_type']) && 'product' === $_GET['post_type']) ) {
            
            wp_enqueue_style( 'vts-admin-style', VTS_CONVERTER_PLUGIN_URL . 'admin/assets/css/vts-admin-style.css', array(), VTS_CONVERTER_VERSION );
            wp_enqueue_script( 'vts-admin-single-script', VTS_CONVERTER_PLUGIN_URL . 'admin/assets/js/vts-admin-single-script.js', array( 'jquery', 'wp-util' ), VTS_CONVERTER_VERSION, true );

            $product_id = $post ? $post->ID : 0;
            $product_object_for_script = $product_id ? wc_get_product( $product_id ) : null;
            $is_variable = $product_object_for_script && $product_object_for_script->is_type('variable');

            wp_localize_script(
                'vts-admin-single-script', 
                'vts_single_params',      
                array(
                    'ajax_url'              => admin_url( 'admin-ajax.php' ),
                    'nonce'                 => wp_create_nonce( 'vts_convert_variations_nonce' ),
                    'product_id'            => $product_id,
                    'is_variable_product'   => $is_variable,
                    'tab_target'            => $this->product_edit_tab_target, 
                    'text_converting'       => esc_html__( 'Converting...', 'woocommerce-variable-to-simple-converter' ),
                    'text_convert_button'   => esc_html__( 'Convert This Product\'s Variations to Simple Products', 'woocommerce-variable-to-simple-converter' ),
                    'text_confirm_conversion' => esc_html__( 'Are you sure you want to convert all variations of this product to simple products? This action cannot be undone easily for this product.', 'woocommerce-variable-to-simple-converter' ),
                    'text_conversion_complete' => esc_html__( 'Conversion Process Complete', 'woocommerce-variable-to-simple-converter' ),
                    'text_edit_product'     => esc_html__( 'Edit new product', 'woocommerce-variable-to-simple-converter' ),
                    'text_error_occurred'   => esc_html__( 'An error occurred.', 'woocommerce-variable-to-simple-converter' ),
                    'text_original_deleted' => esc_html__( 'Original Product Deleted', 'woocommerce-variable-to-simple-converter' ),
                )
            );
        }

        $is_plugin_main_page = ($hook_suffix === $this->bulk_converter_hook_suffix || $hook_suffix === 'toplevel_page_' . VTS_CONVERTER_TOP_LEVEL_SLUG);
        $is_log_page = ($hook_suffix === $this->log_page_hook_suffix);
        $is_settings_page = (isset($_GET['page']) && $_GET['page'] === 'vts-converter-settings');

        if ( $is_plugin_main_page || $is_log_page || $is_settings_page ) { 
            wp_enqueue_style( 'vts-admin-style', VTS_CONVERTER_PLUGIN_URL . 'admin/assets/css/vts-admin-style.css', array(), VTS_CONVERTER_VERSION );
        }
            
        if ( $is_plugin_main_page ) { 
            wp_enqueue_script( 'vts-bulk-script', VTS_CONVERTER_PLUGIN_URL . 'admin/assets/js/vts-bulk-script.js', array( 'jquery', 'wp-util' ), VTS_CONVERTER_VERSION, true );
            wp_localize_script(
                'vts-bulk-script',
                'vts_bulk_params',
                array(
                    'ajax_url'                  => admin_url( 'admin-ajax.php' ),
                    'nonce'                     => wp_create_nonce( 'vts_bulk_convert_nonce' ),
                    'ajax_action_batch'         => 'vts_process_conversion_batch',
                    'text_converting_selected'  => esc_html__( 'Preparing to convert selected products...', 'woocommerce-variable-to-simple-converter' ),
                    'text_convert_selected_button' => esc_html__( 'Convert Selected Products to Simple Products', 'woocommerce-variable-to-simple-converter' ),
                    'text_no_products_selected' => esc_html__( 'Please select at least one product to convert.', 'woocommerce-variable-to-simple-converter' ),
                    'text_confirm_bulk_conversion' => esc_html__( 'Are you sure you want to convert variations for all selected products? This action will be performed on multiple products.', 'woocommerce-variable-to-simple-converter' ),
                    'text_conversion_summary'   => esc_html__( 'Overall Conversion Summary', 'woocommerce-variable-to-simple-converter' ),
                    'text_error_occurred'       => esc_html__( 'An error occurred during bulk processing.', 'woocommerce-variable-to-simple-converter' ),
                    'text_edit_product'         => esc_html__( 'Edit Product', 'woocommerce-variable-to-simple-converter' ),
                    'text_processing_batch_of'  => esc_html__( 'Processing batch {current_batch_num} of {total_batches_num}...', 'woocommerce-variable-to-simple-converter' ),
                    'text_processing_products_overall' => esc_html__( 'Processed {processed_count} of {total_count} products.', 'woocommerce-variable-to-simple-converter' ),
                    'text_all_batches_complete' => esc_html__( 'All batches processed! Review the results below.', 'woocommerce-variable-to-simple-converter' ),
                    'text_batch_failed_contact_support' => esc_html__( 'A batch failed to process. Please check your server error logs or the browser console for more details and try again. If the problem persists, contact support.', 'woocommerce-variable-to-simple-converter' ),
                    'text_starting_conversion' => esc_html__('Starting conversion process...', 'woocommerce-variable-to-simple-converter'),
                    'text_cancelling_conversion' => esc_html__('Cancelling conversion...', 'woocommerce-variable-to-simple-converter'),
                    'text_conversion_cancelled' => esc_html__('Conversion cancelled by user.', 'woocommerce-variable-to-simple-converter'),
                    'text_button_cancel' => esc_html__('Cancel Batch Process', 'woocommerce-variable-to-simple-converter'),
                    'text_button_processing' => esc_html__('Processing... Please Wait', 'woocommerce-variable-to-simple-converter'),
                    'text_variations_converted' => esc_html__( 'Total Variations Successfully Converted', 'woocommerce-variable-to-simple-converter' ),
                    'text_variations_skipped' => esc_html__( 'Total Variations Skipped (duplicates, etc.)', 'woocommerce-variable-to-simple-converter' ),
                    'text_variations_errored' => esc_html__( 'Total Errors During Variation Conversion', 'woocommerce-variable-to-simple-converter' ),
                    'text_products_successfully_processed' => esc_html__( 'Total Products Fully Processed', 'woocommerce-variable-to-simple-converter' ),
                    'text_products_failed' => esc_html__( 'Total Products Failed (product or batch error)', 'woocommerce-variable-to-simple-converter' ),
                )
            );
        }
    }

    public function add_converter_product_data_tab( $tabs ) {
        $tabs['vts_converter'] = array(
            'label'    => __( 'Variation Converter', 'woocommerce-variable-to-simple-converter' ),
            'target'   => $this->product_edit_tab_target,
            'class'    => array( 'show_if_variable' ), 
            'priority' => 100, 
        );
        return $tabs;
    }

    public function converter_product_data_panel_content() {
        global $post, $product_object; 
        ?>
        <div id="<?php echo esc_attr($this->product_edit_tab_target); ?>" class="panel woocommerce_options_panel">
            <div class="options_group" id="vts_single_converter_tool">
                <?php if ( $product_object && $product_object->is_type( 'variable' ) ) : ?>
                    <p class="form-field">
                        <label for="vts_convert_variations_button"><?php esc_html_e( 'Convert to Simple Products', 'woocommerce-variable-to-simple-converter' ); ?></label>
                        <button type="button" class="button button-primary" id="vts_convert_variations_button" data-product_id="<?php echo esc_attr( $post->ID ); ?>">
                            <?php esc_html_e( 'Convert This Product\'s Variations to Simple Products', 'woocommerce-variable-to-simple-converter' ); ?>
                        </button>
                        <span class="spinner" style="float: none; visibility: hidden; margin-left: 5px;"></span>
                    </p>
                    <p class="description">
                        <?php esc_html_e( 'Click this button to convert each variation of this product into a new, individual simple product. The new products will inherit data like price, SKU, images, and attributes from their source variation.', 'woocommerce-variable-to-simple-converter' ); ?>
                    </p>
                    <div id="vts_single_conversion_feedback" style="margin-top: 10px;"></div>
                <?php else : ?>
                    <p><?php esc_html_e( 'This tool is only available for Variable Products. Once you set the product type to "Variable" and save, this tool will be active.', 'woocommerce-variable-to-simple-converter' ); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
    
    public function render_bulk_converter_page() {
        $search_term = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
        $category_filter_id = isset( $_GET['product_cat_filter'] ) ? absint( $_GET['product_cat_filter'] ) : 0; 
        $stock_status_filter = isset( $_GET['stock_status_filter'] ) ? sanitize_text_field( wp_unslash( $_GET['stock_status_filter'] ) ) : '';
        ?>
        <div class="wrap" id="vts_bulk_converter_page">
            <h1><?php esc_html_e( 'Bulk Variation to Simple Product Converter', 'woocommerce-variable-to-simple-converter' ); ?></h1>
            <p><?php esc_html_e( 'Select variable products from the list below to convert their variations into individual simple products.', 'woocommerce-variable-to-simple-converter' ); ?></p>

            <div id="vts_overall_progress_area" style="margin-bottom:20px; display:none; padding: 15px; border: 1px solid #ccd0d4; background-color: #fdfdfd;">
                <h3 id="vts_overall_progress_title" style="margin-top:0;"></h3>
                <progress id="vts_overall_progress_bar" value="0" max="100" style="width:100%; height: 25px; margin-bottom: 5px;"></progress>
                <p id="vts_overall_progress_text" style="text-align: center; font-weight: bold; margin-bottom: 5px;"></p>
                <p id="vts_current_batch_progress_text" style="text-align: center; font-style: italic;"></p>
            </div>

            <div id="vts_bulk_conversion_feedback" style="margin-top: 10px; margin-bottom:20px; max-height: 400px; overflow-y: auto; border: 1px solid #eee; padding: 10px; background: #f9f9f9; min-height: 50px;"></div>

            <form id="vts-filters-form" method="GET">
                <input type="hidden" name="page" value="<?php echo esc_attr( VTS_CONVERTER_TOP_LEVEL_SLUG ); ?>" />
                
                <div class="vts-filters-wrapper" style="margin-bottom: 20px; padding: 15px; background-color: #fff; border: 1px solid #ccd0d4;">
                    <h2 style="margin-top:0;"><?php esc_html_e('Filters', 'woocommerce-variable-to-simple-converter');?></h2>
                    <table class="form-table">
                        <tbody>
                            <tr>
                                <th scope="row"><label for="vts-search-input"><?php esc_html_e( 'Search Product Name', 'woocommerce-variable-to-simple-converter' ); ?></label></th>
                                <td><input type="search" id="vts-search-input" name="s" value="<?php echo esc_attr( $search_term ); ?>" style="width: 25em;" /></td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="vts-category-filter"><?php esc_html_e( 'Filter by Category', 'woocommerce-variable-to-simple-converter' ); ?></label></th>
                                <td>
                                    <?php
                                    wp_dropdown_categories( array(
                                        'show_option_all' => esc_html__( 'All Categories', 'woocommerce-variable-to-simple-converter' ),
                                        'taxonomy'        => 'product_cat',
                                        'name'            => 'product_cat_filter',
                                        'orderby'         => 'name',
                                        'selected'        => $category_filter_id,
                                        'hierarchical'    => true,
                                        'show_count'      => true,
                                        'hide_empty'      => false,
                                        'value_field'     => 'term_id', 
                                    ) );
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="vts-stock-status-filter"><?php esc_html_e( 'Filter by Stock Status', 'woocommerce-variable-to-simple-converter' ); ?></label></th>
                                <td>
                                    <select id="vts-stock-status-filter" name="stock_status_filter">
                                        <option value="" <?php selected( $stock_status_filter, '' ); ?>><?php esc_html_e( 'All Stock Statuses', 'woocommerce-variable-to-simple-converter' ); ?></option>
                                        <option value="instock" <?php selected( $stock_status_filter, 'instock' ); ?>><?php esc_html_e( 'In stock', 'woocommerce-variable-to-simple-converter' ); ?></option>
                                        <option value="outofstock" <?php selected( $stock_status_filter, 'outofstock' ); ?>><?php esc_html_e( 'Out of stock', 'woocommerce-variable-to-simple-converter' ); ?></option>
                                        <option value="onbackorder" <?php selected( $stock_status_filter, 'onbackorder' ); ?>><?php esc_html_e( 'On backorder', 'woocommerce-variable-to-simple-converter' ); ?></option>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p>
                        <input type="submit" value="<?php esc_attr_e( 'Apply Filters', 'woocommerce-variable-to-simple-converter' ); ?>" class="button">
                        <a href="<?php echo esc_url(admin_url('admin.php?page=' . VTS_CONVERTER_TOP_LEVEL_SLUG)); ?>" class="button"><?php esc_html_e('Clear Filters', 'woocommerce-variable-to-simple-converter'); ?></a>
                    </p>
                </div>
            </form>

            <?php
            $variable_products_query_args = array(
                'type'   => 'variable', 
                'limit'  => -1, 
                'status' => array('publish', 'private', 'draft', 'pending'), 
                'orderby' => 'title', 
                'order' => 'ASC',
                'tax_query' => array(), 
            );

            if ( ! empty( $search_term ) ) { $variable_products_query_args['s'] = $search_term; }
            if ( ! empty( $category_filter_id ) ) {
                $variable_products_query_args['tax_query'][] = array(
                    'taxonomy' => 'product_cat', 
                    'field'    => 'term_id', 
                    'terms'    => $category_filter_id, 
                );
            }
            if ( ! empty( $stock_status_filter ) ) { $variable_products_query_args['stock_status'] = $stock_status_filter; }
            if ( empty($variable_products_query_args['tax_query']) ) { unset($variable_products_query_args['tax_query']);}
            
            $variable_products = wc_get_products( $variable_products_query_args );
            ?>

            <form id="vts-bulk-converter-form" method="post">
                <?php if ( ! empty( $variable_products ) ) : ?>
                    <p>
                        <button type="button" id="vts_bulk_convert_selected_button" class="button button-primary">
                            <?php esc_html_e( 'Convert Selected Products to Simple Products', 'woocommerce-variable-to-simple-converter' ); ?>
                        </button>
                        <button type="button" id="vts_cancel_batch_button" class="button" style="display:none; margin-left: 10px;"><?php esc_html_e( 'Cancel Batch Process', 'woocommerce-variable-to-simple-converter' ); ?></button>
                        <span class="spinner" id="vts_bulk_spinner" style="float: none; visibility: hidden; margin-left: 5px; vertical-align: middle;"></span>
                    </p>
                    <table class="wp-list-table widefat fixed striped products">
                        <thead>
                            <tr>
                                <td id="cb" class="manage-column column-cb check-column"><label class="screen-reader-text" for="vts-select-all-products"><?php esc_html_e( 'Select All', 'woocommerce-variable-to-simple-converter' ); ?></label><input type="checkbox" id="vts-select-all-products"></td>
                                <th scope="col" id="name" class="manage-column column-name column-primary"><?php esc_html_e( 'Name', 'woocommerce-variable-to-simple-converter' ); ?></th>
                                <th scope="col" id="sku" class="manage-column column-sku"><?php esc_html_e( 'SKU', 'woocommerce-variable-to-simple-converter' ); ?></th>
                                <th scope="col" id="variation_attributes" class="manage-column column-variation-attributes"><?php esc_html_e( 'Variation Attributes', 'woocommerce-variable-to-simple-converter' ); ?></th>
                                <th scope="col" id="variations_count" class="manage-column column-variations_count"><?php esc_html_e( 'Variations Count', 'woocommerce-variable-to-simple-converter' ); ?></th>
                                <th scope="col" id="status" class="manage-column column-status"><?php esc_html_e( 'Status', 'woocommerce-variable-to-simple-converter' ); ?></th>
                            </tr>
                        </thead>
                        <tbody id="the-list">
                            <?php foreach ( $variable_products as $product_item ) : ?>
                                <?php
                                if ( ! is_a( $product_item, 'WC_Product_Variable' ) ) { continue; }
                                $product_id = $product_item->get_id();
                                $product_name = $product_item->get_name();
                                $product_sku = $product_item->get_sku() ? $product_item->get_sku() : '&mdash;';
                                $variations_count = count( $product_item->get_children() );
                                $product_status_slug = $product_item->get_status(); 
                                $product_status_display = function_exists('wc_get_product_status_name') ? wc_get_product_status_name( $product_status_slug ) : ucfirst($product_status_slug);
                                $edit_link = get_edit_post_link( $product_id );

                                $variation_attributes_data = $product_item->get_variation_attributes(); 
                                $attribute_labels_for_table = array();
                                if ( !empty($variation_attributes_data) && is_array($variation_attributes_data) ) {
                                    foreach ( array_keys($variation_attributes_data) as $taxonomy_name ) {
                                        $attribute_labels_for_table[] = wc_attribute_label( $taxonomy_name, $product_item );
                                    }
                                }
                                $attributes_display_string = !empty($attribute_labels_for_table) ? implode(', ', $attribute_labels_for_table) : esc_html__('N/A', 'woocommerce-variable-to-simple-converter');
                                ?>
                                <tr id="product-<?php echo esc_attr( $product_id ); ?>">
                                    <th scope="row" class="check-column">
                                        <label class="screen-reader-text" for="cb-select-<?php echo esc_attr( $product_id ); ?>">
                                            <?php 
                                            printf( esc_html__( 'Select %s', 'woocommerce-variable-to-simple-converter' ), esc_html( $product_name ) ); 
                                            ?>
                                        </label>
                                        <input type="checkbox" name="product_ids[]" id="cb-select-<?php echo esc_attr( $product_id ); ?>" value="<?php echo esc_attr( $product_id ); ?>" class="vts-product-checkbox">
                                    </th>
                                    <td class="name column-name column-primary">
                                        <strong>
                                            <?php 
                                            $edit_aria_label = sprintf( esc_attr__( '“%s” (Edit)', 'woocommerce-variable-to-simple-converter' ), esc_attr($product_name) );
                                            ?>
                                            <a class="row-title" href="<?php echo esc_url( $edit_link ); ?>" aria-label="<?php echo $edit_aria_label; ?>"><?php echo esc_html( $product_name ); ?></a>
                                        </strong>
                                    </td>
                                    <td class="sku column-sku"><?php echo esc_html( $product_sku ); ?></td>
                                    <td class="variation_attributes column-variation-attributes"><?php echo esc_html( $attributes_display_string ); ?></td>
                                    <td class="variations_count column-variations_count"><?php echo esc_html( $variations_count ); ?></td>
                                    <td class="status column-status"><?php echo esc_html( $product_status_display ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                         <tfoot>
                            <tr>
                                <td class="manage-column column-cb check-column"><label class="screen-reader-text" for="vts-select-all-products-footer"><?php esc_html_e( 'Select All', 'woocommerce-variable-to-simple-converter' ); ?></label><input type="checkbox" id="vts-select-all-products-footer"></td>
                                <th scope="col" class="manage-column column-name column-primary"><?php esc_html_e( 'Name', 'woocommerce-variable-to-simple-converter' ); ?></th>
                                <th scope="col" class="manage-column column-sku"><?php esc_html_e( 'SKU', 'woocommerce-variable-to-simple-converter' ); ?></th>
                                <th scope="col" class="manage-column column-variation-attributes"><?php esc_html_e( 'Variation Attributes', 'woocommerce-variable-to-simple-converter' ); ?></th>
                                <th scope="col" class="manage-column column-variations_count"><?php esc_html_e( 'Variations Count', 'woocommerce-variable-to-simple-converter' ); ?></th>
                                <th scope="col" class="manage-column column-status"><?php esc_html_e( 'Status', 'woocommerce-variable-to-simple-converter' ); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                    <p>
                         <button type="button" id="vts_bulk_convert_selected_button_footer" class="button button-primary">
                            <?php esc_html_e( 'Convert Selected Products to Simple Products', 'woocommerce-variable-to-simple-converter' ); ?>
                        </button>
                         <span class="spinner" id="vts_bulk_spinner_footer" style="float: none; visibility: hidden; margin-left: 5px; vertical-align: middle;"></span>
                    </p>
                <?php else : ?>
                     <p><?php esc_html_e( 'No variable products found matching your filter criteria.', 'woocommerce-variable-to-simple-converter' ); ?></p>
                <?php endif; ?>
            </form>
        </div>
        <?php
    }

    public function render_conversion_log_page() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'woocommerce-variable-to-simple-converter' ) );
        }

        $log_list_table = new VTS_Conversion_Log_List_Table();
        $log_list_table->prepare_items();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Conversion Log', 'woocommerce-variable-to-simple-converter' ); ?></h1>
            <p><?php esc_html_e( 'This log shows the history of variable product to simple product conversions.', 'woocommerce-variable-to-simple-converter' ); ?></p>
            
            <form id="vts-log-list-form" method="get">
                <input type="hidden" name="page" value="<?php echo isset($_REQUEST['page']) ? esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) ) : ''; ?>" /> 
                <?php
                $log_list_table->display(); 
                ?>
            </form>
        </div>
        <?php
    }

}
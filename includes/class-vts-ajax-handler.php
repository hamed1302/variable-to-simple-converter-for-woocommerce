<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class VTS_Ajax_Handler {

    private static $_instance = null;

    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    private function __construct() {
        add_action( 'wp_ajax_vts_convert_variations', array( $this, 'handle_convert_variations' ) );
        add_action( 'wp_ajax_vts_process_conversion_batch', array( $this, 'handle_bulk_convert_variations_batch' ) );
    }

    public function handle_convert_variations() {
        check_ajax_referer( 'vts_convert_variations_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_products' ) ) {
            wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'woocommerce-variable-to-simple-converter' ) ) );
            return;
        }

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

        if ( ! $product_id ) {
            wp_send_json_error( array( 'message' => __( 'Invalid Product ID.', 'woocommerce-variable-to-simple-converter' ) ) );
            return;
        }

        $results = $this->process_single_product_conversion( $product_id );
        
        if (isset($results['error']) && $results['error']) {
             wp_send_json_error( array( 'message' => $results['error'] ) );
        } else {
            wp_send_json_success( $results );
        }
    }

    private function process_single_product_conversion( $product_id ) {
        $variable_product = wc_get_product( $product_id );
        $current_user_id = get_current_user_id(); 

        if ( ! $variable_product || ! $variable_product->is_type( 'variable' ) ) {
            if (function_exists('vts_add_conversion_log_entry')) {
                vts_add_conversion_log_entry(array(
                    'parent_product_id'     => $product_id,
                    'parent_product_name'   => 'N/A (Product not found or not variable)',
                    'variation_id'          => 0,
                    'status'                => 'error',
                    'message'               => 'Attempt to process non-variable product or product not found. Product ID: ' . $product_id,
                    'user_id'               => $current_user_id
                ));
            }
            return array( 
                'product_id'    => $product_id,
                'product_name'  => 'Product ID ' . $product_id, 
                'error' => __( 'Product is not a variable product or not found.', 'woocommerce-variable-to-simple-converter' ),
                'success_count' => 0, 'skipped_count' => 0, 'error_count' => 1, 'messages' => []
            );
        }

        $parent_product_name = $variable_product->get_name();
        $product_report = array(
            'product_id'    => $product_id,
            'product_name'  => $parent_product_name,
            'success_count' => 0,
            'skipped_count' => 0,
            'error_count'   => 0,
            'messages'      => array(),
            'original_product_deleted' => false,
        );

        $variations = $variable_product->get_children();

        if ( empty( $variations ) ) {
            $product_report['messages'][] = array(
                'type'    => 'info',
                'text'    => __( 'This variable product has no variations to convert.', 'woocommerce-variable-to-simple-converter' ),
            );
            if (function_exists('vts_add_conversion_log_entry')) {
                vts_add_conversion_log_entry(array(
                    'parent_product_id' => $product_id,
                    'parent_product_name' => $parent_product_name,
                    'variation_id'      => 0, 
                    'status'            => 'info',
                    'message'           => __( 'No variations found to convert for this product.', 'woocommerce-variable-to-simple-converter' ),
                    'user_id'           => $current_user_id
                ));
            }
            $product_report['summary_message'] = __( 'No variations found.', 'woocommerce-variable-to-simple-converter' );
            return $product_report;
        }
        
        $converter = new VTS_Converter(); 

        foreach ( $variations as $variation_id ) {
            $variation = wc_get_product( $variation_id );
            $log_entry_data = array(
                'parent_product_id'     => $product_id,
                'parent_product_name'   => $parent_product_name,
                'variation_id'          => $variation_id,
                'variation_attributes'  => ($variation && $variation->is_type('variation') && function_exists('vts_get_formatted_variation_attributes_for_log')) ? vts_get_formatted_variation_attributes_for_log($variation) : 'N/A',
                'user_id'               => $current_user_id,
                'new_simple_product_id' => null, 
                'new_simple_product_name' => null,
            );

            if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
                $product_report['error_count']++;
                /* translators: %s: Skipped variation ID. */
                $message_text = sprintf( __( 'Skipped invalid variation ID: %s.', 'woocommerce-variable-to-simple-converter' ), $variation_id );
                $product_report['messages'][] = array('type' => 'error', 'text' => $message_text );
                
                if (function_exists('vts_add_conversion_log_entry')) {
                    $log_entry_data['status'] = 'error';
                    $log_entry_data['message'] = 'Invalid variation object or type for ID: ' . $variation_id;
                    vts_add_conversion_log_entry($log_entry_data);
                }
                continue;
            }

            $variation_display_name = wp_strip_all_tags( $variation->get_formatted_name() );

            $existing_simple_product_id = vts_find_product_by_meta( '_converted_from_variation_id', $variation_id );
            if ( $existing_simple_product_id ) {
                $product_report['skipped_count']++;
                /* translators: 1: Variation name, 2: Variation ID, 3: Existing simple product ID. */
                $message_text = sprintf(
                    __( 'Variation "%1$s" (#%2$s) was skipped. A simple product (#%3$s) converted from this variation already exists.', 'woocommerce-variable-to-simple-converter' ),
                    $variation_display_name, $variation_id, $existing_simple_product_id
                );
                $product_report['messages'][] = array('type' => 'warning', 'text' => $message_text);

                if (function_exists('vts_add_conversion_log_entry')) {
                    $log_entry_data['status'] = 'skipped';
                    $log_entry_data['message'] = 'Duplicate: Already converted to product ID ' . $existing_simple_product_id;
                    $log_entry_data['new_simple_product_id'] = $existing_simple_product_id;
                    $existing_simple_product = wc_get_product($existing_simple_product_id);
                    if ($existing_simple_product) {
                        $log_entry_data['new_simple_product_name'] = $existing_simple_product->get_name();
                    }
                    vts_add_conversion_log_entry($log_entry_data);
                }
                continue;
            }

            try {
                $new_simple_product_id = $converter->convert_variation_to_simple( $variation, $variable_product );
                if ( $new_simple_product_id && ! is_wp_error( $new_simple_product_id ) ) {
                    $new_product = wc_get_product($new_simple_product_id);
                    $new_product_name_for_log = $new_product ? $new_product->get_name() : 'N/A';
                    $product_report['success_count']++;
                    /* translators: 1: Variation name, 2: Variation ID, 3: New simple product name, 4: New simple product ID. */
                    $message_text = sprintf(
                        __( 'Variation "%1$s" (#%2$s) converted successfully to "%3$s" (#%4$s).', 'woocommerce-variable-to-simple-converter' ),
                        $variation_display_name, $variation_id, esc_html( $new_product_name_for_log ), $new_simple_product_id
                    );
                    $product_report['messages'][] = array(
                        'type' => 'success', 
                        'text' => $message_text,
                        'edit_link' => get_edit_post_link( $new_simple_product_id, 'raw' )
                    );

                    if (function_exists('vts_add_conversion_log_entry')) {
                        $log_entry_data['status'] = 'success';
                        $log_entry_data['new_simple_product_id'] = $new_simple_product_id;
                        $log_entry_data['new_simple_product_name'] = $new_product_name_for_log;
                        $log_entry_data['message'] = 'Conversion successful.';
                        vts_add_conversion_log_entry($log_entry_data);
                    }
                } else {
                    $product_report['error_count']++;
                    $error_message_text = is_wp_error( $new_simple_product_id ) ? $new_simple_product_id->get_error_message() : __( 'Unknown error during conversion.', 'woocommerce-variable-to-simple-converter' );
                    /* translators: 1: Variation name, 2: Variation ID, 3: Error message. */
                    $message_text = sprintf(
                        __( 'Error converting variation "%1$s" (#%2$s): %3$s', 'woocommerce-variable-to-simple-converter' ),
                        $variation_display_name, $variation_id, $error_message_text
                    );
                    $product_report['messages'][] = array('type' => 'error', 'text' => $message_text );
                    
                    if (function_exists('vts_add_conversion_log_entry')) {
                        $log_entry_data['status'] = 'error';
                        $log_entry_data['message'] = 'Conversion failed: ' . $error_message_text;
                        vts_add_conversion_log_entry($log_entry_data);
                    }
                }
            } catch ( Exception $e ) {
                $product_report['error_count']++;
                $exception_message = $e->getMessage();
                /* translators: 1: Variation name, 2: Variation ID, 3: Exception message. */
                $message_text = sprintf(
                    __( 'Exception converting variation "%1$s" (#%2$s): %3$s', 'woocommerce-variable-to-simple-converter' ),
                    $variation_display_name, $variation_id, $exception_message
                );
                $product_report['messages'][] = array('type' => 'error', 'text' => $message_text);

                if (function_exists('vts_add_conversion_log_entry')) {
                    $log_entry_data['status'] = 'error';
                    $log_entry_data['message'] = 'Exception: ' . $exception_message;
                    vts_add_conversion_log_entry($log_entry_data);
                }
            }
        }

        if ( $product_report['success_count'] > 0 || $product_report['skipped_count'] > 0 ) {
            $action_on_variable = vts_get_setting( 'action_on_variable' );
            if ( $action_on_variable !== 'do_nothing' ) {
                $current_variable_product_for_action = wc_get_product( $product_id ); 
                if ($current_variable_product_for_action) {
                    $original_product_name_for_msg = esc_html($current_variable_product_for_action->get_name());
                    switch ( $action_on_variable ) {
                        case 'draft':
                            $current_variable_product_for_action->set_status( 'draft' );
                            $current_variable_product_for_action->save();
                            /* translators: %s: Original product name. */
                            $product_report['messages'][] = array( 'type' => 'info', 'text' => sprintf( __( 'Original product "%s" status changed to Draft.', 'woocommerce-variable-to-simple-converter' ), $original_product_name_for_msg ) );
                            break;
                        case 'private':
                            $current_variable_product_for_action->set_status( 'private' );
                            $current_variable_product_for_action->save();
                            /* translators: %s: Original product name. */
                             $product_report['messages'][] = array( 'type' => 'info', 'text' => sprintf( __( 'Original product "%s" status changed to Private.', 'woocommerce-variable-to-simple-converter' ), $original_product_name_for_msg ) );
                            break;
                        case 'delete':
                            wp_delete_post( $product_id, true ); 
                            $product_report['original_product_deleted'] = true;
                            /* translators: 1: Original product name, 2: Original product ID. */
                             $product_report['messages'][] = array( 'type' => 'warning', 'text' => sprintf( __( 'Original product "%1$s" (#%2$d) has been deleted.', 'woocommerce-variable-to-simple-converter' ), $original_product_name_for_msg, $product_id ) );
                            break;
                    }
                }
            }
        }
        
        /* translators: 1: Product name, 2: Number of successes, 3: Number of skips, 4: Number of errors. */
        $product_report['summary_message'] = sprintf(
            __( 'Conversion finished for "%1$s". Success: %2$d, Skipped: %3$d, Errors: %4$d.', 'woocommerce-variable-to-simple-converter' ),
            esc_html($variable_product->get_name()),
            $product_report['success_count'],
            $product_report['skipped_count'],
            $product_report['error_count']
        );

        return $product_report;
    }

    public function handle_bulk_convert_variations_batch() {
        check_ajax_referer( 'vts_bulk_convert_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) { 
            wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this bulk action.', 'woocommerce-variable-to-simple-converter' ) ) );
            return;
        }

        $product_ids_batch = isset( $_POST['product_ids_batch'] ) && is_array( $_POST['product_ids_batch'] ) ? array_map( 'absint', $_POST['product_ids_batch'] ) : array();

        if ( empty( $product_ids_batch ) ) {
            wp_send_json_error( array( 'message' => __( 'No product IDs provided for this batch.', 'woocommerce-variable-to-simple-converter' ) ) );
            return;
        }

        $batch_processing_results = array(
            'product_reports'        => array(), 
            'total_success_in_batch' => 0,
            'total_skipped_in_batch' => 0,
            'total_errors_in_batch'  => 0,
        );

        foreach ( $product_ids_batch as $product_id ) {
            if ( empty( $product_id ) ) { 
                continue;
            }
            
            $single_product_report = $this->process_single_product_conversion( $product_id );
            $batch_processing_results['product_reports'][] = $single_product_report; 
            
            if ( ! isset( $single_product_report['error'] ) ) { 
                $batch_processing_results['total_success_in_batch'] += isset($single_product_report['success_count']) ? $single_product_report['success_count'] : 0;
                $batch_processing_results['total_skipped_in_batch'] += isset($single_product_report['skipped_count']) ? $single_product_report['skipped_count'] : 0;
                $batch_processing_results['total_errors_in_batch']  += isset($single_product_report['error_count']) ? $single_product_report['error_count'] : 0;
            } else {
                $batch_processing_results['total_errors_in_batch']++; 
            }
        }
        
        /* translators: 1: Number of products processed in this batch, 2: Number of variations converted, 3: Number of variations skipped, 4: Number of errors in variations. */
        $batch_processing_results['batch_summary_message'] = sprintf(
            __('Batch processed: %1$d product(s). Variations converted: %2$d. Skipped: %3$d. Errors in variations: %4$d.', 'woocommerce-variable-to-simple-converter'),
            count($product_ids_batch),
            $batch_processing_results['total_success_in_batch'],
            $batch_processing_results['total_skipped_in_batch'],
            $batch_processing_results['total_errors_in_batch']
        );

        wp_send_json_success( $batch_processing_results ); 
    }

}
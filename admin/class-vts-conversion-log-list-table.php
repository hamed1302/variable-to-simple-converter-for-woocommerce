<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class VTS_Conversion_Log_List_Table extends WP_List_Table {

    public function __construct() {
        parent::__construct( array(
            'singular' => __( 'Conversion Log Entry', 'woocommerce-variable-to-simple-converter' ),
            'plural'   => __( 'Conversion Log Entries', 'woocommerce-variable-to-simple-converter' ),
            'ajax'     => false,
        ) );
    }

    public function get_columns() {
        return array(
            'log_id'                  => esc_html__( 'Log ID', 'woocommerce-variable-to-simple-converter' ),
            'conversion_time'         => esc_html__( 'Time', 'woocommerce-variable-to-simple-converter' ),
            'user_id'                 => esc_html__( 'User', 'woocommerce-variable-to-simple-converter' ),
            'parent_product_info'     => esc_html__( 'Original Variable Product', 'woocommerce-variable-to-simple-converter' ),
            'variation_info'          => esc_html__( 'Variation', 'woocommerce-variable-to-simple-converter' ),
            'new_simple_product_info' => esc_html__( 'New Simple Product', 'woocommerce-variable-to-simple-converter' ),
            'status'                  => esc_html__( 'Status', 'woocommerce-variable-to-simple-converter' ),
            'message'                 => esc_html__( 'Message', 'woocommerce-variable-to-simple-converter' ),
        );
    }

    protected function get_sortable_columns() {
        return array(
            'log_id'          => array( 'log_id', true ),
            'conversion_time' => array( 'conversion_time', false ),
            'status'          => array( 'status', false ),
            'user_id'         => array( 'user_id', false ),
        );
    }

    public function prepare_items() {
        global $wpdb;
        $table_name = VTS_LOG_TABLE_NAME;

        $per_page     = $this->get_items_per_page( 'vts_logs_per_page', 20 );
        $current_page = $this->get_pagenum();
        
        $total_items  = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(log_id) FROM %i", $table_name ) );

        $this->set_pagination_args( array(
            'total_items' => $total_items,
            'per_page'    => $per_page,
        ) );

        $orderby = 'log_id';
        if ( ! empty( $_GET['orderby'] ) && array_key_exists( sanitize_key( $_GET['orderby'] ), $this->get_sortable_columns() ) ) {
            $orderby = sanitize_key( $_GET['orderby'] );
        }
        
        $order = 'DESC';
        if ( ! empty( $_GET['order'] ) && in_array( strtoupper( $_GET['order'] ), array( 'ASC', 'DESC' ) ) ) {
            $order = strtoupper( $_GET['order'] );
        }
        
        $offset = ( $current_page - 1 ) * $per_page;

        $this->items = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}vts_conversion_log ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d",
                $per_page,
                $offset
            ), ARRAY_A
        );

        $this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
    }

    public function column_default( $item, $column_name ) {
        if ( isset( $item[ $column_name ] ) ) {
            return esc_html( $item[ $column_name ] );
        }
        return '&mdash;';
    }

    public function column_log_id( $item ) {
        return '<strong>' . absint( $item['log_id'] ) . '</strong>';
    }

    public function column_user_id( $item ) {
        if ( ! empty( $item['user_id'] ) ) {
            $user = get_userdata( $item['user_id'] );
            if ( $user ) {
                return esc_html( $user->display_name ) . ' (ID: ' . absint( $item['user_id'] ) . ')';
            }
            return absint( $item['user_id'] );
        }
        return '&mdash;';
    }
    
    public function column_parent_product_info( $item ) {
        $output = '&mdash;';
        if ( ! empty( $item['parent_product_id'] ) ) {
            $product_name = ! empty( $item['parent_product_name'] ) ? $item['parent_product_name'] : ('Product #' . $item['parent_product_id']);
            $edit_link = get_edit_post_link( $item['parent_product_id'] );
            if ( $edit_link ) {
                $output = sprintf('<a href="%s">%s</a>', esc_url($edit_link), esc_html($product_name));
            } else {
                $output = esc_html($product_name);
            }
            $output .= ' (ID: ' . absint($item['parent_product_id']) . ')';
        }
        return $output;
    }

    public function column_variation_info( $item ) {
        $output = '&mdash;';
        if ( ! empty( $item['variation_id'] ) ) {
            $output = 'ID: ' . absint( $item['variation_id'] );
            if ( ! empty( $item['variation_attributes'] ) ) {
                $output .= '<br/><small>' . esc_html( $item['variation_attributes'] ) . '</small>';
            }
        }
        return $output;
    }
    
    public function column_new_simple_product_info( $item ) {
        $output = '&mdash;';
        if ( ! empty( $item['new_simple_product_id'] ) ) {
            $product_name = ! empty( $item['new_simple_product_name'] ) ? $item['new_simple_product_name'] : ('Product #' . $item['new_simple_product_id']);
            $edit_link = get_edit_post_link( $item['new_simple_product_id'] );
             if ( $edit_link ) {
                $output = sprintf('<a href="%s">%s</a>', esc_url($edit_link), esc_html($product_name));
            } else {
                $output = esc_html($product_name);
            }
            $output .= ' (ID: ' . absint($item['new_simple_product_id']) . ')';
        }
        return $output;
    }

    public function column_status( $item ) {
        $status = isset( $item['status'] ) ? $item['status'] : '';
        $color = '#2271b1';
        switch ( strtolower( $status ) ) {
            case 'success':
                $color = '#00a32a';
                break;
            case 'error':
                $color = '#d63638';
                break;
            case 'skipped':
                $color = '#dba617';
                break;
            case 'info':
                $color = '#00a0d2';
                break;
        }
        return '<strong style="color:' . esc_attr( $color ) . ';">' . esc_html( ucfirst( $status ) ) . '</strong>';
    }
    
    public function column_message( $item ) {
        $message = isset($item['message']) ? $item['message'] : '';
        if ( strlen( $message ) > 100 ) {
            $truncated_message = substr( $message, 0, 100 ) . '...';
            return '<span title="' . esc_attr($message) . '">' . esc_html($truncated_message) . '</span>';
        }
        return esc_html($message);
    }
}
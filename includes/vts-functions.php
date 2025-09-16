<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function vts_get_settings() {
    $defaults = [
        'action_on_variable'            => 'do_nothing',
        'new_product_status'            => 'publish',
        'sku_prefix'                    => '',
        'sku_suffix'                    => '-sc',
        'new_product_name_format'       => 'parent_plus_attributes',
        'description_inheritance'       => 'variation_else_parent',
        'short_description_inheritance' => 'parent_short',
    ];
    $settings = get_option( 'vts_converter_settings', $defaults );
    return wp_parse_args( $settings, $defaults );
}

function vts_get_setting( $key ) {
    $settings = vts_get_settings();
    return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
}

function vts_find_product_by_meta( $meta_key, $meta_value ) {
    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => 1,
        'meta_query'     => array( 
            array(
                'key'     => $meta_key,
                'value'   => $meta_value,
                'compare' => '=',
            ),
        ),
        'fields'         => 'ids',
        'suppress_filters' => true,
    );
    $products = get_posts( $args );
    if ( ! empty( $products ) ) {
        return $products[0];
    }
    return 0;
}

function vts_get_formatted_variation_attributes_for_log( WC_Product_Variation $variation ) {
    $attributes = array();
    $variation_attributes_raw = $variation->get_variation_attributes();
    
    foreach ( $variation_attributes_raw as $taxonomy_key => $term_slug ) {
        $label_key = $taxonomy_key;
        if ( strpos( $taxonomy_key, 'attribute_' ) === 0 ) {
            $label_key = substr( $taxonomy_key, strlen( 'attribute_' ) );
        }
        
        $parent_product = wc_get_product($variation->get_parent_id());
        if ( ! $parent_product ) {
            continue;
        }

        $attribute_label = wc_attribute_label( $label_key, $parent_product );
        $term_name = $term_slug;

        $parent_product_attributes = $parent_product->get_attributes();
        if (isset($parent_product_attributes[$label_key]) && $parent_product_attributes[$label_key]->is_taxonomy()) {
            $term = get_term_by('slug', $term_slug, $label_key);
            if ($term && !is_wp_error($term)) {
                $term_name = $term->name;
            }
        }
        $attributes[] = $attribute_label . ': ' . urldecode($term_name);
    }
    return implode( ' | ', $attributes );
}
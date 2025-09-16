<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class VTS_Converter {

    public function convert_variation_to_simple( WC_Product_Variation $variation, WC_Product_Variable $parent_product ) {
        try {
            $new_simple_product = new WC_Product_Simple();
            $settings = vts_get_settings();

            $parent_name = $parent_product->get_name();
            $variation_attributes_for_name = $variation->get_variation_attributes(); 
            $attribute_strings_array = array();

            if ( ! empty( $variation_attributes_for_name ) ) {
                foreach ( $variation_attributes_for_name as $taxonomy_key_for_name => $term_slug_for_name ) {
                    $label_key = $taxonomy_key_for_name;
                    if ( strpos( $taxonomy_key_for_name, 'attribute_' ) === 0 ) {
                        $label_key = substr( $taxonomy_key_for_name, strlen( 'attribute_' ) );
                    }
                    
                    $attribute_label = wc_attribute_label( $label_key, $parent_product );
                    $term_display_value = '';
                    
                    $parent_attr_obj_for_name = $parent_product->get_attributes()[$label_key] ?? null;
                    $term_object = null;

                    if ($parent_attr_obj_for_name && $parent_attr_obj_for_name->is_taxonomy()) {
                        $term_object = get_term_by( 'slug', $term_slug_for_name, $label_key );
                    }

                    if ( $term_object && ! is_wp_error( $term_object ) ) {
                        $term_display_value = $term_object->name;
                    } elseif ( $term_slug_for_name ) { 
                        $term_display_value = ucfirst( str_replace( '-', ' ', urldecode($term_slug_for_name) ) );
                    }

                    if ( ! empty( $term_display_value ) ) {
                         $attribute_strings_array[] = $attribute_label . ': ' . $term_display_value;
                    } elseif ($term_slug_for_name){
                         $attribute_strings_array[] = $attribute_label . ': ' . urldecode($term_slug_for_name);
                    }
                }
            }
            $attributes_string_joined = implode( ' - ', $attribute_strings_array );
            
            $new_product_name_format_setting = isset($settings['new_product_name_format']) ? $settings['new_product_name_format'] : 'parent_plus_attributes';
            $final_product_name = '';

            switch ($new_product_name_format_setting) {
                case 'parent_only':
                    $final_product_name = $parent_name;
                    break;
                case 'attributes_only':
                    $final_product_name = $attributes_string_joined;
                    break;
                case 'parent_attributes_in_parentheses':
                    $final_product_name = $parent_name . ( !empty($attributes_string_joined) ? ' (' . $attributes_string_joined . ')' : '' );
                    break;
                case 'parent_plus_attributes':
                default:
                    $final_product_name = $parent_name . ( !empty($attributes_string_joined) ? ' - ' . $attributes_string_joined : '' );
                    break;
            }

            if (empty(trim($final_product_name))) {
                if (!empty(trim($attributes_string_joined))) {
                    $final_product_name = $attributes_string_joined;
                } elseif (!empty(trim($parent_name))) {
                    $final_product_name = $parent_name . ' - Variation ' . $variation->get_id();
                } else {
                    $final_product_name = 'Converted Product ' . $variation->get_id();
                }
            }

            $new_simple_product->set_name( wp_kses_post( $final_product_name ) ); 
            $new_simple_product->set_slug( sanitize_title( $final_product_name ) );

            $variation_sku = $variation->get_sku();
            $sku_prefix = isset($settings['sku_prefix']) ? $settings['sku_prefix'] : '';
            $sku_suffix = isset($settings['sku_suffix']) ? $settings['sku_suffix'] : '-sc';

            if ( ! empty( $variation_sku ) ) {
                $new_simple_product->set_sku( $variation_sku . $sku_suffix );
            } else {
                $base_sku_for_name = empty(trim($parent_name)) ? 'product' : sanitize_title( $parent_name );
                $base_sku = $parent_product->get_sku() ? $parent_product->get_sku() : $base_sku_for_name;
                $generated_sku = $sku_prefix . $base_sku . '-' . $variation->get_id() . $sku_suffix;
                $new_simple_product->set_sku( $generated_sku );
            }
            if ( $new_simple_product->get_sku() && wc_product_sku_enabled() ) {
                $existing_id_by_sku = wc_get_product_id_by_sku( $new_simple_product->get_sku() );
                if ( $existing_id_by_sku && $existing_id_by_sku !== $new_simple_product->get_id() ) { 
                    $new_simple_product->set_sku( $new_simple_product->get_sku() . '-' . time() );
                }
            }

            $new_simple_product->set_regular_price( $variation->get_regular_price() );
            $new_simple_product->set_sale_price( $variation->get_sale_price() );
            if ( $variation->get_date_on_sale_from() ) {
                $new_simple_product->set_date_on_sale_from( $variation->get_date_on_sale_from()->getTimestamp() );
            }
            if ( $variation->get_date_on_sale_to() ) {
                $new_simple_product->set_date_on_sale_to( $variation->get_date_on_sale_to()->getTimestamp() );
            }
            $new_simple_product->set_price( $variation->get_price() ); 

            $variation_image_id = $variation->get_image_id();
            if ( $variation_image_id ) {
                $new_simple_product->set_image_id( $variation_image_id );
            } else { 
                $new_simple_product->set_image_id( $parent_product->get_image_id() );
            }
            $new_simple_product->set_gallery_image_ids( $parent_product->get_gallery_image_ids() );

            $variation_main_description = $variation->get_description();
            $parent_main_description = $parent_product->get_description();
            $parent_short_description = $parent_product->get_short_description();

            $desc_inheritance_setting = isset($settings['description_inheritance']) ? $settings['description_inheritance'] : 'variation_else_parent';
            $final_main_desc = '';
            switch ($desc_inheritance_setting) {
                case 'variation_only':
                    $final_main_desc = $variation_main_description;
                    break;
                case 'parent_only':
                    $final_main_desc = $parent_main_description;
                    break;
                case 'empty':
                    $final_main_desc = '';
                    break;
                case 'variation_else_parent':
                default:
                    $final_main_desc = !empty($variation_main_description) ? $variation_main_description : $parent_main_description;
                    break;
            }
            $new_simple_product->set_description( $final_main_desc );

            $short_desc_inheritance_setting = isset($settings['short_description_inheritance']) ? $settings['short_description_inheritance'] : 'parent_short';
            $final_short_desc = '';
            switch ($short_desc_inheritance_setting) {
                case 'empty':
                    $final_short_desc = '';
                    break;
                case 'variation_description_as_short':
                    $final_short_desc = $variation_main_description;
                    break;
                case 'parent_short':
                default:
                    $final_short_desc = $parent_short_description;
                    break;
            }
            $new_simple_product->set_short_description( $final_short_desc );

            $new_simple_product->set_manage_stock( $variation->get_manage_stock() );
            $new_simple_product->set_stock_quantity( $variation->get_stock_quantity() );
            $new_simple_product->set_stock_status( $variation->get_stock_status() );
            $new_simple_product->set_backorders( $variation->get_backorders() );
            $new_simple_product->set_weight($variation->get_weight());
            $new_simple_product->set_length($variation->get_length());
            $new_simple_product->set_width($variation->get_width());
            $new_simple_product->set_height($variation->get_height());
            $new_simple_product->set_shipping_class_id($variation->get_shipping_class_id());

            $product_attributes = array();
            $parent_attributes_data = $parent_product->get_attributes();

            foreach ( $variation->get_attributes() as $attribute_slug => $term_or_value_slug ) {
                if ( isset( $parent_attributes_data[ $attribute_slug ] ) ) {
                    $parent_attribute_object = $parent_attributes_data[ $attribute_slug ]; 
                    
                    $new_product_attribute = new WC_Product_Attribute();
                    $new_product_attribute->set_id( $parent_attribute_object->get_id() ); 
                    $new_product_attribute->set_name( $attribute_slug ); 
                    
                    if ( $parent_attribute_object->is_taxonomy() ) {
                        $term = get_term_by( 'slug', $term_or_value_slug, $attribute_slug ); 
                        if ( $term && !is_wp_error($term) ) {
                             $new_product_attribute->set_options( array( $term->term_id ) );
                        } else {
                             $new_product_attribute->set_options( array( $term_or_value_slug ) );
                        }
                    } else { 
                        $new_product_attribute->set_options( array( $term_or_value_slug ) );
                    }
                    
                    $new_product_attribute->set_position( count( $product_attributes ) );
                    $new_product_attribute->set_visible( true );  
                    $new_product_attribute->set_variation( false ); 
                    $product_attributes[] = $new_product_attribute;
                }
            }
            $new_simple_product->set_attributes( $product_attributes );

            $new_simple_product->set_category_ids( $parent_product->get_category_ids() );
            $new_simple_product->set_tag_ids( $parent_product->get_tag_ids() );

            $new_product_status_setting = isset($settings['new_product_status']) ? $settings['new_product_status'] : 'publish';
            $new_simple_product->set_status( $new_product_status_setting );

            $new_simple_product->add_meta_data( '_converted_from_variation_id', $variation->get_id(), true );
            $new_simple_product->add_meta_data( '_converted_from_parent_product_id', $parent_product->get_id(), true );
            $new_simple_product->add_meta_data( '_vts_conversion_date', current_time( 'mysql' ), true );

            $new_product_id = $new_simple_product->save();

            if ( is_wp_error( $new_product_id ) ) {
                return $new_product_id;
            }
            if ( ! $new_product_id ) {
                return new WP_Error('vts_conversion_failed', __( 'Failed to save the new simple product.', 'woocommerce-variable-to-simple-converter' ) );
            }
            
            wc_delete_product_transients($new_product_id);

            return $new_product_id;

        } catch ( Exception $e ) {
            return new WP_Error('vts_conversion_exception', $e->getMessage());
        }
    }
}
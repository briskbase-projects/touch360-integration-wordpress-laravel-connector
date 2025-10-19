<?php

// https://github.com/woocommerce/wc-api-php
// http://woocommerce.github.io/woocommerce-rest-api-docs/#introduction

require __DIR__ . '/vendor/autoload.php';

use Automattic\WooCommerce\Client;


class WooCalls {

    // private $url = 'https://store.design2code.co.za';
    // private $consumer_key = 'ck_d90028fd71a2a330b3b34e925cf70d9af2fb94ad';
    // private $consumer_secret = 'cs_86d808e18ce095d04a403c767814d646516116a6';

    private $url = 'https://sabersdecor.co.za';
    private $consumer_key = 'ck_a7595cb6a07afed0a4958ec21262711914a15dcb';
    private $consumer_secret = 'cs_35c9a7f820f54edc16c61208af9365152c982e70';

    private $api_options = array('version' => 'wc/v3');
    
    public $woocommerce = '';

    public function __construct(){
        $this->woocommerce = new Client($this->url, $this->consumer_key, $this->consumer_secret, $this->api_options);

    }

    public function get_products($args){
        if($args['sku'] != ''){
            $result = $this->woocommerce->get('products?per_page='.$args['per_page'].'&sku='.$args['sku']);
        }else{
            $result = $this->woocommerce->get('products?per_page='.$args['per_page']);
        }
        return $result;
    }
    
    public function create_product($data){
        $result = $this->woocommerce->post('products', $data);
        return $result;
    }

    public function update_product($id, $data){
        $result = $this->woocommerce->put('products/'.$id, $data);
        return $result;
    }

    public function delete_product($id){
        $result = $this->woocommerce->delete('products/'.$id);
        return $result;
    }

    public function batch_update_products($data){
        $result = $this->woocommerce->post('products/batch', $data);
        return $result;
    }

    /* Variations */
    public function get_product_variations($parent_id, $args){
        // $result = $this->woocommerce->get('products/'.$parent_id.'/variations', array( 'filter[limit]' => 100));
        $result = $this->woocommerce->get('products/'.$parent_id.'/variations?per_page=100&page='.$args['page']);
        // $result = $this->woocommerce->get('products/'.$parent_id.'/variations?filter[limit]=20&filter[per_page]=20');
        return $result;
    }

    public function get_product_variation($parent_id, $sku){
        $result = $this->woocommerce->get('products/'.$parent_id.'/variations?sku='.$sku);
        return $result;
    }

    public function create_product_variation($parent_id, $data){
        $result = $this->woocommerce->post('products/'.$parent_id.'/variations', $data);
        return $result;
    }

    public function update_product_variation($parent_id, $variation_id, $data){
        $result = $this->woocommerce->put('products/'.$parent_id.'/variations/'.$variation_id, $data);
        return $result;
    }

    public function delete_product_variation($parent_id, $variation_id){
        $result = $this->woocommerce->delete('products/'.$parent_id.'/variations/'.$variation_id, array('force' => true));
        return $result;
    }

    public function batch_update_product_variations($parent_id, $data){
        $result = $this->woocommerce->post('products/'.$parent_id.'/variations/batch', $data);
        return $result;
    }

    //Categories
    public function create_product_categories($data){
        $result = $this->woocommerce->post('products/categories', $data);
        return $result;
    }

    public function get_product_categories($id = NULL){
        if($id == NULL){
            $result = $this->woocommerce->get('products/categories');
        }else{
            $result = $this->woocommerce->get('products/categories/'.$id);
        }
        return $result;
    }

    public function get_product_category_by_name($name){
        if($name != ''){
            $term = urlencode($name);

            $result = $this->woocommerce->get('products/categories?search='.$term);
        }
        return $result;
    }

    public function update_product_category($id, $data){
        $result = $this->woocommerce->put('products/categories/'.$id, $data);
        return $result;
    }


    //Attributes
    public function get_product_attributes(){
        $result = $this->woocommerce->get('products/attributes');
        return $result;
    }

    public function create_product_attributes($data){
        $result = $this->woocommerce->post('products/attributes', $data);
        return $result;
    }

    public function get_product_attribute_terms($attribute_id, $terms = TRUE, $page = 1){
        if($terms){
            $page = 1;
            $per_page = 100;
            $all_attributes = array();

            do {
                $params = [
                    'page' => $page,
                    'per_page' => $per_page,
                ];

                $attributes = $this->woocommerce->get('products/attributes/'.$attribute_id.'/terms', $params);

                if (!empty($attributes)) {
                    foreach($attributes as $existing_term){

                        $all_attributes[] =  $existing_term->name;
                    }
                }

                $page++;
            } while (count($attributes) === $per_page);
            
            return $all_attributes;
            // $terms = array();
            // foreach($result as $existing_term){
            //     $terms[] = $existing_term->name;
            // }
            // return $terms;
        }else{
            $result = $this->woocommerce->get('products/attributes/'.$attribute_id.'/terms?per_page=100&page='.$page);
            return $result;
        }
    }

    public function create_product_attribute_terms($attribute_id, $data){
        $result = $this->woocommerce->post('products/attributes/'.$attribute_id.'/terms', $data);
        return $result;
    }

    public function batch_product_attribute_terms($attribute_id, $data){
        $result = $this->woocommerce->post('products/attributes/'.$attribute_id.'/terms/batch', $data);
        return $result;
    }


}
<?php

require_once 'pos_products.class.php';
require_once 'wc.class.php';
use Automattic\WooCommerce\HttpClient\HttpClientException;

class D2C_Pos2Woo {

    public $woocommerce_data = '';
    public $products_class = '';
    public $image_source_url = 'http://endpoint.web2go.co.za/endpoint.web2go.co.za/sabers/Images/';
    public $products_json = 'https://sabersdecor.co.za/wp-content/uploads/products_combined.json';


    //Variation settings
    /*
    * NOTE: This doc assumes that Colors index in Woo attributes is 1 and Size has an index of 2,
    * To make it easy for various sites, setting the index here in file just below this note
    */
    public $color_index = 5;
    public $color_name = 'Simple Colours';
    public $size_index = 2;
    public $size_name = 'Size';


    //Various Other Settings 
    //Category settings, index product by main or sub category
    public $child_cat_indexing = true;
    //reset product or variaitons after success add or update
    public $reset_entries = true;
    //Set a default variation upon add of variable product
    public $assign_default_variation = false;

    //If true, include images with create and update products
    public $product_images = false;
    //Only Upload a single image for variable parent product
    public $assign_single_image = true;
    //If true, update product images with update runs
    public $update_images = false;

    //Update only, do not create new products from API
    public $update_only = false;
    


    //Instantiate class
    public function __construct(){
        $this->woocommerce_data = new WooCalls(); 
        $this->products_class = new D2c_Products(); 

        //Fire the action
        // $this->d2c_check_products();
    }

    /*
    * D2C get product JSON
    *
    * Fetch JSON products feed from live site
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @return NULL
    */
    public function get_product_json($sku){
        $site_json_feed = file_get_contents($this->products_json);
        $data = json_decode($site_json_feed, true);
        if($sku != ''){
            if(array_key_exists($sku, $data)){
                return $data[$sku];
            }else{
                //echo 'SKU '.$sku.' NOT FOUND!'.'<br />';
                return false;
            }
        }
    }

    /*
    * D2C check products
    *
    * Initial check products from feed
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @return NULL
    */
    public function d2c_check_products(){
        //delete log file
        // if (file_exists($this->logfile)) {
        //     unlink($this->logfile);
        // }

        ini_set('memory_limit', '1G');
        set_time_limit(600);

        $this->update_pos_log('Import Started..');

        //Fetch products from DB
        // $pos_products = $this->products_class->fetch_latest_products();
        $pos_products = $this->products_class->fetch_distinct_products();
       
        if($pos_products['product_count'][0] > 0){

            //Fetch colors and sizes to check for - rewrite this to auto detect
            // $colors = $this->woocommerce_data->get_product_attribute_terms($this->color_index, false);
            // $sizes = $this->woocommerce_data->get_product_attribute_terms($this->size_index, true);

            //foreach product from POS server DB
            foreach($pos_products['products'] as $sku => $product_group){

                if($product_group[0]['category_name'] !== NULL){
                    $parent = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['category_name']));    
                    $parent_cat_id = $this->d2c_update_create_parent_cats($parent, htmlentities($product_group[0]['category_name']));    
                }
                // Now we check the child category and create it if needed.
                if($product_group[0]['sub_category_name'] !== NULL && $product_group[0]['sub_category_name'] !== ''){
                    $child = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['sub_category_name']));
                    $child_cat = $this->d2c_update_create_child_cats($parent_cat_id, $child, htmlentities($product_group[0]['sub_category_name']));
                }

                // now get products from site that match the sku
                $site_products = $this->get_product_json($sku);

                //The product does not exist in the json feed, so it's not on the site
                if(!is_array($site_products)){
                    //Create the product
                    //Does the product have variations
                    if(count($product_group) > 1){
                        // $this->update_pos_log($product_group[0]['parent_sku']. ' does not exist, creating parent..');
                        $this->update_pos_log($sku. ' does not exist, creating parent..');

                        //First we build the attributes from the product in the DB
                        $product_attributes = $this->d2c_update_create_variation_attributes($product_group);
                        $create_parent_product = $this->d2c_create_parent_product($product_group[0], $product_attributes);
                        // return $create_parent_product;
                    
                        //if parent creation is succesfull
                        if(is_array($create_parent_product)){
                            if(!array_key_exists('error', $create_parent_product)){
                                //then the variations
                                foreach($product_group as $product_variation){
                                    $this->update_pos_log($product_variation['sku']. ' does not exist, creating variation..');
                                    $create_response = $this->d2c_create_variation($create_parent_product['id'], $product_variation);
                                }
                            }else{
                                $this->update_pos_log($product_group[0]['parent_sku']. ' parent product could not be created.. '); 
                            }
                        }else{
                            $this->update_pos_log($product_group[0]['parent_sku']. ' parent product could not be created.. ');
                        }
                    }else{
                        //Is simple products
                        $this->update_pos_log($product_group[0]['sku'].' does not exist, creating simple product..');
                        $create_response = $this->d2c_create_simple_product($product_group);
                    }
                }else{
                    //Product Exists, DO UPDATE
                    //Update the main product
                    $product_attributes = $this->d2c_update_create_variation_attributes($product_group);
                    $update_parent_product = $this->d2c_update_parent_product($site_products['ID'], $product_group[0], $product_attributes);
                    $variation_skus = $site_products['variations'];

                    //then we check and update variations
                    foreach($product_group as $pos_variation){
                        //if variation does not exist.. create, else update it
                        //Issue with the json file not having the variation due to 5 min wait, but the site does have it.
                        if(!array_key_exists($pos_variation['sku'], $variation_skus)){
                            $this->update_pos_log($pos_variation['sku'].' variation does not exist, creating variation..');
                            $create_response = $this->d2c_create_variation($site_products['ID'], $pos_variation);
                        }else{
                            $this->update_pos_log($pos_variation['sku'].' variation exists, updating variation..');
                            //get id of variation from $variation_skus
                            // $variation_id = array_search($pos_variation['sku'], $variation_skus);
                            $variation_id = $variation_skus[$pos_variation['sku']]['ID'];
                            $update_response = $this->d2c_update_variation($site_products['ID'], $variation_id, $pos_variation);
                        }
                    }
                }
            }
            $this->update_pos_log('Import Complete.');
            echo 'Import Complete...';
        }else{
            echo 'No products found in the POS DB.';
        }
    }


    /*
    * D2C product reset
    *
    * Check and reset a single product
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @return NULL
    */
    public function d2c_product_reset($sku){

        ini_set('memory_limit', '1G');
        set_time_limit(600);

        $this->update_pos_log('Reset Started..');

        //Fetch products from DB
        $pos_products = $this->products_class->fetch_specifc_product($sku);
        
        if($pos_products['product_count'] > 0){

            //Fetch colors and sizes to check for - rewrite this to auto detect
            $colors = $this->woocommerce_data->get_product_attribute_terms($this->color_index, false);
            $sizes = $this->woocommerce_data->get_product_attribute_terms($this->size_index, true);

            //foreach feed from POS server
            foreach($pos_products['products'] as $sku => $product_group){

                if($product_group[0]['category_name'] !== NULL){
                    $parent = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['category_name']));    
                    $parent_cat_id = $this->d2c_update_create_parent_cats($parent, htmlentities($product_group[0]['category_name']));    
                }
                // Now we check the child category and create it if needed.
                if($product_group[0]['sub_category_name'] !== NULL && $product_group[0]['sub_category_name'] !== ''){
                    $child = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['sub_category_name']));
                    $child_cat = $this->d2c_update_create_child_cats($parent_cat_id, $child, htmlentities($product_group[0]['sub_category_name']));
                }

                //now get products from site that match the sku
                // $get_args = array('per_page' => 10, 'sku' => $sku);
                // $site_products = $this->woocommerce_data->get_products($get_args);
                $site_products = $this->d2c_get_site_products($sku);


                //there are matches on site
                if(is_array($site_products['products']) && count($site_products['products']) > 0 ){
                    $main_product_id = $site_products['products'][$sku]['id'];

                    if($main_product_id != '' || !empty($main_product_id)){
                        if(count($product_group) > 1){
                            $this->update_pos_log($sku.' is variable, updating parent product with ID:'.$main_product_id);
                            //Update the main product
                            // $product_attributes = $this->d2c_update_create_variation_attributes($product_group);
                            $update_parent_product = $this->d2c_update_parent_product($main_product_id, $product_group[0]);
    
                            //Are there variations
                            // $product_variations = $this->woocommerce_data->get_product_variations($site_products[0]->id);
                            // $variation_skus = array();
                            $variation_skus = $site_products['products'][$sku]['variations'];
    
                            //then we check and update variations
                            foreach($product_group as $pos_variation){
                                //if variation does not exist.. create, else update it
                                if(!in_array($pos_variation['sku'], $variation_skus)){
                                    $this->update_pos_log($pos_variation['sku'].' variation does not exist, creating variation..');
                                    $create_response = $this->d2c_create_variation($main_product_id, $pos_variation);
                                }else{
                                    $this->update_pos_log($pos_variation['sku'].' variation exists, updating variation..');
                                    //get id of variation from $variation_skus
                                    $variation_id = array_search($pos_variation['sku'], $variation_skus);
                                    $this->update_pos_log($variation_id.' id found..');

                                    // file_put_contents('logs/test_'.$pos_variation['sku'].'.txt', print_r($pos_variation, true));
                                    
                                    $update_response = $this->d2c_update_variation($main_product_id, $variation_id, $pos_variation);
                                }
                            }
                        
                        }else{
                            $this->update_pos_log($sku.' is a simple product, updating simple product..');
                            $update_simple_product = $this->d2c_update_simple_product($main_product_id, $product_group);
                        }
                    }else{
                        $this->update_pos_log('ID for '.$sku.' not provided.');
                        file_put_contents('error.txt', print_r($site_products['products'], true));
                    }

                }else{
                    if(!$this->update_only){
                        //product does not exist, create product
                        //check if it is a variable product bas on how many children there are
                        if(count($product_group) > 1){
                            $this->update_pos_log($product_group[0]['parent_sku']. ' does not exist, creating variable product..');

                            $product_attributes = $this->d2c_update_create_variation_attributes($product_group);

                            $create_parent_product = $this->d2c_create_parent_product($product_group[0], $product_attributes);

                            //then the variations
                            foreach($product_group as $product_variation){
                                $this->update_pos_log($product_variation['sku']. ' does not exist, creating variation..');
                                $create_response = $this->d2c_create_variation($create_parent_product->id, $product_variation);
                            }
                        }else{
                            $this->update_pos_log($product_group[0]['sku'].' does not exist, creating simple product..');

                            $create_response = $this->d2c_create_simple_product($product_group);
                        }
                    }
                }
            }
            $this->update_pos_log('Import Complete.');
            echo 'Import Complete...';
        }
    }

    /*
    * D2C update create parent category
    *
    * Check if a parent category exists, if not create it, if exists update it
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param Int $parent_cat_id The ID of the parent category you want to assign the child category to
    * @param Object $child An object of the child category data if it exists
    * @param String $sub_category_name The name of the child category you would like to create
    * @return Object $cat_data An object of the category data
    */
    public function d2c_update_create_parent_cats($parent, $category_name){
        if(!empty($parent)){
            $parent_id = $parent[0]->id;
        }else{
            $cat_data = $this->woocommerce_data->create_product_categories(array('name' => $category_name));
            $parent_id = $cat_data->id; 
        }
        return $parent_id;
    }
    
    /*
    * D2C update create child category
    *
    * Check if a child category exists, if not create it, if exists update it
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param Int $parent_cat_id The ID of the parent category you want to assign the child category to
    * @param Object $child An object of the child category data if it exists
    * @param String $sub_category_name The name of the child category you would like to create
    * @return Object $cat_data An object of the category data
    */
    public function d2c_update_create_child_cats($parent_cat_id, $child, $sub_category_name){
        if(!empty($child)){
            //update to parent anyway
            $data = array('parent' => $parent_cat_id);
            $cat_data = $this->woocommerce_data->update_product_category($child[0]->id, $data);
        }else{
            //create the child cat and assign it to parent
            $cat_data = $this->woocommerce_data->create_product_categories(array( 'name' => $sub_category_name, 'parent' => $parent_cat_id));
        }
        return $cat_data;
    }

    /*
    * D2C update create variation attributes
    *
    * Create compile attributes and create, if already there do nothing
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param Array $product_group An array of product data to create a simple product  
    * @return Boolean True or false
    */
    public function d2c_update_create_variation_attributes($product_group){
        $product_attributes = array();
        $color_options = array();
        $size_options = array();

        //now we check the terms and create them for each
        foreach($product_group as $variation){
            if(!in_array($variation['color'], $color_options)){
                $color_options[] = $variation['color'];
            }
            if(!in_array($variation['size'], $size_options)){
                if($variation['size'] == 'ZZZ'){
                    $size_options[] = 'GENERAL';
                }else{
                    $size_options[] = $variation['size'];
                }
            }
        }
    
        //Sort out attributes
        $product_attributes[] = array(
            'id' => $this->color_index, 
            'name' => $this->color_name,
            'visible' => true,
            'variation' => true, 
            'options' => $color_options
        ); 

        $product_attributes[] = array(
            'id' => $this->size_index, 
            'name' => $this->size_name, 
            'visible' => true,
            'variation' => true, 
            'options' => $size_options
        ); 

        return $product_attributes;
    }

    /*
    * D2C create simple product
    *
    * Create a simple product from data passed
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param Array $product_group An array of product data to create a simple product  
    * @return Object $create_product An object of the created product from the website
    */
    public function d2c_create_simple_product($product_group){
        //vars to pass and calculations
        $product_data = array(
            'name' => $product_group[0]['title'],
            'sku' => $product_group[0]['parent_sku'],
            'regular_price' => $product_group[0]['price_including'],
            // 'description' => $product_group[0]['web_description'],
            'weight' => $product_group[0]['weight'],
            'status' => 'draft',
            'dimensions' => array(
                'length' => $product_group[0]['length'],
                'width' => $product_group[0]['breadth'],
                'height' => $product_group[0]['height'],
            ),
        );
    
        if($this->product_images){
            $images = array();
            if($product_group[0]['image']){
                $image_1_name = str_replace(' ', '%20', $product_group[0]['image']);
                $image_1 = fopen($this->image_source_url.$image_1_name, 'r');
                $images[] = array('src' => $this->image_source_url.$image_1_name);
            }
            if($product_group[0]['image_2']){
                $image_2_name = str_replace(' ', '%20', $product_group[0]['image_2']);
                $image_2 = fopen($this->image_source_url.$image_2_name, 'r');
                $images[] = array('src' => $this->image_source_url.$image_2_name);
            }
            if($product_group[0]['image_3']){
                $image_3_name = str_replace(' ', '%20', $product_group[0]['image_3']);
                $image_3 = fopen($this->image_source_url.$image_3_name, 'r');
                $images[] = array('src' => $this->image_source_url.$image_3_name);
            }
            if($product_group[0]['image_4']){
                $image_4_name = str_replace(' ', '%20', $product_group[0]['image_4']);
                $image_4 = fopen($this->image_source_url.$image_4_name, 'r');
                $images[] = array('src' => $this->image_source_url.$image_4_name);
            }
        
            //now add images to the data
            $product_data['images'] = $images;
        }
    
        if($product_group[0]['sale_price_including'] != '0.00'){
            $product_data['sale_price'] = $product_group[0]['sale_price_including'];
            $product_data['date_on_sale_from'] = $product_group[0]['sale_start_date'];
            $product_data['date_on_sale_to'] = $product_group[0]['sale_end_date'];
        }
    
        //Categories
        //If indexing is not child, then use parent cat indexing
        if($this->child_cat_indexing){
            if($product_group[0]['sub_category_name'] !== NULL && $product_group[0]['sub_category_name'] !== ''){
                $child = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['sub_category_name']));
                $product_data['categories'] = array(
                    array('id' => $child[0]->id)
                );
            }else{
                if($product_group[0]['category_name'] !== NULL){
                    $parent = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['category_name']));
                    $product_data['categories'] = array(
                        array('id' => $parent[0]->id)
                    );
                }                
            }
        }else{
            if($product_group[0]['category_name'] !== NULL){
                $parent = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['category_name']));
                $product_data['categories'] = array(
                    array('id' => $parent[0]->id)
                );
                $child = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['sub_category_name']));
                $product_data['categories'] = array(
                    array('id' => $child[0]->id)
                );
            }
        }

        $product_data['type'] = 'simple';
        $product_data['manage_stock'] = true;
        $product_data['stock_quantity'] = $product_group[0]['stock'];
    
        //now we create the product
        try {
            $create_product = $this->woocommerce_data->create_product($product_data);
            $response = json_encode($create_product);

        } catch (HttpClientException $e) {
            $response = json_encode(array('error' => 'Failure Reason: '. $e->getMessage()));
            $this->update_pos_log($sku. ' simple product could not be created..');
            $this->update_pos_log('Failure Reason: '. $e->getMessage());

            // echo '<pre><code>' . print_r($e->getMessage(), true) . '</code><pre>'; // Error message.
            // echo '<pre><code>' . print_r($e->getRequest(), true) . '</code><pre>'; // Last request data.
            // echo '<pre><code>' . print_r($e->getResponse(), true) . '</code><pre>'; // Last response data.
        }

        //reset product
        if($this->reset_entries){
            $this->products_class->reset_product($product_group[0]['parent_sku']);
        }
    
        return json_decode($response, true);
    }

    /*
    * D2C update simple product
    *
    * Update a simple product from data passed
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param Array $product_group An array of product data to create a simple product  
    * @return Object $create_product An object of the created product from the website
    */
    public function d2c_update_simple_product($product_id, $product_group){
        //vars to pass and calculations
        $product_data = array(
            'name' => $product_group[0]['title'],
            'regular_price' => $product_group[0]['price_including'],
            // 'description' => $product_group[0]['web_description'],
            'weight' => $product_group[0]['weight'],
            'dimensions' => array(
                'length' => $product_group[0]['length'],
                'width' => $product_group[0]['breadth'],
                'height' => $product_group[0]['height'],
            ),
        );

        if($this->product_images){
            //If update images is set, then only update the images
            if($this->update_images){
                $images = array();
                if($product_group[0]['image']){
                    $image_1_name = str_replace(' ', '%20', $product_group[0]['image']);
                    $image_1 = fopen($this->image_source_url.$image_1_name, 'r');
                    $images[] = array('src' => $this->image_source_url.$image_1_name);
                }

                if($product_group[0]['image_2']){
                    $image_2_name = str_replace(' ', '%20', $product_group[0]['image_2']);
                    $image_2 = fopen($this->image_source_url.$image_2_name, 'r');
                    if($image_2){
                        $images[] = array('src' => $this->image_source_url.$image_2_name);
                    }
                }
                if($product_group[0]['image_3']){
                    $image_3_name = str_replace(' ', '%20', $product_group[0]['image_3']);
                    $image_3 = fopen($this->image_source_url.$image_3_name, 'r');
                    if($image_3){
                        $images[] = array('src' => $this->image_source_url.$image_3_name);
                    }
                }
                if($product_group[0]['image_4']){
                    $image_4_name = str_replace(' ', '%20', $product_group[0]['image_4']);
                    $image_4 = fopen($this->image_source_url.$image_4_name, 'r');
                    if($image_4){
                        $images[] = array('src' => $this->image_source_url.$image_4_name);
                    }
                }
                //now add images to the data
                $product_data['images'] = $images;
            }
        }
    
        if($product_group[0]['sale_price_including'] != '0.00'){
            $product_data['sale_price'] = $product_group[0]['sale_price_including'];
            $product_data['date_on_sale_from'] = $product_group[0]['sale_start_date'];
            $product_data['date_on_sale_to'] = $product_group[0]['sale_end_date'];
        }
    
        //Categories
        //If indexing is not child, then use parent cat indexing
        if($this->child_cat_indexing){
            if($product_group[0]['sub_category_name'] !== NULL && $product_group[0]['sub_category_name'] !== ''){
                $child = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['sub_category_name']));
                $product_data['categories'] = array(
                    array('id' => $child[0]->id)
                );
            }else{
                if($product_group[0]['category_name'] !== NULL){
                    $parent = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['category_name']));
                    $product_data['categories'] = array(
                        array('id' => $parent[0]->id)
                    );
                }                
            }
        }else{
            if($product_group[0]['category_name'] !== NULL){
                $parent = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['category_name']));
                $product_data['categories'] = array(
                    array('id' => $parent[0]->id)
                );
                $child = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['sub_category_name']));
                $product_data['categories'] = array(
                    array('id' => $child[0]->id)
                );
            }
        }
        
        // $product_data['type'] = 'simple';
        // $product_data['manage_stock'] = true;
        $product_data['stock_quantity'] = $product_group[0]['stock'];
    
        $update_product = $this->woocommerce_data->update_product($product_id, $product_data);
    
        //reset product
        if($this->reset_entries){
            $this->products_class->reset_product($product_group[0]['parent_sku']);
        }

        return $update_product;
    }


    /*
    * D2C create parent product
    *
    * Create a parent product for variations from data passed
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param Array $product_group An array of product data to create a variable product  
    * @return Object $create_product An object of the created product from the website
    */
    public function d2c_create_parent_product($product_group, $product_attributes){
        $this->update_pos_log('Creating product: '.$product_group['title'].' with sku: '.$product_group['parent_sku']);

        //vars to pass and calculations
        $product_data = array(
            'name' => $product_group['title'],
            'sku' => $product_group['parent_sku'],
            'regular_price' => $product_group['price_including'],
            // 'description' => $product_group['web_description'],
            'weight' => $product_group['weight'],
            'status' => 'draft',
            'dimensions' => array(
                'length' => $product_group['length'],
                'width' => $product_group['breadth'],
                'height' => $product_group['height'],
            ),
        );
    
        $product_data['type'] = 'variable';
        $product_data['manage_stock'] = false;

        if($this->product_images){
            $images = array();
            if($product_group['image']){
                $image_1_name = str_replace(' ', '%20', $product_group['image']);
                $image_1 = fopen($this->image_source_url.$image_1_name, 'r');
                if($image_1){
                    $images[] = array('src' => $this->image_source_url.$image_1_name);
                }else{
                    $this->update_pos_log('Physical first image '.$image_1_name.' not found for '.$product_group['sku']);
                }
            }else{
                $this->update_pos_log('There is no image 1 specified for '.$product_group['sku']);
            }
    
            //Only upload a single image for a variation parent
            if(!$assign_single_image){
                if($product_group['image_2']){
                    $image_2_name = str_replace(' ', '%20', $product_group['image_2']);
                    $image_2 = fopen($this->image_source_url.$image_2_name, 'r');
                    if($image_2){
                        $images[] = array('src' => $this->image_source_url.$image_2_name);
                    }
                }
                if($product_group['image_3']){
                    $image_3_name = str_replace(' ', '%20', $product_group['image_3']);
                    $image_3 = fopen($this->image_source_url.$image_3_name, 'r');
                    if($image_3){
                        $images[] = array('src' => $this->image_source_url.$image_3_name);
                    }
                }
                if($product_group['image_4']){
                    $image_4_name = str_replace(' ', '%20', $product_group['image_4']);
                    $image_4 = fopen($this->image_source_url.$image_4_name, 'r');
                    if($image_4){
                        $images[] = array('src' => $this->image_source_url.$image_4_name);
                    }
                }
            }
    
            //now add images to the data
            //Client has requested to not import any images as per phone call on Thursday the 8/08/2024
            $product_data['images'] = $images;
        }

    
        if($product_group['sale_price_including'] != '0.00'){
            $product_data['sale_price'] = $product_group['sale_price_including'];
            $product_data['date_on_sale_from'] = $product_group['sale_start_date'];
            $product_data['date_on_sale_to'] = $product_group['sale_end_date'];
        }
    
        //Categories
        //If indexing is not child, then use parent cat indexing
        if($this->child_cat_indexing){
            if($product_group['sub_category_name'] !== NULL && $product_group['sub_category_name'] !== ''){
                $child = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group['sub_category_name']));
                $product_data['categories'] = array(
                    array('id' => $child[0]->id)
                );
            }else{
                if($product_group['category_name'] !== NULL){
                    $parent = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group['category_name']));
                    $product_data['categories'] = array(
                        array('id' => $parent[0]->id)
                    );
                }
            }
        }else{
            if($product_group['category_name'] !== NULL){
                $parent = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group['category_name']));
                $product_data['categories'] = array(
                    array('id' => $parent[0]->id)
                );
                $child = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group['sub_category_name']));
                $product_data['categories'] = array(
                    array('id' => $child[0]->id)
                );
            }
        }
    
        $product_data['attributes'] = $product_attributes;

        // Add in a default color and size
        if($this->assign_default_variation){
            $product_data['default_attributes'] = array(
                array('id' => $this->color_index, 'name' => $this->color_name, 'option' => $product_group['color']),
                array('id' => $this->size_index, 'name' => $this->size_name, 'option' => $product_group['size'])
            );
        }

    
        //now we create the parent
        try {
            $create_product = $this->woocommerce_data->create_product($product_data);
            $response = json_encode($create_product);

        } catch (HttpClientException $e) {
            $response = json_encode(array('error' => 'Failure Reason: '. $e->getMessage()));
            $this->update_pos_log($sku. ' could not be created..');
            $this->update_pos_log('Failure Reason: '. $e->getMessage());

            // echo '<pre><code>' . print_r($e->getMessage(), true) . '</code><pre>'; // Error message.
            // echo '<pre><code>' . print_r($e->getRequest(), true) . '</code><pre>'; // Last request data.
            // echo '<pre><code>' . print_r($e->getResponse(), true) . '</code><pre>'; // Last response data.
        }
        //reset product
        if($this->reset_entries){
            $this->products_class->reset_product($product_group['parent_sku']);
        }

        return json_decode($response, true);
    }

    /*
    * D2C update parent product
    *
    * Create a parent product for variations from data passed
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param Array $product_group An array of product data to update variable parent product  
    * @return Object $create_product An object of the created product from the website
    */
    public function d2c_update_parent_product($parent_id, $product_group, $product_attributes){
        if(isset($parent_id) && $parent_id != ''){
            // $this->update_pos_log('Updating variable product parent..');

            //vars to pass and calculations
            $product_data = array(
                'name' => $product_group['title'],
                'regular_price' => $product_group['price_including'],
                // 'description' => $product_group['web_description'],
                'weight' => $product_group['weight'],
                'dimensions' => array(
                    'length' => $product_group['length'],
                    'width' => $product_group['breadth'],
                    'height' => $product_group['height'],
                ),
            );
        
            if($this->product_images){            
                //If update images is set, only then update the images
                if($this->update_images){
                    $images = array();
                    if($product_group['image']){
                        $image_1_name = str_replace(' ', '%20', $product_group['image']);
                        $image_1 = fopen($this->image_source_url.$image_1_name, 'r');
                        if($image_1){
                            $images[] = array('src' => $this->image_source_url.$image_1_name);
                        }
                    }
                    if($product_group['image_2']){
                        $image_2_name = str_replace(' ', '%20', $product_group['image_2']);
                        $image_2 = fopen($this->image_source_url.$image_2_name, 'r');
                        if($image_2){
                            $images[] = array('src' => $this->image_source_url.$image_2_name);
                        }
                    }
                    if($product_group['image_3']){
                        $image_3_name = str_replace(' ', '%20', $product_group['image_3']);
                        $image_3 = fopen($this->image_source_url.$image_3_name, 'r');
                        if($image_3){
                            $images[] = array('src' => $this->image_source_url.$image_3_name);
                        }
                    }
                    if($product_group['image_4']){
                        $image_4_name = str_replace(' ', '%20', $product_group['image_4']);
                        $image_4 = fopen($this->image_source_url.$image_4_name, 'r');
                        if($image_4){
                            $images[] = array('src' => $this->image_source_url.$image_4_name);
                        }
                    }
                    //now add images to the data
                    $product_data['images'] = $images;
                }
            }
        
            if($product_group['sale_price_including'] != '0.00'){
                $product_data['sale_price'] = $product_group['sale_price_including'];
                $product_data['date_on_sale_from'] = $product_group['sale_start_date'];
                $product_data['date_on_sale_to'] = $product_group['sale_end_date'];
            }
        
            //Categories
            //If indexing is not child, then use parent cat indexing
            if($this->child_cat_indexing){
                if($product_group['sub_category_name'] !== NULL && $product_group['sub_category_name'] !== ''){
                    $child = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group['sub_category_name']));
                    $product_data['categories'] = array(
                        array('id' => $child[0]->id)
                    );
                }else{
                    if($product_group['category_name'] !== NULL){
                        $parent = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group['category_name']));
                        $product_data['categories'] = array(
                            array('id' => $parent[0]->id)
                        );
                    }
                }
            }else{
                if($product_group['category_name'] !== NULL){
                    $parent = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group['category_name']));
                    $product_data['categories'] = array(
                        array('id' => $parent[0]->id)
                    );
                    $child = $this->woocommerce_data->get_product_category_by_name(htmlentities($product_group['sub_category_name']));
                    $product_data['categories'] = array(
                        array('id' => $child[0]->id)
                    );
                }
            }

            $product_data['type'] = 'variable';
            $product_data['manage_stock'] = false;
        
            //Disable updates to attributes
            $product_data['attributes'] = $product_attributes;
            // $this->update_pos_log('Variables all set, posting to endpoint..');
        
            //now we create the parent
            $update_parent_product = $this->woocommerce_data->update_product($parent_id, $product_data);
            $this->update_pos_log('Variable product parent updated..');

            //reset product
            if($this->reset_entries){
                $this->products_class->reset_product($product_group['parent_sku']);
            }

            return $update_parent_product;
        }else{
            $this->update_pos_log('Parent id not provided, cannot update parent product..');
        }

    }

    /*
    * D2C create variation product
    *
    * Create a variation from data passed
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param Array $product_group An array of product data to create a variation  
    * @param Int $parent_id The ID of the parent product to assign the variation to  
    * @return Object $create_product An object of the created product from the website
    */
    public function d2c_create_variation($parent_id, $product_variation){
        if(isset($parent_id)){
            // $this->update_pos_log('Begin variation creation for parent id: '.$parent_id);

            $variation_data = array(
                'sku' => $product_variation['sku'],
                'regular_price' => $product_variation['price_including'],
                // 'description' => $product_variation['web_description'],
                'manage_stock' => true,
                'stock_quantity' => $product_variation['stock'],
                'weight' => $product_variation['weight'],
                'dimensions' => array(
                    'length' => $product_variation['length'],
                    'width' => $product_variation['breadth'],
                    'height' => $product_variation['height'],
                ),
            );
            //double check that special date is correct
            if($product_variation['sale_price_including'] != '0.00'){
                $variation_data['sale_price'] = $product_variation['sale_price_including'];
                $variation_data['date_on_sale_from'] = $product_variation['sale_start_date'];
                $variation_data['date_on_sale_to'] = $product_variation['sale_end_date'];
            }

            if($this->product_images){
                //Add in the variation image
                if($product_variation['image']){
                    $image_1_name = str_replace(' ', '%20', $product_variation['image']);
                    $image_1 = fopen($this->image_source_url.$image_1_name, 'r');
                    if($image_1){
                        $variation_data['image'] = array('src' => $this->image_source_url.$image_1_name);
                    }
                    // $variation_data['image'] = array('src' => $this->image_source_url.htmlentities($product_variation['image']));
                }
            }
        
            // $variation_size = array();
            if($product_variation['size'] == 'ZZZ'){
                $variation_size = array('id' => $this->size_index, 'name' => $this->size_name, 'option' => 'GENERAL');
            }else{
                $variation_size = array('id' => $this->size_index, 'name' => $this->size_name, 'option' => $product_variation['size']);
            }
        
            //TRY MANUALLY SETTING THIS
            $variation_data['attributes'] = array(
                array('id' => $this->color_index, 'name' => $this->color_name, 'option' => $product_variation['color']),
                $variation_size,
            );
            // $this->update_pos_log('Variation vars set..');
            //Record data sent to woo api
            // $this->record_array_data(json_encode($variation_data));


            //now we create the variation
            try {
                $variation = $this->woocommerce_data->create_product_variation($parent_id, $variation_data);
                $response = json_encode($variation);

            } catch (HttpClientException $e) {
                $response = json_encode(array('error' => 'Failure Reason: '. $e->getMessage()));
                $this->update_pos_log($sku. ' simple product could not be created..');
                $this->update_pos_log('Failure Reason: '. $e->getMessage());

                // echo '<pre><code>' . print_r($e->getMessage(), true) . '</code><pre>'; // Error message.
                // echo '<pre><code>' . print_r($e->getRequest(), true) . '</code><pre>'; // Last request data.
                // echo '<pre><code>' . print_r($e->getResponse(), true) . '</code><pre>'; // Last response data.
            }

            //reset product
            if($this->reset_entries){
                $this->products_class->reset_product($product_variation['sku']);
            }

            return json_decode($response, true);
            // $this->update_pos_log('Variation created..');

        }else{
            $this->update_pos_log('Parent ID not supplied..');
            return false;
        }

    }

    /*
    * D2C update variation product
    *
    * Update a variation from data passed
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param Array $product_variation An array of product data to create a variation  
    * @param Int $parent_id The ID of the parent product to assign the variation to  
    * @return Object $update_variation An object of the created product from the website
    */
    public function d2c_update_variation($parent_id, $variation_id, $product_variation){
        // $this->update_pos_log($product_variation['sku']. ' variation update begin..');

        $variation_data = array(
            'regular_price' => $product_variation['price_including'],
            // 'description' => $product_variation['web_description'],
            'manage_stock' => true,
            'stock_quantity' => $product_variation['stock'],
            'weight' => $product_variation['weight'],
            'dimensions' => array(
                'length' => $product_variation['length'],
                'width' => $product_variation['breadth'],
                'height' => $product_variation['height'],
            ),
        );
        //double check that special date is correct
        if($product_variation['sale_price_including'] != '0.00'){
            $variation_data['sale_price'] = $product_variation['sale_price_including'];
            $variation_data['date_on_sale_from'] = $product_variation['sale_start_date'];
            $variation_data['date_on_sale_to'] = $product_variation['sale_end_date'];
        }

        //Add in the variation image
        //If update images is set, only then update the images
        if($this->update_images){
            if($product_variation['image']){
                $image_1_name = str_replace(' ', '%20', $product_variation['image']);
                $image_1 = fopen($this->image_source_url.$image_1_name, 'r');
                if($image_1){
                    $variation_data['image'] = array('src' => $this->image_source_url.$image_1_name);
                }
            }
            // $variation_data['image'] = array('src' => $this->image_source_url.htmlentities($product_variation['image']));
        }

        //Removed this, need to write scritp to remove all variations and readd them for updating without the below.
        //Removed updating of existing variation size and color as it was applied when created and should not change
        /* 
        $variation_size = array();
        if($product_variation['size'] == 'ZZZ'){
            $variation_size = array('id' => $this->size_index, 'name' => $this->size_name, 'option' => 'GENERAL');
        }else{
            $variation_size = array('id' => $this->size_index, 'name' => $this->size_name, 'option' => $product_variation['size']);
        }
        $variation_data['attributes'] = array(
            array('id' => $this->color_index, 'name' => $this->color_name, 'option' => $product_variation['color']),
            $variation_size,
        );
        */
        
        try {
            $update_variation = $this->woocommerce_data->update_product_variation($parent_id, $variation_id, $variation_data);
            $response = json_encode($update_variation);
        } catch (HttpClientException $e) {
            $response = json_encode(array('error' => 'Failure Reason: '. $e->getMessage()));
            $this->update_pos_log($sku. ' could not be created..');
            $this->update_pos_log('Failure Reason: '. $e->getMessage());

            // echo '<pre><code>' . print_r($e->getMessage(), true) . '</code><pre>'; // Error message.
            // echo '<pre><code>' . print_r($e->getRequest(), true) . '</code><pre>'; // Last request data.
            // echo '<pre><code>' . print_r($e->getResponse(), true) . '</code><pre>'; // Last response data.
        }

        //reset product
        if($this->reset_entries){
            $this->products_class->reset_product($product_variation['sku']);
        }

        return json_decode($response, true);
    }

    /*
    * check product
    *
    * Check if product exists, use this method instead of the Woo search as it's finding false posistives 
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @return void
    */    
    public function d2c_get_site_products($sku){
        $products = array();
        $product = array();

        //now get products from site that match the sku
        $get_args = array('per_page' => 100, 'sku' => $sku);
        $site_products = $this->woocommerce_data->get_products($get_args);     
        //Set count
        $products['count'] = count($site_products);
        $products['products'] = array();
        //Sort and append products to array to check against
        foreach($site_products as $full_product){
            if($full_product->type == 'variable'){
                $variation_list = array();
                $product_variations = $this->woocommerce_data->get_product_variations($full_product->id, array('page' => 1));   

                foreach($product_variations as $variation){
                    $variation_list[$variation->id] = $variation->sku; 
                }
                
                //do a second call for more than 100 variations
                if(count($product_variations) > 99){
                    $product_variations_b = $this->woocommerce_data->get_product_variations($full_product->id, array('page' => 2));   
                    foreach($product_variations_b as $variation_b){
                        $variation_list[$variation_b->id] = $variation_b->sku; 
                    }
                }

                $products['products'][$full_product->sku] = array('id' => $full_product->id,'variations' => $variation_list);

            }else{
                $products['products'][$full_product->sku] = array('id' => $full_product->id, 'variations' => $full_product->sku);
            }
        }

        return $products;
    }

    

    /*
    * check image exists
    *
    * replace the space in the image name with a %20
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param String $image_name The filename of the image to clean
    * @return String $image_name_clean The filename with %20 in it
    */    
    // public function d2c_check_image($image_name){
    //     if($image_name != ''){
    //         $image_name_clean = str_replace(' ', '%20', $image_name);
    //         $image_exists = fopen($this->image_source_url.$image_name_clean, 'r');
    //         if($image_exists){
    //             return $image_name_clean;
    //         }
    //         return false;
    //     }
    // }

    /*
    * test variations
    *
    * pass a parent ID to get all variations
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param INT $parent_id The ID of the parent variable product
    * @return void
    */    
    // public function test_variations($parent_id){
    //     //if variation exists.. update, else create
    //     $product_variations = $this->woocommerce_data->get_product_variations($parent_id);

    //     return $product_variations;
    // }

    /*
    * Record data
    *
    * Record saved data
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param string $message String message to record
    * @return void
    */
    public function record_array_data($data)
    {
        //create file
        // $logfile = fopen($this->logfile, "a+");
        $datafile = fopen('logs/array_data.txt', "a+");
        // $message = $message . ' ' . date('h:i:s A') . "\n";
        fwrite($datafile, $data);
        fclose($datafile);
    }

    /*
    * Update log
    *
    * Update the point of sale import log
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param string $message String message to record
    * @return void
    */
    public function update_pos_log($message)
    {
        //create file
        // $logfile = fopen($this->logfile, "a+");
        $logfile = fopen('logs/pos_import_log_'.date('Y-m-d').'.txt', "a+");
        $message = $message . ' ' . date('h:i:s A') . "\n";
        fwrite($logfile, $message);
        fclose($logfile);
    }
}

// new D2C_Pos2Woo();
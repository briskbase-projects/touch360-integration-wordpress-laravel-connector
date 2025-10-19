<?php
/* NOTE:
* This doc assumes that Colors index in Woo attributes is 1 and Size has an index of 2,
* To make it easy for various sites, setting the indexes in the create_update.class.php
*/

require_once 'classes/pos_products.class.php';
require_once 'classes/wc.class.php';
class D2C_Terms {

    //Endpoints
    public $colors_terms_url = 'https://sabersdecor.co.za/wp-content/uploads/products_colors.json';
    public $sizes_terms_url = 'https://sabersdecor.co.za/wp-content/uploads/products_sizes.json';

    private $products_class = '';
    private $woocommerce_data = '';

    /*
    * NOTE: This doc assumes that Colors index in Woo attributes is 1 and Size has an index of 2,
    * To make it easy for various sites, setting the index here in file just below this note
    */
    private $color_index = 5;
    private $color_name = 'Simple Colours';
    private $size_index = 2;
    private $size_name = 'Size';

    //Instantiate class
    public function __construct(){
        //Instantiate classes
        $this->products_class = new D2c_Products();
        $this->woocommerce_data = new WooCalls();
    }

    /*
    * D2C get POS terms
    *
    * Fetch terms from POS db
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @return NULL
    */
    public function d2c_get_pos_terms(){
        $colors = $this->products_class->fetch_all_terms('color');
        $sizes = $this->products_class->fetch_all_terms('size');

        //Build arrays from json feeds
        $site_colors = json_decode(file_get_contents($this->colors_terms_url));
        $site_sizes = json_decode(file_get_contents($this->sizes_terms_url));

        //an empty array for both attributes
        $atts = array('colors' => array(), 'sizes' => array());

        foreach($colors['terms'] as $color){
            if(!in_array($color, $site_colors)){
                $atts['colors'][] = $color;
            }
        }

        foreach($sizes['terms'] as $size){
            if(!in_array($size, $site_sizes)){
                $atts['sizes'][] = $size;
            }
        }

        return $atts;
    }

    public function d2c_create_missing_terms(){
        $atts = $this->d2c_get_pos_terms();

        // Color and Size arrays of items to create
        if(count($atts['colors']) > 0){
            $colors_data = array();
            foreach($atts['colors'] as $color_term){
                $colors_data['create'][] = array('name' => $color_term);
            }
            $colors_results = $this->woocommerce_data->batch_product_attribute_terms($this->color_index, $colors_data);
        }

        if(count($atts['sizes']) > 0){
            $sizes_data = array();
            foreach($atts['sizes'] as $size_term){
                if($size_term == 'ZZZ'){
                    $size_term = 'GENERAL';
                }
                $sizes_data['create'][] = array('name' => $size_term);
            }
            $sizes_results = $this->woocommerce_data->batch_product_attribute_terms($this->size_index, $sizes_data);
        }

        $results = array('colors' => $colors_results, 'sizes' => $sizes_results);

        return $results;
    }
}
<?php
/* NOTE:
* This doc assumes that Colors index in Woo attributes is 1 and Size has an index of 2,
* To make it easy for various sites, setting the indexes in the create_update.class.php
*/

require_once 'classes/create_update.class.php';

//Instantiate classes
$pos_class = new D2C_Pos2Woo();
$products_class = new D2c_Products(); 
$woocommerce_data = new WooCalls(); 

//Fetch attributes on site
$attributes = $woocommerce_data->get_product_attributes();
// echo count($attributes);
// echo '<br />';
// echo '<pre>';
// print_r($attributes);
// echo '</pre>';
// exit;

$colors = $woocommerce_data->get_product_attribute_terms(5, TRUE);
// $sizes = $woocommerce_data->get_product_attribute_terms(2, TRUE);

echo '<pre>';
print_r($colors);
echo '</pre>';
exit;

foreach($attributes as $attribute){
    if($attribute->name == 'Simple Colours' || $attribute->name == 'Size'){
        $terms = $woocommerce_data->get_product_attribute_terms($attribute->id, TRUE);
        $attribute_terms[$attribute->id] = array('id' => $attribute->id, 'name' => $attribute->name, 'slug'=> $attribute->slug, 'terms' => $terms, 'terms_count' => count($terms));
    }
}
// echo '<br />';
// echo '<pre>';
// print_r($attribute_terms);
// echo '</pre>';
// exit;

//Now fetch from POS, Fetch products from DB
$pos_products = $products_class->fetch_latest_products();
// echo '<pre>';
// print_r($pos_products);
// echo '</pre>';
// exit;

$atts = array('colors' => array(), 'sizes' => array());

//foreach feed from POS server
foreach($pos_products['products'] as $sku => $product_variations){
    if(count($product_variations) > 1){
        foreach($product_variations as $variation){
            // echo $variation['sku'].' - Color: '.$variation['color'].' - Size:'.$variation['size'].'<br />'; 
            if($variation['color'] != NULL){
                if(!in_array($variation['color'], $atts['colors'])){
                    $atts['colors'][] = $variation['color'];
                }
            }
            if($variation['size'] != NULL){
                if(!in_array($variation['size'], $atts['sizes'])){
                    $atts['sizes'][] = $variation['size'];
                }
            }
        }
    }
}

// Color and Size arrays of items to create
//COLORS
$colors_to_create = array();
//Now we add to site those which are missing
foreach($atts['colors'] as $pos_color){
    //COLORS
    //if does not exist on site, create it
    if(!in_array(htmlentities($pos_color), $attribute_terms[$pos_class->color_index]['terms'])){
        // echo $pos_color .'<br />';
        $colors_to_create[] = $pos_color;
    }
}

// echo '<pre>';
// print_r($colors_to_create);
// echo '</pre>';
// exit;

if(count($colors_to_create) > 0){
    $colors_data = array();
    foreach($colors_to_create as $term){
        $colors_data['create'][] = array('name' => $term);
    }
    $colors_results = $woocommerce_data->batch_product_attribute_terms($pos_class->color_index, $colors_data);
}

//SIZES
$sizes_to_create = array();
//Now we add to site those which are missing
foreach($atts['sizes'] as $pos_size){
    //COLORS
    //if does not exist on site, create it
    if(!in_array(htmlentities($pos_size), $attribute_terms[$pos_class->size_index]['terms'])){
        // echo $pos_size .'<br />';
        $sizes_to_create[] = $pos_size;
    }
}

if(count($sizes_to_create) > 0){
    $sizes_data = array();
    foreach($sizes_to_create as $term){
        if($term == 'ZZZ'){
            $term = 'GENERAL';
        }
        $sizes_data['create'][] = array('name' => $term);
    }
    $sizes_results = $woocommerce_data->batch_product_attribute_terms($pos_class->size_index, $sizes_data);
}

$results = array('colors' => $colors_results, 'sizes' => $sizes_results);

echo '<pre>';
print_r($results);
echo '</pre>';
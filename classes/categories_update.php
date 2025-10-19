<?php
//header('Content-Type: application/json');

require_once 'classes/pos_products.class.php';
require_once 'classes/wc.class.php';
use Automattic\WooCommerce\HttpClient\HttpClientException;

//Instantiate classes
$woocommerce_data = new WooCalls();
$products_class = new D2c_Products();
$image_source_url = 'http://endpoint.web2go.co.za/endpoint.web2go.co.za/sabers/Images/';

//Fetch products from DB
$pos_products = $products_class->fetch_latest_products();
// $categories = $woocommerce_data->get_product_category_by_name('internet');
// $created_cat = $woocommerce_data->create_product_categories(array( 'name' => 'Specials'));
$site_categories = $woocommerce_data->get_product_categories();

echo '<pre>';
print_r($site_categories);
echo '</pre>';

exit;

if($pos_products['product_count'] > 0){
    //foreach feed from POS server
    foreach($pos_products['products'] as $sku => $product_group){

        $parent = $woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['category_name']));    

        if(!empty($parent)){
            $parent_id = $parent[0]->id;
            echo 'Parent cat found: '.$parent[0]->name.'<br />';
        }else{
            echo 'Parent cat not found: <br />';
            $cat_data = $woocommerce_data->create_product_categories(array('name' => $product_group[0]['category_name']));
            $parent_id = $cat_data->id; 
            echo 'Parent cat created: '.$cat_data->name.'<br />';
        }

        // Now we check the child category and create it if needed.
        $child = $woocommerce_data->get_product_category_by_name(htmlentities($product_group[0]['sub_category_name']));
        if(!empty($child)){
            echo 'Child cat found: '.$child[0]->name.'<br />';
            //update to parent anyway
            $data = array('parent' => $parent_id);
            $cat_data = $woocommerce_data->update_product_category($child[0]->id, $data);
        }else{
            //create the child cat and assign it to parent
            $cat_data = $woocommerce_data->create_product_categories(array( 'name' => $product_group[0]['sub_category_name'], 'parent' => $parent_id));
            echo 'Child cat not found, creating: '.$cat_data->name.'<br />';
        }
    }
}

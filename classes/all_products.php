<?php

require_once 'classes/pos_products.class.php';
//Instantiate classes
$products_class = new D2c_Products();

//Fetch products from DB
// $pos_products = $products_class->fetch_latest_products();
$pos_products = $products_class->fetch_all_products();

echo '<pre>';
print_r($pos_products);
echo '</pre>';
exit;
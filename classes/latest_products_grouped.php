<?php

header('Content-Type: application/json');

require_once 'classes/pos_products.class.php';
//Instantiate classes
$products_class = new D2c_Products();

//Fetch products from DB
$pos_products = $products_class->fetch_distinct_products();

// echo '<pre>';
// print_r($pos_products);
// echo '</pre>';

echo json_encode($pos_products, JSON_PRETTY_PRINT);
<?php
require_once 'classes/create_update.class.php';

//Instantiate classes
$pos_class = new D2C_Pos2Woo();

//Fetch products from DB
$results = $pos_class->d2c_check_products();

echo '<pre>';
print_r($results);
echo '</pre>';

exit;
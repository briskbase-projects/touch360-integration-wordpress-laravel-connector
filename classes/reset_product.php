<?php
require_once 'classes/create_update.class.php';

//Instantiate classes
$pos_class = new D2C_Pos2Woo();

if($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST)) {
    $results = $pos_class->d2c_product_reset($_POST['sku']);
}

echo '<pre>';
print_r($results);
echo '</pre>';

exit;
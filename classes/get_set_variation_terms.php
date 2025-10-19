<?php
require_once 'classes/terms.class.php';
$terms = new D2C_Terms();

$results = $terms->d2c_create_missing_terms();

echo '<pre>';
print_r($results);
echo '</pre>';
<?php
//if ( ! defined( 'ABSPATH' ) ) {
//    exit; // Exit if accessed directly
//}
error_reporting(E_ALL);

require_once 'database.class.php';

/*
Endpoints and tests:
XML File: http://endpoint.web2go.co.za/endpoint.web2go.co.za/alcell_new_endpoint/Stock/StockMasterWeb.xml
Import Link: http://endpoint.web2go.co.za/alcell_new/system/classes/import.class.php
Latest products: http://endpoint.web2go.co.za/alcell_new/system/latest_products.php
*/

class D2c_CronImport {


    public $logfile = 'pos_import_cron_log.txt';
    public $db = '';
    public $table = 'products_list';

    public $time_start = '';
    public $time_end = '';

    public $unix_base_date = '946684800';

    public function __construct() {
        $this->db = new database();
    }


    public function update_pos_hourly(){
        set_time_limit(0);

        if(file_exists($this->logfile)){
            unlink($this->logfile);
        }

        //log start with time
        $this->time_start = microtime(true);
        $this->update_pos_log('Cron Started');

        //$latest_file = __DIR__.'/../1/D-STOCK.CSV';
        //ftp://posdehnyhv_0:mfJ5t5IJlz77qL5AYr3I@pos.design2code.co.za/brandsmegastore/1/D-STOCK.CSV

        //Original endpoint for the XML file
        // $latest_file = '../../../endpoint.web2go.co.za/alcell/Stock/StockMasterWeb.xml';

        //New endpoint for the new xml file with the sales fields
        // $stockmaster = 'StockMasterWeb_v2.xml';
        // $latest_file = '../../../endpoint.web2go.co.za/touch365_v2/Stock/'.$stockmaster;
        $stockmaster = 'StockMasterWeb.xml';
        $latest_file = '../../endpoint.web2go.co.za/sabers/Stock/'.$stockmaster;

        if(file_exists($latest_file)) {
            $xml = simplexml_load_file($latest_file) or die("Error: Cannot create object");
            $products = array();
            $categories = array();
            $sub_categories = array();
            $sizes = array();
            $colors = array();
            $process = TRUE;

            // echo '<pre>';
            // foreach($xml->stockmaster as $product){
            //   print_r($product);
            // }
            // echo '</pre>';
            // exit;

            //Create an array of Main Categories
            foreach($xml->stockdepartmentmaster as $cat){
                //Change from Object to Array
                $cat_array = json_decode(json_encode($cat), true);
                $categories[$cat_array['DEPARTMENTCODE']] = $cat_array['DEPARTMENTNAME'];
            }
            //Create an array of Sub Categories
            foreach($xml->stocksubdepartmentmaster as $subcat){
                //Change from Object to Array
                $subcat_array = json_decode(json_encode($subcat), true);
                $sub_categories[$subcat_array['DEPARTMENTCODE']][$subcat_array['SUBDEPARTMENTCODE']] = $subcat_array['SUBDEPARTMENTNAME'];
            }
            // echo '<pre>';
            // print_r($categories);
            // print_r($sub_categories);
            // echo '</pre>';
            // exit;


            //Create an array of sizes
            foreach($xml->sizemaster as $size){
                //Change from Object to Array
                $size_array = json_decode(json_encode($size), true);
                $sizes[$size_array['SIZECODE']] = $size_array['SIZENAME'];
            }
            //Create an array of colors
            foreach($xml->colourmaster as $color){
                //Change from Object to Array
                $color_array = json_decode(json_encode($color), true);
                $colors[$color_array['COLOURCODE']] = $color_array['COLOURNAME'];
            }
            // echo '<pre>';
            // print_r($sizes);
            // print_r($colors);
            // echo '</pre>';
            // exit;

            foreach($xml->stockmaster as $product){
                //Change from Object to Array
                $product_array = json_decode(json_encode($product), true);

                //set vars
                $sku = '';
                $title = '';
                $description = '';
                $web_description = '';
                $cat = '';
                $cat_name = '';
                $subcat = '';
                $subcat_name = '';
                $price_excl = '0.00';
                $price_incl = '0.00';
                $stock = '';
                $images = array();
                $length = '0';
                $breadth = '0';
                $height = '0';
                $weight = '0';
                //Sale data
                $sale_excl = '0.00';
                $sale_incl = '0.00';
                $sale_start_date = '0';
                $sale_end_date = '0';

                //Variation Data
                $size_code = '';
                $size_name = '';
                $color_code = '';
                $color_name = '';

                if(!empty($product_array['SIZECODE'])){
                  $size_code = $product_array['SIZECODE'];
                  if(!empty($sizes[$product_array['SIZECODE']])){
                    $size_name = $sizes[$product_array['SIZECODE']];
                  }
                }

                if(!empty($product_array['COLCODE'])){
                  $color_code = $product_array['COLCODE'];
                  if(!empty($colors[$product_array['COLCODE']])){
                    $color_name = $colors[$product_array['COLCODE']];
                  }
                }

                //SKU
                if(!empty($product_array['STOCKCODE'])){
                    $sku = $product_array['STOCKCODE'];
                }else{
                    $process = FALSE;
                }
                //Title
                if(!empty($product_array['DESCRIPTION1'])){
                    $title = addslashes($product_array['DESCRIPTION1']);
                }else{
                    $process = FALSE;
                }
                //Description
                if(!empty($product_array['DESCRIPTION2'])){
                    $description = addslashes($product_array['DESCRIPTION2']);
                }
                //WEB Description
                if(!empty($product_array['WEBDESCRIPTION'])){
                    //$web_description = str_replace(array("*", "")," ",$product_array['WEBDESCRIPTION']);
                    // $web_description = $product_array['WEBDESCRIPTION'];
                    $characters = array("*", "<", ">", "-");
                    $stripped = str_replace($characters, "", $product_array['WEBDESCRIPTION']);

                    // $stripped = str_replace(array("”"), '\"', $stripped);
                    // $stripped = str_replace(array("'", "`", "’"), "\'", $stripped);

                    // if(!empty($stripped)){
                    //   $web_description = htmlspecialchars($stripped);
                    // }else{
                    //   $web_description = htmlspecialchars($product_array['WEBDESCRIPTION'], ENT_QUOTES);
                    // }
                    if(!is_array($stripped)){
                      $web_description = htmlspecialchars($stripped);
                      $web_description = stripslashes($stripped);
                      $web_description = trim($stripped);
                    }
                    //$web_description = htmlspecialchars($stripped);
                }

                //DEPARTMENTCODE / Category
                if(!empty($product_array['DEPARTMENTCODE'])){
                    $cat = $product_array['DEPARTMENTCODE'];
                    $cat_key = array_key_exists($cat, $categories);
                    if($cat_key){
                        $cat_name = $categories[$cat];

                        //SUBDEPARTMENTCODE / Sub Category
                        if(!empty($product_array['SUBDEPARTMENTCODE'])){
                            $subcat = $product_array['SUBDEPARTMENTCODE'];
                            if(!empty($sub_categories[$cat][$subcat])){
                              $subcat_name = $sub_categories[$cat][$subcat];
                            }
                        }
                        // echo $title. ' - Cat ' .$cat.' - Catname '.$cat_name.' - SubCat = '.$subcat_name.'<br />';
                    }
                }else{
                    $process = FALSE;
                }


                //SELLINGEXCL / price excluding vat
                if(!empty($product_array['SELLINGEXCL'])){
                    $price_excl = trim($product_array['SELLINGEXCL']);
                }
                //SELLINGINCL / price including vat
                if(!empty($product_array['SELLINGINCL'])){
                    $price_incl = trim($product_array['SELLINGINCL']);
                }

                //SALE EXCL / Sale price excluding vat
                if(!empty($product_array['PROMOSELLEXCL']) && $product_array['PROMOSELLEXCL'] != '0'){
                    $sale_excl = trim($product_array['PROMOSELLEXCL']);
                }
                //SALE INCL / Sale price including vat
                if(!empty($product_array['PROMOSELLINCL']) && $product_array['PROMOSELLEXCL'] != '0'){
                    $sale_incl = trim($product_array['PROMOSELLINCL']);
                }

                //SALE Start Date
                if(!empty($product_array['PROMOFROMDATE']) ){
                  //default entry here is 946677600 which is the date 01/01/2000 12:00:00 AM which is the default in the POS stockmaster file, even for items with no sale on
                  $sale_start_date = strtotime(str_replace('/', '-',$product_array['PROMOFROMDATE']));
                }
                //SALE End Date
                if(!empty($product_array['PROMOTODATE']) ){
                  //default entry here is 946677600 which is the date 01/01/2000 12:00:00 AM which is the default in the POS stockmaster file, even for items with no sale on
                  $sale_end_date = strtotime(str_replace('/', '-',$product_array['PROMOTODATE']));
                }

                //Images
                if(!empty($product_array['IMAGE1'])){
                    $images[] = $product_array['IMAGE1'];
                }
                if(!empty($product_array['IMAGE2'])){
                    $images[] = $product_array['IMAGE2'];
                }
                if(!empty($product_array['IMAGE3'])){
                    $images[] = $product_array['IMAGE3'];
                }
                if(!empty($product_array['IMAGE4'])){
                    $images[] = $product_array['IMAGE4'];
                }
                //Stock
                if(!empty($product_array['AVAILABLEQTY'])){
                    $stock = $product_array['AVAILABLEQTY'];
                }else{
                    //$process = FALSE;
                }
                //Length
                if(!empty($product_array['LENGTH'])){
                    $length = $product_array['LENGTH'];
                }
                //Breadth
                if(!empty($product_array['BREADTH'])){
                    $breadth = $product_array['BREADTH'];
                }
                //Height
                if(!empty($product_array['ITEMHEIGHT'])){
                    $height = $product_array['ITEMHEIGHT'];
                }
                //Weight
                if(!empty($product_array['WEIGHT'])){
                    $weight = $product_array['WEIGHT'];
                }

                //If this product is valid, add to the products array
                if($process){
                  //Add each product row into an array to pass on
                  array_push($products,
                      array(
                          'title' => trim($title),
                          'description' => trim($description),
                          'web_description' => $web_description,
                          'parent_sku' => trim($sku),
                          'sku' => trim($sku.$size_code.$color_code),
                          'price_excluding' => ($price_excl == '0') ? '0.00' : $price_excl,
                          'price_including' => ($price_incl == '0') ? '0.00' : $price_incl,
                          'sale_price_excluding' => ($sale_excl == '0') ? '0.00' : $sale_excl,
                          'sale_price_including' => ($sale_incl == '0') ? '0.00' : $sale_incl,
                          'sale_start_date' => $sale_start_date,
                          'sale_end_date' => $sale_end_date,
                          'category_id' => trim($cat),
                          'sub_category_id' => trim($subcat),
                          'category_name' => trim($cat_name),
                          'sub_category_name' => (!empty($subcat_name)) ? $subcat_name : '',
                          'images' => $images,
                          'stock' => trim(round($stock)),
                          'length' => trim($length),
                          'breadth' => trim($breadth),
                          'height' => trim($height),
                          'weight' => trim($weight),
                          'size_code' => $size_code,
                          'size' => $size_name,
                          'color_code' => $color_code,
                          'color' => $color_name,
                      )
                  );
                }
            }
            //Insert the products
            $this->insert_to_db($products);
           // echo '<pre>';
           // print_r($products);
           // echo '</pre>';
           // exit;

        } else {
            echo 'File not found!';
            $this->update_pos_log('Products File was not found');
        }
    }

    #RETRIEVE TOTAL OF ALL ITEMS IN DB
    public function check_db_total(){
        $sql_query = "SELECT * FROM ".$this->table;
        $results = $this->db->query($sql_query);

        return $results->num_rows;
    }

    #CHECK IF ITEM EXISTS
    public function duplicate_check($product){

        $sql_query = 'SELECT * FROM '.$this->table.' WHERE sku = "'.$product['sku'].'" ';
        // $this->update_pos_log($sql_query);
        $results = $this->db->query($sql_query);

        if($results->num_rows !== 0){
            $row = $this->db->iterate_results($results);
            //Title Update
            if(addslashes($row['title']) !== $product['title']){
                $this->update_product($row['id'], 'title', $product['title']);
                $this->update_pos_log("Successful update of title - SKU:". $product['sku']);
            }

            //Description
            if(empty($row['web_description']) && !empty($product['web_description'])){
              $this->update_product($row['id'], 'web_description', addslashes($product['web_description']));
            }

            //Price Exc
            if($row['price_excluding'] !== $product['price_excluding']){
                $this->update_product($row['id'], 'price_excluding', $product['price_excluding']);
                $this->update_pos_log("Successful update of price excl - SKU:". $product['sku']);
            }
            //Price Inc
            if($row['price_including'] !== $product['price_including']){
                $this->update_product($row['id'], 'price_including', $product['price_including']);
                $this->update_pos_log("Successful update of price incl - SKU:". $product['sku']);
            }

            //Sale Price Exc
            if($row['sale_price_excluding'] !== $product['sale_price_excluding']){
                $this->update_product($row['id'], 'sale_price_excluding', $product['sale_price_excluding']);
                $this->update_pos_log("Successful update of Sale price excl - SKU:". $product['sku']);
            }
            //Sale Price Inc
            if($row['sale_price_including'] !== $product['sale_price_including']){
                $this->update_product($row['id'], 'sale_price_including', $product['sale_price_including']);
                $this->update_pos_log("Successful update of Sale price incl - SKU:". $product['sku']);
            }

            //Sale start date
            if($row['sale_start_date'] !== $product['sale_start_date'] && $product['sale_start_date'] != $this->unix_base_date){
                $this->update_product($row['id'], 'sale_start_date', $product['sale_start_date']);
                $this->update_pos_log("Successful update of Sale start date - SKU:". $product['sku']);
            }

            //Sale end date
            if($row['sale_end_date'] !== $product['sale_end_date'] && $product['sale_end_date'] != $this->unix_base_date){
                $this->update_product($row['id'], 'sale_end_date', $product['sale_end_date']);
                $this->update_pos_log("Successful update of Sale end date - SKU:". $product['sku']);
            }

            //Stock
            if($row['stock'] !== $product['stock']){
                $this->update_product($row['id'], 'stock', $product['stock']);
                $this->update_pos_log("Successful update of stock - SKU:". $product['sku']);
            }
            //Parent Cat ID
            if($row['category_id'] !== $product['category_id']){
                $this->update_product($row['id'], 'category_id', $product['category_id']);
                $this->update_pos_log("Successful update of category id - SKU:". $product['sku']);
            }
            //Parent Cat name
            if($row['category_name'] !== $product['category_name']){
                $this->update_product($row['id'], 'category_name', $product['category_name']);
                $this->update_pos_log("Successful update of category name - SKU:". $product['sku']);
            }
            //Child Cat ID
            if($row['sub_category_id'] !== $product['sub_category_id']){
                $this->update_product($row['id'], 'sub_category_id', $product['sub_category_id']);
                $this->update_pos_log("Successful update of sub category id - SKU:". $product['sku']);
            }
            //Child Cat Name
            if($row['sub_category_name'] !== $product['sub_category_name']){
                $this->update_product($row['id'], 'sub_category_name', $product['sub_category_name']);
                $this->update_pos_log("Successful update of sub category name - SKU:". $product['sku']);
            }
            //DIMENSIONS
            if($row['length'] !== $product['length']){
                $this->update_product($row['id'], 'length', $product['length']);
                $this->update_pos_log("Successful update of length - SKU:". $product['sku']);
            }
            if($row['breadth'] !== $product['breadth']){
                $this->update_product($row['id'], 'breadth', $product['breadth']);
                $this->update_pos_log("Successful update of breadth - SKU:". $product['sku']);
            }
            if($row['height'] !== $product['height']){
                $this->update_product($row['id'], 'height', $product['height']);
                $this->update_pos_log("Successful update of height - SKU:". $product['sku']);
            }
            if($row['weight'] !== $product['weight']){
                $this->update_product($row['id'], 'weight', $product['weight']);
                $this->update_pos_log("Successful update of weight - SKU:". $product['sku']);
            }

            if($row['size_code'] !== $product['size_code']){
                $this->update_product($row['id'], 'size_code', $product['size_code']);
                $this->update_pos_log("Successful update of size code - SKU:". $product['sku']);
            }
            if($row['size'] !== $product['size']){
              $this->update_product($row['id'], 'size', $product['size']);
              $this->update_pos_log("Successful update of size - SKU:". $product['sku']);
            }

            if($row['color_code'] !== $product['color_code']){
                $this->update_product($row['id'], 'color_code', $product['color_code']);
                $this->update_pos_log("Successful update of color code - SKU:". $product['sku']);
            }
            if($row['color'] !== $product['color']){
                $this->update_product($row['id'], 'color', $product['color']);
                $this->update_pos_log("Successful update of color - SKU:". $product['sku']);
            }

            //Product Images update
            if(!empty($product['images'])){
                if(!empty($product['images'][0]) && ($row['image'] !== $product['images'][0])){
                    $this->update_product($row['id'], 'image', $product['images'][0]);
                    $this->update_pos_log("Successful update of image 1 - SKU:". $product['sku']);
                }
                if(!empty($product['images'][1]) && ($row['image_2'] !== $product['images'][1])){
                    $this->update_product($row['id'], 'image_2', $product['images'][1]);
                    $this->update_pos_log("Successful update of image 2 - SKU:". $product['sku']);
                }
                if(!empty($product['images'][2]) && ($row['image_3'] !== $product['images'][2])){
                    $this->update_product($row['id'], 'image_3', $product['images'][2]);
                    $this->update_pos_log("Successful update of image 3 - SKU:". $product['sku']);
                }
                if(!empty($product['images'][3]) && ($row['image_4'] !== $product['images'][3])){
                    $this->update_product($row['id'], 'image_4', $product['images'][3]);
                    $this->update_pos_log("Successful update of image 4 - SKU:". $product['sku']);
                }
            }
        }
        return $results->num_rows;
    }

    #CHECK PRICE & STOCK TO UPDATE
    public function update_product($id, $field, $value){
        // $sql_query = "UPDATE ".$this->table." SET ".$field." = '".$value."', item_status = '1' WHERE id = '".$id."' ";
        $sql_query = 'UPDATE '.$this->table.' SET '.$field.' = "'.$value.'", item_status = 1 WHERE id = '.$id;
        $data = $this->db->query($sql_query);
        if($data){
          $this->update_pos_log("Product ". $field ." updated for DB ID:". $id);
        }else{
          $this->update_pos_log("Failed: Update for DB ID:". $id);
        }
        //$this->update_pos_log($sql_query);
    }

    #INSERT ITEMS TO DB
    public function insert_to_db($products){

        if(!empty($products)){
            $this->update_pos_log('Products exist, Import starting.');
            //echo '<p>Import started</p>';
            //Set marker to new if database has entries
            if($this->check_db_total() > 0){
                $new_item_marker = '0';
            }else{
                $new_item_marker = '1';
            }
            $sql_query = '';
            $failure = FALSE;

            foreach($products as $product){
                //Check if there are duplicates in the db
                $this->update_pos_log('Checking for duplicate for '.$product['sku']);
                // $duplicates = 0;
                $duplicates = $this->duplicate_check($product);

                if($duplicates != 0){
                    //there are duplicate, do nothing
                    $this->update_pos_log('Duplicate found for '.$product['sku']);
                }else{
                    //Add that ish in
                    $this->update_pos_log('Duplicate not found for '.$product['sku']);
                    //Check images
                    $image_1 = '';
                    $image_2 = '';
                    $image_3  = '';
                    $image_4  = '';
                    //If images array not empty
                    if(!empty($product['images'])){
                        if(!empty($product['images'][0])){
                            $image_1 = $product['images'][0];
                        }
                        if(!empty($product['images'][1])){
                            $image_2 = $product['images'][1];
                        }
                        if(!empty($product['images'][2])){
                            $image_3 = $product['images'][2];
                        }
                        if(!empty($product['images'][3])){
                            $image_4 = $product['images'][3];
                        }
                    }

                    $sql_query = 'INSERT INTO '.$this->table.' ( '
                            . 'title, '
                            . 'description, '
                            . 'web_description, '
                            . 'parent_sku, '
                            . 'sku, '
                            . 'price_excluding, '
                            . 'price_including, '
                            . 'sale_price_excluding, '
                            . 'sale_price_including, '
                            . 'sale_start_date, '
                            . 'sale_end_date, '
                            . 'category_id, '
                            . 'category_name, '
                            . 'sub_category_id, '
                            . 'sub_category_name, '
                            . 'image, image_2, image_3, image_4, '
                            . 'stock, '
                            . 'length, '
                            . 'breadth, '
                            . 'height, '
                            . 'weight, '
                            . 'size_code, '
                            . 'size, '
                            . 'color_code, '
                            . 'color
                            ) VALUES ('
                            . '"'.$product['title'].'", '
                            . '"'.$product['description'].'", '
                            . '"'.addslashes($product['web_description']).'", '
                            . '"'.$product['parent_sku'].'", '
                            . '"'.$product['sku'].'", '
                            . '"'.$product['price_excluding'].'", '
                            . '"'.$product['price_including'].'", '
                            . '"'.$product['sale_price_excluding'].'", '
                            . '"'.$product['sale_price_including'].'", '
                            . '"'.$product['sale_start_date'].'", '
                            . '"'.$product['sale_end_date'].'", '
                            . '"'.$product['category_id'].'", '
                            . '"'.$product['category_name'].'", '
                            . '"'.$product['sub_category_id'].'", '
                            . '"'.$product['sub_category_name'].'", '
                            . '"'.$image_1.'", '
                            . '"'.$image_2.'", '
                            . '"'.$image_3.'", '
                            . '"'.$image_4.'", '
                            . '"'.$product['stock'].'", '
                            . '"'.$product['length'].'", '
                            . '"'.$product['breadth'].'", '
                            . '"'.$product['height'].'", '
                            . '"'.$product['weight'].'", '
                            . '"'.$product['size_code'].'", '
                            . '"'.$product['size'].'", '
                            . '"'.$product['color_code'].'", '
                            . '"'.$product['color'].'" '
                            . ')';
                    $result = $this->db->query($sql_query);

                    if($result){
                      $this->update_pos_log("Successful import - SKU:". $product['sku']);
                    }else{
                      $this->update_pos_log("Unsuccessful import - SKU:". $product['sku']);
                      $failure = TRUE;
                    }
                }

            }
            //Add info to end of log file
            $this->time_end = microtime(true);
            $time = $this->time_end - $this->time_start;
            $this->update_pos_log("Import Complete");
            $this->update_pos_log("Script took ".$time." seconds to complete.");
            if($failure){
              $this->update_pos_log("There were issues..");
              // mail('coders@design2code.co.za', 'Alcell POS Issue', 'An error occured with the import, please check log files.');
            }
            echo '<p>Import Complete</p>';

        }else{
            $this->update_pos_log("There are no products to import");
        }
    }

    #CHANGE ALL STATUS TO 0
    public function reset_products(){
        $sql_query = "UPDATE ".$this->table." SET item_status = '0' WHERE item_status = '1'";
        $this->db->query($sql_query);
        $this->update_pos_log("All products reset");
        //echo 'Products reset complete';
    }

    #CHANGE ONE STATUS TO 0
    public function reset_product($id){
        $sql_query = "UPDATE ".$this->table." SET item_status = '0' WHERE id = '".$id."' ";
        $this->db->query($sql_query);
        $this->update_pos_log("Product reset ID: ".$id);
        //echo 'Product reset complete';
    }
    #CHANGE ONE STATUS TO 1
    public function reactivate_product($sku){
        $sql_query = 'UPDATE '.$this->table.' SET item_status = "1" WHERE sku LIKE "%'.$sku.'%"';
        $this->db->query($sql_query);
        //echo 'Product reset complete';
    }

    #CREATE AN ENTRY IN LOG FILE
    public function update_pos_log($message){
            //create file
            $logfile = fopen($this->logfile, "a+");
            $message = $message.' '.date('h:i:s A')."\n";
            fwrite($logfile, $message);
            fclose($logfile);
    }

    //Clean weird characters and quotes from a string
    public function cleanString($text) {
        $utf8 = array(
            '/[áàâãªä]/u'   =>   'a',
            '/[ÁÀÂÃÄ]/u'    =>   'A',
            '/[ÍÌÎÏ]/u'     =>   'I',
            '/[íìîï]/u'     =>   'i',
            '/[éèêë]/u'     =>   'e',
            '/[ÉÈÊË]/u'     =>   'E',
            '/[óòôõºö]/u'   =>   'o',
            '/[ÓÒÔÕÖ]/u'    =>   'O',
            '/[úùûü]/u'     =>   'u',
            '/[ÚÙÛÜ]/u'     =>   'U',
            '/ç/'           =>   'c',
            '/Ç/'           =>   'C',
            '/ñ/'           =>   'n',
            '/Ñ/'           =>   'N',
            '/–/'           =>   '-', // UTF-8 hyphen to "normal" hyphen
            '/[’‘‹›‚]/u'    =>   ' ', // Literally a single quote
            '/[“”«»„]/u'    =>   ' ', // Double quote
            '/ /'           =>   ' ', // nonbreaking space (equiv. to 0x160)
            '/<>/u' =>  ' ',
            '/[^A-Za-z0-9\-]/' => ' ',
        );
        return preg_replace(array_keys($utf8), array_values($utf8), $text);
    }

}//end class

$products = new D2c_CronImport();
$products->update_pos_hourly();

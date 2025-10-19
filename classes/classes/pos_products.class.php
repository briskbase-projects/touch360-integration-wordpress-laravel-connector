<?php
//if ( ! defined( 'ABSPATH' ) ) {
//    exit; // Exit if accessed directly
//}

require_once 'database.class.php';

class D2c_Products {

    public $db = '';
    public $table = 'products_list';

    public function __construct() {
        $this->db = new database();
    }

    /*
    * fetch latest products
    *
    * Fetch products from the db that are marked as edited
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @return NULL
    */
    public function fetch_latest_products(){
      $products_array = array();
      $products_final['product_count'] = array();
      $products_final['products'] = array();
      //possibly pass variables to simplify and target specific items, add a limit in as well
      $sql_query = 'SELECT * FROM `products_list` WHERE item_status = "1" ORDER BY edited DESC LIMIT 100';
      $products = $this->db->query($sql_query);

      //add a count of the products to the response
      array_push($products_final['product_count'], $products->num_rows);

      //If there are results
      if($products->num_rows > 0){
          while($row = $this->db->iterate_results($products)){
            //add them to the response
            array_push($products_array, $row);
          }
      }

      //Now we build the restructured listing
      foreach($products_array as $product){
        //Group by sku
        $products_final['products'][$product['parent_sku']][] = $product;
        // $products_final['products'][] = $product;
      }

      //return result
      return $products_final;
    }

    /*
    * fetch all terms
    *
    * Fetch a specific term
    *
    * @param String $term_type  The name of the term to fetch, eg: size or color
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @return Array $terms_final An array of the terms and a count of them
    */
    public function fetch_all_terms($term_type){
      $terms_array = array();
      $terms_final['term_count'] = array();
      $terms_final['terms'] = array();
      //possibly pass variables to simplify and target specific items, add a limit in as well
      $sql_query = 'SELECT DISTINCT `'.$term_type.'` FROM `products_list`';
      $terms = $this->db->query($sql_query);

      //add a count of the products to the response
      array_push($terms_final['term_count'], $terms->num_rows);

      //If there are results
      if($terms->num_rows > 0){
          while($row = $this->db->iterate_results($terms)){
            //add them to the response
            array_push($terms_final['terms'], $row[$term_type]);
          }
      }
      //return result
      return $terms_final;
    }

    /*
    * fetch all products
    *
    * Fetch all products from the db despite their edited status
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @return Array $products_final An array of the products in the database
    */
    public function fetch_all_products(){
        $products_array = array();
        $products_final['product_count'] = array();
        $products_final['products'] = array();
        //possibly pass variables to simplify and target specific items, add a limit in as well
        $sql_query = 'SELECT * FROM '.$this->table.' WHERE item_status = "1" ORDER BY edited DESC';
        $products = $this->db->query($sql_query);

        array_push($products_final['product_count'], $products->num_rows);
        //If there are results
        if($products->num_rows > 0){
            while($row = $this->db->iterate_results($products)){
              array_push($products_array, $row);
            }
        }
        //Now we build the restructured listing
        foreach($products_array as $product){
            // $products_final[$product['parent_sku']][$product['sku']] = $product;
            $products_final['products'][$product['parent_sku']][] = $product;
        }
        //return result
        return $products_final;
    }

    
    /*
    * fetch distinct products
    *
    * Fetch products grouped by sku (So that there is no products cut mid group)
    * This to replace the latest products called
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @return Array $products_final An array of the products in the database
    */
    public function fetch_distinct_products(){
      $products_array = array();
      $product_count_array = array();
      $products_final['product_count'] = array();
      $products_final['products'] = array();

      //fetch 5 parent SKU's that have been updated
    //   $grouped_query = 'SELECT DISTINCT(`parent_sku`) FROM '.$this->table.' WHERE `item_status` = "1" LIMIT 5';
      $grouped_query = 'SELECT DISTINCT(`parent_sku`), `edited` FROM '.$this->table.' WHERE `item_status` = "1" ORDER BY `edited` DESC';
      // $grouped_query = 'SELECT DISTINCT(`parent_sku`) FROM '.$this->table.' WHERE `parent_sku` = "12221"';
      $groups = $this->db->query($grouped_query);
    
        $processed_parent_skus = [];
        
      //If there are results
      if($groups->num_rows > 0){
          while($group = $this->db->iterate_results($groups)){
            if(count($processed_parent_skus) >= 5){
                break;
            }
            $parent_sku = $group['parent_sku'];

            // Skip already processed parent_skus
            if (in_array($parent_sku, $processed_parent_skus)) {
                continue;
            }
            $processed_parent_skus[] = $parent_sku;


            $sql_query = 'SELECT * FROM '.$this->table.' WHERE `parent_sku` = "'.$group['parent_sku'].'" ORDER BY `edited` DESC';
            $products = $this->db->query($sql_query);
      
            array_push($product_count_array, $products->num_rows);
            //If there are results
            if($products->num_rows > 0){
                while($row = $this->db->iterate_results($products)){
                  array_push($products_array, $row);
                }
            }

          }
      }

      $products_final['product_count'][] = array_sum($product_count_array);

      //Now we build the restructured listing
      foreach($products_array as $product){
          // $products_final[$product['parent_sku']][$product['sku']] = $product;
          $products_final['products'][$product['parent_sku']][] = $product;
      }
      //return result
      return $products_final;
  }


    /*
    * reset product
    *
    * Reset a specific product based on the SKU
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param String $sku  The of the product to reset
    * @return Boolean true
    */
    public function reset_product($sku){
        $sql_query = 'UPDATE '.$this->table.' SET item_status = "0" WHERE sku = "'.$sku.'" ';
        $this->db->query($sql_query);
        return true;
    }

    /*
    * Fetch Specific Product
    *
    * Fetch details of a specific product based on the SKU
    *
    * @Author Nathaniel Hamann <coders@design2code.co.za>
    * @param String $sku  The of the product to fetch
    * @return Boolean true
    */
    public function fetch_specific_product($sku){
      $products_array = array();
      $products_final['product_count'] = array();
      $products_final['products'] = array();
      //possibly pass variables to simplify and target specific items, add a limit in as well
      $sql_query = 'SELECT * FROM '.$this->table.' WHERE parent_sku = "'.$sku.'" ORDER BY edited DESC LIMIT 100';
      // $sql_query = 'SELECT * FROM '.$this->table.' WHERE item_status = "1" ORDER BY edited DESC';
      $products = $this->db->query($sql_query);

      //add a count of the products to the response
      array_push($products_final['product_count'], $products->num_rows);

      //If there are results
      if($products->num_rows > 0){
          while($row = $this->db->iterate_results($products)){
            //add them to the response
            array_push($products_array, $row);
          }
      }

      //Now we build the restructured listing
      foreach($products_array as $product){
        //Group by sku
        $products_final['products'][$product['parent_sku']][] = $product;
        // $products_final['products'][] = $product;
      }

      //return result
      return $products_final;
    }

    public function fetch_latest_products_allimport(){
        $products_array = array();
        // $products_final['product_count'] = array();
        // $products_final['products'] = array();

        //sql to select all main products
        $parent_sql = 'SELECT DISTINCT `parent_sku`, `sku`, `title`, `description`, `item_status`, `edited` FROM `products_list` WHERE `item_status` = "1" ORDER BY `edited` DESC LIMIT 100';
        $products = $this->db->query($parent_sql);

        //If there are results
        if($products->num_rows > 0){
            while($row = $this->db->iterate_results($products)){
              array_push($products_array, $row);
            }
        }

        //Now we build the restructured listing
        foreach($products_array as $product){
            // $products_final['products'][$product['parent_sku']] = $product;
            $product['var_sku'] = $product['sku'];
            $product['sku'] = $product['parent_sku'];
            // $products_final['products'][$product['parent_sku']] = $product;
            // $products_final[$product['parent_sku']] = $product;
            $products_final[] = $product;

            //possibly pass variables to simplify and target specific items, add a limit in as well
            $sql_query = 'SELECT * FROM '.$this->table.' WHERE `parent_sku` = "'. $product['parent_sku'].'"';
            $variations = $this->db->query($sql_query);
            if($variations->num_rows > 0){
                while($variation = $this->db->iterate_results($variations)){
                  // array_push($products_final['products'][$product['parent_sku']], array('variations' => $variation));
                  // $products_final['products'][$product['parent_sku']]['variations'][] = $variation;
                  // $products_final['products'][$variation['sku']] = $variation;
                  // $products_final[$variation['sku']] = $variation;
                  $products_final[] = $variation;
                }
            }
        }
        // echo json_encode($products_array,   JSON_PRETTY_PRINT);
        echo json_encode($products_final,   JSON_PRETTY_PRINT);

    }


    public function fetch_latest_products_parental_feed(){
        $products_array = array();
        $products_final['product_count'] = array();
        $products_final['products'] = array();
        // $products_final['skus'] = array();

        //Plan:
        /*
        * First we fecth disctint products to retrieve listing of all parent sku's
        * Then we fetch based on each SKU.. If more then one then its a variable product, else it is simple
        * Then we provide listing based on that
        */

        //sql to select all main product SKU's
        // $parent_sql = 'SELECT DISTINCT `parent_sku`, `item_status`, `edited` FROM `products_list` WHERE `item_status` = "1" LIMIT 200';
        // $parents = $this->db->query($parent_sql);
        //
        // //If there are results
        // if($parents->num_rows > 0){
        //     while($keys = $this->db->iterate_results($parents)){
        //       $products_array['skus'][] = $keys['parent_sku'];
        //     }
        // }

        //sql to select all main products
        $products_sql = 'SELECT
        `id`,
        `sku`,
        `parent_sku`,
        `title`,
        `description`,
        `web_description`,
        `price_including`,
        `sale_price_including`,
        `sale_start_date`,
        `sale_end_date`,
        `category_name`,
        `sub_category_name`,
        `image`,
        `image_2`,
        `image_3`,
        `image_4`,
        `stock`,
        `length`,
        `breadth`,
        `height`,
        `weight`,
        `size`,
        `color`,
        `item_status`
        FROM `products_list` WHERE `item_status` = "1" LIMIT 200';
        $products = $this->db->query($products_sql);

        //Display the count of total products
        $products_final['product_count'][] = $products->num_rows;

        //If there are results
        if($products->num_rows > 0){
            while($row = $this->db->iterate_results($products)){
              // array_push($products_array, $row);
              $products_array[$row['parent_sku']][] = $row;
            }
        }
        //
        // echo '<pre>';
        // print_r($products_array);
        // echo '</pre>';
        // exit;

        //Now we build the restructured listing
        foreach($products_array as $key => $product){
          //Are there any variations for the
          $variations = count($product);

          $products_final['products'][$key]['id'] = $product[0]['id'];
          $products_final['products'][$key]['sku'] = $product[0]['parent_sku'];
          // $products_final['products'][$key]['sku'] = $product[0]['sku'];
          $products_final['products'][$key]['title'] = $product[0]['title'];
          $products_final['products'][$key]['description'] = $product[0]['description'];
          $products_final['products'][$key]['web_description'] = $product[0]['web_description'];
          if($variations > 1){
            for($x = 0; $x < $variations; $x++){
              $products_final['products'][$key]['variations'][] = $product[$x];
            }
          }else{
            $products_final['products'][$key]['price'] = $product[0]['price_including'];
            $products_final['products'][$key]['sale_price_including'] = $product[0]['sale_price_including'];
            $products_final['products'][$key]['sale_start_date'] = $product[0]['sale_start_date'];
            $products_final['products'][$key]['sale_end_date'] = $product[0]['sale_end_date'];
            $products_final['products'][$key]['category_name'] = $product[0]['category_name'];
            $products_final['products'][$key]['sub_category_name'] = $product[0]['sub_category_name'];
            $products_final['products'][$key]['image'] = $product[0]['image'];
            $products_final['products'][$key]['image_2'] = $product[0]['image_2'];
            $products_final['products'][$key]['image_3'] = $product[0]['image_3'];
            $products_final['products'][$key]['image_4'] = $product[0]['image_4'];
            $products_final['products'][$key]['stock'] = $product[0]['stock'];
            $products_final['products'][$key]['length'] = $product[0]['length'];
            $products_final['products'][$key]['breadth'] = $product[0]['breadth'];
            $products_final['products'][$key]['height'] = $product[0]['height'];
            $products_final['products'][$key]['weight'] = $product[0]['weight'];
            $products_final['products'][$key]['size'] = $product[0]['size'];
            $products_final['products'][$key]['color'] = $product[0]['color'];

          }
          //$products_final['products'][$key]['variations'] = count($product);
        }
        echo '<pre>';
        print_r($products_final);
        echo '</pre>';
        exit;
    }

    public function create_csv_export(){
      // TODO: Images copy, stock check categories

      $parent_data = array (
          array("Title", "Sku", "Parent Sku", "Price", "Sale Price", "Color", "Size", "Description", "Web Description", "Category", "Sub Category", "image", "image_2", "image_3", "image_4", "Stock", "Length", "breadth", "height", "weight"),
          //array("Sku", "Title", "Description"),
      );

      //sql to select all main product SKU's
      $sku_sql = 'SELECT
      DISTINCT `parent_sku`,
      `title`,
      `description`,
      `web_description`,
      `category_name`,
      `sub_category_name`,
      `image`,
      `item_status`,
      `edited`
      FROM `products_list` WHERE `item_status` = "1"';
      $parent_skus = $this->db->query($sku_sql);

      if($parent_skus->num_rows > 0){
        while($skus = $this->db->iterate_results($parent_skus)){
          array_push($parent_data, array(
            $skus['title'],
            $skus['parent_sku'],
            '',
            '',
            '',
            '',
            '',
            $skus['description'],
            $skus['web_description'],
            $skus['category_name'],
            $skus['sub_category_name'],
            $skus['image'],
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            )
          );
        }
      }

      //Will take alot of time, wont fix plugin right now..
      //Manual population..Will manually populate.
      //Will fix plugin but will take a few days
      //No timeline.. meeting with dev then will update on group.

      //Fetch all child products
      $products_sql = 'SELECT
      `parent_sku`,
      `sku`,
      `title`,
      `price_including`,
      `sale_price_including`,
      `color`,
      `size`,
      `description`,
      `web_description`,
      `category_name`,
      `sub_category_name`,
      `image`,
      `image_2`,
      `image_3`,
      `image_4`,
      `stock`,
      `length`,
      `breadth`,
      `height`,
      `weight`,
      `item_status`,
      `edited`
      FROM `products_list` WHERE `item_status` = "1"';
      $products = $this->db->query($products_sql);

      // array("Title", "Sku", "Parent Sku", "Price", "Color", "Size", "Description", "Web Description", "image", "Stock", "Length", "breadth", "height", "weight"),

      //If there are results
      if($products->num_rows > 0){
          while($keys = $this->db->iterate_results($products)){
            // $image_url = 'http://endpoint.web2go.co.za/touch365_v2/system/images/';

            $price = '';
            if($keys['price_including'] != '0.00'){
              $price = $keys['price_including'];
            }
            $sale_price = '';
            if($keys['sale_price_including'] != '0.00'){
              $sale_price = $keys['sale_price_including'];
            }

            // $products_array['skus'][] = $keys['parent_sku'];
            array_push($parent_data, array(
              $keys['title'],
              $keys['sku'],
              $keys['parent_sku'],
              $price,
              $sale_price,
              $keys['color'],
              $keys['size'],
              $keys['description'],
              $keys['web_description'],
              $keys['category_name'],
              $keys['sub_category_name'],
              $keys['image'],
              $keys['image_2'],
              $keys['image_3'],
              $keys['image_4'],
              $keys['stock'],
              $keys['length'],
              $keys['breadth'],
              $keys['height'],
              $keys['weight'])
            );
          }
      }

      //build the parent csv
      //Create a CSV file
      $products_file = fopen('products.csv', 'w');
      foreach ($parent_data as $product_line) {
          //put data into csv file
          fputcsv($products_file, $product_line);
      }
      fclose($products_file);

    }



}

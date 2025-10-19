<?php
//if ( ! defined( 'ABSPATH' ) ) {
//    exit; // Exit if accessed directly
//}

	#DATABASE
	class database{

		/*
			Notes:
			- Check number of rows in a result: num_rows($sql_result)
			- Iterate result rows: while($row = $db->iterate_results($result))
			- SELECT and DELETE: use query() -> returns FALSE on error, return result object on success
			- INSERT: use insert -> returns FALSE on error, returns last inserted ID on success
			- SQL injection prevention: escape($var) - returns escaped value
		*/

		#DB CONFIG

		//Live details
		private $db_host = 'localhost';
		private $db_user = 'design2code_sabers';
		private $db_password = '2[rPAnzKZ^p-';
		private $db_schema = 'design2code_sabers';

		public $logfile = 'pos_import_db_log.txt';


		#CLASS VARS
		private $mysqli;

		#CONSTRUCT
		public function __construct(){
			$this->connect();
		}

		#INITIALISE THE DB CONNECTION
		private function connect(){
			$this->mysqli = mysqli_connect($this->db_host, $this->db_user, $this->db_password, $this->db_schema);
			if(mysqli_connect_errno()){
				// $this->update_db_log("Could not connect to DB:- Error:".$this->mysqli->error);
				return mysqli_connect_error();
			}
		}

		#QUERY
		public function query($sql_query){
			$sql_result = mysqli_query($this->mysqli, $sql_query);
			if(!$sql_result){
				$this->update_db_log("Could not run query:".$sql_query.' - Error:'.$this->mysqli->error);
				// return $this->mysqli->error;
				return false;
			}
			return $sql_result;
		}

		#INSERT
		public function insert($sql_insert){
			$sql_result = mysqli_query($this->mysqli, $sql_insert);
			if(!$sql_result){
				$this->update_db_log("Could not run query:".$sql_insert.' - Error:'.$this->mysqli->error);
				// return $this->mysqli->error;
				return false;
			}
			return $this->get_last_inserted_Id();
		}

		#ITERATE RESULTS
		public function iterate_results($sql_result){
			return mysqli_fetch_assoc($sql_result);
		}

		#NUMBER OF ROWS
		public function num_rows($sql_result){
			return $sql_result->num_rows;
		}

		#ESCAPE - prevent SQL injection
		public function escape($var){
			return $this->mysqli->real_escape_string($var);
		}

		#GET THE LAST INSERTED ID
		private function get_last_inserted_Id(){
			return mysqli_insert_id($this->mysqli);
		}

		#CREATE AN ENTRY IN LOG FILE
		public function update_db_log($message){
						//create file
						$logfile = fopen($this->logfile, "a+");
						$message = $message.' '.date('h:i:s A')."\n";
						fwrite($logfile, $message);
						fclose($logfile);
		}

	}

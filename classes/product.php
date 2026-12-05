<?php
	class Product{
		private PDO $pdo;

		function __construct(PDO $pdo){
			$this -> pdo = $pdo;
		}

		private function status_for($stock){
			return $stock > 0 ? "Available" : "Not Available";
		}

		public function insert_data($Stall_ID, $productname, $price, $stock, $imagePath = null){
			$prep = $this -> pdo -> prepare("INSERT INTO product(Stall_ID, productname, image_path, price, stock, status) VALUES(:Stall_ID, :productname, :image_path, :price, :stock, :status)");
			return $prep -> execute([
				":Stall_ID" => $Stall_ID,
				":productname" => $productname,
                ":image_path" => $imagePath,
				":price" => $price,
				":stock" => $stock,
				":status" => $this -> status_for($stock),
			]);
		}

		
		public function fetch_by_stall($Stall_ID){
			$prep = $this -> pdo -> prepare("SELECT * FROM product WHERE Stall_ID = :Stall_ID ORDER BY Product_ID DESC");
			$prep -> execute([":Stall_ID" => $Stall_ID]);
			return $prep -> fetchAll();
		}

		
		public function update_stock($Product_ID, $Stall_ID, $stock){
			$prep = $this -> pdo -> prepare("UPDATE product SET stock = :stock, status = :status WHERE Product_ID = :Product_ID AND Stall_ID = :Stall_ID");
			return $prep -> execute([
				":stock" => $stock,
				":status" => $this -> status_for($stock),
				":Product_ID" => $Product_ID,
				":Stall_ID" => $Stall_ID,
			]);
		}

		public function delete_data($Product_ID, $Stall_ID){
			$prep = $this -> pdo -> prepare("DELETE FROM product WHERE Product_ID = :Product_ID AND Stall_ID = :Stall_ID");
			return $prep -> execute([":Product_ID" => $Product_ID, ":Stall_ID" => $Stall_ID]);
		}

		
		public function fetch_available($Stall_ID = 0, $search = ''){
			$sql = "SELECT product.*, food_stall.stallname, food_stall.location,
                        COALESCE(review_stats.review_count, 0) AS review_count,
                        review_stats.average_rating
					FROM product INNER JOIN food_stall ON product.Stall_ID = food_stall.Stall_ID
                        LEFT JOIN (
                            SELECT Stall_ID, COUNT(*) AS review_count, AVG(rating) AS average_rating
                            FROM review GROUP BY Stall_ID
                        ) review_stats ON review_stats.Stall_ID = food_stall.Stall_ID
					WHERE product.status = 'Available' AND product.stock > 0 AND food_stall.status = 'Open'";
			$params = [];
			if($Stall_ID > 0){
				$sql .= " AND product.Stall_ID = :Stall_ID";
				$params[":Stall_ID"] = $Stall_ID;
			}
            if ($search !== '') {
                $sql .= " AND (product.productname LIKE :search_name OR food_stall.stallname LIKE :search_stall OR food_stall.location LIKE :search_location)";
                $params[":search_name"] = '%' . $search . '%';
                $params[":search_stall"] = '%' . $search . '%';
                $params[":search_location"] = '%' . $search . '%';
            }
			$sql .= " ORDER BY product.price ASC, product.productname ASC";

			$prep = $this -> pdo -> prepare($sql);
			$prep -> execute($params);
			return $prep -> fetchAll();
		}

		public function fetch_stalls(){
			$prep = $this -> pdo -> prepare("SELECT Stall_ID, stallname FROM food_stall WHERE status = 'Open' ORDER BY stallname");
			$prep -> execute();
			return $prep -> fetchAll();
		}
	}
?>

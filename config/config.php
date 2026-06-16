<?php
    class Database {
        private $host = "localhost";
        private $dbname = "queue-system";
        private $username = "root";
        private $password = "";
        protected  $conn;

        public function __construct() {
            try {
                $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4";
    
                $this->conn = new PDO($dsn, $this->username, $this->password);
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
                    // echo "connected successfully";
            } catch(PDOException $e) {
                throw new RuntimeException("Connection failed: " . $e->getMessage());
            }
        }

    }

?>
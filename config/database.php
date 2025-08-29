<?php
class Database {
    private $host = 'localhost';
    private $db_name = 'xs483187_topicla05';
    private $username = 'xs483187_ow';
    private $password = 'password';
    private $conn;

    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4", 
                $this->username, 
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            echo "接続エラー: " . $exception->getMessage();
        }
        
        return $this->conn;
    }
}
?>
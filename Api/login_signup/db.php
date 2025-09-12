<?php
class Database {
    private $host = 'localhost';
    private $db_name = 'morebites_db'; // Fixed: Changed from 'db_morebites' to match your SQL file
    private $username = 'root';
    private $password = '';
    private $pdo;

    public function getConnection() {
        if ($this->pdo == null) {
            try {
                $this->pdo = new PDO(
                    "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                    $this->username,
                    $this->password,
                    array(
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
                    )
                );
            } catch(PDOException $exception) {
                // Log the error for debugging
                error_log("Database connection error: " . $exception->getMessage());
                throw new Exception("Database connection failed: " . $exception->getMessage());
            }
        }
        return $this->pdo;
    }

    // Test connection method
    public function testConnection() {
        try {
            $pdo = $this->getConnection();
            $stmt = $pdo->query("SELECT 1");
            return true;
        } catch (Exception $e) {
            error_log("Database test failed: " . $e->getMessage());
            return false;
        }
    }

    // Close connection
    public function closeConnection() {
        $this->pdo = null;
    }
}
?>
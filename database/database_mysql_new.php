<?php
/**
 * Hostinger MySQL Database Connection
 * Update the credentials below with your Hostinger database details
 */

class Database {
    private static $instance = null;
    private $connection;
    
    // UPDATE THESE WITH YOUR HOSTINGER DATABASE CREDENTIALS
    // Step 1: Login to Hostinger hPanel
    // Step 2: Go to Databases → MySQL Databases  
    // Step 3: Create new database and user
    // Step 4: Replace the values below with your actual credentials
    
    private $host = 'localhost';                    // Usually localhost for Hostinger
    private $dbname = 'u123456789_wighaven';       // Replace with your actual database name from hPanel
    private $username = 'u123456789_user';         // Replace with your database username from hPanel
    private $password = 'your_database_password';  // Replace with your database password from hPanel
    
    private function __construct() {
        try {
            $this->connection = new PDO(
                "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
                ]
            );
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Database connection failed. Please check your credentials.");
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function execute($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Database execute failed: " . $e->getMessage());
            throw new Exception("Database operation failed");
        }
    }
    
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Database query failed: " . $e->getMessage());
            throw new Exception("Database query failed");
        }
    }
    
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    public function commit() {
        return $this->connection->commit();
    }
    
    public function rollback() {
        return $this->connection->rollback();
    }
}
?>

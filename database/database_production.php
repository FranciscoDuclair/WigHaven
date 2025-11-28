<?php
/**
 * Production Database Connection for Hostinger MySQL
 * Database: u535806934_wighaven
 */

class Database {
    private static $instance = null;
    private $pdo;
    private $host = 'sql201.infinityfree.com';
    private $dbname = 'u535806934_wighaven';
    private $username = 'u535806934_wighaven';
    private $password = '@Lebao666';
    private $charset = 'utf8mb4';

    private function __construct() {
        $this->connect();
    }

    private function connect() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset}",
                PDO::ATTR_PERSISTENT => true,
                PDO::ATTR_TIMEOUT => 30
            ];
            
            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
            
            // Set MySQL specific settings for performance
            $this->pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
            $this->pdo->exec("SET SESSION time_zone = '+00:00'");
            
            // Log successful connection
            error_log("Database connection established successfully");
            
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            
            // In production, show generic error
            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                die("Database connection failed: " . $e->getMessage());
            } else {
                die("Database connection failed. Please try again later.");
            }
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->pdo;
    }

    public function query($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log('Database query error: ' . $e->getMessage() . ' SQL: ' . $sql);
            throw new Exception('Database query failed');
        }
    }

    public function fetchAll($sql, $params = []) {
        return $this->query($sql, $params)->fetchAll();
    }

    public function fetchOne($sql, $params = []) {
        return $this->query($sql, $params)->fetch();
    }

    public function insert($table, $data) {
        $columns = implode(',', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $sql = "INSERT INTO `{$table}` ({$columns}) VALUES ({$placeholders})";
        $this->query($sql, $data);
        
        return $this->pdo->lastInsertId();
    }

    public function update($table, $data, $where, $whereParams = []) {
        $set = [];
        foreach (array_keys($data) as $key) {
            $set[] = "`{$key}` = :{$key}";
        }
        $setClause = implode(', ', $set);
        
        $sql = "UPDATE `{$table}` SET {$setClause} WHERE {$where}";
        $params = array_merge($data, $whereParams);
        
        return $this->query($sql, $params);
    }

    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM `{$table}` WHERE {$where}";
        return $this->query($sql, $params);
    }

    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }

    public function commit() {
        return $this->pdo->commit();
    }

    public function rollback() {
        return $this->pdo->rollback();
    }

    public function execute($sql, $params = []) {
        return $this->query($sql, $params);
    }

    public function getLastInsertId() {
        return $this->pdo->lastInsertId();
    }

    public function rowCount($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }

    // Health check method
    public function healthCheck() {
        try {
            $result = $this->fetchOne("SELECT 1 as test");
            return $result['test'] === 1;
        } catch (Exception $e) {
            error_log("Database health check failed: " . $e->getMessage());
            return false;
        }
    }

    // Get database info
    public function getDatabaseInfo() {
        try {
            $version = $this->fetchOne("SELECT VERSION() as version");
            $tables = $this->fetchAll("SHOW TABLES");
            
            return [
                'version' => $version['version'],
                'tables' => count($tables),
                'host' => $this->host,
                'database' => $this->dbname
            ];
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
}

// Global helper functions
function db() {
    return Database::getInstance();
}

function dbQuery($sql, $params = []) {
    return db()->query($sql, $params);
}

function dbFetchAll($sql, $params = []) {
    return db()->fetchAll($sql, $params);
}

function dbFetchOne($sql, $params = []) {
    return db()->fetchOne($sql, $params);
}

// Test connection on include (only in debug mode)
if (defined('DEBUG_MODE') && DEBUG_MODE) {
    try {
        $db = Database::getInstance();
        if ($db->healthCheck()) {
            error_log("Production database connection test: SUCCESS");
        } else {
            error_log("Production database connection test: FAILED");
        }
    } catch (Exception $e) {
        error_log("Production database connection test error: " . $e->getMessage());
    }
}
?>

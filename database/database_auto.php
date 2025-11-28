<?php
/**
 * Auto-detecting Database Connection for Wig Haven
 * Automatically chooses between SQLite (local) and MySQL (production)
 */

class Database {
    private static $instance = null;
    private $pdo;
    private $isProduction = false;

    private function __construct() {
        $this->detectEnvironment();
        $this->connect();
    }

    private function detectEnvironment() {
        // Check if we're on InfinityFree or production environment
        $this->isProduction = (
            isset($_SERVER['HTTP_HOST']) && 
            (strpos($_SERVER['HTTP_HOST'], 'infinityfree.com') !== false ||
             strpos($_SERVER['HTTP_HOST'], 'great-site.net') !== false ||
             strpos($_SERVER['HTTP_HOST'], 'epizy.com') !== false ||
             !file_exists(__DIR__ . '/wig_haven.db'))
        );
    }

    private function connect() {
        try {
            if ($this->isProduction) {
                $this->connectMySQL();
            } else {
                $this->connectSQLite();
            }
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            
            // Try fallback connection
            if ($this->isProduction) {
                error_log("MySQL connection failed, trying SQLite fallback...");
                try {
                    $this->connectSQLite();
                } catch (PDOException $fallbackError) {
                    die("All database connections failed. Please check configuration.");
                }
            } else {
                die("Database connection failed: " . $e->getMessage());
            }
        }
    }

    private function connectMySQL() {
        // InfinityFree MySQL connection
        $host = 'sql201.infinityfree.com';
        $dbname = 'if0_39994412_wighaven';
        $username = 'if0_39994412';
        $password = 'lebao666';
        
        $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
        $this->pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ]);
        
        error_log("Connected to MySQL database successfully");
    }

    private function connectSQLite() {
        $dbPath = __DIR__ . '/wig_haven.db';
        $this->pdo = new PDO("sqlite:" . $dbPath);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        
        // Enable foreign key constraints and performance optimizations
        $this->pdo->exec("PRAGMA foreign_keys = ON");
        $this->pdo->exec("PRAGMA journal_mode = WAL");
        $this->pdo->exec("PRAGMA synchronous = NORMAL");
        $this->pdo->exec("PRAGMA cache_size = 10000");
        $this->pdo->exec("PRAGMA temp_store = MEMORY");
        
        error_log("Connected to SQLite database successfully");
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function query($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log('Database query error: ' . $e->getMessage());
            error_log('Query: ' . $sql);
            error_log('Params: ' . json_encode($params));
            throw $e;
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
        $placeholders = str_repeat('?,', count($data) - 1) . '?';
        
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $this->query($sql, array_values($data));
        
        return $this->pdo->lastInsertId();
    }

    public function update($table, $data, $where, $whereParams = []) {
        $set = [];
        $params = [];
        
        foreach ($data as $key => $value) {
            $set[] = "{$key} = ?";
            $params[] = $value;
        }
        $setClause = implode(', ', $set);
        
        // Convert named WHERE clause to positional if needed
        $whereClause = $where;
        if (strpos($where, '?') === false && !empty($whereParams)) {
            $whereClause = preg_replace('/:\w+/', '?', $where);
        }
        
        $sql = "UPDATE {$table} SET {$setClause} WHERE {$whereClause}";
        $allParams = array_merge($params, array_values($whereParams));
        
        return $this->query($sql, $allParams);
    }

    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        return $this->query($sql, $params);
    }

    public function execute($sql, $params = []) {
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

    public function getConnection() {
        return $this->pdo;
    }

    public function isProduction() {
        return $this->isProduction;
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
?>

<?php
/**
 * Database connection and utility functions for Wig Haven
 */

class Database {
    private static $instance = null;
    private $pdo;
    private $dbPath;

    private function __construct() {
        $this->dbPath = __DIR__ . '/wig_haven.db';
        $this->connect();
    }

    private function connect() {
        try {
            $this->pdo = new PDO("sqlite:" . $this->dbPath);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Enable foreign key constraints and performance optimizations
            $this->pdo->exec("PRAGMA foreign_keys = ON");
            $this->pdo->exec("PRAGMA journal_mode = WAL");
            $this->pdo->exec("PRAGMA synchronous = NORMAL");
            $this->pdo->exec("PRAGMA cache_size = 10000");
            $this->pdo->exec("PRAGMA temp_store = MEMORY");
            
            $this->createIndexes();
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }

    private function createIndexes() {
        $indexQueries = [
            "CREATE INDEX IF NOT EXISTS idx_products_category_id ON products(category_id)",
            "CREATE INDEX IF NOT EXISTS idx_categories_key ON categories(key)",
            "CREATE INDEX IF NOT EXISTS idx_categories_parent_id ON categories(parent_id)",
            "CREATE INDEX IF NOT EXISTS idx_products_name_desc ON products(name, description)",
            "CREATE INDEX IF NOT EXISTS idx_products_id ON products(id)",
            "CREATE INDEX IF NOT EXISTS idx_products_price ON products(price)"
        ];
        
        foreach ($indexQueries as $query) {
            try {
                $this->pdo->exec($query);
            } catch (PDOException $e) {
                error_log("Index creation error: " . $e->getMessage());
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
            error_log('Database query error: ' . $e->getMessage());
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
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $this->query($sql, $data);
        
        return $this->pdo->lastInsertId();
    }

    public function update($table, $data, $where, $whereParams = []) {
        $set = [];
        foreach (array_keys($data) as $key) {
            $set[] = "{$key} = :{$key}";
        }
        $setClause = implode(', ', $set);
        
        $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
        $params = array_merge($data, $whereParams);
        
        return $this->query($sql, $params);
    }

    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM {$table} WHERE {$where}";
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

    public function databaseExists() {
        return file_exists($this->dbPath);
    }

    public function getDatabasePath() {
        return $this->dbPath;
    }

    public function execute($sql, $params = []) {
        return $this->query($sql, $params);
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

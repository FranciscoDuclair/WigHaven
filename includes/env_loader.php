<?php
/**
 * Environment Configuration Loader for Campay Integration
 */

class EnvLoader {
    private static $loaded = false;
    private static $config = [];
    
    public static function load($filePath = null) {
        if (self::$loaded) {
            return;
        }
        
        if ($filePath === null) {
            $filePath = __DIR__ . '/../config.env';
        }
        
        if (!file_exists($filePath)) {
            throw new Exception("Environment file not found: $filePath");
        }
        
        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            // Skip comments
            if (strpos(trim($line), '#') === 0) {
                continue;
            }
            
            // Parse key=value pairs
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                
                // Remove quotes if present
                if (preg_match('/^(["\'])(.*)\\1$/', $value, $matches)) {
                    $value = $matches[2];
                }
                
                self::$config[$key] = $value;
                
                // Set as environment variable if not already set
                if (!getenv($key)) {
                    putenv("$key=$value");
                }
            }
        }
        
        self::$loaded = true;
    }
    
    public static function get($key, $default = null) {
        self::load();
        return self::$config[$key] ?? getenv($key) ?: $default;
    }
    
    public static function getRequired($key) {
        $value = self::get($key);
        if ($value === null || $value === '') {
            throw new Exception("Required environment variable '$key' is not set");
        }
        return $value;
    }
}

// Auto-load environment variables
EnvLoader::load();
?>

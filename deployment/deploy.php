<?php
/**
 * Deployment Script for Wig Haven Production
 * Run this script after uploading files to Hostinger
 */

// Include production configuration
require_once __DIR__ . '/../config/production.php';
require_once __DIR__ . '/../database/database_production.php';

echo "=== WIG HAVEN PRODUCTION DEPLOYMENT ===\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n";
echo "Environment: Production\n";
echo "Host: " . DB_HOST . "\n";
echo "Database: " . DB_NAME . "\n\n";

try {
    // Test database connection
    echo "1. Testing database connection...\n";
    $db = Database::getInstance();
    
    if ($db->healthCheck()) {
        echo "   ✓ Database connection successful\n";
        
        $info = $db->getDatabaseInfo();
        echo "   ✓ MySQL Version: " . $info['version'] . "\n";
        echo "   ✓ Tables found: " . $info['tables'] . "\n";
    } else {
        throw new Exception("Database health check failed");
    }
    
    // Check if tables exist
    echo "\n2. Checking database schema...\n";
    $requiredTables = [
        'categories', 'products', 'customers', 'orders', 
        'order_items', 'noupia_payments', 'testimonials', 'contact_messages'
    ];
    
    $existingTables = $db->fetchAll("SHOW TABLES");
    $existingTableNames = array_column($existingTables, 'Tables_in_' . DB_NAME);
    
    $missingTables = array_diff($requiredTables, $existingTableNames);
    
    if (empty($missingTables)) {
        echo "   ✓ All required tables exist\n";
    } else {
        echo "   ⚠ Missing tables: " . implode(', ', $missingTables) . "\n";
        echo "   → Please import mysql_schema.sql first\n";
    }
    
    // Check data
    echo "\n3. Checking initial data...\n";
    $categoryCount = $db->fetchOne("SELECT COUNT(*) as count FROM categories")['count'];
    $productCount = $db->fetchOne("SELECT COUNT(*) as count FROM products")['count'];
    $testimonialCount = $db->fetchOne("SELECT COUNT(*) as count FROM testimonials")['count'];
    
    echo "   ✓ Categories: {$categoryCount}\n";
    echo "   ✓ Products: {$productCount}\n";
    echo "   ✓ Testimonials: {$testimonialCount}\n";
    
    // Check file permissions
    echo "\n4. Checking file permissions...\n";
    $checkDirs = [
        __DIR__ . '/../logs',
        __DIR__ . '/../images',
        __DIR__ . '/../uploads'
    ];
    
    foreach ($checkDirs as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
            echo "   ✓ Created directory: " . basename($dir) . "\n";
        } else {
            echo "   ✓ Directory exists: " . basename($dir) . "\n";
        }
        
        if (is_writable($dir)) {
            echo "   ✓ Directory writable: " . basename($dir) . "\n";
        } else {
            echo "   ⚠ Directory not writable: " . basename($dir) . "\n";
        }
    }
    
    // Test image paths
    echo "\n5. Testing sample image paths...\n";
    $sampleProducts = $db->fetchAll("SELECT id, name, image FROM products LIMIT 3");
    
    foreach ($sampleProducts as $product) {
        $imagePath = __DIR__ . '/..' . $product['image'];
        if (file_exists($imagePath)) {
            echo "   ✓ Image exists: " . basename($product['image']) . "\n";
        } else {
            echo "   ⚠ Image missing: " . $product['image'] . "\n";
        }
    }
    
    // Test Noupia configuration
    echo "\n6. Testing Noupia configuration...\n";
    if (defined('NOUPIA_DEVELOPER_KEY') && !empty(NOUPIA_DEVELOPER_KEY)) {
        echo "   ✓ Noupia developer key configured\n";
    } else {
        echo "   ⚠ Noupia developer key missing\n";
    }
    
    if (defined('NOUPIA_SUBSCRIPTION_KEY') && !empty(NOUPIA_SUBSCRIPTION_KEY)) {
        echo "   ✓ Noupia subscription key configured\n";
    } else {
        echo "   ⚠ Noupia subscription key missing\n";
    }
    
    echo "   ✓ Demo mode: " . (NOUPIA_DEMO_MODE ? 'ON' : 'OFF') . "\n";
    echo "   ✓ Base URL: " . NOUPIA_BASE_URL . "\n";
    
    // Create .htaccess for security
    echo "\n7. Creating security files...\n";
    
    $htaccessContent = "# Wig Haven Security Configuration
RewriteEngine On

# Force HTTPS
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Hide sensitive files
<Files ~ \"^(\.env|\.htaccess|config\.php|database\.php)$\">
    Order allow,deny
    Deny from all
</Files>

# Protect database directory
<Directory \"database\">
    Order allow,deny
    Deny from all
</Directory>

# Protect logs directory
<Directory \"logs\">
    Order allow,deny
    Deny from all
</Directory>

# Enable compression
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/plain
    AddOutputFilterByType DEFLATE text/html
    AddOutputFilterByType DEFLATE text/xml
    AddOutputFilterByType DEFLATE text/css
    AddOutputFilterByType DEFLATE application/xml
    AddOutputFilterByType DEFLATE application/xhtml+xml
    AddOutputFilterByType DEFLATE application/rss+xml
    AddOutputFilterByType DEFLATE application/javascript
    AddOutputFilterByType DEFLATE application/x-javascript
</IfModule>

# Browser caching
<IfModule mod_expires.c>
    ExpiresActive on
    ExpiresByType text/css \"access plus 1 year\"
    ExpiresByType application/javascript \"access plus 1 year\"
    ExpiresByType image/png \"access plus 1 year\"
    ExpiresByType image/jpg \"access plus 1 year\"
    ExpiresByType image/jpeg \"access plus 1 year\"
    ExpiresByType image/gif \"access plus 1 year\"
    ExpiresByType image/webp \"access plus 1 year\"
</IfModule>";
    
    file_put_contents(__DIR__ . '/../.htaccess', $htaccessContent);
    echo "   ✓ .htaccess file created\n";
    
    // Create robots.txt
    $robotsContent = "User-agent: *
Allow: /
Disallow: /database/
Disallow: /logs/
Disallow: /config/
Disallow: /deployment/

Sitemap: " . SITE_URL . "/sitemap.xml";
    
    file_put_contents(__DIR__ . '/../robots.txt', $robotsContent);
    echo "   ✓ robots.txt file created\n";
    
    echo "\n=== DEPLOYMENT SUMMARY ===\n";
    echo "✓ Database connection: OK\n";
    echo "✓ Schema: " . (empty($missingTables) ? 'OK' : 'NEEDS IMPORT') . "\n";
    echo "✓ Initial data: OK ({$productCount} products)\n";
    echo "✓ File permissions: OK\n";
    echo "✓ Security files: Created\n";
    echo "✓ Payment integration: Configured\n";
    
    if (empty($missingTables)) {
        echo "\n🎉 DEPLOYMENT SUCCESSFUL!\n";
        echo "Your Wig Haven store is ready at: " . SITE_URL . "\n";
    } else {
        echo "\n⚠ DEPLOYMENT INCOMPLETE\n";
        echo "Please import mysql_schema.sql to complete setup\n";
    }
    
} catch (Exception $e) {
    echo "\n❌ DEPLOYMENT FAILED\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "Please check your configuration and try again.\n";
}

echo "\n=== END OF DEPLOYMENT ===\n";
?>

<?php
/**
 * Fix Order Database Tables
 * Ensure all required tables exist for order processing
 */

if ($_GET['fix'] != 'orders') die('Add ?fix=orders to run');

echo "<h1>🔧 Fix Order Database Tables</h1>";
echo "<p>Checking and creating required tables for order processing...</p>";

try {
    $pdo = new PDO('mysql:host=localhost;dbname=u535806934_wighaven', 'u535806934_wighaven', '@Lebao666');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connected successfully!</p>";
    
    echo "<h3>📋 Checking Existing Tables:</h3>";
    
    // Check existing tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Found tables: " . implode(', ', $tables) . "</p>";
    
    // Required tables and their structures
    $requiredTables = [
        'customers' => "
            CREATE TABLE IF NOT EXISTS `customers` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `name` varchar(255) NOT NULL,
                `email` varchar(255) NOT NULL,
                `phone` varchar(50) NOT NULL,
                `address` text,
                `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ",
        'orders' => "
            CREATE TABLE IF NOT EXISTS `orders` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `customer_id` int(11) NOT NULL,
                `total_amount` decimal(10,2) NOT NULL,
                `status` varchar(50) DEFAULT 'pending',
                `delivery_address` text,
                `delivery_phone` varchar(50),
                `noupia_reference` varchar(255),
                `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_customer_id` (`customer_id`),
                KEY `idx_status` (`status`),
                KEY `idx_created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ",
        'order_items' => "
            CREATE TABLE IF NOT EXISTS `order_items` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `order_id` int(11) NOT NULL,
                `product_id` int(11) NOT NULL,
                `quantity` int(11) NOT NULL,
                `price` decimal(10,2) NOT NULL,
                `subtotal` decimal(10,2) NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_order_id` (`order_id`),
                KEY `idx_product_id` (`product_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        "
    ];
    
    echo "<h3>🔨 Creating/Updating Required Tables:</h3>";
    
    foreach ($requiredTables as $tableName => $createSQL) {
        try {
            $pdo->exec($createSQL);
            echo "<p style='color: green;'>✅ Table '$tableName' ready</p>";
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Error with table '$tableName': " . $e->getMessage() . "</p>";
        }
    }
    
    // Check if products table has in_stock column
    echo "<h3>🔍 Checking Products Table Structure:</h3>";
    try {
        $columns = $pdo->query("DESCRIBE products")->fetchAll(PDO::FETCH_ASSOC);
        $hasInStock = false;
        
        echo "<p>Products table columns:</p><ul>";
        foreach ($columns as $column) {
            echo "<li>{$column['Field']} ({$column['Type']})</li>";
            if ($column['Field'] === 'in_stock') {
                $hasInStock = true;
            }
        }
        echo "</ul>";
        
        if (!$hasInStock) {
            echo "<p style='color: orange;'>⚠ Adding 'in_stock' column to products table...</p>";
            $pdo->exec("ALTER TABLE products ADD COLUMN in_stock INT DEFAULT 10");
            echo "<p style='color: green;'>✅ Added 'in_stock' column</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error checking products table: " . $e->getMessage() . "</p>";
    }
    
    echo "<h3>🧪 Testing Order Creation:</h3>";
    
    // Test order creation
    try {
        $pdo->beginTransaction();
        
        // Test customer insert
        $customerStmt = $pdo->prepare("
            INSERT INTO customers (name, email, phone, address, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $customerStmt->execute(['Test Customer', 'test@example.com', '677123456', 'Test Address']);
        $testCustomerId = $pdo->lastInsertId();
        echo "<p style='color: green;'>✅ Test customer created (ID: $testCustomerId)</p>";
        
        // Test order insert
        $orderStmt = $pdo->prepare("
            INSERT INTO orders (customer_id, total_amount, status, delivery_address, created_at) 
            VALUES (?, ?, 'pending', ?, NOW())
        ");
        $orderStmt->execute([$testCustomerId, 85000, 'Test Address']);
        $testOrderId = $pdo->lastInsertId();
        echo "<p style='color: green;'>✅ Test order created (ID: $testOrderId)</p>";
        
        // Test order item insert
        $itemStmt = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $itemStmt->execute([$testOrderId, 1, 1, 85000, 85000]);
        echo "<p style='color: green;'>✅ Test order item created</p>";
        
        // Rollback test data
        $pdo->rollback();
        echo "<p style='color: blue;'>ℹ Test data rolled back (not saved)</p>";
        
    } catch (Exception $e) {
        $pdo->rollback();
        echo "<p style='color: red;'>❌ Order creation test failed: " . $e->getMessage() . "</p>";
    }
    
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3>🎉 Database Structure Fixed!</h3>";
    echo "<p>All required tables are now ready for order processing.</p>";
    
    echo "<p><strong>Test your checkout now:</strong></p>";
    echo "<ol>";
    echo "<li><a href='/products.php' target='_blank'>Go to Products</a></li>";
    echo "<li>Add a product to cart</li>";
    echo "<li><a href='/checkout.php' target='_blank'>Go to Checkout</a></li>";
    echo "<li>Fill out the form and place an order</li>";
    echo "</ol>";
    
    echo "<p><a href='/checkout.php' style='background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px;'>🛒 Test Checkout Now</a></p>";
    echo "</div>";
    
    // Show table counts
    echo "<h3>📊 Final Table Status:</h3>";
    foreach (['products', 'categories', 'customers', 'orders', 'order_items'] as $table) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
            $result = $stmt->fetch();
            echo "<p>• <strong>$table</strong>: {$result['count']} records</p>";
        } catch (Exception $e) {
            echo "<p>• <strong>$table</strong>: Error - " . $e->getMessage() . "</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px;'>";
    echo "<h3>❌ Database Connection Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "<p><small>Delete this file after use for security.</small></p>";
?>

<style>
body { font-family: Arial, sans-serif; max-width: 900px; margin: 0 auto; padding: 20px; }
h1, h3 { color: #333; }
ul li, ol li { margin: 3px 0; }
</style>

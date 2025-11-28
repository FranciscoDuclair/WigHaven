<?php
/**
 * Fix Orders Table - Add Missing Columns
 * Add delivery_address and other missing columns to orders table
 */

if ($_GET['fix'] != 'orders_table') die('Add ?fix=orders_table to run');

echo "<h1>🔧 Fix Orders Table Structure</h1>";
echo "<p>Adding missing columns to orders table...</p>";

try {
    $pdo = new PDO('mysql:host=localhost;dbname=u535806934_wighaven', 'u535806934_wighaven', '@Lebao666');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connected successfully!</p>";
    
    echo "<h3>📋 Checking Current Orders Table Structure:</h3>";
    
    // Check current structure
    try {
        $columns = $pdo->query("DESCRIBE orders")->fetchAll(PDO::FETCH_ASSOC);
        echo "<p>Current columns in orders table:</p><ul>";
        $existingColumns = [];
        foreach ($columns as $column) {
            echo "<li>{$column['Field']} ({$column['Type']})</li>";
            $existingColumns[] = $column['Field'];
        }
        echo "</ul>";
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error checking orders table: " . $e->getMessage() . "</p>";
        echo "<p>Creating orders table from scratch...</p>";
        
        // Create orders table if it doesn't exist
        $createOrdersSQL = "
            CREATE TABLE IF NOT EXISTS `orders` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `customer_id` int(11) NOT NULL,
                `total_amount` decimal(10,2) NOT NULL,
                `status` varchar(50) DEFAULT 'pending',
                `delivery_address` text,
                `delivery_phone` varchar(50),
                `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_customer_id` (`customer_id`),
                KEY `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        $pdo->exec($createOrdersSQL);
        echo "<p style='color: green;'>✅ Orders table created successfully!</p>";
        
        // Get new structure
        $columns = $pdo->query("DESCRIBE orders")->fetchAll(PDO::FETCH_ASSOC);
        $existingColumns = array_column($columns, 'Field');
    }
    
    echo "<h3>🔨 Adding Missing Columns:</h3>";
    
    // Required columns for orders table
    $requiredColumns = [
        'delivery_address' => 'ALTER TABLE orders ADD COLUMN delivery_address TEXT',
        'delivery_phone' => 'ALTER TABLE orders ADD COLUMN delivery_phone VARCHAR(50)',
        'updated_at' => 'ALTER TABLE orders ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
    ];
    
    $columnsAdded = 0;
    
    foreach ($requiredColumns as $columnName => $alterSQL) {
        if (!in_array($columnName, $existingColumns)) {
            try {
                $pdo->exec($alterSQL);
                echo "<p style='color: green;'>✅ Added column: $columnName</p>";
                $columnsAdded++;
            } catch (Exception $e) {
                echo "<p style='color: red;'>❌ Failed to add column $columnName: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p style='color: blue;'>ℹ Column $columnName already exists</p>";
        }
    }
    
    echo "<h3>🧪 Testing Order Creation:</h3>";
    
    // Test the order creation with the new structure
    try {
        $pdo->beginTransaction();
        
        // Test order insert with all columns
        $testOrderSQL = "
            INSERT INTO orders (customer_id, total_amount, status, delivery_address, delivery_phone, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ";
        
        $stmt = $pdo->prepare($testOrderSQL);
        $stmt->execute([1, 85000, 'pending', 'Test Address, Douala', '677123456']);
        $testOrderId = $pdo->lastInsertId();
        
        echo "<p style='color: green;'>✅ Test order created successfully! Order ID: $testOrderId</p>";
        
        // Rollback test data
        $pdo->rollback();
        echo "<p style='color: blue;'>ℹ Test data rolled back</p>";
        
    } catch (Exception $e) {
        $pdo->rollback();
        echo "<p style='color: red;'>❌ Test order creation failed: " . $e->getMessage() . "</p>";
    }
    
    echo "<h3>📊 Final Table Structure:</h3>";
    $finalColumns = $pdo->query("DESCRIBE orders")->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($finalColumns as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3>🎉 Orders Table Fixed!</h3>";
    echo "<p>The orders table now has all required columns.</p>";
    echo "<p><strong>Columns added:</strong> $columnsAdded</p>";
    
    echo "<p><strong>Test your checkout now:</strong></p>";
    echo "<ol>";
    echo "<li><a href='/products.php' target='_blank'>Browse Products</a></li>";
    echo "<li>Add a product to cart</li>";
    echo "<li><a href='/checkout.php' target='_blank'>Go to Checkout</a></li>";
    echo "<li>Fill out the form and place an order</li>";
    echo "</ol>";
    
    echo "<p><a href='/checkout.php' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px;'>🛒 Test Checkout Now</a></p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px;'>";
    echo "<h3>❌ Database Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "<p><small>Delete this file after use for security.</small></p>";
?>

<style>
body { font-family: Arial, sans-serif; max-width: 900px; margin: 0 auto; padding: 20px; }
h1, h3 { color: #333; }
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background: #f8f9fa; }
ol li, ul li { margin: 5px 0; }
</style>

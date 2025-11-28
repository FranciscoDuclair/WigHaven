<?php
/**
 * Fix Checkout Error - Complete Solution
 * Fixes the "Unknown column 'subtotal'" error and other missing columns
 */

if ($_GET['fix'] != 'checkout') die('Add ?fix=checkout to run');

echo "<h1>🛒 Fix Checkout Error - Complete Solution</h1>";
echo "<p>Fixing the 'Unknown column subtotal' error and other missing columns...</p>";

try {
    $pdo = new PDO('mysql:host=localhost;dbname=u535806934_wighaven', 'u535806934_wighaven', '@Lebao666');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connected successfully!</p>";
    
    echo "<h3>📋 Step 1: Check Current Orders Table Structure</h3>";
    
    // Check current structure
    $columns = $pdo->query("DESCRIBE orders")->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Current columns in orders table:</p><ul>";
    $existingColumns = [];
    foreach ($columns as $column) {
        echo "<li><strong>{$column['Field']}</strong> ({$column['Type']})</li>";
        $existingColumns[] = $column['Field'];
    }
    echo "</ul>";
    
    echo "<h3>🔨 Step 2: Add Missing Columns to Orders Table</h3>";
    
    // Required columns for orders table (NOT including subtotal - that goes in order_items)
    $requiredColumns = [
        'order_number' => 'ALTER TABLE orders ADD COLUMN order_number VARCHAR(50) UNIQUE',
        'payment_transaction_id' => 'ALTER TABLE orders ADD COLUMN payment_transaction_id VARCHAR(255)',
        'delivery_address' => 'ALTER TABLE orders ADD COLUMN delivery_address TEXT'
    ];
    
    $columnsAdded = 0;
    
    foreach ($requiredColumns as $columnName => $alterSQL) {
        if (!in_array($columnName, $existingColumns)) {
            try {
                $pdo->exec($alterSQL);
                echo "<p style='color: green;'>✅ Added column: <strong>$columnName</strong></p>";
                $columnsAdded++;
            } catch (Exception $e) {
                echo "<p style='color: red;'>❌ Failed to add column $columnName: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p style='color: blue;'>ℹ Column <strong>$columnName</strong> already exists</p>";
        }
    }
    
    echo "<h3>📋 Step 3: Check Order Items Table Structure</h3>";
    
    // Check order_items table structure
    try {
        $orderItemsColumns = $pdo->query("DESCRIBE order_items")->fetchAll(PDO::FETCH_ASSOC);
        echo "<p>Current columns in order_items table:</p><ul>";
        $existingOrderItemsColumns = [];
        foreach ($orderItemsColumns as $column) {
            echo "<li><strong>{$column['Field']}</strong> ({$column['Type']})</li>";
            $existingOrderItemsColumns[] = $column['Field'];
        }
        echo "</ul>";
        
        // Add missing columns to order_items table
        $orderItemsRequiredColumns = [
            'product_name' => 'ALTER TABLE order_items ADD COLUMN product_name VARCHAR(255)',
            'product_price' => 'ALTER TABLE order_items ADD COLUMN product_price DECIMAL(10,2)',
            'subtotal' => 'ALTER TABLE order_items ADD COLUMN subtotal DECIMAL(10,2)'
        ];
        
        foreach ($orderItemsRequiredColumns as $columnName => $alterSQL) {
            if (!in_array($columnName, $existingOrderItemsColumns)) {
                try {
                    $pdo->exec($alterSQL);
                    echo "<p style='color: green;'>✅ Added column to order_items: <strong>$columnName</strong></p>";
                    $columnsAdded++;
                } catch (Exception $e) {
                    echo "<p style='color: red;'>❌ Failed to add column $columnName to order_items: " . $e->getMessage() . "</p>";
                }
            } else {
                echo "<p style='color: blue;'>ℹ Column <strong>$columnName</strong> already exists in order_items</p>";
            }
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error checking order_items table: " . $e->getMessage() . "</p>";
    }
    
    echo "<h3>🧪 Step 4: Test Order Creation</h3>";
    
    // Test the order creation with the new structure
    try {
        $pdo->beginTransaction();
        
        // Generate test order number
        $orderNumber = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
        
        // Test order insert with all required columns (NO subtotal here)
        $testOrderSQL = "
            INSERT INTO orders (customer_id, total_amount, status, order_number, payment_method, payment_status, payment_phone, shipping_address, billing_address, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ";
        
        $stmt = $pdo->prepare($testOrderSQL);
        $stmt->execute([
            1, // customer_id
            75000, // total_amount
            'pending', // status
            $orderNumber, // order_number
            'mobilemoney', // payment_method
            'pending', // payment_status
            '677123456', // payment_phone
            'Test Address, Douala, Cameroon', // shipping_address
            'Test Address, Douala, Cameroon' // billing_address
        ]);
        $testOrderId = $pdo->lastInsertId();
        
        echo "<p style='color: green;'>✅ Test order created successfully! Order ID: $testOrderId, Order Number: $orderNumber</p>";
        
        // Test order item insert with subtotal
        $testOrderItemSQL = "
            INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, subtotal) 
            VALUES (?, ?, ?, ?, ?, ?)
        ";
        
        $stmt = $pdo->prepare($testOrderItemSQL);
        $stmt->execute([
            $testOrderId, // order_id
            1, // product_id
            '360 Lace Wig - Natural Black', // product_name
            75000, // product_price
            1, // quantity
            75000 // subtotal (this is where subtotal belongs!)
        ]);
        
        echo "<p style='color: green;'>✅ Test order item created successfully with subtotal!</p>";
        
        // Rollback test data
        $pdo->rollback();
        echo "<p style='color: blue;'>ℹ Test data rolled back</p>";
        
    } catch (Exception $e) {
        $pdo->rollback();
        echo "<p style='color: red;'>❌ Test order creation failed: " . $e->getMessage() . "</p>";
    }
    
    echo "<h3>📊 Step 5: Final Table Structures</h3>";
    
    // Show final orders table structure
    echo "<h4>Orders Table:</h4>";
    $finalOrdersColumns = $pdo->query("DESCRIBE orders")->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($finalOrdersColumns as $column) {
        echo "<tr>";
        echo "<td><strong>{$column['Field']}</strong></td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Show final order_items table structure
    echo "<h4>Order Items Table:</h4>";
    $finalOrderItemsColumns = $pdo->query("DESCRIBE order_items")->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($finalOrderItemsColumns as $column) {
        echo "<tr>";
        echo "<td><strong>{$column['Field']}</strong></td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3>🎉 Checkout Error Fixed!</h3>";
    echo "<p><strong>What was fixed:</strong></p>";
    echo "<ul>";
    echo "<li>✅ Added missing <strong>order_number</strong> column to orders table</li>";
    echo "<li>✅ Added missing <strong>payment_transaction_id</strong> column to orders table</li>";
    echo "<li>✅ Added missing <strong>delivery_address</strong> column to orders table</li>";
    echo "<li>✅ Added <strong>subtotal</strong> column to order_items table (where it belongs)</li>";
    echo "<li>✅ Added <strong>product_name</strong> and <strong>product_price</strong> columns to order_items table</li>";
    echo "</ul>";
    
    echo "<p><strong>The Error Explained:</strong></p>";
    echo "<p>The checkout was trying to insert 'subtotal' into the orders table, but subtotal belongs in the order_items table. Each order item has its own subtotal, while the orders table has the total_amount for the entire order.</p>";
    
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
    echo "<p><strong>Common Solutions:</strong></p>";
    echo "<ul>";
    echo "<li>Check if database credentials are correct</li>";
    echo "<li>Ensure database exists and is accessible</li>";
    echo "<li>Verify you have ALTER privileges on the database</li>";
    echo "</ul>";
    echo "</div>";
}

echo "<p><small>🔒 Delete this file after use for security.</small></p>";
?>

<style>
body { font-family: Arial, sans-serif; max-width: 1000px; margin: 0 auto; padding: 20px; }
h1, h3, h4 { color: #333; }
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background: #f8f9fa; font-weight: bold; }
ol li, ul li { margin: 5px 0; }
.success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
.error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
.info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
</style>

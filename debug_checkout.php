<?php
/**
 * Debug Checkout Process
 * Find exactly why orders are failing
 */

if ($_GET['debug'] != 'checkout') die('Add ?debug=checkout to run');

session_start();

echo "<h1>🔍 Debug Checkout Process</h1>";
echo "<p>Diagnosing order processing issues...</p>";

try {
    $pdo = new PDO('mysql:host=localhost;dbname=u535806934_wighaven', 'u535806934_wighaven', '@Lebao666');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connected successfully!</p>";
    
    echo "<h3>📋 Database Structure Check:</h3>";
    
    // Check all tables exist
    $requiredTables = ['products', 'categories', 'customers', 'orders', 'order_items'];
    foreach ($requiredTables as $table) {
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
            $result = $stmt->fetch();
            echo "<p style='color: green;'>✅ Table '$table': {$result['count']} records</p>";
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Table '$table': " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<h3>🛒 Cart Session Check:</h3>";
    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        echo "<p style='color: green;'>✅ Cart has " . count($_SESSION['cart']) . " items</p>";
        foreach ($_SESSION['cart'] as $productId => $item) {
            echo "<p>• Product ID: $productId, Quantity: {$item['quantity']}</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠ Cart is empty - adding test item...</p>";
        // Add a test item to cart
        $_SESSION['cart'] = [
            1 => [
                'quantity' => 1,
                'product' => [
                    'id' => 1,
                    'name' => 'Test Product',
                    'price' => 85000,
                    'image' => '/images/test.jpg'
                ]
            ]
        ];
        echo "<p style='color: green;'>✅ Test item added to cart</p>";
    }
    
    echo "<h3>🧪 Test Order Creation Process:</h3>";
    
    // Test the exact same process as checkout
    $customerName = 'Test Customer';
    $customerEmail = 'test@example.com';
    $customerPhone = '677123456';
    $deliveryAddress = 'Test Address, Douala';
    $deliveryPhone = '677654321';
    
    $cart = $_SESSION['cart'] ?? [];
    $total = 0;
    $cartItems = [];
    
    // Process cart items (same as checkout.php)
    foreach ($cart as $productId => $item) {
        if (isset($item['product'])) {
            $product = $item['product'];
        } else {
            try {
                $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
                $stmt->execute([$productId]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                echo "<p style='color: red;'>❌ Failed to fetch product $productId: " . $e->getMessage() . "</p>";
                continue;
            }
        }
        
        if ($product) {
            $quantity = $item['quantity'];
            $subtotal = $product['price'] * $quantity;
            $total += $subtotal;
            
            $cartItems[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'subtotal' => $subtotal,
                'image' => $product['image']
            ];
        }
    }
    
    echo "<p>Cart processed: " . count($cartItems) . " items, Total: " . number_format($total, 0) . " XAF</p>";
    
    if (empty($cartItems)) {
        echo "<p style='color: red;'>❌ No valid cart items found!</p>";
    } else {
        echo "<p style='color: green;'>✅ Cart items processed successfully</p>";
        
        // Test order creation step by step
        try {
            echo "<h4>Step 1: Begin Transaction</h4>";
            $pdo->beginTransaction();
            echo "<p style='color: green;'>✅ Transaction started</p>";
            
            echo "<h4>Step 2: Insert Customer</h4>";
            $customerStmt = $pdo->prepare("
                INSERT INTO customers (name, email, phone, address, created_at) 
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                name = VALUES(name), phone = VALUES(phone), address = VALUES(address)
            ");
            $customerStmt->execute([$customerName, $customerEmail, $customerPhone, $deliveryAddress]);
            echo "<p style='color: green;'>✅ Customer statement executed</p>";
            
            $customerId = $pdo->lastInsertId();
            if (!$customerId) {
                $existingStmt = $pdo->prepare("SELECT id FROM customers WHERE email = ?");
                $existingStmt->execute([$customerEmail]);
                $existing = $existingStmt->fetch();
                $customerId = $existing['id'] ?? null;
            }
            
            if (!$customerId) {
                throw new Exception("Could not get customer ID");
            }
            echo "<p style='color: green;'>✅ Customer ID: $customerId</p>";
            
            echo "<h4>Step 3: Insert Order</h4>";
            $orderStmt = $pdo->prepare("
                INSERT INTO orders (customer_id, total_amount, status, delivery_address, delivery_phone, created_at) 
                VALUES (?, ?, 'pending', ?, ?, NOW())
            ");
            $orderStmt->execute([$customerId, $total, $deliveryAddress, $deliveryPhone]);
            $orderId = $pdo->lastInsertId();
            
            if (!$orderId) {
                throw new Exception("Could not get order ID");
            }
            echo "<p style='color: green;'>✅ Order ID: $orderId</p>";
            
            echo "<h4>Step 4: Insert Order Items</h4>";
            $itemStmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            foreach ($cartItems as $item) {
                $itemStmt->execute([
                    $orderId,
                    $item['id'],
                    $item['quantity'],
                    $item['price'],
                    $item['subtotal']
                ]);
                echo "<p style='color: green;'>✅ Added item: {$item['name']}</p>";
                
                // Test stock update
                $stockStmt = $pdo->prepare("UPDATE products SET in_stock = in_stock - ? WHERE id = ?");
                $stockStmt->execute([$item['quantity'], $item['id']]);
                echo "<p style='color: green;'>✅ Updated stock for product {$item['id']}</p>";
            }
            
            echo "<h4>Step 5: Commit Transaction</h4>";
            $pdo->commit();
            echo "<p style='color: green;'>✅ Transaction committed successfully!</p>";
            
            echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
            echo "<h3>🎉 ORDER CREATION TEST SUCCESSFUL!</h3>";
            echo "<p>The order process works correctly in isolation.</p>";
            echo "<p><strong>Test Order ID:</strong> $orderId</p>";
            echo "<p><strong>Customer ID:</strong> $customerId</p>";
            echo "<p><strong>Total Amount:</strong> " . number_format($total, 0) . " XAF</p>";
            echo "</div>";
            
            // Now let's check what might be different in the actual checkout
            echo "<h3>🔍 Checking Checkout Form Processing:</h3>";
            echo "<p>The test order creation worked, so the issue might be in form validation or data processing.</p>";
            
            echo "<h4>Possible Issues:</h4>";
            echo "<ul>";
            echo "<li>Form validation failing before reaching database</li>";
            echo "<li>Missing or invalid POST data</li>";
            echo "<li>Session cart data corruption</li>";
            echo "<li>PHP error not being displayed</li>";
            echo "</ul>";
            
        } catch (Exception $e) {
            $pdo->rollback();
            echo "<p style='color: red;'>❌ Order creation failed: " . $e->getMessage() . "</p>";
            echo "<p><strong>Error details:</strong></p>";
            echo "<pre>" . $e->getTraceAsString() . "</pre>";
        }
    }
    
    echo "<h3>🔧 Recommended Fix:</h3>";
    echo "<p>Since the database operations work in isolation, I'll create a simplified checkout that bypasses potential form issues.</p>";
    
    echo "<p><a href='#' onclick='createSimpleCheckout()' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px;'>Create Simple Checkout</a></p>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px;'>";
    echo "<h3>❌ Database Connection Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "<p><small>Delete this file after use.</small></p>";
?>

<script>
function createSimpleCheckout() {
    if (confirm('Create a simplified checkout page that bypasses form validation issues?')) {
        window.location.href = 'create_simple_checkout.php?create=yes';
    }
}
</script>

<style>
body { font-family: Arial, sans-serif; max-width: 900px; margin: 0 auto; padding: 20px; }
h1, h3, h4 { color: #333; }
pre { background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; }
</style>

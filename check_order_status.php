<?php
/**
 * Check Order Status and Payment Details
 * Diagnose why mobile money confirmation wasn't received
 */

if ($_GET['check'] != 'order') die('Add ?check=order to run');

echo "<h1>📱 Order Status & Payment Diagnostic</h1>";
echo "<p>Checking Order #6 and payment integration...</p>";

try {
    // Try the correct database credentials from memory
    $pdo = new PDO('mysql:host=sql201.infinityfree.com;dbname=if0_39994412_wighaven', 'if0_39994412', '@Lebao666');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connected successfully!</p>";
    
    echo "<h3>📋 Order Details</h3>";
    
    // Get order details
    $orderSQL = "SELECT * FROM orders WHERE id = 6 OR order_number LIKE '%6%' ORDER BY id DESC LIMIT 1";
    $order = $pdo->query($orderSQL)->fetch(PDO::FETCH_ASSOC);
    
    if ($order) {
        echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
        echo "<h4>🛒 Order Information:</h4>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        foreach ($order as $key => $value) {
            echo "<tr><td><strong>$key</strong></td><td>" . htmlspecialchars($value) . "</td></tr>";
        }
        echo "</table>";
        echo "</div>";
        
        // Get order items
        echo "<h4>📦 Order Items:</h4>";
        $itemsSQL = "SELECT * FROM order_items WHERE order_id = ?";
        $stmt = $pdo->prepare($itemsSQL);
        $stmt->execute([$order['id']]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($items) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>Product ID</th><th>Product Name</th><th>Price</th><th>Quantity</th><th>Subtotal</th></tr>";
            foreach ($items as $item) {
                echo "<tr>";
                echo "<td>{$item['product_id']}</td>";
                echo "<td>" . htmlspecialchars($item['product_name'] ?? 'N/A') . "</td>";
                echo "<td>" . number_format($item['product_price'] ?? $item['price'], 0) . " XAF</td>";
                echo "<td>{$item['quantity']}</td>";
                echo "<td>" . number_format($item['subtotal'] ?? ($item['price'] * $item['quantity']), 0) . " XAF</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: orange;'>⚠️ No order items found</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Order #6 not found in database</p>";
        
        // Show recent orders
        echo "<h4>Recent Orders:</h4>";
        $recentSQL = "SELECT * FROM orders ORDER BY id DESC LIMIT 5";
        $recent = $pdo->query($recentSQL)->fetchAll(PDO::FETCH_ASSOC);
        
        if ($recent) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Order Number</th><th>Total</th><th>Status</th><th>Payment Status</th><th>Created</th></tr>";
            foreach ($recent as $r) {
                echo "<tr>";
                echo "<td>{$r['id']}</td>";
                echo "<td>" . htmlspecialchars($r['order_number'] ?? 'N/A') . "</td>";
                echo "<td>" . number_format($r['total_amount'], 0) . " XAF</td>";
                echo "<td>{$r['status']}</td>";
                echo "<td>{$r['payment_status']}</td>";
                echo "<td>{$r['created_at']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    }
    
    echo "<h3>💳 Payment Integration Check</h3>";
    
    // Check if Noupia payments table exists
    try {
        $noupiaSQL = "SELECT * FROM noupia_payments ORDER BY id DESC LIMIT 5";
        $noupiaPayments = $pdo->query($noupiaSQL)->fetchAll(PDO::FETCH_ASSOC);
        
        if ($noupiaPayments) {
            echo "<h4>📱 Recent Noupia Payments:</h4>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Order ID</th><th>Reference</th><th>Amount</th><th>Phone</th><th>Status</th><th>USSD Code</th><th>Created</th></tr>";
            foreach ($noupiaPayments as $payment) {
                echo "<tr>";
                echo "<td>{$payment['id']}</td>";
                echo "<td>{$payment['order_id']}</td>";
                echo "<td>" . htmlspecialchars($payment['noupia_reference']) . "</td>";
                echo "<td>" . number_format($payment['amount'], 0) . " XAF</td>";
                echo "<td>{$payment['phone_number']}</td>";
                echo "<td><strong>{$payment['status']}</strong></td>";
                echo "<td>{$payment['ussd_code']}</td>";
                echo "<td>{$payment['created_at']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: orange;'>⚠️ No Noupia payments found</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Noupia payments table not found: " . $e->getMessage() . "</p>";
    }
    
    echo "<h3>🔧 Troubleshooting Mobile Money Issue</h3>";
    
    echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<h4>🤔 Why you might not have received the confirmation:</h4>";
    echo "<ol>";
    echo "<li><strong>Demo Mode:</strong> If Noupia is in demo mode, no real payment is processed</li>";
    echo "<li><strong>Phone Number Format:</strong> The phone number might not be in the correct format</li>";
    echo "<li><strong>Network Issues:</strong> Temporary network issues with mobile operators</li>";
    echo "<li><strong>Noupia API Issues:</strong> The payment gateway might be experiencing issues</li>";
    echo "<li><strong>Missing Payment Integration:</strong> The payment might not have been properly initiated</li>";
    echo "</ol>";
    echo "</div>";
    
    echo "<h3>🛠️ Manual Payment Verification</h3>";
    
    echo "<div style='background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<h4>📞 Manual Steps to Complete Payment:</h4>";
    echo "<ol>";
    echo "<li><strong>Check your phone:</strong> Look for any pending USSD sessions</li>";
    echo "<li><strong>Dial USSD manually:</strong>";
    echo "<ul>";
    echo "<li><strong>MTN:</strong> Dial *126# → Mobile Money → Pay Bill/Services</li>";
    echo "<li><strong>Orange:</strong> Dial #150# → Orange Money → Pay Services</li>";
    echo "</ul>";
    echo "</li>";
    echo "<li><strong>Use Merchant Code:</strong> Look for Noupia or Wig Haven as merchant</li>";
    echo "<li><strong>Amount:</strong> 65,000 XAF</li>";
    echo "</ol>";
    echo "</div>";
    
    // Check Noupia configuration
    echo "<h3>⚙️ Noupia Configuration Check</h3>";
    
    $configFiles = [
        'includes/noupia_payment.php',
        'config/noupia.php',
        'webhook_noupia.php'
    ];
    
    foreach ($configFiles as $file) {
        $fullPath = __DIR__ . '/' . $file;
        if (file_exists($fullPath)) {
            echo "<p style='color: green;'>✅ Found: $file</p>";
            
            // Check if it contains demo mode
            $content = file_get_contents($fullPath);
            if (strpos($content, 'demo') !== false || strpos($content, 'DEMO') !== false) {
                echo "<p style='color: orange;'>⚠️ $file contains DEMO references</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Missing: $file</p>";
        }
    }
    
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3>✅ Next Steps:</h3>";
    echo "<ol>";
    echo "<li><strong>Check your mobile money balance</strong> to see if payment was deducted</li>";
    echo "<li><strong>Try the manual USSD process</strong> if no automatic prompt appeared</li>";
    echo "<li><strong>Contact your mobile operator</strong> if issues persist</li>";
    echo "<li><strong>Check Noupia dashboard</strong> (if you have access) for transaction status</li>";
    echo "</ol>";
    
    echo "<p><strong>Order Status:</strong> Your order (#6) is recorded in the system. Once payment is confirmed, it will be processed.</p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px;'>";
    echo "<h3>❌ Database Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "<p><small>🔒 Delete this file after use for security.</small></p>";
?>

<style>
body { font-family: Arial, sans-serif; max-width: 1000px; margin: 0 auto; padding: 20px; }
h1, h3, h4 { color: #333; }
table { margin: 10px 0; width: 100%; }
th, td { padding: 8px; text-align: left; border: 1px solid #ddd; }
th { background: #f8f9fa; font-weight: bold; }
ol li, ul li { margin: 5px 0; }
</style>

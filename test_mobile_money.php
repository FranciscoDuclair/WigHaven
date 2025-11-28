<?php
/**
 * Test Mobile Money Integration
 * Diagnose why mobile money confirmation wasn't received for Order #6
 */

if ($_GET['test'] != 'mobile') die('Add ?test=mobile to run');

echo "<h1>📱 Mobile Money Integration Test</h1>";
echo "<p>Testing why you didn't receive mobile money confirmation...</p>";

try {
    // Connect to database with correct credentials
    $pdo = new PDO('mysql:host=sql201.infinityfree.com;dbname=if0_39994412_wighaven', 'if0_39994412', '@Lebao666');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connected successfully!</p>";
    
    echo "<h3>🔍 Step 1: Check Your Recent Order</h3>";
    
    // Get the most recent order
    $orderSQL = "SELECT * FROM orders ORDER BY id DESC LIMIT 1";
    $order = $pdo->query($orderSQL)->fetch(PDO::FETCH_ASSOC);
    
    if ($order) {
        echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
        echo "<h4>🛒 Your Recent Order:</h4>";
        echo "<p><strong>Order ID:</strong> #{$order['id']}</p>";
        echo "<p><strong>Order Number:</strong> " . ($order['order_number'] ?? 'Not set') . "</p>";
        echo "<p><strong>Total Amount:</strong> " . number_format($order['total_amount'], 0) . " XAF</p>";
        echo "<p><strong>Status:</strong> {$order['status']}</p>";
        echo "<p><strong>Payment Status:</strong> {$order['payment_status']}</p>";
        echo "<p><strong>Payment Phone:</strong> " . ($order['payment_phone'] ?? 'Not set') . "</p>";
        echo "<p><strong>Created:</strong> {$order['created_at']}</p>";
        echo "</div>";
        
        $orderId = $order['id'];
        $paymentPhone = $order['payment_phone'] ?? '';
        
    } else {
        echo "<p style='color: red;'>❌ No orders found in database</p>";
        exit;
    }
    
    echo "<h3>💳 Step 2: Check Noupia Payment Records</h3>";
    
    // Check if noupia_payments table exists and has records
    try {
        $noupiaSQL = "SELECT * FROM noupia_payments WHERE order_id = ? ORDER BY id DESC LIMIT 1";
        $stmt = $pdo->prepare($noupiaSQL);
        $stmt->execute([$orderId]);
        $noupiaPayment = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($noupiaPayment) {
            echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
            echo "<h4>📱 Noupia Payment Record Found:</h4>";
            echo "<p><strong>Reference:</strong> {$noupiaPayment['noupia_reference']}</p>";
            echo "<p><strong>Amount:</strong> " . number_format($noupiaPayment['amount'], 0) . " XAF</p>";
            echo "<p><strong>Phone:</strong> {$noupiaPayment['phone_number']}</p>";
            echo "<p><strong>Status:</strong> {$noupiaPayment['status']}</p>";
            echo "<p><strong>USSD Code:</strong> " . ($noupiaPayment['ussd_code'] ?? 'Not set') . "</p>";
            echo "<p><strong>Created:</strong> {$noupiaPayment['created_at']}</p>";
            echo "</div>";
            
            $paymentPhone = $noupiaPayment['phone_number'];
            $reference = $noupiaPayment['noupia_reference'];
            
        } else {
            echo "<p style='color: orange;'>⚠️ No Noupia payment record found for this order</p>";
            echo "<p>This suggests the payment was not properly initiated with Noupia.</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error checking Noupia payments: " . $e->getMessage() . "</p>";
        echo "<p>The noupia_payments table might not exist.</p>";
    }
    
    echo "<h3>🔧 Step 3: Noupia Configuration Check</h3>";
    
    // Load Noupia configuration
    require_once __DIR__ . '/includes/env_loader.php';
    require_once __DIR__ . '/config/payments.php';
    
    $config = require __DIR__ . '/config/payments.php';
    $noupiaConfig = $config['noupia'];
    
    echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<h4>⚙️ Current Configuration:</h4>";
    echo "<p><strong>Demo Mode:</strong> " . ($noupiaConfig['demo_mode'] ? 'YES (No real payments)' : 'NO (Live payments)') . "</p>";
    echo "<p><strong>Base URL:</strong> {$noupiaConfig['base_url']}</p>";
    echo "<p><strong>API Key:</strong> " . (strlen($noupiaConfig['api_key']) > 10 ? substr($noupiaConfig['api_key'], 0, 15) . '...' : 'NOT SET') . "</p>";
    echo "<p><strong>Product Key:</strong> " . (strlen($noupiaConfig['product_key']) > 10 ? substr($noupiaConfig['product_key'], 0, 15) . '...' : 'NOT SET') . "</p>";
    echo "</div>";
    
    echo "<h3>📞 Step 4: Phone Number Analysis</h3>";
    
    if ($paymentPhone) {
        $cleanPhone = preg_replace('/[^0-9]/', '', $paymentPhone);
        
        echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
        echo "<h4>📱 Phone Number Details:</h4>";
        echo "<p><strong>Original:</strong> {$paymentPhone}</p>";
        echo "<p><strong>Clean:</strong> {$cleanPhone}</p>";
        echo "<p><strong>Length:</strong> " . strlen($cleanPhone) . " digits</p>";
        
        // Detect operator
        $prefix = substr($cleanPhone, 0, 2);
        if (in_array($prefix, ['67', '68', '69', '65', '66'])) {
            $operator = 'MTN Mobile Money';
            $ussdCode = '*126#';
            $color = '#1976d2';
        } elseif (in_array($prefix, ['77', '78', '79'])) {
            $operator = 'Orange Money';
            $ussdCode = '#150#';
            $color = '#ff8c00';
        } else {
            $operator = 'Unknown Operator';
            $ussdCode = 'N/A';
            $color = '#666';
        }
        
        echo "<p><strong>Operator:</strong> <span style='color: {$color};'>{$operator}</span></p>";
        echo "<p><strong>USSD Code:</strong> <span style='color: {$color}; font-size: 18px;'>{$ussdCode}</span></p>";
        echo "</div>";
        
    } else {
        echo "<p style='color: red;'>❌ No payment phone number found</p>";
    }
    
    echo "<h3>🚨 Step 5: Why You Didn't Receive Confirmation</h3>";
    
    echo "<div style='background: #fff3cd; color: #856404; padding: 20px; border-radius: 8px; margin: 15px 0;'>";
    echo "<h4>🤔 Possible Reasons:</h4>";
    echo "<ol>";
    
    if ($noupiaConfig['demo_mode']) {
        echo "<li><strong>Demo Mode Active:</strong> The system is in demo mode, so no real payment was processed</li>";
    } else {
        echo "<li><strong>API Issues:</strong> The Noupia API might have failed to process the request</li>";
        echo "<li><strong>Network Problems:</strong> Temporary connectivity issues between your site and Noupia</li>";
        echo "<li><strong>Phone Number Issues:</strong> The phone number format might not be accepted by Noupia</li>";
        echo "<li><strong>Operator Issues:</strong> Your mobile operator might be experiencing issues</li>";
        echo "<li><strong>Account Issues:</strong> Your Noupia account might need verification or have insufficient balance</li>";
    }
    
    echo "</ol>";
    echo "</div>";
    
    echo "<h3>✅ Step 6: Manual Payment Options</h3>";
    
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 15px 0;'>";
    echo "<h4>💰 Complete Your Payment Manually:</h4>";
    
    if ($paymentPhone && $operator !== 'Unknown Operator') {
        echo "<p><strong>Your Phone:</strong> {$paymentPhone}</p>";
        echo "<p><strong>Operator:</strong> {$operator}</p>";
        echo "<p><strong>Amount:</strong> " . number_format($order['total_amount'], 0) . " XAF</p>";
        
        echo "<h5>📞 Manual Steps:</h5>";
        echo "<ol>";
        echo "<li>Dial <strong style='font-size: 18px; color: {$color};'>{$ussdCode}</strong> on your phone</li>";
        
        if ($operator === 'MTN Mobile Money') {
            echo "<li>Select <strong>Pay Bill/Services</strong></li>";
            echo "<li>Select <strong>Online Payment</strong></li>";
            echo "<li>Look for <strong>Noupia</strong> or <strong>Wig Haven</strong></li>";
        } else {
            echo "<li>Select <strong>Pay Services</strong></li>";
            echo "<li>Select <strong>Online Payment</strong></li>";
            echo "<li>Look for <strong>Noupia</strong> or <strong>Wig Haven</strong></li>";
        }
        
        echo "<li>Enter amount: <strong>" . number_format($order['total_amount'], 0) . "</strong></li>";
        if (isset($reference)) {
            echo "<li>Reference: <strong>{$reference}</strong></li>";
        }
        echo "<li>Confirm payment with your PIN</li>";
        echo "</ol>";
        
    } else {
        echo "<p style='color: #856404;'>⚠️ Phone number information not available for manual payment guide</p>";
    }
    
    echo "<p><strong>Alternative:</strong> Contact your mobile operator customer service and mention you want to pay for a Noupia/Wig Haven order.</p>";
    echo "</div>";
    
    echo "<h3>🔄 Step 7: Check Payment Status</h3>";
    
    echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<h4>🔍 Check if Payment Went Through:</h4>";
    echo "<ol>";
    echo "<li><strong>Check your mobile money balance</strong> - Has the amount been deducted?</li>";
    echo "<li><strong>Check SMS history</strong> - Look for any payment confirmations</li>";
    echo "<li><strong>Call your operator:</strong>";
    echo "<ul>";
    echo "<li><strong>MTN:</strong> 677 (Customer Service)</li>";
    echo "<li><strong>Orange:</strong> 1424 (Customer Service)</li>";
    echo "</ul>";
    echo "</li>";
    echo "<li><strong>Refresh this page</strong> to see if payment status updated</li>";
    echo "</ol>";
    echo "</div>";
    
    // Add refresh button
    echo "<div style='text-align: center; margin: 20px 0;'>";
    echo "<a href='?test=mobile' style='background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 5px;'>🔄 Refresh Status</a>";
    echo "<a href='/checkout.php' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 5px;'>🛒 Try New Order</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px;'>";
    echo "<h3>❌ Database Connection Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>This might be why the payment didn't work:</strong></p>";
    echo "<ul>";
    echo "<li>Database connection issues prevent proper order processing</li>";
    echo "<li>Payment records cannot be stored or retrieved</li>";
    echo "<li>The system cannot communicate with Noupia properly</li>";
    echo "</ul>";
    echo "</div>";
}

echo "<p><small>🔒 Delete this file after use for security.</small></p>";
?>

<style>
body { font-family: Arial, sans-serif; max-width: 1000px; margin: 0 auto; padding: 20px; }
h1, h3, h4, h5 { color: #333; }
table { margin: 10px 0; width: 100%; }
th, td { padding: 8px; text-align: left; border: 1px solid #ddd; }
th { background: #f8f9fa; font-weight: bold; }
ol li, ul li { margin: 5px 0; }
</style>

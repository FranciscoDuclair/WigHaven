<?php
/**
 * Test Mobile Money Integration - Hostinger Version
 * Diagnose why mobile money confirmation wasn't received for Order #6
 */

if ($_GET['test'] != 'mobile') die('Add ?test=mobile to run');

echo "<h1>📱 Mobile Money Integration Test - Hostinger</h1>";
echo "<p>Testing why you didn't receive mobile money confirmation...</p>";

// Try multiple database connection methods for Hostinger
$dbConfigs = [
    [
        'host' => 'localhost',
        'dbname' => 'u535806934_wighaven',
        'username' => 'u535806934_wighaven',
        'password' => '@Lebao666',
        'label' => 'Hostinger Standard (localhost)'
    ],
    [
        'host' => 'sql201.infinityfree.com',
        'dbname' => 'if0_39994412_wighaven',
        'username' => 'if0_39994412',
        'password' => '@Lebao666',
        'label' => 'InfinityFree'
    ],
    [
        'host' => 'mysql.hostinger.com',
        'dbname' => 'u535806934_wighaven',
        'username' => 'u535806934_wighaven',
        'password' => '@Lebao666',
        'label' => 'Hostinger MySQL'
    ]
];

$pdo = null;
$connectedConfig = null;

echo "<h3>🔌 Step 1: Testing Database Connections</h3>";

foreach ($dbConfigs as $config) {
    try {
        echo "<p>Testing {$config['label']}...</p>";
        $testPdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']}", $config['username'], $config['password']);
        $testPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Test if we can actually query
        $testPdo->query("SELECT 1")->fetch();
        
        echo "<p style='color: green;'>✅ {$config['label']} - Connection successful!</p>";
        $pdo = $testPdo;
        $connectedConfig = $config;
        break;
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ {$config['label']} - Failed: " . $e->getMessage() . "</p>";
    }
}

if (!$pdo) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px;'>";
    echo "<h3>❌ All Database Connections Failed</h3>";
    echo "<p><strong>This explains why your payment didn't work!</strong></p>";
    echo "<ul>";
    echo "<li>The website cannot connect to the database</li>";
    echo "<li>Orders cannot be stored properly</li>";
    echo "<li>Payment records cannot be saved</li>";
    echo "<li>Noupia integration cannot function</li>";
    echo "</ul>";
    
    echo "<h4>🛠️ Solutions:</h4>";
    echo "<ol>";
    echo "<li><strong>Check Hostinger Database Settings:</strong>";
    echo "<ul>";
    echo "<li>Login to Hostinger hPanel</li>";
    echo "<li>Go to Databases → MySQL Databases</li>";
    echo "<li>Check the correct hostname, database name, and username</li>";
    echo "<li>Reset password if needed</li>";
    echo "</ul>";
    echo "</li>";
    echo "<li><strong>Update your database configuration files</strong> with correct credentials</li>";
    echo "<li><strong>Test connection from your hosting control panel</strong></li>";
    echo "</ol>";
    echo "</div>";
    
    echo "<p><small>🔒 Delete this file after use for security.</small></p>";
    exit;
}

try {
    echo "<p style='color: green;'>✅ Connected using: {$connectedConfig['label']}</p>";
    
    echo "<h3>🔍 Step 2: Check Your Recent Order</h3>";
    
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
        echo "<p><strong>Payment Method:</strong> " . ($order['payment_method'] ?? 'Not set') . "</p>";
        echo "<p><strong>Noupia Reference:</strong> " . ($order['noupia_reference'] ?? 'Not set') . "</p>";
        echo "<p><strong>Created:</strong> {$order['created_at']}</p>";
        echo "</div>";
        
        $orderId = $order['id'];
        $paymentPhone = $order['payment_phone'] ?? '';
        
    } else {
        echo "<p style='color: red;'>❌ No orders found in database</p>";
        
        // Check if orders table exists
        try {
            $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            echo "<p><strong>Available tables:</strong> " . implode(', ', $tables) . "</p>";
            
            if (!in_array('orders', $tables)) {
                echo "<p style='color: red;'>❌ Orders table does not exist! This explains the payment issue.</p>";
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Cannot check tables: " . $e->getMessage() . "</p>";
        }
        
        echo "<p><small>Continue anyway to check configuration...</small></p>";
        $orderId = null;
        $paymentPhone = '';
    }
    
    echo "<h3>💳 Step 3: Check Noupia Payment Records</h3>";
    
    // Check if noupia_payments table exists and has records
    try {
        if ($orderId) {
            $noupiaSQL = "SELECT * FROM noupia_payments WHERE order_id = ? ORDER BY id DESC LIMIT 1";
            $stmt = $pdo->prepare($noupiaSQL);
            $stmt->execute([$orderId]);
            $noupiaPayment = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $noupiaSQL = "SELECT * FROM noupia_payments ORDER BY id DESC LIMIT 1";
            $noupiaPayment = $pdo->query($noupiaSQL)->fetch(PDO::FETCH_ASSOC);
        }
        
        if ($noupiaPayment) {
            echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
            echo "<h4>📱 Noupia Payment Record Found:</h4>";
            echo "<p><strong>Reference:</strong> {$noupiaPayment['noupia_reference']}</p>";
            echo "<p><strong>Amount:</strong> " . number_format($noupiaPayment['amount'], 0) . " XAF</p>";
            echo "<p><strong>Phone:</strong> {$noupiaPayment['phone_number']}</p>";
            echo "<p><strong>Status:</strong> {$noupiaPayment['status']}</p>";
            echo "<p><strong>USSD Code:</strong> " . ($noupiaPayment['ussd_code'] ?? 'Not set') . "</p>";
            echo "<p><strong>Created:</strong> {$noupiaPayment['created_at']}</p>";
            
            if (!empty($noupiaPayment['response_data'])) {
                $responseData = json_decode($noupiaPayment['response_data'], true);
                echo "<p><strong>API Response:</strong> <pre>" . json_encode($responseData, JSON_PRETTY_PRINT) . "</pre></p>";
            }
            
            echo "</div>";
            
            $paymentPhone = $noupiaPayment['phone_number'];
            $reference = $noupiaPayment['noupia_reference'];
            
        } else {
            echo "<p style='color: orange;'>⚠️ No Noupia payment record found</p>";
            echo "<p>This suggests the payment was not properly initiated with Noupia.</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error checking Noupia payments: " . $e->getMessage() . "</p>";
        echo "<p>The noupia_payments table might not exist.</p>";
        
        // Try to create the table
        echo "<p>Attempting to check if table exists...</p>";
        try {
            $tables = $pdo->query("SHOW TABLES LIKE 'noupia_payments'")->fetchAll();
            if (empty($tables)) {
                echo "<p style='color: red;'>❌ noupia_payments table does not exist!</p>";
                echo "<p><strong>This is likely why your payment failed.</strong></p>";
            }
        } catch (Exception $e2) {
            echo "<p>Cannot check table existence: " . $e2->getMessage() . "</p>";
        }
    }
    
    echo "<h3>🔧 Step 4: Noupia Configuration Check</h3>";
    
    // Check if config files exist
    $configFiles = [
        'config.env' => 'Environment configuration',
        'config/payments.php' => 'Payment configuration',
        'includes/noupia_payment.php' => 'Noupia integration class'
    ];
    
    echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<h4>📁 Configuration Files:</h4>";
    
    foreach ($configFiles as $file => $description) {
        if (file_exists($file)) {
            echo "<p style='color: green;'>✅ {$description}: {$file}</p>";
        } else {
            echo "<p style='color: red;'>❌ Missing {$description}: {$file}</p>";
        }
    }
    echo "</div>";
    
    // Try to load configuration
    try {
        if (file_exists('includes/env_loader.php')) {
            require_once 'includes/env_loader.php';
        }
        
        if (file_exists('config/payments.php')) {
            $config = require 'config/payments.php';
            $noupiaConfig = $config['noupia'];
            
            echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
            echo "<h4>⚙️ Current Noupia Configuration:</h4>";
            echo "<p><strong>Demo Mode:</strong> " . ($noupiaConfig['demo_mode'] ? 'YES (No real payments)' : 'NO (Live payments)') . "</p>";
            echo "<p><strong>Base URL:</strong> {$noupiaConfig['base_url']}</p>";
            echo "<p><strong>API Key:</strong> " . (strlen($noupiaConfig['api_key']) > 10 ? substr($noupiaConfig['api_key'], 0, 15) . '...' : 'NOT SET') . "</p>";
            echo "<p><strong>Product Key:</strong> " . (strlen($noupiaConfig['product_key']) > 10 ? substr($noupiaConfig['product_key'], 0, 15) . '...' : 'NOT SET') . "</p>";
            echo "</div>";
        } else {
            echo "<p style='color: red;'>❌ Cannot load payment configuration</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error loading configuration: " . $e->getMessage() . "</p>";
    }
    
    echo "<h3>📞 Step 5: Phone Number Analysis</h3>";
    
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
    
    echo "<h3>🚨 Step 6: Root Cause Analysis</h3>";
    
    echo "<div style='background: #fff3cd; color: #856404; padding: 20px; border-radius: 8px; margin: 15px 0;'>";
    echo "<h4>🔍 Why Payment Failed:</h4>";
    
    if (!$order) {
        echo "<p><strong>❌ PRIMARY ISSUE: No orders in database</strong></p>";
        echo "<ul>";
        echo "<li>Database connection was failing during checkout</li>";
        echo "<li>Order could not be saved</li>";
        echo "<li>Payment integration never started</li>";
        echo "</ul>";
    } elseif (!isset($noupiaPayment)) {
        echo "<p><strong>❌ PRIMARY ISSUE: No Noupia payment record</strong></p>";
        echo "<ul>";
        echo "<li>Order was saved but payment integration failed</li>";
        echo "<li>Noupia API was never called</li>";
        echo "<li>Database issues prevented payment record storage</li>";
        echo "</ul>";
    } else {
        echo "<p><strong>✅ Order and payment records exist</strong></p>";
        echo "<p>The issue might be with the Noupia API response or mobile operator.</p>";
    }
    
    echo "</div>";
    
    if ($order && $paymentPhone && $operator !== 'Unknown Operator') {
        echo "<h3>✅ Step 7: Manual Payment Completion</h3>";
        
        echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 15px 0;'>";
        echo "<h4>💰 Complete Your Payment Manually:</h4>";
        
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
        echo "</div>";
    }
    
    echo "<h3>🔧 Step 8: Fix Database Issues</h3>";
    
    echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<h4>🛠️ To Fix the Database Connection:</h4>";
    echo "<ol>";
    echo "<li><strong>Update your database configuration files</strong> with the working connection:</li>";
    echo "<ul>";
    echo "<li>Host: <code>{$connectedConfig['host']}</code></li>";
    echo "<li>Database: <code>{$connectedConfig['dbname']}</code></li>";
    echo "<li>Username: <code>{$connectedConfig['username']}</code></li>";
    echo "</ul>";
    echo "<li><strong>Test the checkout process again</strong> after fixing the connection</li>";
    echo "<li><strong>Ensure all required tables exist</strong> (orders, noupia_payments, etc.)</li>";
    echo "</ol>";
    echo "</div>";
    
    // Add refresh button
    echo "<div style='text-align: center; margin: 20px 0;'>";
    echo "<a href='?test=mobile' style='background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 5px;'>🔄 Refresh Status</a>";
    echo "<a href='/checkout.php' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 5px;'>🛒 Try New Order</a>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px;'>";
    echo "<h3>❌ Unexpected Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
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
pre { background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; }
code { background: #f8f9fa; padding: 2px 4px; border-radius: 3px; }
</style>

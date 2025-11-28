<?php
/**
 * Check Order #7 Payment Status
 * Diagnose why mobile money confirmation wasn't received for the successful order
 */

if ($_GET['check'] != 'order7') die('Add ?check=order7 to run');

echo "<h1>🔍 Order #7 Payment Diagnostic</h1>";
echo "<p>Checking why you didn't receive mobile money confirmation for your successful order...</p>";

try {
    $pdo = new PDO('mysql:host=localhost;dbname=u535806934_wighaven', 'u535806934_wighaven', '@Lebao666');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connected successfully!</p>";
    
    echo "<h3>🛒 Step 1: Order #7 Details</h3>";
    
    // Get order #7 details
    $orderSQL = "SELECT * FROM orders WHERE id = 7 ORDER BY id DESC LIMIT 1";
    $order = $pdo->query($orderSQL)->fetch(PDO::FETCH_ASSOC);
    
    if ($order) {
        echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
        echo "<h4>✅ Order #7 Found:</h4>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        foreach ($order as $key => $value) {
            $displayValue = $value ?? 'NULL';
            if ($key === 'payment_phone' && empty($value)) {
                $displayValue = '<span style="color: red; font-weight: bold;">❌ NOT SET</span>';
            } elseif ($key === 'noupia_reference' && empty($value)) {
                $displayValue = '<span style="color: red; font-weight: bold;">❌ NOT SET</span>';
            } elseif ($key === 'payment_method' && empty($value)) {
                $displayValue = '<span style="color: red; font-weight: bold;">❌ NOT SET</span>';
            }
            echo "<tr><td><strong>$key</strong></td><td>$displayValue</td></tr>";
        }
        echo "</table>";
        echo "</div>";
        
        $orderId = $order['id'];
        $paymentPhone = $order['payment_phone'] ?? '';
        
    } else {
        echo "<p style='color: red;'>❌ Order #7 not found in database</p>";
        exit;
    }
    
    echo "<h3>📦 Step 2: Order Items</h3>";
    
    // Get order items
    $itemsSQL = "SELECT * FROM order_items WHERE order_id = ?";
    $stmt = $pdo->prepare($itemsSQL);
    $stmt->execute([$orderId]);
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
    
    echo "<h3>💳 Step 3: Noupia Payment Record</h3>";
    
    // Check Noupia payment record for order #7
    $noupiaSQL = "SELECT * FROM noupia_payments WHERE order_id = ? ORDER BY id DESC LIMIT 1";
    $stmt = $pdo->prepare($noupiaSQL);
    $stmt->execute([$orderId]);
    $noupiaPayment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($noupiaPayment) {
        echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
        echo "<h4>📱 Noupia Payment Record Found:</h4>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        foreach ($noupiaPayment as $key => $value) {
            echo "<tr><td><strong>$key</strong></td><td>" . htmlspecialchars($value ?? 'NULL') . "</td></tr>";
        }
        echo "</table>";
        
        if (!empty($noupiaPayment['response_data'])) {
            echo "<h5>🔍 API Response Data:</h5>";
            $responseData = json_decode($noupiaPayment['response_data'], true);
            echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto;'>";
            echo json_encode($responseData, JSON_PRETTY_PRINT);
            echo "</pre>";
        }
        echo "</div>";
        
        $paymentPhone = $noupiaPayment['phone_number'] ?? $paymentPhone;
        $reference = $noupiaPayment['noupia_reference'];
        
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
        echo "<h4>❌ NO Noupia Payment Record Found!</h4>";
        echo "<p><strong>This is the problem!</strong> The order was created but the payment integration never executed.</p>";
        echo "<p><strong>Possible causes:</strong></p>";
        echo "<ul>";
        echo "<li>Noupia API call failed silently</li>";
        echo "<li>Phone number was not captured from the form</li>";
        echo "<li>Payment integration code has an error</li>";
        echo "<li>Database transaction failed during payment creation</li>";
        echo "</ul>";
        echo "</div>";
    }
    
    echo "<h3>🔍 Step 4: Form Data Analysis</h3>";
    
    // Analyze what data was captured
    echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<h4>📝 Data Captured from Checkout Form:</h4>";
    
    $dataIssues = [];
    
    if (empty($order['payment_phone'])) {
        $dataIssues[] = "❌ Payment phone number not captured";
    } else {
        echo "<p>✅ Payment Phone: {$order['payment_phone']}</p>";
    }
    
    if (empty($order['payment_method'])) {
        $dataIssues[] = "❌ Payment method not set";
    } else {
        echo "<p>✅ Payment Method: {$order['payment_method']}</p>";
    }
    
    if (empty($order['noupia_reference'])) {
        $dataIssues[] = "❌ Noupia reference not generated";
    } else {
        echo "<p>✅ Noupia Reference: {$order['noupia_reference']}</p>";
    }
    
    if (!empty($dataIssues)) {
        echo "<div style='background: #fff3cd; color: #856404; padding: 10px; border-radius: 4px; margin: 10px 0;'>";
        echo "<h5>⚠️ Data Issues Found:</h5>";
        foreach ($dataIssues as $issue) {
            echo "<p>{$issue}</p>";
        }
        echo "</div>";
    }
    
    echo "</div>";
    
    echo "<h3>🧪 Step 5: Test Payment Integration Manually</h3>";
    
    // Test if we can manually initiate a payment for this order
    try {
        require_once 'includes/noupia_payment.php';
        
        $noupia = new NoupiaPayment();
        echo "<p style='color: green;'>✅ Noupia payment class loaded</p>";
        
        // Check if we have a phone number to work with
        if (!empty($paymentPhone)) {
            echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
            echo "<h4>🔄 Manual Payment Initiation Test</h4>";
            echo "<p><strong>Phone:</strong> {$paymentPhone}</p>";
            echo "<p><strong>Amount:</strong> " . number_format($order['total_amount'], 0) . " XAF</p>";
            echo "<p><strong>Order ID:</strong> {$orderId}</p>";
            
            echo "<p><strong>⚠️ Note:</strong> This is just a test to see if the integration works. We won't actually process a duplicate payment.</p>";
            
            // Test payment parameters without actually calling the API
            $cleanPhone = preg_replace('/[^0-9]/', '', $paymentPhone);
            if (strlen($cleanPhone) === 9) {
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
                    $operator = 'Unknown';
                    $ussdCode = 'N/A';
                    $color = '#666';
                }
                
                echo "<p><strong>Detected Operator:</strong> <span style='color: {$color};'>{$operator}</span></p>";
                echo "<p><strong>USSD Code:</strong> <span style='color: {$color}; font-size: 18px;'>{$ussdCode}</span></p>";
                echo "<p style='color: green;'>✅ Phone number format is valid for Noupia</p>";
            } else {
                echo "<p style='color: red;'>❌ Invalid phone number format: {$cleanPhone} (should be 9 digits)</p>";
            }
            
            echo "</div>";
        } else {
            echo "<p style='color: red;'>❌ No phone number available for testing</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error loading Noupia integration: " . $e->getMessage() . "</p>";
    }
    
    echo "<h3>🚨 Step 6: Root Cause & Solution</h3>";
    
    echo "<div style='background: #fff3cd; color: #856404; padding: 20px; border-radius: 8px; margin: 15px 0;'>";
    echo "<h4>🔍 Root Cause Analysis:</h4>";
    
    if (empty($noupiaPayment)) {
        echo "<p><strong>❌ PRIMARY ISSUE: Payment integration never executed</strong></p>";
        echo "<p>The order was successfully created, but the Noupia payment process was never initiated.</p>";
        
        if (empty($order['payment_phone'])) {
            echo "<p><strong>🎯 SPECIFIC PROBLEM: Phone number not captured</strong></p>";
            echo "<p>The checkout form didn't save your phone number, so the payment couldn't be processed.</p>";
        }
        
        echo "<p><strong>This explains why you didn't receive mobile money confirmation.</strong></p>";
        
    } else {
        echo "<p><strong>✅ Payment record exists - checking API response...</strong></p>";
    }
    
    echo "</div>";
    
    echo "<h3>✅ Step 7: Complete Your Payment</h3>";
    
    if (!empty($paymentPhone) && isset($operator) && $operator !== 'Unknown') {
        echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 15px 0;'>";
        echo "<h4>💰 Manual Payment Instructions:</h4>";
        echo "<p><strong>Order:</strong> #{$orderId}</p>";
        echo "<p><strong>Amount:</strong> " . number_format($order['total_amount'], 0) . " XAF</p>";
        echo "<p><strong>Your Phone:</strong> {$paymentPhone}</p>";
        echo "<p><strong>Operator:</strong> {$operator}</p>";
        
        echo "<h5>📞 Steps to Complete Payment:</h5>";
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
        } else {
            echo "<li>Reference: <strong>WH{$orderId}</strong> (use this if asked)</li>";
        }
        echo "<li>Confirm payment with your PIN</li>";
        echo "</ol>";
        echo "</div>";
        
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
        echo "<h4>❌ Cannot Provide Manual Payment Instructions</h4>";
        echo "<p>Phone number information is not available.</p>";
        echo "<p><strong>Alternative:</strong> Contact customer service or try placing a new order with complete information.</p>";
        echo "</div>";
    }
    
    echo "<h3>🔧 Step 8: Fix for Future Orders</h3>";
    
    echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<h4>🛠️ To Prevent This Issue:</h4>";
    echo "<ol>";
    echo "<li><strong>Check checkout form validation</strong> - Ensure phone number field is required</li>";
    echo "<li><strong>Test payment integration</strong> - Verify Noupia API calls are working</li>";
    echo "<li><strong>Add error logging</strong> - Log payment failures for debugging</li>";
    echo "<li><strong>Improve form handling</strong> - Ensure all form data is captured properly</li>";
    echo "</ol>";
    echo "</div>";
    
    // Add action buttons
    echo "<div style='text-align: center; margin: 20px 0;'>";
    echo "<a href='?check=order7' style='background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 5px;'>🔄 Refresh Status</a>";
    echo "<a href='/checkout.php' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 5px;'>🛒 Try New Order</a>";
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
h1, h3, h4, h5 { color: #333; }
table { margin: 10px 0; width: 100%; }
th, td { padding: 8px; text-align: left; border: 1px solid #ddd; }
th { background: #f8f9fa; font-weight: bold; }
ol li, ul li { margin: 5px 0; }
pre { background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; }
</style>

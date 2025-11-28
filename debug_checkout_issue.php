<?php
/**
 * Debug Checkout Issue - Why Phone Numbers Aren't Being Saved
 * Based on Noupia API v2.0 documentation and diagnostic results
 */

if ($_GET['debug'] != 'checkout') die('Add ?debug=checkout to run');

echo "<h1>🔍 Debug Checkout Issue - Order #7 Analysis</h1>";
echo "<p>Analyzing why phone numbers aren't being saved despite correct code...</p>";

// Test database connection
try {
    $pdo = new PDO('mysql:host=localhost;dbname=u535806934_wighaven', 'u535806934_wighaven', '@Lebao666');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'>✅ Database connected</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

echo "<h3>🔍 Step 1: Analyze Order #7 Creation Process</h3>";

// Get Order #7 details again
$order = $pdo->query("SELECT * FROM orders WHERE id = 7")->fetch(PDO::FETCH_ASSOC);

if ($order) {
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<h4>📋 Order #7 Analysis:</h4>";
    echo "<p><strong>Created:</strong> {$order['created_at']}</p>";
    echo "<p><strong>Payment Phone:</strong> " . ($order['payment_phone'] ?: '<span style="color: red;">❌ NULL</span>') . "</p>";
    echo "<p><strong>Payment Method:</strong> " . ($order['payment_method'] ?: '<span style="color: red;">❌ NULL</span>') . "</p>";
    echo "<p><strong>Status:</strong> {$order['status']}</p>";
    echo "</div>";
}

echo "<h3>🧪 Step 2: Test Phone Processing Logic</h3>";

// Simulate the phone processing logic from checkout.php
$testPhones = [
    '674141603',      // 9 digits (correct)
    '237674141603',   // 12 digits with country code
    '+237674141603',  // With + prefix
    '67 41 41 603',   // With spaces
    '67-41-41-603',   // With dashes
];

echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<h4>📱 Phone Processing Test:</h4>";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Input</th><th>Cleaned</th><th>Final</th><th>Valid?</th></tr>";

foreach ($testPhones as $inputPhone) {
    // Apply the same logic as checkout.php
    $phone = preg_replace('/[^0-9]/', '', $inputPhone);
    
    // Remove country code if present (Noupia expects 9 digits only)
    if (substr($phone, 0, 3) === '237' && strlen($phone) === 12) {
        $phone = substr($phone, 3); // Remove 237 prefix
    }
    
    $isValid = (strlen($phone) === 9 && in_array(substr($phone, 0, 2), ['67', '68', '69', '65', '66', '77', '78', '79']));
    $validIcon = $isValid ? '✅' : '❌';
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($inputPhone) . "</td>";
    echo "<td>" . preg_replace('/[^0-9]/', '', $inputPhone) . "</td>";
    echo "<td><strong>{$phone}</strong></td>";
    echo "<td>{$validIcon} " . ($isValid ? 'Valid' : 'Invalid') . "</td>";
    echo "</tr>";
}

echo "</table>";
echo "</div>";

echo "<h3>🔍 Step 3: Check Form Submission Logic</h3>";

// Check if there are any form validation issues
echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<h4>🔧 Potential Issues & Solutions:</h4>";

echo "<h5>Issue 1: JavaScript Validation Blocking Submission</h5>";
echo "<p>The phone validation JavaScript might be preventing form submission if the phone format is incorrect.</p>";
echo "<p><strong>Solution:</strong> Ensure JavaScript validation allows valid phone numbers to pass through.</p>";

echo "<h5>Issue 2: Database Transaction Failure</h5>";
echo "<p>The order might be created but the phone update could be failing in a separate transaction.</p>";
echo "<p><strong>Solution:</strong> Ensure phone is included in the initial order creation, not updated later.</p>";

echo "<h5>Issue 3: POST Data Not Being Captured</h5>";
echo "<p>The form might not be sending the phone field properly.</p>";
echo "<p><strong>Solution:</strong> Add debugging to capture actual POST data.</p>";

echo "</div>";

echo "<h3>🛠️ Step 4: Create Test Form</h3>";

// Create a simple test form to verify phone capture
echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 15px 0;'>";
echo "<h4>🧪 Test Phone Capture Form:</h4>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_phone'])) {
    $testPhone = $_POST['test_phone'];
    $cleanPhone = preg_replace('/[^0-9]/', '', $testPhone);
    
    // Remove country code if present
    if (substr($cleanPhone, 0, 3) === '237' && strlen($cleanPhone) === 12) {
        $cleanPhone = substr($cleanPhone, 3);
    }
    
    echo "<div style='background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin: 10px 0;'>";
    echo "<h5>✅ Test Results:</h5>";
    echo "<p><strong>Original Input:</strong> " . htmlspecialchars($testPhone) . "</p>";
    echo "<p><strong>Cleaned Phone:</strong> {$cleanPhone}</p>";
    echo "<p><strong>Length:</strong> " . strlen($cleanPhone) . " digits</p>";
    echo "<p><strong>Valid Format:</strong> " . (strlen($cleanPhone) === 9 ? '✅ Yes' : '❌ No') . "</p>";
    
    if (strlen($cleanPhone) === 9) {
        $prefix = substr($cleanPhone, 0, 2);
        if (in_array($prefix, ['67', '68', '69', '65', '66'])) {
            echo "<p><strong>Operator:</strong> 📱 MTN Mobile Money</p>";
        } elseif (in_array($prefix, ['77', '78', '79'])) {
            echo "<p><strong>Operator:</strong> 🟠 Orange Money</p>";
        } else {
            echo "<p><strong>Operator:</strong> ❌ Unknown/Invalid</p>";
        }
    }
    echo "</div>";
}

echo "<form method='POST' style='margin: 15px 0;'>";
echo "<label>Test Phone Number:</label><br>";
echo "<input type='text' name='test_phone' placeholder='674141603 or 237674141603' style='padding: 8px; width: 200px; margin: 5px 0;'><br>";
echo "<button type='submit' style='background: #007bff; color: white; padding: 8px 16px; border: none; border-radius: 4px; margin: 5px 0;'>Test Phone Processing</button>";
echo "</form>";

echo "</div>";

echo "<h3>🔧 Step 5: Proposed Fix</h3>";

echo "<div style='background: #fff3cd; color: #856404; padding: 20px; border-radius: 8px; margin: 15px 0;'>";
echo "<h4>🎯 Root Cause Theory:</h4>";
echo "<p>Based on the analysis, the most likely issue is that the <strong>form submission is being blocked</strong> by JavaScript validation or the phone field is not being properly captured.</p>";

echo "<h4>🛠️ Immediate Fix Options:</h4>";
echo "<ol>";
echo "<li><strong>Disable JavaScript validation temporarily</strong> to test if that's blocking submission</li>";
echo "<li><strong>Add debugging to checkout.php</strong> to log actual POST data received</li>";
echo "<li><strong>Ensure form field names match</strong> exactly what the PHP code expects</li>";
echo "<li><strong>Test with different phone formats</strong> to see which ones work</li>";
echo "</ol>";

echo "<h4>📝 Quick Fix Code:</h4>";
echo "<p>Add this debugging code to the top of checkout.php POST processing section:</p>";
echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 4px;'>";
echo htmlspecialchars('// DEBUG: Log all POST data
error_log("Checkout POST data: " . json_encode($_POST));
error_log("Phone field raw: " . ($_POST[\'phone\'] ?? \'NOT SET\'));

// Validate and clean phone number for Noupia (9 digits only)
$phone = preg_replace(\'/[^0-9]/\', \'\', $_POST[\'phone\'] ?? \'\');
error_log("Phone after cleaning: " . $phone);

// Remove country code if present (Noupia expects 9 digits only)
if (substr($phone, 0, 3) === \'237\' && strlen($phone) === 12) {
    $phone = substr($phone, 3); // Remove 237 prefix
}
error_log("Phone final: " . $phone);');
echo "</pre>";

echo "</div>";

echo "<h3>✅ Step 6: Test Your Next Order</h3>";

echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 15px 0;'>";
echo "<h4>🚀 Testing Instructions:</h4>";
echo "<ol>";
echo "<li><strong>Go to checkout:</strong> <a href='/checkout.php' target='_blank'>Open Checkout</a></li>";
echo "<li><strong>Use a simple phone format:</strong> Just enter <code>674141603</code> (9 digits only)</li>";
echo "<li><strong>Fill all required fields</strong> completely</li>";
echo "<li><strong>Submit the order</strong></li>";
echo "<li><strong>Check server error logs</strong> for the debug information</li>";
echo "<li><strong>Run the order diagnostic</strong> again to see if phone was saved</li>";
echo "</ol>";

echo "<p><strong>Expected Result:</strong> The phone number should now be saved and payment integration should work!</p>";
echo "</div>";

echo "<div style='text-align: center; margin: 20px 0;'>";
echo "<a href='/checkout.php' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 5px;'>🛒 Test Checkout</a>";
echo "<a href='check_order_7_payment.php?check=order7' style='background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 5px;'>🔍 Check Order Status</a>";
echo "</div>";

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

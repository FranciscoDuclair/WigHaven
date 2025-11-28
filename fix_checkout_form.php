<?php
/**
 * Fix Checkout Form - Phone Number Capture Issue
 * Diagnose and fix why phone numbers aren't being saved
 */

if ($_GET['fix'] != 'checkout_form') die('Add ?fix=checkout_form to run');

echo "<h1>🔧 Fix Checkout Form - Phone Number Issue</h1>";
echo "<p>Diagnosing and fixing why phone numbers aren't being captured...</p>";

// Check if checkout.php exists and analyze it
if (!file_exists('checkout.php')) {
    echo "<p style='color: red;'>❌ checkout.php not found!</p>";
    exit;
}

echo "<h3>🔍 Step 1: Analyze Current Checkout Form</h3>";

$checkoutContent = file_get_contents('checkout.php');

// Check for common issues
$issues = [];
$fixes = [];

// Check if phone field exists in form
if (strpos($checkoutContent, 'name="phone"') === false) {
    $issues[] = "❌ Phone input field missing name='phone' attribute";
    $fixes[] = "Add name='phone' to phone input field";
}

// Check if phone is being processed in POST
if (strpos($checkoutContent, '$_POST[\'phone\']') === false) {
    $issues[] = "❌ Phone field not being processed in POST data";
    $fixes[] = "Add phone processing in checkout logic";
}

// Check for payment_phone in order data
if (strpos($checkoutContent, 'payment_phone') === false) {
    $issues[] = "❌ payment_phone not being saved to database";
    $fixes[] = "Add payment_phone to order data array";
}

echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<h4>🚨 Issues Found:</h4>";
if (!empty($issues)) {
    echo "<ul>";
    foreach ($issues as $issue) {
        echo "<li>{$issue}</li>";
    }
    echo "</ul>";
} else {
    echo "<p>✅ No obvious issues found in checkout.php structure</p>";
}
echo "</div>";

echo "<h3>📝 Step 2: Check Form Field Structure</h3>";

// Extract form section
preg_match('/<form[^>]*method=["\']post["\'][^>]*>.*?<\/form>/is', $checkoutContent, $formMatches);

if (!empty($formMatches)) {
    $formContent = $formMatches[0];
    
    echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<h4>📋 Form Analysis:</h4>";
    
    // Check phone field specifically
    if (preg_match('/<input[^>]*name=["\']phone["\'][^>]*>/i', $formContent, $phoneMatch)) {
        echo "<p style='color: green;'>✅ Phone input field found:</p>";
        echo "<code>" . htmlspecialchars($phoneMatch[0]) . "</code>";
        
        // Check if it's required
        if (strpos($phoneMatch[0], 'required') !== false) {
            echo "<p style='color: green;'>✅ Phone field is marked as required</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ Phone field is not marked as required</p>";
            $fixes[] = "Add 'required' attribute to phone input";
        }
    } else {
        echo "<p style='color: red;'>❌ Phone input field not found in form</p>";
        $fixes[] = "Add phone input field to form";
    }
    
    echo "</div>";
} else {
    echo "<p style='color: red;'>❌ Could not find form in checkout.php</p>";
}

echo "<h3>🔍 Step 3: Check POST Processing Logic</h3>";

// Look for POST processing section
if (preg_match('/if\s*\(\s*\$_SERVER\[\'REQUEST_METHOD\'\]\s*===\s*["\']POST["\']\s*.*?\{(.*?)\}/s', $checkoutContent, $postMatch)) {
    $postSection = $postMatch[1];
    
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<h4>📊 POST Processing Analysis:</h4>";
    
    // Check if phone is being captured
    if (strpos($postSection, '$_POST[\'phone\']') !== false) {
        echo "<p style='color: green;'>✅ Phone is being read from POST data</p>";
    } else {
        echo "<p style='color: red;'>❌ Phone is NOT being read from POST data</p>";
        $fixes[] = "Add phone capture: \$phone = \$_POST['phone'] ?? '';";
    }
    
    // Check if phone is being saved to order
    if (strpos($postSection, 'payment_phone') !== false) {
        echo "<p style='color: green;'>✅ payment_phone is being saved to order</p>";
    } else {
        echo "<p style='color: red;'>❌ payment_phone is NOT being saved to order</p>";
        $fixes[] = "Add 'payment_phone' => \$phone to order data array";
    }
    
    echo "</div>";
} else {
    echo "<p style='color: red;'>❌ Could not find POST processing section</p>";
}

echo "<h3>🛠️ Step 4: Generate Fix</h3>";

if (!empty($fixes)) {
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 15px 0;'>";
    echo "<h4>🔧 Required Fixes:</h4>";
    echo "<ol>";
    foreach ($fixes as $fix) {
        echo "<li>{$fix}</li>";
    }
    echo "</ol>";
    
    echo "<h4>📝 Code Changes Needed:</h4>";
    
    // Generate specific code fixes
    echo "<h5>1. Ensure phone field in form has correct attributes:</h5>";
    echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 4px;'>";
    echo htmlspecialchars('<input type="tel" id="phone" name="phone" required placeholder="674141603 (9 digits)" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" maxlength="12" pattern="[0-9]{9,12}">');
    echo "</pre>";
    
    echo "<h5>2. Add phone processing in POST section:</h5>";
    echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 4px;'>";
    echo htmlspecialchars('// Validate and clean phone number for Noupia (9 digits only)
$phone = preg_replace(\'/[^0-9]/\', \'\', $_POST[\'phone\'] ?? \'\');

// Remove country code if present (Noupia expects 9 digits only)
if (substr($phone, 0, 3) === \'237\' && strlen($phone) === 12) {
    $phone = substr($phone, 3); // Remove 237 prefix
}');
    echo "</pre>";
    
    echo "<h5>3. Add payment_phone to order data:</h5>";
    echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 4px;'>";
    echo htmlspecialchars('$orderData = [
    \'customer_id\' => $customerId,
    \'total_amount\' => $total,
    \'status\' => \'pending\',
    \'payment_status\' => \'pending\',
    \'payment_method\' => \'mobilemoney\',
    \'payment_phone\' => $phone, // <- ADD THIS LINE
    \'shipping_address\' => $_POST[\'address\'] . \', \' . $_POST[\'city\'] . \', \' . $_POST[\'country\'],
    \'billing_address\' => $_POST[\'address\'] . \', \' . $_POST[\'city\'] . \', \' . $_POST[\'country\']
];');
    echo "</pre>";
    
    echo "</div>";
} else {
    echo "<p style='color: green;'>✅ No obvious fixes needed - the issue might be elsewhere</p>";
}

echo "<h3>🧪 Step 5: Test Current Form</h3>";

echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<h4>🔍 Manual Test Instructions:</h4>";
echo "<ol>";
echo "<li><strong>Go to checkout:</strong> <a href='/checkout.php' target='_blank'>Open Checkout</a></li>";
echo "<li><strong>Add a product to cart first</strong> if cart is empty</li>";
echo "<li><strong>Fill out the form completely</strong> - pay special attention to phone field</li>";
echo "<li><strong>Before submitting:</strong> Right-click → Inspect Element → Check phone field has name='phone'</li>";
echo "<li><strong>Submit the order</strong> and check if phone number is saved</li>";
echo "</ol>";
echo "</div>";

echo "<h3>✅ Step 6: Quick Fix Script</h3>";

echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<h4>⚡ Quick Fix Option:</h4>";
echo "<p>If you want me to automatically apply the most common fixes:</p>";
echo "<p><a href='?fix=checkout_form&apply=auto' style='background: #ffc107; color: #212529; padding: 8px 16px; text-decoration: none; border-radius: 4px;'>🔧 Auto-Fix Checkout Form</a></p>";
echo "<p><small>⚠️ This will modify your checkout.php file. Make a backup first!</small></p>";
echo "</div>";

// Auto-fix option
if (isset($_GET['apply']) && $_GET['apply'] === 'auto') {
    echo "<h3>🔧 Applying Auto-Fix...</h3>";
    
    // Create backup
    $backupFile = 'checkout_backup_' . date('Y-m-d_H-i-s') . '.php';
    copy('checkout.php', $backupFile);
    echo "<p style='color: green;'>✅ Backup created: {$backupFile}</p>";
    
    // Apply common fixes
    $newContent = $checkoutContent;
    $changes = 0;
    
    // Fix 1: Ensure payment_phone is in order data
    if (strpos($newContent, "'payment_phone' => \$phone") === false) {
        $newContent = preg_replace(
            '/(\$orderData\s*=\s*\[.*?\'payment_method\'\s*=>\s*[^,]+,)/s',
            '$1' . "\n            'payment_phone' => \$phone,",
            $newContent
        );
        if ($newContent !== $checkoutContent) {
            echo "<p style='color: green;'>✅ Added payment_phone to order data</p>";
            $changes++;
        }
    }
    
    // Fix 2: Ensure phone is captured from POST
    if (strpos($newContent, '$phone = ') === false || strpos($newContent, '$_POST[\'phone\']') === false) {
        $newContent = preg_replace(
            '/(\/\/ Validate and clean phone number.*?\n)/s',
            '',
            $newContent
        );
        
        $phoneProcessing = "        // Validate and clean phone number for Noupia (9 digits only)\n";
        $phoneProcessing .= "        \$phone = preg_replace('/[^0-9]/', '', \$_POST['phone'] ?? '');\n";
        $phoneProcessing .= "        \n";
        $phoneProcessing .= "        // Remove country code if present (Noupia expects 9 digits only)\n";
        $phoneProcessing .= "        if (substr(\$phone, 0, 3) === '237' && strlen(\$phone) === 12) {\n";
        $phoneProcessing .= "            \$phone = substr(\$phone, 3); // Remove 237 prefix\n";
        $phoneProcessing .= "        }\n\n";
        
        $newContent = preg_replace(
            '/(if \(\$_SERVER\[\'REQUEST_METHOD\'\] === \'POST\'.*?\{)/s',
            '$1' . "\n" . $phoneProcessing,
            $newContent
        );
        
        if ($newContent !== $checkoutContent) {
            echo "<p style='color: green;'>✅ Added phone processing logic</p>";
            $changes++;
        }
    }
    
    if ($changes > 0) {
        file_put_contents('checkout.php', $newContent);
        echo "<p style='color: green;'>✅ Applied {$changes} fixes to checkout.php</p>";
        echo "<p><strong>Test the checkout now!</strong></p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ No changes were needed or applied</p>";
    }
}

echo "<div style='text-align: center; margin: 20px 0;'>";
echo "<a href='/checkout.php' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 5px;'>🛒 Test Checkout Now</a>";
echo "<a href='?fix=checkout_form' style='background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin: 5px;'>🔄 Re-analyze</a>";
echo "</div>";

echo "<p><small>🔒 Delete this file after use for security.</small></p>";
?>

<style>
body { font-family: Arial, sans-serif; max-width: 1000px; margin: 0 auto; padding: 20px; }
h1, h3, h4, h5 { color: #333; }
ol li, ul li { margin: 5px 0; }
pre { background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; }
code { background: #f8f9fa; padding: 2px 4px; border-radius: 3px; }
</style>

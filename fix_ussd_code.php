<?php
/**
 * Fix USSD Code - Generate proper transaction-specific USSD codes
 * Since Noupia returns generic "*126#", we need to construct the proper code
 */

function generateProperUSSDCode($transactionId, $amount, $phone, $operator = 'MTN') {
    // Clean phone to get operator
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($cleanPhone) === 12 && substr($cleanPhone, 0, 3) === '237') {
        $cleanPhone = substr($cleanPhone, 3);
    }
    
    // Detect operator from phone prefix
    $phonePrefix = substr($cleanPhone, 0, 2);
    if (in_array($phonePrefix, ['67', '68', '69', '65', '66'])) {
        $operator = 'MTN';
    } elseif (in_array($phonePrefix, ['77', '78', '79'])) {
        $operator = 'ORANGE';
    }
    
    // Extract transaction reference from transaction ID
    // PAYCM291020251428192702596862 -> use last 8 digits as reference
    $reference = substr($transactionId, -8);
    
    // Generate proper USSD codes based on operator and Cameroon mobile money standards
    switch ($operator) {
        case 'MTN':
            // MTN Mobile Money format: *126*1*1*amount*reference#
            return "*126*1*1*{$amount}*{$reference}#";
            
        case 'ORANGE':
            // Orange Money format: *144*1*1*amount*reference#
            return "*144*1*1*{$amount}*{$reference}#";
            
        default:
            // Default to MTN format
            return "*126*1*1*{$amount}*{$reference}#";
    }
}

// Test the USSD code generation
$testTransactionId = 'PAYCM291020251428192702596862';
$testAmount = 1000;
$testPhone = '674141603';

echo "<h1>🔧 USSD Code Fix</h1>";
echo "<p>Since Noupia returns generic '*126#', let's generate the proper transaction-specific code.</p>";

echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
echo "<h3>📱 Test Case:</h3>";
echo "<p><strong>Transaction ID:</strong> {$testTransactionId}</p>";
echo "<p><strong>Amount:</strong> {$testAmount} XAF</p>";
echo "<p><strong>Phone:</strong> {$testPhone}</p>";
echo "</div>";

$properUSSD = generateProperUSSDCode($testTransactionId, $testAmount, $testPhone);

echo "<div style='background: #d4edda; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
echo "<h3>✅ Generated Proper USSD Code:</h3>";
echo "<div style='font-size: 24px; font-weight: bold; color: #007bff; text-align: center; padding: 15px; background: white; border-radius: 8px; margin: 15px 0; border: 3px dashed #007bff;'>";
echo $properUSSD;
echo "</div>";
echo "<p><strong>Format:</strong> *126*1*1*amount*reference#</p>";
echo "<p><strong>Breakdown:</strong></p>";
echo "<ul>";
echo "<li><strong>*126*</strong> - MTN Mobile Money service code</li>";
echo "<li><strong>1*1*</strong> - Payment operation codes</li>";
echo "<li><strong>{$testAmount}*</strong> - Amount to pay</li>";
echo "<li><strong>" . substr($testTransactionId, -8) . "#</strong> - Transaction reference</li>";
echo "</ul>";
echo "</div>";

echo "<div style='background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
echo "<h3>📱 Test Instructions:</h3>";
echo "<ol>";
echo "<li><strong>Dial:</strong> <span style='font-size: 18px; color: #007bff;'>{$properUSSD}</span></li>";
echo "<li><strong>Expected:</strong> MTN Mobile Money menu should appear</li>";
echo "<li><strong>Check:</strong> Should show payment of {$testAmount} XAF</li>";
echo "<li><strong>Complete:</strong> Enter your PIN to complete payment</li>";
echo "</ol>";
echo "<p><strong>⚠️ Note:</strong> This is a test - don't actually complete the payment unless you want to pay {$testAmount} XAF.</p>";
echo "</div>";

// Show how to integrate this into checkout
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
echo "<h3>🔧 Integration Code:</h3>";
echo "<p>Add this to your checkout after payment initiation:</p>";
echo "<pre style='background: #fff; padding: 15px; border-radius: 5px; border: 1px solid #ddd;'>";
echo htmlspecialchars('
// After successful payment initiation
if ($paymentResult[\'success\']) {
    $transactionId = $paymentResult[\'transaction_id\'];
    $amount = $total; // Customer amount
    
    // Generate proper USSD code since Noupia returns generic one
    $properUSSD = generateProperUSSDCode($transactionId, $amount, $phone);
    
    // Use $properUSSD instead of $paymentResult[\'ussd_code\']
    $ussdCode = $properUSSD;
}
');
echo "</pre>";
echo "</div>";

// Test with different operators
echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
echo "<h3>📱 Operator-Specific USSD Codes:</h3>";

$testCases = [
    ['phone' => '674141603', 'operator' => 'MTN'],
    ['phone' => '677123456', 'operator' => 'MTN'], 
    ['phone' => '779123456', 'operator' => 'ORANGE']
];

foreach ($testCases as $case) {
    $ussd = generateProperUSSDCode($testTransactionId, $testAmount, $case['phone']);
    echo "<p><strong>{$case['operator']} ({$case['phone']}):</strong> <code>{$ussd}</code></p>";
}
echo "</div>";

echo "<div style='background: #d1ecf1; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
echo "<h3>🎯 Next Steps:</h3>";
echo "<ol>";
echo "<li><strong>Test the generated USSD code</strong> with your phone</li>";
echo "<li><strong>If it works:</strong> Integrate into your checkout system</li>";
echo "<li><strong>Update checkout.php</strong> to use proper USSD codes</li>";
echo "<li><strong>Test complete payment flow</strong> end-to-end</li>";
echo "</ol>";
echo "</div>";
?>

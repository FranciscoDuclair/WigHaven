<?php
/**
 * Fee Absorption Test - Verify customers pay exact amounts
 */

// CHANGE THIS TO YOUR ACTUAL PHONE NUMBER
$TEST_PHONE = '674141603';

$apiKey = 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1';
$productKey = 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no';

echo "<h1>💰 Fee Absorption Test</h1>";
echo "<p>This test verifies that customers pay exactly what they order, with all fees absorbed by the merchant.</p>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = $_POST['phone'] ?? $TEST_PHONE;
    $orderAmount = (int)($_POST['amount'] ?? 1000);
    
    echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h2>🧪 Testing Fee Absorption</h2>";
    echo "<p><strong>Order Amount:</strong> {$orderAmount} XAF</p>";
    echo "<p><strong>Customer Should Pay:</strong> <span style='color: #007bff; font-weight: bold;'>{$orderAmount} XAF (exactly)</span></p>";
    echo "<p><strong>Phone:</strong> $phone</p>";
    echo "</div>";
    
    // Test payment initiation
    echo "<h3>Step 1: Initiating Payment with Fee Absorption...</h3>";
    $result = testFeeAbsorption($phone, $orderAmount, $apiKey, $productKey);
    
    if ($result['success']) {
        echo "<div style='background: #d4edda; padding: 20px; border-radius: 8px; color: #155724;'>";
        echo "<h4>✅ Payment Initiated Successfully</h4>";
        echo "<p><strong>Transaction ID:</strong> {$result['transaction_id']}</p>";
        echo "<p><strong>USSD Code:</strong> <span style='font-size: 20px; background: #fff; padding: 5px; border-radius: 3px;'>{$result['ussd_code']}</span></p>";
        echo "<p><strong>Channel:</strong> {$result['channel_name']}</p>";
        
        // Parse response to check amounts
        if (isset($result['raw_response'])) {
            $responseData = json_decode($result['raw_response'], true);
            if ($responseData && isset($responseData['data'])) {
                $noupiaAmount = $responseData['data']['amount'] ?? 0;
                $noupiaFee = $responseData['data']['fee'] ?? 0;
                $customerWillPay = $noupiaAmount + $noupiaFee;
                
                echo "<div style='background: #fff; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #007bff;'>";
                echo "<h5>💰 Fee Analysis:</h5>";
                echo "<p><strong>Order Amount:</strong> {$orderAmount} XAF</p>";
                echo "<p><strong>Noupia Amount:</strong> {$noupiaAmount} XAF</p>";
                echo "<p><strong>Noupia Fee:</strong> {$noupiaFee} XAF</p>";
                echo "<p><strong>Customer Will Pay:</strong> <span style='font-size: 18px; color: " . ($customerWillPay == $orderAmount ? '#28a745' : '#dc3545') . ";'>{$customerWillPay} XAF</span></p>";
                
                if ($customerWillPay == $orderAmount) {
                    echo "<p style='color: #28a745; font-weight: bold;'>✅ PERFECT! Customer pays exactly the order amount.</p>";
                    echo "<p>Merchant absorbs: " . ($customerWillPay - $noupiaAmount) . " XAF in processing fees.</p>";
                } else {
                    $difference = $customerWillPay - $orderAmount;
                    if ($difference > 0) {
                        echo "<p style='color: #dc3545; font-weight: bold;'>❌ PROBLEM! Customer pays {$difference} XAF MORE than order amount.</p>";
                        echo "<p><strong>Issue:</strong> Fees are being added to customer instead of absorbed by merchant.</p>";
                    } else {
                        echo "<p style='color: #ffc107; font-weight: bold;'>⚠️ Customer pays " . abs($difference) . " XAF LESS than order amount.</p>";
                    }
                }
                echo "</div>";
            }
        }
        
        echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h5>📱 NOW TEST ON YOUR PHONE:</h5>";
        echo "<ol>";
        echo "<li><strong>Dial:</strong> <span style='font-size: 18px; color: #007bff;'>{$result['ussd_code']}</span></li>";
        echo "<li><strong>Check the amount shown in mobile money menu</strong></li>";
        echo "<li><strong>Expected:</strong> Should show exactly <strong>{$orderAmount} XAF</strong></li>";
        echo "<li><strong>Report back:</strong> What amount does your phone show?</li>";
        echo "</ol>";
        echo "</div>";
        
        echo "<p style='text-align: center; margin: 20px 0;'>";
        echo "<a href='verify_payment.php?transaction_id={$result['transaction_id']}' target='_blank' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold;'>🔍 Verify Payment Status</a>";
        echo "</p>";
        
    } else {
        echo "<div style='background: #f8d7da; padding: 20px; border-radius: 8px; color: #721c24;'>";
        echo "<h4>❌ Payment Initiation Failed</h4>";
        echo "<p><strong>Error:</strong> {$result['error']}</p>";
        echo "<p><strong>HTTP Code:</strong> {$result['http_code']}</p>";
        echo "<details><summary>Raw Response</summary><pre>" . htmlspecialchars($result['raw_response']) . "</pre></details>";
        echo "</div>";
    }
    
} else {
    // Show form
    echo "<div style='background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3>⚠️ Important: Fee Absorption Test</h3>";
    echo "<p>This test will verify that customers pay exactly their order amount with no additional fees.</p>";
    echo "<p><strong>Expected Result:</strong> Customer sees exactly the order amount in their mobile money prompt.</p>";
    echo "</div>";
    
    echo "<form method='POST' style='background: #f8f9fa; padding: 20px; border-radius: 8px; max-width: 500px;'>";
    echo "<h3>Test Fee Absorption</h3>";
    
    echo "<p><label><strong>Your Phone Number:</strong></label><br>";
    echo "<input type='text' name='phone' value='$TEST_PHONE' style='width: 100%; padding: 10px; margin: 5px 0; border: 2px solid #ddd; border-radius: 5px;' placeholder='674141603'>";
    echo "<small style='color: #666;'>Your MTN or Orange mobile money number</small></p>";
    
    echo "<p><label><strong>Order Amount (XAF):</strong></label><br>";
    echo "<select name='amount' style='width: 100%; padding: 10px; margin: 5px 0; border: 2px solid #ddd; border-radius: 5px;'>";
    echo "<option value='1000'>1000 XAF (your previous test)</option>";
    echo "<option value='500'>500 XAF</option>";
    echo "<option value='2000'>2000 XAF</option>";
    echo "<option value='5000'>5000 XAF</option>";
    echo "</select></p>";
    
    echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h4>📋 What This Test Checks:</h4>";
    echo "<ul>";
    echo "<li>✅ Customer pays exactly the order amount</li>";
    echo "<li>✅ No additional fees shown to customer</li>";
    echo "<li>✅ All processing fees absorbed by merchant</li>";
    echo "<li>✅ Mobile money prompt shows correct amount</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<p><button type='submit' style='background: #007bff; color: white; padding: 15px 30px; border: none; border-radius: 5px; cursor: pointer; width: 100%; font-size: 16px; font-weight: bold;'>🧪 Test Fee Absorption</button></p>";
    echo "</form>";
}

function testFeeAbsorption($phone, $amount, $apiKey, $productKey) {
    // Clean phone number
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($cleanPhone) === 12 && substr($cleanPhone, 0, 3) === '237') {
        $cleanPhone = substr($cleanPhone, 3);
    }
    
    $reference = 'FEE' . date('Ymd') . rand(1000, 9999);
    
    // Send FULL customer amount - fees will be absorbed by merchant
    $requestData = [
        'operation' => 'initiate',
        'reference' => $reference,
        'amount' => (int)$amount, // Full customer amount, no deductions
        'phone' => (int)$cleanPhone,
        'method' => 'mobilemoney',
        'country' => 'CM',
        'currency' => 'XAF'
    ];
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => 'https://api.noupia.com/pay',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($requestData),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Noupia-API-Signature: np-live',
            'Noupia-API-Key: ' . $apiKey,
            'Noupia-Product-Key: ' . $productKey
        ],
        CURLOPT_TIMEOUT => 30
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        return [
            'success' => false,
            'error' => 'Connection error: ' . $error,
            'http_code' => 0,
            'raw_response' => ''
        ];
    }
    
    $result = json_decode($response, true);
    
    if (($httpCode === 200 || $httpCode === 201) && 
        isset($result['response']) && 
        $result['response'] === 'success') {
        
        return [
            'success' => true,
            'transaction_id' => $result['data']['transaction'] ?? 'N/A',
            'ussd_code' => $result['data']['channel_ussd'] ?? '*126#',
            'channel_name' => $result['data']['channel_name'] ?? 'Mobile Money',
            'raw_response' => $response
        ];
    } else {
        $errorMsg = $result['message'] ?? 'Payment initiation failed';
        return [
            'success' => false,
            'error' => $errorMsg,
            'http_code' => $httpCode,
            'raw_response' => $response
        ];
    }
}
?>

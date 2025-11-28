<?php
/**
 * Mobile Money Prompt Tester
 * Specifically tests why customers don't receive mobile money prompts
 */

// IMPORTANT: Change this to YOUR actual phone number
$TEST_PHONE = '674141603'; // Your MTN number

$apiKey = 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1';
$productKey = 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no';

echo "<h1>📱 Mobile Money Prompt Tester</h1>";
echo "<p>This will test why customers don't receive mobile money prompts when dialing USSD codes.</p>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = $_POST['phone'] ?? $TEST_PHONE;
    $amount = (int)($_POST['amount'] ?? 100);
    
    echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h2>🚀 Testing Mobile Money Prompt</h2>";
    echo "<p><strong>Phone:</strong> $phone</p>";
    echo "<p><strong>Amount:</strong> $amount XAF</p>";
    echo "<p><strong>Expected:</strong> You should receive a mobile money prompt for exactly <strong>$amount XAF</strong> (no additional fees)</p>";
    echo "<p><em>Note: Any processing fees are absorbed by the merchant backend.</em></p>";
    echo "</div>";
    
    // Step 1: Initiate payment
    echo "<h3>Step 1: Initiating Payment...</h3>";
    $result = initiatePayment($phone, $amount, $apiKey, $productKey);
    
    if ($result['success']) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 8px; color: #155724;'>";
        echo "<h4>✅ Payment Initiated Successfully</h4>";
        echo "<p><strong>Transaction ID:</strong> {$result['transaction_id']}</p>";
        echo "<p><strong>USSD Code:</strong> <span style='font-size: 20px; background: #fff; padding: 5px; border-radius: 3px;'>{$result['ussd_code']}</span></p>";
        echo "<p><strong>Channel:</strong> {$result['channel_name']}</p>";
        echo "</div>";
        
        // Step 2: Instructions for testing
        echo "<div style='background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #ffc107;'>";
        echo "<h3>📱 NOW TEST THE MOBILE MONEY PROMPT</h3>";
        echo "<ol style='font-size: 16px; line-height: 1.6;'>";
        echo "<li><strong>Take your phone ({$phone})</strong></li>";
        echo "<li><strong>Dial: <span style='font-size: 24px; color: #007bff;'>{$result['ussd_code']}</span></strong></li>";
        echo "<li><strong>Press the call button</strong></li>";
        echo "<li><strong>Wait for the mobile money menu to appear</strong></li>";
        echo "</ol>";
        
        echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h4>🔍 What Should Happen:</h4>";
        echo "<p><strong>✅ Expected:</strong> Mobile money menu appears with payment options</p>";
        echo "<p><strong>❌ Problem:</strong> No menu appears, or 'Invalid code' message</p>";
        echo "</div>";
        
        echo "<h4>⏱️ Test Results (Report back):</h4>";
        echo "<form method='POST' style='margin: 15px 0;'>";
        echo "<input type='hidden' name='transaction_id' value='{$result['transaction_id']}'>";
        echo "<p><strong>What happened when you dialed the USSD code?</strong></p>";
        echo "<label><input type='radio' name='test_result' value='menu_appeared'> ✅ Mobile money menu appeared</label><br>";
        echo "<label><input type='radio' name='test_result' value='invalid_code'> ❌ 'Invalid code' or 'Service not available'</label><br>";
        echo "<label><input type='radio' name='test_result' value='no_response'> ❌ No response at all</label><br>";
        echo "<label><input type='radio' name='test_result' value='different_menu'> ❓ Different menu (not mobile money)</label><br>";
        echo "<p><button type='submit' name='report_result' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>Report Result</button></p>";
        echo "</form>";
        echo "</div>";
        
        // Auto-verification link
        echo "<p style='text-align: center; margin: 20px 0;'>";
        echo "<a href='verify_payment.php?transaction_id={$result['transaction_id']}' target='_blank' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold;'>🔍 Check Payment Status</a>";
        echo "</p>";
        
    } else {
        echo "<div style='background: #f8d7da; padding: 15px; border-radius: 8px; color: #721c24;'>";
        echo "<h4>❌ Payment Initiation Failed</h4>";
        echo "<p><strong>Error:</strong> {$result['error']}</p>";
        echo "<p><strong>HTTP Code:</strong> {$result['http_code']}</p>";
        
        // Specific error analysis
        if ($result['http_code'] === 401) {
            echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0; color: #856404;'>";
            echo "<h5>🔑 API Key Issue Detected</h5>";
            echo "<p><strong>Problem:</strong> Your API keys are not valid for live transactions.</p>";
            echo "<p><strong>Solution:</strong> Contact Noupia support to activate your keys for production use.</p>";
            echo "<p><strong>Email:</strong> info@noupia.com</p>";
            echo "</div>";
            
        } elseif (strpos($result['error'], 'phone') !== false || strpos($result['error'], 'number') !== false) {
            echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0; color: #856404;'>";
            echo "<h5>📱 Phone Number Issue</h5>";
            echo "<p><strong>Problem:</strong> The phone number format is not accepted.</p>";
            echo "<p><strong>Current format:</strong> $phone</p>";
            echo "<p><strong>Try:</strong> Different formats (with/without country code)</p>";
            echo "</div>";
            
        } elseif (strpos($result['error'], 'amount') !== false) {
            echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0; color: #856404;'>";
            echo "<h5>💰 Amount Issue</h5>";
            echo "<p><strong>Problem:</strong> The amount might be outside allowed limits.</p>";
            echo "<p><strong>Current amount:</strong> $amount XAF</p>";
            echo "<p><strong>Try:</strong> Different amounts (500, 1000, 2000 XAF)</p>";
            echo "</div>";
        }
        
        echo "<details><summary>Raw API Response</summary><pre>" . htmlspecialchars($result['raw_response']) . "</pre></details>";
        echo "</div>";
    }
    
} elseif (isset($_POST['report_result'])) {
    // Handle test result reporting
    $transactionId = $_POST['transaction_id'] ?? '';
    $testResult = $_POST['test_result'] ?? '';
    
    echo "<h2>📊 Test Result Analysis</h2>";
    echo "<p><strong>Transaction ID:</strong> $transactionId</p>";
    
    switch ($testResult) {
        case 'menu_appeared':
            echo "<div style='background: #d4edda; padding: 20px; border-radius: 8px; color: #155724;'>";
            echo "<h3>🎉 SUCCESS! Mobile Money Prompt Works</h3>";
            echo "<p>The mobile money menu appeared, which means:</p>";
            echo "<ul>";
            echo "<li>✅ Your API keys are working correctly</li>";
            echo "<li>✅ Phone number format is correct</li>";
            echo "<li>✅ Noupia integration is functional</li>";
            echo "<li>✅ Mobile money service is available</li>";
            echo "</ul>";
            echo "<p><strong>Next step:</strong> Complete the payment in the mobile money menu and check if the status updates correctly.</p>";
            echo "</div>";
            break;
            
        case 'invalid_code':
            echo "<div style='background: #f8d7da; padding: 20px; border-radius: 8px; color: #721c24;'>";
            echo "<h3>❌ Invalid USSD Code Issue</h3>";
            echo "<p>The USSD code was rejected, which suggests:</p>";
            echo "<ul>";
            echo "<li>❌ USSD code generated by Noupia is incorrect</li>";
            echo "<li>❌ Mobile operator doesn't recognize the code</li>";
            echo "<li>❌ Service temporarily unavailable</li>";
            echo "<li>❌ Geographic restrictions (not in Cameroon?)</li>";
            echo "</ul>";
            echo "<p><strong>Action required:</strong> Contact Noupia support with the transaction ID and report that USSD codes are invalid.</p>";
            echo "</div>";
            break;
            
        case 'no_response':
            echo "<div style='background: #f8d7da; padding: 20px; border-radius: 8px; color: #721c24;'>";
            echo "<h3>❌ No Response Issue</h3>";
            echo "<p>No response when dialing suggests:</p>";
            echo "<ul>";
            echo "<li>❌ Phone number not registered for mobile money</li>";
            echo "<li>❌ Mobile money service disabled on this number</li>";
            echo "<li>❌ Network connectivity issues</li>";
            echo "<li>❌ Operator service outage</li>";
            echo "</ul>";
            echo "<p><strong>Try:</strong> Test with a different phone number that you know has active mobile money.</p>";
            echo "</div>";
            break;
            
        case 'different_menu':
            echo "<div style='background: #fff3cd; padding: 20px; border-radius: 8px; color: #856404;'>";
            echo "<h3>❓ Unexpected Menu</h3>";
            echo "<p>A different menu appeared, which might mean:</p>";
            echo "<ul>";
            echo "<li>❓ USSD code is for a different service</li>";
            echo "<li>❓ Mobile operator has changed their codes</li>";
            echo "<li>❓ Noupia is using outdated USSD codes</li>";
            echo "</ul>";
            echo "<p><strong>Action:</strong> Note what menu appeared and report to Noupia support.</p>";
            echo "</div>";
            break;
            
        default:
            echo "<p>Please select a test result option.</p>";
    }
    
    if ($transactionId) {
        echo "<p style='text-align: center; margin: 20px 0;'>";
        echo "<a href='verify_payment.php?transaction_id=$transactionId' target='_blank' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Check Final Payment Status</a>";
        echo "</p>";
    }
    
} else {
    // Show initial form
    echo "<div style='background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3>⚠️ Important: Use YOUR Phone Number</h3>";
    echo "<p>Make sure the phone number below is YOUR actual mobile money number.</p>";
    echo "<p>You need to be able to dial the USSD code on this phone to test the mobile money prompt.</p>";
    echo "</div>";
    
    echo "<form method='POST' style='background: #f8f9fa; padding: 20px; border-radius: 8px; max-width: 500px;'>";
    echo "<h3>Mobile Money Prompt Test</h3>";
    
    echo "<p><label><strong>Your Phone Number:</strong></label><br>";
    echo "<input type='text' name='phone' value='$TEST_PHONE' style='width: 100%; padding: 10px; margin: 5px 0; border: 2px solid #ddd; border-radius: 5px;' placeholder='674141603'>";
    echo "<small style='color: #666;'>Enter your MTN or Orange mobile money number (9 digits, no country code)</small></p>";
    
    echo "<p><label><strong>Test Amount (XAF):</strong></label><br>";
    echo "<select name='amount' style='width: 100%; padding: 10px; margin: 5px 0; border: 2px solid #ddd; border-radius: 5px;'>";
    echo "<option value='100'>100 XAF (minimum)</option>";
    echo "<option value='500'>500 XAF</option>";
    echo "<option value='1000'>1000 XAF</option>";
    echo "</select></p>";
    
    echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h4>📋 Before Testing:</h4>";
    echo "<ul>";
    echo "<li>✅ Ensure your phone has mobile money activated</li>";
    echo "<li>✅ Check you have sufficient balance (at least 200 XAF)</li>";
    echo "<li>✅ Keep your phone nearby to dial the USSD code</li>";
    echo "<li>✅ Be ready to report what happens when you dial</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<p><button type='submit' style='background: #007bff; color: white; padding: 15px 30px; border: none; border-radius: 5px; cursor: pointer; width: 100%; font-size: 16px; font-weight: bold;'>🚀 Start Mobile Money Test</button></p>";
    echo "</form>";
    
    echo "<div style='background: #e2e3e5; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h4>🔧 Other Debugging Tools:</h4>";
    echo "<p><a href='debug_noupia_production.php' style='color: #007bff;'>→ Full Production Debugger</a></p>";
    echo "<p><a href='test_noupia_formats.php' style='color: #007bff;'>→ Phone Format Tester</a></p>";
    echo "<p><a href='quick_test_payment.php' style='color: #007bff;'>→ Quick Payment Test</a></p>";
    echo "</div>";
}

function initiatePayment($phone, $amount, $apiKey, $productKey) {
    // Clean phone number (remove country code if present)
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($cleanPhone) === 12 && substr($cleanPhone, 0, 3) === '237') {
        $cleanPhone = substr($cleanPhone, 3);
    }
    
    $reference = 'TEST' . date('Ymd') . rand(1000, 9999);
    
    $requestData = [
        'operation' => 'initiate',
        'reference' => $reference,
        'amount' => (int)$amount,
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

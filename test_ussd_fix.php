<?php
/**
 * Test USSD Code Fix - Check what USSD code Noupia actually returns
 */

$TEST_PHONE = '674141603';
$apiKey = 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1';
$productKey = 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no';

echo "<h1>🔧 USSD Code Fix Test</h1>";
echo "<p>Testing with fee absorption to get the correct USSD code.</p>";

// Test with fee absorption (send 980 to make customer pay 1000)
$customerAmount = 1000;
$noupiaFee = 20; // 2% of 1000
$amountToSend = $customerAmount - $noupiaFee; // 980

echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
echo "<h3>🧮 Fee Absorption Calculation:</h3>";
echo "<p><strong>Customer should pay:</strong> {$customerAmount} XAF</p>";
echo "<p><strong>Expected Noupia fee:</strong> {$noupiaFee} XAF</p>";
echo "<p><strong>Amount to send to Noupia:</strong> {$amountToSend} XAF</p>";
echo "<p><strong>Expected result:</strong> Customer pays {$customerAmount} XAF exactly</p>";
echo "</div>";

$result = testUSSDCode($TEST_PHONE, $amountToSend, $apiKey, $productKey);

if ($result['success']) {
    $responseData = json_decode($result['raw_response'], true);
    
    echo "<div style='background: #d4edda; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3>✅ Payment Initiated Successfully</h3>";
    
    if ($responseData && isset($responseData['data'])) {
        $data = $responseData['data'];
        
        echo "<div style='background: #fff; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h4>📱 USSD Code Analysis:</h4>";
        echo "<p><strong>Transaction ID:</strong> " . ($data['transaction'] ?? 'N/A') . "</p>";
        echo "<p><strong>USSD Code:</strong> <span style='font-size: 20px; color: #007bff; background: #f8f9fa; padding: 5px; border-radius: 3px;'>" . ($data['channel_ussd'] ?? 'N/A') . "</span></p>";
        echo "<p><strong>Channel:</strong> " . ($data['channel_name'] ?? 'N/A') . "</p>";
        echo "<p><strong>Amount:</strong> " . ($data['amount'] ?? 'N/A') . " XAF</p>";
        echo "<p><strong>Fee:</strong> " . ($data['fee'] ?? 'N/A') . " XAF</p>";
        
        $customerWillPay = ($data['amount'] ?? 0) + ($data['fee'] ?? 0);
        echo "<p><strong>Customer will pay:</strong> <span style='font-size: 18px; color: " . ($customerWillPay == $customerAmount ? '#28a745' : '#dc3545') . ";'>{$customerWillPay} XAF</span></p>";
        
        if ($customerWillPay == $customerAmount) {
            echo "<p style='color: #28a745; font-weight: bold;'>✅ PERFECT! Fee absorption working correctly.</p>";
        } else {
            echo "<p style='color: #dc3545; font-weight: bold;'>❌ Fee absorption not working. Customer pays " . ($customerWillPay - $customerAmount) . " XAF extra.</p>";
        }
        echo "</div>";
        
        // Check USSD code format
        $ussdCode = $data['channel_ussd'] ?? '';
        echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h4>🔍 USSD Code Analysis:</h4>";
        
        if ($ussdCode === '*126#') {
            echo "<p style='color: #dc3545;'>❌ <strong>PROBLEM:</strong> Generic USSD code returned</p>";
            echo "<p>This won't work for payments. Noupia should return a transaction-specific code.</p>";
            echo "<p><strong>Expected format:</strong> *126*1*1*amount*reference# or similar</p>";
        } elseif (strpos($ussdCode, '*126*') === 0) {
            echo "<p style='color: #28a745;'>✅ <strong>GOOD:</strong> Transaction-specific USSD code</p>";
            echo "<p>This should work for completing the payment.</p>";
        } else {
            echo "<p style='color: #ffc107;'>⚠️ <strong>UNKNOWN:</strong> Unexpected USSD format</p>";
            echo "<p>Code: <code>{$ussdCode}</code></p>";
        }
        echo "</div>";
        
        echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h4>📱 Test Instructions:</h4>";
        echo "<ol>";
        echo "<li><strong>Dial:</strong> <span style='font-size: 18px; color: #007bff;'>{$ussdCode}</span></li>";
        echo "<li><strong>Check:</strong> Does your phone show a mobile money menu?</li>";
        echo "<li><strong>Verify:</strong> Does it show exactly <strong>{$customerAmount} XAF</strong>?</li>";
        echo "<li><strong>Report:</strong> What happens when you dial this code?</li>";
        echo "</ol>";
        echo "</div>";
    }
    
    echo "<details style='margin: 20px 0;'>";
    echo "<summary>🔧 Full Response</summary>";
    echo "<pre style='background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
    echo htmlspecialchars($result['raw_response']);
    echo "</pre>";
    echo "</details>";
    
    echo "</div>";
    
} else {
    echo "<div style='background: #f8d7da; padding: 20px; border-radius: 8px;'>";
    echo "<h3>❌ Payment Failed</h3>";
    echo "<p><strong>Error:</strong> {$result['error']}</p>";
    echo "<p><strong>HTTP Code:</strong> {$result['http_code']}</p>";
    echo "<pre>" . htmlspecialchars($result['raw_response']) . "</pre>";
    echo "</div>";
}

function testUSSDCode($phone, $amount, $apiKey, $productKey) {
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($cleanPhone) === 12 && substr($cleanPhone, 0, 3) === '237') {
        $cleanPhone = substr($cleanPhone, 3);
    }
    
    $reference = 'USSD' . date('Ymd') . rand(1000, 9999);
    
    $requestData = [
        'operation' => 'initiate',
        'reference' => $reference,
        'amount' => (int)$amount,
        'phone' => (int)$cleanPhone,
        'method' => 'mobilemoney',
        'country' => 'CM',
        'currency' => 'XAF'
    ];
    
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
    echo "<h4>📤 Request to Noupia:</h4>";
    echo "<pre>" . json_encode($requestData, JSON_PRETTY_PRINT) . "</pre>";
    echo "</div>";
    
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
            'raw_response' => $response
        ];
    } else {
        return [
            'success' => false,
            'error' => $result['message'] ?? 'Unknown error',
            'http_code' => $httpCode,
            'raw_response' => $response
        ];
    }
}
?>

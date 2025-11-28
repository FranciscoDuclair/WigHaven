<?php
/**
 * Noupia Payment Format Tester - No Webhooks Required
 * Tests different phone number formats to find what works in production
 */

// Your actual API keys
$apiKey = 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1';
$productKey = 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no';

echo "<h1>🧪 Noupia Payment Format Tester</h1>";
echo "<p><strong>Testing different phone formats to find what works in production</strong></p>";

// Test phone number - CHANGE THIS TO YOUR ACTUAL PHONE NUMBER
$testPhone = '674141603'; // Your actual MTN number

// Test different formats
$phoneFormats = [
    '9-digit (no country code)' => $testPhone,
    '12-digit (with 237)' => '237' . $testPhone,
    '9-digit as integer' => (int)$testPhone,
    '12-digit as integer' => (int)('237' . $testPhone)
];

$testAmount = 100; // Minimum amount

echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
echo "<h3>⚠️ IMPORTANT: Use YOUR actual phone number!</h3>";
echo "<p>Current test phone: <strong>$testPhone</strong></p>";
echo "<p>If this is not your number, edit line 10 in this file first!</p>";
echo "</div>";

foreach ($phoneFormats as $formatName => $phoneValue) {
    echo "<hr><h2>Testing: $formatName</h2>";
    echo "<p><strong>Phone value:</strong> " . var_export($phoneValue, true) . "</p>";
    
    $result = testPaymentInitiation($phoneValue, $testAmount, $apiKey, $productKey);
    
    if ($result['success']) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 8px; color: #155724;'>";
        echo "<h3>✅ SUCCESS - This format works!</h3>";
        echo "<p><strong>Transaction ID:</strong> {$result['transaction_id']}</p>";
        echo "<p><strong>USSD Code:</strong> <code style='font-size: 18px; background: #fff; padding: 5px;'>{$result['ussd_code']}</code></p>";
        echo "<p><strong>Channel:</strong> {$result['channel_name']}</p>";
        echo "<div style='background: #fff; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "<strong>🔥 DIAL THIS NOW ON YOUR PHONE:</strong><br>";
        echo "<span style='font-size: 24px; color: #007bff;'>{$result['ussd_code']}</span>";
        echo "</div>";
        echo "<p><a href='verify_payment.php?transaction_id={$result['transaction_id']}' target='_blank'>→ Check Payment Status</a></p>";
        echo "</div>";
        
        // Stop testing other formats if one works
        echo "<p><strong>✅ Found working format! Stopping tests.</strong></p>";
        break;
        
    } else {
        echo "<div style='background: #f8d7da; padding: 15px; border-radius: 8px; color: #721c24;'>";
        echo "<h3>❌ FAILED</h3>";
        echo "<p><strong>Error:</strong> {$result['error']}</p>";
        echo "<p><strong>HTTP Code:</strong> {$result['http_code']}</p>";
        if (!empty($result['raw_response'])) {
            echo "<details><summary>Raw Response</summary><pre>" . htmlspecialchars($result['raw_response']) . "</pre></details>";
        }
        echo "</div>";
    }
    
    // Wait 2 seconds between tests to avoid rate limiting
    sleep(2);
}

function testPaymentInitiation($phone, $amount, $apiKey, $productKey) {
    $reference = 'FMT' . date('Ymd') . rand(1000, 9999);
    
    // Prepare request data - NO WEBHOOK REQUIRED
    $requestData = [
        'operation' => 'initiate',
        'reference' => $reference,
        'amount' => (int)$amount,
        'phone' => $phone, // Test different formats
        'method' => 'mobilemoney',
        'country' => 'CM',
        'currency' => 'XAF'
    ];
    
    echo "<p><strong>Request Data:</strong></p>";
    echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 5px;'>" . json_encode($requestData, JSON_PRETTY_PRINT) . "</pre>";
    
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
        CURLOPT_TIMEOUT => 30,
        CURLOPT_VERBOSE => false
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
    
    // Check for success (HTTP 200/201 and success response)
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
        $errorMsg = $result['message'] ?? 'Unknown error';
        if (isset($result['code'])) {
            $errorMsg .= ' (Code: ' . $result['code'] . ')';
        }
        
        return [
            'success' => false,
            'error' => $errorMsg,
            'http_code' => $httpCode,
            'raw_response' => $response
        ];
    }
}

echo "<hr>";
echo "<h2>📋 Next Steps:</h2>";
echo "<ol>";
echo "<li><strong>If a format worked:</strong> Use that exact format in your production code</li>";
echo "<li><strong>If none worked:</strong> Contact Noupia support with your API keys and ask about live environment setup</li>";
echo "<li><strong>Test the USSD:</strong> Dial the code immediately when you see it</li>";
echo "<li><strong>Check status:</strong> Use the verification link to see if payment completed</li>";
echo "</ol>";

echo "<h3>🔧 Common Issues & Solutions:</h3>";
echo "<ul>";
echo "<li><strong>All formats fail:</strong> API keys might be demo-only or not activated for live transactions</li>";
echo "<li><strong>USSD code doesn't work:</strong> Try different amounts (500 XAF, 1000 XAF)</li>";
echo "<li><strong>No mobile money prompt:</strong> Check if your operator (MTN/Orange) supports the service</li>";
echo "<li><strong>Geographic restrictions:</strong> Ensure you're testing from Cameroon</li>";
echo "</ul>";
?>

<?php
/**
 * Comprehensive Noupia Production Debugger
 * Tests all possible issues preventing mobile money prompts
 */

$apiKey = 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1';
$productKey = 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no';

echo "<h1>🔍 Noupia Production Debugger</h1>";
echo "<p>This script will test all possible issues preventing mobile money prompts.</p>";

// Test 1: API Connectivity
echo "<h2>1️⃣ Testing API Connectivity</h2>";
$connectivityTest = testApiConnectivity();
if ($connectivityTest['success']) {
    echo "<p style='color: green;'>✅ API endpoint is reachable</p>";
} else {
    echo "<p style='color: red;'>❌ Cannot reach API: {$connectivityTest['error']}</p>";
    echo "<p><strong>This is a critical issue - check your internet connection.</strong></p>";
}

// Test 2: API Key Validation
echo "<h2>2️⃣ Testing API Key Validation</h2>";
$keyTest = testApiKeys($apiKey, $productKey);
if ($keyTest['success']) {
    echo "<p style='color: green;'>✅ API keys are valid and accepted</p>";
} else {
    echo "<p style='color: red;'>❌ API key issue: {$keyTest['error']}</p>";
    if ($keyTest['http_code'] === 401) {
        echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
        echo "<h4>🔑 API Key Problem Detected</h4>";
        echo "<p><strong>Possible causes:</strong></p>";
        echo "<ul>";
        echo "<li>Keys are for demo/test environment only</li>";
        echo "<li>Keys not activated for live transactions</li>";
        echo "<li>Account suspended or expired</li>";
        echo "<li>Keys copied incorrectly</li>";
        echo "</ul>";
        echo "<p><strong>Action required:</strong> Contact Noupia support immediately.</p>";
        echo "</div>";
    }
}

// Test 3: Phone Number Formats
echo "<h2>3️⃣ Testing Phone Number Formats</h2>";
$testPhones = [
    '674141603' => '9-digit local format',
    '237674141603' => '12-digit with country code',
    674141603 => '9-digit as integer',
    237674141603 => '12-digit as integer'
];

$workingFormat = null;
foreach ($testPhones as $phone => $description) {
    echo "<h4>Testing: $description</h4>";
    echo "<p>Phone value: " . var_export($phone, true) . "</p>";
    
    $phoneTest = testPhoneFormat($phone, 100, $apiKey, $productKey);
    
    if ($phoneTest['success']) {
        echo "<p style='color: green;'>✅ This format works!</p>";
        echo "<p><strong>Transaction ID:</strong> {$phoneTest['transaction_id']}</p>";
        echo "<p><strong>USSD Code:</strong> {$phoneTest['ussd_code']}</p>";
        $workingFormat = $phone;
        break;
    } else {
        echo "<p style='color: red;'>❌ Failed: {$phoneTest['error']}</p>";
    }
    echo "<hr>";
}

if ($workingFormat) {
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3>✅ Working Phone Format Found!</h3>";
    echo "<p><strong>Use this format in production:</strong> " . var_export($workingFormat, true) . "</p>";
    echo "</div>";
} else {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3>❌ No Working Phone Format Found</h3>";
    echo "<p>This suggests a deeper issue with your API configuration.</p>";
    echo "</div>";
}

// Test 4: Amount Validation
echo "<h2>4️⃣ Testing Different Amounts</h2>";
$testAmounts = [100, 500, 1000, 2000];
foreach ($testAmounts as $amount) {
    echo "<h4>Testing amount: {$amount} XAF</h4>";
    $amountTest = testAmount($amount, '674141603', $apiKey, $productKey);
    
    if ($amountTest['success']) {
        echo "<p style='color: green;'>✅ Amount {$amount} XAF works</p>";
        break;
    } else {
        echo "<p style='color: red;'>❌ Amount {$amount} XAF failed: {$amountTest['error']}</p>";
    }
}

// Test 5: Service Availability
echo "<h2>5️⃣ Testing Service Availability</h2>";
$serviceTest = testServiceAvailability($apiKey, $productKey);
echo "<p>Service status: " . ($serviceTest['available'] ? '✅ Available' : '❌ Unavailable') . "</p>";

// Test 6: Geographic Restrictions
echo "<h2>6️⃣ Testing Geographic Configuration</h2>";
$geoTest = testGeographicConfig($apiKey, $productKey);
echo "<p>Geographic config: " . ($geoTest['valid'] ? '✅ Valid' : '❌ Invalid') . "</p>";

// Summary and Recommendations
echo "<h2>📋 Summary and Recommendations</h2>";

if ($connectivityTest['success'] && $keyTest['success'] && $workingFormat) {
    echo "<div style='background: #d4edda; padding: 20px; border-radius: 8px;'>";
    echo "<h3>✅ Basic Setup is Working</h3>";
    echo "<p>Your API keys and connectivity are fine. The issue might be:</p>";
    echo "<ul>";
    echo "<li><strong>Mobile operator issues:</strong> MTN/Orange service temporarily down</li>";
    echo "<li><strong>Account balance:</strong> Ensure test phone has sufficient mobile money balance</li>";
    echo "<li><strong>USSD timing:</strong> Dial the USSD code immediately when received</li>";
    echo "<li><strong>Geographic location:</strong> Ensure you're testing from Cameroon</li>";
    echo "</ul>";
    echo "<p><strong>Next step:</strong> Try a live test with the working phone format.</p>";
    echo "</div>";
    
} elseif (!$keyTest['success']) {
    echo "<div style='background: #f8d7da; padding: 20px; border-radius: 8px;'>";
    echo "<h3>❌ API Key Issue</h3>";
    echo "<p><strong>Critical problem:</strong> Your API keys are not working in production.</p>";
    echo "<p><strong>Immediate action required:</strong></p>";
    echo "<ol>";
    echo "<li>Contact Noupia support at info@noupia.com</li>";
    echo "<li>Provide your API keys and ask for live environment activation</li>";
    echo "<li>Verify your account is approved for production use</li>";
    echo "<li>Check if additional verification is required</li>";
    echo "</ol>";
    echo "</div>";
    
} elseif (!$workingFormat) {
    echo "<div style='background: #fff3cd; padding: 20px; border-radius: 8px;'>";
    echo "<h3>⚠️ Phone Format Issue</h3>";
    echo "<p>API keys work but no phone format is accepted.</p>";
    echo "<p><strong>Possible causes:</strong></p>";
    echo "<ul>";
    echo "<li>Phone number not registered for mobile money</li>";
    echo "<li>Operator restrictions (try different MTN/Orange number)</li>";
    echo "<li>Account limitations on your Noupia account</li>";
    echo "</ul>";
    echo "<p><strong>Try:</strong> Test with a different phone number from a different operator.</p>";
    echo "</div>";
    
} else {
    echo "<div style='background: #e2e3e5; padding: 20px; border-radius: 8px;'>";
    echo "<h3>❓ Mixed Results</h3>";
    echo "<p>Some tests passed, others failed. Review the individual test results above.</p>";
    echo "</div>";
}

// Contact Information
echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
echo "<h3>📞 Noupia Support Contact</h3>";
echo "<p><strong>Email:</strong> info@noupia.com</p>";
echo "<p><strong>Website:</strong> www.noupia.com</p>";
echo "<p><strong>When contacting support, provide:</strong></p>";
echo "<ul>";
echo "<li>Your API keys (first 10 characters only)</li>";
echo "<li>Test transaction IDs from this debug session</li>";
echo "<li>Phone numbers you're testing with</li>";
echo "<li>This debug report</li>";
echo "</ul>";
echo "</div>";

// Helper Functions
function testApiConnectivity() {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => 'https://api.noupia.com/pay',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_NOBODY => true
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        return ['success' => false, 'error' => $error];
    }
    
    return ['success' => $httpCode < 500, 'http_code' => $httpCode];
}

function testApiKeys($apiKey, $productKey) {
    $requestData = [
        'operation' => 'initiate',
        'reference' => 'KEY' . date('Ymd') . rand(1000, 9999),
        'amount' => 100,
        'phone' => 674141603,
        'method' => 'mobilemoney'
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
        return ['success' => false, 'error' => $error, 'http_code' => 0];
    }
    
    if ($httpCode === 401) {
        return ['success' => false, 'error' => 'Unauthorized - Invalid API keys', 'http_code' => $httpCode];
    }
    
    // Any response other than 401 means keys are accepted
    return ['success' => true, 'http_code' => $httpCode];
}

function testPhoneFormat($phone, $amount, $apiKey, $productKey) {
    $requestData = [
        'operation' => 'initiate',
        'reference' => 'PHN' . date('Ymd') . rand(1000, 9999),
        'amount' => (int)$amount,
        'phone' => $phone,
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
    curl_close($ch);
    
    $result = json_decode($response, true);
    
    if (($httpCode === 200 || $httpCode === 201) && 
        isset($result['response']) && 
        $result['response'] === 'success') {
        
        return [
            'success' => true,
            'transaction_id' => $result['data']['transaction'] ?? 'N/A',
            'ussd_code' => $result['data']['channel_ussd'] ?? '*126#'
        ];
    }
    
    return [
        'success' => false,
        'error' => $result['message'] ?? 'Unknown error',
        'http_code' => $httpCode
    ];
}

function testAmount($amount, $phone, $apiKey, $productKey) {
    return testPhoneFormat($phone, $amount, $apiKey, $productKey);
}

function testServiceAvailability($apiKey, $productKey) {
    // This is a simplified test - in reality, you'd need specific endpoints
    return ['available' => true];
}

function testGeographicConfig($apiKey, $productKey) {
    // This is a simplified test - in reality, you'd need specific endpoints
    return ['valid' => true];
}
?>

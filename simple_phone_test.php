<?php
// Simple phone number test for Noupia
define('NOUPIA_DEVELOPER_KEY', 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1');
define('NOUPIA_SUBSCRIPTION_KEY', 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no');

function testPhoneNumber($phone, $description) {
    echo "<h3>🧪 Testing: $description</h3>";
    echo "<p><strong>Phone Number:</strong> $phone</p>";
    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => 'https://api.noupia.com/pay',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => "",
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => "POST",
        CURLOPT_POSTFIELDS => json_encode([
            'operation' => 'initiate',
            'reference' => 'TEST' . rand(100000, 999999),
            'amount' => 100,
            'phone' => (int)$phone,
            'method' => 'mobilemoney',
            'country' => 'CM',
            'currency' => 'XAF',
            'email' => 'test@example.com',
            'name' => 'Test User',
        ]),
        CURLOPT_HTTPHEADER => [
            'Accept: */*',
            'Content-Type: application/json',
            'Noupia-API-Signature: np-live',
            'Noupia-API-Key: ' . NOUPIA_DEVELOPER_KEY,
            'Noupia-Product-Key: ' . NOUPIA_SUBSCRIPTION_KEY
        ],
    ]);
    
    $response = curl_exec($curl);
    $error = curl_error($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
    
    if ($error) {
        echo "<p style='color: red;'><strong>cURL Error:</strong> $error</p>";
        return false;
    }
    
    $result = json_decode($response, true);
    
    if ($result) {
        echo "<p><strong>Response:</strong> " . $result['response'] . "</p>";
        echo "<p><strong>Message:</strong> " . $result['message'] . "</p>";
        
        if ($result['response'] === 'success') {
            echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
            echo "<h4>✅ SUCCESS! This phone format works!</h4>";
            echo "<p><strong>Transaction ID:</strong> " . $result['data']['transaction'] . "</p>";
            echo "<p><strong>USSD Code:</strong> " . $result['data']['channel_ussd'] . "</p>";
            echo "<p><strong>Channel:</strong> " . $result['data']['channel_name'] . "</p>";
            echo "<p><strong>🚨 CHECK YOUR PHONE NOW FOR SMS!</strong></p>";
            echo "</div>";
            return true;
        } else {
            echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
            echo "<h4>❌ Failed</h4>";
            echo "<p><strong>Error:</strong> " . ($result['message'] ?? 'Unknown error') . "</p>";
            if (isset($result['code'])) {
                echo "<p><strong>Code:</strong> " . $result['code'] . "</p>";
            }
            echo "</div>";
            return false;
        }
    } else {
        echo "<p style='color: red;'>Failed to parse response</p>";
        echo "<p><strong>Raw Response:</strong> " . htmlspecialchars($response) . "</p>";
        return false;
    }
}

echo "<h1>📱 Simple Phone Number Test for Noupia</h1>";

// Test the exact formats
$tests = [
    ['674141603', 'Your MTN number (9 digits)'],
    ['237674141603', 'With country code (12 digits)'],
];

$success = false;
foreach ($tests as $test) {
    if (testPhoneNumber($test[0], $test[1])) {
        $success = true;
        break; // Stop on first success
    }
    echo "<hr>";
}

if (!$success) {
    echo "<div style='background: #fff3cd; color: #856404; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3>⚠️ No Format Worked - Possible Issues:</h3>";
    echo "<ol>";
    echo "<li><strong>MTN Mobile Money not activated</strong> on 674141603</li>";
    echo "<li><strong>Account blocked or suspended</strong></li>";
    echo "<li><strong>Wrong phone number</strong> - is 674141603 correct?</li>";
    echo "<li><strong>Network issues</strong> with MTN</li>";
    echo "</ol>";
    
    echo "<h3>🔧 Next Steps:</h3>";
    echo "<ol>";
    echo "<li><strong>Dial *126#</strong> on your phone to check MTN Mobile Money</li>";
    echo "<li><strong>Call MTN (678)</strong> to verify account status</li>";
    echo "<li><strong>Try with Orange number</strong> if you have one (77x, 78x, 79x)</li>";
    echo "<li><strong>Verify phone number</strong> is correct</li>";
    echo "</ol>";
    echo "</div>";
} else {
    echo "<div style='background: #d1ecf1; color: #0c5460; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h3>🎉 SUCCESS! Phone format works!</h3>";
    echo "<p><strong>Now check your phone (674141603) for:</strong></p>";
    echo "<ul>";
    echo "<li>📱 SMS notification from MTN</li>";
    echo "<li>💰 Pending transaction in *126# menu</li>";
    echo "<li>🔔 Mobile Money notification</li>";
    echo "</ul>";
    echo "<p><strong>If you don't receive anything, the issue is with your MTN Mobile Money account activation.</strong></p>";
    echo "</div>";
}
?>

<?php
// Debug phone number format for Noupia
define('NOUPIA_DEVELOPER_KEY', 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1');
define('NOUPIA_SUBSCRIPTION_KEY', 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no');

echo "<h2>🔍 Phone Number Format Testing</h2>";

// Test different phone number formats
$testNumbers = [
    '674141603',      // 9 digits (current format)
    '237674141603',   // With country code
    '+237674141603',  // With + and country code
    '0674141603',     // With leading zero
];

foreach ($testNumbers as $phone) {
    echo "<h3>Testing: $phone</h3>";
    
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
            'reference' => 'PHONE_TEST_' . substr(time(), -6),
            'amount' => 100, // Small test amount
            'phone' => (int)preg_replace('/[^0-9]/', '', $phone),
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
        echo "<p><strong>Error:</strong> $error</p>";
    } else {
        $result = json_decode($response, true);
        if ($result) {
            echo "<p><strong>Status:</strong> " . $result['response'] . "</p>";
            echo "<p><strong>Message:</strong> " . $result['message'] . "</p>";
            
            if ($result['response'] === 'success') {
                echo "<p style='color: green;'>✅ <strong>SUCCESS!</strong> This format works.</p>";
                echo "<p><strong>Transaction ID:</strong> " . $result['data']['transaction'] . "</p>";
                echo "<p><strong>USSD:</strong> " . $result['data']['channel_ussd'] . "</p>";
            } else {
                echo "<p style='color: red;'>❌ <strong>FAILED:</strong> " . ($result['message'] ?? 'Unknown error') . "</p>";
            }
        }
    }
    echo "<hr>";
}

echo "<h2>📱 Mobile Money Account Checklist</h2>";
echo "<p><strong>Please verify:</strong></p>";
echo "<ul>";
echo "<li>✅ Your MTN Mobile Money account is <strong>activated</strong></li>";
echo "<li>✅ You have sufficient balance or credit limit</li>";
echo "<li>✅ Your account is not <strong>blocked</strong> or suspended</li>";
echo "<li>✅ You can receive SMS on this number: 674141603</li>";
echo "<li>✅ Try dialing *126# manually to check if MTN menu works</li>";
echo "</ul>";

echo "<h2>🔧 Alternative Test</h2>";
echo "<p>Try a small manual MTN Mobile Money transfer to test:</p>";
echo "<ol>";
echo "<li>Dial *126#</li>";
echo "<li>Select 'Transfer Money'</li>";
echo "<li>Try sending 100 XAF to another MTN number</li>";
echo "<li>If this works, your account is active</li>";
echo "</ol>";
?>

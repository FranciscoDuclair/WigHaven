<?php
// Test with Orange Money if MTN doesn't work
define('NOUPIA_DEVELOPER_KEY', 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1');
define('NOUPIA_SUBSCRIPTION_KEY', 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no');

echo "<h2>🧪 Orange Money Test</h2>";
echo "<p>If you have an Orange number, let's test with that:</p>";

// Common Orange prefixes in Cameroon
$orangePrefixes = ['77', '78', '79'];
$mtnPrefixes = ['67', '68', '69', '65', '66'];

echo "<h3>📱 Available Operators:</h3>";
echo "<p><strong>MTN Prefixes:</strong> " . implode(', ', $mtnPrefixes) . "</p>";
echo "<p><strong>Orange Prefixes:</strong> " . implode(', ', $orangePrefixes) . "</p>";

// Test form
if ($_POST['test_phone']) {
    $testPhone = preg_replace('/[^0-9]/', '', $_POST['test_phone']);
    
    echo "<h3>Testing Phone: $testPhone</h3>";
    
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
            'reference' => 'ORANGE_TEST_' . time(),
            'amount' => 100,
            'phone' => (int)$testPhone,
            'method' => 'mobilemoney',
            'country' => 'CM',
            'currency' => 'XAF',
            'email' => 'test@example.com',
            'name' => 'Orange Test',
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
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    $result = json_decode($response, true);
    
    if ($result && $result['response'] === 'success') {
        echo "<p style='color: green;'>✅ <strong>SUCCESS!</strong></p>";
        echo "<p><strong>Transaction:</strong> " . $result['data']['transaction'] . "</p>";
        echo "<p><strong>Channel:</strong> " . $result['data']['channel_name'] . "</p>";
        echo "<p><strong>USSD:</strong> " . $result['data']['channel_ussd'] . "</p>";
        echo "<p><strong>Now check your phone for SMS!</strong></p>";
    } else {
        echo "<p style='color: red;'>❌ Failed: " . ($result['message'] ?? 'Unknown error') . "</p>";
    }
}
?>

<form method="POST">
    <h3>🧪 Test Alternative Phone Number:</h3>
    <input type="tel" name="test_phone" placeholder="Enter 9-digit number (e.g., 77XXXXXXX for Orange)" required>
    <button type="submit">Test This Number</button>
</form>

<h2>🔧 Troubleshooting Steps:</h2>
<ol>
    <li><strong>Check MTN Account:</strong> Dial *126# and verify menu appears</li>
    <li><strong>Try Orange:</strong> If you have Orange number (77x, 78x, 79x), test it above</li>
    <li><strong>Contact MTN:</strong> Call 678 to check if your Mobile Money is active</li>
    <li><strong>Test Small Transfer:</strong> Try sending 100 XAF to a friend via *126#</li>
    <li><strong>Check SMS:</strong> Ensure you can receive SMS on your number</li>
</ol>

<h2>📞 Support Contacts:</h2>
<p><strong>MTN Customer Care:</strong> 678 (free from MTN)</p>
<p><strong>Orange Customer Care:</strong> 1414 (free from Orange)</p>

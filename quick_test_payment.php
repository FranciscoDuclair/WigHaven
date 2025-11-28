<?php
/**
 * Quick Payment Test - Minimal Implementation
 * Use this to quickly test if your API keys work in production
 */

// CHANGE THIS TO YOUR ACTUAL PHONE NUMBER
$YOUR_PHONE = '674141603'; // Your MTN number without country code

$apiKey = 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1';
$productKey = 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no';

echo "<h1>⚡ Quick Payment Test</h1>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = $_POST['phone'] ?? $YOUR_PHONE;
    $amount = (int)($_POST['amount'] ?? 100);
    
    echo "<h2>🚀 Initiating Payment...</h2>";
    echo "<p><strong>Phone:</strong> $phone</p>";
    echo "<p><strong>Amount:</strong> $amount XAF</p>";
    
    $result = quickPaymentTest($phone, $amount, $apiKey, $productKey);
    
    if ($result['success']) {
        echo "<div style='background: #d4edda; padding: 20px; border-radius: 8px; color: #155724; margin: 20px 0;'>";
        echo "<h3>✅ SUCCESS! Payment Initiated</h3>";
        echo "<p><strong>Transaction ID:</strong> {$result['transaction_id']}</p>";
        echo "<p><strong>USSD Code:</strong> <span style='font-size: 24px; background: #fff; padding: 10px; border-radius: 5px; display: inline-block; margin: 10px 0;'>{$result['ussd_code']}</span></p>";
        echo "<p><strong>Channel:</strong> {$result['channel_name']}</p>";
        
        echo "<div style='background: #fff; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #007bff;'>";
        echo "<h4>📱 DIAL THIS NOW:</h4>";
        echo "<p style='font-size: 20px; color: #007bff; font-weight: bold;'>{$result['ussd_code']}</p>";
        echo "<p>1. Dial the code above on your phone</p>";
        echo "<p>2. Follow the prompts to pay <strong>$amount XAF</strong></p>";
        echo "<p>3. Enter your mobile money PIN</p>";
        echo "<p>4. Wait for SMS confirmation</p>";
        echo "</div>";
        
        echo "<p><a href='verify_payment.php?transaction_id={$result['transaction_id']}' target='_blank' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>→ Check Payment Status</a></p>";
        echo "</div>";
        
        echo "<script>
        // Auto-open verification in 30 seconds
        setTimeout(function() {
            if (confirm('Ready to check payment status?')) {
                window.open('verify_payment.php?transaction_id={$result['transaction_id']}', '_blank');
            }
        }, 30000);
        </script>";
        
    } else {
        echo "<div style='background: #f8d7da; padding: 20px; border-radius: 8px; color: #721c24; margin: 20px 0;'>";
        echo "<h3>❌ FAILED</h3>";
        echo "<p><strong>Error:</strong> {$result['error']}</p>";
        echo "<p><strong>HTTP Code:</strong> {$result['http_code']}</p>";
        
        if ($result['http_code'] === 401) {
            echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0; color: #856404;'>";
            echo "<h4>🔑 API Key Issue</h4>";
            echo "<p>Your API keys might be:</p>";
            echo "<ul><li>For demo/test environment only</li><li>Not activated for live transactions</li><li>Expired or invalid</li></ul>";
            echo "<p><strong>Action:</strong> Contact Noupia support to activate your keys for production.</p>";
            echo "</div>";
        } elseif ($result['http_code'] === 400) {
            echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0; color: #856404;'>";
            echo "<h4>📱 Phone Number Issue</h4>";
            echo "<p>The phone number format might be incorrect.</p>";
            echo "<p><strong>Try:</strong> <a href='test_noupia_formats.php'>Test Different Phone Formats</a></p>";
            echo "</div>";
        }
        
        echo "<details><summary>Raw Response</summary><pre>" . htmlspecialchars($result['raw_response']) . "</pre></details>";
        echo "</div>";
    }
    
} else {
    // Show form
    echo "<form method='POST' style='background: #f8f9fa; padding: 20px; border-radius: 8px; max-width: 400px;'>";
    echo "<h3>Test Payment</h3>";
    echo "<p><label>Phone Number:</label><br>";
    echo "<input type='text' name='phone' value='$YOUR_PHONE' style='width: 100%; padding: 8px; margin: 5px 0;' placeholder='674141603'></p>";
    echo "<p><label>Amount (XAF):</label><br>";
    echo "<input type='number' name='amount' value='100' min='100' max='500000' style='width: 100%; padding: 8px; margin: 5px 0;'></p>";
    echo "<p><button type='submit' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; width: 100%;'>🚀 Test Payment</button></p>";
    echo "</form>";
    
    echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
    echo "<h4>📋 Before Testing:</h4>";
    echo "<ul>";
    echo "<li>Make sure the phone number above is YOUR actual number</li>";
    echo "<li>Ensure you have mobile money balance (at least 200 XAF)</li>";
    echo "<li>Keep your phone nearby to dial the USSD code</li>";
    echo "<li>Test with small amounts first (100-500 XAF)</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<p><a href='test_noupia_formats.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🧪 Test Different Phone Formats</a></p>";
}

function quickPaymentTest($phone, $amount, $apiKey, $productKey) {
    // Clean phone number
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    
    // Remove country code if present (237 for Cameroon)
    if (strlen($cleanPhone) === 12 && substr($cleanPhone, 0, 3) === '237') {
        $cleanPhone = substr($cleanPhone, 3);
    }
    
    $reference = 'QUICK' . date('Ymd') . rand(1000, 9999);
    
    $requestData = [
        'operation' => 'initiate',
        'reference' => $reference,
        'amount' => (int)$amount,
        'phone' => (int)$cleanPhone, // 9-digit format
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

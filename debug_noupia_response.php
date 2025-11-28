<?php
/**
 * Debug Noupia Response - Check exact fee structure
 */

$TEST_PHONE = '674141603';
$apiKey = 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1';
$productKey = 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no';

echo "<h1>🔍 Noupia Response Debugger</h1>";
echo "<p>Let's see exactly what Noupia returns and how their fees work.</p>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (int)($_POST['amount'] ?? 1000);
    
    echo "<h2>Testing with {$amount} XAF</h2>";
    
    $result = debugNoupiaResponse($TEST_PHONE, $amount, $apiKey, $productKey);
    
    if ($result['success']) {
        $responseData = json_decode($result['raw_response'], true);
        
        echo "<div style='background: #d4edda; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
        echo "<h3>✅ Noupia Response Analysis</h3>";
        
        if ($responseData && isset($responseData['data'])) {
            $data = $responseData['data'];
            
            echo "<table style='width: 100%; border-collapse: collapse; margin: 15px 0;'>";
            echo "<tr style='background: #f8f9fa;'><th style='padding: 10px; border: 1px solid #ddd; text-align: left;'>Field</th><th style='padding: 10px; border: 1px solid #ddd; text-align: left;'>Value</th></tr>";
            
            foreach ($data as $key => $value) {
                echo "<tr>";
                echo "<td style='padding: 10px; border: 1px solid #ddd; font-weight: bold;'>" . htmlspecialchars($key) . "</td>";
                echo "<td style='padding: 10px; border: 1px solid #ddd;'>" . htmlspecialchars($value) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Calculate fee analysis
            $noupiaAmount = $data['amount'] ?? 0;
            $noupiaFee = $data['fee'] ?? 0;
            $customerTotal = $noupiaAmount + $noupiaFee;
            
            echo "<div style='background: #fff; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #007bff;'>";
            echo "<h4>💰 Fee Breakdown:</h4>";
            echo "<p><strong>Amount we sent to Noupia:</strong> {$amount} XAF</p>";
            echo "<p><strong>Amount Noupia processes:</strong> {$noupiaAmount} XAF</p>";
            echo "<p><strong>Noupia's fee:</strong> {$noupiaFee} XAF</p>";
            echo "<p><strong>Customer will pay:</strong> <span style='font-size: 18px; color: " . ($customerTotal == $amount ? '#28a745' : '#dc3545') . ";'>{$customerTotal} XAF</span></p>";
            
            if ($customerTotal > $amount) {
                $extraFee = $customerTotal - $amount;
                echo "<p style='color: #dc3545; font-weight: bold;'>❌ PROBLEM: Customer pays {$extraFee} XAF more than order!</p>";
                
                // Calculate what we should send to get exact customer amount
                $targetAmount = $amount - $noupiaFee;
                echo "<div style='background: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
                echo "<h5>💡 Solution:</h5>";
                echo "<p>To make customer pay exactly {$amount} XAF, send <strong>{$targetAmount} XAF</strong> to Noupia.</p>";
                echo "<p>Formula: Customer Amount - Noupia Fee = {$amount} - {$noupiaFee} = {$targetAmount} XAF</p>";
                echo "</div>";
            } else {
                echo "<p style='color: #28a745; font-weight: bold;'>✅ Perfect! Customer pays exactly the order amount.</p>";
            }
            echo "</div>";
            
        } else {
            echo "<p>No data field in response</p>";
        }
        
        echo "<details style='margin: 20px 0;'>";
        echo "<summary>🔧 Full Raw Response</summary>";
        echo "<pre style='background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
        echo htmlspecialchars($result['raw_response']);
        echo "</pre>";
        echo "</details>";
        
        echo "</div>";
        
    } else {
        echo "<div style='background: #f8d7da; padding: 20px; border-radius: 8px;'>";
        echo "<h3>❌ Request Failed</h3>";
        echo "<p><strong>Error:</strong> {$result['error']}</p>";
        echo "<p><strong>HTTP Code:</strong> {$result['http_code']}</p>";
        echo "<pre>" . htmlspecialchars($result['raw_response']) . "</pre>";
        echo "</div>";
    }
    
} else {
    echo "<form method='POST' style='background: #f8f9fa; padding: 20px; border-radius: 8px; max-width: 400px;'>";
    echo "<h3>Debug Noupia Response</h3>";
    echo "<p><label>Test Amount (XAF):</label><br>";
    echo "<select name='amount' style='width: 100%; padding: 10px; margin: 5px 0;'>";
    echo "<option value='1000'>1000 XAF (your test)</option>";
    echo "<option value='500'>500 XAF</option>";
    echo "<option value='2000'>2000 XAF</option>";
    echo "<option value='100'>100 XAF (minimum)</option>";
    echo "</select></p>";
    echo "<p><button type='submit' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; width: 100%;'>🔍 Debug Response</button></p>";
    echo "</form>";
}

function debugNoupiaResponse($phone, $amount, $apiKey, $productKey) {
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($cleanPhone) === 12 && substr($cleanPhone, 0, 3) === '237') {
        $cleanPhone = substr($cleanPhone, 3);
    }
    
    $reference = 'DEBUG' . date('Ymd') . rand(1000, 9999);
    
    $requestData = [
        'operation' => 'initiate',
        'reference' => $reference,
        'amount' => (int)$amount,
        'phone' => (int)$cleanPhone,
        'method' => 'mobilemoney',
        'country' => 'CM',
        'currency' => 'XAF'
    ];
    
    echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
    echo "<h4>📤 Request Data Sent to Noupia:</h4>";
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

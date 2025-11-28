<?php
/**
 * Payment Verification Script - No Webhooks Required
 * Checks payment status using Noupia API
 */

$apiKey = 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1';
$productKey = 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no';

$transactionId = $_GET['transaction_id'] ?? '';

if (empty($transactionId)) {
    die("<h1>❌ Transaction ID Required</h1><p>Please provide a transaction ID in the URL.</p>");
}

echo "<h1>🔍 Payment Verification</h1>";
echo "<p><strong>Transaction ID:</strong> " . htmlspecialchars($transactionId) . "</p>";

// Auto-refresh every 30 seconds if payment is pending
echo "<script>
let autoRefresh = true;
function toggleAutoRefresh() {
    autoRefresh = !autoRefresh;
    document.getElementById('refresh-btn').textContent = autoRefresh ? 'Stop Auto-Refresh' : 'Start Auto-Refresh';
    if (autoRefresh) {
        setTimeout(() => {
            if (autoRefresh) window.location.reload();
        }, 30000);
    }
}

// Start auto-refresh
setTimeout(() => {
    if (autoRefresh && document.getElementById('status').textContent.includes('pending')) {
        window.location.reload();
    }
}, 30000);
</script>";

$result = verifyPayment($transactionId, $apiKey, $productKey);

if ($result['success']) {
    $data = $result['data'];
    $status = $data['status'] ?? 'unknown';
    
    echo "<div id='status'>";
    
    if ($status === 'successful' || $status === 'completed') {
        echo "<div style='background: #d4edda; padding: 20px; border-radius: 8px; color: #155724;'>";
        echo "<h2>✅ Payment Successful!</h2>";
        echo "<p><strong>Status:</strong> " . ucfirst($status) . "</p>";
        echo "<p><strong>Amount:</strong> {$data['amount']} {$data['currency']}</p>";
        echo "<p><strong>Reference:</strong> {$data['reference']}</p>";
        echo "<p><strong>Payer:</strong> {$data['payer']}</p>";
        echo "<p><strong>Date:</strong> {$data['date']} {$data['time']}</p>";
        echo "<p><strong>Method:</strong> {$data['method']}</p>";
        echo "</div>";
        
    } elseif ($status === 'pending') {
        echo "<div style='background: #fff3cd; padding: 20px; border-radius: 8px; color: #856404;'>";
        echo "<h2>⏳ Payment Pending</h2>";
        echo "<p><strong>Status:</strong> Waiting for customer to complete mobile money transaction</p>";
        echo "<p><strong>Amount:</strong> {$data['amount']} {$data['currency']}</p>";
        echo "<p><strong>Reference:</strong> {$data['reference']}</p>";
        echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h4>📱 Customer Instructions:</h4>";
        echo "<p>1. Dial the USSD code on your phone</p>";
        echo "<p>2. Follow the mobile money prompts</p>";
        echo "<p>3. Enter your PIN to confirm payment</p>";
        echo "<p>4. Wait for SMS confirmation</p>";
        echo "</div>";
        echo "<p><em>This page will auto-refresh every 30 seconds...</em></p>";
        echo "</div>";
        
    } elseif ($status === 'failed' || $status === 'cancelled' || $status === 'expired') {
        echo "<div style='background: #f8d7da; padding: 20px; border-radius: 8px; color: #721c24;'>";
        echo "<h2>❌ Payment Failed</h2>";
        echo "<p><strong>Status:</strong> " . ucfirst($status) . "</p>";
        echo "<p><strong>Amount:</strong> {$data['amount']} {$data['currency']}</p>";
        echo "<p><strong>Reference:</strong> {$data['reference']}</p>";
        echo "<div style='background: #fff; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h4>🔄 Possible Reasons:</h4>";
        echo "<ul>";
        echo "<li>Transaction timed out (customer didn't complete within time limit)</li>";
        echo "<li>Insufficient balance in mobile money account</li>";
        echo "<li>Customer cancelled the transaction</li>";
        echo "<li>Mobile money service temporarily unavailable</li>";
        echo "<li>Incorrect PIN entered multiple times</li>";
        echo "</ul>";
        echo "</div>";
        echo "</div>";
        
    } else {
        echo "<div style='background: #e2e3e5; padding: 20px; border-radius: 8px; color: #383d41;'>";
        echo "<h2>❓ Unknown Status</h2>";
        echo "<p><strong>Status:</strong> " . htmlspecialchars($status) . "</p>";
        echo "<p>This is an unexpected status. Please contact support.</p>";
        echo "</div>";
    }
    
    echo "</div>";
    
    // Show raw data for debugging
    echo "<details style='margin-top: 20px;'>";
    echo "<summary>🔧 Raw API Response (for debugging)</summary>";
    echo "<pre style='background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
    echo htmlspecialchars(json_encode($data, JSON_PRETTY_PRINT));
    echo "</pre>";
    echo "</details>";
    
} else {
    echo "<div style='background: #f8d7da; padding: 20px; border-radius: 8px; color: #721c24;'>";
    echo "<h2>❌ Verification Failed</h2>";
    echo "<p><strong>Error:</strong> {$result['error']}</p>";
    echo "<p><strong>HTTP Code:</strong> {$result['http_code']}</p>";
    
    if ($result['http_code'] === 404) {
        echo "<p><strong>Possible cause:</strong> Transaction ID not found or invalid</p>";
    } elseif ($result['http_code'] === 401) {
        echo "<p><strong>Possible cause:</strong> API keys are invalid or not activated</p>";
    } elseif ($result['http_code'] === 0) {
        echo "<p><strong>Possible cause:</strong> Network connection issue</p>";
    }
    
    echo "<details>";
    echo "<summary>Raw Response</summary>";
    echo "<pre>" . htmlspecialchars($result['raw_response']) . "</pre>";
    echo "</details>";
    echo "</div>";
}

echo "<div style='margin-top: 30px; text-align: center;'>";
echo "<button onclick='window.location.reload()' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px;'>🔄 Refresh Now</button>";
echo "<button onclick='toggleAutoRefresh()' id='refresh-btn' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px;'>Stop Auto-Refresh</button>";
echo "<button onclick='window.close()' style='background: #6c757d; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px;'>Close</button>";
echo "</div>";

function verifyPayment($transactionId, $apiKey, $productKey) {
    $requestData = [
        'operation' => 'verify',
        'transaction' => $transactionId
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
    
    if ($httpCode === 200 && isset($result['response']) && $result['response'] === 'success') {
        return [
            'success' => true,
            'data' => $result['data']
        ];
    } else {
        $errorMsg = $result['message'] ?? 'Verification failed';
        return [
            'success' => false,
            'error' => $errorMsg,
            'http_code' => $httpCode,
            'raw_response' => $response
        ];
    }
}
?>

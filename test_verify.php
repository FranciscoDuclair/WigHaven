<?php
// Quick verification test for your transaction
define('NOUPIA_DEVELOPER_KEY', 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1');
define('NOUPIA_SUBSCRIPTION_KEY', 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no');

$transactionId = $_GET['id'] ?? 'PAYCM221020251017548760983664';

echo "<h2>Testing Transaction: $transactionId</h2>";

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
        'operation' => 'verify',
        'transaction' => $transactionId,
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

echo "<h3>Results:</h3>";
echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
echo "<p><strong>cURL Error:</strong> " . ($error ?: 'None') . "</p>";
echo "<p><strong>Raw Response:</strong></p>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

if ($response) {
    $result = json_decode($response, true);
    if ($result) {
        echo "<h3>Parsed Response:</h3>";
        echo "<pre>" . print_r($result, true) . "</pre>";
        
        if (isset($result['data']['status'])) {
            echo "<h3>Payment Status: " . $result['data']['status'] . "</h3>";
        }
    }
}
?>

<p><a href="?id=PAYCM221020251017548760983664">Test Current Transaction</a></p>
<p><a href="?id=PAYCM221020250957435532483861">Test CLI Transaction</a></p>

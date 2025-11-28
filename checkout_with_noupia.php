<?php
session_start();

// Noupia API Configuration
define('NOUPIA_DEVELOPER_KEY', 'IivgIqX1c1YYxUiJ5OVpIgQfvSsHRs2pEGm6mHrG.OzfZTWoC5hXpt_8bpXtj4WZ0pHzA572zF3l1b2Dte5fBrR086M99SPedxSu2.V0PKv34Sq49_J26PC2PwZFxpIql6A9Lu51T0_kvWliQaDA3esMExCkMNtabsXh9r8.GecTqrScCwZP6Lh3.Fn_P7ROL5kiJpDOZNsvlNehqOQ6NQOVxnO_JxB2.0shctL63icxNxFcL8.X4Jz6JA_C8q1');
define('NOUPIA_SUBSCRIPTION_KEY', 'sr_64cMMD_vDbCiDBMJCNGG2AsvKKBYz2l_PU5am0INJSWUijcsSY.PFtmTs1fLoeMqGBzARyAvBA9zPt20_B3bDIHqwcnthXYLt3qPaG1sFXkrUChQNP4t7yKfIT5no');

// Initialize variables
$cart = $_SESSION['cart'] ?? [];
$total = 0;
$orderPlaced = false;
$paymentInitiated = false;
$paymentError = '';
$transactionId = '';
$ussdCode = '';
$channelName = '';

// Calculate total
if (!empty($cart)) {
    foreach ($cart as $item) {
        if (isset($item['product']) && isset($item['quantity'])) {
            $total += $item['product']['price'] * $item['quantity'];
        }
    }
}

/**
 * Generate proper USSD code since Noupia returns generic "*126#"
 */
function generateProperUSSDCode($transactionId, $amount, $phone) {
    // Clean phone to detect operator
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($cleanPhone) === 12 && substr($cleanPhone, 0, 3) === '237') {
        $cleanPhone = substr($cleanPhone, 3);
    }
    
    // Detect operator from phone prefix
    $phonePrefix = substr($cleanPhone, 0, 2);
    $operator = 'MTN'; // Default
    
    if (in_array($phonePrefix, ['67', '68', '69', '65', '66'])) {
        $operator = 'MTN';
    } elseif (in_array($phonePrefix, ['77', '78', '79'])) {
        $operator = 'ORANGE';
    }
    
    // Extract reference from transaction ID (last 8 digits)
    $reference = substr($transactionId, -8);
    
    // Generate proper USSD codes
    switch ($operator) {
        case 'MTN':
            return "*126*1*1*{$amount}*{$reference}#";
        case 'ORANGE':
            return "*144*1*1*{$amount}*{$reference}#";
        default:
            return "*126*1*1*{$amount}*{$reference}#";
    }
}

/**
 * Initiate Noupia Payment - Updated for v2.0 API compliance
 */
function initiateNoupiaPayment($amount, $phone, $reference, $customerName = '', $customerEmail = '') {
    // Validate reference length (2-100 characters as per Noupia requirements)
    if (strlen($reference) < 2 || strlen($reference) > 100) {
        return [
            'success' => false,
            'message' => 'Reference must be 2-100 characters. Current: ' . strlen($reference)
        ];
    }
    
    // Clean phone number - try international format first as per Noupia docs
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    
    // Noupia API v2.0 expects phone in format like 67XXXXXXX (9 digits without country code)
    if (substr($cleanPhone, 0, 3) === '237' && strlen($cleanPhone) === 12) {
        $cleanPhone = substr($cleanPhone, 3); // Remove 237 prefix
    }
    
    $curl = curl_init();
    
    // Calculate amount to send to Noupia for fee absorption
    // Noupia charges 2% fee (minimum 10 XAF) on top of the amount we send
    // To make customer pay exactly $amount, we need to send: $amount - expected_fee
    $noupiaFee = max($amount * 0.02, 10); // 2% or 10 XAF minimum
    $amountToSend = $amount - $noupiaFee;
    
    // Ensure we don't send negative amounts
    if ($amountToSend < 100) {
        $amountToSend = $amount; // For very small amounts, send full amount
    }
    
    // Debug logging
    error_log("FEE ABSORPTION: Customer amount: {$amount} XAF, Expected Noupia fee: {$noupiaFee} XAF, Sending to Noupia: {$amountToSend} XAF");
    
    // Noupia API v2.0 - Only 5 required parameters as per official docs
    $payload = [
        'operation' => 'initiate',
        'reference' => $reference,
        'amount'    => (int)$amountToSend, // Reduced amount to absorb fees
        'phone'     => (int)$cleanPhone, // 9-digit format as per docs
        'method'    => 'mobilemoney'
    ];
    
    // Add optional parameters for better integration
    $payload['country'] = 'CM';
    $payload['currency'] = 'XAF';
    if (!empty($customerName)) {
        $payload['name'] = $customerName;
    }
    if (!empty($customerEmail)) {
        $payload['email'] = $customerEmail;
    }
    
    // NOTE: Webhook URL removed - not required for basic payment flow
    // Noupia payments work without webhooks using manual verification
    
    curl_setopt_array($curl, [
        CURLOPT_URL            => 'https://api.noupia.com/pay',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING       => "",
        CURLOPT_MAXREDIRS      => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST  => "POST",
        CURLOPT_POSTFIELDS     => json_encode($payload),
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
    
    if ($error) {
        return [
            'success' => false,
            'message' => 'Connection error: ' . $error
        ];
    }
    
    $result = json_decode($response, true);
    
    // HTTP 201 means "Created" - this is SUCCESS, not an error
    if (($httpCode === 201 || $httpCode === 200) && $result && $result['response'] === 'success') {
        return [
            'success' => true,
            'transaction_id' => $result['data']['transaction'],
            'ussd_code' => $result['data']['channel_ussd'] ?? '',
            'channel_name' => $result['data']['channel_name'] ?? 'Mobile Money',
            'message' => $result['message']
        ];
    } else {
        return [
            'success' => false,
            'message' => ($result['message'] ?? 'Payment initiation failed') . " (HTTP: $httpCode)"
        ];
    }
}

/**
 * Verify Noupia Payment Status
 */
function verifyNoupiaPayment($transactionId) {
    $curl = curl_init();
    
    curl_setopt_array($curl, [
        CURLOPT_URL            => 'https://api.noupia.com/pay',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING       => "",
        CURLOPT_MAXREDIRS      => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST  => "POST",
        CURLOPT_POSTFIELDS     => json_encode([
            'operation'   => 'verify',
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
    
    if ($error) {
        return ['success' => false, 'message' => 'Connection error: ' . $error];
    }
    
    $result = json_decode($response, true);
    
    if ($httpCode === 200 && $result && $result['response'] === 'success') {
        return [
            'success' => true,
            'status' => $result['data']['status'],
            'amount' => $result['data']['amount'],
            'currency' => $result['data']['currency'],
            'reference' => $result['data']['reference'],
            'payer' => $result['data']['payer'],
            'date' => $result['data']['date'],
            'time' => $result['data']['time']
        ];
    } else {
        return [
            'success' => false,
            'message' => $result['message'] ?? 'Payment verification failed'
        ];
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($cart)) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $country = trim($_POST['country'] ?? 'Cameroon');
    
    // Validate required fields
    if ($name && $email && $phone && $address) {
        // Ensure phone is in correct format for Noupia API
        // Based on official docs, try both 9-digit and full international format
        $originalPhone = $phone;
        if (substr($phone, 0, 3) === '237' && strlen($phone) === 12) {
            // Keep full format first, fallback to 9-digit if needed
            $phone9digit = substr($phone, 3);
        } else if (strlen($phone) === 9) {
            // Add country code for international format
            $phone = '237' . $phone;
            $phone9digit = substr($phone, 3);
        } else {
            $phone9digit = $phone;
        }
        
        if (strlen($phone9digit) === 9) {
            // Generate order reference (must be 2-100 characters for Noupia)
            // Use simpler format that definitely meets validation
            $orderRef = 'WIG' . date('Ymd') . rand(1000, 9999);
            
            // Debug: Log the payment attempt
            error_log("NOUPIA DEBUG: Attempting payment - Amount: $total, Phone: $phone, Ref: $orderRef");
            
            // Initiate payment
            $paymentResult = initiateNoupiaPayment(
                $total,
                $phone,
                $orderRef,
                $name,
                $email
            );
            
            // Debug: Log the result
            error_log("NOUPIA DEBUG: Payment result - " . json_encode($paymentResult));
            
            if ($paymentResult['success']) {
                $transactionId = $paymentResult['transaction_id'];
                $channelName = $paymentResult['channel_name'];
                
                // Generate proper USSD code since Noupia returns generic "*126#"
                $ussdCode = generateProperUSSDCode($transactionId, $total, $phone);
                
                $paymentInitiated = true;
                $orderPlaced = true;
                
                // Store order details in session
                $_SESSION['current_order'] = [
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                    'city' => $city,
                    'country' => $country,
                    'total' => $total,
                    'reference' => $orderRef,
                    'transaction_id' => $transactionId,
                    'items' => $cart
                ];
                
                // Clear cart after successful payment initiation
                $_SESSION['cart'] = [];
            } else {
                $paymentError = $paymentResult['message'];
            }
        } else {
            $paymentError = 'Please enter a valid 9-digit phone number (e.g., 674141603)';
        }
    } else {
        $paymentError = 'Please fill in all required fields.';
    }
}

// Handle payment verification AJAX request
if (isset($_GET['verify']) && isset($_GET['transaction_id'])) {
    $verifyResult = verifyNoupiaPayment($_GET['transaction_id']);
    header('Content-Type: application/json');
    echo json_encode($verifyResult);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Wig Haven</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; color: #333; }
        input, textarea, select { width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 8px; box-sizing: border-box; font-size: 16px; }
        input:focus, textarea:focus { border-color: #007bff; outline: none; }
        button { background: linear-gradient(135deg, #007bff, #0056b3); color: white; padding: 15px 30px; border: none; border-radius: 8px; cursor: pointer; font-size: 18px; font-weight: bold; width: 100%; }
        button:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,123,255,0.3); }
        .success { background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 25px; border-radius: 12px; margin: 20px 0; }
        .error { background: linear-gradient(135deg, #dc3545, #c82333); color: white; padding: 20px; border-radius: 12px; margin: 20px 0; }
        .payment-status { background: linear-gradient(135deg, #ffc107, #e0a800); color: #333; padding: 25px; border-radius: 12px; margin: 20px 0; text-align: center; }
        .cart-item { background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 8px; border-left: 4px solid #007bff; }
        .total { font-size: 24px; font-weight: bold; color: #007bff; text-align: center; padding: 20px; background: #e3f2fd; border-radius: 8px; margin: 20px 0; }
        .ussd-code { font-size: 28px; font-weight: bold; color: #007bff; text-align: center; padding: 15px; background: white; border-radius: 8px; margin: 15px 0; border: 3px dashed #007bff; }
        .spinner { border: 4px solid #f3f3f3; border-top: 4px solid #007bff; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin: 20px auto; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .phone-validation { font-size: 14px; margin-top: 5px; }
        .back-link { display: inline-block; margin: 20px 0; color: #007bff; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <h1 style="text-align: center; color: #333; margin-bottom: 30px;">🛒 Checkout - Wig Haven</h1>
    
    <?php if ($paymentInitiated): ?>
        <div class="payment-status">
            <h2>📱 Payment Initiated Successfully!</h2>
            <p><strong>Transaction ID:</strong> <?php echo htmlspecialchars($transactionId); ?></p>
            <p><strong>Channel:</strong> <?php echo htmlspecialchars($channelName); ?></p>
            
            <?php if ($ussdCode): ?>
                <p><strong>📱 Complete your payment by dialing:</strong></p>
                <div class="ussd-code"><?php echo htmlspecialchars($ussdCode); ?></div>
                <div style="background: #e3f2fd; padding: 15px; border-radius: 8px; margin: 15px 0;">
                    <h4 style="margin: 0 0 10px 0; color: #1976d2;">📋 Step-by-step instructions:</h4>
                    <ol style="margin: 0; padding-left: 20px; color: #333;">
                        <li><strong>Dial <?php echo htmlspecialchars($ussdCode); ?></strong> on your mobile phone</li>
                        <li>Follow the prompts from your mobile money provider</li>
                        <li>Confirm the payment of <strong><?php echo number_format($total); ?> XAF</strong></li>
                        <li>Enter your mobile money PIN when prompted</li>
                        <li>Wait for SMS confirmation</li>
                    </ol>
                    <p style="margin: 10px 0 0 0; font-size: 14px; color: #666;">
                        <strong>⚠️ Important:</strong> Keep this page open - we'll automatically detect when your payment is complete!
                    </p>
                </div>
            <?php else: ?>
                <div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #ffc107;">
                    <h4 style="margin: 0 0 10px 0; color: #856404;">📱 Payment Instructions</h4>
                    <p style="margin: 0 0 10px 0;">You should receive an SMS shortly with payment instructions.</p>
                    <p style="margin: 0; font-weight: bold;">Amount to pay: <?php echo number_format($total); ?> XAF</p>
                    <p style="margin: 10px 0 0 0; font-size: 14px; color: #856404;">
                        If you don't receive SMS within 2 minutes, try dialing <strong>*126#</strong> (MTN) or <strong>*144#</strong> (Orange)
                    </p>
                </div>
            <?php endif; ?>
            
            <div id="payment-status-check">
                <div class="spinner"></div>
                <p>Checking payment status...</p>
                <button onclick="checkPaymentStatus()" style="background: #007bff; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; margin-top: 10px;">Check Now</button>
                <br><small>Or open browser console (F12) to see debug info</small>
            </div>
        </div>
        
        <script>
        // Auto-check payment status - Enhanced for better mobile money integration
        const transactionId = '<?php echo htmlspecialchars($transactionId); ?>';
        let checkCount = 0;
        const maxChecks = 120; // Check for 20 minutes (every 10 seconds) - mobile money can be slow
        let consecutiveFailures = 0;
        
        function checkPaymentStatus() {
            if (checkCount >= maxChecks) {
                document.getElementById('payment-status-check').innerHTML = `
                    <div style="background: #ffc107; color: #333; padding: 15px; border-radius: 8px;">
                        <h3>⏰ Payment Still Pending</h3>
                        <p><strong>Don't worry!</strong> Mobile money payments can take up to 30 minutes to process.</p>
                        <p>If you've already completed the USSD transaction, your payment will be processed automatically.</p>
                        <div style="margin: 15px 0; padding: 10px; background: #e3f2fd; border-radius: 5px;">
                            <strong>💡 Tip:</strong> Check your phone for SMS confirmation from your mobile money provider.
                        </div>
                        <button onclick="location.reload()" style="background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">Check Status Again</button>
                        <button onclick="window.location.href='index.php'" style="background: #6c757d; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin-left: 10px;">Continue Shopping</button>
                    </div>
                `;
                return;
            }
            
            console.log('Checking payment status for transaction:', transactionId);
            
            fetch('?verify=1&transaction_id=' + encodeURIComponent(transactionId))
                .then(response => {
                    console.log('Response status:', response.status);
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Payment verification response:', data);
                    checkCount++;
                    consecutiveFailures = 0; // Reset failure count on successful response
                    
                    if (data.success && (data.status === 'successful' || data.status === 'completed')) {
                        document.getElementById('payment-status-check').innerHTML = `
                            <div style="background: #28a745; color: white; padding: 20px; border-radius: 8px;">
                                <h3>✅ Payment Successful!</h3>
                                <p><strong>Amount Paid:</strong> ${data.amount || '<?php echo $total; ?>'} ${data.currency || 'XAF'}</p>
                                <p><strong>Reference:</strong> ${data.reference || '<?php echo $orderRef; ?>'}</p>
                                <p><strong>Date:</strong> ${data.date || new Date().toLocaleDateString()} ${data.time || new Date().toLocaleTimeString()}</p>
                                <p>🎉 Thank you for your purchase! Your order is confirmed and will be processed shortly.</p>
                                <div style="margin-top: 15px; padding: 10px; background: rgba(255,255,255,0.2); border-radius: 5px;">
                                    <strong>📧 Confirmation:</strong> You should receive an email confirmation shortly.
                                </div>
                            </div>
                        `;
                        
                        // Redirect to success page after 5 seconds
                        setTimeout(() => {
                            window.location.href = 'index.php?success=1&order=' + encodeURIComponent('<?php echo $orderRef; ?>');
                        }, 5000);
                        
                    } else if (data.success && (data.status === 'failed' || data.status === 'cancelled' || data.status === 'expired')) {
                        document.getElementById('payment-status-check').innerHTML = `
                            <div style="background: #dc3545; color: white; padding: 20px; border-radius: 8px;">
                                <h3>❌ Payment Failed or Expired</h3>
                                <p>The mobile money transaction was not completed successfully.</p>
                                <div style="margin: 15px 0; padding: 15px; background: rgba(255,255,255,0.1); border-radius: 5px;">
                                    <h4>🔄 To retry payment:</h4>
                                    <p><strong>1.</strong> Dial <strong><?php echo htmlspecialchars($ussdCode ?: '*126#'); ?></strong> on your phone</p>
                                    <p><strong>2.</strong> Follow the prompts to pay <strong><?php echo number_format($total); ?> XAF</strong></p>
                                    <p><strong>3.</strong> Ensure you have sufficient balance</p>
                                    <p><strong>4.</strong> Complete the transaction within the time limit</p>
                                </div>
                                <button onclick="location.reload()" style="background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">Try Again</button>
                                <button onclick="window.location.href='cart.php'" style="background: #6c757d; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin-left: 10px;">Back to Cart</button>
                            </div>
                        `;
                    } else {
                        // Still pending, continue checking with progressive delays
                        const delay = Math.min(10000 + (checkCount * 1000), 30000); // Increase delay up to 30 seconds
                        setTimeout(checkPaymentStatus, delay);
                        
                        // Update status message
                        if (checkCount % 6 === 0) { // Every minute
                            document.querySelector('#payment-status-check p').textContent = 
                                `Still checking... (${Math.floor(checkCount/6)} minute${Math.floor(checkCount/6) !== 1 ? 's' : ''} elapsed)`;
                        }
                    }
                })
                .catch(error => {
                    console.error('Error checking payment status:', error);
                    consecutiveFailures++;
                    
                    // If too many consecutive failures, show error message
                    if (consecutiveFailures >= 5) {
                        document.getElementById('payment-status-check').innerHTML = `
                            <div style="background: #ffc107; color: #333; padding: 15px; border-radius: 8px;">
                                <h3>⚠️ Connection Issues</h3>
                                <p>We're having trouble checking your payment status due to network issues.</p>
                                <p><strong>Don't worry:</strong> If you completed the mobile money transaction, your payment will still be processed.</p>
                                <div style="margin: 15px 0; padding: 10px; background: #e3f2fd; border-radius: 5px;">
                                    <strong>💡 What to do:</strong><br>
                                    • Check your phone for SMS confirmation<br>
                                    • Wait a few minutes and refresh this page<br>
                                    • Contact support if payment was deducted but order not confirmed
                                </div>
                                <button onclick="location.reload()" style="background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">Refresh Page</button>
                                <button onclick="checkPaymentStatus(); consecutiveFailures=0;" style="background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin-left: 10px;">Try Again</button>
                            </div>
                        `;
                        return;
                    }
                    
                    // Retry with exponential backoff
                    const retryDelay = Math.min(5000 * Math.pow(2, consecutiveFailures), 30000);
                    setTimeout(checkPaymentStatus, retryDelay);
                });
        }
        
        // Start checking after 5 seconds
        setTimeout(checkPaymentStatus, 5000);
        </script>
    
    <?php elseif ($orderPlaced): ?>
        <div class="success">
            <h2>✅ Order Placed Successfully!</h2>
            <p>Your order has been placed and is being processed.</p>
            <a href="index.php" style="color: white; text-decoration: underline;">← Continue Shopping</a>
        </div>
    
    <?php elseif (empty($cart)): ?>
        <div class="container">
            <p style="text-align: center; font-size: 18px;">Your cart is empty.</p>
            <p style="text-align: center;"><a href="products.php" class="back-link">Continue shopping →</a></p>
        </div>
    
    <?php else: ?>
        
        <?php if ($paymentError): ?>
            <div class="error">
                <strong>❌ Error:</strong> <?php echo htmlspecialchars($paymentError); ?>
            </div>
        <?php endif; ?>
        
        <div class="container">
            <h2>📦 Order Summary</h2>
            <?php foreach ($cart as $item): ?>
                <div class="cart-item">
                    <strong><?php echo htmlspecialchars($item['product']['name']); ?></strong><br>
                    <small>Quantity: <?php echo $item['quantity']; ?> × <?php echo number_format($item['product']['price']); ?> XAF = <?php echo number_format($item['product']['price'] * $item['quantity']); ?> XAF</small>
                </div>
            <?php endforeach; ?>
            
            <div class="total">
                Total: <?php echo number_format($total); ?> XAF
            </div>
        </div>
        
        <div class="container">
            <h2>📋 Customer Information</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="phone">Mobile Money Phone Number *</label>
                    <input type="tel" id="phone" name="phone" placeholder="674141603" required maxlength="12" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    <div id="phone-validation" class="phone-validation"></div>
                </div>
                
                <div class="form-group">
                    <label for="address">Delivery Address *</label>
                    <textarea id="address" name="address" rows="3" required placeholder="Your complete delivery address"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="city">City *</label>
                    <input type="text" id="city" name="city" required value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="country">Country *</label>
                    <input type="text" id="country" name="country" value="Cameroon" required>
                </div>
                
                <button type="submit">📱 Pay with Mobile Money (<?php echo number_format($total); ?> XAF)</button>
            </form>
        </div>
    
    <?php endif; ?>
    
    <div style="text-align: center; margin-top: 30px;">
        <a href="cart.php" class="back-link">← Back to Cart</a> | 
        <a href="products.php" class="back-link">Continue Shopping</a>
    </div>
    
    <script>
    // Phone number validation
    document.getElementById('phone').addEventListener('input', function(e) {
        let phone = e.target.value.replace(/[^0-9]/g, '');
        let validation = document.getElementById('phone-validation');
        
        if (phone.length > 12) {
            phone = phone.substring(0, 12);
            e.target.value = phone;
        }
        
        if (phone.length === 0) {
            validation.innerHTML = '';
        } else if (phone.length === 9) {
            let prefix = phone.substring(0, 2);
            if (['67', '68', '69', '65', '66'].includes(prefix)) {
                validation.innerHTML = '<span style="color: #28a745;">✅ Valid MTN number</span>';
            } else if (['77', '78', '79'].includes(prefix)) {
                validation.innerHTML = '<span style="color: #28a745;">✅ Valid Orange number</span>';
            } else {
                validation.innerHTML = '<span style="color: #dc3545;">❌ Invalid prefix. Use MTN (67x, 68x, 69x) or Orange (77x, 78x, 79x)</span>';
            }
        } else if (phone.length === 12 && phone.startsWith('237')) {
            let localNumber = phone.substring(3);
            let prefix = localNumber.substring(0, 2);
            if (['67', '68', '69', '65', '66', '77', '78', '79'].includes(prefix)) {
                validation.innerHTML = '<span style="color: #28a745;">✅ Valid number with country code</span>';
            } else {
                validation.innerHTML = '<span style="color: #dc3545;">❌ Invalid number</span>';
            }
        } else {
            validation.innerHTML = '<span style="color: #ffc107;">⚠️ Enter 9 digits (e.g., 674141603) or 12 with country code (237674141603)</span>';
        }
    });
    
    // Only allow digits
    document.getElementById('phone').addEventListener('keypress', function(e) {
        if (!/[0-9]/.test(e.key) && !['Backspace', 'Delete', 'Tab', 'Enter'].includes(e.key)) {
            e.preventDefault();
        }
    });
    </script>
</body>
</html>

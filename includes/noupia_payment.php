<?php
/**
 * Noupia Pay Integration for Wig Haven
 * Handles mobile money payments across CEMAC countries with fee management
 */

require_once __DIR__ . '/env_loader.php';

class NoupiaPayment {
    private $developerKey;
    private $subscriptionKey;
    private $baseUrl;
    private $webhookSecret;
    private $feePercentage;
    private $minimumFee;
    private $defaultCurrency;
    private $db;
    private $config;
    
    public function __construct() {
        // Load payment configuration
        $this->config = require __DIR__ . '/../config/payments.php';
        $noupiaConfig = $this->config['noupia'];
        
        $this->developerKey = $noupiaConfig['api_key'];
        $this->subscriptionKey = $noupiaConfig['product_key'];
        $this->baseUrl = $noupiaConfig['base_url'];
        $this->webhookSecret = $noupiaConfig['webhook_secret'];
        $this->feePercentage = $noupiaConfig['fee_percentage'];
        $this->minimumFee = $noupiaConfig['minimum_fee'];
        $this->defaultCurrency = $noupiaConfig['default_currency'];
        
        // Debug: Log API keys (first 10 characters only for security)
        error_log("Noupia Developer Key: " . substr($this->developerKey, 0, 10) . "...");
        error_log("Noupia Subscription Key: " . substr($this->subscriptionKey, 0, 10) . "...");
        error_log("Noupia Base URL: " . $this->baseUrl);
        error_log("Fee Configuration: " . $this->feePercentage . "% (min: " . $this->minimumFee . " XAF)");
        
        require_once __DIR__ . '/../database/database_auto.php';
        $this->db = Database::getInstance();
    }
    
    /**
     * Check if we're in demo mode
     */
    private function isDemoMode() {
        return $this->config['noupia']['demo_mode'] || $this->baseUrl === 'LOCAL_DEMO';
    }
    
    /**
     * Calculate net amount after deducting fees (backend fee absorption)
     * 
     * @param int $customerAmount The amount the customer will pay
     * @return array [net_amount, fee_amount, customer_amount]
     */
    public function calculateNetAmount($customerAmount) {
        $fee = max($customerAmount * $this->feePercentage / 100, $this->minimumFee);
        $netAmount = $customerAmount - $fee;
        
        return [
            'net_amount' => round($netAmount),
            'fee_amount' => round($fee),
            'customer_amount' => $customerAmount,
            'fee_percentage' => $this->feePercentage
        ];
    }
    
    /**
     * Get available payment methods
     * 
     * @param string $countryCode Country code (default: CM)
     * @return array Available payment methods
     */
    public function getAvailableMethods($countryCode = 'CM') {
        $methods = $this->config['noupia']['methods'];
        $result = [];
        
        foreach ($methods as $code => $name) {
            $result[] = [
                'code' => $code,
                'name' => $name,
                'country' => $countryCode
            ];
        }
        
        return $result;
    }
    
    /**
     * Initiate a payment request using official Noupia API
     */
    public function initiatePayment($amount, $phone, $operator, $orderId, $description = '') {
        // Create a shorter reference that meets Noupia's 2-100 character requirement
        $reference = 'WH' . $orderId . substr(time(), -6); // e.g., WH1234567890
        
        // Ensure reference is within limits (2-100 characters)
        if (strlen($reference) < 2) {
            $reference = 'WH' . str_pad($orderId, 2, '0', STR_PAD_LEFT);
        }
        if (strlen($reference) > 100) {
            $reference = substr($reference, 0, 100);
        }
        
        // Clean and validate phone number
        $cleanPhone = str_replace(['+', ' ', '-', '(', ')'], '', $phone);
        $cleanPhone = preg_replace('/[^0-9]/', '', $cleanPhone); // Keep only digits
        
        // Remove country code for Noupia (they expect local format)
        // Based on official docs: phone should be like 671234567 (without country code)
        if (substr($cleanPhone, 0, 3) === '237' && strlen($cleanPhone) === 12) {
            $cleanPhone = substr($cleanPhone, 3); // Remove 237 prefix for Cameroon
        } elseif (substr($cleanPhone, 0, 3) === '241' && strlen($cleanPhone) === 12) {
            $cleanPhone = substr($cleanPhone, 3); // Remove 241 prefix for Gabon
        } elseif (substr($cleanPhone, 0, 3) === '240' && strlen($cleanPhone) === 12) {
            $cleanPhone = substr($cleanPhone, 3); // Remove 240 prefix for Equatorial Guinea
        } elseif (substr($cleanPhone, 0, 3) === '242' && strlen($cleanPhone) === 12) {
            $cleanPhone = substr($cleanPhone, 3); // Remove 242 prefix for Congo
        } elseif (substr($cleanPhone, 0, 3) === '235' && strlen($cleanPhone) === 12) {
            $cleanPhone = substr($cleanPhone, 3); // Remove 235 prefix for Chad
        } elseif (substr($cleanPhone, 0, 3) === '236' && strlen($cleanPhone) === 12) {
            $cleanPhone = substr($cleanPhone, 3); // Remove 236 prefix for CAR
        }
        
        // Validate parameters
        if (empty($reference) || strlen($reference) < 2 || strlen($reference) > 100) {
            return [
                'success' => false,
                'message' => 'Invalid reference format'
            ];
        }
        
        // Validate phone number format (should be exactly 9 digits after removing country code)
        if (empty($cleanPhone) || strlen($cleanPhone) !== 9) {
            return [
                'success' => false,
                'message' => 'Invalid phone number format. Expected 9 digits (e.g., 674141603), got: ' . $cleanPhone
            ];
        }
        
        // Validate that phone starts with valid Cameroon mobile prefixes
        $validPrefixes = ['67', '68', '69', '65', '66', '77', '78', '79']; // MTN and Orange prefixes
        $phonePrefix = substr($cleanPhone, 0, 2);
        if (!in_array($phonePrefix, $validPrefixes)) {
            return [
                'success' => false,
                'message' => 'Invalid mobile number. Must be MTN (67x, 68x, 69x, 65x, 66x) or Orange (77x, 78x, 79x)'
            ];
        }
        
        // Check if API keys are configured
        if (empty($this->developerKey) || empty($this->subscriptionKey)) {
            return [
                'success' => false,
                'message' => 'Payment gateway not configured. Please contact support.'
            ];
        }
        
        // NEW APPROACH: Send full customer amount to Noupia, absorb their fee on backend
        // Customer pays exactly what they ordered, we absorb all processing fees
        error_log("Fee Absorption: Customer pays exactly {$amount} XAF, we absorb Noupia's processing fees");
        
        // Detect country from original phone number (before removing country code)
        $originalPhone = str_replace(['+', ' ', '-', '(', ')'], '', $phone);
        $originalPhone = preg_replace('/[^0-9]/', '', $originalPhone);
        
        $country = 'CM'; // Default to Cameroon
        if (substr($originalPhone, 0, 3) === '237') {
            $country = 'CM'; // Cameroon
        } elseif (substr($originalPhone, 0, 3) === '241') {
            $country = 'GA'; // Gabon
        } elseif (substr($originalPhone, 0, 3) === '240') {
            $country = 'GQ'; // Equatorial Guinea
        } elseif (substr($originalPhone, 0, 3) === '242') {
            $country = 'CG'; // Republic of Congo
        } elseif (substr($originalPhone, 0, 3) === '235') {
            $country = 'TD'; // Chad
        } elseif (substr($originalPhone, 0, 3) === '236') {
            $country = 'CF'; // Central African Republic
        }
        
        // Prepare API request data following the official Noupia documentation v2.0 exactly
        // Send the FULL customer amount - we'll absorb Noupia's fees on our end
        $requestData = [
            'operation' => 'initiate',
            'reference' => $reference,
            'amount' => (int)$amount, // Send full customer amount
            'phone' => (int)$cleanPhone,
            'method' => 'mobilemoney'
        ];
        
        // Add optional parameters
        if (!empty($country)) {
            $requestData['country'] = $country;
        }
        if (!empty($this->defaultCurrency)) {
            $requestData['currency'] = $this->defaultCurrency;
        }
        $requestData['email'] = 'customer@wighaven.com';
        $requestData['name'] = 'Wig Haven Customer';
        
        // Debug logging for request
        error_log("Noupia Payment Request: " . json_encode($requestData));
        error_log("Demo Mode Status: " . ($this->isDemoMode() ? 'true' : 'false'));
        error_log("Clean Phone Number: " . $cleanPhone);
        error_log("Original Phone: " . $phone);
        
        // Handle demo mode for local testing
        if ($this->isDemoMode()) {
            $response = $this->simulateDemoPayment(['reference' => $reference]);
            error_log("Demo Payment Response: " . json_encode($response));
        } else {
            error_log("Making live API call to Noupia...");
            $response = $this->makeNoupiaApiCall($requestData);
            error_log("Live API Response: " . json_encode($response));
            error_log("Response Type: " . gettype($response));
            error_log("Response Empty Check: " . (empty($response) ? 'EMPTY' : 'NOT EMPTY'));
        }
        
        // Debug logging
        error_log("Final Noupia Payment Response: " . json_encode($response));
        
        // Handle successful response
        // Handle successful response (HTTP 200 or 201)
        if ($response && isset($response['response']) && $response['response'] === 'success') {
            $transactionId = $response['data']['transaction'] ?? $reference;
            $ussdCode = $response['data']['channel_ussd'] ?? '*126#';
            $channelName = $response['data']['channel_name'] ?? 'Mobile Money';
            $actualAmount = $response['data']['amount'] ?? $amount;
            $noupiaFee = $response['data']['fee'] ?? 0;
            
            // Store payment record
            try {
                $this->storePaymentRecord($orderId, $reference, $amount, $phone, $operator, $response, $transactionId);
            } catch (Exception $e) {
                error_log("Failed to store payment record: " . $e->getMessage());
                // Continue anyway, as the payment was initiated successfully
            }
            
            // With fee absorption: Customer pays exactly their order amount
            // We absorb any processing fees from Noupia
            $customerPaysAmount = $amount; // Customer pays exactly what they ordered
            $weReceiveAmount = $actualAmount; // We receive this from Noupia (after their fees)
            $totalFeesAbsorbed = $amount - $weReceiveAmount; // Total fees we absorb
            
            return [
                'success' => true,
                'reference' => $reference,
                'transaction_id' => $transactionId,
                'ussd_code' => $ussdCode,
                'channel_name' => $channelName,
                'customer_amount' => $customerPaysAmount, // What customer actually pays
                'merchant_receives' => $weReceiveAmount, // What we receive after fees
                'fees_absorbed' => $totalFeesAbsorbed, // Total fees we absorb
                'noupia_fee' => $noupiaFee, // Noupia's processing fee
                'original_amount' => $amount, // Original order amount
                'message' => "Payment initiated successfully. Customer pays exactly {$customerPaysAmount} XAF (we absorb {$totalFeesAbsorbed} XAF in processing fees)."
            ];
        }
        
        // Handle demo mode success
        if ($response && isset($response['demo_mode']) && $response['demo_mode'] === true) {
            try {
                $this->storePaymentRecord($orderId, $reference, $amount, $phone, $operator, $response, $reference);
            } catch (Exception $e) {
                error_log("Failed to store demo payment record: " . $e->getMessage());
            }
            
            return [
                'success' => true,
                'reference' => $reference,
                'transaction_id' => $reference,
                'ussd_code' => '*126#',
                'channel_name' => 'Demo Mobile Money',
                'message' => 'Demo payment initiated successfully'
            ];
        }
        
        // More detailed error handling
        $errorMessage = 'Payment initiation failed';
        
        if (isset($response['message'])) {
            $errorMessage = $response['message'];
        } elseif (isset($response['error'])) {
            $errorMessage = $response['error'];
        } elseif (isset($response['response']) && $response['response'] === 'error') {
            $errorMessage = $response['message'] ?? 'API returned error response';
            if (isset($response['code'])) {
                $errorMessage .= ' (Code: ' . $response['code'] . ')';
            }
        } elseif (is_string($response)) {
            // Handle raw string responses like "ERROR_UNKNOWN_OPERATOR"
            $errorMessage = 'API Error: ' . $response;
        } elseif (is_array($response)) {
            $errorMessage = 'API Error: ' . json_encode($response);
        } elseif (empty($response)) {
            $errorMessage = 'No response from payment gateway - Check network connection';
        } else {
            $errorMessage = 'Unexpected response format: ' . var_export($response, true);
        }
        
        // Log the full error for debugging
        error_log("Noupia Payment Error: " . $errorMessage);
        error_log("Full Response: " . json_encode($response));
        
        return [
            'success' => false,
            'message' => $errorMessage,
            'error' => $response
        ];
    }
    
    /**
     * Simulate demo payment for local testing
     */
    private function simulateDemoPayment($paymentData) {
        // Simulate successful payment initiation
        return [
            'response' => 'success',
            'data' => [
                'transaction' => $paymentData['reference'],
                'channel_ussd' => '*126#',
                'channel_name' => 'Demo Mobile Money'
            ],
            'reference' => $paymentData['reference'],
            'payment_url' => 'https://demo.noupia.pay/payment/' . $paymentData['reference'],
            'transaction_id' => $paymentData['reference'],
            'message' => 'Demo payment initiated successfully',
            'demo_mode' => true
        ];
    }
    
    /**
     * Simulate demo payment status for local testing
     */
    private function simulateDemoStatus($reference) {
        // Simulate completed payment after 30 seconds
        $createdTime = substr($reference, strrpos($reference, '_') + 1);
        $elapsed = time() - (int)$createdTime;
        
        if ($elapsed > 30) {
            return [
                'status' => 'completed',
                'reference' => $reference,
                'message' => 'Demo payment completed successfully',
                'demo_mode' => true
            ];
        } else {
            return [
                'status' => 'pending',
                'reference' => $reference,
                'message' => 'Demo payment pending (will complete in ' . (30 - $elapsed) . ' seconds)',
                'demo_mode' => true
            ];
        }
    }
    
    /**
     * Check payment status using official Noupia API
     */
    public function checkPaymentStatus($transactionId) {
        // Handle demo mode for local testing
        if ($this->isDemoMode()) {
            $response = $this->simulateDemoStatus($transactionId);
        } else {
            $response = $this->makeNoupiaApiCall([
                'operation' => 'verify',
                'transaction' => $transactionId
            ]);
        }
        
        if ($response && isset($response['response']) && $response['response'] === 'success') {
            $status = $response['data']['status'] ?? 'pending';
            
            // Update payment record
            $this->updatePaymentStatusByTransaction($transactionId, $status, $response);
            
            return [
                'success' => true,
                'status' => $status,
                'data' => $response['data']
            ];
        }
        
        return [
            'success' => false,
            'message' => $response['message'] ?? 'Failed to check payment status'
        ];
    }
    
    /**
     * Generate USSD codes for different operators and countries
     */
    private function generateUSSDCode($operator, $amount, $reference) {
        $codes = [
            'MTN_CM' => "*126*1*1*{$amount}*{$reference}#",
            'ORANGE_CM' => "*144*1*1*{$amount}*{$reference}#",
            'MTN_GA' => "*126*2*1*{$amount}*{$reference}#",
            'AIRTEL_GA' => "*140*1*{$amount}*{$reference}#",
            'MTN_TD' => "*126*3*1*{$amount}*{$reference}#",
            'AIRTEL_TD' => "*140*2*{$amount}*{$reference}#",
            'MTN_CF' => "*126*4*1*{$amount}*{$reference}#",
            'ORANGE_CF' => "*144*2*1*{$amount}*{$reference}#",
            'MTN_CG' => "*126*5*1*{$amount}*{$reference}#",
            'AIRTEL_CG' => "*140*3*{$amount}*{$reference}#",
            'MTN_GQ' => "*126*6*1*{$amount}*{$reference}#"
        ];
        
        return $codes[$operator] ?? "*126*1*{$amount}*{$reference}#";
    }
    
    /**
     * Get supported operators by country
     */
    public function getSupportedOperators() {
        return [
            'CM' => [
                'MTN_CM' => 'MTN Mobile Money',
                'ORANGE_CM' => 'Orange Money'
            ],
            'GA' => [
                'MTN_GA' => 'MTN Mobile Money',
                'AIRTEL_GA' => 'Airtel Money'
            ],
            'TD' => [
                'MTN_TD' => 'MTN Mobile Money',
                'AIRTEL_TD' => 'Airtel Money'
            ],
            'CF' => [
                'MTN_CF' => 'MTN Mobile Money',
                'ORANGE_CF' => 'Orange Money'
            ],
            'CG' => [
                'MTN_CG' => 'MTN Mobile Money',
                'AIRTEL_CG' => 'Airtel Money'
            ],
            'GQ' => [
                'MTN_GQ' => 'MTN Mobile Money'
            ]
        ];
    }
    
    /**
     * Make API call to Noupia using official API structure
     */
    private function makeNoupiaApiCall($data) {
        $url = $this->baseUrl . '/pay';
        
        $headers = [
            'Accept: */*',
            'Content-Type: application/json',
            'Noupia-API-Signature: np-live',
            'Noupia-API-Key: ' . $this->developerKey,
            'Noupia-Product-Key: ' . $this->subscriptionKey
        ];
        
        // Debug: Log headers being sent (mask sensitive data)
        $maskedHeaders = array_map(function($header) {
            if (strpos($header, 'Noupia-API-Key:') !== false || strpos($header, 'Noupia-Product-Key:') !== false) {
                return substr($header, 0, strpos($header, ':') + 12) . '...';
            }
            return $header;
        }, $headers);
        error_log("Noupia API Headers: " . json_encode($maskedHeaders));
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => false, // Disable SSL verification for testing
            CURLOPT_SSL_VERIFYHOST => 0,     // Disable SSL host verification for testing
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_VERBOSE => true,
            CURLOPT_USERAGENT => 'WigHaven/1.0 (PHP cURL)'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $curlInfo = curl_getinfo($ch);
        curl_close($ch);
        
        // Log request details for debugging
        error_log("Noupia API Request URL: " . $url);
        error_log("Noupia API Request Data: " . json_encode($data));
        error_log("Noupia API HTTP Code: " . $httpCode);
        error_log("Noupia API Raw Response: " . ($response === false ? 'FALSE' : ($response === '' ? 'EMPTY STRING' : $response)));
        error_log("Noupia API Response Length: " . strlen($response));
        error_log("Noupia API cURL Info: " . json_encode($curlInfo));
        
        if ($error) {
            error_log("Noupia API cURL Error: " . $error);
            return ['error' => 'Connection error: ' . $error, 'response' => 'error'];
        }
        
        // HTTP 201 is success for Noupia API (Created)
        if ($httpCode >= 400) {
            error_log("Noupia API HTTP Error: " . $httpCode . " - " . $response);
            return ['error' => 'HTTP Error ' . $httpCode, 'response' => 'error', 'http_code' => $httpCode];
        }
        
        // Log successful HTTP codes
        if ($httpCode === 200 || $httpCode === 201) {
            error_log("Noupia API Success: HTTP " . $httpCode);
        }
        
        // Check for empty response
        if (empty($response) || $response === false) {
            error_log("Noupia API returned empty response");
            return ['error' => 'Empty response from API', 'response' => 'empty'];
        }
        
        $decodedResponse = json_decode($response, true);
        
        // Debug: Check if JSON decoding worked
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Noupia API JSON Decode Error: " . json_last_error_msg());
            error_log("Raw response was: " . $response);
            
            // If JSON decoding failed, return the raw response as an error
            return [
                'response' => 'error',
                'message' => trim($response),
                'error' => 'JSON_DECODE_ERROR'
            ];
        }
        
        // Debug: Log the decoded response
        error_log("Noupia API Decoded Response: " . json_encode($decodedResponse));
        
        return $decodedResponse;
    }

    /**
     * Legacy API call method (kept for compatibility)
     */
    private function makeApiCall($endpoint, $data = null, $method = 'GET') {
        $url = $this->baseUrl . $endpoint;
        
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->openApiKey,
            'X-Developer-Key: ' . $this->developerKey,
            'X-Mobile-Money-Key: ' . $this->mobileMoneyKey
        ];
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ]);
        
        if ($method === 'POST' && $data) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            error_log("Noupia API Error: " . $error);
            return ['error' => 'Connection error: ' . $error];
        }
        
        if ($httpCode >= 400) {
            error_log("Noupia API HTTP Error: " . $httpCode . " - " . $response);
            return ['error' => 'HTTP Error ' . $httpCode, 'response' => $response];
        }
        
        return json_decode($response, true);
    }
    
    /**
     * Store payment record in database
     */
    private function storePaymentRecord($orderId, $reference, $amount, $phone, $operator, $response, $transactionId) {
        // Check if order exists before creating foreign key reference
        $orderExists = $this->db->fetchOne("SELECT id FROM orders WHERE id = ?", [$orderId]);
        
        $sql = "INSERT INTO noupia_payments (order_id, noupia_reference, external_reference, amount, phone, operator, response_data, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', datetime('now'))";
        
        $responseData = json_encode($response);
        
        $result = $this->db->execute($sql, [
            $orderExists ? $orderId : null, // Only set order_id if order exists
            $reference,
            $transactionId,
            $amount,
            $phone,
            $operator,
            $responseData
        ]);
        
        if ($result && $orderExists) {
            // Update order with payment reference
            $this->db->execute(
                "UPDATE orders SET noupia_reference = ? WHERE id = ?",
                [$reference, $orderId]
            );
        }
        
        return $result;
    }
    
    /**
     * Update payment status by reference
     */
    private function updatePaymentStatus($reference, $status, $response) {
        $sql = "UPDATE noupia_payments SET status = ?, response_data = ?, updated_at = datetime('now') WHERE noupia_reference = ?";
        $this->db->execute($sql, [$status, json_encode($response), $reference]);
        
        // Update order status
        if ($status === 'successful' || $status === 'completed' || $status === 'success') {
            $this->db->execute(
                "UPDATE orders SET payment_status = 'completed', status = 'confirmed' WHERE noupia_reference = ?",
                [$reference]
            );
        } elseif ($status === 'failed' || $status === 'cancelled') {
            $this->db->execute(
                "UPDATE orders SET payment_status = 'failed', status = 'cancelled' WHERE noupia_reference = ?",
                [$reference]
            );
        }
    }
    
    /**
     * Update payment status by transaction ID
     */
    private function updatePaymentStatusByTransaction($transactionId, $status, $response) {
        $sql = "UPDATE noupia_payments SET status = ?, response_data = ?, updated_at = datetime('now') WHERE external_reference = ?";
        $this->db->execute($sql, [$status, json_encode($response), $transactionId]);
        
        // Update order status via payment record
        if ($status === 'successful' || $status === 'completed' || $status === 'success') {
            $this->db->execute(
                "UPDATE orders SET payment_status = 'completed', status = 'confirmed' 
                 WHERE id IN (SELECT order_id FROM noupia_payments WHERE external_reference = ?)",
                [$transactionId]
            );
        } elseif ($status === 'failed' || $status === 'cancelled') {
            $this->db->execute(
                "UPDATE orders SET payment_status = 'failed', status = 'cancelled' 
                 WHERE id IN (SELECT order_id FROM noupia_payments WHERE external_reference = ?)",
                [$transactionId]
            );
        }
    }
    
    /**
     * Get webhook URL
     */
    private function getWebhookUrl() {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'wigshaven01.great-site.net';
        return $protocol . '://' . $host . '/webhook_noupia.php';
    }
    
    /**
     * Get return URL
     */
    private function getReturnUrl($orderId) {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'wigshaven01.great-site.net';
        return $protocol . '://' . $host . '/order_confirmation.php?order=' . $orderId;
    }
    
    /**
     * Verify webhook signature
     */
    public function verifyWebhookSignature($payload, $signature) {
        $expectedSignature = hash_hmac('sha256', $payload, $this->webhookEmail);
        return hash_equals($expectedSignature, $signature);
    }
    
    /**
     * Process webhook notification
     */
    public function processWebhook($payload) {
        $data = json_decode($payload, true);
        
        if (!$data || !isset($data['reference'])) {
            return false;
        }
        
        $reference = $data['reference'];
        $status = $data['status'] ?? 'unknown';
        
        $this->updatePaymentStatus($reference, $status, $data);
        
        return true;
    }
}
?>

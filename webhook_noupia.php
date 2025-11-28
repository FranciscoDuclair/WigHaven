<?php
/**
 * Enhanced Noupia Pay Webhook Handler
 * Processes payment notifications from Noupia with comprehensive event handling
 */

require_once __DIR__ . '/includes/noupia_payment.php';
require_once __DIR__ . '/data/orders_db.php';

// Set content type
header('Content-Type: application/json');

// Log webhook received
error_log("Noupia webhook received at " . date('Y-m-d H:i:s'));

class NoupiaWebhookHandler {
    private $noupia;
    private $orderRepo;
    
    public function __construct() {
        $this->noupia = new NoupiaPayment();
        $this->orderRepo = orderRepo();
    }
    
    public function handle() {
        try {
            // Get the raw POST data
            $payload = file_get_contents('php://input');
            
            if (empty($payload)) {
                $this->respondError(400, 'Empty payload');
                return;
            }
            
            // Log the payload for debugging
            error_log("Noupia webhook payload: " . $payload);
            
            // Get signature from headers
            $signature = $_SERVER['HTTP_X_NOUPIA_SIGNATURE'] ?? $_SERVER['HTTP_SIGNATURE'] ?? '';
            
            // Verify webhook signature if signature is provided
            if (!empty($signature) && !$this->noupia->verifyWebhookSignature($payload, $signature)) {
                error_log("Noupia webhook signature verification failed");
                $this->respondError(401, 'Invalid signature');
                return;
            }
            
            // Parse the payload
            $data = json_decode($payload, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->respondError(400, 'Invalid JSON: ' . json_last_error_msg());
                return;
            }
            
            // Process the event
            $this->processEvent($data);
            
            // Respond with success
            $this->respondSuccess('Webhook processed successfully');
            
        } catch (Exception $e) {
            error_log("Noupia webhook error: " . $e->getMessage());
            $this->respondError(500, 'Internal server error');
        }
    }
    
    private function processEvent($data) {
        $eventType = $data['event'] ?? 'payment.status';
        $transactionData = $data['data'] ?? $data;
        
        error_log("Processing Noupia event: " . $eventType);
        error_log("Transaction data: " . json_encode($transactionData));
        
        switch ($eventType) {
            case 'payment.succeeded':
            case 'payment.successful':
                $this->handlePaymentSucceeded($transactionData);
                break;
                
            case 'payment.failed':
                $this->handlePaymentFailed($transactionData);
                break;
                
            case 'payment.pending':
                $this->handlePaymentPending($transactionData);
                break;
                
            case 'payment.refunded':
                $this->handlePaymentRefunded($transactionData);
                break;
                
            default:
                // Handle generic status updates
                $this->handleStatusUpdate($transactionData);
                break;
        }
    }
    
    private function handlePaymentSucceeded($transactionData) {
        $transactionId = $transactionData['transaction'] ?? $transactionData['reference'] ?? 'N/A';
        $amount = $transactionData['amount'] ?? 0;
        $reference = $transactionData['reference'] ?? '';
        
        error_log("Payment succeeded: {$transactionId} - {$amount} XAF");
        
        // Update order status in database
        try {
            $this->updateOrderByReference($reference, 'completed', 'completed');
            $this->sendNotificationEmail('Payment Successful', "Payment for transaction {$transactionId} was successful.", $transactionData);
        } catch (Exception $e) {
            error_log("Failed to update order for successful payment: " . $e->getMessage());
        }
    }
    
    private function handlePaymentFailed($transactionData) {
        $transactionId = $transactionData['transaction'] ?? $transactionData['reference'] ?? 'N/A';
        $reference = $transactionData['reference'] ?? '';
        
        error_log("Payment failed: {$transactionId}");
        
        // Update order status in database
        try {
            $this->updateOrderByReference($reference, 'cancelled', 'failed');
            $this->sendNotificationEmail('Payment Failed', "Payment for transaction {$transactionId} failed.", $transactionData);
        } catch (Exception $e) {
            error_log("Failed to update order for failed payment: " . $e->getMessage());
        }
    }
    
    private function handlePaymentPending($transactionData) {
        $transactionId = $transactionData['transaction'] ?? $transactionData['reference'] ?? 'N/A';
        $reference = $transactionData['reference'] ?? '';
        
        error_log("Payment pending: {$transactionId}");
        
        // Update order status in database
        try {
            $this->updateOrderByReference($reference, 'pending', 'pending');
        } catch (Exception $e) {
            error_log("Failed to update order for pending payment: " . $e->getMessage());
        }
    }
    
    private function handlePaymentRefunded($transactionData) {
        $transactionId = $transactionData['transaction'] ?? $transactionData['reference'] ?? 'N/A';
        $reference = $transactionData['reference'] ?? '';
        
        error_log("Payment refunded: {$transactionId}");
        
        // Update order status in database
        try {
            $this->updateOrderByReference($reference, 'refunded', 'refunded');
            $this->sendNotificationEmail('Payment Refunded', "Payment for transaction {$transactionId} was refunded.", $transactionData);
        } catch (Exception $e) {
            error_log("Failed to update order for refunded payment: " . $e->getMessage());
        }
    }
    
    private function handleStatusUpdate($transactionData) {
        $status = $transactionData['status'] ?? 'unknown';
        $transactionId = $transactionData['transaction'] ?? $transactionData['reference'] ?? 'N/A';
        
        error_log("Generic status update: {$transactionId} - {$status}");
        
        // Map status to our system
        $statusMap = [
            'successful' => ['order_status' => 'completed', 'payment_status' => 'completed'],
            'completed' => ['order_status' => 'completed', 'payment_status' => 'completed'],
            'failed' => ['order_status' => 'cancelled', 'payment_status' => 'failed'],
            'cancelled' => ['order_status' => 'cancelled', 'payment_status' => 'failed'],
            'pending' => ['order_status' => 'pending', 'payment_status' => 'pending'],
            'refunded' => ['order_status' => 'refunded', 'payment_status' => 'refunded']
        ];
        
        if (isset($statusMap[$status])) {
            $reference = $transactionData['reference'] ?? '';
            $this->updateOrderByReference($reference, $statusMap[$status]['order_status'], $statusMap[$status]['payment_status']);
        }
    }
    
    private function updateOrderByReference($reference, $orderStatus, $paymentStatus) {
        if (empty($reference)) {
            error_log("Cannot update order: empty reference");
            return;
        }
        
        // Update orders table
        $db = Database::getInstance();
        $db->execute(
            "UPDATE orders SET status = ?, payment_status = ?, updated_at = datetime('now') WHERE noupia_reference = ?",
            [$orderStatus, $paymentStatus, $reference]
        );
        
        // Update noupia_payments table
        $db->execute(
            "UPDATE noupia_payments SET status = ?, updated_at = datetime('now') WHERE noupia_reference = ?",
            [$paymentStatus, $reference]
        );
        
        error_log("Updated order with reference {$reference}: order_status={$orderStatus}, payment_status={$paymentStatus}");
    }
    
    private function sendNotificationEmail($subject, $message, $transactionData) {
        // Simple email notification - you can enhance this with proper email templates
        $to = 'ngoumtsafrancisco@gmail.com'; // Your notification email
        $headers = "From: noreply@wighaven.com\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        
        $body = "<h2>{$subject}</h2>";
        $body .= "<p>{$message}</p>";
        $body .= "<h3>Transaction Details:</h3>";
        $body .= "<pre>" . json_encode($transactionData, JSON_PRETTY_PRINT) . "</pre>";
        
        // Use PHP's mail function (you might want to use a proper email service)
        if (function_exists('mail')) {
            mail($to, $subject, $body, $headers);
            error_log("Notification email sent: {$subject}");
        } else {
            error_log("Mail function not available - notification not sent");
        }
    }
    
    private function respondSuccess($message) {
        http_response_code(200);
        echo json_encode(['status' => 'success', 'message' => $message]);
    }
    
    private function respondError($code, $message) {
        http_response_code($code);
        echo json_encode(['status' => 'error', 'message' => $message]);
    }
}

// Handle the webhook
$handler = new NoupiaWebhookHandler();
$handler->handle();
?>

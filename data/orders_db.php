<?php
/**
 * Database-based orders data access layer
 */

require_once __DIR__ . '/../database/database_auto.php';

class OrderRepository {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function createOrder($orderData, $items) {
        try {
            $this->db->beginTransaction();
            
            // Generate unique order number
            $orderNumber = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
            
            // Ensure order number is unique
            while ($this->getOrderByNumber($orderNumber)) {
                $orderNumber = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
            }
            
            $orderData['order_number'] = $orderNumber;
            
            // Insert order
            $orderId = $this->db->insert('orders', $orderData);
            
            // Insert order items
            foreach ($items as $productId => $item) {
                $product = productRepo()->getProductById($productId);
                if ($product) {
                    $orderItem = [
                        'order_id' => $orderId,
                        'product_id' => $productId,
                        'product_name' => $product['name'],
                        'product_price' => $product['price'],
                        'quantity' => $item['quantity'],
                        'subtotal' => $product['price'] * $item['quantity']
                    ];
                    
                    $this->db->insert('order_items', $orderItem);
                    
                    // Only decrease stock if payment is successful
                    if (($orderData['payment_status'] ?? 'pending') === 'completed') {
                        productRepo()->decreaseStock($productId, $item['quantity']);
                    }
                }
            }
            
            $this->db->commit();
            return $orderId;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    public function getOrderById($id) {
        $sql = "SELECT * FROM orders WHERE id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }
    
    public function getOrderByNumber($orderNumber) {
        $sql = "SELECT * FROM orders WHERE order_number = ?";
        return $this->db->fetchOne($sql, [$orderNumber]);
    }
    
    public function getOrderItems($orderId) {
        $sql = "SELECT oi.*, p.image, p.color, p.material 
                FROM order_items oi 
                LEFT JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?";
        return $this->db->fetchAll($sql, [$orderId]);
    }
    
    public function getOrdersByCustomerEmail($email, $limit = 10) {
        $sql = "SELECT * FROM orders WHERE customer_email = ? ORDER BY created_at DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$email, $limit]);
    }
    
    public function updateOrderStatus($orderId, $status) {
        $data = [
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        return $this->db->update('orders', $data, 'id = ?', [$orderId]);
    }
    
    public function updatePaymentStatus($orderId, $paymentStatus, $transactionId = null) {
        $data = [
            'payment_status' => $paymentStatus,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        if ($transactionId) {
            $data['payment_transaction_id'] = $transactionId;
        }
        return $this->db->update('orders', $data, 'id = ?', [$orderId]);
    }
    
    public function getOrderByTransactionId($transactionId) {
        $sql = "SELECT * FROM orders WHERE payment_transaction_id = ?";
        return $this->db->fetchOne($sql, [$transactionId]);
    }
    
    public function completePayment($orderId) {
        try {
            $this->db->beginTransaction();
            
            // Update payment status
            $this->updatePaymentStatus($orderId, 'completed');
            
            // Get order items and decrease stock
            $orderItems = $this->getOrderItems($orderId);
            foreach ($orderItems as $item) {
                productRepo()->decreaseStock($item['product_id'], $item['quantity']);
            }
            
            $this->db->commit();
            return true;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    public function getRecentOrders($limit = 50) {
        $sql = "SELECT * FROM orders ORDER BY created_at DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$limit]);
    }
    
    public function getOrderStatistics() {
        $sql = "SELECT 
                    COUNT(*) as total_orders,
                    SUM(total_amount) as total_revenue,
                    AVG(total_amount) as average_order_value,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders,
                    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_orders
                FROM orders";
        
        return $this->db->fetchOne($sql);
    }
}

class CustomerRepository {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function createOrUpdateCustomer($customerData) {
        // Check if customer exists by email
        $existing = $this->getCustomerByEmail($customerData['email']);
        
        if ($existing) {
            // Update existing customer
            unset($customerData['email']); // Don't update email
            // Remove updated_at since column may not exist
            unset($customerData['updated_at']);
            $this->db->update('customers', $customerData, 'id = ?', [$existing['id']]);
            return $existing['id'];
        } else {
            // Create new customer
            // Remove updated_at since column may not exist
            unset($customerData['updated_at']);
            return $this->db->insert('customers', $customerData);
        }
    }
    
    public function getCustomerByEmail($email) {
        $sql = "SELECT * FROM customers WHERE email = ?";
        return $this->db->fetchOne($sql, [$email]);
    }
    
    public function getCustomerById($id) {
        $sql = "SELECT * FROM customers WHERE id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }
}

// Global helper functions
function orderRepo() {
    static $instance = null;
    if ($instance === null) {
        $instance = new OrderRepository();
    }
    return $instance;
}

function customerRepo() {
    static $instance = null;
    if ($instance === null) {
        $instance = new CustomerRepository();
    }
    return $instance;
}

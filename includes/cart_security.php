<?php
/**
 * Cart Security and Validation Functions
 * Comprehensive protection against all cart-related vulnerabilities
 */

class CartSecurity {
    
    /**
     * Validate and sanitize product ID
     */
    public static function validateProductId($id) {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            throw new InvalidArgumentException("Invalid product ID");
        }
        return $id;
    }
    
    /**
     * Validate and sanitize quantity
     */
    public static function validateQuantity($qty) {
        $qty = filter_var($qty, FILTER_VALIDATE_INT);
        if ($qty === false || $qty < 0 || $qty > 999) {
            throw new InvalidArgumentException("Invalid quantity. Must be between 0 and 999");
        }
        return $qty;
    }
    
    /**
     * Validate POST action
     */
    public static function validateAction($action) {
        if (!isset($action) || !is_string($action) || empty(trim($action))) {
            throw new InvalidArgumentException("Invalid action format");
        }
        
        $allowedActions = ['add', 'remove', 'update', 'clear'];
        $action = trim($action);
        
        if (!in_array($action, $allowedActions)) {
            throw new InvalidArgumentException("Unauthorized action");
        }
        
        return $action;
    }
    
    /**
     * Prevent session corruption
     */
    public static function validateCartSession() {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        // Clean corrupted cart entries
        foreach ($_SESSION['cart'] as $id => $item) {
            if (!is_array($item) || !isset($item['quantity']) || !is_numeric($item['quantity'])) {
                unset($_SESSION['cart'][$id]);
            }
        }
    }
    
    /**
     * Check inventory availability
     */
    public static function checkInventory($productRepo, $productId, $requestedQty, $currentCartQty = 0) {
        $product = $productRepo->getProductById($productId);
        
        if (!$product || !is_array($product)) {
            throw new Exception("Product not found in catalog");
        }
        
        $availableStock = (int)$product['in_stock'];
        $totalRequestedQty = $currentCartQty + $requestedQty;
        
        if ($availableStock <= 0) {
            throw new Exception("Product is currently out of stock");
        }
        
        if ($totalRequestedQty > $availableStock) {
            throw new Exception("Cannot add {$requestedQty} items. Only {$availableStock} available (you have {$currentCartQty} in cart)");
        }
        
        return $product;
    }
    
    /**
     * Secure cart addition with atomic operation
     */
    public static function addToCart($productId, $quantity) {
        self::validateCartSession();
        
        $cart = $_SESSION['cart'];
        $currentQty = isset($cart[$productId]) ? (int)$cart[$productId]['quantity'] : 0;
        
        if (isset($cart[$productId]) && is_array($cart[$productId])) {
            $cart[$productId]['quantity'] = $currentQty + $quantity;
        } else {
            $cart[$productId] = ['quantity' => $quantity];
        }
        
        $_SESSION['cart'] = $cart;
        return true;
    }
    
    /**
     * Rate limiting for cart operations
     */
    public static function checkRateLimit() {
        $key = 'cart_operations_' . session_id();
        $maxOperations = 50; // Max 50 operations per session
        $timeWindow = 3600; // 1 hour
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['count' => 0, 'start_time' => time()];
        }
        
        $data = $_SESSION[$key];
        
        // Reset if time window expired
        if (time() - $data['start_time'] > $timeWindow) {
            $_SESSION[$key] = ['count' => 1, 'start_time' => time()];
            return true;
        }
        
        // Check if limit exceeded
        if ($data['count'] >= $maxOperations) {
            throw new Exception("Too many cart operations. Please wait before trying again.");
        }
        
        $_SESSION[$key]['count']++;
        return true;
    }
    
    /**
     * Sanitize all POST data
     */
    public static function sanitizePostData() {
        $sanitized = [];
        foreach ($_POST as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = trim(strip_tags($value));
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }
    
    /**
     * Log security events
     */
    public static function logSecurityEvent($event, $details = '') {
        $logEntry = date('Y-m-d H:i:s') . " - Cart Security: {$event}";
        if ($details) {
            $logEntry .= " - Details: {$details}";
        }
        $logEntry .= " - IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $logEntry .= " - Session: " . session_id();
        
        error_log($logEntry);
    }
}

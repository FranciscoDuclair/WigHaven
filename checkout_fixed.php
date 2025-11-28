<?php
/**
 * Fixed Checkout Page - Works with Production Database
 */

session_start();

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Database connection
try {
    $pdo = new PDO('mysql:host=localhost;dbname=u535806934_wighaven', 'u535806934_wighaven', '@Lebao666');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('Database connection failed. Please try again later.');
}

// Handle direct purchase from product page
if (isset($_GET['direct']) && !empty($_GET['direct'])) {
    $directProductId = (int)$_GET['direct'];
    $quantity = (int)($_GET['qty'] ?? 1);
    
    if ($directProductId > 0) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$directProductId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($product) {
                // Create temporary cart for direct purchase
                $_SESSION['cart'] = [
                    $directProductId => [
                        'quantity' => $quantity,
                        'product' => $product
                    ]
                ];
            }
        } catch (Exception $e) {
            error_log("Direct purchase error: " . $e->getMessage());
        }
    }
}

$cart = $_SESSION['cart'] ?? [];
$total = 0;
$cartItems = [];

// Process cart items
foreach ($cart as $productId => $item) {
    if (isset($item['product'])) {
        $product = $item['product'];
    } else {
        // Fetch product from database
        try {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            continue;
        }
    }
    
    if ($product) {
        $quantity = $item['quantity'];
        $subtotal = $product['price'] * $quantity;
        $total += $subtotal;
        
        $cartItems[] = [
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => $quantity,
            'subtotal' => $subtotal,
            'image' => $product['image']
        ];
    }
}

// Handle form submission
$orderPlaced = false;
$orderError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $customerName = trim($_POST['customer_name'] ?? '');
    $customerEmail = trim($_POST['customer_email'] ?? '');
    $customerPhone = trim($_POST['customer_phone'] ?? '');
    $deliveryAddress = trim($_POST['delivery_address'] ?? '');
    $deliveryPhone = trim($_POST['delivery_phone'] ?? '');
    
    // Basic validation
    if (empty($customerName) || empty($customerEmail) || empty($customerPhone) || empty($deliveryAddress)) {
        $orderError = 'Please fill in all required fields.';
    } elseif (empty($cartItems)) {
        $orderError = 'Your cart is empty.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Insert customer
            $customerStmt = $pdo->prepare("
                INSERT INTO customers (name, email, phone, address, created_at) 
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                name = VALUES(name), phone = VALUES(phone), address = VALUES(address)
            ");
            $customerStmt->execute([$customerName, $customerEmail, $customerPhone, $deliveryAddress]);
            
            $customerId = $pdo->lastInsertId();
            if (!$customerId) {
                // Get existing customer ID
                $existingStmt = $pdo->prepare("SELECT id FROM customers WHERE email = ?");
                $existingStmt->execute([$customerEmail]);
                $existing = $existingStmt->fetch();
                $customerId = $existing['id'];
            }
            
            // Insert order
            $orderStmt = $pdo->prepare("
                INSERT INTO orders (customer_id, total_amount, status, delivery_address, delivery_phone, created_at) 
                VALUES (?, ?, 'pending', ?, ?, NOW())
            ");
            $orderStmt->execute([$customerId, $total, $deliveryAddress, $deliveryPhone]);
            $orderId = $pdo->lastInsertId();
            
            // Insert order items
            $itemStmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            foreach ($cartItems as $item) {
                $itemStmt->execute([
                    $orderId,
                    $item['id'],
                    $item['quantity'],
                    $item['price'],
                    $item['subtotal']
                ]);
                
                // Update stock
                $stockStmt = $pdo->prepare("UPDATE products SET in_stock = in_stock - ? WHERE id = ?");
                $stockStmt->execute([$item['quantity'], $item['id']]);
            }
            
            $pdo->commit();
            
            // Clear cart
            unset($_SESSION['cart']);
            
            $orderPlaced = true;
            
        } catch (Exception $e) {
            $pdo->rollback();
            $orderError = 'Order processing failed. Please try again.';
            error_log("Order error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Wig Haven</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; }
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        
        /* Header */
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 0; margin-bottom: 30px; }
        .header h1 { text-align: center; font-size: 2.5em; margin-bottom: 10px; }
        .header p { text-align: center; opacity: 0.9; }
        
        /* Layout */
        .checkout-container { display: grid; grid-template-columns: 1fr 400px; gap: 30px; }
        .checkout-form, .order-summary { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        
        /* Form */
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #333; }
        .form-group input, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #007bff; }
        .required { color: #e91e63; }
        
        /* Cart items */
        .cart-item { display: flex; align-items: center; padding: 15px 0; border-bottom: 1px solid #eee; }
        .cart-item:last-child { border-bottom: none; }
        .item-image { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; margin-right: 15px; }
        .item-details { flex: 1; }
        .item-name { font-weight: 600; margin-bottom: 5px; }
        .item-price { color: #e91e63; font-weight: bold; }
        .item-quantity { color: #666; font-size: 14px; }
        
        /* Summary */
        .total-row { display: flex; justify-content: space-between; padding: 15px 0; border-top: 2px solid #eee; margin-top: 15px; font-size: 18px; font-weight: bold; }
        
        /* Buttons */
        .btn { padding: 12px 24px; border: none; border-radius: 4px; font-size: 16px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block; text-align: center; }
        .btn-primary { background: #007bff; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn:hover { opacity: 0.9; }
        .btn-full { width: 100%; }
        
        /* Messages */
        .alert { padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        /* Empty cart */
        .empty-cart { text-align: center; padding: 40px; background: white; border-radius: 8px; }
        
        /* Responsive */
        @media (max-width: 768px) {
            .checkout-container { grid-template-columns: 1fr; }
            .order-summary { order: -1; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>🛒 Checkout</h1>
            <p>Complete Your Order</p>
        </div>
    </div>
    
    <div class="container">
        <?php if ($orderPlaced): ?>
            <div class="alert alert-success">
                <h3>🎉 Order Placed Successfully!</h3>
                <p>Thank you for your order! We'll contact you soon to confirm delivery details.</p>
                <p><strong>Order ID:</strong> #<?php echo $orderId; ?></p>
                <p><strong>Total:</strong> <?php echo number_format($total, 0); ?> XAF</p>
                <div style="margin-top: 20px;">
                    <a href="products.php" class="btn btn-primary">Continue Shopping</a>
                    <a href="/" class="btn btn-secondary">Back to Home</a>
                </div>
            </div>
        <?php elseif (empty($cartItems)): ?>
            <div class="empty-cart">
                <h3>🛒 Your Cart is Empty</h3>
                <p>Add some products to your cart before checkout.</p>
                <a href="products.php" class="btn btn-primary">Browse Products</a>
            </div>
        <?php else: ?>
            <?php if ($orderError): ?>
                <div class="alert alert-danger">
                    <strong>Error:</strong> <?php echo htmlspecialchars($orderError); ?>
                </div>
            <?php endif; ?>
            
            <div class="checkout-container">
                <!-- Checkout Form -->
                <div class="checkout-form">
                    <h2>Billing & Delivery Information</h2>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="customer_name">Full Name <span class="required">*</span></label>
                            <input type="text" id="customer_name" name="customer_name" required 
                                   value="<?php echo htmlspecialchars($_POST['customer_name'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="customer_email">Email Address <span class="required">*</span></label>
                            <input type="email" id="customer_email" name="customer_email" required 
                                   value="<?php echo htmlspecialchars($_POST['customer_email'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="customer_phone">Phone Number <span class="required">*</span></label>
                            <input type="tel" id="customer_phone" name="customer_phone" required 
                                   placeholder="e.g., 677123456"
                                   value="<?php echo htmlspecialchars($_POST['customer_phone'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="delivery_address">Delivery Address <span class="required">*</span></label>
                            <textarea id="delivery_address" name="delivery_address" rows="3" required 
                                      placeholder="Enter your complete delivery address"><?php echo htmlspecialchars($_POST['delivery_address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="delivery_phone">Delivery Contact Phone (Optional)</label>
                            <input type="tel" id="delivery_phone" name="delivery_phone" 
                                   placeholder="Alternative contact number"
                                   value="<?php echo htmlspecialchars($_POST['delivery_phone'] ?? ''); ?>">
                        </div>
                        
                        <button type="submit" name="place_order" class="btn btn-success btn-full">
                            🛒 Place Order - <?php echo number_format($total, 0); ?> XAF
                        </button>
                    </form>
                </div>
                
                <!-- Order Summary -->
                <div class="order-summary">
                    <h2>Order Summary</h2>
                    
                    <?php foreach ($cartItems as $item): ?>
                        <div class="cart-item">
                            <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                 class="item-image"
                                 onerror="this.src='/images/placeholder.jpg'">
                            <div class="item-details">
                                <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                <div class="item-price"><?php echo number_format($item['price'], 0); ?> XAF</div>
                                <div class="item-quantity">Quantity: <?php echo $item['quantity']; ?></div>
                            </div>
                            <div style="text-align: right;">
                                <strong><?php echo number_format($item['subtotal'], 0); ?> XAF</strong>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="total-row">
                        <span>Total:</span>
                        <span><?php echo number_format($total, 0); ?> XAF</span>
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <a href="cart.php" class="btn btn-secondary btn-full">← Back to Cart</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

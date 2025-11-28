<?php
session_start();

// Emergency minimal checkout - no external dependencies
$cart = $_SESSION['cart'] ?? [];
$total = 0;
$orderPlaced = false;
$paymentError = '';

// Calculate total
if (!empty($cart)) {
    foreach ($cart as $item) {
        if (isset($item['product']) && isset($item['quantity'])) {
            $total += $item['product']['price'] * $item['quantity'];
        }
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($cart)) {
    // Simple order processing without external dependencies
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    
    if ($name && $email && $phone && $address) {
        // Clear cart and show success
        $_SESSION['cart'] = [];
        $orderPlaced = true;
        
        // Store order info for display
        $_SESSION['last_order'] = [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'total' => $total
        ];
    } else {
        $paymentError = 'Please fill in all required fields.';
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
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .container { background: #f9f9f9; padding: 20px; border-radius: 8px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { background: #007bff; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #0056b3; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin: 20px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin: 20px 0; }
        .cart-item { background: white; padding: 10px; margin: 10px 0; border-radius: 4px; }
        .total { font-size: 18px; font-weight: bold; color: #007bff; }
    </style>
</head>
<body>
    <h1>🛒 Checkout - Wig Haven</h1>
    
    <?php if ($orderPlaced): ?>
        <div class="success">
            <h2>✅ Order Placed Successfully!</h2>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($_SESSION['last_order']['name']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['last_order']['email']); ?></p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($_SESSION['last_order']['phone']); ?></p>
            <p><strong>Total:</strong> <?php echo number_format($_SESSION['last_order']['total']); ?> XAF</p>
            <p>We will contact you shortly to confirm your order and arrange payment via mobile money.</p>
            <a href="index.php" style="color: #007bff;">← Continue Shopping</a>
        </div>
    
    <?php elseif (empty($cart)): ?>
        <div class="container">
            <p>Your cart is empty. <a href="products.php" style="color: #007bff;">Continue shopping</a></p>
        </div>
    
    <?php else: ?>
        
        <?php if ($paymentError): ?>
            <div class="error">
                <strong>Error:</strong> <?php echo htmlspecialchars($paymentError); ?>
            </div>
        <?php endif; ?>
        
        <div class="container">
            <h2>📦 Order Summary</h2>
            <?php foreach ($cart as $item): ?>
                <div class="cart-item">
                    <strong><?php echo htmlspecialchars($item['product']['name']); ?></strong><br>
                    Quantity: <?php echo $item['quantity']; ?> × 
                    <?php echo number_format($item['product']['price']); ?> XAF = 
                    <?php echo number_format($item['product']['price'] * $item['quantity']); ?> XAF
                </div>
            <?php endforeach; ?>
            
            <div class="total">
                Total: <?php echo number_format($total); ?> XAF
            </div>
        </div>
        
        <div class="container" style="margin-top: 20px;">
            <h2>📋 Shipping Information</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="phone">Mobile Money Phone Number *</label>
                    <input type="tel" id="phone" name="phone" placeholder="674141603" required>
                    <small>Enter 9 digits for MTN (67x, 68x, 69x) or Orange (77x, 78x, 79x)</small>
                </div>
                
                <div class="form-group">
                    <label for="address">Address *</label>
                    <textarea id="address" name="address" rows="3" required placeholder="Your delivery address"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="city">City *</label>
                    <input type="text" id="city" name="city" required>
                </div>
                
                <div class="form-group">
                    <label for="country">Country *</label>
                    <input type="text" id="country" name="country" value="Cameroon" required>
                </div>
                
                <button type="submit">📱 Place Order (<?php echo number_format($total); ?> XAF)</button>
            </form>
            
            <p style="margin-top: 15px; font-size: 14px; color: #666;">
                💡 <strong>Payment:</strong> After placing your order, we'll send you mobile money payment instructions via SMS.
            </p>
        </div>
    
    <?php endif; ?>
    
    <div style="text-align: center; margin-top: 30px;">
        <a href="cart.php" style="color: #007bff;">← Back to Cart</a> | 
        <a href="products.php" style="color: #007bff;">Continue Shopping</a>
    </div>
</body>
</html>

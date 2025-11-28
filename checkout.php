<?php
session_start();

// Prevent caching for security
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Load debug configuration
require_once 'config/debug.php';

// Hide PHP errors from customers in production
if (!DEBUG_MODE) {
    error_reporting(0);
    ini_set('display_errors', 0);
}

require_once 'includes/noupia_payment.php';
require_once 'data/products_db.php';
require_once 'data/orders_db.php';
require_once 'database/database_auto.php';

$lang = $_SESSION['language'] ?? 'en';
require_once 'includes/translations.php';
$t = $translations[$lang];

// Handle direct purchase from product page
if (isset($_GET['direct']) && !empty($_GET['direct'])) {
    $directProductId = (int)$_GET['direct'];
    $quantity = (int)($_GET['qty'] ?? 1);
    
    if ($directProductId > 0) {
        $productRepo = new ProductRepository();
        $product = $productRepo->getProductById($directProductId);
        
        if ($product) {
            // Create temporary cart for direct purchase
            $_SESSION['cart'] = [
                $directProductId => [
                    'quantity' => $quantity,
                    'product' => $product
                ]
            ];
        }
    }
}

$cart = $_SESSION['cart'] ?? [];
$total = 0;
$cartItems = [];
$orderPlaced = false;
$paymentInitiated = false;
$paymentError = '';
$transactionId = '';
$order = null;

// Lightning-fast cart processing with batch optimization
if (!empty($cart)) {
    $productRepo = new ProductRepository();
    
    // Batch fetch all products at once for speed
    $productIds = array_keys($cart);
    $products = $productRepo->getProductsByIds($productIds);
    
    foreach ($cart as $productId => $cartItem) {
        $product = $products[$productId] ?? null;
        if ($product) {
            $quantity = $cartItem['quantity'];
            $subtotal = $product['price'] * $quantity;
            $total += $subtotal;
            $cartItems[] = [
                'id' => $productId,
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'subtotal' => $subtotal,
                'image' => $product['image']
            ];
        }
    }
}

// Ultra-fast checkout processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($cart)) {
    try {
        // Validate and clean phone number for Noupia (9 digits only)
        $phone = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? '');
        
        // Remove country code if present (Noupia expects 9 digits only)
        if (substr($phone, 0, 3) === '237' && strlen($phone) === 12) {
            $phone = substr($phone, 3); // Remove 237 prefix
        }
        
        // Optimized customer data validation and creation
        $customerData = [
            'name' => trim($_POST['name'] ?? ''),
            'email' => filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL),
            'phone' => $phone,
            'delivery_phone' => trim($_POST['delivery_phone'] ?? ''), // Optional delivery contact
            'address' => trim($_POST['address'] ?? ''),
            'city' => trim($_POST['city'] ?? ''),
            'country' => trim($_POST['country'] ?? ''),
            'zip_code' => trim($_POST['zip_code'] ?? '')
        ];
        
        $customerId = customerRepo()->createOrUpdateCustomer($customerData);
        
        // Create order with payment details
        $orderData = [
            'customer_id' => $customerId,
            'total_amount' => $total,
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'mobilemoney', // Always mobile money since Noupia auto-detects
            'payment_phone' => $phone,
            'shipping_address' => $_POST['address'] . ', ' . $_POST['city'] . ', ' . $_POST['country'],
            'billing_address' => $_POST['address'] . ', ' . $_POST['city'] . ', ' . $_POST['country']
        ];
        
        $orderId = orderRepo()->createOrder($orderData, $cart);
        
        if ($orderId) {
            $order = orderRepo()->getOrderById($orderId);
            
            // Always initiate mobile money payment (Noupia auto-detects operator)
            $paymentAmount = (int)$total;
            
            $noupia = new NoupiaPayment();
            
            $paymentResult = $noupia->initiatePayment(
                $paymentAmount,
                $phone,
                'mobilemoney', // Generic operator since Noupia auto-detects
                $orderId,
                'Wig Haven Purchase - Order #' . $order['order_number']
            );
            
            
            if ($paymentResult['success']) {
                $transactionId = $paymentResult['transaction_id'] ?? $paymentResult['reference'];
                $paymentInitiated = true;
                $orderPlaced = true;
                
                // Store enhanced transaction details in session
                $_SESSION['pending_transaction'] = $transactionId;
                $_SESSION['pending_order'] = $orderId;
                $_SESSION['noupia_ussd_code'] = $paymentResult['ussd_code'];
                $_SESSION['noupia_channel_name'] = $paymentResult['channel_name'] ?? 'Mobile Money';
                
                // Enhanced fee information
                $_SESSION['noupia_amount'] = $paymentResult['noupia_amount'] ?? $total;
                $_SESSION['noupia_fee'] = $paymentResult['noupia_fee'] ?? 0;
                $_SESSION['noupia_total'] = $paymentResult['noupia_total'] ?? $total;
                $_SESSION['original_amount'] = $paymentResult['original_amount'] ?? $total;
                $_SESSION['absorbed_fee'] = $paymentResult['absorbed_fee'] ?? 0;
                $_SESSION['customer_saves'] = $paymentResult['customer_saves'] ?? 0;
                
                // Clear cart only after successful payment initiation
                $_SESSION['cart'] = [];
            } else {
                $paymentError = $paymentResult['message'];
                // Don't clear cart if payment failed
            }
        }
        
    } catch (Exception $e) {
        $paymentError = 'An error occurred while processing your order. Please try again.';
    }
}
?>

<?php include __DIR__ . '/includes/header.php'; ?>

<?php if (isset($_GET['success']) && isset($_SESSION['order'])): ?>
  <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 16px; border-radius: 6px; margin-bottom: 24px;">
    <h2>Order Placed Successfully!</h2>
    <p>Your order #<?php echo htmlspecialchars($_SESSION['order']['order_number']); ?> has been placed.</p>
    <p>We'll send a confirmation email to <?php echo htmlspecialchars($_SESSION['order']['customer_email']); ?></p>
    <a href="/products.php" class="btn">Continue Shopping</a>
  </div>
<?php elseif (isset($error_message)): ?>
  <div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 16px; border-radius: 6px; margin-bottom: 24px; color: #721c24;">
    <h2>Order Error</h2>
    <p><?php echo htmlspecialchars($error_message); ?></p>
    <a href="/cart.php" class="btn">Return to Cart</a>
  </div>
<?php elseif (empty($cart)): ?>
  <p>Your cart is empty. <a href="/products.php">Continue shopping</a></p>
<?php else: ?>
  <h1>Checkout</h1>
  
  <!-- Delivery Guarantee Section -->
  <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 12px; margin-bottom: 24px; text-align: center;">
    <h3 style="margin: 0 0 15px 0; font-size: 22px;">🚚 Fast & Secure Delivery Guarantee</h3>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 15px;">
      <div style="background: rgba(255,255,255,0.1); padding: 15px; border-radius: 8px;">
        <div style="font-size: 24px; margin-bottom: 8px;">⚡</div>
        <strong>In-Stock Items</strong><br>
        <span style="font-size: 14px;">1-3 Business Days</span>
      </div>
      <div style="background: rgba(255,255,255,0.1); padding: 15px; border-radius: 8px;">
        <div style="font-size: 24px; margin-bottom: 8px;">📦</div>
        <strong>Limited Stock</strong><br>
        <span style="font-size: 14px;">3-5 Business Days</span>
      </div>
      <div style="background: rgba(255,255,255,0.1); padding: 15px; border-radius: 8px;">
        <div style="font-size: 24px; margin-bottom: 8px;">✨</div>
        <strong>Special Orders</strong><br>
        <span style="font-size: 14px;">5-7 Business Days</span>
      </div>
    </div>
    <p style="margin: 15px 0 0 0; font-size: 14px; opacity: 0.9;">
      ✅ Secure packaging • 📱 Real-time tracking • 💯 100% delivery guarantee or full refund
    </p>
  </div>
  
  <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">
    <div>
      <h2>Shipping Information</h2>
      <form method="post">
        <div style="margin-bottom: 16px;">
          <label>Full Name *</label>
          <input type="text" name="name" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
        </div>
        
        <div style="margin-bottom: 16px;">
          <label>Email *</label>
          <input type="email" name="email" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
        </div>
        
        <div style="margin-bottom: 16px;">
          <label>Mobile Money Phone Number *</label>
          <input type="tel" id="phone" name="phone" required placeholder="674141603 (9 digits - MTN/Orange)" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" maxlength="12" pattern="[0-9]{9,12}">
          <small style="color: #666; font-size: 0.9em;">📱 Enter 9 digits: MTN (67x, 68x, 69x) or Orange (77x, 78x, 79x)</small>
          <div id="phone-validation" style="font-size: 0.8em; margin-top: 5px;"></div>
        </div>
        
        <div style="margin-bottom: 16px;">
          <label>Address *</label>
          <input type="text" name="address" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
        </div>
        
        <div style="margin-bottom: 16px;">
          <label for="city">City:</label>
          <input type="text" id="city" name="city" required>
        </div>
        
        <div style="margin-bottom: 16px;">
          <label for="delivery_phone">Delivery Contact Phone (Optional)</label>
          <input type="tel" id="delivery_phone" name="delivery_phone" placeholder="237674141603 (for delivery notifications)" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;" maxlength="15">
          <small style="color: #666; font-size: 0.9em;">📞 We'll call this number when your order arrives or is ready for immediate delivery in your area</small>
        </div>
        
        <div style="margin-bottom: 16px;">
          <label for="country">Delivery Country:</label>
          <select id="country" name="country" required>
            <option value="">Select Country</option>
            <option value="CM">Cameroon</option>
            <option value="GA">Gabon</option>
            <option value="GQ">Equatorial Guinea</option>
            <option value="CG">Republic of Congo</option>
            <option value="TD">Chad</option>
            <option value="CF">Central African Republic</option>
          </select>
        </div>
        
        <div style="margin-bottom: 16px;">
          <label for="zip_code">Zip Code:</label>
          <input type="text" id="zip_code" name="zip_code" required>
        </div>
        
        <!-- Wig Stylist Service Option -->
        <div style="background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 50%, #fecfef 100%); padding: 20px; border-radius: 12px; margin: 20px 0; border: 2px solid #ff6b9d;">
          <h4 style="color: #d63384; margin: 0 0 15px 0; font-size: 18px;">✨ Professional Wig Styling Service</h4>
          <div style="display: flex; align-items: flex-start; gap: 15px;">
            <input type="checkbox" id="wig_stylist" name="wig_stylist" value="1" style="margin-top: 4px; transform: scale(1.2);">
            <div style="flex: 1;">
              <label for="wig_stylist" style="color: #6f2c91; font-weight: 600; cursor: pointer; display: block; margin-bottom: 8px;">
                💄 Yes, I want a professional wig stylist after delivery
              </label>
              <div style="background: rgba(255,255,255,0.8); padding: 12px; border-radius: 8px; font-size: 14px; color: #6f2c91;">
                <p style="margin: 0 0 8px 0;"><strong>What's included:</strong></p>
                <ul style="margin: 0; padding-left: 20px; line-height: 1.5;">
                  <li>Professional wig cutting and shaping</li>
                  <li>Custom styling to match your face shape</li>
                  <li>Blending and color touch-ups if needed</li>
                  <li>Styling tips and maintenance advice</li>
                </ul>
                <p style="margin: 8px 0 0 0; font-weight: 600;">📍 Service available in major cities • 💰 Additional fee applies</p>
              </div>
            </div>
          </div>
        </div>
        
        <div style="margin-bottom: 16px; background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #e9ecef;">
          <h4 style="margin: 0 0 10px 0; color: #495057;">💳 Payment Method</h4>
          <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
            <span style="font-size: 20px;">📱</span>
            <span style="font-weight: 600; color: #28a745;">Mobile Money (MTN & Orange)</span>
          </div>
          <small style="color: #666; font-size: 0.9em; display: block;">💡 Powered by Noupia Pay - Secure & Instant | Auto-detects your operator</small>
          <?php if (EnvLoader::get('NOUPIA_DEMO_MODE') === 'true'): ?>
          <small style="color: #ff6b35; font-size: 0.8em; display: block; margin-top: 3px; font-weight: bold;">🧪 DEMO MODE - No real payment will be processed</small>
          <?php endif; ?>
        </div>
        
        <button type="submit" name="action" value="place_order" class="btn" style="width: 100%; padding: 12px;">Place Order</button>
      </form>
    </div>
    
    <div>
      <h2>Order Summary</h2>
      <div style="border: 1px solid #eee; padding: 16px; border-radius: 6px;">
        <?php foreach ($cartItems as $item): ?>
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
              <span><?php echo htmlspecialchars($item['name']); ?> × <?php echo (int)$item['quantity']; ?></span>
              <span><?php echo number_format($item['subtotal'], 0, ',', ' '); ?> XAF</span>
            </div>
        <?php endforeach; ?>
        
        <div style="display: flex; justify-content: space-between; font-weight: bold;">
          <span>Total</span>
          <span><?php echo number_format($total, 0, ',', ' '); ?> XAF</span>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if ($orderPlaced && $paymentInitiated): ?>
    <div style="text-align: center; padding: 40px; background: #f8f9fa; border-radius: 8px; margin: 20px 0;">
        <h2 style="color: #007bff; margin-bottom: 20px;">📱 Payment Initiated</h2>
        <p><strong>Order Number:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
        <p><strong>Amount:</strong> <?php echo number_format($order['total_amount'], 0); ?> XAF</p>
        <div style="background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 15px 0; font-size: 14px;">
            <p style="margin: 0; color: #2d5a2d;"><strong>💰 Payment Details:</strong></p>
            <p style="margin: 5px 0 0; color: #2d5a2d;">Order Amount: <strong><?php echo number_format($order['total_amount'], 0); ?> XAF</strong></p>
            
            <?php if (isset($_SESSION['absorbed_fee']) && $_SESSION['absorbed_fee'] > 0): ?>
            <p style="margin: 5px 0 0; color: #28a745; font-size: 12px;">✅ We absorbed <strong><?php echo number_format($_SESSION['absorbed_fee'], 0); ?> XAF</strong> in processing fees for you!</p>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['noupia_fee']) && $_SESSION['noupia_fee'] > 0): ?>
            <p style="margin: 5px 0 0; color: #2d5a2d;">Mobile Money Fee: <strong><?php echo number_format($_SESSION['noupia_fee'], 0); ?> XAF</strong></p>
            <p style="margin: 5px 0 0; color: #2d5a2d; font-weight: bold; font-size: 16px;">Total to Pay: <strong><?php echo number_format($_SESSION['noupia_total'], 0); ?> XAF</strong></p>
            
            <?php if (isset($_SESSION['customer_saves']) && $_SESSION['customer_saves'] > 0): ?>
            <p style="margin: 5px 0 0; color: #28a745; font-weight: bold;">💚 You save <strong><?php echo number_format($_SESSION['customer_saves'], 0); ?> XAF</strong> compared to standard pricing!</p>
            <?php endif; ?>
            <?php endif; ?>
            
            <p style="margin: 5px 0 0; color: #666; font-size: 12px;">Secure mobile money processing via Noupia Pay</p>
        </div>
        <p><strong>Transaction ID:</strong> <?php echo htmlspecialchars($transactionId); ?></p>
        
        <div style="background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0;">
            <h3 style="color: #1976d2; margin-bottom: 15px;">📞 Complete Your Payment</h3>
            <?php 
            // Country-specific USSD codes
            $ussdCodes = [
                'CM' => ['mtn' => '*126#', 'orange' => '#150#'], // Cameroon (updated)
                'GA' => ['mtn' => '#126#', 'orange' => '#144#'], // Gabon
                'GQ' => ['mtn' => '#126#', 'orange' => '#144#'], // Equatorial Guinea
                'CG' => ['mtn' => '#126#', 'orange' => '#144#'], // Republic of Congo
                'TD' => ['mtn' => '#126#', 'orange' => '*144#'], // Chad
                'CF' => ['mtn' => '#126#', 'orange' => '#144#']  // Central African Republic
            ];
            
            $country = $_POST['country'] ?? 'CM';
            $ussdCode = $_SESSION['noupia_ussd_code'] ?? '*126#';
            
            $countryNames = [
                'CM' => 'Cameroon',
                'GA' => 'Gabon', 
                'GQ' => 'Equatorial Guinea',
                'CG' => 'Republic of Congo',
                'TD' => 'Chad',
                'CF' => 'Central African Republic'
            ];
            
            // Detect operator from phone number
            $phonePrefix = substr($_POST['phone'], 0, 2);
            $isMTN = in_array($phonePrefix, ['67', '68', '69', '65', '66']);
            $operatorName = $isMTN ? 'MTN Mobile Money' : 'Orange Money';
            $operatorColor = $isMTN ? '#1976d2' : '#ff8c00';
            ?>
            <p><strong><?php echo $operatorName; ?> (<?php echo $countryNames[$country]; ?>) - Dial:</strong> 
               <span style="font-size: 24px; color: <?php echo $operatorColor; ?>;"><?php echo $ussdCode; ?></span></p>
            <p>Follow the prompts on your mobile money account to complete the payment.</p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($_POST['phone']); ?></p>
        </div>
        
        <div style="margin: 20px 0;">
            <button onclick="checkPaymentStatus()" style="background: #28a745; color: white; border: none; padding: 12px 24px; border-radius: 6px; cursor: pointer; font-size: 16px;">Check Payment Status</button>
        </div>
        
        <div id="payment-status" style="margin-top: 20px;"></div>
    </div>
    
    <script>
    const transactionId = '<?php echo htmlspecialchars($transactionId); ?>';
    
    function checkPaymentStatus() {
        if (!transactionId) return;
        
        fetch('verify_payment_noupia.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                transaction_id: transactionId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.status === 'successful') {
                    clearInterval(statusInterval);
                    document.getElementById('payment-status').innerHTML = `
                        <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin: 10px 0;">
                            <h3>✅ Payment Successful!</h3>
                            <p>Your order has been confirmed and is being processed.</p>
                            <p><strong>Amount Paid:</strong> ${data.amount} ${data.currency}</p>
                            <p><strong>Reference:</strong> ${data.reference}</p>
                        </div>
                    `;
                    
                    // Redirect to success page after 3 seconds
                    setTimeout(() => {
                        window.location.href = 'index.php?success=1';
                    }, 3000);
                    
                } else if (data.status === 'failed') {
                    clearInterval(statusInterval);
                    document.getElementById('payment-status').innerHTML = `
                        <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin: 10px 0;">
                            <h3>❌ Payment Failed</h3>
                            <p>Your payment could not be processed. Please try again.</p>
                            <button onclick="window.location.reload()" class="btn" style="margin-top: 10px;">Try Again</button>
                        </div>
                    `;
                } else {
                    // Still pending
                    document.getElementById('payment-status').innerHTML = `
                        <div style="background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin: 10px 0;">
                            <h3>⏳ Payment Pending</h3>
                            <p>Waiting for payment confirmation...</p>
                            <div class="spinner" style="margin: 10px auto;"></div>
                        </div>
                    `;
                }
            } else {
                console.error('Payment verification failed:', data.error);
            }
        })
        .catch(error => {
            console.error('Error checking payment status:', error);
        });
    }
    
    // Auto-check payment status every 10 seconds
    let statusInterval = setInterval(checkPaymentStatus, 10000);
    </script>

<?php elseif ($orderPlaced): ?>
    <div style="text-align: center; padding: 40px; background: #f8f9fa; border-radius: 8px; margin: 20px 0;">
        <h2 style="color: #28a745; margin-bottom: 20px;">✅ Order Placed</h2>
        <p><strong>Order Number:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
        <p><strong>Total:</strong> <?php echo number_format($order['total_amount'], 0); ?> XAF</p>
        <p style="margin-top: 20px;">Your order has been placed successfully!</p>
    </div>

<?php elseif ($paymentError): ?>
    <div style="background: #f8d7da; color: #721c24; padding: 20px; border-radius: 8px; margin: 20px 0;">
        <h3>❌ Payment Error</h3>
        <p><?php echo htmlspecialchars($paymentError); ?></p>
        <p>Please check your details and try again.</p>
    </div>
<?php endif; ?>

<script>
// Phone number validation and formatting
document.getElementById('phone').addEventListener('input', function(e) {
    let phone = e.target.value.replace(/[^0-9]/g, ''); // Remove non-digits
    let validation = document.getElementById('phone-validation');
    
    // Limit to 9 digits for local format
    if (phone.length > 9) {
        phone = phone.substring(0, 9);
        e.target.value = phone;
    }
    
    // Validation feedback
    if (phone.length === 0) {
        validation.innerHTML = '';
        validation.style.color = '';
    } else if (phone.length === 9) {
        let operator = '';
        let prefix = phone.substring(0, 2);
        if (['67', '68', '69', '65', '66'].includes(prefix)) {
            operator = '📱 MTN Mobile Money';
        } else if (['77', '78', '79'].includes(prefix)) {
            operator = '🟠 Orange Money';
        } else {
            validation.innerHTML = '❌ Invalid prefix. Use MTN (67x, 68x, 69x) or Orange (77x, 78x, 79x)';
            validation.style.color = '#dc3545';
            return;
        }
        validation.innerHTML = '✅ Valid format - ' + operator;
        validation.style.color = '#28a745';
    } else if (phone.length > 0 && phone.length < 9) {
        validation.innerHTML = '⚠️ Need ' + (9 - phone.length) + ' more digits';
        validation.style.color = '#ffc107';
    }
});

// Only allow digits in phone input
document.getElementById('phone').addEventListener('keypress', function(e) {
    if (!/[0-9]/.test(e.key) && !['Backspace', 'Delete', 'Tab', 'Enter'].includes(e.key)) {
        e.preventDefault();
    }
});

// Optional validation for delivery phone
document.getElementById('delivery_phone').addEventListener('input', function(e) {
    let phone = e.target.value.replace(/[^0-9]/g, ''); // Remove non-digits
    
    // Auto-format with country code if needed
    if (phone.length === 9 && !phone.startsWith('237')) {
        phone = '237' + phone;
        e.target.value = phone;
    }
    
    // Limit to reasonable length
    if (phone.length > 12) {
        phone = phone.substring(0, 12);
        e.target.value = phone;
    }
});

// Only allow digits and + in delivery phone input
document.getElementById('delivery_phone').addEventListener('keypress', function(e) {
    if (!/[0-9+]/.test(e.key) && !['Backspace', 'Delete', 'Tab', 'Enter'].includes(e.key)) {
        e.preventDefault();
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

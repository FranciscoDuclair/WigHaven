<?php
// Prevent session corruption and ensure proper initialization
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Regenerate session ID periodically to prevent session fixation
if (!isset($_SESSION['cart_initialized'])) {
    session_regenerate_id(true);
    $_SESSION['cart_initialized'] = true;
}

require_once __DIR__ . '/data/products_db.php';
require_once __DIR__ . '/includes/cart_security.php';

// Initialize ProductRepository with error handling
try {
    $productRepo = new ProductRepository();
} catch (Exception $e) {
    error_log("Cart: Failed to initialize ProductRepository: " . $e->getMessage());
    die("System temporarily unavailable. Please try again later.");
}

// Initialize cart with validation
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
$cart = $_SESSION['cart'];
$total = 0;

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = (int)($_POST['product_id'] ?? $_POST['id'] ?? 0);
    $quantity = (int)($_POST['qty'] ?? $_POST['quantity'] ?? 1);
    
    if (($action === 'add' || $action === 'quick_add') && $product_id > 0) {
        try {
            $product = $productRepo->getProductById($product_id);
            if ($product) {
                if (!isset($cart[$product_id])) {
                    $cart[$product_id] = ['quantity' => 0, 'product' => $product];
                }
                $cart[$product_id]['quantity'] += $quantity;
                $_SESSION['cart'] = $cart;
                $_SESSION['cart_message'] = 'Product added to cart successfully!';
            }
        } catch (Exception $e) {
            $_SESSION['cart_message'] = 'Error adding product to cart.';
        }
        header('Location: cart.php');
        exit;
    }
    
    if ($action === 'remove' && $product_id > 0) {
        if (isset($cart[$product_id])) {
            unset($cart[$product_id]);
            $_SESSION['cart'] = $cart;
            $_SESSION['cart_message'] = 'Product removed from cart.';
        } else {
            $_SESSION['cart_message'] = 'Product not found in cart.';
        }
        header('Location: cart.php');
        exit;
    }
    
    if ($action === 'update' && $product_id > 0) {
        $quantity = (int)($_POST['quantity'] ?? 0);
        if ($quantity > 0) {
            if (isset($cart[$product_id])) {
                $cart[$product_id]['quantity'] = $quantity;
                $_SESSION['cart'] = $cart;
                $_SESSION['cart_message'] = 'Quantity updated successfully.';
            }
        } else {
            if (isset($cart[$product_id])) {
                unset($cart[$product_id]);
                $_SESSION['cart'] = $cart;
                $_SESSION['cart_message'] = 'Product removed from cart.';
            }
        }
        header('Location: cart.php');
        exit;
    }
    
    $_SESSION['cart_message'] = "Invalid cart action.";
    header('Location: cart.php');
    exit;
}
?>

<?php include __DIR__ . '/includes/header.php'; ?>

<h1>Shopping Cart</h1>

<?php if (isset($_SESSION['cart_message'])): ?>
  <div style="padding: 15px; margin: 20px 0; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; color: #155724;">
    <?php echo htmlspecialchars($_SESSION['cart_message']); ?>
  </div>
  <?php unset($_SESSION['cart_message']); ?>
<?php endif; ?>

<?php if (empty($cart)): ?>
  <p>Your cart is empty. <a href="products.php">Continue shopping</a></p>
<?php else: ?>
  <table class="cart-table">
    <thead>
      <tr>
        <th>Product</th>
        <th>Price</th>
        <th>Quantity</th>
        <th>Total</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($cart as $id => $item): ?>
        <?php $product = $productRepo->getProductById($id); ?>
        <?php if ($product): ?>
          <?php $itemTotal = $product['price'] * $item['quantity']; $total += $itemTotal; ?>
          <tr>
            <td>
              <a href="product.php?id=<?php echo (int)$id; ?>">
                <?php echo htmlspecialchars($product['name']); ?>
              </a>
            </td>
            <td><?php echo number_format($product['price'], 0, ',', ' '); ?> XAF</td>
            <td>
              <form method="post" style="display: inline;">
                <input type="hidden" name="product_id" value="<?php echo (int)$id; ?>">
                <input type="hidden" name="action" value="update">
                <input type="number" name="quantity" value="<?php echo (int)$item['quantity']; ?>" min="1" class="qty">
                <button type="submit">Update</button>
              </form>
            </td>
            <td><?php echo number_format($itemTotal, 0, ',', ' '); ?> XAF</td>
            <td>
              <form method="post" style="display: inline;">
                <input type="hidden" name="product_id" value="<?php echo (int)$id; ?>">
                <input type="hidden" name="action" value="remove">
                <button type="submit">Remove</button>
              </form>
            </td>
          </tr>
        <?php endif; ?>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="cart-actions">
    <p><strong>Total: <?php echo number_format($total, 0, ',', ' '); ?> XAF</strong></p>
    <a href="checkout.php" class="btn">Proceed to Checkout</a>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

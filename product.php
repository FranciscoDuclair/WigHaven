<?php include __DIR__ . '/includes/header.php'; ?>
<?php 
require_once __DIR__ . '/data/products_db.php';

// Initialize ProductRepository
$productRepo = new ProductRepository();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = $productRepo->getProductById($id);

// Get related products (same category, excluding current product)
$related_products = [];
if ($product) {
    $all_category_products = $productRepo->getProductsByCategory($product['category_key']);
    $related_products = array_filter($all_category_products, function($p) use ($product) {
        return $p['id'] !== $product['id'];
    });
    // Limit to 4 related products
    $related_products = array_slice($related_products, 0, 4);
}
?>

<?php if (!$product): ?>
  <p>Product not found. <a href="/products.php">Go back</a></p>
<?php else: ?>
  <div class="product-layout" style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; max-width: 1200px; margin: 0 auto; padding: 20px;">
    <div style="text-align: center;">
      <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" 
           style="width: 100%; max-width: 500px; height: auto; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
    </div>
    <div>
      <div style="margin-bottom: 16px;">
        <a href="products.php?category=<?php echo htmlspecialchars($product['category_key']); ?>" style="color: #e91e63; text-decoration: none; font-size: 14px; font-weight: 500;">
          ← Back to <?php echo htmlspecialchars($product['category_name']); ?>
        </a>
      </div>
      
      <h1 style="font-size: 28px; margin: 10px 0; color: #333;"><?php echo htmlspecialchars($product['name']); ?></h1>
      
      <div style="margin: 16px 0; display: flex; align-items: center; gap: 10px;">
        <div style="color: #f90; font-size: 18px;">★★★★★</div>
        <span style="color: #666;"><?php echo $product['rating']; ?> (<?php echo $product['reviews']; ?> reviews)</span>
      </div>
      
      <p style="font-size: 32px; font-weight: bold; color: #e91e63; margin: 20px 0;"><?php echo number_format($product['price'], 0, ',', ' '); ?> XAF</p>
      
      <div style="margin: 16px 0; padding: 16px; background: #f9f9f9; border-radius: 6px;">
        <h3>Product Details</h3>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 14px;">
          <div><strong>Color:</strong> <?php echo htmlspecialchars($product['color']); ?></div>
          <div><strong>Material:</strong> <?php echo htmlspecialchars($product['material']); ?></div>
          <div><strong>Length:</strong> <?php echo htmlspecialchars($product['length']); ?></div>
          <div><strong>In Stock:</strong> <?php echo $product['in_stock']; ?> units</div>
        </div>
      </div>
      
      <div style="margin: 20px 0; padding: 20px; background: #fff; border: 1px solid #e0e0e0; border-radius: 8px;">
        <h3 style="margin-bottom: 15px; color: #333;">Product Description</h3>
        <p style="line-height: 1.6; color: #555;"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
        
        <?php if (!empty($product['key_features'])): ?>
        <div style="margin-top: 20px;">
          <h4 style="margin-bottom: 10px; color: #333;">Key Features:</h4>
          <ul style="margin: 0; padding-left: 20px; color: #555;">
            <?php 
            $features = explode(',', $product['key_features']);
            foreach ($features as $feature): 
            ?>
              <li style="margin-bottom: 5px;"><?php echo trim(htmlspecialchars($feature)); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>
      </div>

      <form class="add-to-cart" method="post" action="cart.php" style="margin: 20px 0;">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="id" value="<?php echo (int)$product['id']; ?>">
        <div style="margin: 16px 0; display: flex; align-items: center; gap: 15px;">
          <label style="display: flex; align-items: center; gap: 8px; font-weight: bold;">
            Quantity:
            <input class="qty" name="qty" type="number" min="1" max="<?php echo $product['in_stock']; ?>" value="1" 
                   style="width: 80px; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
          </label>
          <span style="color: #666; font-size: 14px;">(<?php echo $product['in_stock']; ?> available)</span>
        </div>
        <div style="display: flex; gap: 10px; align-items: center;">
          <button type="submit" class="btn" 
                  style="background: #e91e63; color: white; padding: 12px 24px; border: none; border-radius: 6px; font-size: 16px; cursor: pointer; transition: background 0.3s;">
            Add to Cart
          </button>
          <button type="button" onclick="window.location.href='checkout.php?direct=<?php echo $product['id']; ?>'" 
                  class="btn" style="background: #4caf50; color: white; padding: 12px 24px; border: none; border-radius: 6px; font-size: 16px; cursor: pointer;">
            Buy Now
          </button>
        </div>
      </form>
    </div>
  </div>
  
  <!-- Related Products -->
  <?php if (!empty($related_products)): ?>
    <div style="margin-top: 48px; max-width: 1200px; margin-left: auto; margin-right: auto; padding: 0 20px;">
      <h2 style="text-align: center; margin-bottom: 30px; color: #333;">You May Also Like</h2>
      <div class="product-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
        <?php foreach ($related_products as $related): ?>
          <div class="product-card" style="background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: transform 0.2s;">
            <a href="product.php?id=<?php echo (int)$related['id']; ?>" style="text-decoration: none; color: inherit;">
              <div class="product-image" style="height: 280px; overflow: hidden;">
                <img src="<?php echo htmlspecialchars($related['image']); ?>" alt="<?php echo htmlspecialchars($related['name']); ?>" 
                     style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s;">
              </div>
              <div class="product-info" style="padding: 15px;">
                <h3 style="font-size: 16px; margin: 0 0 8px 0; height: 40px; overflow: hidden; line-height: 1.3;"><?php echo htmlspecialchars($related['name']); ?></h3>
                <p style="font-size: 13px; color: #666; margin: 8px 0; height: 32px; overflow: hidden;"><?php echo htmlspecialchars($related['short']); ?></p>
                <div style="margin: 8px 0; font-size: 12px; color: #888;">
                  <span><?php echo htmlspecialchars($related['color']); ?> • </span>
                  <span><?php echo htmlspecialchars($related['material']); ?></span>
                </div>
                <p style="font-size: 18px; font-weight: bold; color: #e91e63; margin: 10px 0;"><?php echo number_format($related['price'], 0, ',', ' '); ?> XAF</p>
              </div>
            </a>
            <div style="padding: 0 15px 15px;">
              <div style="display: flex; gap: 8px;">
                <a href="product.php?id=<?php echo (int)$related['id']; ?>" 
                   style="flex: 1; background: #e91e63; color: white; padding: 8px 12px; text-align: center; text-decoration: none; border-radius: 4px; font-size: 14px;">
                  View Details
                </a>
                <form method="post" action="cart.php" style="flex: 1;">
                  <input type="hidden" name="id" value="<?php echo (int)$related['id']; ?>">
                  <input type="hidden" name="qty" value="1">
                  <button type="submit" name="action" value="add" 
                          style="width: 100%; background: #4caf50; color: white; padding: 8px 12px; border: none; border-radius: 4px; font-size: 14px; cursor: pointer;">
                    Quick Add
                  </button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>


<?php
/**
 * Minimal Products Page - Bulletproof Version
 * No external dependencies, direct database connection
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't show errors to users
ini_set('log_errors', 1);

// Simple database connection
try {
    $pdo = new PDO('mysql:host=localhost;dbname=u535806934_wighaven', 'u535806934_wighaven', '@Lebao666');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('Database connection failed. Please try again later.');
}

// Get category filter
$categoryFilter = isset($_GET["category"]) ? trim($_GET["category"]) : "";

// Get products
try {
    if ($categoryFilter) {
        $stmt = $pdo->prepare("
            SELECT p.*, c.name as category_name 
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            WHERE c.key = ? 
            ORDER BY p.name
        ");
        $stmt->execute([$categoryFilter]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $categoryStmt = $pdo->prepare("SELECT * FROM categories WHERE `key` = ?");
        $categoryStmt->execute([$categoryFilter]);
        $currentCategory = $categoryStmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->query("
            SELECT p.*, c.name as category_name 
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            ORDER BY p.name
        ");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $currentCategory = null;
    }
    
    // Get all categories for navigation
    $categoriesStmt = $pdo->query("
        SELECT c.*, COUNT(p.id) as product_count 
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        GROUP BY c.id 
        ORDER BY c.name
    ");
    $categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $products = [];
    $categories = [];
    $currentCategory = null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $currentCategory ? htmlspecialchars($currentCategory['name']) . ' - ' : ''; ?>Wig Haven</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background: #f8f9fa; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        
        /* Header */
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px 0; margin-bottom: 30px; }
        .header h1 { text-align: center; font-size: 2.5em; margin-bottom: 10px; }
        .header p { text-align: center; opacity: 0.9; }
        
        /* Navigation */
        .nav { background: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .nav a { display: inline-block; padding: 8px 16px; margin: 3px; text-decoration: none; border-radius: 4px; font-size: 14px; }
        .nav a.active { background: #007bff; color: white; }
        .nav a:not(.active) { background: #e9ecef; color: #495057; }
        .nav a:hover { background: #007bff; color: white; }
        
        /* Breadcrumb */
        .breadcrumb { background: #e9ecef; padding: 10px 15px; border-radius: 6px; margin-bottom: 20px; }
        .breadcrumb a { color: #007bff; text-decoration: none; }
        
        /* Products Grid */
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; margin: 20px 0; }
        .product-card { background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: transform 0.2s; }
        .product-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .product-image { width: 100%; height: 250px; object-fit: cover; }
        .product-info { padding: 15px; }
        .product-name { font-size: 16px; font-weight: 600; margin-bottom: 8px; color: #333; }
        .product-price { font-size: 18px; font-weight: bold; color: #e91e63; margin-bottom: 8px; }
        .product-stock { color: #4CAF50; font-size: 14px; margin-bottom: 10px; }
        .product-actions { display: flex; gap: 8px; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; text-decoration: none; text-align: center; cursor: pointer; font-size: 14px; }
        .btn-primary { background: #007bff; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn:hover { opacity: 0.9; }
        
        /* Empty state */
        .empty-state { text-align: center; padding: 60px 20px; background: white; border-radius: 8px; }
        .empty-state h3 { color: #666; margin-bottom: 10px; }
        .empty-state p { color: #888; margin-bottom: 20px; }
        
        /* Responsive */
        @media (max-width: 768px) {
            .products-grid { grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px; }
            .product-actions { flex-direction: column; }
            .nav a { font-size: 12px; padding: 6px 12px; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>🌟 Wig Haven</h1>
            <p>Premium Quality Wigs for Every Style</p>
        </div>
    </div>
    
    <div class="container">
        <!-- Breadcrumb -->
        <?php if ($currentCategory): ?>
            <div class="breadcrumb">
                <a href="products.php">All Products</a>
                <span style="margin: 0 8px;">›</span>
                <span><?php echo htmlspecialchars($currentCategory['name']); ?></span>
            </div>
        <?php endif; ?>
        
        <!-- Navigation -->
        <div class="nav">
            <a href="products.php" class="<?php echo !$categoryFilter ? 'active' : ''; ?>">All Products</a>
            <?php foreach ($categories as $category): ?>
                <?php if ($category['product_count'] > 0): ?>
                    <a href="products.php?category=<?php echo urlencode($category['key']); ?>" 
                       class="<?php echo ($categoryFilter === $category['key']) ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($category['name']); ?> (<?php echo $category['product_count']; ?>)
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        
        <!-- Category Header -->
        <?php if ($currentCategory): ?>
            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                <h2 style="margin-bottom: 8px;"><?php echo htmlspecialchars($currentCategory['name']); ?></h2>
                <p style="opacity: 0.9;">
                    <?php echo count($products); ?> premium wigs available
                    <?php if ($currentCategory['description']): ?>
                        • <?php echo htmlspecialchars($currentCategory['description']); ?>
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>
        
        <!-- Products Grid -->
        <?php if (!empty($products)): ?>
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <img src="<?php echo htmlspecialchars($product['image'] ?: '/images/placeholder.jpg'); ?>" 
                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                             class="product-image"
                             onerror="this.src='/images/placeholder.jpg'">
                        
                        <div class="product-info">
                            <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                            <div class="product-price">❤️ <?php echo number_format($product['price'], 0); ?> XAF</div>
                            <div class="product-stock">📦 <?php echo $product['in_stock'] ?? 0; ?> in stock</div>
                            
                            <div class="product-actions">
                                <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-primary" style="flex: 1;">View Details</a>
                                <form method="post" action="cart.php" style="flex: 1;">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <input type="hidden" name="action" value="add">
                                    <input type="submit" value="Add to Cart" class="btn btn-success" style="width: 100%;">
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>No Products Found</h3>
                <p>
                    <?php if ($categoryFilter): ?>
                        No products available in this category yet.
                    <?php else: ?>
                        No products available at the moment.
                    <?php endif; ?>
                </p>
                <a href="products.php" class="btn btn-primary">View All Products</a>
            </div>
        <?php endif; ?>
        
        <!-- Footer -->
        <div style="text-align: center; margin: 40px 0; padding: 20px; background: white; border-radius: 8px;">
            <p style="color: #666;">
                <a href="/" style="color: #007bff; text-decoration: none;">🏠 Homepage</a> | 
                <a href="products.php" style="color: #007bff; text-decoration: none;">🛍️ All Products</a> | 
                <a href="cart.php" style="color: #007bff; text-decoration: none;">🛒 Cart</a>
            </p>
            <p style="color: #888; font-size: 14px; margin-top: 10px;">
                © 2024 Wig Haven - Premium Quality Wigs
            </p>
        </div>
    </div>
</body>
</html>

<?php
/**
 * Fixed Products Page - Works with Production Database
 */

// Include production configuration
require_once __DIR__ . '/config/production.php';
require_once __DIR__ . '/database/database_production.php';

// Pagination settings
$productsPerPage = 12;
$page = isset($_GET["page"]) ? max(1, intval($_GET["page"])) : 1;
$offset = ($page - 1) * $productsPerPage;

// Get category filter
$categoryFilter = isset($_GET["category"]) ? trim($_GET["category"]) : "";

try {
    $db = Database::getInstance();
    
    // Get all categories with product counts
    $categoriesQuery = "
        SELECT c.*, COUNT(p.id) as product_count 
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        GROUP BY c.id, c.key, c.name, c.description, c.parent_id, c.created_at
        ORDER BY c.name
    ";
    $categories = $db->fetchAll($categoriesQuery);
    
    // Get current category info
    $currentCategory = null;
    if ($categoryFilter) {
        $currentCategory = $db->fetchOne("SELECT * FROM categories WHERE `key` = ?", [$categoryFilter]);
    }
    
    // Get products based on filter
    if ($categoryFilter && $currentCategory) {
        $productsQuery = "
            SELECT p.*, c.name as category_name, p.in_stock as stock_quantity
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            WHERE c.key = ? 
            ORDER BY p.name 
            LIMIT ? OFFSET ?
        ";
        $products = $db->fetchAll($productsQuery, [$categoryFilter, $productsPerPage, $offset]);
        
        $countQuery = "
            SELECT COUNT(p.id) as total 
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            WHERE c.key = ?
        ";
        $totalProducts = $db->fetchOne($countQuery, [$categoryFilter])['total'];
    } else {
        $productsQuery = "
            SELECT p.*, c.name as category_name, p.in_stock as stock_quantity
            FROM products p 
            JOIN categories c ON p.category_id = c.id 
            ORDER BY p.name 
            LIMIT ? OFFSET ?
        ";
        $products = $db->fetchAll($productsQuery, [$productsPerPage, $offset]);
        
        $totalProducts = $db->fetchOne("SELECT COUNT(*) as total FROM products")['total'];
    }
    
    $totalPages = ceil($totalProducts / $productsPerPage);
    
} catch (Exception $e) {
    error_log("Products page error: " . $e->getMessage());
    $products = [];
    $categories = [];
    $totalProducts = 0;
    $totalPages = 0;
}

include __DIR__ . "/includes/header.php";
?>

<div class="container">
    <h1>Our Wig Collection</h1>
    
    <!-- Breadcrumb Navigation -->
    <?php if ($categoryFilter && $currentCategory): ?>
        <div class="breadcrumb" style="margin: 15px 0; padding: 10px; background: #f8f9fa; border-radius: 6px;">
            <a href="products.php" style="color: #007bff; text-decoration: none;">All Products</a>
            <span style="margin: 0 8px; color: #6c757d;">›</span>
            <span style="color: #495057; font-weight: 600;"><?php echo htmlspecialchars($currentCategory['name']); ?></span>
        </div>
    <?php endif; ?>
    
    <!-- Category Navigation -->
    <div class="category-navigation" style="margin: 20px 0;">
        <div style="margin-bottom: 15px;">
            <a href="products.php" class="btn <?php echo !$categoryFilter ? "btn-primary" : "btn-outline-primary"; ?>" style="margin: 3px;">All Products</a>
            <?php foreach ($categories as $category): ?>
                <?php if ($category['product_count'] > 0): ?>
                    <a href="products.php?category=<?php echo urlencode($category['key']); ?>" 
                       class="btn <?php echo ($categoryFilter === $category['key']) ? "btn-primary" : "btn-outline-primary"; ?>"
                       style="margin: 3px;"><?php echo htmlspecialchars($category['name']); ?> (<?php echo $category['product_count']; ?>)</a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Results Summary -->
    <?php if ($categoryFilter && $currentCategory): ?>
        <div class="results-summary" style="margin: 20px 0; padding: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 8px;">
            <h3 style="margin: 0 0 8px 0; font-size: 18px;">
                <?php echo htmlspecialchars($currentCategory['name']); ?> Collection
            </h3>
            <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                <?php echo $totalProducts; ?> premium wigs available
                <?php if ($currentCategory['description']): ?>
                    • <?php echo htmlspecialchars($currentCategory['description']); ?>
                <?php endif; ?>
            </p>
        </div>
    <?php endif; ?>
    
    <!-- Products Grid -->
    <?php if (!empty($products)): ?>
        <div class="product-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; margin: 30px 0;">
            <?php foreach ($products as $product): ?>
                <div class="product-card" style="border: 1px solid #ddd; border-radius: 8px; overflow: hidden; position: relative; background: white; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: transform 0.2s;">
                    <img src="<?php echo htmlspecialchars($product["image"] ?: "/images/placeholder.jpg"); ?>" 
                         alt="<?php echo htmlspecialchars($product["name"]); ?>" 
                         style="width: 100%; height: 300px; object-fit: cover;"
                         onerror="this.src='/images/placeholder.jpg'">
                    
                    <div class="product-info" style="padding: 15px;">
                        <h3 style="margin: 0 0 8px 0; font-size: 16px; color: #333; font-weight: 600;">
                            <?php echo htmlspecialchars($product["name"]); ?>
                        </h3>
                        
                        <p class="price" style="font-size: 18px; font-weight: bold; color: #e91e63; margin: 5px 0;">
                            ❤️ <?php echo number_format($product["price"], 0); ?> XAF
                        </p>
                        
                        <?php if (isset($product["rating"]) && $product["rating"] > 0): ?>
                            <div class="rating" style="margin: 5px 0;">
                                <?php 
                                $rating = floatval($product["rating"]);
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= $rating ? "⭐" : "☆";
                                }
                                ?>
                                <span style="color: #666; font-size: 14px;">
                                    <?php echo $rating; ?> (<?php echo $product["reviews"] ?? 0; ?> reviews)
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        <p class="stock-info" style="color: #4CAF50; font-size: 14px; margin: 5px 0;">
                            📦 <?php echo $product["stock_quantity"] ?? $product["in_stock"] ?? 0; ?> in stock
                        </p>
                        
                        <div class="product-actions" style="margin-top: 15px; display: flex; gap: 8px;">
                            <a href="product.php?id=<?php echo $product["id"]; ?>" 
                               class="btn btn-outline-primary" 
                               style="flex: 1; text-align: center; padding: 8px 12px; text-decoration: none; border: 1px solid #007bff; color: #007bff; border-radius: 4px;">
                               View Details
                            </a>
                            
                            <form method="post" action="cart.php" style="flex: 1;">
                                <input type="hidden" name="product_id" value="<?php echo $product["id"]; ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="submit" value="Add to Cart" 
                                       style="width: 100%; padding: 8px 12px; background: #4CAF50; color: white; border: none; border-radius: 4px; cursor: pointer;">
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 40px; background: #f8f9fa; border-radius: 8px; margin: 20px 0;">
            <h3 style="color: #666;">No products found</h3>
            <p style="color: #888;">
                <?php if ($categoryFilter): ?>
                    No products available in this category yet.
                <?php else: ?>
                    No products available at the moment.
                <?php endif; ?>
            </p>
            <a href="products.php" class="btn btn-primary">View All Products</a>
        </div>
    <?php endif; ?>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination" style="text-align: center; margin: 40px 0;">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?><?php echo $categoryFilter ? "&category=" . urlencode($categoryFilter) : ""; ?>" 
                   class="btn btn-outline-primary">← Previous</a>
            <?php endif; ?>
            
            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <a href="?page=<?php echo $i; ?><?php echo $categoryFilter ? "&category=" . urlencode($categoryFilter) : ""; ?>" 
                   class="btn <?php echo $i === $page ? "btn-primary" : "btn-outline-primary"; ?>"
                   style="margin: 0 2px;"><?php echo $i; ?></a>
            <?php endfor; ?>
            
            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?><?php echo $categoryFilter ? "&category=" . urlencode($categoryFilter) : ""; ?>" 
                   class="btn btn-outline-primary">Next →</a>
            <?php endif; ?>
        </div>
        
        <p style="text-align: center; color: #666;">
            Showing <?php echo ($offset + 1); ?>-<?php echo min($offset + $productsPerPage, $totalProducts); ?> 
            of <?php echo $totalProducts; ?> products
        </p>
    <?php endif; ?>
</div>

<style>
.btn {
    display: inline-block;
    padding: 8px 16px;
    margin: 2px;
    text-decoration: none;
    border-radius: 4px;
    font-size: 14px;
    font-weight: 500;
    text-align: center;
    cursor: pointer;
    border: 1px solid transparent;
    transition: all 0.2s;
}

.btn-primary {
    background-color: #007bff;
    color: white;
    border-color: #007bff;
}

.btn-outline-primary {
    color: #007bff;
    border-color: #007bff;
    background-color: transparent;
}

.btn-outline-primary:hover {
    background-color: #007bff;
    color: white;
}

.product-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

@media (max-width: 768px) {
    .product-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 15px;
    }
    
    .product-actions {
        flex-direction: column;
    }
    
    .category-navigation .btn {
        font-size: 12px;
        padding: 6px 12px;
    }
}
</style>

<?php include __DIR__ . "/includes/footer.php"; ?>

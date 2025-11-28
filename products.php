<?php
require_once "data/products_db.php";
require_once "data/categories.php";

$productRepo = new ProductRepository();
$categories = include "data/categories.php";

// Pagination settings - 12 products per page for better loading
$productsPerPage = 12;
$page = isset($_GET["page"]) ? max(1, intval($_GET["page"])) : 1;
$offset = ($page - 1) * $productsPerPage;

// Get category filter and decode URL encoding
$categoryFilter = isset($_GET["category"]) ? urldecode($_GET["category"]) : "";

// Get category hierarchy for navigation
$categoryHierarchy = $productRepo->getCategoryHierarchy();

// Get current category info for breadcrumbs
$currentCategory = null;
$currentParentCategory = null;
if ($categoryFilter) {
    $currentCategory = $productRepo->getCategoryByKey($categoryFilter);
    if ($currentCategory && $currentCategory['parent_id']) {
        $currentParentCategory = $productRepo->getCategoryById($currentCategory['parent_id']);
    }
}

// Get products with pagination
if ($categoryFilter) {
    $products = $productRepo->getProductsByCategory($categoryFilter, $productsPerPage, $offset);
    $totalProducts = $productRepo->countProductsByCategory($categoryFilter);
} else {
    $products = $productRepo->getProductsPaginated($productsPerPage, $offset);
    $totalProducts = $productRepo->countProducts();
}

$totalPages = ceil($totalProducts / $productsPerPage);

include __DIR__ . "/includes/header.php";
?>

<div class="container">
    <h1>Our Wig Collection</h1>
    
    <!-- Breadcrumb Navigation -->
    <?php if ($categoryFilter): ?>
        <div class="breadcrumb" style="margin: 15px 0; padding: 10px; background: #f8f9fa; border-radius: 6px;">
            <a href="products.php" style="color: #007bff; text-decoration: none;">All Products</a>
            <?php if ($currentParentCategory): ?>
                <span style="margin: 0 8px; color: #6c757d;">›</span>
                <a href="products.php?category=<?php echo urlencode($currentParentCategory['key']); ?>" 
                   style="color: #007bff; text-decoration: none;"><?php echo htmlspecialchars($currentParentCategory['name']); ?></a>
            <?php endif; ?>
            <?php if ($currentCategory): ?>
                <span style="margin: 0 8px; color: #6c757d;">›</span>
                <span style="color: #495057; font-weight: 600;"><?php echo htmlspecialchars($currentCategory['name']); ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <!-- Enhanced Category Navigation -->
    <div class="category-navigation" style="margin: 20px 0;">
        <!-- Main Categories -->
        <div style="margin-bottom: 15px;">
            <a href="products.php" class="btn <?php echo !$categoryFilter ? "active" : ""; ?>" style="margin: 3px;">All Products</a>
            <?php foreach ($categoryHierarchy as $categoryData): ?>
                <?php $category = $categoryData['category']; ?>
                <?php $isActive = ($categoryFilter === $category['key']) || (strpos($categoryFilter, $category['key'] . '/') === 0); ?>
                <a href="products.php?category=<?php echo urlencode($category['key']); ?>" 
                   class="btn <?php echo $isActive ? "active" : ""; ?>"
                   style="margin: 3px;"><?php echo htmlspecialchars($category['name']); ?> (<?php echo $categoryData['product_count']; ?>)</a>
            <?php endforeach; ?>
        </div>
        
        <!-- Subcategories for Active Category -->
        <?php if ($categoryFilter): ?>
            <?php 
            $activeMainCategory = null;
            foreach ($categoryHierarchy as $categoryData) {
                if ($categoryFilter === $categoryData['category']['key'] || strpos($categoryFilter, $categoryData['category']['key'] . '/') === 0) {
                    $activeMainCategory = $categoryData;
                    break;
                }
            }
            ?>
            <?php if ($activeMainCategory && !empty($activeMainCategory['subcategories'])): ?>
                <div class="subcategory-nav" style="background: #e9ecef; padding: 15px; border-radius: 8px; margin-top: 10px;">
                    <h4 style="margin: 0 0 10px 0; color: #495057; font-size: 16px;">
                        <?php echo htmlspecialchars($activeMainCategory['category']['name']); ?> Subcategories:
                    </h4>
                    <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                        <a href="products.php?category=<?php echo urlencode($activeMainCategory['category']['key']); ?>" 
                           class="btn btn-sm <?php echo $categoryFilter === $activeMainCategory['category']['key'] ? "active" : ""; ?>"
                           style="font-size: 14px;">All <?php echo htmlspecialchars($activeMainCategory['category']['name']); ?></a>
                        <?php foreach ($activeMainCategory['subcategories'] as $subData): ?>
                            <?php $sub = $subData['category']; ?>
                            <a href="products.php?category=<?php echo urlencode($sub['key']); ?>" 
                               class="btn btn-sm <?php echo $categoryFilter === $sub['key'] ? "active" : ""; ?>"
                               style="font-size: 14px;"><?php echo htmlspecialchars($sub['name']); ?> (<?php echo $subData['product_count']; ?>)</a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <!-- Results Summary -->
    <?php if ($categoryFilter && $currentCategory): ?>
        <div class="results-summary" style="margin: 20px 0; padding: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 8px;">
            <h3 style="margin: 0 0 8px 0; font-size: 18px;">
                <?php echo htmlspecialchars($currentCategory['name']); ?> Collection
            </h3>
            <p style="margin: 0; opacity: 0.9; font-size: 14px;">
                <?php echo $totalProducts; ?> premium wigs available • 
                <?php echo htmlspecialchars($currentCategory['description'] ?: 'Discover our curated selection'); ?>
            </p>
        </div>
    <?php endif; ?>
    
    <!-- Products Grid -->
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <div class="product-card">
                <!-- Progressive Enhancement: noscript fallback -->
                <noscript>
                    <img src="<?php echo htmlspecialchars($product["image"] ?: "/images/placeholder.jpg"); ?>" 
                         alt="<?php echo htmlspecialchars($product["name"]); ?>" 
                         class="product-image">
                </noscript>
                <img src="<?php echo htmlspecialchars($product["image"] ?: "/images/placeholder.jpg"); ?>" 
                     alt="<?php echo htmlspecialchars($product["name"]); ?>" 
                     class="product-image"
                     style="filter: contrast(1.1) brightness(1.05); image-rendering: -webkit-optimize-contrast;"
                     onerror="this.src='/images/placeholder.jpg'">
                <div class="product-info" style="position: absolute; bottom: 0; left: 0; right: 0; background: rgba(255,255,255,0.95); backdrop-filter: blur(5px); padding: 15px; z-index: 10;">
                    <h3 style="margin: 0 0 8px 0; font-size: 16px; color: #333; font-weight: 600;"><?php echo htmlspecialchars($product["name"]); ?></h3>
                    <p class="price" style="font-size: 18px; font-weight: bold; color: #e91e63; margin: 5px 0;"><?php echo number_format($product["price"], 0); ?> XAF</p>
                    <p class="stock-info" style="color: #4CAF50; font-size: 14px; margin: 5px 0;">
                        📦 <?php echo $product["stock_quantity"]; ?> in stock
                    </p>
                    <div class="product-actions" style="margin-top: 10px; display: flex; gap: 5px;">
                        <a href="product.php?id=<?php echo $product["id"]; ?>" class="btn" style="flex: 1; text-align: center;">View Details</a>
                        <!-- Progressive Enhancement: Form works without JavaScript -->
                        <form method="post" action="cart.php" class="cart-form" style="flex: 1;">
                            <input type="hidden" name="product_id" value="<?php echo $product["id"]; ?>">
                            <input type="hidden" name="action" value="add">
                            <input type="submit" value="Add to Cart" class="btn" style="background: #4CAF50; width: 100%;">
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination" style="text-align: center; margin: 40px 0;">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?><?php echo $categoryFilter ? "&category=" . urlencode($categoryFilter) : ""; ?>" class="btn">← Previous</a>
            <?php endif; ?>
            
            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <a href="?page=<?php echo $i; ?><?php echo $categoryFilter ? "&category=" . urlencode($categoryFilter) : ""; ?>" 
                   class="btn <?php echo $i === $page ? "active" : ""; ?>"
                   style="margin: 0 2px;"><?php echo $i; ?></a>
            <?php endfor; ?>
            
            <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?><?php echo $categoryFilter ? "&category=" . urlencode($categoryFilter) : ""; ?>" class="btn">Next →</a>
            <?php endif; ?>
        </div>
        
        <p style="text-align: center; color: #666;">
            Showing <?php echo ($offset + 1); ?>-<?php echo min($offset + $productsPerPage, $totalProducts); ?> 
            of <?php echo $totalProducts; ?> products
        </p>
    <?php endif; ?>
</div>

<script src="assets/js/lazy-load.js"></script>
<?php include __DIR__ . "/includes/footer.php"; ?>

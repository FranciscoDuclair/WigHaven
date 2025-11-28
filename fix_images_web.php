<?php
/**
 * Web-based Product Image Fix Script
 * Upload this file to your website root and run it via browser
 */

// Include production configuration
require_once __DIR__ . '/config/production.php';
require_once __DIR__ . '/database/database_production.php';

// Simple authentication (remove after use)
$auth_key = isset($_GET['key']) ? $_GET['key'] : '';
if ($auth_key !== 'fix_images_2024') {
    die('Access denied. Use: ?key=fix_images_2024');
}

function getImagesFromFolder($folderPath) {
    $images = [];
    if (is_dir($folderPath)) {
        $files = scandir($folderPath);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            
            $fullPath = $folderPath . '/' . $file;
            if (is_file($fullPath)) {
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                    $images[] = $file;
                }
            } elseif (is_dir($fullPath)) {
                $subImages = getImagesFromFolder($fullPath);
                foreach ($subImages as $subImage) {
                    $images[] = $file . '/' . $subImage;
                }
            }
        }
    }
    return $images;
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Wig Haven - Fix Product Images</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
        .info { color: #17a2b8; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; }
        .btn { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .btn:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎯 Wig Haven - Product Image Fix</h1>
        <p><strong>Date:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
        <p><strong>Website:</strong> <?php echo $_SERVER['HTTP_HOST']; ?></p>
        
        <hr>
        
        <?php
        try {
            $db = Database::getInstance();
            
            echo "<h2>1. 🔍 Checking Database Connection</h2>";
            if ($db->healthCheck()) {
                echo "<p class='success'>✅ Database connection successful</p>";
            } else {
                throw new Exception("Database health check failed");
            }
            
            echo "<h2>2. 📁 Scanning Image Folders</h2>";
            
            $documentRoot = $_SERVER['DOCUMENT_ROOT'];
            $imageBasePath = $documentRoot . '/images';
            
            echo "<p><strong>Image path:</strong> {$imageBasePath}</p>";
            
            if (!is_dir($imageBasePath)) {
                echo "<p class='error'>❌ Images directory not found!</p>";
                echo "<p>Please upload your images folder to the website root.</p>";
                exit;
            }
            
            $categoryFolders = [
                'bob' => 'bob',
                'curly' => 'curly', 
                'straight' => 'straight',
                'lace-front' => 'lace-front',
                'colored' => 'colored',
                'human-hair' => 'human-hair',
                'synthetic' => 'synthetic',
                'short' => 'short',
                'long' => 'long',
                'wavy' => 'wavy'
            ];
            
            $updatedCount = 0;
            $totalImages = 0;
            
            echo "<h3>📊 Image Inventory:</h3>";
            echo "<ul>";
            
            foreach ($categoryFolders as $categoryKey => $folderName) {
                $folderPath = $imageBasePath . '/' . $folderName;
                $images = getImagesFromFolder($folderPath);
                
                if (empty($images)) {
                    echo "<li class='warning'>⚠ {$folderName}: No images found</li>";
                    continue;
                }
                
                $totalImages += count($images);
                echo "<li class='success'>✅ {$folderName}: " . count($images) . " images</li>";
            }
            echo "</ul>";
            
            echo "<p><strong>Total images found:</strong> {$totalImages}</p>";
            
            if ($totalImages == 0) {
                echo "<p class='error'>❌ No images found! Please upload your image folders.</p>";
                exit;
            }
            
            echo "<h2>3. 🔄 Updating Product Images</h2>";
            
            foreach ($categoryFolders as $categoryKey => $folderName) {
                $folderPath = $imageBasePath . '/' . $folderName;
                $images = getImagesFromFolder($folderPath);
                
                if (empty($images)) continue;
                
                // Get products for this category
                $products = $db->fetchAll(
                    "SELECT p.id, p.name, c.key as category_key FROM products p 
                     JOIN categories c ON p.category_id = c.id 
                     WHERE c.key = ?", 
                    [$categoryKey]
                );
                
                if (empty($products)) {
                    echo "<p class='info'>ℹ No products found for category: {$categoryKey}</p>";
                    continue;
                }
                
                echo "<h4>📂 {$folderName} Category:</h4>";
                echo "<ul>";
                
                foreach ($products as $index => $product) {
                    $imageIndex = $index % count($images);
                    $imagePath = "/images/{$folderName}/" . $images[$imageIndex];
                    
                    $db->update('products', 
                        ['image' => $imagePath], 
                        'id = :id', 
                        ['id' => $product['id']]
                    );
                    
                    echo "<li class='success'>✅ {$product['name']} → {$imagePath}</li>";
                    $updatedCount++;
                }
                echo "</ul>";
            }
            
            echo "<h2>4. ✅ Final Verification</h2>";
            
            $allProducts = $db->fetchAll("SELECT id, name, image FROM products");
            $validImages = 0;
            $missingImages = 0;
            
            echo "<h4>🔍 Checking all product images:</h4>";
            echo "<ul>";
            
            foreach ($allProducts as $product) {
                $imagePath = $documentRoot . $product['image'];
                if (file_exists($imagePath)) {
                    $validImages++;
                    echo "<li class='success'>✅ {$product['name']}</li>";
                } else {
                    $missingImages++;
                    echo "<li class='error'>❌ {$product['name']} → {$product['image']}</li>";
                }
            }
            echo "</ul>";
            
            echo "<h2>📊 Summary</h2>";
            echo "<div style='background: #e9ecef; padding: 15px; border-radius: 4px;'>";
            echo "<p><strong>Products updated:</strong> {$updatedCount}</p>";
            echo "<p><strong>Valid images:</strong> {$validImages}</p>";
            echo "<p><strong>Missing images:</strong> {$missingImages}</p>";
            echo "<p><strong>Success rate:</strong> " . round(($validImages / count($allProducts)) * 100, 1) . "%</p>";
            echo "</div>";
            
            if ($missingImages == 0) {
                echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin: 20px 0;'>";
                echo "<h3>🎉 SUCCESS!</h3>";
                echo "<p>All product images are now properly configured!</p>";
                echo "<p><strong>Next steps:</strong></p>";
                echo "<ul>";
                echo "<li>Refresh your website homepage</li>";
                echo "<li>Check product pages to verify images display</li>";
                echo "<li>Test the complete shopping experience</li>";
                echo "<li>Delete this file for security</li>";
                echo "</ul>";
                echo "</div>";
                
                echo "<p><a href='/' class='btn'>🏠 Go to Homepage</a> ";
                echo "<a href='/products.php' class='btn'>🛍️ View Products</a></p>";
            } else {
                echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin: 20px 0;'>";
                echo "<h3>⚠ Partial Success</h3>";
                echo "<p>Some images are still missing. Please:</p>";
                echo "<ul>";
                echo "<li>Verify all image folders are uploaded correctly</li>";
                echo "<li>Check file permissions (755 for folders, 644 for files)</li>";
                echo "<li>Refresh this page to run the fix again</li>";
                echo "</ul>";
                echo "</div>";
            }
            
        } catch (Exception $e) {
            echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px;'>";
            echo "<h3>❌ Error</h3>";
            echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
        }
        ?>
        
        <hr>
        <p><small><strong>Security Note:</strong> Delete this file after use to prevent unauthorized access.</small></p>
    </div>
</body>
</html>

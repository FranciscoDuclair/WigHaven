<?php
/**
 * Fix Products Page - Replace broken products.php with working version
 */

if ($_GET['fix'] != 'products') die('Add ?fix=products to run');

echo "<h1>🔧 Fixing Products Page</h1>";
echo "<p>Replacing broken products.php with working version...</p>";

try {
    // Read the fixed version
    $fixedContent = file_get_contents(__DIR__ . '/products_fixed.php');
    
    if (!$fixedContent) {
        throw new Exception("Could not read products_fixed.php");
    }
    
    // Backup the old file
    $oldContent = file_get_contents(__DIR__ . '/products.php');
    if ($oldContent) {
        file_put_contents(__DIR__ . '/products_backup.php', $oldContent);
        echo "<p style='color: orange;'>✅ Backed up old products.php to products_backup.php</p>";
    }
    
    // Replace products.php with the fixed version
    if (file_put_contents(__DIR__ . '/products.php', $fixedContent)) {
        echo "<p style='color: green;'>✅ Successfully replaced products.php with fixed version!</p>";
        
        echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
        echo "<h3>🎉 Products Page Fixed!</h3>";
        echo "<p>The category filtering should now work properly.</p>";
        echo "<p><strong>Test your categories:</strong></p>";
        echo "<ul>";
        echo "<li><a href='/products.php?category=bob' target='_blank'>Bob Cut Wigs</a></li>";
        echo "<li><a href='/products.php?category=curly' target='_blank'>Curly Wigs</a></li>";
        echo "<li><a href='/products.php?category=straight' target='_blank'>Straight Wigs</a></li>";
        echo "<li><a href='/products.php?category=lace-front' target='_blank'>Lace Front Wigs</a></li>";
        echo "<li><a href='/products.php?category=wavy' target='_blank'>Wavy Wigs</a></li>";
        echo "</ul>";
        echo "<p><a href='/products.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>🛍️ View All Products</a></p>";
        echo "</div>";
        
        echo "<h3>🔍 What Was Fixed:</h3>";
        echo "<ul>";
        echo "<li>✅ Updated to use production database connection</li>";
        echo "<li>✅ Fixed category filtering logic</li>";
        echo "<li>✅ Removed dependency on old ProductRepository class</li>";
        echo "<li>✅ Added proper error handling</li>";
        echo "<li>✅ Improved responsive design</li>";
        echo "<li>✅ Fixed product display and pagination</li>";
        echo "</ul>";
        
    } else {
        throw new Exception("Failed to write to products.php");
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px;'>";
    echo "<h3>❌ Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "<p><small>Delete this file after use for security.</small></p>";
?>

<style>
body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
h1, h3 { color: #333; }
ul li { margin: 5px 0; }
</style>

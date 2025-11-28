<?php
/**
 * Emergency Fix - Replace products.php with bulletproof version
 */

if ($_GET['emergency'] != 'fix') die('Add ?emergency=fix to run');

echo "<h1>🚨 Emergency Products Page Fix</h1>";
echo "<p>Replacing with bulletproof version that has no dependencies...</p>";

try {
    // Read the minimal version
    $minimalContent = file_get_contents(__DIR__ . '/products_minimal.php');
    
    if (!$minimalContent) {
        throw new Exception("Could not read products_minimal.php");
    }
    
    // Replace products.php
    if (file_put_contents(__DIR__ . '/products.php', $minimalContent)) {
        echo "<p style='color: green;'>✅ Emergency fix applied successfully!</p>";
        
        echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
        echo "<h3>🎉 Products Page Emergency Fixed!</h3>";
        echo "<p>This version has:</p>";
        echo "<ul>";
        echo "<li>✅ No external file dependencies</li>";
        echo "<li>✅ Direct database connection</li>";
        echo "<li>✅ Built-in error handling</li>";
        echo "<li>✅ Complete HTML structure</li>";
        echo "<li>✅ Responsive design</li>";
        echo "</ul>";
        
        echo "<p><strong>Test immediately:</strong></p>";
        echo "<p><a href='/products.php' style='background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin-right: 10px;'>🛍️ All Products</a>";
        echo "<a href='/products.php?category=bob' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px;'>👩 Bob Wigs</a></p>";
        echo "</div>";
        
        // Test database connection
        echo "<h3>🔍 Testing Database Connection:</h3>";
        try {
            $pdo = new PDO('mysql:host=localhost;dbname=u535806934_wighaven', 'u535806934_wighaven', '@Lebao666');
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
            $result = $stmt->fetch();
            echo "<p style='color: green;'>✅ Database: " . $result['count'] . " products found</p>";
            
            $stmt2 = $pdo->query("SELECT COUNT(*) as count FROM categories");
            $result2 = $stmt2->fetch();
            echo "<p style='color: green;'>✅ Categories: " . $result2['count'] . " categories found</p>";
            
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Database issue: " . $e->getMessage() . "</p>";
        }
        
    } else {
        throw new Exception("Failed to write to products.php");
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px;'>";
    echo "<h3>❌ Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}

echo "<p><small>Delete this file after testing.</small></p>";
?>

<style>
body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
h1, h3 { color: #333; }
ul li { margin: 5px 0; }
</style>

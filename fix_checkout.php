<?php
/**
 * Fix Checkout Page - Replace broken checkout.php with working version
 */

if ($_GET['fix'] != 'checkout') die('Add ?fix=checkout to run');

echo "<h1>🔧 Fixing Checkout Page</h1>";
echo "<p>Replacing broken checkout.php with production-ready version...</p>";

try {
    // Read the fixed version
    $fixedContent = file_get_contents(__DIR__ . '/checkout_fixed.php');
    
    if (!$fixedContent) {
        throw new Exception("Could not read checkout_fixed.php");
    }
    
    // Backup the old file
    $oldContent = file_get_contents(__DIR__ . '/checkout.php');
    if ($oldContent) {
        file_put_contents(__DIR__ . '/checkout_backup.php', $oldContent);
        echo "<p style='color: orange;'>✅ Backed up old checkout.php to checkout_backup.php</p>";
    }
    
    // Replace checkout.php with the fixed version
    if (file_put_contents(__DIR__ . '/checkout.php', $fixedContent)) {
        echo "<p style='color: green;'>✅ Successfully replaced checkout.php with fixed version!</p>";
        
        echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
        echo "<h3>🎉 Checkout Page Fixed!</h3>";
        echo "<p>The checkout process should now work properly.</p>";
        
        // Test database connection
        echo "<h4>🔍 Testing Database Connection:</h4>";
        try {
            $pdo = new PDO('mysql:host=localhost;dbname=u535806934_wighaven', 'u535806934_wighaven', '@Lebao666');
            
            // Check required tables
            $tables = ['products', 'customers', 'orders', 'order_items'];
            foreach ($tables as $table) {
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
                $result = $stmt->fetch();
                echo "<p style='color: green;'>✅ Table '$table': {$result['count']} records</p>";
            }
            
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Database issue: " . $e->getMessage() . "</p>";
        }
        
        echo "<p><strong>Test your checkout:</strong></p>";
        echo "<ol>";
        echo "<li><a href='/products.php' target='_blank'>Go to Products</a></li>";
        echo "<li>Add a product to cart</li>";
        echo "<li><a href='/checkout.php' target='_blank'>Go to Checkout</a></li>";
        echo "<li>Fill out the form and test order placement</li>";
        echo "</ol>";
        
        echo "<p><a href='/checkout.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>🛒 Test Checkout</a></p>";
        echo "</div>";
        
        echo "<h3>🔍 What Was Fixed:</h3>";
        echo "<ul>";
        echo "<li>✅ Removed dependency on old includes and classes</li>";
        echo "<li>✅ Updated to use production database connection</li>";
        echo "<li>✅ Fixed cart processing logic</li>";
        echo "<li>✅ Added proper error handling</li>";
        echo "<li>✅ Improved form validation</li>";
        echo "<li>✅ Added order confirmation system</li>";
        echo "<li>✅ Self-contained HTML structure</li>";
        echo "<li>✅ Mobile-responsive design</li>";
        echo "</ul>";
        
    } else {
        throw new Exception("Failed to write to checkout.php");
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
ul li, ol li { margin: 5px 0; }
</style>

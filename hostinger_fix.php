<?php
// Hostinger Image Fix - Using localhost (standard for shared hosting)
if ($_GET['run'] != 'yes') die('Add ?run=yes to execute');

echo "<h1>Hostinger Image Fix</h1>";
echo "<p>Attempting to fix product images...</p>";

// Try localhost first (most common for shared hosting)
$hosts = ['localhost', '127.0.0.1'];
$dbname = 'u535806934_wighaven';
$username = 'u535806934_wighaven';
$password = '@Lebao666';

$connected = false;

foreach ($hosts as $host) {
    try {
        echo "<p>Trying database host: <strong>$host</strong></p>";
        
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 10
        ]);
        
        echo "<p style='color: green;'>✅ Connected to database successfully!</p>";
        $connected = true;
        break;
        
    } catch (Exception $e) {
        echo "<p style='color: orange;'>⚠ Host $host failed: " . $e->getMessage() . "</p>";
        continue;
    }
}

if (!$connected) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px;'>";
    echo "<h3>❌ Database Connection Failed</h3>";
    echo "<p>Please check your Hostinger database settings:</p>";
    echo "<ul>";
    echo "<li>Go to Hostinger control panel</li>";
    echo "<li>Find 'Databases' section</li>";
    echo "<li>Check the MySQL hostname (might be different)</li>";
    echo "<li>Verify database name, username, and password</li>";
    echo "</ul>";
    echo "</div>";
    exit;
}

// If we get here, we're connected - proceed with image fix
echo "<h2>Updating Product Images</h2>";

try {
    // Check current products
    $stmt = $pdo->query("SELECT id, name, image FROM products ORDER BY id");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Found " . count($products) . " products to update:</p>";
    
    // Image assignments for each product
    $imageUpdates = [
        1 => '/images/bob/11_98d2c6cf-6d7c-40f0-8e7e-bf518c8adf7c (1).jpg',
        2 => '/images/bob/121.jpg',
        3 => '/images/bob/21.png',
        4 => '/images/curly/wig_101_68c0499910c71.jpg',
        5 => '/images/curly/wig_114_68c0499b41359.jpg',
        6 => '/images/curly/wig_116_68c0499b5cf12.jpg',
        7 => '/images/straight/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b (1).jpg',
        8 => '/images/straight/13x6_ST_-5.jpg',
        9 => '/images/lace-front/13x4_Lace_Front_Wigs/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b.jpg',
        10 => '/images/lace-front/13x6_Lace_Front_Wigs/13_e0579336-1cd7-4629-8c8d-f9f74f983fc9 (2).jpg'
    ];
    
    $updateStmt = $pdo->prepare("UPDATE products SET image = ? WHERE id = ?");
    $updated = 0;
    
    echo "<ul>";
    foreach ($products as $product) {
        $productId = $product['id'];
        $productName = $product['name'];
        $currentImage = $product['image'];
        
        if (isset($imageUpdates[$productId])) {
            $newImage = $imageUpdates[$productId];
            
            // Update the product
            $updateStmt->execute([$newImage, $productId]);
            
            echo "<li style='color: green;'>✅ <strong>$productName</strong><br>";
            echo "&nbsp;&nbsp;&nbsp;Old: <code>$currentImage</code><br>";
            echo "&nbsp;&nbsp;&nbsp;New: <code>$newImage</code></li>";
            
            $updated++;
        } else {
            echo "<li style='color: orange;'>⚠ <strong>$productName</strong> - No image update defined</li>";
        }
    }
    echo "</ul>";
    
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h2>🎉 SUCCESS!</h2>";
    echo "<p><strong>$updated products updated</strong> with new image paths!</p>";
    echo "<p>Your products should now display the correct images.</p>";
    echo "<div style='margin-top: 15px;'>";
    echo "<a href='/' style='background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin-right: 10px;'>🏠 View Homepage</a>";
    echo "<a href='/products.php' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px;'>🛍️ View Products</a>";
    echo "</div>";
    echo "</div>";
    
    echo "<p><small><strong>Security Note:</strong> Delete this file after use to prevent unauthorized access.</small></p>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px;'>";
    echo "<h3>❌ Update Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}
?>

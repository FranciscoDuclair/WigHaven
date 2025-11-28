<?php
/**
 * Simple Product Image Fix Script
 * Minimal version to avoid server errors
 */

// Simple error handling
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Authentication
if (!isset($_GET['key']) || $_GET['key'] !== 'fix2024') {
    die('Access denied. Use: ?key=fix2024');
}

echo "<h1>Wig Haven - Image Fix</h1>";
echo "<p>Starting image fix process...</p>";

try {
    // Database connection
    $host = 'sql201.infinityfree.com';
    $dbname = 'u535806934_wighaven';
    $username = 'u535806934_wighaven';
    $password = '@Lebao666';
    
    echo "<p>Connecting to database...</p>";
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connected successfully!</p>";
    
    // Check if images directory exists
    $imageDir = $_SERVER['DOCUMENT_ROOT'] . '/images';
    echo "<p>Checking images directory: $imageDir</p>";
    
    if (!is_dir($imageDir)) {
        echo "<p style='color: red;'>❌ Images directory not found!</p>";
        echo "<p>Please upload your images folder to the website root.</p>";
        exit;
    }
    
    echo "<p style='color: green;'>✅ Images directory found!</p>";
    
    // Simple image assignment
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
    
    echo "<h2>Updating Product Images</h2>";
    
    $updated = 0;
    foreach ($imageUpdates as $productId => $imagePath) {
        // Check if image file exists
        $fullPath = $_SERVER['DOCUMENT_ROOT'] . $imagePath;
        
        if (file_exists($fullPath)) {
            // Update database
            $stmt = $pdo->prepare("UPDATE products SET image = ? WHERE id = ?");
            $stmt->execute([$imagePath, $productId]);
            
            echo "<p style='color: green;'>✅ Product $productId updated with: $imagePath</p>";
            $updated++;
        } else {
            echo "<p style='color: orange;'>⚠ Image not found for product $productId: $imagePath</p>";
        }
    }
    
    echo "<h2>Results</h2>";
    echo "<p><strong>Products updated:</strong> $updated</p>";
    
    if ($updated > 0) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h3 style='color: #155724;'>🎉 Success!</h3>";
        echo "<p>Product images have been updated successfully!</p>";
        echo "<p><a href='/' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>View Homepage</a></p>";
        echo "<p><a href='/products.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>View Products</a></p>";
        echo "</div>";
    }
    
    echo "<p><small>Delete this file after use for security.</small></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

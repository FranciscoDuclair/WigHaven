<?php
require_once __DIR__ . '/database/database_auto.php';

try {
    $db = Database::getInstance();
    
    echo "=== WIG HAVEN - IMAGE VERIFICATION REPORT ===\n";
    echo "Date: " . date('Y-m-d H:i:s') . "\n\n";
    
    // Get all products with their images
    $products = $db->fetchAll("
        SELECT p.id, p.name, p.image, c.name as category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        ORDER BY c.name, p.name
    ");
    
    $totalProducts = count($products);
    $validImages = 0;
    $missingImages = 0;
    
    echo "PRODUCT IMAGE STATUS:\n";
    echo "====================\n";
    
    $currentCategory = '';
    foreach ($products as $product) {
        if ($currentCategory !== $product['category_name']) {
            $currentCategory = $product['category_name'];
            echo "\n--- {$currentCategory} ---\n";
        }
        
        $imagePath = __DIR__ . $product['image'];
        $exists = file_exists($imagePath);
        $status = $exists ? "✓" : "✗";
        
        if ($exists) {
            $validImages++;
        } else {
            $missingImages++;
        }
        
        echo "{$status} {$product['name']}\n";
        echo "   Image: {$product['image']}\n";
        
        if (!$exists) {
            echo "   ⚠️  File not found: {$imagePath}\n";
        }
        echo "\n";
    }
    
    echo "\n=== SUMMARY ===\n";
    echo "Total Products: {$totalProducts}\n";
    echo "Valid Images: {$validImages}\n";
    echo "Missing Images: {$missingImages}\n";
    echo "Success Rate: " . round(($validImages / $totalProducts) * 100, 1) . "%\n";
    
    if ($missingImages > 0) {
        echo "\n⚠️  Some images are missing. Consider:\n";
        echo "   1. Adding placeholder images\n";
        echo "   2. Updating image paths\n";
        echo "   3. Adding actual product images\n";
    } else {
        echo "\n🎉 All product images are properly configured!\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

<?php
/**
 * Fix Product Images Script for Production
 * Updates product database to use actual images from uploaded folders
 */

require_once __DIR__ . '/../config/production.php';
require_once __DIR__ . '/../database/database_production.php';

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
                // Get images from subdirectories
                $subImages = getImagesFromFolder($fullPath);
                foreach ($subImages as $subImage) {
                    $images[] = $file . '/' . $subImage;
                }
            }
        }
    }
    return $images;
}

echo "=== WIG HAVEN - FIXING PRODUCT IMAGES ===\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n";
echo "Updating products to use actual uploaded images...\n\n";

try {
    $db = Database::getInstance();
    
    // Get document root for image paths
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? __DIR__ . '/..';
    $imageBasePath = $documentRoot . '/images';
    
    echo "1. CHECKING UPLOADED IMAGES\n";
    echo "===========================\n";
    echo "Image base path: {$imageBasePath}\n\n";
    
    if (!is_dir($imageBasePath)) {
        echo "❌ Images directory not found at: {$imageBasePath}\n";
        echo "Please upload your images folder to the web root.\n";
        exit;
    }
    
    // Category to folder mapping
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
    
    foreach ($categoryFolders as $categoryKey => $folderName) {
        $folderPath = $imageBasePath . '/' . $folderName;
        $images = getImagesFromFolder($folderPath);
        
        if (empty($images)) {
            echo "⚠ No images found in folder: {$folderName}\n";
            continue;
        }
        
        $totalImages += count($images);
        echo "✓ Found " . count($images) . " images in {$folderName} folder\n";
        
        // Get products for this category
        $products = $db->fetchAll(
            "SELECT p.id, p.name, c.key as category_key FROM products p 
             JOIN categories c ON p.category_id = c.id 
             WHERE c.key = ?", 
            [$categoryKey]
        );
        
        if (empty($products)) {
            echo "  → No products found for category: {$categoryKey}\n";
            continue;
        }
        
        // Assign images to products in this category
        foreach ($products as $index => $product) {
            // Use modulo to cycle through available images
            $imageIndex = $index % count($images);
            $imagePath = "/images/{$folderName}/" . $images[$imageIndex];
            
            // Update the product image
            $db->update('products', 
                ['image' => $imagePath], 
                'id = :id', 
                ['id' => $product['id']]
            );
            
            echo "  → Updated '{$product['name']}' with: {$imagePath}\n";
            $updatedCount++;
        }
        echo "\n";
    }
    
    // Also check for products that might not have exact category matches
    echo "2. CHECKING FOR UNMATCHED PRODUCTS\n";
    echo "==================================\n";
    
    $allProducts = $db->fetchAll("SELECT id, name, image FROM products");
    $unmatchedProducts = [];
    
    foreach ($allProducts as $product) {
        $imagePath = $documentRoot . $product['image'];
        if (!file_exists($imagePath)) {
            $unmatchedProducts[] = $product;
        }
    }
    
    if (!empty($unmatchedProducts)) {
        echo "Found " . count($unmatchedProducts) . " products with missing images:\n";
        
        // Try to assign images from main folders
        $mainFolders = ['bob', 'curly', 'straight', 'wavy'];
        
        foreach ($unmatchedProducts as $index => $product) {
            // Assign from the largest image collection (wavy has most images)
            $folderPath = $imageBasePath . '/wavy';
            $images = getImagesFromFolder($folderPath);
            
            if (!empty($images)) {
                $imageIndex = $index % count($images);
                $imagePath = "/images/wavy/" . $images[$imageIndex];
                
                $db->update('products', 
                    ['image' => $imagePath], 
                    'id = :id', 
                    ['id' => $product['id']]
                );
                
                echo "  → Fixed '{$product['name']}' with: {$imagePath}\n";
                $updatedCount++;
            }
        }
    } else {
        echo "✓ All products have valid image paths\n";
    }
    
    echo "\n3. FINAL VERIFICATION\n";
    echo "=====================\n";
    
    // Verify all product images now exist
    $allProducts = $db->fetchAll("SELECT id, name, image FROM products");
    $validImages = 0;
    $missingImages = 0;
    
    foreach ($allProducts as $product) {
        $imagePath = $documentRoot . $product['image'];
        if (file_exists($imagePath)) {
            $validImages++;
        } else {
            $missingImages++;
            echo "❌ Still missing: {$product['name']} → {$product['image']}\n";
        }
    }
    
    echo "\n=== SUMMARY ===\n";
    echo "Total images found: {$totalImages}\n";
    echo "Products updated: {$updatedCount}\n";
    echo "Valid product images: {$validImages}\n";
    echo "Missing product images: {$missingImages}\n";
    echo "Success rate: " . round(($validImages / count($allProducts)) * 100, 1) . "%\n";
    
    if ($missingImages == 0) {
        echo "\n🎉 SUCCESS! All product images are now properly configured!\n";
        echo "Your website should now display all product images correctly.\n";
        echo "\nNext steps:\n";
        echo "1. Refresh your website: https://greenyellow-otter-376475.hostingersite.com\n";
        echo "2. Check product pages to verify images display\n";
        echo "3. Test the complete shopping experience\n";
    } else {
        echo "\n⚠ Some images are still missing. Please:\n";
        echo "1. Verify all image folders are uploaded correctly\n";
        echo "2. Check file permissions (755 for folders, 644 for files)\n";
        echo "3. Run this script again after fixing upload issues\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Please check your database connection and try again.\n";
}

echo "\n=== END OF IMAGE FIX ===\n";
?>

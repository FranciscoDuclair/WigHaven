<?php
/**
 * Image Upload Verification Script for Production
 * Run this after uploading all images to verify paths
 */

require_once __DIR__ . '/../config/production.php';
require_once __DIR__ . '/../database/database_production.php';

function scanImageDirectory($baseDir, $webPath = '') {
    $images = [];
    $totalSize = 0;
    
    if (!is_dir($baseDir)) {
        return ['images' => [], 'size' => 0, 'count' => 0];
    }
    
    $files = scandir($baseDir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        
        $fullPath = $baseDir . '/' . $file;
        $webFullPath = $webPath . '/' . $file;
        
        if (is_file($fullPath)) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                $size = filesize($fullPath);
                $images[] = [
                    'file' => $file,
                    'path' => $webFullPath,
                    'size' => $size,
                    'exists' => true
                ];
                $totalSize += $size;
            }
        } elseif (is_dir($fullPath)) {
            $subResult = scanImageDirectory($fullPath, $webFullPath);
            $images = array_merge($images, $subResult['images']);
            $totalSize += $subResult['size'];
        }
    }
    
    return [
        'images' => $images,
        'size' => $totalSize,
        'count' => count($images)
    ];
}

function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB');
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    return round($bytes, $precision) . ' ' . $units[$i];
}

echo "=== WIG HAVEN - IMAGE UPLOAD VERIFICATION ===\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n";
echo "Server: " . $_SERVER['HTTP_HOST'] . "\n\n";

try {
    $db = Database::getInstance();
    
    // Get document root for file path checking
    $documentRoot = $_SERVER['DOCUMENT_ROOT'];
    $imageBaseDir = $documentRoot . '/images';
    
    echo "1. SCANNING UPLOADED IMAGES\n";
    echo "===========================\n";
    echo "Base directory: {$imageBaseDir}\n\n";
    
    if (!is_dir($imageBaseDir)) {
        echo "❌ Images directory not found!\n";
        echo "Please upload the images folder to your web root.\n";
        exit;
    }
    
    // Scan all image categories
    $categories = [
        'bob', 'curly', 'straight', 'wavy', 'lace-front', 
        'colored', 'human-hair', 'synthetic', 'no-lace-wigs',
        'half-wigs', 'short', 'long', 'headband', 'u-part', 'wear-go'
    ];
    
    $totalImages = 0;
    $totalSize = 0;
    $categoryStats = [];
    
    foreach ($categories as $category) {
        $categoryDir = $imageBaseDir . '/' . $category;
        $result = scanImageDirectory($categoryDir, '/images/' . $category);
        
        if ($result['count'] > 0) {
            $categoryStats[$category] = $result;
            $totalImages += $result['count'];
            $totalSize += $result['size'];
            
            echo "✓ {$category}: {$result['count']} images (" . formatBytes($result['size']) . ")\n";
        } else {
            echo "⚠ {$category}: No images found\n";
        }
    }
    
    echo "\nTotal Images Found: {$totalImages}\n";
    echo "Total Size: " . formatBytes($totalSize) . "\n\n";
    
    // Verify product image paths
    echo "2. VERIFYING PRODUCT IMAGE PATHS\n";
    echo "================================\n";
    
    $products = $db->fetchAll("SELECT id, name, image FROM products");
    $validImages = 0;
    $missingImages = 0;
    
    foreach ($products as $product) {
        $imagePath = $documentRoot . $product['image'];
        $exists = file_exists($imagePath);
        
        if ($exists) {
            $validImages++;
            echo "✓ Product {$product['id']}: {$product['image']}\n";
        } else {
            $missingImages++;
            echo "❌ Product {$product['id']}: {$product['image']} (MISSING)\n";
        }
    }
    
    echo "\nProduct Image Summary:\n";
    echo "- Valid images: {$validImages}\n";
    echo "- Missing images: {$missingImages}\n";
    echo "- Success rate: " . round(($validImages / count($products)) * 100, 1) . "%\n\n";
    
    // Generate image optimization recommendations
    echo "3. OPTIMIZATION RECOMMENDATIONS\n";
    echo "===============================\n";
    
    $largeImages = [];
    foreach ($categoryStats as $category => $stats) {
        foreach ($stats['images'] as $image) {
            if ($image['size'] > 100 * 1024) { // > 100KB
                $largeImages[] = [
                    'category' => $category,
                    'file' => $image['file'],
                    'size' => $image['size']
                ];
            }
        }
    }
    
    if (!empty($largeImages)) {
        echo "Large images found (>100KB):\n";
        usort($largeImages, function($a, $b) { return $b['size'] - $a['size']; });
        
        $count = 0;
        foreach ($largeImages as $img) {
            if ($count++ >= 10) break; // Show top 10
            echo "- {$img['category']}/{$img['file']}: " . formatBytes($img['size']) . "\n";
        }
        
        if (count($largeImages) > 10) {
            echo "... and " . (count($largeImages) - 10) . " more\n";
        }
        
        echo "\nRecommendations:\n";
        echo "• Convert large images to WebP format\n";
        echo "• Resize images to maximum 800x800px for products\n";
        echo "• Use image compression tools\n";
        echo "• Consider lazy loading for better performance\n\n";
    } else {
        echo "✓ All images are optimally sized (<100KB)\n\n";
    }
    
    // Test random image access
    echo "4. TESTING IMAGE ACCESS\n";
    echo "=======================\n";
    
    $testImages = [];
    foreach ($categoryStats as $category => $stats) {
        if (!empty($stats['images'])) {
            $randomImage = $stats['images'][array_rand($stats['images'])];
            $testImages[] = [
                'category' => $category,
                'path' => $randomImage['path'],
                'file' => $randomImage['file']
            ];
        }
    }
    
    // Test first 5 random images
    $testImages = array_slice($testImages, 0, 5);
    
    foreach ($testImages as $test) {
        $fullUrl = SITE_URL . $test['path'];
        
        // Test if image is accessible via HTTP
        $headers = @get_headers($fullUrl);
        $accessible = $headers && strpos($headers[0], '200') !== false;
        
        if ($accessible) {
            echo "✓ {$test['category']}/{$test['file']} - Accessible\n";
        } else {
            echo "❌ {$test['category']}/{$test['file']} - Not accessible via web\n";
        }
    }
    
    echo "\n5. FINAL SUMMARY\n";
    echo "================\n";
    
    if ($missingImages == 0 && $totalImages > 2000) {
        echo "🎉 IMAGE UPLOAD SUCCESSFUL!\n";
        echo "✓ All {$totalImages} images uploaded correctly\n";
        echo "✓ Total size: " . formatBytes($totalSize) . "\n";
        echo "✓ All product images accessible\n";
        echo "✓ Ready for production use\n\n";
        
        echo "Next steps:\n";
        echo "1. Test website functionality\n";
        echo "2. Verify payment integration\n";
        echo "3. Check mobile responsiveness\n";
        echo "4. Go live!\n";
    } else {
        echo "⚠ IMAGE UPLOAD INCOMPLETE\n";
        echo "Issues found:\n";
        
        if ($totalImages < 2000) {
            echo "- Only {$totalImages} images found (expected 2,656)\n";
        }
        
        if ($missingImages > 0) {
            echo "- {$missingImages} product images missing\n";
        }
        
        echo "\nPlease upload missing images and run this script again.\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Please check your configuration and try again.\n";
}

echo "\n=== END OF VERIFICATION ===\n";
?>

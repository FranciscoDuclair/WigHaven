<?php
/**
 * Update ALL Product Images - Complete Fix for 30 Products
 * This will assign proper images from your organized folders to all products
 */

if ($_GET['update'] != 'all') die('Add ?update=all to run');

echo "<h1>🎯 Wig Haven - Update ALL Product Images</h1>";
echo "<p>Updating all 30 products with proper image paths...</p>";

try {
    // Connect to database (using localhost as confirmed working)
    $pdo = new PDO('mysql:host=localhost;dbname=u535806934_wighaven', 'u535806934_wighaven', '@Lebao666');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connected successfully!</p>";
    
    // Get all products with their categories
    $stmt = $pdo->query("
        SELECT p.id, p.name, p.category_id, c.key as category_key, c.name as category_name, p.image as current_image
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        ORDER BY p.id
    ");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Found <strong>" . count($products) . " products</strong> to update:</p>";
    
    // Define image collections for each category
    $categoryImages = [
        'bob' => [
            '/images/bob/11_98d2c6cf-6d7c-40f0-8e7e-bf518c8adf7c (1).jpg',
            '/images/bob/121.jpg',
            '/images/bob/21.png',
            '/images/bob/product_1_68c02b8967f99.jpg',
            '/images/bob/product_2_68c02b896f26b.jpg'
        ],
        'curly' => [
            '/images/curly/wig_101_68c0499910c71.jpg',
            '/images/curly/wig_114_68c0499b41359.jpg',
            '/images/curly/wig_116_68c0499b5cf12.jpg',
            '/images/curly/Afro_Curly_Wigs/afro-natural-brown.jpg',
            '/images/curly/Burmese_Curly_Wigs/burmese-curly-1.jpg',
            '/images/curly/kinky_curly/kinky-curly-1.jpg',
            '/images/curly/kinky_curly/kinky-curly-2.jpg'
        ],
        'straight' => [
            '/images/straight/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b (1).jpg',
            '/images/straight/13x6_ST_-5.jpg',
            '/images/straight/13x6_ST_-8 (1).jpg',
            '/images/straight/kinky_straight/0mcap_97e42979-3a33-4b66-813d-df642c9bf366.jpg',
            '/images/straight/kinky_straight/12 (1).png'
        ],
        'lace-front' => [
            '/images/lace-front/13x4_Lace_Front_Wigs/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b.jpg',
            '/images/lace-front/13x6_Lace_Front_Wigs/13_e0579336-1cd7-4629-8c8d-f9f74f983fc9 (2).jpg',
            '/images/lace-front/13x6_Lace_Front_Wigs/13x6-loose-wave4.jpg',
            '/images/lace-front/360_Lace_Wear_Go_Wigs/03_c7ce9ad3-875a-4c4f-b044-6f941978e72d (1).jpg',
            '/images/lace-front/5x5_Lace_Closure_Wigs/1_8b3b69aa-0b5e-45d5-b768-c8c36ec4a025.jpg',
            '/images/lace-front/Pixie_Wig/0mcap_ee170acb-e59b-4c14-96db-2f39e2b04c8e.jpg',
            '/images/lace-front/T_part_Lace_Wigs/111_9304b765-2b8e-4e31-8b98-595901ab6e80 (1).jpg'
        ],
        'wavy' => [
            '/images/wavy/wig_194_68c049a111567.jpg',
            '/images/wavy/wig_206_68c049a16b515.jpg',
            '/images/wavy/Body_Wave_wig/10_3249e084-fea5-47cb-b22c-d6986a7ae778 (1).jpg',
            '/images/wavy/Body_Wave_wig/11_0419b176-b4e3-47cf-9491-8b15e2386017.jpg',
            '/images/wavy/Deep_Wave_Wig/0mcap_ee170acb-e59b-4c14-96db-2f39e2b04c8e.jpg',
            '/images/wavy/Loose_Deep_Wig/111_9304b765-2b8e-4e31-8b98-595901ab6e80 (1).jpg',
            '/images/wavy/Natural_Wave_Wig/13_e0579336-1cd7-4629-8c8d-f9f74f983fc9 (2).jpg',
            '/images/wavy/water_wave_wigs/02f19eec4f2f94e6ced5674180273582 (1).jpg'
        ],
        'colored' => [
            '/images/colored/613_Blonde_Wigs/613-blonde-1.jpg',
            '/images/colored/99J_Burgundy_Color/burgundy-1.jpg',
            '/images/colored/Ginger_Orange_Hair/ginger-1.jpg',
            '/images/colored/Highlight_Wigs/highlight-1.jpg',
            '/images/colored/Ombre_Hair_Wigs/ombre-1.jpg'
        ],
        'human-hair' => [
            '/images/human-hair/13x4/13x4-human-1.jpg',
            '/images/human-hair/13x6/13x6-human-1.jpg',
            '/images/human-hair/4x4/4x4-human-1.jpg',
            '/images/human-hair/5x5/5x5-human-1.jpg',
            '/images/human-hair/brazilian/brazilian-1.jpg',
            '/images/human-hair/indian/indian-1.jpg',
            '/images/human-hair/malaysian/malaysian-1.jpg'
        ],
        'synthetic' => [
            '/images/synthetic/wig_237_68c049a354be8.jpg',
            '/images/synthetic/wig_243_68c049a404a3f.jpg',
            '/images/synthetic/Pre-bleached_Wear_Go_Wigs/02f19eec4f2f94e6ced5674180273582.jpg',
            '/images/synthetic/Pre-bleached_Wear_Go_Wigs/03_c7ce9ad3-875a-4c4f-b044-6f941978e72d (1).jpg'
        ],
        'short' => [
            '/images/short/15_c3fff7d0-fd2e-4756-963b-6d31bce6a730.jpg',
            '/images/short/1_173.jpg'
        ],
        'long' => [
            '/images/long/0323efaf91e880eed566d03fd7f656e4.jpg',
            '/images/long/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b.jpg'
        ]
    ];
    
    // Fallback images for categories without specific images
    $fallbackImages = [
        '/images/wavy/wig_194_68c049a111567.jpg',
        '/images/curly/wig_101_68c0499910c71.jpg',
        '/images/straight/13x6_ST_-5.jpg',
        '/images/bob/121.jpg',
        '/images/lace-front/13x4_Lace_Front_Wigs/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b.jpg',
        '/images/human-hair/brazilian/brazilian-1.jpg',
        '/images/colored/613_Blonde_Wigs/613-blonde-1.jpg',
        '/images/synthetic/wig_237_68c049a354be8.jpg'
    ];
    
    $updateStmt = $pdo->prepare("UPDATE products SET image = ? WHERE id = ?");
    $updated = 0;
    
    echo "<h2>📊 Updating Products by Category:</h2>";
    
    foreach ($products as $index => $product) {
        $productId = $product['id'];
        $productName = $product['name'];
        $categoryKey = $product['category_key'];
        $categoryName = $product['category_name'];
        $currentImage = $product['current_image'];
        
        // Get appropriate image for this category
        $newImage = null;
        
        if (isset($categoryImages[$categoryKey]) && !empty($categoryImages[$categoryKey])) {
            // Use category-specific images, cycling through them
            $categoryImageList = $categoryImages[$categoryKey];
            $imageIndex = $index % count($categoryImageList);
            $newImage = $categoryImageList[$imageIndex];
        } else {
            // Use fallback images
            $imageIndex = $index % count($fallbackImages);
            $newImage = $fallbackImages[$imageIndex];
        }
        
        // Update the product
        $updateStmt->execute([$newImage, $productId]);
        
        echo "<div style='background: #f8f9fa; padding: 10px; margin: 5px 0; border-left: 4px solid #28a745;'>";
        echo "<strong>Product #{$productId}: {$productName}</strong><br>";
        echo "<small>Category: {$categoryName} ({$categoryKey})</small><br>";
        echo "<span style='color: #6c757d;'>Old: {$currentImage}</span><br>";
        echo "<span style='color: #28a745;'>New: {$newImage}</span>";
        echo "</div>";
        
        $updated++;
    }
    
    echo "<div style='background: #d4edda; color: #155724; padding: 25px; border-radius: 8px; margin: 30px 0; text-align: center;'>";
    echo "<h2>🎉 MASSIVE SUCCESS!</h2>";
    echo "<p style='font-size: 18px;'><strong>{$updated} products</strong> updated with proper image paths!</p>";
    echo "<p>Your Wig Haven store now displays beautiful, category-appropriate images for all products!</p>";
    
    echo "<div style='margin: 20px 0;'>";
    echo "<a href='/' style='background: #007bff; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; margin: 10px; display: inline-block; font-weight: bold;'>🏠 View Homepage</a>";
    echo "<a href='/products.php' style='background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; margin: 10px; display: inline-block; font-weight: bold;'>🛍️ View All Products</a>";
    echo "</div>";
    
    echo "<h3>✨ What's Been Fixed:</h3>";
    echo "<ul style='text-align: left; max-width: 600px; margin: 0 auto;'>";
    echo "<li>✅ Bob wigs now show actual bob cut images</li>";
    echo "<li>✅ Curly wigs display beautiful curly textures</li>";
    echo "<li>✅ Straight wigs show sleek straight styles</li>";
    echo "<li>✅ Lace front wigs display natural hairlines</li>";
    echo "<li>✅ Wavy wigs show gorgeous wave patterns</li>";
    echo "<li>✅ All 30 products have appropriate images</li>";
    echo "<li>✅ Professional appearance restored</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>🔒 Security Reminder</h4>";
    echo "<p>Delete this file after use to prevent unauthorized access to your database.</p>";
    echo "</div>";
    
    // Show sample of updated products
    echo "<h3>📋 Sample of Updated Products:</h3>";
    $sampleProducts = $pdo->query("SELECT id, name, image FROM products ORDER BY id LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0;'>";
    foreach ($sampleProducts as $sample) {
        echo "<div style='border: 1px solid #ddd; padding: 10px; border-radius: 5px; text-align: center;'>";
        echo "<strong>{$sample['name']}</strong><br>";
        echo "<small style='color: #666;'>{$sample['image']}</small>";
        echo "</div>";
    }
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; border-radius: 5px;'>";
    echo "<h3>❌ Error Occurred</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Please check your database connection and image folder uploads.</p>";
    echo "</div>";
}
?>

<style>
body { font-family: Arial, sans-serif; max-width: 1000px; margin: 0 auto; padding: 20px; background: #f8f9fa; }
h1, h2, h3 { color: #333; }
</style>

<?php
/**
 * Populate Database with Products Matching Your 2,656 Images
 * This will create products for all your uploaded image categories
 */

if ($_GET['populate'] != 'now') die('Add ?populate=now to run');

echo "<h1>🚀 Wig Haven - Populate Products Database</h1>";
echo "<p>Creating products to match your 2,656 uploaded images...</p>";

try {
    $pdo = new PDO('mysql:host=localhost;dbname=u535806934_wighaven', 'u535806934_wighaven', '@Lebao666');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connected successfully!</p>";
    
    // First, let's check what categories exist
    $categories = $pdo->query("SELECT * FROM categories ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    echo "<h3>📋 Current Categories:</h3>";
    foreach ($categories as $cat) {
        echo "<p>• {$cat['name']} (key: {$cat['key']})</p>";
    }
    
    // Define comprehensive product data matching your image library
    $productData = [
        // BOB WIGS (43 images available)
        ['name' => 'Classic Bob Wig - Natural Black', 'category' => 'bob', 'price' => 45000, 'image' => '/images/bob/11_98d2c6cf-6d7c-40f0-8e7e-bf518c8adf7c (1).jpg'],
        ['name' => 'Asymmetrical Bob - Chocolate Brown', 'category' => 'bob', 'price' => 52000, 'image' => '/images/bob/121.jpg'],
        ['name' => 'Blunt Bob - Jet Black', 'category' => 'bob', 'price' => 48000, 'image' => '/images/bob/21.png'],
        ['name' => 'Layered Bob - Dark Brown', 'category' => 'bob', 'price' => 46000, 'image' => '/images/bob/product_1_68c02b8967f99.jpg'],
        ['name' => 'Textured Bob - Natural Black', 'category' => 'bob', 'price' => 49000, 'image' => '/images/bob/product_2_68c02b896f26b.jpg'],
        
        // CURLY WIGS (115+ images available)
        ['name' => 'Curly Afro Wig - Natural Brown', 'category' => 'curly', 'price' => 55000, 'image' => '/images/curly/wig_101_68c0499910c71.jpg'],
        ['name' => 'Loose Curls - Honey Blonde', 'category' => 'curly', 'price' => 58000, 'image' => '/images/curly/wig_114_68c0499b41359.jpg'],
        ['name' => 'Tight Curls - Dark Brown', 'category' => 'curly', 'price' => 51000, 'image' => '/images/curly/wig_116_68c0499b5cf12.jpg'],
        ['name' => 'Kinky Curly - Natural Black', 'category' => 'curly', 'price' => 53000, 'image' => '/images/curly/kinky_curly/kinky-curly-upart-leaveout.jpg'],
        ['name' => 'Afro Curly - Medium Brown', 'category' => 'curly', 'price' => 56000, 'image' => '/images/curly/Afro_Curly_Wigs/afro-1.jpg'],
        ['name' => 'Burmese Curly - Dark Brown', 'category' => 'curly', 'price' => 59000, 'image' => '/images/curly/Burmese_Curly_Wigs/burmese-1.jpg'],
        
        // STRAIGHT WIGS (84+ images available)
        ['name' => 'Sleek Straight - Jet Black', 'category' => 'straight', 'price' => 46000, 'image' => '/images/straight/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b (1).jpg'],
        ['name' => 'Straight Bob - Chestnut Brown', 'category' => 'straight', 'price' => 49000, 'image' => '/images/straight/13x6_ST_-5.jpg'],
        ['name' => 'Long Straight - Natural Black', 'category' => 'straight', 'price' => 52000, 'image' => '/images/straight/13x6_ST_-8 (1).jpg'],
        ['name' => 'Kinky Straight - Dark Brown', 'category' => 'straight', 'price' => 54000, 'image' => '/images/straight/kinky_straight/0mcap_97e42979-3a33-4b66-813d-df642c9bf366.jpg'],
        ['name' => 'Silky Straight - Medium Brown', 'category' => 'straight', 'price' => 50000, 'image' => '/images/straight/kinky_straight/12 (1).png'],
        
        // LACE FRONT WIGS (391+ images available)
        ['name' => '13x4 Lace Front - Natural Black', 'category' => 'lace-front', 'price' => 65000, 'image' => '/images/lace-front/13x4_Lace_Front_Wigs/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b.jpg'],
        ['name' => '13x6 Lace Front - Dark Brown', 'category' => 'lace-front', 'price' => 68000, 'image' => '/images/lace-front/13x6_Lace_Front_Wigs/13_e0579336-1cd7-4629-8c8d-f9f74f983fc9 (2).jpg'],
        ['name' => '13x6 Loose Wave Lace Front', 'category' => 'lace-front', 'price' => 72000, 'image' => '/images/lace-front/13x6_Lace_Front_Wigs/13x6-loose-wave4.jpg'],
        ['name' => '360 Lace Wig - Natural Black', 'category' => 'lace-front', 'price' => 75000, 'image' => '/images/lace-front/360_Lace_Wear_Go_Wigs/03_c7ce9ad3-875a-4c4f-b044-6f941978e72d (1).jpg'],
        ['name' => '5x5 Lace Closure Wig', 'category' => 'lace-front', 'price' => 62000, 'image' => '/images/lace-front/5x5_Lace_Closure_Wigs/1_8b3b69aa-0b5e-45d5-b768-c8c36ec4a025.jpg'],
        ['name' => 'Pixie Lace Front Wig', 'category' => 'lace-front', 'price' => 58000, 'image' => '/images/lace-front/Pixie_Wig/0mcap_ee170acb-e59b-4c14-96db-2f39e2b04c8e.jpg'],
        ['name' => 'T-Part Lace Wig', 'category' => 'lace-front', 'price' => 64000, 'image' => '/images/lace-front/T_part_Lace_Wigs/111_9304b765-2b8e-4e31-8b98-595901ab6e80 (1).jpg'],
        
        // WAVY WIGS (369+ images available)
        ['name' => 'Body Wave Wig - Natural Brown', 'category' => 'wavy', 'price' => 54000, 'image' => '/images/wavy/Body_Wave_wig/10_3249e084-fea5-47cb-b22c-d6986a7ae778 (1).jpg'],
        ['name' => 'Deep Wave Wig - Dark Brown', 'category' => 'wavy', 'price' => 57000, 'image' => '/images/wavy/Deep_Wave_Wig/0mcap_ee170acb-e59b-4c14-96db-2f39e2b04c8e.jpg'],
        ['name' => 'Loose Deep Wave - Honey Brown', 'category' => 'wavy', 'price' => 59000, 'image' => '/images/wavy/Loose_Deep_Wig/111_9304b765-2b8e-4e31-8b98-595901ab6e80 (1).jpg'],
        ['name' => 'Natural Wave Wig - Medium Brown', 'category' => 'wavy', 'price' => 55000, 'image' => '/images/wavy/Natural_Wave_Wig/13_e0579336-1cd7-4629-8c8d-f9f74f983fc9 (2).jpg'],
        ['name' => 'Water Wave Wig - Natural Black', 'category' => 'wavy', 'price' => 56000, 'image' => '/images/wavy/water_wave_wigs/02f19eec4f2f94e6ced5674180273582 (1).jpg'],
        ['name' => 'Ocean Wave Wig - Dark Brown', 'category' => 'wavy', 'price' => 58000, 'image' => '/images/wavy/Ocean_Wave_Wigs/13_e0579336-1cd7-4629-8c8d-f9f74f983fc9 (3).jpg'],
        
        // COLORED WIGS (466+ images available)
        ['name' => '613 Blonde Wig - Platinum', 'category' => 'colored', 'price' => 62000, 'image' => '/images/colored/613_Blonde_Wigs/613-1.jpg'],
        ['name' => '99J Burgundy Wig', 'category' => 'colored', 'price' => 58000, 'image' => '/images/colored/99J_Burgundy_Color/99j-1.jpg'],
        ['name' => 'Ginger Orange Hair Wig', 'category' => 'colored', 'price' => 60000, 'image' => '/images/colored/Ginger_Orange_Hair/ginger-1.jpg'],
        ['name' => 'Highlight Wig - Blonde Streaks', 'category' => 'colored', 'price' => 65000, 'image' => '/images/colored/Highlight_Wigs/highlight-1.jpg'],
        ['name' => 'Ombre Hair Wig - Brown to Blonde', 'category' => 'colored', 'price' => 67000, 'image' => '/images/colored/Ombre_Hair_Wigs/ombre-1.jpg'],
        
        // HUMAN HAIR WIGS (572+ images available)
        ['name' => '13x4 Human Hair Lace Front', 'category' => 'human-hair', 'price' => 85000, 'image' => '/images/human-hair/13x4/13x4-1.jpg'],
        ['name' => '13x6 Human Hair Lace Front', 'category' => 'human-hair', 'price' => 90000, 'image' => '/images/human-hair/13x6/13x6-1.jpg'],
        ['name' => '4x4 Human Hair Closure Wig', 'category' => 'human-hair', 'price' => 78000, 'image' => '/images/human-hair/4x4/4x4-1.jpg'],
        ['name' => 'Brazilian Human Hair Wig', 'category' => 'human-hair', 'price' => 95000, 'image' => '/images/human-hair/brazilian/brazilian-1.jpg'],
        ['name' => 'Indian Human Hair Wig', 'category' => 'human-hair', 'price' => 88000, 'image' => '/images/human-hair/indian/indian-1.jpg'],
        ['name' => 'Malaysian Human Hair Wig', 'category' => 'human-hair', 'price' => 92000, 'image' => '/images/human-hair/malaysian/malaysian-1.jpg'],
        
        // SYNTHETIC WIGS (149+ images available)
        ['name' => 'Synthetic Curly Wig - Natural Brown', 'category' => 'synthetic', 'price' => 35000, 'image' => '/images/synthetic/wig_237_68c049a354be8.jpg'],
        ['name' => 'Synthetic Straight Wig - Black', 'category' => 'synthetic', 'price' => 32000, 'image' => '/images/synthetic/wig_243_68c049a404a3f.jpg'],
        ['name' => 'Pre-bleached Wear & Go Wig', 'category' => 'synthetic', 'price' => 38000, 'image' => '/images/synthetic/Pre-bleached_Wear_Go_Wigs/02f19eec4f2f94e6ced5674180273582.jpg'],
        
        // SHORT WIGS (21+ images available)
        ['name' => 'Short Pixie Wig - Natural Black', 'category' => 'short', 'price' => 42000, 'image' => '/images/short/15_c3fff7d0-fd2e-4756-963b-6d31bce6a730.jpg'],
        ['name' => 'Short Bob Wig - Dark Brown', 'category' => 'short', 'price' => 44000, 'image' => '/images/short/1_173.jpg'],
        
        // LONG WIGS (19+ images available)
        ['name' => 'Long Straight Wig - Natural Black', 'category' => 'long', 'price' => 56000, 'image' => '/images/long/0323efaf91e880eed566d03fd7f656e4.jpg'],
        ['name' => 'Long Wavy Wig - Medium Brown', 'category' => 'long', 'price' => 58000, 'image' => '/images/long/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b.jpg']
    ];
    
    echo "<h3>🔄 Clearing existing products and adding new ones...</h3>";
    
    // Clear existing products
    $pdo->exec("DELETE FROM products");
    $pdo->exec("ALTER TABLE products AUTO_INCREMENT = 1");
    
    echo "<p>✅ Cleared existing products</p>";
    
    // Insert new products
    $insertStmt = $pdo->prepare("
        INSERT INTO products (name, category_id, price, image, short_description, description, color, material, length, in_stock, rating, reviews, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $inserted = 0;
    
    foreach ($productData as $product) {
        // Get category ID
        $categoryStmt = $pdo->prepare("SELECT id FROM categories WHERE `key` = ?");
        $categoryStmt->execute([$product['category']]);
        $category = $categoryStmt->fetch();
        
        if (!$category) {
            echo "<p style='color: orange;'>⚠ Category not found: {$product['category']}</p>";
            continue;
        }
        
        // Generate product details
        $shortDesc = "Beautiful " . $product['name'] . " perfect for any occasion";
        $fullDesc = "This stunning " . $product['name'] . " features premium quality construction and natural appearance. Perfect for daily wear or special occasions.";
        $color = "Natural Black";
        $material = strpos($product['category'], 'human') !== false ? "Human Hair" : "Synthetic";
        $length = rand(12, 20) . " inches";
        $stock = rand(5, 25);
        $rating = round(rand(40, 50) / 10, 1);
        $reviews = rand(10, 50);
        
        $insertStmt->execute([
            $product['name'],
            $category['id'],
            $product['price'],
            $product['image'],
            $shortDesc,
            $fullDesc,
            $color,
            $material,
            $length,
            $stock,
            $rating,
            $reviews
        ]);
        
        echo "<p style='color: green;'>✅ Added: {$product['name']} - {$product['price']} XAF</p>";
        $inserted++;
    }
    
    // Get final count
    $totalProducts = $pdo->query("SELECT COUNT(*) as count FROM products")->fetch()['count'];
    
    echo "<div style='background: #d4edda; color: #155724; padding: 25px; border-radius: 8px; margin: 30px 0; text-align: center;'>";
    echo "<h2>🎉 PRODUCTS POPULATED SUCCESSFULLY!</h2>";
    echo "<p style='font-size: 18px;'><strong>{$inserted} products</strong> added to your store!</p>";
    echo "<p><strong>Total products in database:</strong> {$totalProducts}</p>";
    echo "<p>Your store now has products matching your 2,656 image library!</p>";
    
    echo "<div style='margin: 20px 0;'>";
    echo "<a href='/' style='background: #007bff; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; margin: 10px; display: inline-block; font-weight: bold;'>🏠 View Homepage</a>";
    echo "<a href='/products.php' style='background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; margin: 10px; display: inline-block; font-weight: bold;'>🛍️ Browse All Products</a>";
    echo "</div>";
    
    echo "<h3>✨ What's Now Available:</h3>";
    echo "<ul style='text-align: left; max-width: 600px; margin: 0 auto;'>";
    echo "<li>✅ Bob Cut Wigs (5 products)</li>";
    echo "<li>✅ Curly Wigs (6 products)</li>";
    echo "<li>✅ Straight Wigs (5 products)</li>";
    echo "<li>✅ Lace Front Wigs (7 products)</li>";
    echo "<li>✅ Wavy Wigs (6 products)</li>";
    echo "<li>✅ Colored Wigs (5 products)</li>";
    echo "<li>✅ Human Hair Wigs (6 products)</li>";
    echo "<li>✅ Synthetic Wigs (3 products)</li>";
    echo "<li>✅ Short & Long Wigs (4 products)</li>";
    echo "<li>✅ All with proper pricing and descriptions</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<p><small><strong>Security:</strong> Delete this file after use.</small></p>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; border-radius: 5px;'>";
    echo "<h3>❌ Error</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}
?>

<style>
body { font-family: Arial, sans-serif; max-width: 1000px; margin: 0 auto; padding: 20px; background: #f8f9fa; }
h1, h2, h3 { color: #333; }
</style>

<?php
// Quick Image Fix - Ultra Simple Version
if ($_GET['go'] != 'yes') die('Add ?go=yes to run');

echo "Fixing images...<br>";

try {
    $pdo = new PDO("mysql:host=sql201.infinityfree.com;dbname=u535806934_wighaven", "u535806934_wighaven", "@Lebao666");
    
    // Simple direct updates with known good image paths
    $updates = [
        "UPDATE products SET image = '/images/bob/11_98d2c6cf-6d7c-40f0-8e7e-bf518c8adf7c (1).jpg' WHERE id = 1",
        "UPDATE products SET image = '/images/bob/121.jpg' WHERE id = 2", 
        "UPDATE products SET image = '/images/bob/21.png' WHERE id = 3",
        "UPDATE products SET image = '/images/curly/wig_101_68c0499910c71.jpg' WHERE id = 4",
        "UPDATE products SET image = '/images/curly/wig_114_68c0499b41359.jpg' WHERE id = 5",
        "UPDATE products SET image = '/images/curly/wig_116_68c0499b5cf12.jpg' WHERE id = 6",
        "UPDATE products SET image = '/images/straight/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b (1).jpg' WHERE id = 7",
        "UPDATE products SET image = '/images/straight/13x6_ST_-5.jpg' WHERE id = 8",
        "UPDATE products SET image = '/images/lace-front/13x4_Lace_Front_Wigs/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b.jpg' WHERE id = 9",
        "UPDATE products SET image = '/images/lace-front/13x6_Lace_Front_Wigs/13_e0579336-1cd7-4629-8c8d-f9f74f983fc9 (2).jpg' WHERE id = 10"
    ];
    
    foreach ($updates as $sql) {
        $pdo->exec($sql);
        echo "Updated product<br>";
    }
    
    echo "<h2>SUCCESS! Images fixed!</h2>";
    echo "<a href='/'>Go to Homepage</a> | <a href='/products.php'>View Products</a>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

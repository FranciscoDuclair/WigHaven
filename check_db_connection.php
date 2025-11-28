<?php
// Database Connection Test for Hostinger
if ($_GET['test'] != 'yes') die('Add ?test=yes to run');

echo "<h1>Database Connection Test</h1>";

// Try different possible Hostinger database hosts
$hosts = [
    'localhost',
    'sql201.infinityfree.com',
    'sql200.infinityfree.com',
    'sql202.infinityfree.com',
    'mysql.hostinger.com',
    '127.0.0.1'
];

$dbname = 'u535806934_wighaven';
$username = 'u535806934_wighaven';
$password = '@Lebao666';

echo "<p>Testing database connections...</p>";

foreach ($hosts as $host) {
    echo "<p>Testing host: <strong>$host</strong> ... ";
    
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
            PDO::ATTR_TIMEOUT => 5,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        
        // Test a simple query
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
        $result = $stmt->fetch();
        
        echo "<span style='color: green;'>✅ SUCCESS! Found {$result['count']} products</span></p>";
        
        // If successful, create the working fix script
        $workingHost = $host;
        break;
        
    } catch (Exception $e) {
        echo "<span style='color: red;'>❌ Failed: " . $e->getMessage() . "</span></p>";
    }
}

if (isset($workingHost)) {
    echo "<h2>Creating Working Fix Script</h2>";
    
    $fixScript = "<?php
// Working Image Fix Script
if (\$_GET['fix'] != 'now') die('Add ?fix=now to run');

echo 'Fixing images with working database connection...<br>';

try {
    \$pdo = new PDO('mysql:host=$workingHost;dbname=$dbname', '$username', '$password');
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Update products with correct image paths
    \$updates = [
        \"UPDATE products SET image = '/images/bob/11_98d2c6cf-6d7c-40f0-8e7e-bf518c8adf7c (1).jpg' WHERE id = 1\",
        \"UPDATE products SET image = '/images/bob/121.jpg' WHERE id = 2\", 
        \"UPDATE products SET image = '/images/bob/21.png' WHERE id = 3\",
        \"UPDATE products SET image = '/images/curly/wig_101_68c0499910c71.jpg' WHERE id = 4\",
        \"UPDATE products SET image = '/images/curly/wig_114_68c0499b41359.jpg' WHERE id = 5\",
        \"UPDATE products SET image = '/images/curly/wig_116_68c0499b5cf12.jpg' WHERE id = 6\",
        \"UPDATE products SET image = '/images/straight/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b (1).jpg' WHERE id = 7\",
        \"UPDATE products SET image = '/images/straight/13x6_ST_-5.jpg' WHERE id = 8\",
        \"UPDATE products SET image = '/images/lace-front/13x4_Lace_Front_Wigs/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b.jpg' WHERE id = 9\",
        \"UPDATE products SET image = '/images/lace-front/13x6_Lace_Front_Wigs/13_e0579336-1cd7-4629-8c8d-f9f74f983fc9 (2).jpg' WHERE id = 10\"
    ];
    
    \$updated = 0;
    foreach (\$updates as \$sql) {
        \$pdo->exec(\$sql);
        \$updated++;
        echo \"Updated product \$updated<br>\";
    }
    
    echo \"<h2 style='color: green;'>SUCCESS! All \$updated products updated!</h2>\";
    echo \"<p><a href='/' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>View Homepage</a></p>\";
    echo \"<p><a href='/products.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>View Products</a></p>\";
    echo \"<p><small>Delete this file after use.</small></p>\";
    
} catch (Exception \$e) {
    echo 'Error: ' . \$e->getMessage();
}
?>";
    
    file_put_contents('working_fix.php', $fixScript);
    
    echo "<p style='color: green;'>✅ Created working_fix.php with correct database host!</p>";
    echo "<p><strong>Next step:</strong> <a href='/working_fix.php?fix=now' style='background: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px;'>Run Image Fix</a></p>";
    
} else {
    echo "<h2 style='color: red;'>No Working Database Connection Found</h2>";
    echo "<p>Please check your Hostinger database settings in the control panel.</p>";
    echo "<p>Look for the correct MySQL hostname in your hosting dashboard.</p>";
}
?>

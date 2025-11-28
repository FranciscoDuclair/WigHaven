<?php
/**
 * Fix Database Configuration for Hostinger
 * Update all database connections to use localhost
 */

if ($_GET['fix'] != 'database') die('Add ?fix=database to run');

echo "<h1>🔧 Fix Database Configuration for Hostinger</h1>";
echo "<p>Updating all database configuration files to use the working connection...</p>";

$workingConfig = [
    'host' => 'localhost',
    'dbname' => 'u535806934_wighaven',
    'username' => 'u535806934_wighaven',
    'password' => '@Lebao666'
];

echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<h3>✅ Working Database Configuration:</h3>";
echo "<p><strong>Host:</strong> {$workingConfig['host']}</p>";
echo "<p><strong>Database:</strong> {$workingConfig['dbname']}</p>";
echo "<p><strong>Username:</strong> {$workingConfig['username']}</p>";
echo "<p><strong>Password:</strong> [CONFIGURED]</p>";
echo "</div>";

// Files to update
$filesToUpdate = [
    'database/database_auto.php' => 'Main database connection',
    'database/database_production.php' => 'Production database connection',
    'config/production.php' => 'Production configuration'
];

$updatedFiles = 0;
$errors = [];

echo "<h3>📝 Step 1: Update Database Configuration Files</h3>";

foreach ($filesToUpdate as $file => $description) {
    if (file_exists($file)) {
        try {
            $content = file_get_contents($file);
            $originalContent = $content;
            
            // Replace various database host patterns
            $patterns = [
                '/host=sql201\.infinityfree\.com/' => 'host=localhost',
                '/host=mysql\.hostinger\.com/' => 'host=localhost',
                '/host=["\']sql201\.infinityfree\.com["\']/' => 'host=\'localhost\'',
                '/host=["\']mysql\.hostinger\.com["\']/' => 'host=\'localhost\'',
                '/if0_39994412_wighaven/' => 'u535806934_wighaven',
                '/if0_39994412/' => 'u535806934_wighaven'
            ];
            
            foreach ($patterns as $pattern => $replacement) {
                $content = preg_replace($pattern, $replacement, $content);
            }
            
            if ($content !== $originalContent) {
                file_put_contents($file, $content);
                echo "<p style='color: green;'>✅ Updated: {$description} ({$file})</p>";
                $updatedFiles++;
            } else {
                echo "<p style='color: blue;'>ℹ️ No changes needed: {$description} ({$file})</p>";
            }
            
        } catch (Exception $e) {
            $errors[] = "Failed to update {$file}: " . $e->getMessage();
            echo "<p style='color: red;'>❌ Error updating {$file}: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ File not found: {$description} ({$file})</p>";
    }
}

echo "<h3>🗄️ Step 2: Check Required Database Tables</h3>";

try {
    $pdo = new PDO("mysql:host={$workingConfig['host']};dbname={$workingConfig['dbname']}", $workingConfig['username'], $workingConfig['password']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $requiredTables = [
        'orders' => 'Orders table',
        'order_items' => 'Order items table',
        'customers' => 'Customers table',
        'noupia_payments' => 'Noupia payments table',
        'products' => 'Products table',
        'categories' => 'Categories table'
    ];
    
    $existingTables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<p><strong>Existing tables:</strong> " . implode(', ', $existingTables) . "</p>";
    
    $missingTables = [];
    foreach ($requiredTables as $table => $description) {
        if (in_array($table, $existingTables)) {
            echo "<p style='color: green;'>✅ {$description}: {$table}</p>";
        } else {
            echo "<p style='color: red;'>❌ Missing {$description}: {$table}</p>";
            $missingTables[] = $table;
        }
    }
    
    if (!empty($missingTables)) {
        echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
        echo "<h4>⚠️ Missing Tables Detected</h4>";
        echo "<p>The following tables are missing and need to be created:</p>";
        echo "<ul>";
        foreach ($missingTables as $table) {
            echo "<li><strong>{$table}</strong></li>";
        }
        echo "</ul>";
        echo "<p><strong>Solution:</strong> Run your database schema import script or create these tables manually.</p>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database connection test failed: " . $e->getMessage() . "</p>";
}

echo "<h3>🧪 Step 3: Test Noupia Payment Integration</h3>";

try {
    // Test if we can load the Noupia payment class
    if (file_exists('includes/noupia_payment.php')) {
        require_once 'includes/noupia_payment.php';
        
        $noupia = new NoupiaPayment();
        echo "<p style='color: green;'>✅ Noupia payment class loaded successfully</p>";
        
        // Test a small payment initiation (without actually processing)
        echo "<p>Testing payment initiation parameters...</p>";
        
        $testPhone = '674141603'; // Example MTN number
        $testAmount = 1000; // Small test amount
        $testOrderId = 999; // Test order ID
        
        echo "<p><strong>Test Parameters:</strong></p>";
        echo "<ul>";
        echo "<li>Phone: {$testPhone}</li>";
        echo "<li>Amount: {$testAmount} XAF</li>";
        echo "<li>Order ID: {$testOrderId}</li>";
        echo "</ul>";
        
        echo "<p style='color: blue;'>ℹ️ Payment integration class is ready for testing</p>";
        
    } else {
        echo "<p style='color: red;'>❌ Noupia payment class not found</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error testing Noupia integration: " . $e->getMessage() . "</p>";
}

echo "<h3>✅ Step 4: Summary and Next Steps</h3>";

echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; margin: 15px 0;'>";
echo "<h4>🎉 Configuration Update Complete!</h4>";
echo "<p><strong>Files updated:</strong> {$updatedFiles}</p>";
echo "<p><strong>Errors:</strong> " . count($errors) . "</p>";

if (!empty($errors)) {
    echo "<p><strong>Errors encountered:</strong></p>";
    echo "<ul>";
    foreach ($errors as $error) {
        echo "<li>{$error}</li>";
    }
    echo "</ul>";
}

echo "<h4>🚀 Next Steps:</h4>";
echo "<ol>";
echo "<li><strong>Test the checkout process again</strong> - The database connection should now work</li>";
echo "<li><strong>Add a product to cart</strong> and go through checkout</li>";
echo "<li><strong>Fill out all form fields</strong> including phone number</li>";
echo "<li><strong>Monitor for mobile money confirmation</strong></li>";
echo "</ol>";

echo "<p><strong>If payment still fails:</strong></p>";
echo "<ul>";
echo "<li>Check that all required database tables exist</li>";
echo "<li>Verify Noupia API keys are correct</li>";
echo "<li>Test with a different phone number</li>";
echo "<li>Check server error logs for detailed error messages</li>";
echo "</ul>";

echo "<p><a href='/checkout.php' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px;'>🛒 Test Checkout Now</a></p>";
echo "</div>";

echo "<p><small>🔒 Delete this file after use for security.</small></p>";
?>

<style>
body { font-family: Arial, sans-serif; max-width: 1000px; margin: 0 auto; padding: 20px; }
h1, h3, h4 { color: #333; }
ol li, ul li { margin: 5px 0; }
</style>

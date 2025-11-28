<?php
/**
 * Quick File Update Script for Production Database Configuration
 * This script updates all main PHP files to use production database
 */

echo "=== WIG HAVEN - QUICK FILE UPDATE FOR PRODUCTION ===\n";
echo "Updating main PHP files to use production database configuration...\n\n";

$filesToUpdate = [
    'index.php',
    'products.php', 
    'product.php',
    'cart.php',
    'checkout.php',
    'about.php',
    'contact.php',
    'webhook_noupia.php'
];

$oldInclude = "require_once __DIR__ . '/database/database_auto.php';";
$newIncludes = "require_once __DIR__ . '/config/production.php';\nrequire_once __DIR__ . '/database/database_production.php';";

$updatedFiles = 0;
$errors = [];

foreach ($filesToUpdate as $filename) {
    $filepath = __DIR__ . '/../' . $filename;
    
    if (!file_exists($filepath)) {
        $errors[] = "File not found: {$filename}";
        continue;
    }
    
    $content = file_get_contents($filepath);
    
    if (strpos($content, $oldInclude) !== false) {
        $newContent = str_replace($oldInclude, $newIncludes, $content);
        
        if (file_put_contents($filepath, $newContent)) {
            echo "✓ Updated: {$filename}\n";
            $updatedFiles++;
        } else {
            $errors[] = "Failed to write: {$filename}";
        }
    } else {
        echo "- Skipped: {$filename} (already updated or different include pattern)\n";
    }
}

echo "\n=== SUMMARY ===\n";
echo "Files updated: {$updatedFiles}\n";
echo "Errors: " . count($errors) . "\n";

if (!empty($errors)) {
    echo "\nErrors encountered:\n";
    foreach ($errors as $error) {
        echo "❌ {$error}\n";
    }
}

if ($updatedFiles > 0) {
    echo "\n✅ Files successfully updated for production!\n";
    echo "Next steps:\n";
    echo "1. Upload updated files to Hostinger\n";
    echo "2. Import mysql_schema.sql to database\n";
    echo "3. Upload all 2,656 images\n";
    echo "4. Run deployment/deploy.php to verify\n";
} else {
    echo "\n⚠ No files were updated. Please check file paths and content.\n";
}

echo "\n=== END OF UPDATE ===\n";
?>

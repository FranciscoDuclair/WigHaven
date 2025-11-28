<?php
/**
 * Database Migration: Add delivery phone support
 * Run this script once to add the delivery_phone column to customers table
 */

require_once __DIR__ . '/database.php';

try {
    $db = Database::getInstance();
    
    echo "Starting database migration for delivery phone support...\n";
    
    // Check if delivery_phone column already exists (SQLite syntax)
    $checkColumn = "PRAGMA table_info(customers)";
    $columns = $db->query($checkColumn);
    
    $hasDeliveryPhone = false;
    $hasCity = false;
    $hasZipCode = false;
    
    foreach ($columns as $column) {
        if ($column['name'] === 'delivery_phone') {
            $hasDeliveryPhone = true;
        }
        if ($column['name'] === 'city') {
            $hasCity = true;
        }
        if ($column['name'] === 'zip_code') {
            $hasZipCode = true;
        }
    }
    
    if (!$hasDeliveryPhone) {
        echo "Adding delivery_phone column to customers table...\n";
        $db->execute("ALTER TABLE customers ADD COLUMN delivery_phone TEXT");
        echo "✅ delivery_phone column added successfully\n";
    } else {
        echo "✅ delivery_phone column already exists\n";
    }
    
    if (!$hasCity) {
        echo "Adding city column to customers table...\n";
        $db->execute("ALTER TABLE customers ADD COLUMN city TEXT");
        echo "✅ city column added successfully\n";
    } else {
        echo "✅ city column already exists\n";
    }
    
    if (!$hasZipCode) {
        echo "Adding zip_code column to customers table...\n";
        $db->execute("ALTER TABLE customers ADD COLUMN zip_code TEXT");
        echo "✅ zip_code column added successfully\n";
    } else {
        echo "✅ zip_code column already exists\n";
    }
    
    // Add index for delivery phone if it doesn't exist
    try {
        $db->execute("CREATE INDEX IF NOT EXISTS idx_customers_delivery_phone ON customers (delivery_phone)");
        echo "✅ Index for delivery_phone created successfully\n";
    } catch (Exception $e) {
        echo "⚠️ Index creation skipped: " . $e->getMessage() . "\n";
    }
    
    echo "\n🎉 Migration completed successfully!\n";
    echo "Customers can now provide optional delivery contact phone numbers.\n";
    
} catch (Exception $e) {
    echo "❌ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
?>

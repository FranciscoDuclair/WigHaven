-- Add delivery_phone column to customers table
-- This allows customers to provide an optional phone number for delivery notifications

ALTER TABLE `customers` 
ADD COLUMN `delivery_phone` varchar(20) DEFAULT NULL 
AFTER `phone`;

-- Add city and zip_code columns if they don't exist
ALTER TABLE `customers` 
ADD COLUMN `city` varchar(100) DEFAULT NULL 
AFTER `address`;

ALTER TABLE `customers` 
ADD COLUMN `zip_code` varchar(20) DEFAULT NULL 
AFTER `city`;

-- Add index for delivery phone lookups
CREATE INDEX `idx_customers_delivery_phone` ON `customers` (`delivery_phone`);

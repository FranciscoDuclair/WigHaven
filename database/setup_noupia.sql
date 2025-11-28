-- Noupia Pay Integration Database Setup
-- Run this to create the necessary tables for Noupia payments

-- Create noupia_payments table
CREATE TABLE IF NOT EXISTS `noupia_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) DEFAULT NULL,
  `noupia_reference` varchar(255) NOT NULL,
  `external_reference` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(3) DEFAULT 'XAF',
  `status` varchar(50) DEFAULT 'pending',
  `phone` varchar(20) DEFAULT NULL,
  `operator` varchar(50) DEFAULT NULL,
  `response_data` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `noupia_reference` (`noupia_reference`),
  KEY `order_id` (`order_id`),
  KEY `idx_noupia_status` (`status`),
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add noupia_reference column to orders table if it doesn't exist
ALTER TABLE `orders` 
ADD COLUMN `noupia_reference` varchar(255) DEFAULT NULL AFTER `campay_reference`,
ADD INDEX `idx_orders_noupia_ref` (`noupia_reference`);

-- Update existing orders to use Noupia (optional - only if you want to migrate existing data)
-- UPDATE `orders` SET `noupia_reference` = `campay_reference` WHERE `campay_reference` IS NOT NULL;

-- Verify the setup
SELECT 'Noupia payments table created successfully' as status;
SELECT COUNT(*) as existing_orders FROM `orders`;
DESCRIBE `noupia_payments`;
DESCRIBE `orders`;

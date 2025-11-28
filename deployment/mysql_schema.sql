-- =====================================================
-- WIG HAVEN - MYSQL PRODUCTION SCHEMA
-- Database: u535806934_wighaven
-- Host: sql201.infinityfree.com (Hostinger)
-- Created: 2025-10-18
-- =====================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- =====================================================
-- 1. CATEGORIES TABLE
-- =====================================================
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `key` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text,
  `parent_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`key`),
  KEY `idx_categories_key` (`key`),
  KEY `idx_categories_parent_id` (`parent_id`),
  FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 2. PRODUCTS TABLE
-- =====================================================
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `category_id` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(500) DEFAULT NULL,
  `short_description` text,
  `description` text,
  `color` varchar(100) DEFAULT NULL,
  `material` varchar(100) DEFAULT NULL,
  `length` varchar(100) DEFAULT NULL,
  `in_stock` int(11) DEFAULT 0,
  `rating` decimal(2,1) DEFAULT 0.0,
  `reviews` int(11) DEFAULT 0,
  `key_features` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_products_category_id` (`category_id`),
  KEY `idx_products_name_desc` (`name`, `description`(100)),
  KEY `idx_products_price` (`price`),
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 3. CUSTOMERS TABLE
-- =====================================================
CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `delivery_phone` varchar(20) DEFAULT NULL,
  `address` text,
  `city` varchar(100) DEFAULT NULL,
  `zip_code` varchar(20) DEFAULT NULL,
  `country` varchar(2) DEFAULT 'CM',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_customers_email` (`email`),
  KEY `idx_customers_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 4. ORDERS TABLE
-- =====================================================
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `payment_method` varchar(100) DEFAULT NULL,
  `payment_status` varchar(50) DEFAULT 'pending',
  `payment_phone` varchar(20) DEFAULT NULL,
  `noupia_reference` varchar(255) DEFAULT NULL,
  `shipping_address` text,
  `billing_address` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_orders_customer_id` (`customer_id`),
  KEY `idx_orders_status` (`status`),
  KEY `idx_orders_payment_status` (`payment_status`),
  KEY `idx_orders_noupia_reference` (`noupia_reference`),
  FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 5. ORDER ITEMS TABLE
-- =====================================================
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order_id` (`order_id`),
  KEY `idx_order_items_product_id` (`product_id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 6. NOUPIA PAYMENTS TABLE
-- =====================================================
CREATE TABLE `noupia_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `noupia_reference` varchar(255) NOT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(3) DEFAULT 'XAF',
  `phone_number` varchar(20) NOT NULL,
  `operator` varchar(50) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `ussd_code` varchar(100) DEFAULT NULL,
  `fee_amount` decimal(10,2) DEFAULT 0.00,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `noupia_reference` (`noupia_reference`),
  KEY `idx_noupia_payments_order_id` (`order_id`),
  KEY `idx_noupia_payments_status` (`status`),
  KEY `idx_noupia_payments_phone` (`phone_number`),
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 7. TESTIMONIALS TABLE
-- =====================================================
CREATE TABLE `testimonials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `rating` int(1) DEFAULT 5,
  `title` varchar(255) DEFAULT NULL,
  `content` text NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_testimonials_rating` (`rating`),
  KEY `idx_testimonials_featured` (`is_featured`),
  KEY `idx_testimonials_product_id` (`product_id`),
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 8. CONTACT MESSAGES TABLE
-- =====================================================
CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `status` varchar(50) DEFAULT 'new',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_messages_status` (`status`),
  KEY `idx_contact_messages_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- INSERT INITIAL DATA
-- =====================================================

-- Categories
INSERT INTO `categories` (`id`, `key`, `name`, `description`, `parent_id`) VALUES
(1, 'bob', 'Bob Cut Wigs', 'Stylish bob cut wigs in various lengths and colors', NULL),
(2, 'curly', 'Curly Wigs', 'Beautiful curly wigs for natural and glamorous looks', NULL),
(3, 'straight', 'Straight Wigs', 'Sleek and smooth straight hair wigs', NULL),
(4, 'lace-front', 'Lace Front Wigs', 'Premium lace front wigs for natural hairline', NULL),
(5, 'colored', 'Colored Wigs', 'Vibrant colored wigs in various shades', NULL),
(6, 'human-hair', 'Human Hair Wigs', 'Premium 100% human hair wigs', NULL),
(7, 'synthetic', 'Synthetic Wigs', 'High-quality synthetic fiber wigs', NULL),
(8, 'short', 'Short Wigs', 'Chic short length wigs', NULL),
(9, 'long', 'Long Wigs', 'Elegant long length wigs', NULL),
(10, 'wavy', 'Wavy Wigs', 'Natural wavy texture wigs', NULL);

-- Sample Products (10 initial products)
INSERT INTO `products` (`id`, `name`, `category_id`, `price`, `image`, `short_description`, `description`, `color`, `material`, `length`, `in_stock`, `rating`, `reviews`, `key_features`) VALUES
(1, 'Classic Bob Wig - Natural Black', 1, 45000, '/images/bob/11_98d2c6cf-6d7c-40f0-8e7e-bf518c8adf7c (1).jpg', 'Timeless bob cut in natural black', 'A classic bob wig that never goes out of style. Perfect for everyday wear with a natural black color that complements all skin tones.', 'Natural Black', 'Synthetic', '12 inches', 15, 4.5, 23, 'Heat resistant,Natural hairline,Easy to style,Comfortable cap'),
(2, 'Asymmetrical Bob - Chocolate Brown', 1, 52000, '/images/bob/121.jpg', 'Modern asymmetrical bob in rich brown', 'Contemporary asymmetrical bob with longer front pieces. Rich chocolate brown color adds warmth and sophistication.', 'Chocolate Brown', 'Human Hair', '10-14 inches', 8, 4.7, 18, 'Human hair,Asymmetrical cut,Rich color,Professional styling'),
(3, 'Blunt Bob - Jet Black', 1, 48000, '/images/bob/21.png', 'Sharp blunt cut bob for bold looks', 'Make a statement with this sharp blunt bob. Clean lines and jet black color create a bold, modern appearance.', 'Jet Black', 'Synthetic', '11 inches', 12, 4.3, 31, 'Blunt cut,Bold style,Easy maintenance,Versatile styling'),
(4, 'Curly Afro Wig - Natural Brown', 2, 55000, '/images/curly/afro-natural-brown.jpg', 'Beautiful natural afro texture', 'Embrace your natural beauty with this gorgeous afro-textured wig. Soft, bouncy curls in a warm natural brown shade.', 'Natural Brown', 'Human Hair', '14 inches', 6, 4.8, 42, 'Natural texture,Bouncy curls,Human hair,Comfortable fit'),
(5, 'Loose Curls - Honey Blonde', 2, 58000, '/images/curly/wig_101_68c0499910c71.jpg', 'Soft loose curls in honey blonde', 'Romantic loose curls in a stunning honey blonde shade. Perfect for special occasions or everyday glamour.', 'Honey Blonde', 'Human Hair', '16 inches', 4, 4.6, 27, 'Loose curls,Honey blonde,Romantic style,Premium quality'),
(6, 'Tight Curls - Dark Brown', 2, 51000, '/images/curly/wig_114_68c0499b41359.jpg', 'Defined tight curls for volume', 'Get maximum volume with these beautifully defined tight curls. Dark brown color is universally flattering.', 'Dark Brown', 'Synthetic', '13 inches', 9, 4.4, 35, 'Tight curls,Volume,Dark brown,Long-lasting'),
(7, 'Sleek Straight - Jet Black', 3, 46000, '/images/straight/0mcap_29f8de66-0ea2-428d-b22b-73ec4d95902b (1).jpg', 'Ultra-sleek straight hair', 'Achieve the perfect sleek look with this ultra-straight wig. Jet black color provides classic elegance.', 'Jet Black', 'Synthetic', '18 inches', 11, 4.5, 29, 'Ultra straight,Sleek finish,Classic color,Easy styling'),
(8, 'Straight Bob - Chestnut Brown', 3, 49000, '/images/straight/13x6_ST_-5.jpg', 'Straight bob in warm chestnut', 'Combine the classic bob with straight texture. Warm chestnut brown adds richness and depth.', 'Chestnut Brown', 'Human Hair', '12 inches', 7, 4.7, 21, 'Straight texture,Bob cut,Warm brown,Natural look'),
(9, 'Lace Front Straight - Natural Black', 4, 65000, '/images/straight/13x6_ST_-8 (1).jpg', 'Premium lace front with straight hair', 'Our premium lace front wig offers the most natural hairline. Straight texture in classic natural black.', 'Natural Black', 'Human Hair', '20 inches', 3, 4.9, 16, 'Lace front,Natural hairline,Premium quality,Straight hair'),
(10, 'Lace Front Curly - Auburn', 4, 68000, '/images/curly/wig_116_68c0499b5cf12.jpg', 'Lace front with beautiful curls', 'Stunning lace front wig with gorgeous curly texture. Rich auburn color adds warmth and dimension.', 'Auburn', 'Human Hair', '18 inches', 5, 4.8, 24, 'Lace front,Curly texture,Auburn color,Premium construction');

-- Sample Testimonials
INSERT INTO `testimonials` (`id`, `name`, `location`, `rating`, `title`, `content`, `product_id`, `is_featured`) VALUES
(1, 'Marie Dubois', 'Yaoundé, Cameroon', 5, 'Perfect Quality!', 'I absolutely love my new wig! The quality is amazing and it looks so natural. Everyone thinks it\'s my real hair!', 1, 1),
(2, 'Fatima Hassan', 'Douala, Cameroon', 5, 'Fast Delivery', 'Ordered on Monday, received on Wednesday. The wig is beautiful and exactly as described. Will definitely order again!', 4, 1),
(3, 'Grace Mbeki', 'Libreville, Gabon', 4, 'Great Value', 'Excellent quality for the price. The color is perfect and it fits comfortably. Highly recommended!', 7, 1),
(4, 'Aminata Diallo', 'Bangui, CAR', 5, 'Love It!', 'This is my third wig from Wig Haven. Consistent quality and great customer service. Thank you!', 2, 0);

COMMIT;

-- =====================================================
-- INDEXES FOR PERFORMANCE
-- =====================================================
-- Additional indexes for better performance
CREATE INDEX idx_products_stock ON products(in_stock);
CREATE INDEX idx_products_rating ON products(rating);
CREATE INDEX idx_orders_created_at ON orders(created_at);
CREATE INDEX idx_noupia_payments_created_at ON noupia_payments(created_at);

-- =====================================================
-- END OF SCHEMA
-- =====================================================

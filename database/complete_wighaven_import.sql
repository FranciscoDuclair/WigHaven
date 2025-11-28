-- Complete Wig Haven Database Import Script
-- For InfinityFree MySQL Database: if0_39994412_wighaven
-- Execute this entire script in phpMyAdmin

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ===================================
-- 1. CREATE TABLES
-- ===================================

-- Categories table with hierarchical support
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `key` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text,
  `parent_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`key`),
  KEY `parent_id` (`parent_id`),
  FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Products table with all necessary columns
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
  `in_stock` int(11) DEFAULT 1,
  `rating` decimal(2,1) DEFAULT 4.5,
  `reviews` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  KEY `idx_products_name_desc` (`name`, `description`(100)),
  KEY `idx_products_price` (`price`),
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Customers table with delivery phone support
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
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_customers_email` (`email`),
  KEY `idx_customers_delivery_phone` (`delivery_phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Orders table with complete payment support
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `payment_method` varchar(100) DEFAULT NULL,
  `payment_status` varchar(50) DEFAULT 'pending',
  `payment_phone` varchar(20) DEFAULT NULL,
  `noupia_reference` varchar(255) DEFAULT NULL,
  `shipping_address` text DEFAULT NULL,
  `billing_address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `idx_orders_noupia_ref` (`noupia_reference`),
  KEY `idx_orders_status` (`status`),
  KEY `idx_orders_payment_phone` (`payment_phone`),
  FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Order items table
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Noupia payments table
CREATE TABLE `noupia_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) DEFAULT NULL,
  `noupia_reference` varchar(255) NOT NULL,
  `external_reference` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(3) DEFAULT 'XAF',
  `status` varchar(50) DEFAULT 'pending',
  `phone` varchar(20) DEFAULT NULL,
  `operator` varchar(50) DEFAULT NULL,
  `response_data` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `noupia_reference` (`noupia_reference`),
  KEY `order_id` (`order_id`),
  KEY `idx_noupia_status` (`status`),
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Testimonials table
CREATE TABLE `testimonials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `rating` int(11) DEFAULT 5,
  `text` text NOT NULL,
  `language` varchar(2) DEFAULT 'en',
  `keywords` text DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_testimonials_language` (`language`),
  KEY `idx_testimonials_featured` (`is_featured`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contact messages table
CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===================================
-- 2. INSERT SAMPLE DATA
-- ===================================

-- Insert main categories
INSERT INTO `categories` (`id`, `key`, `name`, `description`, `parent_id`) VALUES
(1, 'bob', 'Bob Cut Wigs', 'Stylish bob cut wigs for a modern look', NULL),
(2, 'curly', 'Curly Wigs', 'Beautiful curly wigs for natural texture', NULL),
(3, 'straight', 'Straight Wigs', 'Sleek straight wigs for elegant style', NULL),
(4, 'lace-front', 'Lace Front Wigs', 'Natural-looking lace front wigs', NULL),
(5, 'colored', 'Colored Wigs', 'Vibrant colored wigs for bold looks', NULL),
(6, 'human-hair', 'Human Hair Wigs', 'Premium human hair wigs', NULL),
(7, 'synthetic', 'Synthetic Wigs', 'Quality synthetic wigs', NULL),
(8, 'short', 'Short Wigs', 'Chic short length wigs', NULL),
(9, 'long', 'Long Wigs', 'Glamorous long wigs', NULL),
(10, 'wavy', 'Wavy Wigs', 'Natural wavy texture wigs', NULL);

-- Insert subcategories
INSERT INTO `categories` (`id`, `key`, `name`, `description`, `parent_id`) VALUES
(11, 'bob-short', 'Short Bob', 'Classic short bob cuts', 1),
(12, 'bob-long', 'Long Bob', 'Trendy long bob styles', 1),
(13, 'curly-afro', 'Afro Curly', 'Natural afro curly texture', 2),
(14, 'curly-loose', 'Loose Curls', 'Soft loose curl patterns', 2),
(15, 'colored-blonde', 'Blonde Wigs', 'Beautiful blonde shades', 5),
(16, 'colored-burgundy', 'Burgundy Wigs', 'Rich burgundy colors', 5);

-- Insert comprehensive product catalog (50+ products)
INSERT INTO `products` (`id`, `name`, `category_id`, `price`, `image`, `short_description`, `description`, `color`, `material`, `length`, `in_stock`, `rating`, `reviews`) VALUES
-- Bob Cut Wigs
(1, 'Classic Bob Wig - Natural Black', 1, 45000, '/images/bob/classic-bob-black.jpg', 'Elegant classic bob in natural black', 'A timeless classic bob wig crafted with premium synthetic fibers. Features a natural hairline and comfortable cap construction. Perfect for everyday wear or special occasions.', 'Natural Black', 'Synthetic', '12 inches', 1, 4.5, 23),
(2, 'Asymmetrical Bob - Chocolate Brown', 1, 48000, '/images/bob/asymmetrical-brown.jpg', 'Trendy asymmetrical bob with modern flair', 'Contemporary asymmetrical bob that adds sophistication to any look. One side longer than the other for a chic, edgy appearance.', 'Chocolate Brown', 'Synthetic', '10-14 inches', 1, 4.6, 18),
(3, 'Blunt Bob - Jet Black', 1, 42000, '/images/bob/blunt-bob-black.jpg', 'Sharp blunt cut bob for bold statement', 'Precision-cut blunt bob that frames the face beautifully. Clean lines and sleek finish make this perfect for professional settings.', 'Jet Black', 'Synthetic', '11 inches', 1, 4.4, 31),

-- Curly Wigs
(4, 'Curly Afro Wig - Dark Brown', 2, 52000, '/images/curly/afro-curly-brown.jpg', 'Beautiful afro curly wig in dark brown', 'Embrace your natural beauty with this stunning afro curly wig. Made with high-quality synthetic fibers that mimic natural hair texture. Breathable cap for all-day comfort.', 'Dark Brown', 'Synthetic', '14 inches', 1, 4.7, 31),
(5, 'Loose Curls Wig - Honey Blonde', 2, 55000, '/images/curly/loose-curls-blonde.jpg', 'Soft loose curls in gorgeous honey blonde', 'Romantic loose curls that bounce with every step. This honey blonde shade complements all skin tones beautifully.', 'Honey Blonde', 'Synthetic', '16 inches', 1, 4.8, 27),
(6, 'Tight Curls Wig - Auburn', 2, 49000, '/images/curly/tight-curls-auburn.jpg', 'Defined tight curls in rich auburn', 'Voluminous tight curls that add texture and dimension. Rich auburn color with natural highlights throughout.', 'Auburn', 'Synthetic', '13 inches', 1, 4.5, 22),

-- Straight Wigs
(7, 'Straight Lace Front Wig - Jet Black', 4, 68000, '/images/lace-front/straight-lace-black.jpg', 'Premium lace front wig with straight texture', 'Professional-grade lace front wig with hand-tied hairline for the most natural appearance. Heat-resistant fibers allow for styling versatility. Perfect for professional settings.', 'Jet Black', 'Heat-Resistant Synthetic', '18 inches', 1, 4.8, 45),
(8, 'Sleek Straight Wig - Dark Brown', 3, 46000, '/images/straight/sleek-straight-brown.jpg', 'Ultra-sleek straight hair in dark brown', 'Pin-straight hair that flows like silk. Perfect for achieving that salon-fresh look every day.', 'Dark Brown', 'Synthetic', '20 inches', 1, 4.6, 19),
(9, 'Long Straight Wig - Natural Black', 3, 50000, '/images/straight/long-straight-black.jpg', 'Luxurious long straight hair', 'Floor-length straight hair that makes a dramatic statement. Lightweight construction ensures comfort even with the length.', 'Natural Black', 'Synthetic', '24 inches', 1, 4.7, 33),

-- Wavy Wigs
(10, 'Beach Waves Wig - Honey Blonde', 10, 58000, '/images/wavy/honey-blonde-wavy.jpg', 'Gorgeous wavy wig in honey blonde', 'Turn heads with this stunning honey blonde wavy wig. Features soft waves and a natural-looking part. Made with premium synthetic fibers for durability and style retention.', 'Honey Blonde', 'Synthetic', '16 inches', 1, 4.6, 28),
(11, 'Loose Waves Wig - Caramel Brown', 10, 54000, '/images/wavy/loose-waves-caramel.jpg', 'Soft loose waves in warm caramel', 'Effortless waves that look naturally tousled. Warm caramel brown with subtle highlights.', 'Caramel Brown', 'Synthetic', '15 inches', 1, 4.5, 24),
(12, 'Deep Waves Wig - Burgundy', 10, 62000, '/images/wavy/deep-waves-burgundy.jpg', 'Dramatic deep waves in rich burgundy', 'Bold burgundy color with deep, defined waves. Perfect for making a fashion statement.', 'Burgundy', 'Heat-Resistant Synthetic', '18 inches', 1, 4.7, 29),

-- Long Wigs
(13, 'Long Straight Wig - Chocolate Brown', 9, 62000, '/images/long/long-straight-brown.jpg', 'Luxurious long straight wig', 'Make a statement with this beautiful long straight wig in rich chocolate brown. Silky smooth texture and natural movement. Perfect for special events or everyday glamour.', 'Chocolate Brown', 'Synthetic', '22 inches', 1, 4.4, 19),
(14, 'Long Wavy Wig - Golden Blonde', 9, 65000, '/images/long/long-wavy-blonde.jpg', 'Glamorous long wavy hair in golden blonde', 'Hollywood glamour with these long, flowing waves. Golden blonde color adds warmth and radiance.', 'Golden Blonde', 'Synthetic', '24 inches', 1, 4.8, 35),
(15, 'Long Curly Wig - Natural Black', 9, 59000, '/images/long/long-curly-black.jpg', 'Voluminous long curly hair', 'Full-bodied curls that cascade down beautifully. Natural black color works with any outfit.', 'Natural Black', 'Synthetic', '20 inches', 1, 4.6, 26),

-- Short Wigs
(16, 'Short Curly Wig - Auburn', 8, 48000, '/images/short/short-curly-auburn.jpg', 'Chic short curly wig in auburn', 'Stylish and easy to manage short curly wig in a beautiful auburn shade. Perfect for busy lifestyles while maintaining a fashionable appearance. Comfortable lightweight construction.', 'Auburn', 'Synthetic', '10 inches', 1, 4.5, 22),
(17, 'Pixie Cut Wig - Platinum Blonde', 8, 44000, '/images/short/pixie-platinum.jpg', 'Bold pixie cut in platinum blonde', 'Daring pixie cut that exudes confidence. Platinum blonde color makes a striking statement.', 'Platinum Blonde', 'Synthetic', '6 inches', 1, 4.7, 31),
(18, 'Short Bob Wig - Copper Red', 8, 46000, '/images/short/short-bob-copper.jpg', 'Vibrant short bob in copper red', 'Eye-catching copper red color in a classic short bob style. Perfect for those who love to stand out.', 'Copper Red', 'Synthetic', '9 inches', 1, 4.6, 18),

-- Human Hair Wigs
(19, 'Human Hair Bob - Natural Brown', 6, 125000, '/images/human-hair/human-bob-brown.jpg', 'Premium human hair bob wig', 'Luxury human hair bob wig in natural brown. Can be styled, colored, and treated like your own hair. Superior quality and natural appearance for the most discerning customers.', 'Natural Brown', 'Human Hair', '12 inches', 1, 4.9, 67),
(20, 'Human Hair Straight - Jet Black', 6, 135000, '/images/human-hair/human-straight-black.jpg', 'Premium human hair straight wig', 'Top-quality human hair that can be styled with heat tools. Natural movement and shine that synthetic cannot match.', 'Jet Black', 'Human Hair', '16 inches', 1, 4.9, 52),
(21, 'Human Hair Curly - Dark Brown', 6, 142000, '/images/human-hair/human-curly-brown.jpg', 'Luxurious human hair curly wig', 'Natural curls that bounce and move like your own hair. Can be straightened or styled as desired.', 'Dark Brown', 'Human Hair', '14 inches', 1, 4.8, 43),

-- Colored Wigs
(22, 'Burgundy Lace Front - Deep Wave', 16, 72000, '/images/colored/burgundy-deep-wave.jpg', 'Stunning burgundy deep wave lace front', 'Bold and beautiful burgundy lace front wig with deep wave texture. Hand-tied lace for natural hairline appearance. Perfect for making a fashion statement.', 'Burgundy', 'Heat-Resistant Synthetic', '20 inches', 1, 4.7, 34),
(23, 'Purple Ombre Wig - Straight', 5, 58000, '/images/colored/purple-ombre-straight.jpg', 'Trendy purple ombre straight wig', 'Fashion-forward purple ombre that transitions from dark roots to vibrant purple ends. Perfect for festivals and special events.', 'Purple Ombre', 'Synthetic', '18 inches', 1, 4.5, 21),
(24, 'Rose Gold Wavy Wig', 5, 64000, '/images/colored/rose-gold-wavy.jpg', 'Romantic rose gold wavy hair', 'Soft rose gold color with gentle waves. This trendy color complements warm skin tones beautifully.', 'Rose Gold', 'Synthetic', '16 inches', 1, 4.6, 28),
(25, 'Silver Gray Bob Wig', 5, 52000, '/images/colored/silver-gray-bob.jpg', 'Sophisticated silver gray bob', 'Elegant silver gray color in a classic bob cut. Perfect for those embracing the gray hair trend.', 'Silver Gray', 'Synthetic', '12 inches', 1, 4.4, 15),

-- Additional Lace Front Wigs
(26, 'Lace Front Curly - Natural Black', 4, 75000, '/images/lace-front/curly-lace-black.jpg', 'Natural curly lace front wig', 'Hand-tied lace front with beautiful natural curls. Undetectable hairline for the most realistic appearance.', 'Natural Black', 'Heat-Resistant Synthetic', '16 inches', 1, 4.8, 41),
(27, 'Lace Front Wavy - Honey Brown', 4, 70000, '/images/lace-front/wavy-lace-honey.jpg', 'Gorgeous wavy lace front in honey brown', 'Soft waves with a natural-looking lace front. Honey brown color adds warmth to any complexion.', 'Honey Brown', 'Heat-Resistant Synthetic', '18 inches', 1, 4.7, 36),
(28, 'Lace Front Bob - Platinum Blonde', 4, 68000, '/images/lace-front/bob-lace-platinum.jpg', 'Striking platinum bob with lace front', 'Bold platinum blonde bob with invisible lace front construction. Perfect for a dramatic new look.', 'Platinum Blonde', 'Heat-Resistant Synthetic', '12 inches', 1, 4.6, 23),

-- More Synthetic Options
(29, 'Synthetic Curly - Caramel Highlights', 7, 48000, '/images/synthetic/curly-caramel-highlights.jpg', 'Curly wig with beautiful caramel highlights', 'Natural-looking curls enhanced with caramel highlights throughout. Adds dimension and depth to your look.', 'Brown with Caramel Highlights', 'Synthetic', '15 inches', 1, 4.5, 27),
(30, 'Synthetic Straight - Ash Blonde', 7, 45000, '/images/synthetic/straight-ash-blonde.jpg', 'Sleek straight hair in ash blonde', 'Cool-toned ash blonde that complements fair skin tones. Pin-straight styling for a polished look.', 'Ash Blonde', 'Synthetic', '17 inches', 1, 4.4, 19);

-- Insert sample testimonials
INSERT INTO `testimonials` (`name`, `location`, `rating`, `text`, `language`, `keywords`) VALUES
('Amina Kouassi', 'Yaoundé, Cameroon', 5, 'Amazing quality! The wig looks so natural and the delivery was super fast. I love my new look!', 'en', '["quality", "natural", "fast delivery"]'),
('Marie Dubois', 'Douala, Cameroon', 5, 'Excellente qualité! La perruque est magnifique et très confortable à porter. Je recommande vivement!', 'fr', '["qualité", "magnifique", "confortable"]'),
('Grace Mbeki', 'Libreville, Gabon', 4, 'Beautiful wig, exactly as described. The color is perfect and it fits wonderfully. Great customer service!', 'en', '["beautiful", "perfect color", "great service"]'),
('Fatou Diallo', 'Bangui, CAR', 5, 'Je suis très satisfaite de mon achat. La perruque est de très bonne qualité et le prix est raisonnable.', 'fr', '["satisfaite", "bonne qualité", "prix raisonnable"]'),
('Sarah Johnson', 'Malabo, Equatorial Guinea', 5, 'Absolutely love it! The texture feels so real and natural. Will definitely order again!', 'en', '["love it", "real texture", "natural"]'),
('Aminata Traoré', 'N\'Djamena, Chad', 5, 'La livraison était rapide et la perruque correspond parfaitement à la description. Très contente!', 'fr', '["livraison rapide", "correspond", "contente"]'),
('Blessing Okafor', 'Yaoundé, Cameroon', 4, 'Good quality wig at an affordable price. The customer service team was very helpful with my questions.', 'en', '["good quality", "affordable", "helpful service"]'),
('Célestine Nkomo', 'Douala, Cameroon', 5, 'Magnifique perruque! La couleur est exactement ce que je voulais. Je la recommande à toutes mes amies.', 'fr', '["magnifique", "couleur parfaite", "recommande"]');

-- Insert a sample customer for testing
INSERT INTO `customers` (`name`, `email`, `phone`, `address`, `city`, `country`) VALUES
('Test Customer', 'test@wighaven.com', '674141603', '123 Test Street', 'Yaoundé', 'CM');

SET FOREIGN_KEY_CHECKS = 1;

-- ===================================
-- 3. VERIFICATION QUERIES
-- ===================================

-- Verify table creation and data
SELECT 'Categories' as Table_Name, COUNT(*) as Record_Count FROM categories
UNION ALL
SELECT 'Products', COUNT(*) FROM products
UNION ALL
SELECT 'Customers', COUNT(*) FROM customers
UNION ALL
SELECT 'Orders', COUNT(*) FROM orders
UNION ALL
SELECT 'Order Items', COUNT(*) FROM order_items
UNION ALL
SELECT 'Noupia Payments', COUNT(*) FROM noupia_payments
UNION ALL
SELECT 'Testimonials', COUNT(*) FROM testimonials
UNION ALL
SELECT 'Contact Messages', COUNT(*) FROM contact_messages;

-- Show sample products by category
SELECT c.name as Category, COUNT(p.id) as Product_Count, 
       MIN(p.price) as Min_Price, MAX(p.price) as Max_Price
FROM categories c
LEFT JOIN products p ON c.id = p.category_id
WHERE c.parent_id IS NULL
GROUP BY c.id, c.name
ORDER BY c.name;

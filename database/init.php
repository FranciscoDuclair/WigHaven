<?php
/**
 * Database initialization script for Wig Haven
 * Creates tables and populates initial data
 */

require_once __DIR__ . '/database.php';

class DatabaseInitializer {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function initialize() {
        echo "Initializing Wig Haven database...\n";
        
        try {
            $this->createTables();
            $this->seedCategories();
            $this->seedProducts();
            $this->seedTestimonials();
            
            echo "Database initialization completed successfully!\n";
            echo "Database location: " . $this->db->getDatabasePath() . "\n";
            
        } catch (Exception $e) {
            echo "Error initializing database: " . $e->getMessage() . "\n";
            throw $e;
        }
    }
    
    private function createTables() {
        echo "Creating database tables...\n";
        
        $schema = file_get_contents(__DIR__ . '/schema.sql');
        $statements = explode(';', $schema);
        
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (!empty($statement)) {
                $this->db->query($statement);
            }
        }
        
        echo "Tables created successfully.\n";
    }
    
    private function seedCategories() {
        echo "Seeding categories...\n";
        
        $categories = [
            ['key' => 'bob', 'name' => 'Bob', 'description' => 'Chic and sophisticated bob wigs'],
            ['key' => 'curly', 'name' => 'Curly', 'description' => 'Beautiful curly and wavy wigs'],
            ['key' => 'straight', 'name' => 'Straight', 'description' => 'Sleek and straight hair wigs'],
            ['key' => 'wavy', 'name' => 'Wavy', 'description' => 'Natural wavy hair wigs'],
            ['key' => 'lace-front', 'name' => 'Lace Front', 'description' => 'Premium lace front wigs'],
            ['key' => 'human-hair', 'name' => 'Human Hair', 'description' => 'Luxury human hair wigs'],
            ['key' => 'synthetic', 'name' => 'Synthetic', 'description' => 'High-quality synthetic wigs'],
            ['key' => 'colored', 'name' => 'Colored', 'description' => 'Vibrant colored wigs'],
            ['key' => 'short', 'name' => 'Short', 'description' => 'Short length wigs'],
            ['key' => 'long', 'name' => 'Long', 'description' => 'Long length wigs']
        ];
        
        foreach ($categories as $category) {
            $this->db->insert('categories', $category);
        }
        
        echo "Categories seeded successfully.\n";
    }
    
    private function seedProducts() {
        echo "Seeding products...\n";
        
        // Get categories for reference
        $categories = $this->db->fetchAll('SELECT id, key FROM categories');
        $categoryMap = [];
        foreach ($categories as $cat) {
            $categoryMap[$cat['key']] = $cat['id'];
        }
        
        // Product generation data
        $wigNames = [
            'Classic', 'Elegant', 'Glamorous', 'Natural', 'Stylish', 'Trendy', 'Fashionable', 'Beautiful', 'Chic', 'Sophisticated',
            'Modern', 'Vintage', 'Romantic', 'Bold', 'Delicate', 'Dramatic', 'Graceful', 'Luxurious', 'Premium', 'Exclusive',
            'Designer', 'Signature', 'Collection', 'Series', 'Edition', 'Limited', 'Special', 'Unique', 'Rare', 'Custom',
            'Professional', 'Everyday', 'Party', 'Wedding', 'Formal', 'Casual', 'Evening', 'Daytime', 'Night', 'Weekend',
            'Summer', 'Winter', 'Spring', 'Autumn', 'Seasonal', 'Holiday', 'Celebration', 'Festival', 'Gala', 'Ceremony'
        ];
        
        $wigStyles = [
            'Bob', 'Pixie', 'Shag', 'Lob', 'Asymmetrical', 'Layered', 'Feathered', 'Tapered', 'Graduated', 'Blunt',
            'Textured', 'Smooth', 'Voluminous', 'Thin', 'Thick', 'Fine', 'Coarse', 'Silky', 'Wiry', 'Curly',
            'Straight', 'Wavy', 'Coily', 'Kinky', 'Spiral', 'Ringlet', 'Corkscrew', 'S-wave', 'C-wave', 'Zigzag',
            'Natural', 'Synthetic', 'Blended', 'Heat-resistant', 'Low-maintenance', 'High-density', 'Medium-density', 'Light-density'
        ];
        
        $colors = [
            'Black', 'Brown', 'Blonde', 'Red', 'Auburn', 'Chestnut', 'Golden', 'Platinum', 'Ash', 'Warm',
            'Cool', 'Neutral', 'Highlights', 'Lowlights', 'Ombre', 'Balayage', 'Gradient', 'Tie-dye', 'Rainbow', 'Pastel'
        ];
        
        $materials = [
            'Synthetic', 'Human Hair', 'Heat-resistant Synthetic', 'Blended', 'Premium Synthetic', 'Virgin Hair', 'Remy Hair'
        ];
        
        $lengths = ['Short', 'Medium', 'Long', 'Extra Long'];
        
        // Pricing arrays (in XAF)
        $synthetic_prices = [5990, 7490, 9370, 11240, 13120, 14990, 16870, 18740, 22490, 26240, 29990, 33740];
        $human_hair_prices = [33740, 44990, 56240, 67490, 74990, 86240, 97490, 108740, 119990, 131240, 149990, 168740];
        $lace_front_premium = [59990, 71240, 82490, 93740, 104990, 123740, 142490, 161240, 179990, 198740];
        
        $productsPerCategory = 16; // 160 total products
        
        foreach ($categoryMap as $categoryKey => $categoryId) {
            for ($i = 0; $i < $productsPerCategory; $i++) {
                $name = $wigNames[array_rand($wigNames)] . ' ' . $wigStyles[array_rand($wigStyles)] . ' ' . ucfirst($categoryKey);
                $color = $colors[array_rand($colors)];
                $material = $materials[array_rand($materials)];
                $length = $lengths[array_rand($lengths)];
                
                // Set realistic prices based on material type
                if (strpos($material, 'Human Hair') !== false || strpos($material, 'Virgin') !== false || strpos($material, 'Remy') !== false) {
                    $price = $human_hair_prices[array_rand($human_hair_prices)];
                } elseif ($categoryKey === 'lace-front') {
                    $price = $lace_front_premium[array_rand($lace_front_premium)];
                } else {
                    $price = $synthetic_prices[array_rand($synthetic_prices)];
                }
                
                // Generate product features
                $features = [
                    'Cap Construction' => ['Lace Front', 'Monofilament Top', 'Hand-Tied', 'Machine Weft', 'Open Cap', 'Capless'],
                    'Density' => ['130%', '150%', '180%', '200%'],
                    'Hair Texture' => ['Straight', 'Body Wave', 'Deep Wave', 'Kinky Curly', 'Yaki Straight', 'Natural Wave'],
                    'Cap Size' => ['Petite', 'Average', 'Large'],
                    'Benefits' => ['Heat Resistant up to 350°F', 'Tangle-Free', 'Natural Hairline', 'Comfortable All-Day Wear', 'Easy to Style', 'Low Maintenance']
                ];
                
                $cap_construction = $features['Cap Construction'][array_rand($features['Cap Construction'])];
                $density = $features['Density'][array_rand($features['Density'])];
                $texture = $features['Hair Texture'][array_rand($features['Hair Texture'])];
                $cap_size = $features['Cap Size'][array_rand($features['Cap Size'])];
                $benefit1 = $features['Benefits'][array_rand($features['Benefits'])];
                $benefit2 = $features['Benefits'][array_rand($features['Benefits'])];
                
                $short = "Premium {$material} {$texture} wig in stunning {$color}. {$cap_construction} construction for natural look.";
                
                $description = "Transform your look with this exquisite {$name} featuring premium {$material} in a gorgeous {$color} shade. 

**Key Features:**
• **Hair Type:** {$material} - {$texture}
• **Length:** {$length} (12-24 inches)
• **Cap Construction:** {$cap_construction} for ultimate comfort
• **Density:** {$density} for natural fullness
• **Cap Size:** {$cap_size} (adjustable straps)
• **Color:** {$color} with natural highlights

**Benefits:**
✨ {$benefit1}
✨ {$benefit2}
✨ Pre-plucked hairline for instant wear
✨ Baby hairs included for realistic edges

**Perfect For:** Daily wear, special occasions, protective styling, hair loss coverage, fashion versatility.

**Care Instructions:** Gentle wash with sulfate-free shampoo, air dry, minimal heat styling recommended.";
                
                $product = [
                    'name' => $name,
                    'category_id' => $categoryId,
                    'price' => $price,
                    'image' => "/images/wig" . (($i % 4) + 1) . ".jpg",
                    'short_description' => $short,
                    'description' => $description,
                    'color' => $color,
                    'material' => $material,
                    'length' => $length,
                    'in_stock' => max(1, rand(1, 50) + (int)(time() / 60) % 20 - 10),
                    'rating' => round(rand(35, 50) / 10, 1),
                    'reviews' => rand(10, 200)
                ];
                
                $this->db->insert('products', $product);
            }
        }
        
        echo "Products seeded successfully.\n";
    }
    
    private function seedTestimonials() {
        echo "Seeding testimonials...\n";
        
        $testimonials = [
            [
                'name' => 'Sarah Johnson',
                'location' => 'Douala, Cameroon',
                'rating' => 5,
                'text' => 'Absolutely love my new wig from Wig Haven! The quality is exceptional and it looks so natural. Perfect for my professional work environment.',
                'keywords' => json_encode(['quality', 'natural', 'professional']),
                'language' => 'en',
                'is_featured' => 1
            ],
            [
                'name' => 'Marie Dubois',
                'location' => 'Yaoundé, Cameroun',
                'rating' => 5,
                'text' => 'Magnifique! Cette perruque a transformé mon look. La livraison était rapide et le service client excellent.',
                'keywords' => json_encode(['magnifique', 'transformation', 'service']),
                'language' => 'fr',
                'is_featured' => 1
            ],
            [
                'name' => 'Grace Mbeki',
                'location' => 'Bamenda, Cameroon',
                'rating' => 4,
                'text' => 'Great variety of styles and colors. I bought three different wigs and each one exceeded my expectations. Highly recommended!',
                'keywords' => json_encode(['variety', 'styles', 'exceeded expectations']),
                'language' => 'en',
                'is_featured' => 0
            ],
            [
                'name' => 'Fatima Hassan',
                'location' => 'Garoua, Cameroun',
                'rating' => 5,
                'text' => 'Perfect for my hijab styling needs. The cap is comfortable and the hair quality is amazing. Will definitely order again!',
                'keywords' => json_encode(['hijab', 'comfortable', 'quality']),
                'language' => 'en',
                'is_featured' => 1
            ]
        ];
        
        foreach ($testimonials as $testimonial) {
            $this->db->insert('testimonials', $testimonial);
        }
        
        echo "Testimonials seeded successfully.\n";
    }
}

// Run initialization if called directly
if (php_sapi_name() === 'cli') {
    $initializer = new DatabaseInitializer();
    $initializer->initialize();
}

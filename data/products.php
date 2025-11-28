<?php
$categories = include __DIR__ . '/categories.php';

$products = [];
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

// Realistic wig prices based on material and construction (25% discount applied, in XAF)
$synthetic_prices = [5990, 7490, 9370, 11240, 13120, 14990, 16870, 18740, 22490, 26240, 29990, 33740];
$human_hair_prices = [33740, 44990, 56240, 67490, 74990, 86240, 97490, 108740, 119990, 131240, 149990, 168740];
$lace_front_premium = [59990, 71240, 82490, 93740, 104990, 123740, 142490, 161240, 179990, 198740];

$id = 1;
foreach ($categories as $categoryKey => $categoryName) {
    $productsPerCategory = 16; // 10 categories × 16 products = 160 total
    
    for ($i = 0; $i < $productsPerCategory; $i++) {
        $name = $wigNames[array_rand($wigNames)] . ' ' . $wigStyles[array_rand($wigStyles)] . ' ' . $categoryName;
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
        
        // Market-standard product descriptions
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
        
        $products[$id] = [
            'id' => $id,
            'name' => $name,
            'category' => $categoryKey,
            'category_name' => $categoryName,
            'price' => $price,
            'image' => "/images/wig" . (($id - 1) % 4 + 1) . ".jpg",
            'short' => $short,
            'description' => $description,
            'color' => $color,
            'material' => $material,
            'length' => $length,
            'in_stock' => max(1, rand(1, 50) + (int)(time() / 60) % 20 - 10),
            'rating' => round(rand(35, 50) / 10, 1),
            'reviews' => rand(10, 200)
        ];
        
        $id++;
    }
}

return $products;


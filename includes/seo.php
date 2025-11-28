<?php
/**
 * SEO Meta Tags and Structured Data for Wig Haven
 */

class SEOManager {
    private $siteName = 'Wig Haven';
    private $siteDescription = 'Premium quality wigs for African women. Beautiful, natural-looking wigs in various styles - Bob, Curly, Straight, Lace Front, and more.';
    private $siteUrl = 'https://wighaven.com'; // Update with your actual domain
    
    /**
     * Generate meta tags for pages
     */
    public function generateMetaTags($page = 'home', $data = []) {
        $meta = [];
        
        switch ($page) {
            case 'home':
                $meta = [
                    'title' => $this->siteName . ' - Premium Wigs for African Women',
                    'description' => $this->siteDescription,
                    'keywords' => 'wigs, african women, human hair wigs, synthetic wigs, lace front wigs, bob wigs, curly wigs',
                    'og_title' => 'Wig Haven - Transform Your Look with Premium Wigs',
                    'og_description' => 'Discover beautiful, high-quality wigs designed for African women. Shop bob, curly, straight, and lace front styles.',
                    'og_image' => $this->siteUrl . '/images/og-image.jpg'
                ];
                break;
                
            case 'product':
                $product = $data['product'] ?? [];
                $meta = [
                    'title' => ($product['name'] ?? 'Product') . ' - ' . $this->siteName,
                    'description' => $product['description'] ?? $product['short_description'] ?? 'Premium quality wig available at Wig Haven',
                    'keywords' => implode(', ', [
                        $product['name'] ?? '',
                        $product['category'] ?? '',
                        $product['material'] ?? '',
                        $product['color'] ?? '',
                        'wig', 'african women'
                    ]),
                    'og_title' => $product['name'] ?? 'Premium Wig',
                    'og_description' => $product['short_description'] ?? 'Beautiful wig available at Wig Haven',
                    'og_image' => $this->siteUrl . ($product['image'] ?? '/images/placeholder.jpg')
                ];
                break;
                
            case 'category':
                $category = $data['category'] ?? '';
                $meta = [
                    'title' => ucfirst($category) . ' Wigs - ' . $this->siteName,
                    'description' => "Shop premium " . $category . " wigs for African women. High-quality, natural-looking wigs with fast delivery.",
                    'keywords' => $category . ' wigs, african women, premium wigs, ' . $category . ' hairstyles',
                    'og_title' => ucfirst($category) . ' Wigs Collection - Wig Haven',
                    'og_description' => "Discover our beautiful " . $category . " wig collection designed for African women.",
                    'og_image' => $this->siteUrl . '/images/' . $category . '/featured.jpg'
                ];
                break;
                
            default:
                $meta = [
                    'title' => $this->siteName,
                    'description' => $this->siteDescription,
                    'keywords' => 'wigs, african women, beauty, hair',
                    'og_title' => $this->siteName,
                    'og_description' => $this->siteDescription,
                    'og_image' => $this->siteUrl . '/images/og-image.jpg'
                ];
        }
        
        return $meta;
    }
    
    /**
     * Output meta tags HTML
     */
    public function outputMetaTags($page = 'home', $data = []) {
        $meta = $this->generateMetaTags($page, $data);
        
        echo '<title>' . htmlspecialchars($meta['title']) . '</title>' . "\n";
        echo '<meta name="description" content="' . htmlspecialchars($meta['description']) . '">' . "\n";
        echo '<meta name="keywords" content="' . htmlspecialchars($meta['keywords']) . '">' . "\n";
        echo '<meta name="robots" content="index, follow">' . "\n";
        echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">' . "\n";
        
        // Open Graph tags
        echo '<meta property="og:title" content="' . htmlspecialchars($meta['og_title']) . '">' . "\n";
        echo '<meta property="og:description" content="' . htmlspecialchars($meta['og_description']) . '">' . "\n";
        echo '<meta property="og:image" content="' . htmlspecialchars($meta['og_image']) . '">' . "\n";
        echo '<meta property="og:url" content="' . htmlspecialchars($_SERVER['REQUEST_URI'] ?? '') . '">' . "\n";
        echo '<meta property="og:type" content="website">' . "\n";
        echo '<meta property="og:site_name" content="' . htmlspecialchars($this->siteName) . '">' . "\n";
        
        // Twitter Card tags
        echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
        echo '<meta name="twitter:title" content="' . htmlspecialchars($meta['og_title']) . '">' . "\n";
        echo '<meta name="twitter:description" content="' . htmlspecialchars($meta['og_description']) . '">' . "\n";
        echo '<meta name="twitter:image" content="' . htmlspecialchars($meta['og_image']) . '">' . "\n";
    }
    
    /**
     * Generate structured data (JSON-LD)
     */
    public function generateStructuredData($page = 'home', $data = []) {
        $structuredData = [];
        
        switch ($page) {
            case 'home':
                $structuredData = [
                    '@context' => 'https://schema.org',
                    '@type' => 'Organization',
                    'name' => $this->siteName,
                    'description' => $this->siteDescription,
                    'url' => $this->siteUrl,
                    'logo' => $this->siteUrl . '/images/logo.png',
                    'sameAs' => [
                        // Add social media URLs here
                    ],
                    'contactPoint' => [
                        '@type' => 'ContactPoint',
                        'telephone' => '+237-XXX-XXX-XXX', // Update with actual phone
                        'contactType' => 'customer service'
                    ]
                ];
                break;
                
            case 'product':
                $product = $data['product'] ?? [];
                if (!empty($product)) {
                    $structuredData = [
                        '@context' => 'https://schema.org',
                        '@type' => 'Product',
                        'name' => $product['name'] ?? '',
                        'description' => $product['description'] ?? $product['short_description'] ?? '',
                        'image' => $this->siteUrl . ($product['image'] ?? ''),
                        'brand' => [
                            '@type' => 'Brand',
                            'name' => $this->siteName
                        ],
                        'offers' => [
                            '@type' => 'Offer',
                            'price' => $product['price'] ?? 0,
                            'priceCurrency' => 'XAF',
                            'availability' => 'https://schema.org/InStock',
                            'seller' => [
                                '@type' => 'Organization',
                                'name' => $this->siteName
                            ]
                        ]
                    ];
                    
                    // Add rating if available
                    if (isset($product['rating']) && $product['rating'] > 0) {
                        $structuredData['aggregateRating'] = [
                            '@type' => 'AggregateRating',
                            'ratingValue' => $product['rating'],
                            'reviewCount' => $product['reviews'] ?? 1
                        ];
                    }
                }
                break;
                
            case 'breadcrumb':
                $breadcrumbs = $data['breadcrumbs'] ?? [];
                if (!empty($breadcrumbs)) {
                    $listItems = [];
                    foreach ($breadcrumbs as $index => $crumb) {
                        $listItems[] = [
                            '@type' => 'ListItem',
                            'position' => $index + 1,
                            'name' => $crumb['name'],
                            'item' => $this->siteUrl . $crumb['url']
                        ];
                    }
                    
                    $structuredData = [
                        '@context' => 'https://schema.org',
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => $listItems
                    ];
                }
                break;
        }
        
        return $structuredData;
    }
    
    /**
     * Output structured data JSON-LD
     */
    public function outputStructuredData($page = 'home', $data = []) {
        $structuredData = $this->generateStructuredData($page, $data);
        
        if (!empty($structuredData)) {
            echo '<script type="application/ld+json">' . "\n";
            echo json_encode($structuredData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            echo "\n" . '</script>' . "\n";
        }
    }
}

// Global helper function
function seo() {
    static $instance = null;
    if ($instance === null) {
        $instance = new SEOManager();
    }
    return $instance;
}
?>

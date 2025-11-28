<?php include __DIR__ . '/includes/header.php'; ?>
<?php 
require_once __DIR__ . '/data/products_db.php';
require_once __DIR__ . '/data/testimonials_db.php';
require_once __DIR__ . '/data/categories.php';

// Handle Quick Add to Cart requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'quick_add') {
    $product_id = (int)($_POST['product_id'] ?? 0);
    
    if ($product_id > 0) {
        // Initialize cart if not exists
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        // Get product data
        $productRepo = new ProductRepository();
        $product = $productRepo->getProductById($product_id);
        
        if ($product) {
            // Check if product already in cart
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id]['quantity']++;
            } else {
                // Add new item with proper structure expected by checkout
                $_SESSION['cart'][$product_id] = [
                    'quantity' => 1,
                    'product' => $product
                ];
            }
        }
        
        // Redirect to prevent resubmission
        header('Location: index.php?added=' . $product_id);
        exit;
    }
}

$productRepo = new ProductRepository();
$testimonialRepo = new TestimonialRepository();

// Get category hierarchy for enhanced navigation
$categoryHierarchy = $productRepo->getCategoryHierarchy();

// Get all products and categories
$products = $productRepo->getProductsPaginated(100, 0); // Get first 100 for homepage
$categories = include __DIR__ . '/data/categories.php';

// Get featured products (first 8 products)
$featured_products = array_slice($products, 0, 8);

// Get products by category for showcase using hierarchy
$category_showcase = [];
foreach ($categoryHierarchy as $categoryData) {
    $key = $categoryData['category']['key'];
    $category_products = $productRepo->getProductsByCategory($key, 4, 0);
    $category_showcase[$key] = $category_products;
}
?>

<div class="main-with-sidebar">
    <div class="main-content">

<section class="hero">
  <div>
    <h1><?php echo t('hero_title'); ?></h1>
    <p><?php echo t('hero_subtitle'); ?></p>
    <a class="btn" href="/products.php"><?php echo t('hero_cta'); ?></a>
  </div>
  <div>
    <img src="/images/wig1.jpg" alt="Featured wig" />
  </div>
</section>

<!-- Enhanced Category Navigation with Subcategories -->
<section style="margin: 48px 0;">
  <h2>Find Your Perfect Style ✨</h2>
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
    <?php foreach ($categoryHierarchy as $categoryData): ?>
      <?php $category = $categoryData['category']; ?>
      <?php $subcategories = $categoryData['subcategories']; ?>
      <div class="category-card-enhanced" style="background: #fff; border: 1px solid #e9ecef; border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: transform 0.2s;">
        <!-- Main Category -->
        <a href="/products.php?category=<?php echo htmlspecialchars($category['key']); ?>" style="text-decoration: none; color: inherit;">
          <div style="text-align: center; margin-bottom: 15px;">
            <div style="font-size: 32px; margin-bottom: 8px;">👑</div>
            <h3 style="margin: 0; font-size: 18px; color: #333;"><?php echo htmlspecialchars($category['name']); ?></h3>
            <p style="margin: 5px 0 0; font-size: 13px; color: #666;">
              <?php echo $categoryData['product_count']; ?> products
            </p>
          </div>
        </a>
        
        <!-- Subcategories -->
        <?php if (!empty($subcategories)): ?>
          <div style="border-top: 1px solid #f1f3f4; padding-top: 15px;">
            <p style="margin: 0 0 10px 0; font-size: 12px; color: #666; font-weight: 600; text-transform: uppercase;">Popular Types:</p>
            <div style="display: flex; flex-wrap: wrap; gap: 6px;">
              <?php $displaySubcategories = array_slice($subcategories, 0, 4); ?>
              <?php foreach ($displaySubcategories as $subData): ?>
                <?php $sub = $subData['category']; ?>
                <a href="/products.php?category=<?php echo htmlspecialchars($sub['key']); ?>" 
                   style="background: #f8f9fa; color: #495057; padding: 4px 8px; border-radius: 12px; font-size: 11px; text-decoration: none; border: 1px solid #e9ecef; transition: all 0.2s;"
                   onmouseover="this.style.background='#e9ecef'" 
                   onmouseout="this.style.background='#f8f9fa'">
                  <?php echo htmlspecialchars($sub['name']); ?> (<?php echo $subData['product_count']; ?>)
                </a>
              <?php endforeach; ?>
              <?php if (count($subcategories) > 4): ?>
                <a href="/products.php?category=<?php echo htmlspecialchars($category['key']); ?>" 
                   style="background: #007bff; color: white; padding: 4px 8px; border-radius: 12px; font-size: 11px; text-decoration: none;">
                  +<?php echo count($subcategories) - 4; ?> more
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Featured Products -->
<section style="margin: 48px 0;">
  <h2>Bestsellers That Make You Shine 💫</h2>
  <div class="grid">
    <?php foreach ($featured_products as $product): ?>
      <div class="card">
        <a href="/product.php?id=<?php echo (int)$product['id']; ?>">
          <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
        </a>
        <div class="info">
          <p class="title"><?php echo htmlspecialchars($product['name']); ?></p>
          <p><?php echo htmlspecialchars($product['short']); ?></p>
          <div style="margin: 8px 0; font-size: 12px; color: #666;">
            <span><?php echo htmlspecialchars($product['color']); ?> • </span>
            <span><?php echo htmlspecialchars($product['material']); ?></span>
          </div>
          <div style="margin: 8px 0;">
            <span style="color: #f90;">★</span>
            <span><?php echo $product['rating']; ?> (<?php echo $product['reviews']; ?> reviews)</span>
          </div>
          <p class="price"><?php echo number_format($product['price'], 0, ',', ' '); ?> XAF</p>
          <div class="card-actions">
            <a class="btn" href="/product.php?id=<?php echo (int)$product['id']; ?>">View</a>
            <form method="post" style="display: inline;">
              <input type="hidden" name="action" value="quick_add">
              <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
              <button type="submit" class="quick-add">Quick Add</button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Category Showcases -->
<?php foreach ($category_showcase as $category_key => $category_products): ?>
  <?php if (!empty($category_products)): ?>
    <section style="margin: 48px 0;">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h2><?php echo htmlspecialchars($categories[$category_key]); ?> Wigs</h2>
        <a href="/products.php?category=<?php echo htmlspecialchars($category_key); ?>" class="btn"><?php echo t('view_all'); ?></a>
      </div>
      <div class="grid">
        <?php foreach ($category_products as $product): ?>
          <div class="card">
            <a href="/product.php?id=<?php echo (int)$product['id']; ?>">
              <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
            </a>
            <div class="info">
              <p class="title"><?php echo htmlspecialchars($product['name']); ?></p>
              <p><?php echo htmlspecialchars($product['short']); ?></p>
              <div style="margin: 8px 0; font-size: 12px; color: #666;">
                <span><?php echo htmlspecialchars($product['color']); ?> • </span>
                <span><?php echo htmlspecialchars($product['material']); ?></span>
              </div>
              <p class="price"><?php echo number_format($product['price'], 0, ',', ' '); ?> XAF</p>
              <div class="card-actions">
                <a class="btn" href="/product.php?id=<?php echo (int)$product['id']; ?>"><?php echo t('view_details'); ?></a>
                <form method="post" style="display: inline;">
                  <input type="hidden" name="action" value="quick_add">
                  <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
                  <button type="submit" class="quick-add"><?php echo t('quick_add'); ?></button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
<?php endforeach; ?>

<!-- Testimonials Section -->
<section class="testimonials-section">
  <div style="text-align: center;">
    <h2><?php echo t('testimonials_title'); ?></h2>
    <p style="color: #666; margin-bottom: 0;"><?php echo t('testimonials_subtitle'); ?></p>
  </div>
  
  <div class="testimonials-grid">
    <?php 
    $current_lang = getCurrentLanguage();
    
    // Get diverse testimonials while maintaining their original language authenticity
    $primary_testimonials = $testimonialRepo->getTestimonialsByLanguage($current_lang, 4);
    
    // Always include some testimonials in their original languages for authenticity
    $other_lang = $current_lang === 'fr' ? 'en' : 'fr';
    $authentic_testimonials = $testimonialRepo->getTestimonialsByLanguage($other_lang, 2);
    
    // Mix testimonials to show cultural diversity while preserving original language
    $display_testimonials = array_merge($primary_testimonials, $authentic_testimonials);
    
    // If still not enough, get more from any language
    if (count($display_testimonials) < 6) {
      $additional = $testimonialRepo->getRandomTestimonials($current_lang, 6 - count($display_testimonials));
      $display_testimonials = array_merge($display_testimonials, $additional);
    }
    
    foreach ($display_testimonials as $testimonial): ?>
      <div class="testimonial-card">
        <div class="testimonial-header">
          <div>
            <div class="testimonial-name"><?php echo htmlspecialchars($testimonial['name']); ?></div>
            <div class="testimonial-location"><?php echo htmlspecialchars($testimonial['location']); ?></div>
          </div>
          <div class="testimonial-rating">
            <?php echo str_repeat('★', $testimonial['rating']); ?>
          </div>
        </div>
        <div class="testimonial-text">
          "<?php echo htmlspecialchars($testimonial['text']); ?>"
          <?php if ($testimonial['language'] !== $current_lang): ?>
            <div class="original-language-note" style="font-size: 11px; color: #999; margin-top: 8px; font-style: italic;">
              <?php if ($current_lang === 'fr'): ?>
                📝 Témoignage authentique en <?php echo $testimonial['language'] === 'en' ? 'anglais' : ($testimonial['language'] === 'es' ? 'espagnol' : $testimonial['language']); ?>
              <?php else: ?>
                📝 Authentic testimonial in <?php echo $testimonial['language'] === 'fr' ? 'French' : ($testimonial['language'] === 'es' ? 'Spanish' : $testimonial['language']); ?>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="testimonial-keywords">
          <?php 
          $keywords = json_decode($testimonial['keywords'], true) ?: [];
          foreach ($keywords as $keyword): ?>
            <span class="keyword-tag"><?php echo htmlspecialchars($keyword); ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Share Your Experience Section -->
<section style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); padding: 40px 20px; margin: 40px 0; border-radius: 15px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
  <div style="max-width: 600px; margin: 0 auto;">
    <h3 style="color: #e91e63; margin-bottom: 15px; font-size: 24px;">✨ <?php echo getCurrentLanguage() === 'fr' ? 'Partagez Votre Expérience' : 'Share Your Experience'; ?> ✨</h3>
    
    <p style="color: #666; font-size: 16px; line-height: 1.6; margin-bottom: 25px;">
      <?php if (getCurrentLanguage() === 'fr'): ?>
        Vous avez adoré votre perruque Wig Haven? Prenez un moment pour réfléchir à votre expérience et écrivez quelques mots sur ce que vous avez ressenti. C'est un moment rien que pour vous! 💕
      <?php else: ?>
        Loved your Wig Haven experience? Take a moment to reflect and write a few words about how you feel. This is just for you to appreciate your journey! 💕
      <?php endif; ?>
    </p>
    
    <div id="testimonial-form" style="background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
      <textarea 
        id="personal-testimonial" 
        placeholder="<?php echo getCurrentLanguage() === 'fr' ? 'Écrivez ici vos pensées sur votre expérience Wig Haven... Cette réflexion est personnelle et ne sera partagée nulle part.' : 'Write your thoughts about your Wig Haven experience here... This reflection is personal and won\'t be shared anywhere.'; ?>"
        style="width: 100%; min-height: 120px; padding: 15px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 14px; font-family: inherit; resize: vertical; outline: none; transition: border-color 0.3s;"
        onfocus="this.style.borderColor='#e91e63'"
        onblur="this.style.borderColor='#e9ecef'"
      ></textarea>
      
      <div style="margin-top: 15px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 10px;">
          <span style="color: #666; font-size: 14px;">
            <?php echo getCurrentLanguage() === 'fr' ? 'Comment vous sentez-vous?' : 'How do you feel?'; ?>
          </span>
          <div id="mood-selector" style="display: flex; gap: 5px;">
            <button type="button" onclick="selectMood('😊')" style="background: none; border: 2px solid #ddd; border-radius: 50%; width: 40px; height: 40px; font-size: 18px; cursor: pointer; transition: all 0.3s;" onmouseover="this.style.borderColor='#e91e63'" onmouseout="this.style.borderColor='#ddd'">😊</button>
            <button type="button" onclick="selectMood('😍')" style="background: none; border: 2px solid #ddd; border-radius: 50%; width: 40px; height: 40px; font-size: 18px; cursor: pointer; transition: all 0.3s;" onmouseover="this.style.borderColor='#e91e63'" onmouseout="this.style.borderColor='#ddd'">😍</button>
            <button type="button" onclick="selectMood('🥰')" style="background: none; border: 2px solid #ddd; border-radius: 50%; width: 40px; height: 40px; font-size: 18px; cursor: pointer; transition: all 0.3s;" onmouseover="this.style.borderColor='#e91e63'" onmouseout="this.style.borderColor='#ddd'">🥰</button>
            <button type="button" onclick="selectMood('✨')" style="background: none; border: 2px solid #ddd; border-radius: 50%; width: 40px; height: 40px; font-size: 18px; cursor: pointer; transition: all 0.3s;" onmouseover="this.style.borderColor='#e91e63'" onmouseout="this.style.borderColor='#ddd'">✨</button>
          </div>
        </div>
        
        <button 
          type="button" 
          onclick="appreciateExperience()"
          style="background: linear-gradient(135deg, #e91e63 0%, #ad1457 100%); color: white; border: none; padding: 12px 25px; border-radius: 25px; font-size: 14px; font-weight: 500; cursor: pointer; transition: all 0.3s; box-shadow: 0 2px 8px rgba(233, 30, 99, 0.3);"
          onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 15px rgba(233, 30, 99, 0.4)'"
          onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 8px rgba(233, 30, 99, 0.3)'"
        >
          <?php echo getCurrentLanguage() === 'fr' ? '💖 Apprécier Mon Expérience' : '💖 Appreciate My Experience'; ?>
        </button>
      </div>
    </div>
    
    <p style="color: #999; font-size: 12px; margin-top: 15px; font-style: italic;">
      <?php if (getCurrentLanguage() === 'fr'): ?>
        🔒 Privé et confidentiel - Vos pensées restent avec vous
      <?php else: ?>
        🔒 Private and confidential - Your thoughts stay with you
      <?php endif; ?>
    </p>
  </div>
</section>

<script>
let selectedMood = '';

function selectMood(mood) {
  selectedMood = mood;
  // Reset all mood buttons
  document.querySelectorAll('#mood-selector button').forEach(btn => {
    btn.style.borderColor = '#ddd';
    btn.style.backgroundColor = 'transparent';
  });
  
  // Highlight selected mood
  event.target.style.borderColor = '#e91e63';
  event.target.style.backgroundColor = '#fce4ec';
}

function appreciateExperience() {
  const testimonialText = document.getElementById('personal-testimonial').value.trim();
  const isFrench = <?php echo json_encode(getCurrentLanguage() === 'fr'); ?>;
  
  if (testimonialText.length === 0) {
    alert(isFrench ? 
      'Prenez un moment pour écrire quelques mots sur votre expérience! 💕' : 
      'Take a moment to write a few words about your experience! 💕'
    );
    return;
  }
  
  // Create appreciation message
  const messages = isFrench ? [
    '✨ Merci d\'avoir pris le temps de réfléchir à votre expérience!',
    '💖 Vos mots sont précieux et cette réflexion vous appartient.',
    '🌟 Continuez à rayonner avec votre nouvelle confiance!',
    '👑 Vous méritez de vous sentir belle chaque jour!'
  ] : [
    '✨ Thank you for taking time to reflect on your experience!',
    '💖 Your words are precious and this reflection belongs to you.',
    '🌟 Keep shining with your newfound confidence!',
    '👑 You deserve to feel beautiful every day!'
  ];
  
  // Show appreciation animation
  const form = document.getElementById('testimonial-form');
  form.style.transform = 'scale(0.95)';
  form.style.transition = 'all 0.3s ease';
  
  setTimeout(() => {
    form.innerHTML = `
      <div style="padding: 20px; text-align: center;">
        <div style="font-size: 48px; margin-bottom: 15px;">${selectedMood || '💖'}</div>
        <h4 style="color: #e91e63; margin-bottom: 10px;">${messages[0]}</h4>
        <p style="color: #666; margin-bottom: 15px;">${messages[1]}</p>
        <p style="color: #e91e63; font-weight: 500;">${messages[2]}</p>
        <p style="color: #666; font-size: 14px; margin-top: 20px;">${messages[3]}</p>
      </div>
    `;
    form.style.transform = 'scale(1)';
    form.style.background = 'linear-gradient(135deg, #fce4ec 0%, #f8bbd9 100%)';
  }, 300);
  
  // Reset after 5 seconds
  setTimeout(() => {
    location.reload();
  }, 5000);
}
</script>

    </div> <!-- End main-content -->
    
    <div class="sidebar-space">
        <!-- Dynamic Sidebar Assistant -->
        <div id="sidebar-assistant" class="sidebar-assistant">
            <div class="assistant-content">
                <div class="assistant-avatar">💬</div>
                <div class="assistant-text" id="assistant-text">
                    <h3>Welcome to Wig Haven! ✨</h3>
                    <p>I'm here to help you find your perfect wig. Let's explore together!</p>
                </div>
                <div class="assistant-actions" id="assistant-actions">
                    <button class="assistant-btn" onclick="scrollToProducts()">Start Shopping</button>
                </div>
            </div>
        </div>
    </div> <!-- End sidebar-space -->
    
</div> <!-- End main-with-sidebar -->

<?php include __DIR__ . '/includes/footer.php'; ?>

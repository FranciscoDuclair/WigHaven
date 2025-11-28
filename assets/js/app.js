document.addEventListener('DOMContentLoaded', function () {
  // Add to cart form handling
  const addToCartForms = document.querySelectorAll('form.add-to-cart');
  addToCartForms.forEach(function (form) {
    form.addEventListener('submit', function () {
      const button = form.querySelector('button[type="submit"]');
      if (button) {
        button.disabled = true;
        button.textContent = 'Adding...';
      }
    });
  });

  // Quick add to cart buttons
  const quickAddButtons = document.querySelectorAll('.quick-add');
  quickAddButtons.forEach(function (button) {
    button.addEventListener('click', function (e) {
      e.preventDefault();
      const productId = this.dataset.productId;
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = '/cart.php';
      
      const idInput = document.createElement('input');
      idInput.type = 'hidden';
      idInput.name = 'product_id';
      idInput.value = productId;
      
      const actionInput = document.createElement('input');
      actionInput.type = 'hidden';
      actionInput.name = 'action';
      actionInput.value = 'add';
      
      form.appendChild(idInput);
      form.appendChild(actionInput);
      
      document.body.appendChild(form);
      form.submit();
    });
  });

  // Search functionality enhancement
  const searchInput = document.querySelector('input[name="search"]');
  if (searchInput) {
    searchInput.addEventListener('keypress', function (e) {
      if (e.key === 'Enter') {
        this.closest('form').submit();
      }
    });
  }

  // Dynamic Sidebar Assistant
  const assistantText = document.getElementById('assistant-text');
  const assistantActions = document.getElementById('assistant-actions');
  let currentMessageIndex = 0;
  let lastScrollY = 0;
  let autoMessageTimer = null;
  let isUserScrolling = false;

  const messages = [
    {
      trigger: 'hero',
      avatar: '💬',
      title: 'Welcome to Wig Haven! ✨',
      text: "I'm here to help you find your perfect wig. Let's explore together!",
      action: { text: 'Start Shopping', onclick: 'scrollToProducts()' }
    },
    {
      trigger: 'categories',
      avatar: '🤔',
      title: 'What style speaks to you?',
      text: "Are you looking for something natural and everyday, or bold and glamorous? Each category has its own personality!",
      action: { text: 'Show Me Options', onclick: 'scrollToFeatured()' }
    },
    {
      trigger: 'featured',
      avatar: '⭐',
      title: 'These are our bestsellers!',
      text: "Customers absolutely love these wigs. What catches your eye? Quality and style that makes you feel amazing!",
      action: { text: 'View Details', onclick: 'viewFirstProduct()' }
    },
    {
      trigger: 'bob',
      avatar: '💁‍♀️',
      title: 'Bob wigs are so chic!',
      text: "Perfect for a sophisticated, modern look. Are you going for professional elegance or casual chic?",
      action: { text: 'See Bob Collection', onclick: 'filterCategory("bob")' }
    },
    {
      trigger: 'curly',
      avatar: '🌀',
      title: 'Love those gorgeous curls!',
      text: "Curly wigs add volume and personality! Are you looking for tight curls or loose waves?",
      action: { text: 'Explore Curly Styles', onclick: 'filterCategory("curly")' }
    },
    {
      trigger: 'straight',
      avatar: '✨',
      title: 'Sleek and stunning!',
      text: "Straight wigs are timeless and versatile. Perfect for any occasion - work, date night, or everyday glamour!",
      action: { text: 'Browse Straight Hair', onclick: 'filterCategory("straight")' }
    },
    {
      trigger: 'lace-front',
      avatar: '👑',
      title: 'Premium lace front quality!',
      text: "The most natural-looking option! These give you the confidence of your own hair. Worth every penny!",
      action: { text: 'See Lace Front', onclick: 'filterCategory("lace-front")' }
    },
    {
      trigger: 'human-hair',
      avatar: '💎',
      title: 'Human hair - the ultimate luxury!',
      text: "Style it, curl it, straighten it - just like your natural hair! This is an investment in your confidence.",
      action: { text: 'View Human Hair', onclick: 'filterCategory("human-hair")' }
    },
    {
      trigger: 'colored',
      avatar: '🎨',
      title: 'Ready to make a statement?',
      text: "Colored wigs let you experiment without commitment! What color represents your mood today?",
      action: { text: 'See Color Options', onclick: 'filterCategory("colored")' }
    },
    {
      trigger: 'end',
      avatar: '💕',
      title: "Haven't found 'the one' yet?",
      text: "Don't worry! Sometimes the perfect wig finds you. Would you like me to help you narrow down your search based on your needs?",
      action: { text: 'Get Personal Help', onclick: 'showContactForm()' }
    }
  ];

  function updateAssistantMessage(messageKey) {
    const message = messages.find(m => m.trigger === messageKey);
    if (!message || currentMessageIndex === messages.indexOf(message)) return;
    
    currentMessageIndex = messages.indexOf(message);
    
    // Add fade effect
    assistantText.classList.remove('fade-in');
    
    setTimeout(() => {
      document.querySelector('.assistant-avatar').textContent = message.avatar;
      assistantText.innerHTML = `
        <h3>${message.title}</h3>
        <p>${message.text}</p>
      `;
      
      assistantActions.innerHTML = `
        <button class="assistant-btn" onclick="${message.action.onclick}">${message.action.text}</button>
      `;
      
      assistantText.classList.add('fade-in');
    }, 200);
  }

  // Scroll detection for dynamic messaging
  function handleScroll() {
    const scrollY = window.scrollY;
    const windowHeight = window.innerHeight;
    const documentHeight = document.documentElement.scrollHeight;
    
    // Check which section is in view
    const heroSection = document.querySelector('.hero');
    const categorySection = document.querySelector('section:nth-of-type(2)'); // Category navigation
    const featuredSection = document.querySelector('section:nth-of-type(3)'); // Featured products
    
    // Get category sections
    const categorySections = document.querySelectorAll('section[style*="margin: 48px 0"]');
    
    if (heroSection && isInViewport(heroSection)) {
      updateAssistantMessage('hero');
    } else if (categorySection && isInViewport(categorySection)) {
      updateAssistantMessage('categories');
    } else if (featuredSection && isInViewport(featuredSection)) {
      updateAssistantMessage('featured');
    } else {
      // Check category sections
      categorySections.forEach(section => {
        if (isInViewport(section)) {
          const heading = section.querySelector('h2');
          if (heading) {
            const text = heading.textContent.toLowerCase();
            if (text.includes('bob')) updateAssistantMessage('bob');
            else if (text.includes('curly')) updateAssistantMessage('curly');
            else if (text.includes('straight')) updateAssistantMessage('straight');
            else if (text.includes('lace front')) updateAssistantMessage('lace-front');
            else if (text.includes('human hair')) updateAssistantMessage('human-hair');
            else if (text.includes('colored')) updateAssistantMessage('colored');
          }
        }
      });
    }
    
    // End of page detection
    if (scrollY + windowHeight >= documentHeight - 100) {
      updateAssistantMessage('end');
    }
    
    lastScrollY = scrollY;
  }

  function isInViewport(element) {
    const rect = element.getBoundingClientRect();
    return rect.top < window.innerHeight && rect.bottom > 0;
  }

  // Auto-message rotation when idle
  function startAutoMessages() {
    if (autoMessageTimer) clearTimeout(autoMessageTimer);
    
    autoMessageTimer = setTimeout(() => {
      if (!isUserScrolling) {
        const randomMessages = ['categories', 'featured', 'end'];
        const randomMessage = randomMessages[Math.floor(Math.random() * randomMessages.length)];
        updateAssistantMessage(randomMessage);
        startAutoMessages(); // Continue rotation
      }
    }, 8000); // Change message every 8 seconds when idle
  }

  // Enhanced scroll detection
  let scrollTimeout;
  window.addEventListener('scroll', function() {
    isUserScrolling = true;
    if (scrollTimeout) clearTimeout(scrollTimeout);
    if (autoMessageTimer) clearTimeout(autoMessageTimer);
    
    scrollTimeout = setTimeout(() => {
      handleScroll();
      isUserScrolling = false;
      startAutoMessages(); // Restart auto messages after scroll stops
    }, 150);
  });

  // Make sidebar draggable for better independence
  let isDragging = false;
  let dragOffset = { x: 0, y: 0 };
  
  const sidebar = document.getElementById('sidebar-assistant');
  if (sidebar) {
    sidebar.addEventListener('mousedown', function(e) {
      if (e.target.closest('.assistant-btn')) return; // Don't drag when clicking buttons
      
      isDragging = true;
      const rect = sidebar.getBoundingClientRect();
      dragOffset.x = e.clientX - rect.left;
      dragOffset.y = e.clientY - rect.top;
      
      sidebar.style.transition = 'none';
      sidebar.style.cursor = 'grabbing';
    });
    
    document.addEventListener('mousemove', function(e) {
      if (!isDragging) return;
      
      const x = e.clientX - dragOffset.x;
      const y = e.clientY - dragOffset.y;
      
      // Keep within viewport bounds
      const maxX = window.innerWidth - sidebar.offsetWidth;
      const maxY = window.innerHeight - sidebar.offsetHeight;
      
      const constrainedX = Math.max(0, Math.min(x, maxX));
      const constrainedY = Math.max(0, Math.min(y, maxY));
      
      sidebar.style.left = constrainedX + 'px';
      sidebar.style.top = constrainedY + 'px';
      sidebar.style.right = 'auto';
    });
    
    document.addEventListener('mouseup', function() {
      if (isDragging) {
        isDragging = false;
        sidebar.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
        sidebar.style.cursor = 'default';
      }
    });
  }

  // Initial setup
  updateAssistantMessage('hero');
  startAutoMessages();

  // Cart count update (if using AJAX)
  function updateCartCount() {
    const cartCount = document.getElementById('cart-count');
    if (cartCount) {
      // In a real implementation, you'd fetch this via AJAX
      // For now, we'll just refresh the page
    }
  }
});

// Helper functions for assistant actions
function scrollToProducts() {
  const productsSection = document.querySelector('section:nth-of-type(2)');
  if (productsSection) {
    productsSection.scrollIntoView({ behavior: 'smooth' });
  }
}

function scrollToFeatured() {
  const featuredSection = document.querySelector('section:nth-of-type(3)');
  if (featuredSection) {
    featuredSection.scrollIntoView({ behavior: 'smooth' });
  }
}

function viewFirstProduct() {
  const firstProduct = document.querySelector('.card a');
  if (firstProduct) {
    firstProduct.click();
  }
}

function filterCategory(category) {
  window.location.href = `/products.php?category=${category}`;
}

function showContactForm() {
  window.location.href = '/contact.php';
}

// Ultra-Fast Cart Optimization Script
(function() {
    'use strict';
    
    // Optimize cart form submissions
    function optimizeCartForms() {
        const cartForms = document.querySelectorAll('form[method="post"]');
        
        cartForms.forEach(form => {
            let isSubmitting = false;
            
            form.addEventListener('submit', function(e) {
                // Prevent double submissions
                if (isSubmitting) {
                    e.preventDefault();
                    return false;
                }
                
                isSubmitting = true;
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalText = submitBtn ? submitBtn.textContent : '';
                
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.style.opacity = '0.7';
                    
                    // Show action-specific loading text
                    const action = form.querySelector('input[name="action"]')?.value;
                    switch(action) {
                        case 'add':
                            submitBtn.textContent = 'Adding...';
                            break;
                        case 'update':
                            submitBtn.textContent = 'Updating...';
                            break;
                        case 'remove':
                            submitBtn.textContent = 'Removing...';
                            break;
                        default:
                            submitBtn.textContent = 'Processing...';
                    }
                }
                
                // Optimistic UI updates for better UX
                if (submitBtn && submitBtn.name === 'action') {
                    const action = submitBtn.value;
                    const productRow = form.closest('tr');
                    
                    if (action === 'remove' && productRow) {
                        productRow.style.opacity = '0.5';
                        productRow.style.transition = 'opacity 0.3s ease';
                    }
                    
                    if (action === 'add') {
                        updateCartCounter(1);
                        showQuickFeedback('Added to cart!');
                    }
                }
                
                // Re-enable after timeout as fallback
                setTimeout(() => {
                    isSubmitting = false;
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '1';
                        submitBtn.textContent = originalText;
                    }
                }, 5000);
            });
        });
    }
    
    // Update cart counter optimistically
    function updateCartCounter(change) {
        const cartCounter = document.querySelector('#cart-count, .cart-count, [data-cart-count]');
        if (cartCounter) {
            const currentCount = parseInt(cartCounter.textContent) || 0;
            const newCount = Math.max(0, currentCount + change);
            cartCounter.textContent = newCount;
            
            // Add pulse animation
            cartCounter.style.animation = 'pulse 0.3s ease';
            setTimeout(() => {
                cartCounter.style.animation = '';
            }, 300);
        }
    }
    
    // Show quick feedback without page reload
    function showQuickFeedback(message) {
        const feedback = document.createElement('div');
        feedback.textContent = message;
        feedback.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: #28a745;
            color: white;
            padding: 12px 20px;
            border-radius: 5px;
            z-index: 10000;
            font-size: 14px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            transform: translateX(100%);
            transition: transform 0.3s ease;
        `;
        
        document.body.appendChild(feedback);
        
        // Animate in
        setTimeout(() => {
            feedback.style.transform = 'translateX(0)';
        }, 10);
        
        // Animate out and remove
        setTimeout(() => {
            feedback.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (feedback.parentNode) {
                    feedback.parentNode.removeChild(feedback);
                }
            }, 300);
        }, 2000);
    }
    
    // Optimize quantity input changes
    function optimizeQuantityInputs() {
        const qtyInputs = document.querySelectorAll('input[name="qty"], .qty');
        
        qtyInputs.forEach(input => {
            let timeout;
            
            input.addEventListener('input', function() {
                clearTimeout(timeout);
                
                // Auto-submit after 1 second of no changes
                timeout = setTimeout(() => {
                    const form = input.closest('form');
                    const updateBtn = form?.querySelector('button[name="action"][value="update"]');
                    if (updateBtn && parseInt(input.value) !== parseInt(input.defaultValue)) {
                        updateBtn.click();
                    }
                }, 1000);
            });
            
            // Validate quantity on change
            input.addEventListener('change', function() {
                const value = parseInt(this.value);
                if (isNaN(value) || value < 0) {
                    this.value = 1;
                } else if (value > 99) {
                    this.value = 99;
                    showQuickFeedback('Maximum quantity is 99');
                }
            });
        });
    }
    
    // Keyboard shortcuts for cart
    function enableKeyboardShortcuts() {
        document.addEventListener('keydown', function(e) {
            // Ctrl+Enter to proceed to checkout
            if (e.ctrlKey && e.key === 'Enter') {
                const checkoutBtn = document.querySelector('a[href*="checkout"], .checkout-btn');
                if (checkoutBtn) {
                    checkoutBtn.click();
                }
            }
            
            // Escape to clear cart (with confirmation)
            if (e.key === 'Escape' && e.shiftKey) {
                if (confirm('Clear entire cart?')) {
                    const removeButtons = document.querySelectorAll('button[name="action"][value="remove"]');
                    removeButtons.forEach(btn => btn.click());
                }
            }
        });
    }
    
    // Preload checkout page when user shows intent
    function preloadCheckout() {
        const checkoutLinks = document.querySelectorAll('a[href*="checkout"]');
        let hasPreloaded = false;
        
        checkoutLinks.forEach(link => {
            link.addEventListener('mouseenter', function() {
                if (!hasPreloaded) {
                    hasPreloaded = true;
                    const preloadLink = document.createElement('link');
                    preloadLink.rel = 'prefetch';
                    preloadLink.href = this.href;
                    document.head.appendChild(preloadLink);
                }
            });
        });
    }
    
    // Initialize all optimizations
    function initCartOptimizations() {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                optimizeCartForms();
                optimizeQuantityInputs();
                enableKeyboardShortcuts();
                preloadCheckout();
            });
        } else {
            optimizeCartForms();
            optimizeQuantityInputs();
            enableKeyboardShortcuts();
            preloadCheckout();
        }
    }
    
    // Start optimizations
    initCartOptimizations();
    
})();

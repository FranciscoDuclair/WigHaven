// Ultra-Fast Performance Optimization Script
(function() {
    'use strict';
    
    // Preload critical resources
    function preloadCriticalResources() {
        const criticalCSS = [
            '/assets/css/styles.css',
            '/assets/css/products.css'
        ];
        
        criticalCSS.forEach(href => {
            const link = document.createElement('link');
            link.rel = 'preload';
            link.as = 'style';
            link.href = href;
            document.head.appendChild(link);
        });
    }
    
    // Optimize form submissions with debouncing
    function optimizeFormSubmissions() {
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            let isSubmitting = false;
            
            form.addEventListener('submit', function(e) {
                if (isSubmitting) {
                    e.preventDefault();
                    return false;
                }
                
                isSubmitting = true;
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.style.opacity = '0.7';
                    submitBtn.textContent = 'Processing...';
                }
                
                // Re-enable after 3 seconds as fallback
                setTimeout(() => {
                    isSubmitting = false;
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '1';
                    }
                }, 3000);
            });
        });
    }
    
    // Instant page navigation with prefetching
    function enableInstantNavigation() {
        const links = document.querySelectorAll('a[href^="/"], a[href^="./"], a[href^="../"]');
        const prefetchedPages = new Set();
        
        links.forEach(link => {
            // Prefetch on hover
            link.addEventListener('mouseenter', function() {
                const href = this.href;
                if (!prefetchedPages.has(href) && href !== window.location.href) {
                    prefetchPage(href);
                    prefetchedPages.add(href);
                }
            });
            
            // Prefetch on touch start for mobile
            link.addEventListener('touchstart', function() {
                const href = this.href;
                if (!prefetchedPages.has(href) && href !== window.location.href) {
                    prefetchPage(href);
                    prefetchedPages.add(href);
                }
            });
        });
    }
    
    function prefetchPage(url) {
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.href = url;
        document.head.appendChild(link);
    }
    
    // Optimize images for faster loading
    function optimizeImages() {
        const images = document.querySelectorAll('img');
        images.forEach(img => {
            // Add loading="lazy" for native lazy loading
            if (!img.hasAttribute('loading')) {
                img.loading = 'lazy';
            }
            
            // Add decoding="async" for faster rendering
            img.decoding = 'async';
            
            // Optimize image dimensions
            if (!img.style.width && !img.style.height) {
                img.style.maxWidth = '100%';
                img.style.height = 'auto';
            }
        });
    }
    
    // Cache frequently accessed DOM elements
    const domCache = new Map();
    function getCachedElement(selector) {
        if (!domCache.has(selector)) {
            domCache.set(selector, document.querySelector(selector));
        }
        return domCache.get(selector);
    }
    
    // Debounce scroll events for better performance
    function optimizeScrollEvents() {
        let scrollTimeout;
        const originalScroll = window.onscroll;
        
        window.onscroll = function(e) {
            clearTimeout(scrollTimeout);
            scrollTimeout = setTimeout(() => {
                if (originalScroll) originalScroll.call(this, e);
            }, 16); // ~60fps
        };
    }
    
    // Optimize cart operations
    function optimizeCartOperations() {
        const cartForms = document.querySelectorAll('form[action*="cart"]');
        cartForms.forEach(form => {
            form.addEventListener('submit', function(e) {
                // Show immediate feedback
                const button = form.querySelector('button[type="submit"]');
                if (button) {
                    button.innerHTML = '<span style="opacity:0.7">Adding...</span>';
                }
                
                // Optimistic UI update
                const cartCounter = getCachedElement('.cart-count, [data-cart-count]');
                if (cartCounter) {
                    const currentCount = parseInt(cartCounter.textContent) || 0;
                    cartCounter.textContent = currentCount + 1;
                    cartCounter.style.animation = 'pulse 0.3s ease';
                }
            });
        });
    }
    
    // Preload next page content on scroll
    function preloadNextPageContent() {
        let hasPreloaded = false;
        
        window.addEventListener('scroll', function() {
            if (hasPreloaded) return;
            
            const scrollPercent = (window.scrollY + window.innerHeight) / document.body.scrollHeight;
            if (scrollPercent > 0.8) {
                hasPreloaded = true;
                
                const nextPageLink = document.querySelector('.pagination a:last-child:not(.disabled)');
                if (nextPageLink) {
                    fetch(nextPageLink.href, { method: 'HEAD' })
                        .then(() => {
                            // Silently cache the next page
                            return fetch(nextPageLink.href);
                        })
                        .catch(() => {}); // Silent fail
                }
            }
        });
    }
    
    // Initialize all optimizations
    function initPerformanceOptimizations() {
        // Run immediately
        preloadCriticalResources();
        optimizeImages();
        optimizeScrollEvents();
        
        // Run after DOM is ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                optimizeFormSubmissions();
                enableInstantNavigation();
                optimizeCartOperations();
                preloadNextPageContent();
            });
        } else {
            optimizeFormSubmissions();
            enableInstantNavigation();
            optimizeCartOperations();
            preloadNextPageContent();
        }
    }
    
    // Start optimizations
    initPerformanceOptimizations();
    
    // Add CSS for smooth animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .loading-state {
            opacity: 0.7;
            pointer-events: none;
        }
        
        .instant-load {
            transition: opacity 0.1s ease;
        }
    `;
    document.head.appendChild(style);
    
})();

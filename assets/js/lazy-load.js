// Progressive Enhancement Lazy Loading with JavaScript Fallback
(function() {
    // Immediate fallback for no-JS browsers - load all images
    const noscriptImages = document.querySelectorAll('img[data-src]');
    noscriptImages.forEach(img => {
        if (!img.src && img.dataset.src) {
            img.src = img.dataset.src;
            img.removeAttribute('data-src');
        }
    });
})();

document.addEventListener("DOMContentLoaded", function() {
    // Check if JavaScript is enabled and IntersectionObserver is supported
    if (!window.IntersectionObserver) {
        // Fallback for older browsers - load all images immediately
        const images = document.querySelectorAll('img[data-src]');
        images.forEach(img => {
            img.src = img.dataset.src;
            img.removeAttribute('data-src');
        });
        return;
    }

    const images = document.querySelectorAll('img[data-src]');
    const loadedImages = new Set();
    const imageCache = new Map();
    
    // Preload critical images immediately
    const criticalImages = document.querySelectorAll("img[data-priority='high'], img.critical");
    criticalImages.forEach(img => {
        if (img.dataset.src) {
            preloadImage(img.dataset.src);
        }
    });
    
    // Ultra-fast intersection observer with aggressive preloading
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                loadImageFast(img);
                observer.unobserve(img);
                
                // Preload next 3 images in the same container
                preloadNearbyImages(img);
            }
        });
    }, {
        rootMargin: '300px', // Aggressive preloading for faster browsing
        threshold: 0.01
    });

    // Fast image loading function
    function loadImageFast(img) {
        const src = img.dataset.src;
        if (!src || loadedImages.has(src)) return;
        
        // Check cache first
        if (imageCache.has(src)) {
            img.src = src;
            img.style.opacity = '1';
            img.removeAttribute('data-src');
            img.classList.remove('lazy');
            loadedImages.add(src);
            return;
        }
        
        // Loading state
        img.style.opacity = '0.7';
        
        // Create new image for preloading
        const newImg = new Image();
        
        newImg.onload = function() {
            // Cache the loaded image
            imageCache.set(src, this);
            
            // Apply to actual img element
            img.src = src;
            img.style.opacity = '1';
            img.removeAttribute('data-src');
            img.classList.remove('lazy');
            
            // Ensure product info stays visible
            const productCard = img.closest('.product-card');
            if (productCard) {
                const productInfo = productCard.querySelector('.product-info');
                if (productInfo) {
                    productInfo.style.visibility = 'visible';
                    productInfo.style.opacity = '1';
                    productInfo.style.display = 'flex';
                    productInfo.style.zIndex = '10';
                    productInfo.style.position = 'absolute';
                    productInfo.style.bottom = '0';
                }
            }
            
            loadedImages.add(src);
        };
        
        newImg.onerror = function() {
            console.log('Image failed to load:', src);
            // Try alternative path without leading slash
            const altSrc = src.startsWith('/') ? src.substring(1) : src;
            const altImg = new Image();
            
            altImg.onload = function() {
                img.src = altSrc;
                img.style.opacity = '1';
                img.removeAttribute('data-src');
                img.classList.remove('lazy');
                loadedImages.add(src);
            };
            
            altImg.onerror = function() {
                // Final fallback to placeholder
                img.src = '/images/placeholder.jpg';
                img.style.opacity = '1';
                img.removeAttribute('data-src');
                img.classList.remove('lazy');
                loadedImages.add(src);
            };
            
            altImg.src = altSrc;
        };
        
        newImg.src = src;
    }
    
    // Preload nearby images for faster browsing
    function preloadNearbyImages(currentImg) {
        const container = currentImg.closest('.product-grid, .grid');
        if (!container) return;
        
        const allImages = container.querySelectorAll('img[data-src]');
        const currentIndex = Array.from(allImages).indexOf(currentImg);
        
        // Preload next 3 images
        for (let i = currentIndex + 1; i <= currentIndex + 3 && i < allImages.length; i++) {
            const nextImg = allImages[i];
            if (nextImg.dataset.src) {
                preloadImage(nextImg.dataset.src);
            }
        }
    }
    
    // Preload function
    function preloadImage(src) {
        if (loadedImages.has(src) || imageCache.has(src)) return;
        
        const img = new Image();
        img.onload = () => imageCache.set(src, true);
        img.src = src;
    }
    
    // Observe all images with optimized settings
    images.forEach(img => {
        img.style.opacity = '0.8';
        img.style.transition = 'opacity 0.15s ease';
        img.style.backgroundColor = '#f8f8f8';
        imageObserver.observe(img);
    });
    
    // Instant preload on hover for lightning-fast browsing
    document.addEventListener('mouseover', function(e) {
        const target = e.target.closest('a, .product-card');
        if (target) {
            const hoverImages = target.querySelectorAll('img[data-src]');
            hoverImages.forEach(img => {
                if (img.dataset.src) {
                    preloadImage(img.dataset.src);
                }
            });
        }
    });

    // Preload next page on scroll for seamless pagination
    let isPreloadingNextPage = false;
    window.addEventListener('scroll', function() {
        if (isPreloadingNextPage) return;
        
        const scrollPercent = (window.scrollY + window.innerHeight) / document.body.scrollHeight;
        if (scrollPercent > 0.75) {
            isPreloadingNextPage = true;
            preloadNextPageImages();
        }
    });
    
    function preloadNextPageImages() {
        const nextPageLink = document.querySelector('.pagination a:not(.disabled):last-child');
        if (nextPageLink && nextPageLink.href) {
            fetch(nextPageLink.href)
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const nextImages = doc.querySelectorAll('img[src]');
                    
                    // Preload first 8 images from next page
                    Array.from(nextImages).slice(0, 8).forEach(img => {
                        preloadImage(img.src);
                    });
                })
                .catch(() => {}); // Silent fail
        }
    }
});
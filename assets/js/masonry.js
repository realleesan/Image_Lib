// Masonry Layout JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Initialize masonry layout after images are loaded
    function initMasonry() {
        const masonryContainers = document.querySelectorAll('.masonry-container, .video-masonry-container');
        
        masonryContainers.forEach(container => {
            // Wait for all images to load before applying masonry
            const images = container.querySelectorAll('img');
            let loadedImages = 0;
            
            if (images.length === 0) {
                // If no images, apply masonry immediately
                applyMasonryLayout(container);
                return;
            }
            
            images.forEach(img => {
                if (img.complete) {
                    loadedImages++;
                    if (loadedImages === images.length) {
                        applyMasonryLayout(container);
                    }
                } else {
                    img.addEventListener('load', () => {
                        loadedImages++;
                        if (loadedImages === images.length) {
                            applyMasonryLayout(container);
                        }
                    });
                }
            });
        });
    }
    
    function applyMasonryLayout(container) {
        // Add a small delay to ensure CSS is applied
        setTimeout(() => {
            // Force reflow to ensure proper layout
            container.style.display = 'none';
            container.offsetHeight; // Force reflow
            container.style.display = 'block';
        }, 100);
    }
    
    // Initialize masonry
    initMasonry();
    
    // Reinitialize masonry when lazy loaded images are loaded
    if (typeof LazyLoad !== 'undefined') {
        const lazyLoadInstance = new LazyLoad({
            callback_loaded: function() {
                setTimeout(initMasonry, 200);
            }
        });
    }
    
    // Handle window resize
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(initMasonry, 250);
    });
});

// Add smooth scrolling for masonry items
document.addEventListener('click', function(e) {
    if (e.target.closest('.masonry-item a, .video-masonry-item a')) {
        e.preventDefault();
        const link = e.target.closest('.masonry-item a, .video-masonry-item a');
        const href = link.getAttribute('href');
        
        // Add smooth transition
        link.style.transform = 'scale(0.95)';
        setTimeout(() => {
            window.location.href = href;
        }, 150);
    }
});

// Video masonry specific functionality
document.addEventListener('DOMContentLoaded', function() {
    // Handle video click events for masonry video items
    document.addEventListener('click', function(e) {
        if (e.target.closest('.video-masonry-item .image a')) {
            e.preventDefault();
            const videoLink = e.target.closest('.video-masonry-item .image a');
            const videoUrl = videoLink.getAttribute('href');
            const videoContainer = videoLink.parentElement.querySelector('.video-container');
            
            if (videoContainer) {
                videoContainer.classList.add('active');
                videoContainer.innerHTML = "<iframe width='100%' height='100%' src='" + videoUrl + "?rel=0&autoplay=1' allow='autoplay; encrypted-media' frameborder='0' allowfullscreen></iframe>";
            }
        }
    });
}); 
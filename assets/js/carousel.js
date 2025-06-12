function initializeCarousels() {
    // Clean up existing event listeners to avoid duplicates
    document.querySelectorAll('.service-image-carousel, .service-image-gallery').forEach(carousel => {
        // Remove existing event listeners by cloning and replacing the element
        const newCarousel = carousel.cloneNode(true);
        carousel.parentNode.replaceChild(newCarousel, carousel);
    });

    // Initialize carousels for .service-image-carousel (index.html.twig)
    document.querySelectorAll('.service-image-carousel').forEach(carousel => {
        const images = carousel.querySelector('.carousel-images');
        const imageElements = carousel.querySelectorAll('.carousel-image');
        const dots = carousel.querySelectorAll('.carousel-dot');
        let currentIndex = 0;
        let touchStartX = 0;
        let touchEndX = 0;

        const updateCarousel = () => {
            images.style.transform = `translateX(-${currentIndex * 100}%)`;
            dots.forEach((dot, index) => {
                dot.classList.toggle('active', index === currentIndex);
            });
        };

        // Touch events for swipe
        carousel.addEventListener('touchstart', e => {
            touchStartX = e.changedTouches[0].screenX;
        });

        carousel.addEventListener('touchend', e => {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        });

        const handleSwipe = () => {
            const swipeDistance = touchEndX - touchStartX;
            if (Math.abs(swipeDistance) > 50) {
                if (swipeDistance > 0 && currentIndex > 0) {
                    currentIndex--;
                } else if (swipeDistance < 0 && currentIndex < imageElements.length - 1) {
                    currentIndex++;
                }
                updateCarousel();
            }
        };

        // Navigation buttons
        const prevButton = carousel.querySelector('.carousel-prev');
        const nextButton = carousel.querySelector('.carousel-next');

        if (prevButton && nextButton) {
            prevButton.addEventListener('click', () => {
                if (currentIndex > 0) {
                    currentIndex--;
                    updateCarousel();
                }
            });

            nextButton.addEventListener('click', () => {
                if (currentIndex < imageElements.length - 1) {
                    currentIndex++;
                    updateCarousel();
                }
            });
        }

        // Dot navigation
        dots.forEach((dot, index) => {
            dot.addEventListener('click', () => {
                currentIndex = index;
                updateCarousel();
            });
        });

        // Auto-advance
        let interval;
        const startAutoAdvance = () => {
            interval = setInterval(() => {
                if (currentIndex < imageElements.length - 1) {
                    currentIndex++;
                } else {
                    currentIndex = 0;
                }
                updateCarousel();
            }, 5000);
        };

        const stopAutoAdvance = () => {
            clearInterval(interval);
        };

        carousel.addEventListener('mouseenter', stopAutoAdvance);
        carousel.addEventListener('mouseleave', startAutoAdvance);
        startAutoAdvance();
    });

    // Initialize galleries for .service-image-gallery (show.html.twig)
    document.querySelectorAll('.service-image-gallery').forEach(gallery => {
        const images = gallery.querySelector('.gallery-images');
        const imageElements = images.querySelectorAll('.gallery-image');
        const dots = gallery.querySelectorAll('.gallery-dot');
        let currentIndex = 0;

        const updateGallery = () => {
            images.style.transform = `translateX(-${currentIndex * 100}%)`;
            if (dots.length > 0) {
                dots.forEach((dot, index) => {
                    dot.classList.toggle('active', index === currentIndex);
                });
            }
        };

        const prevButton = gallery.querySelector('.gallery-prev');
        const nextButton = gallery.querySelector('.gallery-next');

        if (prevButton && nextButton) {
            prevButton.addEventListener('click', () => {
                if (currentIndex > 0) {
                    currentIndex--;
                    updateGallery();
                }
            });

            nextButton.addEventListener('click', () => {
                if (currentIndex < imageElements.length - 1) {
                    currentIndex++;
                    updateGallery();
                }
            });
        }

        if (dots.length > 0) {
            dots.forEach((dot, index) => {
                dot.addEventListener('click', () => {
                    currentIndex = index;
                    updateGallery();
                });
            });
        }

        // Auto-advance for galleries
        let interval;
        const startAutoAdvance = () => {
            interval = setInterval(() => {
                if (currentIndex < imageElements.length - 1) {
                    currentIndex++;
                } else {
                    currentIndex = 0;
                }
                updateGallery();
            }, 5000);
        };

        const stopAutoAdvance = () => {
            clearInterval(interval);
        };

        gallery.addEventListener('mouseenter', stopAutoAdvance);
        gallery.addEventListener('mouseleave', startAutoAdvance);
        startAutoAdvance();
    });
}

// Initialize on both DOMContentLoaded and turbo:load
document.addEventListener('DOMContentLoaded', initializeCarousels);
document.addEventListener('turbo:load', initializeCarousels);
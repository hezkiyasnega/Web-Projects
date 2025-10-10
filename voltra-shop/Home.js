// Home.js - Complete Filter Functionality for Voltra Shop

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all functionality
    initFilters();
    initCollapsibleFilters();
    initWishlistButtons();
    updateProductCount();
});

function initFilters() {
    const productCards = document.querySelectorAll('.product-card');
    const filterCheckboxes = document.querySelectorAll('input[type="checkbox"][data-filter-type]');
    const priceInputs = document.querySelectorAll('.price-text-input');
    const clearAllButton = document.querySelector('.clear-all');
    const selectedFiltersDisplay = document.querySelector('.selected-filters-display');

    // If no products found, exit early
    if (productCards.length === 0) {
        console.log('No product cards found');
        return;
    }

    // Object to track active filters
    let activeFilters = {
        group: [],
        switch: [],
        layout: [],
        connection: [],
        keycap: [],
        lighting: [],
        brand: [],
        price: { min: 50, max: 1000 }
    };

    // Initialize price filters
    const minPriceInput = document.getElementById('minPrice');
    const maxPriceInput = document.getElementById('maxPrice');
    
    if (minPriceInput && maxPriceInput) {
        activeFilters.price.min = parseInt(minPriceInput.value) || 50;
        activeFilters.price.max = parseInt(maxPriceInput.value) || 1000;
    }

    // Add event listeners to filter checkboxes
    filterCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const filterType = this.getAttribute('data-filter-type');
            const value = this.value;

            if (this.checked) {
                // Add to active filters
                if (!activeFilters[filterType].includes(value)) {
                    activeFilters[filterType].push(value);
                }
            } else {
                // Remove from active filters
                activeFilters[filterType] = activeFilters[filterType].filter(item => item !== value);
            }

            updateSelectedFiltersDisplay();
            filterProducts();
        });
    });

    // Add event listeners to price inputs with debouncing
    const debouncedPriceFilter = debounce(function() {
        const minValue = parseInt(minPriceInput.value) || 50;
        const maxValue = parseInt(maxPriceInput.value) || 1000;
        
        if (minPriceInput.id === 'minPrice') {
            activeFilters.price.min = minValue;
        }
        if (maxPriceInput.id === 'maxPrice') {
            activeFilters.price.max = maxValue;
        }

        // Validate price range
        if (activeFilters.price.min > activeFilters.price.max) {
            if (minPriceInput.id === 'minPrice') {
                activeFilters.price.max = activeFilters.price.min;
                maxPriceInput.value = activeFilters.price.min;
            } else {
                activeFilters.price.min = activeFilters.price.max;
                minPriceInput.value = activeFilters.price.max;
            }
        }

        // Ensure prices stay within bounds
        activeFilters.price.min = Math.max(50, Math.min(1000, activeFilters.price.min));
        activeFilters.price.max = Math.max(50, Math.min(1000, activeFilters.price.max));

        updateSelectedFiltersDisplay();
        filterProducts();
    }, 300);

    if (minPriceInput) minPriceInput.addEventListener('input', debouncedPriceFilter);
    if (maxPriceInput) maxPriceInput.addEventListener('input', debouncedPriceFilter);

    // Clear all filters
    if (clearAllButton) {
        clearAllButton.addEventListener('click', function() {
            // Uncheck all checkboxes
            filterCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
            });

            // Reset price inputs
            if (minPriceInput) minPriceInput.value = 50;
            if (maxPriceInput) maxPriceInput.value = 1000;

            // Reset active filters
            activeFilters = {
                group: [],
                switch: [],
                layout: [],
                connection: [],
                keycap: [],
                lighting: [],
                brand: [],
                price: { min: 50, max: 1000 }
            };

            updateSelectedFiltersDisplay();
            filterProducts();
        });
    }

    function filterProducts() {
        let visibleCount = 0;

        productCards.forEach(card => {
            let shouldShow = true;

            // Check group filter
            if (activeFilters.group.length > 0) {
                const cardGroup = card.getAttribute('data-group');
                if (!activeFilters.group.includes(cardGroup)) {
                    shouldShow = false;
                }
            }

            // Check switch type filter
            if (shouldShow && activeFilters.switch.length > 0) {
                const cardSwitch = card.getAttribute('data-switch') || '';
                if (cardSwitch && !activeFilters.switch.some(switchType => 
                    cardSwitch.toLowerCase().includes(switchType.toLowerCase()))) {
                    shouldShow = false;
                }
            }

            // Check layout filter
            if (shouldShow && activeFilters.layout.length > 0) {
                const cardLayout = card.getAttribute('data-layout') || '';
                if (cardLayout && !activeFilters.layout.some(layout => 
                    cardLayout.toLowerCase().includes(layout.toLowerCase()))) {
                    shouldShow = false;
                }
            }

            // Check connection filter
            if (shouldShow && activeFilters.connection.length > 0) {
                const cardConnection = card.getAttribute('data-connection') || '';
                if (!activeFilters.connection.some(connection => 
                    cardConnection.toLowerCase().includes(connection.toLowerCase()))) {
                    shouldShow = false;
                }
            }

            // Check keycap filter
            if (shouldShow && activeFilters.keycap.length > 0) {
                const cardKeycap = card.getAttribute('data-keycap') || '';
                if (cardKeycap && !activeFilters.keycap.some(keycapType => 
                    cardKeycap.toLowerCase().includes(keycapType.toLowerCase()))) {
                    shouldShow = false;
                }
            }

            // Check lighting filter
            if (shouldShow && activeFilters.lighting.length > 0) {
                const cardLighting = card.getAttribute('data-lighting') || '';
                if (!activeFilters.lighting.includes(cardLighting)) {
                    shouldShow = false;
                }
            }

            // Check brand filter
            if (shouldShow && activeFilters.brand.length > 0) {
                const cardBrand = card.getAttribute('data-brand') || '';
                if (!activeFilters.brand.includes(cardBrand)) {
                    shouldShow = false;
                }
            }

            // Check price filter
            if (shouldShow) {
                const cardPrice = parseFloat(card.getAttribute('data-price')) || 0;
                if (cardPrice < activeFilters.price.min || cardPrice > activeFilters.price.max) {
                    shouldShow = false;
                }
            }

            // Show or hide card with animation
            if (shouldShow) {
                card.style.display = 'flex';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
                visibleCount++;
            } else {
                card.style.opacity = '0';
                card.style.transform = 'translateY(10px)';
                setTimeout(() => {
                    card.style.display = 'none';
                }, 300);
            }
        });

        // Update product count display
        updateProductCount(visibleCount);
        
        // Show no products message if needed
        showNoProductsMessage(visibleCount);
    }

    function updateSelectedFiltersDisplay() {
        if (!selectedFiltersDisplay) return;

        // Clear current display but keep clear all button structure
        selectedFiltersDisplay.innerHTML = '<button class="clear-all">Clear All</button>';

        // Add active filters as chips
        Object.keys(activeFilters).forEach(filterType => {
            if (filterType === 'price') {
                if (activeFilters.price.min > 50 || activeFilters.price.max < 1000) {
                    const priceChip = document.createElement('span');
                    priceChip.className = 'filter-chip';
                    priceChip.innerHTML = `Price: $${activeFilters.price.min} - $${activeFilters.price.max} <span class="remove-filter" data-type="price">×</span>`;
                    selectedFiltersDisplay.appendChild(priceChip);
                }
            } else {
                activeFilters[filterType].forEach(value => {
                    const chip = document.createElement('span');
                    chip.className = 'filter-chip';
                    
                    // Get display name for the value
                    const displayName = getFilterDisplayName(filterType, value);
                    chip.innerHTML = `${displayName} <span class="remove-filter" data-type="${filterType}" data-value="${value}">×</span>`;
                    selectedFiltersDisplay.appendChild(chip);
                });
            }
        });

        // Add event listeners to remove buttons
        document.querySelectorAll('.remove-filter').forEach(button => {
            button.addEventListener('click', function() {
                const filterType = this.getAttribute('data-type');
                const value = this.getAttribute('data-value');

                if (filterType === 'price') {
                    // Reset price filter
                    if (minPriceInput) minPriceInput.value = 50;
                    if (maxPriceInput) maxPriceInput.value = 1000;
                    activeFilters.price = { min: 50, max: 1000 };
                } else {
                    // Remove specific filter
                    activeFilters[filterType] = activeFilters[filterType].filter(item => item !== value);
                    
                    // Uncheck corresponding checkbox
                    const checkbox = document.querySelector(`input[data-filter-type="${filterType}"][value="${value}"]`);
                    if (checkbox) {
                        checkbox.checked = false;
                    }
                }

                updateSelectedFiltersDisplay();
                filterProducts();
            });
        });

        // Re-add clear all event listener
        const newClearAllButton = selectedFiltersDisplay.querySelector('.clear-all');
        if (newClearAllButton) {
            newClearAllButton.addEventListener('click', function() {
                if (clearAllButton) clearAllButton.click();
            });
        }

        // Show/hide Clear All button based on active filters
        const hasActiveFilters = Object.keys(activeFilters).some(type => {
            if (type === 'price') {
                return activeFilters.price.min > 50 || activeFilters.price.max < 1000;
            }
            return activeFilters[type].length > 0;
        });

        if (newClearAllButton) {
            newClearAllButton.style.display = hasActiveFilters ? 'inline-block' : 'none';
        }
    }

    function getFilterDisplayName(filterType, value) {
        const displayNames = {
            group: {
                keyboard: 'Mechanical Keyboards',
                headset: 'Gaming Headsets',
                mouse: 'Gaming Mice',
                monitor: 'Monitors',
                accessory: 'Accessories'
            },
            switch: {
                tactile: 'Tactile Switches',
                linear: 'Linear Switches',
                clicky: 'Clicky Switches',
                optical: 'Optical Switches',
                hotswap: 'Hot-Swappable'
            },
            layout: {
                fullsize: 'Full Size',
                tkl: 'Tenkeyless',
                '75': '75% Layout',
                '65': '65% Layout',
                '60': '60% Layout'
            },
            connection: {
                wired: 'Wired',
                wireless: 'Wireless',
                'tri-mode': 'Tri-Mode',
                'usb': 'USB'
            },
            keycap: {
                pbt: 'PBT Keycaps',
                abs: 'ABS Keycaps',
                'double-shot': 'Double-Shot Keycaps'
            },
            lighting: {
                rgb: 'RGB Lighting',
                single: 'Single Color',
                none: 'No Backlight'
            },
            brand: {
                'Razer': 'Razer',
                'Corsair': 'Corsair',
                'Logitech': 'Logitech',
                'SteelSeries': 'SteelSeries',
                'HyperX': 'HyperX',
                'Keychron': 'Keychron',
                'Akko': 'Akko',
                'Sennheiser': 'Sennheiser'
            }
        };

        return displayNames[filterType]?.[value] || value;
    }

    function showNoProductsMessage(visibleCount) {
        const productsList = document.querySelector('.products-list');
        let noProductsMessage = productsList.querySelector('.no-products-message');
        
        if (visibleCount === 0) {
            if (!noProductsMessage) {
                noProductsMessage = document.createElement('div');
                noProductsMessage.className = 'no-products-message no-products';
                noProductsMessage.innerHTML = `
                    <i class="fas fa-search fa-3x"></i>
                    <h3>No products found</h3>
                    <p>Try adjusting your filters or search terms.</p>
                `;
                productsList.appendChild(noProductsMessage);
            }
        } else {
            if (noProductsMessage) {
                noProductsMessage.remove();
            }
        }
    }

    // Initial filter application
    filterProducts();
    updateSelectedFiltersDisplay();
}

function updateProductCount(visibleCount) {
    const productCountDisplay = document.getElementById('product-count-display');
    const totalProducts = document.querySelectorAll('.product-card').length;
    
    if (productCountDisplay) {
        if (typeof visibleCount === 'undefined') {
            productCountDisplay.textContent = `Total Products (${totalProducts})`;
        } else {
            productCountDisplay.textContent = `Showing ${visibleCount} of ${totalProducts} Products`;
        }
    }
}

function initCollapsibleFilters() {
    const filterTitles = document.querySelectorAll('.filter-title');

    filterTitles.forEach(title => {
        // Skip price filter group as it should stay open
        const filterGroup = title.parentElement;
        if (filterGroup.classList.contains('text-input-filter-group')) {
            return;
        }

        const filterContent = title.nextElementSibling;
        const icon = title.querySelector('i');

        // Initialize collapsed state
        if (filterContent) {
            filterContent.style.display = 'none';
            if (icon) {
                icon.className = 'fas fa-chevron-down';
            }
        }

        title.addEventListener('click', function() {
            if (!filterContent) return;

            const isVisible = filterContent.style.display === 'block';
            filterContent.style.display = isVisible ? 'none' : 'block';
            
            if (icon) {
                icon.classList.toggle('fa-chevron-up', !isVisible);
                icon.classList.toggle('fa-chevron-down', isVisible);
            }
        });
    });
}

function initWishlistButtons() {
    const wishlistButtons = document.querySelectorAll('.wishlist-btn');

    wishlistButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const icon = this.querySelector('i');
            if (!icon) return;
            
            if (icon.classList.contains('far')) {
                // Add to wishlist
                icon.className = 'fas fa-heart';
                this.style.color = '#ff4444';
                
                // Show temporary feedback
                showWishlistFeedback('Added to wishlist!');
            } else {
                // Remove from wishlist
                icon.className = 'far fa-heart';
                this.style.color = '';
                
                // Show temporary feedback
                showWishlistFeedback('Removed from wishlist!');
            }
        });
    });
}

function showWishlistFeedback(message) {
    // Remove existing feedback if any
    const existingFeedback = document.querySelector('.wishlist-feedback');
    if (existingFeedback) {
        existingFeedback.remove();
    }

    // Create feedback element
    const feedback = document.createElement('div');
    feedback.className = 'wishlist-feedback';
    feedback.textContent = message;
    feedback.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #10b981;
        color: white;
        padding: 12px 20px;
        border-radius: 6px;
        z-index: 10000;
        opacity: 0;
        transform: translateY(-20px);
        transition: opacity 0.3s, transform 0.3s;
        font-size: 14px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        pointer-events: none;
    `;

    document.body.appendChild(feedback);

    // Show feedback
    setTimeout(() => {
        feedback.style.opacity = '1';
        feedback.style.transform = 'translateY(0)';
    }, 10);

    // Hide and remove feedback after 2 seconds
    setTimeout(() => {
        feedback.style.opacity = '0';
        feedback.style.transform = 'translateY(-20px)';
        setTimeout(() => {
            if (feedback.parentNode) {
                feedback.parentNode.removeChild(feedback);
            }
        }, 300);
    }, 2000);
}

// Utility function to debounce rapid filter changes
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Make functions available globally for external use
window.filterProducts = filterProducts;
window.initFilters = initFilters;
window.initWishlistButtons = initWishlistButtons;

// Export for module use if needed
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        debounce,
        initFilters,
        initWishlistButtons,
        initCollapsibleFilters
    };
}
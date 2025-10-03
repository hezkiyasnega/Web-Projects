document.addEventListener('DOMContentLoaded', function() {
    // --- DOM Elements ---
    const productGrid = document.getElementById('products-container');
    const filterGroups = document.querySelectorAll('.filter-group.collapsible');
    const selectedFiltersDisplay = document.querySelector('.selected-filters-display');
    const clearAllButton = document.querySelector('.clear-all');
    const minPriceInput = document.getElementById('minPrice');
    const maxPriceInput = document.getElementById('maxPrice');
    const filterInputs = document.querySelectorAll('.sidebar input[type="checkbox"]');
    const productCountDisplay = document.getElementById('product-count-display');
    const defaultMin = parseInt(minPriceInput.min);
    const defaultMax = parseInt(maxPriceInput.max);


    // --- 1. AJAX Filter Logic ---
    function applyFilters() {
        // Show a loading state
        productGrid.innerHTML = '<p class="loading-state"><i class="fas fa-spinner fa-spin"></i> Loading products...</p>';
        
        // 1. Collect Filter Data
        const filters = {
            minPrice: parseFloat(minPriceInput.value) || defaultMin,
            maxPrice: parseFloat(maxPriceInput.value) || defaultMax,
            brands: [],
            connections: [],
            platforms: [],
            mic_types: []
        };

        filterInputs.forEach(input => {
            if (input.checked) {
                const type = input.dataset.filterType;
                if (type === 'brand') filters.brands.push(input.value);
                if (type === 'connection') filters.connections.push(input.value);
                if (type === 'platform') filters.platforms.push(input.value);
                if (type === 'mic') filters.mic_types.push(input.value);
            }
        });

        // 2. Send AJAX Request to PHP backend
        const xhr = new XMLHttpRequest();
        
        // --- FIX FOR 404 ERROR: Use an explicit absolute path ---
        // Assuming your project is running under /voltra-shop/
        const fetchUrl = window.location.origin + '/voltra-shop/fetch_products.php';
        xhr.open('POST', fetchUrl, true); 
        // --------------------------------------------------------
        
        xhr.setRequestHeader('Content-Type', 'application/json');

        xhr.onload = function() {
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    // 3. Update the HTML and Count
                    productGrid.innerHTML = response.html; 
                    productCountDisplay.textContent = `Gaming Headsets (${response.count})`;
                } catch (e) {
                    console.error("Error parsing JSON response:", e);
                    // If parsing fails, the response might contain the PHP error message
                    productGrid.innerHTML = `<p class="error-state">An error occurred while processing the filter results. (Check Network Response tab for PHP error)</p>`;
                }
            } else if (xhr.status === 404) {
                 productGrid.innerHTML = '<p class="error-state">404 Error: The file "fetch_products.php" was not found on the server. Please check file path configuration.</p>';
            } 
            else {
                productGrid.innerHTML = '<p class="error-state">Server error loading products.</p>';
            }
        };

        xhr.onerror = function() {
            productGrid.innerHTML = '<p class="error-state">Network error. Could not reach the server.</p>';
        };

        // Send the JSON string of filter data
        xhr.send(JSON.stringify(filters));
    }


    // --- 2. UI Helper Functions ---

    // Collapsible Filters
    filterGroups.forEach(group => {
        const title = group.querySelector('.filter-title');
        const content = group.querySelector('.filter-content');
        const icon = title.querySelector('i');

        if (!group.classList.contains('text-input-filter-group')) {
            content.style.display = 'none';
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        }

        title.addEventListener('click', function() {
            const isVisible = content.style.display === 'block';
            content.style.display = isVisible ? 'none' : 'block';
            icon.classList.toggle('fa-chevron-up', !isVisible);
            icon.classList.toggle('fa-chevron-down', isVisible);
        });
    });

    // Creates and appends a removable filter tag
    function createFilterTag(type, value, labelText) {
        const tag = document.createElement('span');
        tag.classList.add('filter-tag');
        tag.dataset.filterType = type;
        tag.dataset.filterValue = value;
        tag.textContent = labelText;
        
        const removeBtn = document.createElement('i');
        removeBtn.classList.add('fas', 'fa-times');
        
        tag.appendChild(removeBtn);
        selectedFiltersDisplay.insertBefore(tag, clearAllButton);

        // Remove tag handler
        removeBtn.addEventListener('click', function() {
            const tagValue = tag.dataset.filterValue;
            const checkbox = document.querySelector(`input[data-filter-type="${type}"][value="${tagValue}"]`);
            if (checkbox) {
                checkbox.checked = false;
            }
            tag.remove();
            applyFilters();
            updateSelectedFiltersDisplay(); 
        });
    }

    // Handles price range display tag
    function updateSelectedPriceDisplay(min, max) {
        let priceTag = selectedFiltersDisplay.querySelector('.price-tag');
        
        if (min <= defaultMin && max >= defaultMax) {
            if (priceTag) priceTag.remove();
            return;
        }

        if (!priceTag) {
            priceTag = document.createElement('span');
            priceTag.classList.add('filter-tag', 'price-tag');
            
            const removeBtn = document.createElement('i');
            removeBtn.classList.add('fas', 'fa-times');
            priceTag.appendChild(removeBtn);
            
            removeBtn.addEventListener('click', function() {
                minPriceInput.value = defaultMin;
                maxPriceInput.value = defaultMax;
                priceTag.remove();
                applyFilters();
                updateSelectedFiltersDisplay(); 
            });

            selectedFiltersDisplay.insertBefore(priceTag, clearAllButton);
        }

        priceTag.firstChild.textContent = `$${min} - $${max}`;
    }

    // Manages all filter tags
    function updateSelectedFiltersDisplay() {
        // Remove old checkbox tags, keeping price tag and clear button
        selectedFiltersDisplay.querySelectorAll('.filter-tag:not(.price-tag)').forEach(tag => tag.remove());

        filterInputs.forEach(input => {
            if (input.checked) {
                const labelText = input.parentNode.textContent.trim();
                createFilterTag(input.dataset.filterType, input.value, labelText);
            }
        });
        
        // Show/hide Clear All button
        const allTags = selectedFiltersDisplay.querySelectorAll('.filter-tag');
        clearAllButton.style.display = allTags.length > 0 ? 'inline-block' : 'none';
    }


    // --- 3. Event Listeners ---

    // Price Filter Listeners
    function handlePriceChange() {
        let min = parseFloat(minPriceInput.value);
        let max = parseFloat(maxPriceInput.value);

        if (min > max) {
            // Swap if min is set higher than max
            if (this.id === 'minPrice') {
                maxPriceInput.value = min;
            } else {
                minPriceInput.value = max;
            }
        }
        updateSelectedPriceDisplay(minPriceInput.value, maxPriceInput.value);
        applyFilters(); 
    }

    minPriceInput.addEventListener('input', handlePriceChange);
    maxPriceInput.addEventListener('input', handlePriceChange);
    
    // Checkbox Filter Listeners
    filterInputs.forEach(input => {
        input.addEventListener('change', function() {
            applyFilters(); 
            updateSelectedFiltersDisplay();
        });
    });

    // Clear All Filters Functionality
    clearAllButton.addEventListener('click', function() {
        filterInputs.forEach(input => {
            input.checked = false;
        });

        minPriceInput.value = defaultMin;
        maxPriceInput.value = defaultMax;

        selectedFiltersDisplay.querySelectorAll('.filter-tag').forEach(tag => tag.remove());
        clearAllButton.style.display = 'none';

        applyFilters(); 
    });
    
    // Initial call to set up the price tag display on load
    updateSelectedPriceDisplay(minPriceInput.value, maxPriceInput.value);
});

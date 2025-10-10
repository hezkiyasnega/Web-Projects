document.addEventListener("DOMContentLoaded", function () {
    const filterCheckboxes = document.querySelectorAll('input[type="checkbox"]');
    const minPriceInput = document.getElementById("minPrice");
    const maxPriceInput = document.getElementById("maxPrice");
    const clearAllBtn = document.querySelector(".clear-all");
    const productCards = document.querySelectorAll(".product-card");

    function applyFilters() {
        const selectedFilters = {};

        filterCheckboxes.forEach(cb => {
            if (cb.checked) {
                const type = cb.getAttribute("data-filter-type");
                if (!selectedFilters[type]) selectedFilters[type] = [];
                selectedFilters[type].push(cb.value);
            }
        });

        const minPrice = parseFloat(minPriceInput.value) || 0;
        const maxPrice = parseFloat(maxPriceInput.value) || Infinity;

        productCards.forEach(card => {
            let visible = true;

            for (let type in selectedFilters) {
                const cardValue = card.getAttribute(`data-${type}`);
                if (!selectedFilters[type].includes(cardValue)) {
                    visible = false;
                    break;
                }
            }

            const price = parseFloat(card.getAttribute("data-price"));
            if (price < minPrice || price > maxPrice) {
                visible = false;
            }

            card.style.display = visible ? "" : "none";
        });
    }

    filterCheckboxes.forEach(cb => cb.addEventListener("change", applyFilters));
    minPriceInput.addEventListener("input", applyFilters);
    maxPriceInput.addEventListener("input", applyFilters);

    clearAllBtn.addEventListener("click", () => {
        filterCheckboxes.forEach(cb => cb.checked = false);
        minPriceInput.value = minPriceInput.getAttribute("min") || 0;
        maxPriceInput.value = maxPriceInput.getAttribute("max") || Infinity;
        applyFilters();
    });

    applyFilters();
});

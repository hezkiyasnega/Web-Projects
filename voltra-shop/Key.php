<?php
// Include the database connection file
require_once "db_connect.php";

// SQL query to fetch all products
$sql = "SELECT id, brand, product_group, product_name, price, image_url, switch_type, layout, connection, keycap_type, lighting, rating_stars, rating_count, specs_tags, shipping_info, badge FROM products";
$result = $conn->query($sql);

// --- HELPER FUNCTIONS ---

// Function to generate the star rating HTML
function get_rating_stars($rating_stars) {
    $output = '';
    $full_stars = floor($rating_stars);
    $has_half_star = ($rating_stars - $full_stars) >= 0.5;
    $empty_stars = 5 - $full_stars - ($has_half_star ? 1 : 0);

    for ($i = 0; $i < $full_stars; $i++) {
        $output .= '<i class="fas fa-star"></i>';
    }
    if ($has_half_star) {
        $output .= '<i class="fas fa-star-half-alt"></i>';
    }
    for ($i = 0; $i < $empty_stars; $i++) {
        $output .= '<i class="far fa-star"></i>';
    }
    return $output;
}

// Function to format the price (e.g., 199.99 -> 199<sup>99</sup>)
function format_price($price) {
    list($dollars, $cents) = explode('.', number_format($price, 2, '.', ''));
    return "\${$dollars}<sup>$cents</sup>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voltra - Products</title>
    <link rel="stylesheet" href="Home.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <h1>Voltra Tech</h1>
        </div>
    </header>

    <main class="container product-listing">
        <aside class="sidebar">
            <h2>Selected Filters</h2>
            <div class="selected-filters-display">
                <button class="clear-all">Clear All</button>
            </div>
            
            <div class="filter-group collapsible">
                <h3 class="filter-title">Product Group <i class="fas fa-chevron-down"></i></h3>
                <div class="filter-content">
                    <label><input type="checkbox" data-filter-type="group" value="keyboard"> Mechanical Keyboards</label>
                    <label><input type="checkbox" data-filter-type="group" value="headset"> Gaming Headsets</label>
                    <label><input type="checkbox" data-filter-type="group" value="mouse"> Gaming Mice</label>
                </div>
            </div>

            <div class="filter-group text-input-filter-group">
                <h3 class="filter-title">Price <i class="fas fa-chevron-up"></i></h3>
                <div class="filter-content price-input-content" style="display: block;">
                    <div class="price-inputs-container">
                        <div class="price-input-wrapper">
                            <label for="minPrice">Start Price ($)</label>
                            <input type="number" id="minPrice" class="price-text-input" min="50" max="400" value="50" step="10" placeholder="Min">
                        </div>
                        
                        <div class="price-input-wrapper">
                            <label for="maxPrice">End Price ($)</label>
                            <input type="number" id="maxPrice" class="price-text-input" min="50" max="400" value="400" step="10" placeholder="Max">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Add other filters exactly like in your original code -->
        </aside>

        <section class="product-grid">
            <div class="product-grid-header">
                <h2>Total Products (<?php echo $result->num_rows; ?>)</h2>
                <p>Voltra Exclusive Offers <i class="fas fa-info-circle"></i></p>
                <div class="sort-options"></div>
            </div>

            <div class="products-list">
                
                <?php
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $switch_type = ($row['switch_type'] == 'n/a') ? '' : $row['switch_type'];
                        $layout = ($row['layout'] == 'n/a') ? '' : $row['layout'];
                        $keycap_type = ($row['keycap_type'] == 'n/a') ? '' : $row['keycap_type'];

                        $data_attributes = "data-group=\"{$row['product_group']}\" data-switch=\"{$switch_type}\" data-layout=\"{$layout}\" data-connection=\"{$row['connection']}\" data-keycap=\"{$keycap_type}\" data-lighting=\"{$row['lighting']}\" data-price=\"{$row['price']}\" data-brand=\"{$row['brand']}\"";

                        $specs_array = explode('|', $row['specs_tags']);
                        $specs_html = '';
                        foreach ($specs_array as $tag) {
                            $specs_html .= "<span class=\"spec-tag\">{$tag}</span>";
                        }

                        $rating_html = get_rating_stars($row['rating_stars']);
                        $price_formatted = format_price($row['price']);

                        $image_html = '';
                        if ($row['image_url'] != 'NO_IMAGE') {
                            $image_html = "<img src=\"{$row['image_url']}\" alt=\"{$row['product_name']}\">";
                        }

                        echo <<<PRODUCT_CARD
                        <div class="product-card" {$data_attributes}>
                            <span class="best-seller">{$row['badge']}</span>
                            <button class="wishlist-btn"><i class="far fa-heart"></i></button>
                            {$image_html} 
                            <div class="product-details">
                                <div class="specs">{$specs_html}</div>
                                <p class="brand">{$row['brand']}</p>
                                <h3 class="product-name">{$row['product_name']}</h3>
                                <div class="rating">{$rating_html} ({$row['rating_count']})</div>
                                <p class="price">{$price_formatted}</p>
                                <p class="shipping">{$row['shipping_info']}</p>
                            </div>
                        </div>
                        PRODUCT_CARD;
                    }
                } else {
                    echo "<p>No products found in the database.</p>";
                }
                $conn->close();
                ?>
            </div>
        </section>
    </main>
    
    <script src="Homes.js"></script>
</body>
</html>

<?php
// Include the database connection file
require_once "db_connect.php";

// Initialize variables
$products = [];
$total_products = 0;

try {
    // SQL query to fetch all products
    $sql = "SELECT id, brand, product_group, product_name, price, image_url, switch_type, layout, connection, keycap_type, lighting, rating_stars, rating_count, specs_tags, shipping_info, badge FROM products";
    $result = $conn->query($sql);
    
    if ($result) {
        $products = $result->fetch_all(MYSQLI_ASSOC);
        $total_products = count($products);
    } else {
        throw new Exception("Database query failed: " . $conn->error);
    }
    
} catch (Exception $e) {
    error_log("Product page error: " . $e->getMessage());
    $error_message = "Unable to load products. Please try again later.";
}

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
    $price = floatval($price);
    $dollars = floor($price);
    $cents = round(($price - $dollars) * 100);
    
    // Ensure cents are always 2 digits
    $cents = str_pad($cents, 2, '0', STR_PAD_LEFT);
    
    return "\${$dollars}<sup>{$cents}</sup>";
}

// Function to escape HTML output
function escape_html($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voltra - Products</title>
    <link rel="stylesheet" href="K.css">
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

            <div class="filter-group collapsible">
                <h3 class="filter-title">Switch Type <i class="fas fa-chevron-down"></i></h3>
                <div class="filter-content">
                    <label><input type="checkbox" data-filter-type="switch" value="tactile"> Tactile (Brown, Holy Panda)</label>
                    <label><input type="checkbox" data-filter-type="switch" value="linear"> Linear (Red, Speed, Silent)</label>
                    <label><input type="checkbox" data-filter-type="switch" value="clicky"> Clicky (Blue, Green)</label>
                    <label><input type="checkbox" data-filter-type="switch" value="optical"> Optical Switches</label>
                    <label><input type="checkbox" data-filter-type="switch" value="hotswap"> Hot-Swappable</label>
                </div>
            </div>

            <div class="filter-group collapsible">
                <h3 class="filter-title">Size / Layout <i class="fas fa-chevron-down"></i></h3>
                <div class="filter-content">
                    <label><input type="checkbox" data-filter-type="layout" value="fullsize"> Full Size (100%)</label>
                    <label><input type="checkbox" data-filter-type="layout" value="tkl"> Tenkeyless (TKL / 87 Key)</label>
                    <label><input type="checkbox" data-filter-type="layout" value="75"> 75% Layout</label>
                    <label><input type="checkbox" data-filter-type="layout" value="65"> 65% Layout</label>
                    <label><input type="checkbox" data-filter-type="layout" value="60"> 60% Layout (Compact)</label>
                </div>
            </div>

            <div class="filter-group collapsible">
                <h3 class="filter-title">Connectivity <i class="fas fa-chevron-down"></i></h3>
                <div class="filter-content">
                    <label><input type="checkbox" data-filter-type="connection" value="wired"> Wired (USB)</label>
                    <label><input type="checkbox" data-filter-type="connection" value="wireless"> Wireless (Bluetooth / 2.4GHz)</label>
                    <label><input type="checkbox" data-filter-type="connection" value="tri-mode"> Tri-Mode (Wired/BT/2.4)</label>
                </div>
            </div>

            <div class="filter-group collapsible">
                <h3 class="filter-title">Keycaps <i class="fas fa-chevron-down"></i></h3>
                <div class="filter-content">
                    <label><input type="checkbox" data-filter-type="keycap" value="pbt"> PBT Plastic (Durable)</label>
                    <label><input type="checkbox" data-filter-type="keycap" value="abs"> ABS Plastic (Backlit)</label>
                    <label><input type="checkbox" data-filter-type="keycap" value="double-shot"> Double-Shot Legends</label>
                </div>
            </div>

            <div class="filter-group collapsible">
                <h3 class="filter-title">Lighting <i class="fas fa-chevron-down"></i></h3>
                <div class="filter-content">
                    <label><input type="checkbox" data-filter-type="lighting" value="rgb"> Per-Key RGB</label>
                    <label><input type="checkbox" data-filter-type="lighting" value="single"> Single Color LED</label>
                    <label><input type="checkbox" data-filter-type="lighting" value="none"> No Backlighting</label>
                </div>
            </div>
            
        </aside>

        <section class="product-grid">
            <div class="product-grid-header">
                <h2>Total Products (<?php echo $total_products; ?>)</h2>
                <p>Voltra Exclusive Offers <i class="fas fa-info-circle"></i></p>
                <div class="sort-options">
                </div>
            </div>

            <div class="products-list">
                <?php if (isset($error_message)): ?>
                    <div class="error-message">
                        <p><?php echo escape_html($error_message); ?></p>
                    </div>
                <?php elseif ($total_products > 0): ?>
                    <?php foreach ($products as $row): ?>
                        <?php
                        // --- Data Sanitization for Filters ---
                        // For non-keyboard items, replace 'n/a' with empty string for cleaner data-attributes
                        $switch_type = ($row['switch_type'] == 'n/a') ? '' : $row['switch_type'];
                        $layout = ($row['layout'] == 'n/a') ? '' : $row['layout'];
                        $keycap_type = ($row['keycap_type'] == 'n/a') ? '' : $row['keycap_type'];
                        
                        // Prepare ALL data-attributes with proper escaping
                        $data_attributes = sprintf(
                            'data-group="%s" data-switch="%s" data-layout="%s" data-connection="%s" data-keycap="%s" data-lighting="%s" data-price="%s" data-brand="%s"',
                            escape_html($row['product_group']),
                            escape_html($switch_type),
                            escape_html($layout),
                            escape_html($row['connection']),
                            escape_html($keycap_type),
                            escape_html($row['lighting']),
                            escape_html($row['price']),
                            escape_html($row['brand'])
                        );
                        
                        // Prepare specs tags with proper escaping
                        $specs_array = explode('|', $row['specs_tags']);
                        $specs_html = '';
                        foreach ($specs_array as $tag) {
                            $clean_tag = escape_html(trim($tag));
                            if (!empty($clean_tag)) {
                                $specs_html .= "<span class=\"spec-tag\">{$clean_tag}</span>";
                            }
                        }
                        
                        $rating_html = get_rating_stars(floatval($row['rating_stars']));
                        $price_formatted = format_price($row['price']);
                        
                        // --- Conditional Image Output (The "no image space" solution) ---
                        $image_html = '';
                        if ($row['image_url'] != 'NO_IMAGE' && !empty($row['image_url'])) {
                            $image_html = "<img src=\"" . escape_html($row['image_url']) . "\" alt=\"" . escape_html($row['product_name']) . "\">";
                        }

                        // --- Output HTML Card ---
                        ?>
                        <div class="product-card" <?php echo $data_attributes; ?>>
                            <?php if (!empty($row['badge'])): ?>
                                <span class="best-seller"><?php echo escape_html($row['badge']); ?></span>
                            <?php endif; ?>
                            <button class="wishlist-btn"><i class="far fa-heart"></i></button>
                            <?php echo $image_html; ?>
                            <div class="product-details">
                                <?php if (!empty($specs_html)): ?>
                                    <div class="specs">
                                        <?php echo $specs_html; ?>
                                    </div>
                                <?php endif; ?>
                                <p class="brand"><?php echo escape_html($row['brand']); ?></p>
                                <h3 class="product-name"><?php echo escape_html($row['product_name']); ?></h3>
                                <div class="rating">
                                    <?php echo $rating_html; ?> (<?php echo intval($row['rating_count']); ?>)
                                </div>
                                <p class="price"><?php echo $price_formatted; ?></p>
                                <p class="shipping"><?php echo escape_html($row['shipping_info']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No products found in the database.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>
    
    <script src="Home.js"></script>
</body>
</html>
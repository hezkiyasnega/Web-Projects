<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voltra - Gaming Headsets</title>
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

            <div class="filter-group text-input-filter-group">
                <h3 class="filter-title">Price <i class="fas fa-chevron-up"></i></h3>
                <div class="filter-content price-input-content" style="display: block;">
                    <div class="price-inputs-container">
                        <div class="price-input-wrapper">
                            <label for="minPrice">Start Price ($)</label>
                            <input type="number" id="minPrice" class="price-text-input" min="0" max="350" value="0" step="10" placeholder="Min">
                        </div>
                        
                        <div class="price-input-wrapper">
                            <label for="maxPrice">End Price ($)</label>
                            <input type="number" id="maxPrice" class="price-text-input" min="0" max="350" value="350" step="10" placeholder="Max">
                        </div>
                    </div>
                </div>
            </div>

            <div class="filter-group collapsible">
                <h3 class="filter-title">Brand <i class="fas fa-chevron-down"></i></h3>
                <div class="filter-content">
                    <label><input type="checkbox" data-filter-type="brand" value="steelseries"> SteelSeries</label>
                    <label><input type="checkbox" data-filter-type="brand" value="razer"> Razer</label>
                    <label><input type="checkbox" data-filter-type="brand" value="logitech"> Logitech</label>
                    <label><input type="checkbox" data-filter-type="brand" value="hyperx"> HyperX</label>
                    <label><input type="checkbox" data-filter-type="brand" value="astro"> Astro</label>
                </div>
            </div>

            <div class="filter-group collapsible">
                <h3 class="filter-title">Connection <i class="fas fa-chevron-down"></i></h3>
                <div class="filter-content">
                    <label><input type="checkbox" data-filter-type="connection" value="wired"> Wired (3.5mm)</label>
                    <label><input type="checkbox" data-filter-type="connection" value="wireless24"> Wireless (2.4GHz)</label>
                    <label><input type="checkbox" data-filter-type="connection" value="bluetooth"> Bluetooth</label>
                </div>
            </div>

            <div class="filter-group collapsible">
                <h3 class="filter-title">Platform <i class="fas fa-chevron-down"></i></h3>
                <div class="filter-content">
                    <label><input type="checkbox" data-filter-type="platform" value="pc"> PC Only</label>
                    <label><input type="checkbox" data-filter-type="platform" value="ps"> PlayStation</label>
                    <label><input type="checkbox" data-filter-type="platform" value="xbox"> Xbox</label>
                    <label><input type="checkbox" data-filter-type="platform" value="multi"> Multi-Platform</label>
                </div>
            </div>

            <div class="filter-group collapsible">
                <h3 class="filter-title">Mic Type <i class="fas fa-chevron-down"></i></h3>
                <div class="filter-content">
                    <label><input type="checkbox" data-filter-type="mic" value="retractable"> Retractable</label>
                    <label><input type="checkbox" data-filter-type="mic" value="detachable"> Detachable</label>
                    <label><input type="checkbox" data-filter-type="mic" value="flipmute"> Flip-to-Mute</label>
                </div>
            </div>
            
        </aside>

        <section class="product-grid">
            <div class="product-grid-header">
                <h2 id="product-count-display">Gaming Headsets (Loading...)</h2>
                <p>Voltra Exclusive Offers <i class="fas fa-info-circle"></i></p>
                <div class="sort-options">
                </div>
            </div>

            <div class="products-list" id="products-container">
                <?php 
                    // 1. Include the database connection
                    include 'db_connect.php';

                    // 2. Initial SQL Query to load all products
                    $sql = "SELECT id, name, brand, price, connection, platform, mic_type, image_url, rating, review_count, special_tag FROM products";
                    $result = $conn->query($sql);
                    $product_count = 0;

                    if ($result && $result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            $product_count++;
                            
                            // --- Star Rating Generation (Re-used logic from fetch_products.php) ---
                            $stars = '';
                            $full_stars = floor($row['rating']);
                            $half_star = ($row['rating'] - $full_stars >= 0.5) ? true : false;
                            
                            for($i = 0; $i < 5; $i++) {
                                if ($i < $full_stars) {
                                    $stars .= '<i class="fas fa-star"></i>';
                                } elseif ($half_star && $i == $full_stars) {
                                    $stars .= '<i class="fas fa-star-half-alt"></i>';
                                } else {
                                    $stars .= '<i class="far fa-star"></i>';
                                }
                            }
                            
                            // --- HTML Card Output ---
                            echo '<div class="product-card" 
                                data-connection="'.$row['connection'].'" 
                                data-platform="'.$row['platform'].'" 
                                data-mic="'.$row['mic_type'].'" 
                                data-price="'.$row['price'].'" 
                                data-brand="'.$row['brand'].'">';
                            
                            if ($row['special_tag']) {
                                echo '<span class="best-seller">'.$row['special_tag'].'</span>';
                            }
                            
                            echo '<button class="wishlist-btn"><i class="far fa-heart"></i></button>';
                            echo '<img src="'.$row['image_url'].'" alt="'.$row['name'].'">';
                            echo '<div class="product-details">';
                            echo '<div class="specs"><span class="spec-tag">SPEC 1</span><span class="spec-tag">SPEC 2</span></div>';
                            echo '<p class="brand">'.ucfirst($row['brand']).'</p>';
                            echo '<h3 class="product-name">'.$row['name'].'</h3>';
                            echo '<div class="rating">'.$stars.' ('.$row['review_count'].')</div>';
                            
                            $price_parts = explode('.', number_format($row['price'], 2));
                            echo '<p class="price">$'.$price_parts[0].'<sup>'.$price_parts[1].'</sup></p>';
                            
                            echo '<p class="shipping">Shipping details here</p>'; 
                            echo '</div></div>';
                        }
                    } else {
                        echo '<p>No products found in the database.</p>';
                    }
                    
                    // 3. Update the count display using a quick script
                    echo '<script>document.addEventListener("DOMContentLoaded", function() {
                        document.getElementById("product-count-display").textContent = "Gaming Headsets ('.$product_count.')";
                    });</script>';

                    $conn->close();
                ?>
            </div>
        </section>
    </main>
    
    <script src="Home.js"></script>
</body>
</html>
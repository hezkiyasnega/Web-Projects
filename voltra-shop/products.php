<?php
// Include the database connection file
require_once "db_connect.php";

// Start session and initialize cart and wishlist
session_start();
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

// Handle add to cart requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $product_name = $_POST['product_name'];
    $product_price = $_POST['product_price'];
    
    // Check if product exists in database to get image
    $stmt = $conn->prepare("SELECT image_url FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product_image = 'NO_IMAGE';
    if ($result->num_rows > 0) {
        $product_data = $result->fetch_assoc();
        $product_image = $product_data['image_url'];
    }
    
    // Check if product already in cart
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['id'] == $product_id) {
            $item['quantity'] += 1;
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        $_SESSION['cart'][] = [
            'id' => $product_id,
            'name' => $product_name,
            'price' => floatval($product_price),
            'image' => $product_image,
            'quantity' => 1
        ];
    }
    
    // Return JSON response for AJAX
    if (isset($_POST['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'cart_count' => array_sum(array_column($_SESSION['cart'], 'quantity'))
        ]);
        exit;
    }
    
    // Redirect to prevent form resubmission
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Handle add to wishlist requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_wishlist'])) {
    $product_id = $_POST['product_id'];
    $product_name = $_POST['product_name'];
    $product_price = $_POST['product_price'];
    
    // Check if product exists in database to get image and description
    $stmt = $conn->prepare("SELECT image_url, product_group FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product_image = 'NO_IMAGE';
    $product_description = '';
    if ($result->num_rows > 0) {
        $product_data = $result->fetch_assoc();
        $product_image = $product_data['image_url'];
        $product_description = $product_data['product_group'] . ' - Premium quality product';
    }
    
    // Check if product already in wishlist
    $found = false;
    foreach ($_SESSION['wishlist'] as $item) {
        if ($item['id'] == $product_id) {
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        $_SESSION['wishlist'][] = [
            'id' => $product_id,
            'name' => $product_name,
            'price' => floatval($product_price),
            'image' => $product_image,
            'description' => $product_description
        ];
    }
    
    // Return JSON response for AJAX
    if (isset($_POST['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'wishlist_count' => count($_SESSION['wishlist']),
            'message' => $found ? 'Product already in wishlist' : 'Product added to wishlist'
        ]);
        exit;
    }
    
    // Redirect to prevent form resubmission
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Initialize variables
$products = [];
$total_products = 0;
$search_term = '';

// Check if search parameter exists
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = trim($_GET['search']);
    
    // Check if search term matches specific product groups for redirection
    $search_lower = strtolower($search_term);
    
    // Define product group mappings
    $product_group_redirects = [
        'keyboard' => 'keyboards.php',
        'keyboards' => 'keyboards.php',
        'mechanical keyboard' => 'keyboards.php',
        'mechanical keyboards' => 'keyboards.php',
        'phone' => 'phone.php',
        'phones' => 'phone.php',
        'smartphone' => 'phone.php',
        'smartphones' => 'phone.php',
        'mobile' => 'phone.php',
        'mobile phone' => 'phone.php'
    ];
    
    // Check if search term matches any product group for redirection
    foreach ($product_group_redirects as $keyword => $redirect_page) {
        if (strpos($search_lower, $keyword) !== false) {
            // Redirect to the specific category page
            header("Location: $redirect_page");
            exit;
        }
    }
}

try {
    // Build SQL query based on search
    if (!empty($search_term)) {
        // Search for products
        $sql = "SELECT id, brand, product_group, product_name, price, image_url, switch_type, layout, connection, keycap_type, lighting, rating_stars, rating_count, specs_tags, shipping_info, badge 
                FROM products 
                WHERE product_name LIKE ? OR brand LIKE ? OR specs_tags LIKE ?";
        
        $stmt = $conn->prepare($sql);
        $search_pattern = "%" . $search_term . "%";
        $stmt->bind_param("sss", $search_pattern, $search_pattern, $search_pattern);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        // Default: show all products
        $sql = "SELECT id, brand, product_group, product_name, price, image_url, switch_type, layout, connection, keycap_type, lighting, rating_stars, rating_count, specs_tags, shipping_info, badge 
                FROM products";
        $result = $conn->query($sql);
    }
    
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

// Calculate cart and wishlist counts for header
$cart_count = array_sum(array_column($_SESSION['cart'], 'quantity'));
$wishlist_count = count($_SESSION['wishlist']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voltra - Products</title>
    <link rel="stylesheet" href="Home.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Add to Cart button styles */
        .add-to-cart-btn {
            background: #2563eb;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            margin-top: 12px;
        }

        .add-to-cart-btn:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }

        .add-to-cart-btn:active {
            transform: translateY(0);
        }

        .add-to-cart-btn i {
            font-size: 12px;
        }

        /* Wishlist button styles */
        .wishlist-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            z-index: 2;
        }

        .wishlist-btn:hover {
            background: #fef2f2;
            border-color: #fecaca;
            transform: scale(1.1);
        }

        .wishlist-btn.active {
            background: #fef2f2;
            border-color: #ef4444;
            color: #ef4444;
        }

        .wishlist-btn.active i {
            color: #ef4444;
        }

        .wishlist-btn i {
            font-size: 16px;
            color: #6b7280;
            transition: all 0.2s ease;
        }

        .wishlist-btn:hover i {
            color: #ef4444;
        }

        .wishlist-btn.active i {
            color: #ef4444;
        }

        /* Feedback notification styles */
        .feedback-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 18px;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 1000;
            animation: slideIn 0.3s ease-out;
            max-width: 280px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .feedback-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }

        .feedback-warning {
            background: #fef3c7;
            color: #92400e;
            border-left: 4px solid #f59e0b;
        }

        .feedback-error {
            background: #fee2e2;
            color: #dc2626;
            border-left: 4px solid #ef4444;
        }

        .feedback-notification i {
            font-size: 16px;
        }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }

        /* Header Styles */
        .header {
            background: white;
            border-bottom: 1px solid #e5e7eb;
            padding: 1rem 0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .header-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: #2563eb;
            text-decoration: none;
        }

        .search-container {
            flex: 1;
            max-width: 600px;
            margin: 0 2rem;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 3rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.9rem;
            background: #f9fafb;
            transition: all 0.2s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: #2563eb;
            background: white;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .search-input::placeholder {
            color: #6b7280;
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .header-action {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #374151;
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.2s ease;
        }

        .header-action:hover {
            color: #2563eb;
        }

        .cart-count, .wishlist-count {
            background: #ef4444;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: bold;
            margin-left: 0.25rem;
        }

        /* Search results header */
        .search-results-header {
            margin: 10px 0;
        }

        .clear-search {
            color: #2563eb;
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .clear-search:hover {
            text-decoration: underline;
        }

        /* Quick category links */
        .quick-categories {
            display: flex;
            gap: 10px;
            margin: 15px 0;
            flex-wrap: wrap;
        }

        .category-link {
            padding: 8px 16px;
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            color: #374151;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .category-link:hover {
            background: #2563eb;
            color: white;
            border-color: #2563eb;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-container">
            <a href="#" class="logo">Voltra</a>
            
            <div class="search-container">
                <form method="GET" action="products.php" class="search-form">
                    <i class="fas fa-search search-icon"></i>
                    <input 
                        type="text" 
                        name="search"
                        class="search-input" 
                        placeholder="Search tech, gadgets, components, and more…"
                        value="<?php echo escape_html($search_term); ?>"
                    >
                </form>
            </div>
            
            <div class="header-actions">
                <a href="#" class="header-action">
                    <i class="fas fa-user"></i>
                    <span>Account</span>
                </a>
                <a href="wishlist.php" class="header-action">
                    <i class="fas fa-heart"></i>
                    <span>Wishlist</span>
                    <?php if ($wishlist_count > 0): ?>
                        <span class="wishlist-count"><?php echo $wishlist_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="cart.php" class="header-action">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Cart</span>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </header>

    <main class="container product-listing">
        <aside class="sidebar">
            <h2>Filters</h2>
            <div class="selected-filters-display">
                <button class="clear-all">Clear All</button>
            </div>
            
            <!-- Quick Category Links -->
            <div class="filter-group">
                <h3 class="filter-title">Quick Categories</h3>
                <div class="filter-content" style="display: block;">
                    <div class="quick-categories">
                        <a href="keyboards.php" class="category-link">
                            <i class="fas fa-keyboard"></i> Keyboards
                        </a>
                        <a href="phone.php" class="category-link">
                            <i class="fas fa-mobile-alt"></i> Phones
                        </a>
                        <a href="products.php" class="category-link">
                            <i class="fas fa-boxes"></i> All Products
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Only Price Filter Remains -->
            <div class="filter-group text-input-filter-group">
                <h3 class="filter-title">Price <i class="fas fa-chevron-up"></i></h3>
                <div class="filter-content price-input-content" style="display: block;">
                    <div class="price-inputs-container">
                        <div class="price-input-wrapper">
                            <label for="minPrice">Start Price ($)</label>
                            <input type="number" id="minPrice" class="price-text-input" min="0" max="1000" value="0" step="10" placeholder="Min">
                        </div>
                        
                        <div class="price-input-wrapper">
                            <label for="maxPrice">End Price ($)</label>
                            <input type="number" id="maxPrice" class="price-text-input" min="0" max="1000" value="1000" step="10" placeholder="Max">
                        </div>
                    </div>
                </div>
            </div>
            
        </aside>

        <section class="product-grid">
            <div class="product-grid-header">
                <h2 id="product-count-display">
                    <?php if (!empty($search_term)): ?>
                        Search Results for "<?php echo escape_html($search_term); ?>" (<?php echo $total_products; ?> products found)
                    <?php else: ?>
                        All Products (<?php echo $total_products; ?>)
                    <?php endif; ?>
                </h2>
                
                <?php if (!empty($search_term)): ?>
                    <div class="search-results-header">
                        <a href="products.php" class="clear-search">
                            <i class="fas fa-times"></i> Clear search and show all products
                        </a>
                    </div>
                <?php endif; ?>
                
                <p>Voltra Exclusive Offers <i class="fas fa-info-circle"></i></p>
                <div class="sort-options">
                    <!-- Sort options can be added here -->
                </div>
            </div>

            <div class="products-list" id="products-container">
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
                        
                        // Prepare data-attributes with proper escaping (only price remains for filtering)
                        $data_attributes = sprintf(
                            'data-price="%s"',
                            escape_html($row['price'])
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
                        
                        // Check if product is in wishlist
                        $is_in_wishlist = false;
                        foreach ($_SESSION['wishlist'] as $wishlist_item) {
                            if ($wishlist_item['id'] == $row['id']) {
                                $is_in_wishlist = true;
                                break;
                            }
                        }
                        
                        // --- Conditional Image Output ---
                        $image_html = '';
                        if (!empty($row['image_url']) && $row['image_url'] != 'NO_IMAGE') {
                            $image_html = "<img src=\"" . escape_html($row['image_url']) . "\" alt=\"" . escape_html($row['product_name']) . "\" loading=\"lazy\">";
                        } else {
                            // Fallback image placeholder
                            $image_html = "<div class=\"image-placeholder\"><i class=\"fas fa-image\"></i></div>";
                        }

                        // --- Output HTML Card ---
                        ?>
                        <div class="product-card" <?php echo $data_attributes; ?>>
                            <?php if (!empty($row['badge'])): ?>
                                <span class="best-seller"><?php echo escape_html($row['badge']); ?></span>
                            <?php endif; ?>
                            
                            <!-- Wishlist Button -->
                            <button class="wishlist-btn <?php echo $is_in_wishlist ? 'active' : ''; ?>" 
                                    data-product-id="<?php echo escape_html($row['id']); ?>"
                                    data-product-name="<?php echo escape_html($row['product_name']); ?>"
                                    data-product-price="<?php echo escape_html($row['price']); ?>">
                                <i class="<?php echo $is_in_wishlist ? 'fas' : 'far'; ?> fa-heart"></i>
                            </button>
                            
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
                                
                                <!-- Add to Cart Button -->
                                <form method="POST" class="add-to-cart-form" style="display: inline; width: 100%;">
                                    <input type="hidden" name="add_to_cart" value="1">
                                    <input type="hidden" name="product_id" value="<?php echo escape_html($row['id']); ?>">
                                    <input type="hidden" name="product_name" value="<?php echo escape_html($row['product_name']); ?>">
                                    <input type="hidden" name="product_price" value="<?php echo escape_html($row['price']); ?>">
                                    <button type="button" class="add-to-cart-btn" 
                                            data-product-id="<?php echo escape_html($row['id']); ?>" 
                                            data-product-name="<?php echo escape_html($row['product_name']); ?>" 
                                            data-product-price="<?php echo escape_html($row['price']); ?>">
                                        <i class="fas fa-shopping-cart"></i> Add to Cart
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-products">
                        <i class="fas fa-search fa-3x"></i>
                        <h3>No products found</h3>
                        <p>
                            <?php if (!empty($search_term)): ?>
                                No products found for "<?php echo escape_html($search_term); ?>". Try adjusting your search terms.
                            <?php else: ?>
                                No products available at the moment. Please check back later.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
    
    <script src="Home.js"></script>
    <script>
        // Add to Cart functionality
        document.addEventListener('DOMContentLoaded', function() {
            const addToCartButtons = document.querySelectorAll('.add-to-cart-btn');
            const cartCountElement = document.querySelector('.cart-count');
            const wishlistButtons = document.querySelectorAll('.wishlist-btn');
            const wishlistCountElement = document.querySelector('.wishlist-count');
            
            // Add to Cart functionality
            addToCartButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const productId = this.getAttribute('data-product-id');
                    const productName = this.getAttribute('data-product-name');
                    const productPrice = this.getAttribute('data-product-price');
                    
                    // Add to cart using AJAX
                    addToCart(productId, productName, productPrice);
                });
            });
            
            // Wishlist functionality
            wishlistButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const productId = this.getAttribute('data-product-id');
                    const productName = this.getAttribute('data-product-name');
                    const productPrice = this.getAttribute('data-product-price');
                    const isActive = this.classList.contains('active');
                    
                    // Toggle wishlist using AJAX
                    toggleWishlist(productId, productName, productPrice, this);
                });
            });
            
            function addToCart(productId, productName, productPrice) {
                const formData = new FormData();
                formData.append('add_to_cart', '1');
                formData.append('product_id', productId);
                formData.append('product_name', productName);
                formData.append('product_price', productPrice);
                formData.append('ajax', 'true');

                fetch('<?php echo $_SERVER['PHP_SELF']; ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update cart count
                        if (cartCountElement) {
                            cartCountElement.textContent = data.cart_count;
                        }
                        
                        // Show success notification
                        showFeedback(productName + ' added to cart!', 'success');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showFeedback('Error adding to cart', 'error');
                });
            }
            
            function toggleWishlist(productId, productName, productPrice, button) {
                const formData = new FormData();
                formData.append('add_to_wishlist', '1');
                formData.append('product_id', productId);
                formData.append('product_name', productName);
                formData.append('product_price', productPrice);
                formData.append('ajax', 'true');

                fetch('<?php echo $_SERVER['PHP_SELF']; ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update wishlist count
                        if (wishlistCountElement) {
                            wishlistCountElement.textContent = data.wishlist_count;
                        }
                        
                        // Toggle button state
                        if (data.message.includes('already')) {
                            button.classList.remove('active');
                            button.querySelector('i').className = 'far fa-heart';
                            showFeedback('Product removed from wishlist', 'warning');
                        } else {
                            button.classList.add('active');
                            button.querySelector('i').className = 'fas fa-heart';
                            showFeedback(productName + ' added to wishlist!', 'success');
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showFeedback('Error updating wishlist', 'error');
                });
            }
            
            function showFeedback(message, type = 'success') {
                // Create feedback element
                const feedback = document.createElement('div');
                feedback.className = `feedback-notification feedback-${type}`;
                feedback.innerHTML = `
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'exclamation-circle'}"></i>
                    <span>${message}</span>
                `;
                
                document.body.appendChild(feedback);
                
                // Remove feedback after 3 seconds
                setTimeout(() => {
                    feedback.style.animation = 'slideOut 0.3s ease-in';
                    setTimeout(() => {
                        if (feedback.parentNode) {
                            feedback.parentNode.removeChild(feedback);
                        }
                    }, 300);
                }, 3000);
            }
            
            // Search functionality - form submission on Enter
            const searchInput = document.querySelector('.search-input');
            const searchForm = document.querySelector('.search-form');

            if (searchInput && searchForm) {
                searchInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        const searchTerm = this.value.trim();
                        if (searchTerm) {
                            searchForm.submit();
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>
<?php
// laptop.php - Voltra Laptop Products Page
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header('Location: login.php');
    exit;
}

// Database configuration for XAMPP
$host = 'localhost';
$dbname = 'voltra_db';
$username = 'root';  // Default XAMPP username
$password = '';      // Default XAMPP password (empty)

// Initialize cart and wishlist if not set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

// Initialize variables
$products = [];
$total_products = 0;
$error_message = '';

try {
    // Create PDO connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check if products table exists
    $table_check = $pdo->query("SHOW TABLES LIKE 'products'")->rowCount();
    
    if ($table_check > 0) {
        // Fetch laptop products using your exact table structure
        $stmt = $pdo->prepare("
            SELECT 
                id,
                brand,
                product_group,
                product_name,
                price,
                image_url,
                rating_stars,
                rating_count,
                specs_tags,
                shipping_info,
                badge,
                processor,
                ram,
                storage,
                display,
                graphics
            FROM products 
            WHERE product_group = 'laptop' 
            ORDER BY rating_stars DESC, price ASC
        ");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total_products = count($products);
    } else {
        $error_message = "Products table not found in database.";
    }
    
} catch (PDOException $e) {
    $error_message = "Database connection failed: " . $e->getMessage();
}

// Handle AJAX requests for cart and wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    if (isset($_POST['add_to_cart'])) {
        $product_id = $_POST['product_id'];
        $product_name = $_POST['product_name'];
        $product_price = $_POST['product_price'];
        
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
            // Add new item to cart
            $_SESSION['cart'][] = [
                'id' => $product_id,
                'name' => $product_name,
                'price' => $product_price,
                'quantity' => 1
            ];
        }
        
        echo json_encode([
            'success' => true,
            'cart_count' => array_sum(array_column($_SESSION['cart'], 'quantity')),
            'message' => 'Product added to cart'
        ]);
        exit;
    }
    
    if (isset($_POST['add_to_wishlist'])) {
        $product_id = $_POST['product_id'];
        $product_name = $_POST['product_name'];
        $product_price = $_POST['product_price'];
        
        // Check if already in wishlist
        $found = false;
        foreach ($_SESSION['wishlist'] as $key => $item) {
            if ($item['id'] == $product_id) {
                // Remove from wishlist
                unset($_SESSION['wishlist'][$key]);
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            // Add to wishlist
            $_SESSION['wishlist'][] = [
                'id' => $product_id,
                'name' => $product_name,
                'price' => $product_price
            ];
        }
        
        echo json_encode([
            'success' => true,
            'wishlist_count' => count($_SESSION['wishlist']),
            'message' => $found ? 'Product removed from wishlist' : 'Product added to wishlist'
        ]);
        exit;
    }
}

// Helper functions
function escape_html($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

function format_price($price) {
    return '$' . number_format(floatval($price), 2);
}

function get_rating_stars($rating) {
    $rating = floatval($rating);
    $stars = '';
    $full_stars = floor($rating);
    $has_half_star = ($rating - $full_stars) >= 0.5;
    
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= $full_stars) {
            $stars .= '<i class="fas fa-star"></i>';
        } elseif ($has_half_star && $i == $full_stars + 1) {
            $stars .= '<i class="fas fa-star-half-alt"></i>';
        } else {
            $stars .= '<i class="far fa-star"></i>';
        }
    }
    
    return $stars;
}

// Get unique values for laptop-specific filters
$brands = [];
$processors = [];
$rams = [];
$storages = [];
$displays = [];
$graphics = [];

foreach ($products as $product) {
    if (!empty($product['brand'])) $brands[$product['brand']] = true;
    if (!empty($product['processor'])) $processors[$product['processor']] = true;
    if (!empty($product['ram'])) $rams[$product['ram']] = true;
    if (!empty($product['storage'])) $storages[$product['storage']] = true;
    if (!empty($product['display'])) $displays[$product['display']] = true;
    if (!empty($product['graphics'])) $graphics[$product['graphics']] = true;
}

ksort($brands);
ksort($processors);
ksort($rams);
ksort($storages);
ksort($displays);
ksort($graphics);

// Get user info for display
$user_id = $_SESSION['user_id'] ?? null;
$user_email = $_SESSION['user_email'] ?? 'User';
$logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'];
$cart_count = array_sum(array_column($_SESSION['cart'], 'quantity'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voltra - Laptops</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #0f172a;
            color: #f1f5f9;
            line-height: 1.6;
        }

        .header {
            background-color: #1e293b;
            padding: 1rem 0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: #3b82f6;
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
            border: 1px solid #475569;
            border-radius: 8px;
            font-size: 0.9rem;
            background: #334155;
            color: #f1f5f9;
            outline: none;
        }

        .search-input:focus {
            border-color: #3b82f6;
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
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
            color: #f1f5f9;
            text-decoration: none;
            font-size: 0.9rem;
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

        .container {
            display: flex;
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 20px;
            gap: 2rem;
        }

        .sidebar {
            flex: 0 0 300px;
            background-color: #1e293b;
            border-radius: 12px;
            padding: 1.5rem;
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .sidebar h2 {
            color: #f1f5f9;
            margin-bottom: 1rem;
        }

        .selected-filters-display {
            margin-bottom: 1.5rem;
        }

        .clear-all {
            background: #ef4444;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: background 0.2s;
        }

        .clear-all:hover {
            background: #dc2626;
        }

        .filter-group {
            margin-bottom: 1.5rem;
            border: 1px solid #334155;
            border-radius: 8px;
            overflow: hidden;
        }

        .filter-title {
            background-color: #334155;
            padding: 1rem;
            margin: 0;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 1rem;
            font-weight: 600;
            transition: background-color 0.2s;
        }

        .filter-title:hover {
            background-color: #475569;
        }

        .filter-content {
            padding: 1rem;
            background-color: #1e293b;
        }

        .price-inputs-container {
            display: flex;
            gap: 0.75rem;
        }

        .price-input-wrapper {
            flex: 1;
        }

        .price-input-wrapper label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            font-size: 0.9rem;
            color: #f1f5f9;
        }

        .price-text-input {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #475569;
            border-radius: 4px;
            background-color: #0f172a;
            color: #f1f5f9;
            font-size: 0.9rem;
        }

        .price-text-input:focus {
            outline: none;
            border-color: #3b82f6;
        }

        .filter-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
            font-size: 0.9rem;
            cursor: pointer;
            padding: 4px 0;
            transition: color 0.2s;
            color: #f1f5f9;
        }

        .filter-group label:hover {
            color: #3b82f6;
        }

        .filter-group input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #3b82f6;
        }

        .product-grid {
            flex: 1;
        }

        .product-grid-header {
            margin-bottom: 2rem;
        }

        .product-grid-header h2 {
            color: #f1f5f9;
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .product-grid-header p {
            color: #94a3b8;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .products-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .product-card {
            background-color: #1e293b;
            border-radius: 12px;
            padding: 1.25rem;
            transition: all 0.3s ease;
            border: 1px solid #334155;
            position: relative;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }

        .best-seller {
            position: absolute;
            top: 10px;
            left: 10px;
            background: #f59e0b;
            color: white;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 4px 8px;
            border-radius: 4px;
            z-index: 2;
        }

        .wishlist-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #334155;
            border: 1px solid #475569;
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
            background: #475569;
            border-color: #64748b;
            transform: scale(1.1);
        }

        .wishlist-btn.active {
            background: #ef4444;
            border-color: #ef4444;
        }

        .wishlist-btn i {
            font-size: 16px;
            color: #cbd5e1;
            transition: all 0.2s ease;
        }

        .wishlist-btn:hover i {
            color: #f1f5f9;
        }

        .wishlist-btn.active i {
            color: white;
        }

        .product-card img {
            width: 100%;
            height: 200px;
            object-fit: contain;
            border-radius: 8px;
            margin-bottom: 1rem;
            background-color: #0f172a;
            padding: 1rem;
        }

        .image-placeholder {
            width: 100%;
            height: 200px;
            background: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #475569;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .product-details {
            padding: 0;
        }

        .specs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 8px;
        }

        .spec-tag {
            background: #1e40af;
            color: #dbeafe;
            font-size: 0.75rem;
            padding: 2px 6px;
            border-radius: 4px;
        }

        .laptop-specs {
            margin-bottom: 12px;
        }

        .laptop-spec {
            display: flex;
            justify-content: space-between;
            font-size: 0.85rem;
            margin-bottom: 4px;
            color: #cbd5e1;
        }

        .laptop-spec .label {
            font-weight: 500;
            color: #94a3b8;
        }

        .laptop-spec .value {
            color: #f1f5f9;
            font-weight: 600;
        }

        .brand {
            font-size: 0.85rem;
            color: #94a3b8;
            font-weight: 500;
            margin-bottom: 4px;
        }

        .product-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #f1f5f9;
            margin-bottom: 8px;
            line-height: 1.3;
        }

        .rating {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 8px;
            font-size: 0.85rem;
            color: #94a3b8;
        }

        .rating-stars {
            color: #f59e0b;
        }

        .price {
            font-size: 1.25rem;
            font-weight: 700;
            color: #3b82f6;
            margin-bottom: 6px;
        }

        .shipping {
            font-size: 0.85rem;
            color: #10b981;
            margin-bottom: 12px;
        }

        .add-to-cart-btn {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
        }

        .add-to-cart-btn:hover {
            background: #2563eb;
            transform: translateY(-1px);
        }

        .no-products {
            grid-column: 1 / -1;
            text-align: center;
            padding: 4rem 2rem;
            color: #94a3b8;
            background: #1e293b;
            border-radius: 12px;
            border: 2px dashed #334155;
        }

        .no-products i {
            color: #475569;
            margin-bottom: 1rem;
        }

        .no-products h3 {
            font-size: 1.25rem;
            color: #f1f5f9;
            margin-bottom: 0.5rem;
        }

        .feedback-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 18px;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            z-index: 1000;
            animation: slideIn 0.3s ease-out;
            max-width: 280px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .feedback-success {
            background: #065f46;
            color: #d1fae5;
            border-left: 4px solid #10b981;
        }

        .feedback-warning {
            background: #92400e;
            color: #fef3c7;
            border-left: 4px solid #f59e0b;
        }

        .feedback-error {
            background: #7f1d1d;
            color: #fee2e2;
            border-left: 4px solid #ef4444;
        }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }

        @media (max-width: 1024px) {
            .container {
                flex-direction: column;
            }
            
            .sidebar {
                position: static;
                width: 100%;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 1rem;
            }
            
            .search-container {
                margin: 0;
                width: 100%;
            }
            
            .product-grid-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .products-list {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">Voltra</a>
            
            <div class="search-container">
                <i class="fas fa-search search-icon"></i>
                <input 
                    type="text" 
                    class="search-input" 
                    placeholder="Search laptops, brands, features..."
                >
            </div>
            
            <div class="header-actions">
                <?php if ($logged_in): ?>
                    <div style="color: #f1f5f9;">
                        <i class="fas fa-user"></i>
                        Welcome, <?php echo escape_html($user_email); ?>
                    </div>
                    <a href="logout.php" class="header-action">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                <?php else: ?>
                    <a href="login.php" class="header-action">
                        <i class="fas fa-sign-in-alt"></i>
                        Login
                    </a>
                <?php endif; ?>
                
                <a href="wishlist.php" class="header-action">
                    <i class="fas fa-heart"></i>
                    Wishlist
                    <?php if (count($_SESSION['wishlist']) > 0): ?>
                        <span class="wishlist-count"><?php echo count($_SESSION['wishlist']); ?></span>
                    <?php endif; ?>
                </a>
                
                <a href="cart.php" class="header-action">
                    <i class="fas fa-shopping-cart"></i>
                    Cart
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </header>

    <main class="container">
        <aside class="sidebar">
            <h2>Laptop Filters</h2>
            <div class="selected-filters-display">
                <button class="clear-all">Clear All</button>
            </div>
            
            <!-- Price Filter -->
            <div class="filter-group">
                <h3 class="filter-title">Price</h3>
                <div class="filter-content">
                    <div class="price-inputs-container">
                        <div class="price-input-wrapper">
                            <label for="minPrice">Min Price ($)</label>
                            <input type="number" id="minPrice" class="price-text-input" min="0" max="5000" value="0" step="100">
                        </div>
                        <div class="price-input-wrapper">
                            <label for="maxPrice">Max Price ($)</label>
                            <input type="number" id="maxPrice" class="price-text-input" min="0" max="5000" value="5000" step="100">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Brand Filter -->
            <?php if (!empty($brands)): ?>
            <div class="filter-group">
                <h3 class="filter-title">Brand</h3>
                <div class="filter-content">
                    <?php foreach ($brands as $brand => $value): ?>
                        <label><input type="checkbox" data-filter-type="brand" value="<?php echo escape_html($brand); ?>"> <?php echo escape_html($brand); ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Processor Filter -->
            <?php if (!empty($processors)): ?>
            <div class="filter-group">
                <h3 class="filter-title">Processor</h3>
                <div class="filter-content">
                    <?php foreach ($processors as $processor => $value): ?>
                        <label><input type="checkbox" data-filter-type="processor" value="<?php echo escape_html($processor); ?>"> <?php echo escape_html($processor); ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- RAM Filter -->
            <?php if (!empty($rams)): ?>
            <div class="filter-group">
                <h3 class="filter-title">RAM</h3>
                <div class="filter-content">
                    <?php foreach ($rams as $ram => $value): ?>
                        <label><input type="checkbox" data-filter-type="ram" value="<?php echo escape_html($ram); ?>"> <?php echo escape_html($ram); ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Storage Filter -->
            <?php if (!empty($storages)): ?>
            <div class="filter-group">
                <h3 class="filter-title">Storage</h3>
                <div class="filter-content">
                    <?php foreach ($storages as $storage => $value): ?>
                        <label><input type="checkbox" data-filter-type="storage" value="<?php echo escape_html($storage); ?>"> <?php echo escape_html($storage); ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Display Filter -->
            <?php if (!empty($displays)): ?>
            <div class="filter-group">
                <h3 class="filter-title">Display</h3>
                <div class="filter-content">
                    <?php foreach ($displays as $display => $value): ?>
                        <label><input type="checkbox" data-filter-type="display" value="<?php echo escape_html($display); ?>"> <?php echo escape_html($display); ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Graphics Filter -->
            <?php if (!empty($graphics)): ?>
            <div class="filter-group">
                <h3 class="filter-title">Graphics</h3>
                <div class="filter-content">
                    <?php foreach ($graphics as $graphic => $value): ?>
                        <label><input type="checkbox" data-filter-type="graphics" value="<?php echo escape_html($graphic); ?>"> <?php echo escape_html($graphic); ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </aside>

        <section class="product-grid">
            <div class="product-grid-header">
                <h2 id="product-count-display">Laptops (<?php echo $total_products; ?> products)</h2>
                <p>Premium Laptops & Gaming Notebooks <i class="fas fa-laptop"></i></p>
            </div>

            <div class="products-list" id="products-container">
                <?php if (!empty($error_message)): ?>
                    <div class="no-products">
                        <i class="fas fa-exclamation-triangle fa-3x"></i>
                        <h3>Database Error</h3>
                        <p><?php echo escape_html($error_message); ?></p>
                        <p style="margin-top: 1rem; font-size: 0.9rem;">
                            Please check your XAMPP MySQL configuration and ensure the voltra_db database exists.
                        </p>
                    </div>
                <?php elseif ($total_products > 0): ?>
                    <?php foreach ($products as $product): ?>
                        <?php
                        // Prepare data attributes for filtering
                        $data_attributes = sprintf(
                            'data-processor="%s" data-ram="%s" data-storage="%s" data-display="%s" data-graphics="%s" data-price="%s" data-brand="%s"',
                            escape_html($product['processor']),
                            escape_html($product['ram']),
                            escape_html($product['storage']),
                            escape_html($product['display']),
                            escape_html($product['graphics']),
                            escape_html($product['price']),
                            escape_html($product['brand'])
                        );
                        
                        // Check if product is in wishlist
                        $is_in_wishlist = false;
                        foreach ($_SESSION['wishlist'] as $wishlist_item) {
                            if ($wishlist_item['id'] == $product['id']) {
                                $is_in_wishlist = true;
                                break;
                            }
                        }
                        ?>
                        <div class="product-card" <?php echo $data_attributes; ?>>
                            <?php if (!empty($product['badge']) && $product['badge'] !== 'none'): ?>
                                <span class="best-seller"><?php echo escape_html($product['badge']); ?></span>
                            <?php endif; ?>
                            
                            <button class="wishlist-btn <?php echo $is_in_wishlist ? 'active' : ''; ?>" 
                                    data-product-id="<?php echo escape_html($product['id']); ?>"
                                    data-product-name="<?php echo escape_html($product['product_name']); ?>"
                                    data-product-price="<?php echo escape_html($product['price']); ?>">
                                <i class="<?php echo $is_in_wishlist ? 'fas' : 'far'; ?> fa-heart"></i>
                            </button>
                            
                            <?php if (!empty($product['image_url']) && $product['image_url'] !== 'NO_IMAGE'): ?>
                                <img src="<?php echo escape_html($product['image_url']); ?>" alt="<?php echo escape_html($product['product_name']); ?>" loading="lazy">
                            <?php else: ?>
                                <div class="image-placeholder">
                                    <i class="fas fa-laptop fa-2x"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="product-details">
                                <?php if (!empty($product['specs_tags'])): ?>
                                    <div class="specs">
                                        <?php
                                        $specs = explode('|', $product['specs_tags']);
                                        foreach ($specs as $spec):
                                            if (trim($spec) && trim($spec) !== 'n/a'):
                                        ?>
                                            <span class="spec-tag"><?php echo escape_html(trim($spec)); ?></span>
                                        <?php 
                                            endif;
                                        endforeach; 
                                        ?>
                                    </div>
                                <?php endif; ?>
                                
                                <p class="brand"><?php echo escape_html($product['brand']); ?></p>
                                <h3 class="product-name"><?php echo escape_html($product['product_name']); ?></h3>
                                
                                <div class="laptop-specs">
                                    <?php if (!empty($product['processor'])): ?>
                                        <div class="laptop-spec">
                                            <span class="label">Processor:</span>
                                            <span class="value"><?php echo escape_html($product['processor']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($product['ram'])): ?>
                                        <div class="laptop-spec">
                                            <span class="label">RAM:</span>
                                            <span class="value"><?php echo escape_html($product['ram']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($product['storage'])): ?>
                                        <div class="laptop-spec">
                                            <span class="label">Storage:</span>
                                            <span class="value"><?php echo escape_html($product['storage']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($product['display'])): ?>
                                        <div class="laptop-spec">
                                            <span class="label">Display:</span>
                                            <span class="value"><?php echo escape_html($product['display']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($product['graphics'])): ?>
                                        <div class="laptop-spec">
                                            <span class="label">Graphics:</span>
                                            <span class="value"><?php echo escape_html($product['graphics']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="rating">
                                    <span class="rating-stars"><?php echo get_rating_stars($product['rating_stars']); ?></span> 
                                    (<?php echo intval($product['rating_count']); ?>)
                                </div>
                                <p class="price"><?php echo format_price($product['price']); ?></p>
                                <p class="shipping"><?php echo escape_html($product['shipping_info']); ?></p>
                                
                                <button class="add-to-cart-btn" 
                                        data-product-id="<?php echo escape_html($product['id']); ?>" 
                                        data-product-name="<?php echo escape_html($product['product_name']); ?>" 
                                        data-product-price="<?php echo escape_html($product['price']); ?>">
                                    <i class="fas fa-shopping-cart"></i> Add to Cart
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-products">
                        <i class="fas fa-laptop fa-3x"></i>
                        <h3>No Laptops Found</h3>
                        <p>We couldn't find any laptop products in the database.</p>
                        <p style="margin-top: 1rem; font-size: 0.9rem;">
                            Check if your products table has items with 'laptop' as product_group.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Cart and wishlist functionality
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
                    
                    addToCart(productId, productName, productPrice);
                });
            });
            
            // Wishlist functionality
            wishlistButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const productId = this.getAttribute('data-product-id');
                    const productName = this.getAttribute('data-product-name');
                    const productPrice = this.getAttribute('data-product-price');
                    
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

                fetch('laptop.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (cartCountElement) {
                            cartCountElement.textContent = data.cart_count;
                        } else {
                            // Create cart count element if it doesn't exist
                            const cartLink = document.querySelector('a[href="cart.php"]');
                            if (cartLink && data.cart_count > 0) {
                                const countSpan = document.createElement('span');
                                countSpan.className = 'cart-count';
                                countSpan.textContent = data.cart_count;
                                cartLink.appendChild(countSpan);
                            }
                        }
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

                fetch('laptop.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (wishlistCountElement) {
                            wishlistCountElement.textContent = data.wishlist_count;
                        }
                        
                        if (data.message.includes('removed')) {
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

            // Filter functionality
            const filterCheckboxes = document.querySelectorAll('input[type="checkbox"]');
            const priceInputs = document.querySelectorAll('.price-text-input');
            const clearAllButton = document.querySelector('.clear-all');
            
            filterCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', applyFilters);
            });
            
            priceInputs.forEach(input => {
                input.addEventListener('input', applyFilters);
            });
            
            clearAllButton.addEventListener('click', function() {
                filterCheckboxes.forEach(checkbox => {
                    checkbox.checked = false;
                });
                document.getElementById('minPrice').value = 0;
                document.getElementById('maxPrice').value = 5000;
                applyFilters();
            });
            
            function applyFilters() {
                const products = document.querySelectorAll('.product-card');
                let visibleCount = 0;
                
                const selectedFilters = {
                    processor: getSelectedValues('processor'),
                    ram: getSelectedValues('ram'),
                    storage: getSelectedValues('storage'),
                    display: getSelectedValues('display'),
                    graphics: getSelectedValues('graphics'),
                    brand: getSelectedValues('brand')
                };
                
                const minPrice = parseFloat(document.getElementById('minPrice').value) || 0;
                const maxPrice = parseFloat(document.getElementById('maxPrice').value) || 5000;
                
                products.forEach(product => {
                    const productPrice = parseFloat(product.getAttribute('data-price'));
                    let shouldShow = true;
                    
                    if (productPrice < minPrice || productPrice > maxPrice) {
                        shouldShow = false;
                    }
                    
                    for (const filterType in selectedFilters) {
                        if (selectedFilters[filterType].length > 0) {
                            const productValue = product.getAttribute(`data-${filterType}`);
                            if (!selectedFilters[filterType].includes(productValue)) {
                                shouldShow = false;
                                break;
                            }
                        }
                    }
                    
                    if (shouldShow) {
                        product.style.display = 'block';
                        visibleCount++;
                    } else {
                        product.style.display = 'none';
                    }
                });
                
                document.getElementById('product-count-display').textContent = 
                    `Laptops (${visibleCount} products)`;
            }
            
            function getSelectedValues(filterType) {
                const checkboxes = document.querySelectorAll(`input[data-filter-type="${filterType}"]:checked`);
                return Array.from(checkboxes).map(cb => cb.value);
            }
            
            function showFeedback(message, type = 'success') {
                const feedback = document.createElement('div');
                feedback.className = `feedback-notification feedback-${type}`;
                feedback.innerHTML = `
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'exclamation-circle'}"></i>
                    <span>${message}</span>
                `;
                
                document.body.appendChild(feedback);
                
                setTimeout(() => {
                    feedback.style.animation = 'slideOut 0.3s ease-in';
                    setTimeout(() => {
                        if (feedback.parentNode) {
                            feedback.parentNode.removeChild(feedback);
                        }
                    }, 300);
                }, 3000);
            }
        });
    </script>
</body>
</html>
<?php
// Enable error reporting to see what's wrong
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simple database connection
$host = "localhost";
$user = "root";
$password = "";
$dbname = "voltra_db";

$conn = new mysqli($host, $user, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Start session
session_start();

// Check if user is logged in
$logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'];
$user_id = $_SESSION['user_id'] ?? null;

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
$cart_count = array_sum(array_column($_SESSION['cart'], 'quantity'));

// Handle search
$search_term = $_GET['search'] ?? '';
$products = [];
$total_products = 0;

try {
    if (!empty($search_term)) {
        $sql = "SELECT * FROM products WHERE product_name LIKE ? OR brand LIKE ?";
        $stmt = $conn->prepare($sql);
        $search_pattern = "%" . $search_term . "%";
        $stmt->bind_param("ss", $search_pattern, $search_pattern);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $sql = "SELECT * FROM products";
        $result = $conn->query($sql);
    }
    
    if ($result) {
        $products = $result->fetch_all(MYSQLI_ASSOC);
        $total_products = count($products);
    }
} catch (Exception $e) {
    $error_message = "Unable to load products.";
}

// Handle add to cart via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $product_name = $_POST['product_name'];
    $product_price = $_POST['product_price'];
    
    // Add to session cart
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
            'price' => $product_price,
            'quantity' => 1
        ];
    }
    
    if (isset($_POST['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'cart_count' => array_sum(array_column($_SESSION['cart'], 'quantity'))
        ]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voltra - Products</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Dark Theme Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #0f172a;
            color: #f1f5f9;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header */
        .header {
            background-color: #1e293b;
            padding: 1rem 0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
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
        
        .cart-count {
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
        
        /* Main Content */
        .product-listing {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
            padding: 2rem 0;
            min-height: 80vh;
        }
        
        .sidebar {
            background-color: #1e293b;
            border-radius: 12px;
            padding: 1.5rem;
            height: fit-content;
        }
        
        .sidebar h2 {
            color: #f1f5f9;
            margin-bottom: 1rem;
        }
        
        /* Filter Styles */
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
        
        .apply-filter-btn {
            width: 100%;
            background: #3b82f6;
            color: white;
            border: none;
            padding: 0.75rem;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 1rem;
            transition: background-color 0.2s;
        }
        
        .apply-filter-btn:hover {
            background: #2563eb;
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
        }
        
        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }
        
        .product-card.hidden {
            display: none;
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
        
        .product-name {
            color: #f1f5f9;
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .price {
            color: #3b82f6;
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .add-to-cart-btn {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: background-color 0.2s;
        }
        
        .add-to-cart-btn:hover {
            background: #2563eb;
        }
        
        .no-products {
            text-align: center;
            padding: 4rem 2rem;
            color: #94a3b8;
            grid-column: 1 / -1;
        }
        
        .no-products i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #475569;
        }
        
        .no-products-filtered {
            text-align: center;
            padding: 2rem;
            color: #94a3b8;
            grid-column: 1 / -1;
            background: #1e293b;
            border-radius: 8px;
            border: 2px dashed #334155;
        }
        
        @media (max-width: 1024px) {
            .product-listing {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <a href="index.php" class="logo">Voltra</a>
            
            <div class="search-container">
                <form method="GET" action="products.php" class="search-form">
                    <i class="fas fa-search search-icon"></i>
                    <input 
                        type="text" 
                        name="search"
                        class="search-input" 
                        placeholder="Search products..."
                        value="<?php echo htmlspecialchars($search_term); ?>"
                    >
                </form>
            </div>
            
            <div class="header-actions">
                <?php if ($logged_in): ?>
                    <div style="color: #f1f5f9;">
                        <i class="fas fa-user"></i>
                        Welcome, <?php echo htmlspecialchars($_SESSION['user_email'] ?? 'User'); ?>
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

    <main class="container product-listing">
        <aside class="sidebar">
            <h2>Filters</h2>
            
            <!-- Price Filter -->
            <div class="filter-group">
                <h3 class="filter-title">Price</h3>
                <div class="filter-content">
                    <div class="price-inputs-container">
                        <div class="price-input-wrapper">
                            <label for="minPrice">Min Price ($)</label>
                            <input type="number" id="minPrice" class="price-text-input" min="0" max="10000" value="0" step="10" placeholder="0">
                        </div>
                        
                        <div class="price-input-wrapper">
                            <label for="maxPrice">Max Price ($)</label>
                            <input type="number" id="maxPrice" class="price-text-input" min="0" max="10000" value="10000" step="10" placeholder="10000">
                        </div>
                    </div>
                    <button class="apply-filter-btn" id="applyPriceFilter">
                        Apply Filter
                    </button>
                </div>
            </div>
            
            <!-- Quick Categories -->
            <div class="filter-group">
                <h3 class="filter-title">Categories</h3>
                <div class="filter-content">
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <a href="keyboards.php" style="padding: 8px 16px; background: #334155; border-radius: 6px; color: #f1f5f9; text-decoration: none; font-size: 14px; transition: all 0.2s ease;">
                            <i class="fas fa-keyboard"></i> Keyboards
                        </a>
                        <a href="phone.php" style="padding: 8px 16px; background: #334155; border-radius: 6px; color: #f1f5f9; text-decoration: none; font-size: 14px; transition: all 0.2s ease;">
                            <i class="fas fa-mobile-alt"></i> Phones
                        </a>
                        <a href="products.php" style="padding: 8px 16px; background: #3b82f6; border-radius: 6px; color: white; text-decoration: none; font-size: 14px; transition: all 0.2s ease;">
                            <i class="fas fa-boxes"></i> All Products
                        </a>
                    </div>
                </div>
            </div>
        </aside>

        <section class="product-grid">
            <div class="product-grid-header">
                <h2 id="product-count-display">
                    <?php if (!empty($search_term)): ?>
                        Search Results for "<?php echo htmlspecialchars($search_term); ?>" (<span id="visible-count"><?php echo $total_products; ?></span> products found)
                    <?php else: ?>
                        All Products (<span id="visible-count"><?php echo $total_products; ?></span>)
                    <?php endif; ?>
                </h2>
            </div>

            <div class="products-list" id="products-container">
                <?php if (isset($error_message)): ?>
                    <div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #ef4444;">
                        <p><?php echo htmlspecialchars($error_message); ?></p>
                    </div>
                <?php elseif ($total_products > 0): ?>
                    <?php foreach ($products as $product): ?>
                        <div class="product-card" data-price="<?php echo htmlspecialchars($product['price']); ?>">
                            <?php if (!empty($product['image_url'])): ?>
                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                            <?php else: ?>
                                <div style="background: #0f172a; height: 200px; display: flex; align-items: center; justify-content: center; border-radius: 8px; margin-bottom: 1rem;">
                                    <i class="fas fa-image" style="font-size: 3rem; color: #475569;"></i>
                                </div>
                            <?php endif; ?>
                            
                            <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                            <p style="color: #94a3b8; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($product['brand']); ?></p>
                            <p class="price">$<?php echo number_format($product['price'], 2); ?></p>
                            
                            <form method="POST" class="add-to-cart-form">
                                <input type="hidden" name="add_to_cart" value="1">
                                <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['id']); ?>">
                                <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($product['product_name']); ?>">
                                <input type="hidden" name="product_price" value="<?php echo htmlspecialchars($product['price']); ?>">
                                <button type="button" class="add-to-cart-btn" 
                                        data-product-id="<?php echo htmlspecialchars($product['id']); ?>" 
                                        data-product-name="<?php echo htmlspecialchars($product['product_name']); ?>" 
                                        data-product-price="<?php echo htmlspecialchars($product['price']); ?>">
                                    <i class="fas fa-shopping-cart"></i> Add to Cart
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-products">
                        <i class="fas fa-search fa-3x"></i>
                        <h3>No products found</h3>
                        <p>
                            <?php if (!empty($search_term)): ?>
                                No products found for "<?php echo htmlspecialchars($search_term); ?>". Try adjusting your search terms.
                            <?php else: ?>
                                No products available at the moment. Please check back later.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const addToCartButtons = document.querySelectorAll('.add-to-cart-btn');
            const cartCountElement = document.querySelector('.cart-count');
            const applyPriceFilterBtn = document.getElementById('applyPriceFilter');
            const minPriceInput = document.getElementById('minPrice');
            const maxPriceInput = document.getElementById('maxPrice');
            const productCards = document.querySelectorAll('.product-card');
            const visibleCountElement = document.getElementById('visible-count');
            const productCountDisplay = document.getElementById('product-count-display');
            
            // Add to Cart functionality
            addToCartButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const productId = this.getAttribute('data-product-id');
                    const productName = this.getAttribute('data-product-name');
                    const productPrice = this.getAttribute('data-product-price');
                    
                    addToCart(productId, productName, productPrice);
                });
            });
            
            // Price Filter functionality
            applyPriceFilterBtn.addEventListener('click', function() {
                applyPriceFilter();
            });
            
            // Also apply filter when pressing Enter in price inputs
            minPriceInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') applyPriceFilter();
            });
            
            maxPriceInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') applyPriceFilter();
            });
            
            function addToCart(productId, productName, productPrice) {
                const formData = new FormData();
                formData.append('add_to_cart', '1');
                formData.append('product_id', productId);
                formData.append('product_name', productName);
                formData.append('product_price', productPrice);
                formData.append('ajax', 'true');

                fetch('products.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update cart count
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
                        
                        // Show success message
                        alert(productName + ' added to cart!');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error adding to cart');
                });
            }
            
            function applyPriceFilter() {
                const minPrice = parseFloat(minPriceInput.value) || 0;
                const maxPrice = parseFloat(maxPriceInput.value) || 10000;
                
                let visibleCount = 0;
                
                productCards.forEach(card => {
                    const price = parseFloat(card.getAttribute('data-price'));
                    
                    if (price >= minPrice && price <= maxPrice) {
                        card.classList.remove('hidden');
                        visibleCount++;
                    } else {
                        card.classList.add('hidden');
                    }
                });
                
                // Update visible count
                if (visibleCountElement) {
                    visibleCountElement.textContent = visibleCount;
                }
                
                // Show message if no products match the filter
                const productsContainer = document.getElementById('products-container');
                let noProductsMessage = productsContainer.querySelector('.no-products-filtered');
                
                if (visibleCount === 0) {
                    if (!noProductsMessage) {
                        noProductsMessage = document.createElement('div');
                        noProductsMessage.className = 'no-products-filtered';
                        noProductsMessage.innerHTML = `
                            <i class="fas fa-filter fa-2x"></i>
                            <h3>No products match your filter</h3>
                            <p>Try adjusting the price range</p>
                        `;
                        productsContainer.appendChild(noProductsMessage);
                    }
                } else if (noProductsMessage) {
                    noProductsMessage.remove();
                }
            }
            
            // Search functionality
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
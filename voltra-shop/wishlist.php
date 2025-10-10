<?php
// Include the database connection file
require_once "db_connect.php";

// Initialize session
session_start();

// Initialize wishlist if not set
if (!isset($_SESSION['wishlist'])) {
    $_SESSION['wishlist'] = [];
}

// Handle wishlist actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = $_POST['product_id'] ?? 0;
    
    switch ($action) {
        case 'add_to_cart':
            // Move item from wishlist to cart
            foreach ($_SESSION['wishlist'] as $key => $item) {
                if ($item['id'] == $product_id) {
                    // Add to cart
                    if (!isset($_SESSION['cart'])) {
                        $_SESSION['cart'] = [];
                    }
                    
                    // Check if item already exists in cart
                    $exists_in_cart = false;
                    foreach ($_SESSION['cart'] as &$cart_item) {
                        if ($cart_item['id'] == $product_id) {
                            $cart_item['quantity'] += 1;
                            $exists_in_cart = true;
                            break;
                        }
                    }
                    
                    if (!$exists_in_cart) {
                        $item['quantity'] = 1;
                        $_SESSION['cart'][] = $item;
                    }
                    
                    // Remove from wishlist
                    unset($_SESSION['wishlist'][$key]);
                    $_SESSION['wishlist'] = array_values($_SESSION['wishlist']); // Reindex array
                    
                    $_SESSION['wishlist_success'] = "Item moved to cart successfully!";
                    break;
                }
            }
            break;
            
        case 'remove':
            // Remove item from wishlist
            $_SESSION['wishlist'] = array_filter($_SESSION['wishlist'], function($item) use ($product_id) {
                return $item['id'] != $product_id;
            });
            $_SESSION['wishlist_success'] = "Item removed from wishlist!";
            break;
            
        case 'clear':
            // Clear entire wishlist
            $_SESSION['wishlist'] = [];
            $_SESSION['wishlist_success'] = "Wishlist cleared!";
            break;
            
        case 'move_all_to_cart':
            // Move all items from wishlist to cart
            if (!empty($_SESSION['wishlist'])) {
                if (!isset($_SESSION['cart'])) {
                    $_SESSION['cart'] = [];
                }
                
                foreach ($_SESSION['wishlist'] as $wishlist_item) {
                    // Check if item already exists in cart
                    $exists_in_cart = false;
                    foreach ($_SESSION['cart'] as &$cart_item) {
                        if ($cart_item['id'] == $wishlist_item['id']) {
                            $cart_item['quantity'] += 1;
                            $exists_in_cart = true;
                            break;
                        }
                    }
                    
                    if (!$exists_in_cart) {
                        $wishlist_item['quantity'] = 1;
                        $_SESSION['cart'][] = $wishlist_item;
                    }
                }
                
                $_SESSION['wishlist'] = [];
                $_SESSION['wishlist_success'] = "All items moved to cart successfully!";
            }
            break;
    }
    
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Calculate wishlist count for header
$wishlist_count = count($_SESSION['wishlist']);
$cart_count = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;

// Check for success messages
$wishlist_success = $_SESSION['wishlist_success'] ?? null;
unset($_SESSION['wishlist_success']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voltra - My Wishlist</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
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

        /* Wishlist Page Styles */
        .wishlist-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .wishlist-header {
            text-align: center;
            margin-bottom: 2rem;
            padding: 2rem 0;
        }

        .wishlist-header h1 {
            font-size: 2.5rem;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .wishlist-header p {
            color: #6b7280;
            font-size: 1.1rem;
        }

        .wishlist-items {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        /* Product Item Styles */
        .wishlist-item {
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            gap: 1.5rem;
            padding: 1.5rem 0;
            border-bottom: 1px solid #e5e7eb;
            transition: all 0.3s ease;
        }

        .wishlist-item:hover {
            background: #f9fafb;
            border-radius: 8px;
            padding: 1.5rem;
            margin: 0 -1rem;
        }

        .wishlist-item:last-child {
            border-bottom: none;
        }

        .product-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            transition: transform 0.3s ease;
        }

        .product-image:hover {
            transform: scale(1.05);
        }

        .product-details {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .product-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: #1f2937;
        }

        .product-price {
            font-size: 1.3rem;
            font-weight: bold;
            color: #2563eb;
        }

        .product-description {
            color: #6b7280;
            font-size: 0.9rem;
            line-height: 1.4;
        }

        .product-actions {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            min-width: 150px;
        }

        .action-btn {
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .add-to-cart-btn {
            background: #2563eb;
            color: white;
        }

        .add-to-cart-btn:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }

        .remove-btn {
            background: #ef4444;
            color: white;
        }

        .remove-btn:hover {
            background: #dc2626;
            transform: translateY(-1px);
        }

        /* Bulk Actions */
        .bulk-actions {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .bulk-btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 500;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .move-all-btn {
            background: #10b981;
            color: white;
        }

        .move-all-btn:hover {
            background: #059669;
            transform: translateY(-1px);
        }

        .clear-all-btn {
            background: #6b7280;
            color: white;
        }

        .clear-all-btn:hover {
            background: #4b5563;
            transform: translateY(-1px);
        }

        /* Empty State */
        .wishlist-empty {
            text-align: center;
            padding: 4rem 2rem;
            color: #6b7280;
        }

        .wishlist-empty i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1.5rem;
        }

        .wishlist-empty h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: #374151;
        }

        .wishlist-empty p {
            margin-bottom: 2rem;
            font-size: 1.1rem;
        }

        .continue-shopping {
            display: inline-block;
            background: #2563eb;
            color: white;
            padding: 12px 24px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            transition: background 0.2s ease;
        }

        .continue-shopping:hover {
            background: #1d4ed8;
            color: white;
        }

        /* Success Message */
        .wishlist-success {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            text-align: center;
            border-left: 4px solid #10b981;
        }

        .wishlist-success h3 {
            color: #065f46;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .wishlist-item {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 1rem;
            }

            .product-actions {
                flex-direction: row;
                justify-content: center;
            }

            .bulk-actions {
                flex-direction: column;
            }

            .bulk-btn {
                width: 100%;
                justify-content: center;
            }

            .wishlist-header h1 {
                font-size: 2rem;
            }

            .wishlist-item:hover {
                margin: 0;
            }
        }

        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .wishlist-item {
            animation: fadeIn 0.3s ease;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <a href="logedInPage.html" class="logo">Voltra</a>
            <div class="header-actions">
                <a href="logedInPage.html" class="header-action">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
                <a href="products.php" class="header-action">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Products</span>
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

    <!-- Wishlist Page Content -->
    <div class="wishlist-container">
        <div class="wishlist-header">
            <h1>My Wishlist</h1>
            <p>Save your favorite items for later</p>
        </div>

        <!-- Success Message -->
        <?php if ($wishlist_success): ?>
            <div class="wishlist-success">
                <h3><i class="fas fa-check-circle"></i> Success!</h3>
                <p><?php echo htmlspecialchars($wishlist_success); ?></p>
            </div>
        <?php endif; ?>

        <!-- Bulk Actions -->
        <?php if (!empty($_SESSION['wishlist'])): ?>
            <div class="bulk-actions">
                <form method="POST">
                    <input type="hidden" name="action" value="move_all_to_cart">
                    <button type="submit" class="bulk-btn move-all-btn">
                        <i class="fas fa-shopping-cart"></i>
                        Move All to Cart
                    </button>
                </form>
                <form method="POST">
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="bulk-btn clear-all-btn" onclick="return confirm('Are you sure you want to clear your entire wishlist?')">
                        <i class="fas fa-trash"></i>
                        Clear Wishlist
                    </button>
                </form>
            </div>
        <?php endif; ?>

        <!-- Wishlist Items -->
        <div class="wishlist-items">
            <?php if (empty($_SESSION['wishlist'])): ?>
                <div class="wishlist-empty">
                    <i class="fas fa-heart"></i>
                    <h3>Your wishlist is empty</h3>
                    <p>Start adding your favorite products to your wishlist</p>
                    <a href="products.php" class="continue-shopping">
                        <i class="fas fa-shopping-bag"></i>
                        Browse Products
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($_SESSION['wishlist'] as $item): ?>
                <div class="wishlist-item">
                    <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                         alt="<?php echo htmlspecialchars($item['name']); ?>" 
                         class="product-image">
                    <div class="product-details">
                        <div class="product-name"><?php echo htmlspecialchars($item['name']); ?></div>
                        <div class="product-price">$<?php echo number_format($item['price'], 2); ?></div>
                        <?php if (!empty($item['description'])): ?>
                            <div class="product-description"><?php echo htmlspecialchars($item['description']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="product-actions">
                        <form method="POST">
                            <input type="hidden" name="action" value="add_to_cart">
                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                            <button type="submit" class="action-btn add-to-cart-btn">
                                <i class="fas fa-cart-plus"></i>
                                Add to Cart
                            </button>
                        </form>
                        <form method="POST">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                            <button type="submit" class="action-btn remove-btn">
                                <i class="fas fa-trash"></i>
                                Remove
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Add some interactive animations
        document.addEventListener('DOMContentLoaded', function() {
            const wishlistItems = document.querySelectorAll('.wishlist-item');
            
            wishlistItems.forEach((item, index) => {
                // Stagger animation
                item.style.animationDelay = `${index * 0.1}s`;
            });

            // Add confirmation for remove actions
            const removeButtons = document.querySelectorAll('.action-btn.remove-btn');
            removeButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to remove this item from your wishlist?')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>
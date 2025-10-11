<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database connection file
require_once "db_connect.php";

// Start session
session_start();

// Check if user is logged in
$user_id = $_SESSION['user_id'] ?? null;
$logged_in = $_SESSION['logged_in'] ?? false;

// For now, use session cart for both guests and logged-in users
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart_items = $_SESSION['cart'];

// Fetch product images from database for cart items
if (!empty($cart_items)) {
    $product_ids = array_column($cart_items, 'id');
    $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
    
    $stmt = $conn->prepare("SELECT id, image_url FROM products WHERE id IN ($placeholders)");
    $stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $product_images = [];
    while ($row = $result->fetch_assoc()) {
        $product_images[$row['id']] = $row['image_url'];
    }
    $stmt->close();
    
    // Add images to cart items
    foreach ($cart_items as &$item) {
        $item['image'] = $product_images[$item['id']] ?? '';
    }
}

// Calculate cart totals
$cart_count = array_sum(array_column($cart_items, 'quantity'));
$cart_total = array_sum(array_map(function($item) {
    return $item['price'] * $item['quantity'];
}, $cart_items));

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = $_POST['product_id'] ?? 0;
    
    switch ($action) {
        case 'update':
            $quantity = $_POST['quantity'] ?? 1;
            
            foreach ($_SESSION['cart'] as &$item) {
                if ($item['id'] == $product_id) {
                    if ($quantity <= 0) {
                        // Remove item
                        $_SESSION['cart'] = array_filter($_SESSION['cart'], function($item) use ($product_id) {
                            return $item['id'] != $product_id;
                        });
                    } else {
                        // Update quantity
                        $item['quantity'] = $quantity;
                    }
                    break;
                }
            }
            break;
            
        case 'remove':
            $_SESSION['cart'] = array_filter($_SESSION['cart'], function($item) use ($product_id) {
                return $item['id'] != $product_id;
            });
            break;
            
        case 'clear':
            $_SESSION['cart'] = [];
            break;
            
        case 'checkout':
            // Check if user is logged in
            if (!$logged_in || !$user_id) {
                $_SESSION['checkout_redirect'] = true;
                $_SESSION['cart_items'] = $cart_items; // Save cart for after login
                header('Location: login.php?redirect=checkout');
                exit;
            }
            
            // Proceed with checkout for logged-in users
            if (!empty($cart_items)) {
                try {
                    // Check database connection
                    if (!$conn) {
                        throw new Exception("Database connection failed");
                    }
                    
                    // Start transaction
                    $conn->begin_transaction();
                    
                    // Check if orders table has user_id column, if not add it
                    $checkColumnSQL = "SHOW COLUMNS FROM orders LIKE 'user_id'";
                    $columnExists = $conn->query($checkColumnSQL)->num_rows > 0;
                    
                    if (!$columnExists) {
                        $alterTableSQL = "ALTER TABLE orders ADD COLUMN user_id INT NOT NULL AFTER id";
                        if (!$conn->query($alterTableSQL)) {
                            throw new Exception("Failed to add user_id column to orders table");
                        }
                    }
                    
                    // Check if order_items table exists, create if not
                    $checkItemsTableSQL = "SHOW TABLES LIKE 'order_items'";
                    $itemsTableExists = $conn->query($checkItemsTableSQL)->num_rows > 0;
                    
                    if (!$itemsTableExists) {
                        $createItemsTableSQL = "
                        CREATE TABLE order_items (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            order_id INT,
                            product_id INT,
                            product_name VARCHAR(255) NOT NULL,
                            quantity INT NOT NULL,
                            unit_price DECIMAL(10,2) NOT NULL
                        )";
                        
                        if (!$conn->query($createItemsTableSQL)) {
                            throw new Exception("Failed to create order_items table");
                        }
                    }
                    
                    // Generate unique order number
                    $order_number = 'ORD-' . date('Ymd-His') . '-' . rand(1000, 9999);
                    $total_amount = array_sum(array_map(function($item) {
                        return $item['price'] * $item['quantity'];
                    }, $cart_items));
                    
                    // Get real user info from database
                    $user_stmt = $conn->prepare("SELECT email, name FROM users WHERE id = ?");
                    $user_stmt->bind_param("i", $user_id);
                    $user_stmt->execute();
                    $user_result = $user_stmt->get_result();
                    
                    if ($user_row = $user_result->fetch_assoc()) {
                        $customer_email = $user_row['email'];
                        $customer_name = $user_row['name'] ?? explode('@', $customer_email)[0];
                    } else {
                        throw new Exception("User not found");
                    }
                    $user_stmt->close();
                    
                    // Insert order with real user data
                    $orderSQL = "INSERT INTO orders (user_id, order_number, customer_name, customer_email, total_amount) VALUES (?, ?, ?, ?, ?)";
                    $orderStmt = $conn->prepare($orderSQL);
                    if (!$orderStmt) {
                        throw new Exception("Failed to prepare order statement");
                    }
                    
                    $orderStmt->bind_param("isssd", $user_id, $order_number, $customer_name, $customer_email, $total_amount);
                    if (!$orderStmt->execute()) {
                        throw new Exception("Failed to execute order insertion");
                    }
                    $order_id = $conn->insert_id;
                    
                    // Insert order items
                    $itemSQL = "INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price) VALUES (?, ?, ?, ?, ?)";
                    $itemStmt = $conn->prepare($itemSQL);
                    if (!$itemStmt) {
                        throw new Exception("Failed to prepare items statement");
                    }
                    
                    foreach ($cart_items as $item) {
                        $itemStmt->bind_param("iisid", $order_id, $item['id'], $item['name'], $item['quantity'], $item['price']);
                        if (!$itemStmt->execute()) {
                            throw new Exception("Failed to execute item insertion");
                        }
                    }
                    
                    // Commit transaction
                    $conn->commit();
                    
                    // Clear cart after successful order
                    $_SESSION['cart'] = [];
                    
                    // Set success message
                    $_SESSION['order_success'] = [
                        'order_number' => $order_number,
                        'total_amount' => $total_amount,
                        'customer_email' => $customer_email
                    ];
                    
                } catch (Exception $e) {
                    // Rollback transaction on error
                    if ($conn) {
                        $conn->rollback();
                    }
                    $_SESSION['order_error'] = "Failed to process order. Please try again. Error: " . $e->getMessage();
                }
            } else {
                $_SESSION['order_error'] = "Cart is empty!";
            }
            
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
    }
    
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Check for order success message
$order_success = $_SESSION['order_success'] ?? null;
$order_error = $_SESSION['order_error'] ?? null;

// Clear messages after displaying
unset($_SESSION['order_success']);
unset($_SESSION['order_error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voltra - Shopping Cart</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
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

        .header {
            background: #1e293b;
            border-bottom: 1px solid #334155;
            padding: 1rem 0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.3);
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
            color: #3b82f6;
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
            color: #f1f5f9;
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.2s ease;
        }

        .header-action:hover {
            color: #3b82f6;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #f1f5f9;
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

        .cart-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        @media (max-width: 768px) {
            .cart-container {
                grid-template-columns: 1fr;
            }
        }

        .cart-header {
            text-align: center;
            margin-bottom: 2rem;
            padding: 2rem 0;
        }

        .cart-header h1 {
            font-size: 2.5rem;
            color: #f1f5f9;
            margin-bottom: 0.5rem;
        }

        .login-prompt {
            background: #1e293b;
            border: 1px solid #334155;
            color: #f1f5f9;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            text-align: center;
        }

        .login-prompt a {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 500;
        }

        .login-prompt a:hover {
            text-decoration: underline;
        }

        .cart-items {
            background: #1e293b;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
            border: 1px solid #334155;
        }

        .cart-summary {
            background: #1e293b;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
            height: fit-content;
            border: 1px solid #334155;
        }

        .product-item {
            display: grid;
            grid-template-columns: 100px 1fr auto;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem 0;
            border-bottom: 1px solid #334155;
        }

        .product-item:last-child {
            border-bottom: none;
        }

        .product-checkbox {
            width: 20px;
            height: 20px;
            accent-color: #3b82f6;
        }

        .product-image {
            width: 80px;
            height: 80px;
            object-fit: contain;
            border-radius: 8px;
            background: #0f172a;
            padding: 0.5rem;
        }

        .product-details {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .product-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #f1f5f9;
        }

        .product-price {
            font-size: 1.2rem;
            font-weight: bold;
            color: #3b82f6;
        }

        .product-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quantity-btn {
            background: #334155;
            border: 1px solid #475569;
            width: 30px;
            height: 30px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            transition: all 0.2s ease;
            color: #f1f5f9;
        }

        .quantity-btn:hover {
            background: #475569;
            border-color: #64748b;
        }

        .quantity-input {
            width: 50px;
            text-align: center;
            padding: 0.25rem;
            border: 1px solid #475569;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 500;
            background: #0f172a;
            color: #f1f5f9;
        }

        .remove-btn {
            background: #ef4444;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 500;
            transition: background 0.2s ease;
        }

        .remove-btn:hover {
            background: #dc2626;
        }

        .summary-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #f1f5f9;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #334155;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding: 0.5rem 0;
        }

        .summary-label {
            color: #94a3b8;
            font-size: 1rem;
        }

        .summary-value {
            font-weight: 500;
            color: #f1f5f9;
        }

        .summary-total {
            border-top: 2px solid #334155;
            margin-top: 1rem;
            padding-top: 1rem;
            font-size: 1.3rem;
            font-weight: bold;
            color: #f1f5f9;
        }

        .summary-total .summary-value {
            color: #3b82f6;
            font-size: 1.4rem;
        }

        .checkout-btn {
            width: 100%;
            background: #3b82f6;
            color: white;
            border: none;
            padding: 15px;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 1.5rem;
            transition: background 0.2s ease;
        }

        .checkout-btn:hover {
            background: #2563eb;
        }

        .checkout-btn:disabled {
            background: #475569;
            cursor: not-allowed;
        }

        .login-required {
            background: #1e293b;
            border: 1px solid #334155;
            color: #f1f5f9;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            text-align: center;
        }

        .login-required a {
            color: #3b82f6;
            font-weight: bold;
            text-decoration: none;
        }

        .login-required a:hover {
            text-decoration: underline;
        }

        .order-error {
            background: #1e293b;
            border: 1px solid #ef4444;
            color: #fca5a5;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            text-align: center;
            border-left: 4px solid #ef4444;
        }

        .order-error h3 {
            color: #fca5a5;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .order-success {
            background: #1e293b;
            border: 1px solid #10b981;
            color: #a7f3d0;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            text-align: center;
            border-left: 4px solid #10b981;
        }

        .order-success h3 {
            color: #a7f3d0;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .section-divider {
            height: 1px;
            background: #334155;
            margin: 2rem 0;
        }

        .continue-shopping {
            display: inline-block;
            background: #475569;
            color: white;
            padding: 12px 24px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            margin-top: 1rem;
            transition: background 0.2s ease;
            text-align: center;
            width: 100%;
        }

        .continue-shopping:hover {
            background: #374151;
            color: white;
        }

        .cart-empty {
            text-align: center;
            padding: 3rem;
            color: #94a3b8;
        }

        .cart-empty i {
            font-size: 4rem;
            color: #475569;
            margin-bottom: 1rem;
        }

        .cart-empty h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: #f1f5f9;
        }

        @media (max-width: 768px) {
            .product-item {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 1rem;
            }

            .product-actions {
                justify-content: center;
            }

            .cart-header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <a href="index.php" class="logo">Voltra</a>
            <div class="header-actions">
                <a href="index.php" class="header-action">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
                <a href="products.php" class="header-action">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Products</span>
                </a>
                <a href="cart.php" class="header-action">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Cart</span>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
                <?php if ($logged_in): ?>
                    <div class="user-info">
                        <i class="fas fa-user"></i>
                        <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_email'] ?? 'User'); ?></span>
                    </div>
                    <a href="logout.php" class="header-action">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="header-action">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Login</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Cart Page Content -->
    <div class="cart-header">
        <h1>Your Cart</h1>
        <?php if (!$logged_in): ?>
            <div class="login-prompt">
                <i class="fas fa-info-circle"></i>
                You are shopping as a guest. <a href="login.php">Sign in</a> to save your cart and complete your purchase.
            </div>
        <?php endif; ?>
    </div>

    <div class="cart-container">
        <!-- Order Error Message -->
        <?php if ($order_error): ?>
            <div class="order-error">
                <h3><i class="fas fa-exclamation-circle"></i> Order Failed</h3>
                <p><?php echo htmlspecialchars($order_error); ?></p>
            </div>
        <?php endif; ?>

        <!-- Order Success Message -->
        <?php if ($order_success): ?>
            <div class="order-success">
                <h3><i class="fas fa-check-circle"></i> Order Successful!</h3>
                <p><strong>Order Number:</strong> <?php echo htmlspecialchars($order_success['order_number']); ?></p>
                <p><strong>Total Amount:</strong> $<?php echo number_format($order_success['total_amount'] * 1.1, 2); ?></p>
                <p><strong>Confirmation sent to:</strong> <?php echo htmlspecialchars($order_success['customer_email']); ?></p>
                <p>Thank you for your purchase! Your order has been processed successfully.</p>
            </div>
        <?php endif; ?>

        <!-- Cart Items -->
        <div class="cart-items">
            <?php if (empty($cart_items)): ?>
                <div class="cart-empty">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Your cart is empty</h3>
                    <p>Browse our products and add items to your cart</p>
                    <a href="products.php" class="continue-shopping">Continue Shopping</a>
                </div>
            <?php else: ?>
                <?php foreach ($cart_items as $item): ?>
                <div class="product-item">
                    <?php if (!empty($item['image'])): ?>
                        <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                             alt="<?php echo htmlspecialchars($item['name']); ?>" 
                             class="product-image">
                    <?php else: ?>
                        <div class="product-image" style="display: flex; align-items: center; justify-content: center; background: #0f172a;">
                            <i class="fas fa-image" style="color: #475569; font-size: 1.5rem;"></i>
                        </div>
                    <?php endif; ?>
                    <div class="product-details">
                        <div class="product-name"><?php echo htmlspecialchars($item['name']); ?></div>
                        <div class="product-price">$<?php echo number_format($item['price'], 2); ?></div>
                    </div>
                    <div class="product-actions">
                        <div class="quantity-controls">
                            <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">-</button>
                            <input type="number" class="quantity-input" value="<?php echo $item['quantity']; ?>" min="1" onchange="updateQuantityInput(<?php echo $item['id']; ?>, this.value)">
                            <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">+</button>
                        </div>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                            <button type="submit" class="remove-btn">Remove</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <!-- Clear Cart Button -->
                <div style="text-align: center; margin-top: 2rem;">
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="remove-btn" style="background: #6b7280;">
                            <i class="fas fa-trash"></i> Clear Entire Cart
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <!-- Cart Summary -->
        <?php if (!empty($cart_items)): ?>
            <div class="cart-summary">
                <div class="summary-title">Order Summary</div>
                
                <div class="summary-row">
                    <span class="summary-label">Subtotal (<?php echo $cart_count; ?> items):</span>
                    <span class="summary-value">$<?php echo number_format($cart_total, 2); ?></span>
                </div>
                
                <div class="summary-row">
                    <span class="summary-label">Shipping:</span>
                    <span class="summary-value">$0.00</span>
                </div>
                
                <div class="summary-row">
                    <span class="summary-label">Tax:</span>
                    <span class="summary-value">$<?php echo number_format($cart_total * 0.1, 2); ?></span>
                </div>
                
                <div class="summary-row summary-total">
                    <span class="summary-label">Total:</span>
                    <span class="summary-value">$<?php echo number_format($cart_total * 1.1, 2); ?></span>
                </div>
                
                <?php if (!$logged_in): ?>
                    <div class="login-required">
                        <i class="fas fa-exclamation-circle"></i>
                        Please <a href="login.php?redirect=checkout">login</a> to proceed with checkout.
                    </div>
                    <button type="button" class="checkout-btn" disabled style="background: #475569;">
                        Login to Checkout
                    </button>
                <?php else: ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="checkout">
                        <button type="submit" class="checkout-btn">
                            Proceed to Checkout
                        </button>
                    </form>
                <?php endif; ?>
                
                <div class="section-divider"></div>
                
                <a href="products.php" class="continue-shopping">
                    Continue Shopping
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function updateQuantity(productId, change) {
            const input = document.querySelector(`input[onchange*="${productId}"]`);
            const newQuantity = parseInt(input.value) + change;
            
            if (newQuantity >= 1) {
                input.value = newQuantity;
                submitQuantityForm(productId, newQuantity);
            }
        }

        function updateQuantityInput(productId, quantity) {
            if (quantity >= 1) {
                submitQuantityForm(productId, parseInt(quantity));
            }
        }

        function submitQuantityForm(productId, quantity) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            const actionInput = document.createElement('input');
            actionInput.name = 'action';
            actionInput.value = 'update';
            form.appendChild(actionInput);
            
            const productIdInput = document.createElement('input');
            productIdInput.name = 'product_id';
            productIdInput.value = productId;
            form.appendChild(productIdInput);
            
            const quantityInput = document.createElement('input');
            quantityInput.name = 'quantity';
            quantityInput.value = quantity;
            form.appendChild(quantityInput);
            
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</body>
</html>
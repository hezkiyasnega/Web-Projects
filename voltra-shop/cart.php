<?php
// Include the database connection file
require_once "db_connect.php";

// Initialize cart from session
session_start();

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
                        $_SESSION['cart'] = array_filter($_SESSION['cart'], function($item) use ($product_id) {
                            return $item['id'] != $product_id;
                        });
                    } else {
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
            // Save order to database
            if (!empty($_SESSION['cart'])) {
                try {
                    // Check database connection
                    if (!$conn) {
                        throw new Exception("Database connection failed");
                    }
                    
                    // Start transaction
                    $conn->begin_transaction();
                    
                    // Create orders table if it doesn't exist
                    $createTableSQL = "
                    CREATE TABLE IF NOT EXISTS orders (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        order_number VARCHAR(50) UNIQUE NOT NULL,
                        customer_name VARCHAR(100) DEFAULT 'Guest',
                        customer_email VARCHAR(100) DEFAULT 'guest@example.com',
                        total_amount DECIMAL(10,2) NOT NULL,
                        order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        status VARCHAR(20) DEFAULT 'completed'
                    )";
                    
                    if (!$conn->query($createTableSQL)) {
                        throw new Exception("Failed to create orders table");
                    }
                    
                    // Create order_items table if it doesn't exist
                    $createItemsTableSQL = "
                    CREATE TABLE IF NOT EXISTS order_items (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        order_id INT,
                        product_id INT,
                        product_name VARCHAR(255) NOT NULL,
                        quantity INT NOT NULL,
                        unit_price DECIMAL(10,2) NOT NULL,
                        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
                    )";
                    
                    if (!$conn->query($createItemsTableSQL)) {
                        throw new Exception("Failed to create order_items table");
                    }
                    
                    // Generate unique order number
                    $order_number = 'ORD-' . date('Ymd-His') . '-' . rand(1000, 9999);
                    $total_amount = array_sum(array_map(function($item) {
                        return $item['price'] * $item['quantity'];
                    }, $_SESSION['cart']));
                    
                    // Insert order
                    $orderSQL = "INSERT INTO orders (order_number, total_amount) VALUES (?, ?)";
                    $orderStmt = $conn->prepare($orderSQL);
                    if (!$orderStmt) {
                        throw new Exception("Failed to prepare order statement");
                    }
                    
                    $orderStmt->bind_param("sd", $order_number, $total_amount);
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
                    
                    foreach ($_SESSION['cart'] as $item) {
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
                        'total_amount' => $total_amount
                    ];
                    
                } catch (Exception $e) {
                    // Rollback transaction on error
                    if ($conn) {
                        $conn->rollback();
                    }
                    $_SESSION['order_error'] = "Failed to process order. Please try again.";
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

// Initialize empty cart if not set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Calculate cart totals
$cart_count = array_sum(array_column($_SESSION['cart'], 'quantity'));
$cart_total = array_sum(array_map(function($item) {
    return $item['price'] * $item['quantity'];
}, $_SESSION['cart']));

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
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
        }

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
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .cart-items {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .cart-summary {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: fit-content;
        }

        .product-item {
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .product-item:last-child {
            border-bottom: none;
        }

        .product-checkbox {
            width: 20px;
            height: 20px;
            accent-color: #2563eb;
        }

        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }

        .product-details {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .product-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1f2937;
        }

        .product-price {
            font-size: 1.2rem;
            font-weight: bold;
            color: #2563eb;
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
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            width: 30px;
            height: 30px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            transition: all 0.2s ease;
        }

        .quantity-btn:hover {
            background: #e5e7eb;
            border-color: #9ca3af;
        }

        .quantity-input {
            width: 50px;
            text-align: center;
            padding: 0.25rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 500;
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
            color: #1f2937;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e5e7eb;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding: 0.5rem 0;
        }

        .summary-label {
            color: #6b7280;
            font-size: 1rem;
        }

        .summary-value {
            font-weight: 500;
            color: #374151;
        }

        .summary-total {
            border-top: 2px solid #e5e7eb;
            margin-top: 1rem;
            padding-top: 1rem;
            font-size: 1.3rem;
            font-weight: bold;
            color: #1f2937;
        }

        .summary-total .summary-value {
            color: #2563eb;
            font-size: 1.4rem;
        }

        .checkout-btn {
            width: 100%;
            background: #2563eb;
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
            background: #1d4ed8;
        }

        .checkout-btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        .order-error {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            text-align: center;
            border-left: 4px solid #dc2626;
        }

        .order-error h3 {
            color: #dc2626;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .order-success {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            text-align: center;
            border-left: 4px solid #10b981;
        }

        .order-success h3 {
            color: #065f46;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .section-divider {
            height: 1px;
            background: #e5e7eb;
            margin: 2rem 0;
        }

        .continue-shopping {
            display: inline-block;
            background: #6b7280;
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
            background: #4b5563;
            color: white;
        }

        .cart-empty {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
        }

        .cart-empty i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }

        .cart-empty h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: #374151;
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
                    <span class="cart-count"><?php echo $cart_count; ?></span>
                </a>
            </div>
        </div>
    </header>

    <!-- Cart Page Content -->
    <div class="cart-header">
        <h1>Your Cart</h1>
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
                <p>Thank you for your purchase! Your order has been processed successfully.</p>
            </div>
        <?php endif; ?>

        <!-- Cart Items -->
        <div class="cart-items">
            <?php if (empty($_SESSION['cart'])): ?>
                <div class="cart-empty">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Your cart is empty</h3>
                    <p>Browse our products and add items to your cart</p>
                    <a href="products.php" class="continue-shopping">Continue Shopping</a>
                </div>
            <?php else: ?>
                <?php foreach ($_SESSION['cart'] as $item): ?>
                <div class="product-item">
                    <input type="checkbox" class="product-checkbox" checked>
                    <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                         alt="<?php echo htmlspecialchars($item['name']); ?>" 
                         class="product-image">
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
            <?php endif; ?>
        </div>

        <!-- Cart Summary -->
        <?php if (!empty($_SESSION['cart'])): ?>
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
                
                <form method="POST">
                    <input type="hidden" name="action" value="checkout">
                    <button type="submit" class="checkout-btn">
                        Proceed to Checkout
                    </button>
                </form>
                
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
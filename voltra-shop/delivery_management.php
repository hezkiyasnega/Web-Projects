<?php
// delivery_management.php - Order Management & Delivery System
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database connection file
require_once "db_connect.php";

// Start session
session_start();

// Check if user is logged in
$user_id = $_SESSION['user_id'] ?? null;
$logged_in = $_SESSION['logged_in'] ?? false;

// Create history tables if they don't exist
function createHistoryTables($conn) {
    // Create order_history table
    $createHistoryTableSQL = "
    CREATE TABLE IF NOT EXISTS order_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        original_order_id INT NOT NULL,
        order_number VARCHAR(50) NOT NULL,
        customer_name VARCHAR(100) NOT NULL,
        customer_email VARCHAR(100) NOT NULL,
        user_id INT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        order_date TIMESTAMP NOT NULL,
        delivered_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        items TEXT NOT NULL,
        customer_info TEXT NOT NULL
    )";
    
    if (!$conn->query($createHistoryTableSQL)) {
        throw new Exception("Failed to create order_history table");
    }
    
    // Create order_items_history table
    $createItemsHistoryTableSQL = "
    CREATE TABLE IF NOT EXISTS order_items_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        original_item_id INT NOT NULL,
        original_order_id INT NOT NULL,
        order_number VARCHAR(50) NOT NULL,
        product_id INT NOT NULL,
        product_name VARCHAR(255) NOT NULL,
        quantity INT NOT NULL,
        unit_price DECIMAL(10,2) NOT NULL,
        delivered_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if (!$conn->query($createItemsHistoryTableSQL)) {
        throw new Exception("Failed to create order_items_history table");
    }
}

// Handle order actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $order_id = $_POST['order_id'] ?? 0;
    
    switch ($action) {
        case 'mark_delivered':
            try {
                // Start transaction
                $conn->begin_transaction();
                
                // Create history tables if they don't exist
                createHistoryTables($conn);
                
                // Get order details
                $orderStmt = $conn->prepare("
                    SELECT 
                        o.*,
                        u.name as user_name,
                        u.phone,
                        u.address,
                        u.city,
                        u.state,
                        u.zip_code,
                        u.country
                    FROM orders o
                    LEFT JOIN users u ON o.user_id = u.id
                    WHERE o.id = ?
                ");
                $orderStmt->bind_param("i", $order_id);
                $orderStmt->execute();
                $orderResult = $orderStmt->get_result();
                
                if ($orderRow = $orderResult->fetch_assoc()) {
                    // Get order items
                    $itemsStmt = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
                    $itemsStmt->bind_param("i", $order_id);
                    $itemsStmt->execute();
                    $itemsResult = $itemsStmt->get_result();
                    
                    $items = [];
                    $items_list = "";
                    while ($item = $itemsResult->fetch_assoc()) {
                        $items[] = $item;
                        $items_list .= $item['product_name'] . ' (Qty: ' . $item['quantity'] . '); ';
                    }
                    $itemsStmt->close();
                    
                    // Prepare customer info as JSON
                    $customer_info = json_encode([
                        'name' => $orderRow['customer_name'],
                        'email' => $orderRow['customer_email'],
                        'phone' => $orderRow['phone'],
                        'address' => $orderRow['address'],
                        'city' => $orderRow['city'],
                        'state' => $orderRow['state'],
                        'zip_code' => $orderRow['zip_code'],
                        'country' => $orderRow['country']
                    ], JSON_PRETTY_PRINT);
                    
                    // Insert into order_history table
                    $historyStmt = $conn->prepare("
                        INSERT INTO order_history 
                        (original_order_id, order_number, customer_name, customer_email, user_id, total_amount, order_date, items, customer_info) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $historyStmt->bind_param(
                        "isssidsss", 
                        $orderRow['id'],
                        $orderRow['order_number'],
                        $orderRow['customer_name'],
                        $orderRow['customer_email'],
                        $orderRow['user_id'],
                        $orderRow['total_amount'],
                        $orderRow['order_date'],
                        $items_list,
                        $customer_info
                    );
                    
                    if (!$historyStmt->execute()) {
                        throw new Exception("Failed to insert into order_history: " . $historyStmt->error);
                    }
                    $historyStmt->close();
                    
                    // Insert each item into order_items_history
                    foreach ($items as $item) {
                        $itemHistoryStmt = $conn->prepare("
                            INSERT INTO order_items_history 
                            (original_item_id, original_order_id, order_number, product_id, product_name, quantity, unit_price) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ");
                        
                        $itemHistoryStmt->bind_param(
                            "iisisid", 
                            $item['id'],
                            $order_id,
                            $orderRow['order_number'],
                            $item['product_id'],
                            $item['product_name'],
                            $item['quantity'],
                            $item['unit_price']
                        );
                        
                        if (!$itemHistoryStmt->execute()) {
                            throw new Exception("Failed to insert into order_items_history: " . $itemHistoryStmt->error);
                        }
                        $itemHistoryStmt->close();
                    }
                    
                    // Delete order items from order_items table
                    $deleteItemsStmt = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
                    $deleteItemsStmt->bind_param("i", $order_id);
                    if (!$deleteItemsStmt->execute()) {
                        throw new Exception("Failed to delete order items");
                    }
                    $deleteItemsStmt->close();
                    
                    // Delete order from orders table
                    $deleteOrderStmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
                    $deleteOrderStmt->bind_param("i", $order_id);
                    if (!$deleteOrderStmt->execute()) {
                        throw new Exception("Failed to delete order");
                    }
                    $deleteOrderStmt->close();
                    
                    $_SESSION['delivery_message'] = "Order marked as delivered and moved to history!";
                } else {
                    throw new Exception("Order not found");
                }
                
                $orderStmt->close();
                
                // Commit transaction
                $conn->commit();
                
            } catch (Exception $e) {
                // Rollback on error
                $conn->rollback();
                $_SESSION['delivery_error'] = "Error: " . $e->getMessage();
            }
            break;
            
        case 'delete_order':
            try {
                // Start transaction
                $conn->begin_transaction();
                
                // Delete order items first
                $deleteItemsStmt = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
                $deleteItemsStmt->bind_param("i", $order_id);
                if (!$deleteItemsStmt->execute()) {
                    throw new Exception("Failed to delete order items");
                }
                $deleteItemsStmt->close();
                
                // Delete order
                $deleteOrderStmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
                $deleteOrderStmt->bind_param("i", $order_id);
                if ($deleteOrderStmt->execute()) {
                    $_SESSION['delivery_message'] = "Order deleted successfully!";
                } else {
                    throw new Exception("Failed to delete order");
                }
                $deleteOrderStmt->close();
                
                // Commit transaction
                $conn->commit();
            } catch (Exception $e) {
                // Rollback on error
                $conn->rollback();
                $_SESSION['delivery_error'] = "Error deleting order: " . $e->getMessage();
            }
            break;
    }
    
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Fetch data
$orders = [];
$history_orders = [];
$history_items = [];

try {
    // Create history tables if they don't exist
    createHistoryTables($conn);
    
    // Fetch active orders
    $sql = "
        SELECT 
            o.*,
            u.name as user_name,
            u.phone,
            u.address,
            u.city,
            u.state,
            u.zip_code,
            u.country,
            (SELECT GROUP_CONCAT(CONCAT(oi.product_name, ' (Qty: ', oi.quantity, ')') SEPARATOR '; ') 
             FROM order_items oi 
             WHERE oi.order_id = o.id) as items
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        ORDER BY o.order_date DESC
    ";
    
    $result = $conn->query($sql);
    if ($result) {
        $orders = $result->fetch_all(MYSQLI_ASSOC);
    }
    
    // Fetch history orders
    $historySql = "SELECT * FROM order_history ORDER BY delivered_date DESC";
    $historyResult = $conn->query($historySql);
    if ($historyResult) {
        $history_orders = $historyResult->fetch_all(MYSQLI_ASSOC);
    }
    
    // Fetch history items
    $historyItemsSql = "SELECT * FROM order_items_history ORDER BY delivered_date DESC";
    $historyItemsResult = $conn->query($historyItemsSql);
    if ($historyItemsResult) {
        $history_items = $historyItemsResult->fetch_all(MYSQLI_ASSOC);
    }
    
} catch (Exception $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
}

// Check for messages
$delivery_message = $_SESSION['delivery_message'] ?? null;
$delivery_error = $_SESSION['delivery_error'] ?? null;

// Clear messages
unset($_SESSION['delivery_message']);
unset($_SESSION['delivery_error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voltra - Order Management</title>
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
            max-width: 1400px;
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

        .main-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .page-header {
            text-align: center;
            margin-bottom: 2rem;
            padding: 2rem 0;
        }

        .page-header h1 {
            font-size: 2.5rem;
            color: #f1f5f9;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            color: #94a3b8;
            font-size: 1.1rem;
        }

        .tabs {
            display: flex;
            margin-bottom: 2rem;
            border-bottom: 1px solid #334155;
        }

        .tab {
            padding: 1rem 2rem;
            background: none;
            border: none;
            color: #94a3b8;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }

        .tab:hover {
            color: #f1f5f9;
        }

        .tab.active {
            color: #3b82f6;
            border-bottom-color: #3b82f6;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .success-message {
            background: #1e293b;
            border: 1px solid #10b981;
            color: #a7f3d0;
            border-left: 4px solid #10b981;
        }

        .error-message {
            background: #1e293b;
            border: 1px solid #ef4444;
            color: #fca5a5;
            border-left: 4px solid #ef4444;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: #1e293b;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #334155;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #3b82f6;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #94a3b8;
            font-size: 0.9rem;
        }

        .orders-grid {
            display: grid;
            gap: 1.5rem;
        }

        .order-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 10px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }

        .order-card:hover {
            border-color: #475569;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .order-card.history {
            border-left: 4px solid #6b7280;
        }

        .order-card.active {
            border-left: 4px solid #3b82f6;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #334155;
        }

        .order-info {
            flex: 1;
        }

        .order-number {
            font-size: 1.3rem;
            font-weight: bold;
            color: #3b82f6;
            margin-bottom: 0.5rem;
        }

        .order-date {
            color: #94a3b8;
            font-size: 0.9rem;
        }

        .order-status {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-delivered {
            background: #10b981;
            color: white;
        }

        .status-pending {
            background: #f59e0b;
            color: white;
        }

        .status-completed {
            background: #3b82f6;
            color: white;
        }

        .status-history {
            background: #6b7280;
            color: white;
        }

        .order-details {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 768px) {
            .order-details {
                grid-template-columns: 1fr;
            }
        }

        .customer-info, .order-summary {
            background: #0f172a;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #334155;
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #f1f5f9;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid #334155;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            padding: 0.25rem 0;
        }

        .info-label {
            color: #94a3b8;
            font-weight: 500;
        }

        .info-value {
            color: #f1f5f9;
            text-align: right;
        }

        .order-items-details {
            margin-top: 1rem;
            background: #0f172a;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #334155;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
        }

        .items-table th,
        .items-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #334155;
        }

        .items-table th {
            color: #94a3b8;
            font-weight: 600;
        }

        .items-table tr:last-child td {
            border-bottom: none;
        }

        .order-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid #334155;
        }

        .action-btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .deliver-btn {
            background: #10b981;
            color: white;
        }

        .deliver-btn:hover {
            background: #059669;
        }

        .delete-btn {
            background: #ef4444;
            color: white;
        }

        .delete-btn:hover {
            background: #dc2626;
        }

        .no-orders {
            text-align: center;
            padding: 3rem;
            color: #94a3b8;
            background: #1e293b;
            border-radius: 10px;
            border: 2px dashed #334155;
        }

        .no-orders i {
            font-size: 4rem;
            color: #475569;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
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
                </a>
                <?php if ($logged_in): ?>
                    <div class="user-info" style="color: #f1f5f9;">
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

    <div class="main-container">
        <div class="page-header">
            <h1>Order Management</h1>
            <p>Manage and track customer orders</p>
        </div>

        <?php if ($delivery_message): ?>
            <div class="message success-message">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($delivery_message); ?>
            </div>
        <?php endif; ?>

        <?php if ($delivery_error): ?>
            <div class="message error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($delivery_error); ?>
            </div>
        <?php endif; ?>

        <div class="tabs">
            <button class="tab active" onclick="switchTab('active')">Active Orders (<?php echo count($orders); ?>)</button>
            <button class="tab" onclick="switchTab('history')">Delivery History (<?php echo count($history_orders); ?>)</button>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($orders); ?></div>
                <div class="stat-label">Active Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($history_orders); ?></div>
                <div class="stat-label">Delivered Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($history_items); ?></div>
                <div class="stat-label">Delivered Items</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">$<?php echo number_format(array_sum(array_column($orders, 'total_amount')) + array_sum(array_column($history_orders, 'total_amount')), 2); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>

        <div id="active-tab" class="tab-content active">
            <div class="orders-grid">
                <?php if (empty($orders)): ?>
                    <div class="no-orders">
                        <i class="fas fa-clipboard-list"></i>
                        <h3>No Active Orders</h3>
                        <p>There are no active orders to display.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                    <div class="order-card active">
                        <div class="order-header">
                            <div class="order-info">
                                <div class="order-number"><?php echo htmlspecialchars($order['order_number']); ?></div>
                                <div class="order-date">
                                    <i class="far fa-calendar"></i>
                                    <?php echo date('M j, Y g:i A', strtotime($order['order_date'])); ?>
                                </div>
                            </div>
                            <div class="order-status status-<?php echo htmlspecialchars($order['status']); ?>">
                                <?php echo htmlspecialchars($order['status']); ?>
                            </div>
                        </div>

                        <div class="order-details">
                            <div class="customer-info">
                                <h3 class="section-title">Customer Information</h3>
                                <div class="info-row">
                                    <span class="info-label">Name:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Email:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($order['customer_email']); ?></span>
                                </div>
                                <?php if (!empty($order['phone'])): ?>
                                <div class="info-row">
                                    <span class="info-label">Phone:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($order['phone']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($order['address'])): ?>
                                <div class="info-row">
                                    <span class="info-label">Address:</span>
                                    <span class="info-value">
                                        <?php echo htmlspecialchars($order['address']); ?><br>
                                        <?php echo htmlspecialchars($order['city'] . ', ' . $order['state'] . ' ' . $order['zip_code']); ?><br>
                                        <?php echo htmlspecialchars($order['country']); ?>
                                    </span>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="order-summary">
                                <h3 class="section-title">Order Summary</h3>
                                <div class="info-row">
                                    <span class="info-label">Items:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($order['items'] ?? 'No items'); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Subtotal:</span>
                                    <span class="info-value">$<?php echo number_format($order['total_amount'], 2); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Tax:</span>
                                    <span class="info-value">$<?php echo number_format($order['total_amount'] * 0.1, 2); ?></span>
                                </div>
                                <div class="info-row" style="font-weight: bold; border-top: 1px solid #334155; padding-top: 0.5rem;">
                                    <span class="info-label">Total:</span>
                                    <span class="info-value" style="color: #3b82f6;">$<?php echo number_format($order['total_amount'] * 1.1, 2); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="order-actions">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="mark_delivered">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" class="action-btn deliver-btn">
                                    <i class="fas fa-truck"></i> Mark as Delivered
                                </button>
                            </form>
                            
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this order? This action cannot be undone.');">
                                <input type="hidden" name="action" value="delete_order">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" class="action-btn delete-btn">
                                    <i class="fas fa-trash"></i> Delete Order
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div id="history-tab" class="tab-content">
            <div class="orders-grid">
                <?php if (empty($history_orders)): ?>
                    <div class="no-orders">
                        <i class="fas fa-history"></i>
                        <h3>No Delivery History</h3>
                        <p>No orders have been marked as delivered yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($history_orders as $history): ?>
                    <div class="order-card history">
                        <div class="order-header">
                            <div class="order-info">
                                <div class="order-number"><?php echo htmlspecialchars($history['order_number']); ?></div>
                                <div class="order-date">
                                    <i class="far fa-calendar"></i>
                                    Ordered: <?php echo date('M j, Y g:i A', strtotime($history['order_date'])); ?><br>
                                    <i class="fas fa-truck"></i>
                                    Delivered: <?php echo date('M j, Y g:i A', strtotime($history['delivered_date'])); ?>
                                </div>
                            </div>
                            <div class="order-status status-history">
                                Delivered
                            </div>
                        </div>

                        <div class="order-details">
                            <div class="customer-info">
                                <h3 class="section-title">Customer Information</h3>
                                <?php 
                                $customer_data = json_decode($history['customer_info'], true);
                                if ($customer_data): 
                                ?>
                                <div class="info-row">
                                    <span class="info-label">Name:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($customer_data['name']); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Email:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($customer_data['email']); ?></span>
                                </div>
                                <?php if (!empty($customer_data['phone'])): ?>
                                <div class="info-row">
                                    <span class="info-label">Phone:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($customer_data['phone']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($customer_data['address'])): ?>
                                <div class="info-row">
                                    <span class="info-label">Address:</span>
                                    <span class="info-value">
                                        <?php echo htmlspecialchars($customer_data['address']); ?><br>
                                        <?php echo htmlspecialchars($customer_data['city'] . ', ' . $customer_data['state'] . ' ' . $customer_data['zip_code']); ?><br>
                                        <?php echo htmlspecialchars($customer_data['country']); ?>
                                    </span>
                                </div>
                                <?php endif; ?>
                                <?php endif; ?>
                            </div>

                            <div class="order-summary">
                                <h3 class="section-title">Order Summary</h3>
                                <div class="info-row">
                                    <span class="info-label">Items:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($history['items'] ?? 'No items'); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Subtotal:</span>
                                    <span class="info-value">$<?php echo number_format($history['total_amount'], 2); ?></span>
                                </div>
                                <div class="info-row">
                                    <span class="info-label">Tax:</span>
                                    <span class="info-value">$<?php echo number_format($history['total_amount'] * 0.1, 2); ?></span>
                                </div>
                                <div class="info-row" style="font-weight: bold; border-top: 1px solid #334155; padding-top: 0.5rem;">
                                    <span class="info-label">Total:</span>
                                    <span class="info-value" style="color: #3b82f6;">$<?php echo number_format($history['total_amount'] * 1.1, 2); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="order-items-details">
                            <h3 class="section-title">Order Items Details</h3>
                            <table class="items-table">
                                <thead>
                                    <tr>
                                        <th>Product Name</th>
                                        <th>Quantity</th>
                                        <th>Unit Price</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $order_items = array_filter($history_items, function($item) use ($history) {
                                        return $item['order_number'] === $history['order_number'];
                                    });
                                    
                                    if (!empty($order_items)): 
                                        foreach ($order_items as $item): 
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                        <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                        <td>$<?php echo number_format($item['unit_price'], 2); ?></td>
                                        <td>$<?php echo number_format($item['unit_price'] * $item['quantity'], 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php else: ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; color: #94a3b8;">No item details available</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.classList.add('active');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const deleteForms = document.querySelectorAll('form[onsubmit]');
            deleteForms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (!confirm('Are you sure you want to delete this order? This action cannot be undone.')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>
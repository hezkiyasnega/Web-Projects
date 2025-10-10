<?php
// Include the database connection file
require_once "db_connect.php";

// Start session
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Initialize variables
$user = [];
$orders = [];
$error_message = '';
$success_message = '';

// Get user data from database
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT id, name, email, password, phone, address, city, zip_code, country, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    // User not found, destroy session and redirect
    session_destroy();
    header('Location: login.php');
    exit;
}

// Get user's orders using user_id
$order_stmt = $conn->prepare("
    SELECT 
        o.id,
        o.order_number,
        o.total_amount,
        o.order_date,
        o.status,
        COUNT(oi.id) as item_count,
        GROUP_CONCAT(oi.product_name SEPARATOR ', ') as product_names
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    WHERE o.user_id = ? 
    GROUP BY o.id 
    ORDER BY o.order_date DESC
    LIMIT 50
");
$order_stmt->bind_param("i", $user_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();
$orders = $order_result->fetch_all(MYSQLI_ASSOC);

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        $city = trim($_POST['city']);
        $zip_code = trim($_POST['zip_code']);
        $country = trim($_POST['country']);

        try {
            // Check if email is already taken by another user
            $email_check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $email_check->bind_param("si", $email, $user_id);
            $email_check->execute();
            $email_result = $email_check->get_result();
            
            if ($email_result->num_rows > 0) {
                $error_message = "This email is already registered with another account.";
            } else {
                $update_stmt = $conn->prepare("
                    UPDATE users SET 
                    name = ?, email = ?, phone = ?, address = ?, 
                    city = ?, zip_code = ?, country = ?, 
                    updated_at = CURRENT_TIMESTAMP 
                    WHERE id = ?
                ");
                $update_stmt->bind_param("sssssssi", 
                    $name, $email, $phone, $address, 
                    $city, $zip_code, $country, $user_id
                );
                
                if ($update_stmt->execute()) {
                    $success_message = "Profile updated successfully!";
                    // Refresh user data
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $user = $result->fetch_assoc();
                    
                    // Update session data
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                } else {
                    $error_message = "Failed to update profile. Please try again.";
                }
            }
        } catch (Exception $e) {
            $error_message = "Error updating profile: " . $e->getMessage();
        }
    }
    
    // Handle password change
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if ($new_password !== $confirm_password) {
            $error_message = "New passwords do not match.";
        } elseif (strlen($new_password) < 8) {
            $error_message = "New password must be at least 8 characters long.";
        } else {
            // Verify current password
            if (password_verify($current_password, $user['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $password_stmt = $conn->prepare("UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $password_stmt->bind_param("si", $hashed_password, $user_id);
                
                if ($password_stmt->execute()) {
                    $success_message = "Password changed successfully!";
                } else {
                    $error_message = "Failed to change password. Please try again.";
                }
            } else {
                $error_message = "Current password is incorrect.";
            }
        }
    }
}

// Calculate cart and wishlist counts for header
$cart_count = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'quantity')) : 0;
$wishlist_count = isset($_SESSION['wishlist']) ? count($_SESSION['wishlist']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Account - Voltra</title>
    <style>
        :root {
            --color-dark-bg: #0f172a;
            --color-dark-surface: #1e293b;
            --color-primary-blue: #3b82f6;
            --color-secondary-orange: #f97316;
            --color-text-light: #f1f5f9;
            --color-success: #10b981;
            --color-error: #ef4444;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--color-dark-bg);
            color: var(--color-text-light);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        /* Header Styles */
        .header {
            background-color: var(--color-dark-surface);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--color-primary-blue);
            text-decoration: none;
        }

        .nav-menu {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .nav-link {
            color: var(--color-text-light);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: color 0.2s;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-link:hover {
            color: var(--color-primary-blue);
            background-color: #334155;
        }

        .cart-count, .wishlist-count {
            background: var(--color-error);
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
        .main-content {
            padding: 2rem 0;
            min-height: calc(100vh - 200px);
        }

        .page-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--color-primary-blue);
        }

        .page-subtitle {
            color: #94a3b8;
            font-size: 1.125rem;
        }

        /* Account Sections */
        .account-sections {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
            max-width: 1000px;
            margin: 0 auto;
        }

        @media (max-width: 768px) {
            .account-sections {
                grid-template-columns: 1fr;
            }
        }

        /* Sidebar */
        .sidebar {
            background-color: var(--color-dark-surface);
            border-radius: 0.75rem;
            padding: 1.5rem;
            height: fit-content;
        }

        .user-info {
            text-align: center;
            margin-bottom: 2rem;
        }

        .user-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.5rem;
            margin: 0 auto 1rem;
        }

        .user-name {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .user-email {
            color: #94a3b8;
            font-size: 0.875rem;
        }

        .member-since {
            color: #64748b;
            font-size: 0.75rem;
            margin-top: 0.5rem;
        }

        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .nav-item {
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            color: var(--color-text-light);
            text-decoration: none;
            transition: all 0.2s;
            border: none;
            background: none;
            text-align: left;
            cursor: pointer;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-item:hover {
            background-color: #334155;
        }

        .nav-item.active {
            background-color: var(--color-primary-blue);
            color: white;
        }

        /* Content Area */
        .content-area {
            background-color: var(--color-dark-surface);
            border-radius: 0.75rem;
            padding: 2rem;
        }

        .section {
            display: none;
        }

        .section.active {
            display: block;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--color-primary-blue);
        }

        /* Forms */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--color-text-light);
            margin-bottom: 0.5rem;
        }

        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            background-color: #334155;
            border: 1px solid #475569;
            border-radius: 0.5rem;
            color: var(--color-text-light);
            font-size: 1rem;
            transition: border-color 0.2s;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--color-primary-blue);
        }

        .form-help {
            font-size: 0.75rem;
            color: #94a3b8;
            margin-top: 0.25rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 0.5rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.875rem;
        }

        .btn-primary {
            background-color: var(--color-primary-blue);
            color: white;
        }

        .btn-primary:hover {
            background-color: #2563eb;
        }

        .btn-danger {
            background-color: var(--color-error);
            color: white;
        }

        .btn-danger:hover {
            background-color: #dc2626;
        }

        /* Messages */
        .message {
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }

        .message-success {
            background-color: rgba(16, 185, 129, 0.1);
            border: 1px solid var(--color-success);
            color: var(--color-success);
        }

        .message-error {
            background-color: rgba(239, 68, 68, 0.1);
            border: 1px solid var(--color-error);
            color: var(--color-error);
        }

        /* Order History */
        .order-card {
            background-color: #334155;
            border-radius: 0.5rem;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--color-primary-blue);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .order-id {
            font-weight: 600;
            color: var(--color-primary-blue);
        }

        .order-date {
            color: #94a3b8;
            font-size: 0.875rem;
        }

        .order-status {
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-completed {
            background-color: rgba(16, 185, 129, 0.1);
            color: var(--color-success);
        }

        .status-pending {
            background-color: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .status-cancelled {
            background-color: rgba(239, 68, 68, 0.1);
            color: var(--color-error);
        }

        .no-orders {
            text-align: center;
            padding: 3rem;
            color: #94a3b8;
        }

        .no-orders i {
            font-size: 3rem;
            color: #475569;
            margin-bottom: 1rem;
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 2rem 0;
            border-top: 1px solid #334155;
            color: #94a3b8;
            font-size: 0.875rem;
            margin-top: 3rem;
        }

        /* Danger Zone */
        .danger-zone {
            border: 1px solid var(--color-error);
            border-radius: 0.5rem;
            padding: 1.5rem;
            background-color: rgba(239, 68, 68, 0.05);
        }

        .danger-title {
            color: var(--color-error);
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .danger-text {
            color: #94a3b8;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <a href="index.php" class="logo">VOLTRA</a>
            <nav class="nav-menu">
                <a href="index.php" class="nav-link">
                    <i class="fas fa-home"></i> Home
                </a>
                <a href="products.php" class="nav-link">
                    <i class="fas fa-shopping-bag"></i> Products
                </a>
                <a href="wishlist.php" class="nav-link">
                    <i class="fas fa-heart"></i> Wishlist
                    <?php if ($wishlist_count > 0): ?>
                        <span class="wishlist-count"><?php echo $wishlist_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="cart.php" class="nav-link">
                    <i class="fas fa-shopping-cart"></i> Cart
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i> Sign Out
                </a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="page-header">
                <h1 class="page-title">Account Management</h1>
                <p class="page-subtitle">Manage your profile, security, and preferences</p>
            </div>

            <?php if ($success_message): ?>
                <div class="message message-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="message message-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <div class="account-sections">
                <!-- Sidebar -->
                <div class="sidebar">
                    <div class="user-info">
                        <div class="user-avatar">
                            <?php 
                            $initials = '';
                            if (!empty($user['name'])) {
                                $names = explode(' ', $user['name']);
                                $initials = strtoupper(substr($names[0], 0, 1));
                                if (count($names) > 1) {
                                    $initials .= strtoupper(substr($names[1], 0, 1));
                                }
                            }
                            echo $initials ?: 'U';
                            ?>
                        </div>
                        <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                        <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                        <div class="member-since">
                            Member since <?php echo date('F Y', strtotime($user['created_at'])); ?>
                        </div>
                    </div>

                    <nav class="sidebar-nav">
                        <button class="nav-item active" onclick="showSection('profile')">
                            <i class="fas fa-user"></i> Profile Information
                        </button>
                        <button class="nav-item" onclick="showSection('security')">
                            <i class="fas fa-lock"></i> Security & Password
                        </button>
                        <button class="nav-item" onclick="showSection('orders')">
                            <i class="fas fa-shopping-bag"></i> Order History
                        </button>
                        <button class="nav-item" onclick="showSection('danger')">
                            <i class="fas fa-exclamation-triangle"></i> Danger Zone
                        </button>
                    </nav>
                </div>

                <!-- Content Area -->
                <div class="content-area">
                    <!-- Profile Section -->
                    <div id="profile" class="section active">
                        <h2 class="section-title">Profile Information</h2>
                        <form method="POST" action="">
                            <input type="hidden" name="update_profile" value="1">
                            
                            <div class="form-group">
                                <label class="form-label" for="name">Full Name</label>
                                <input type="text" id="name" name="name" class="form-input" 
                                       value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="email">Email Address</label>
                                <input type="email" id="email" name="email" class="form-input" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                <div class="form-help">This will be used for login and communications</div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" class="form-input" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                       placeholder="+251 91 234 5678">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="address">Street Address</label>
                                <input type="text" id="address" name="address" class="form-input" 
                                       value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>" 
                                       placeholder="Bole Road, House No. 123">
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label" for="city">City</label>
                                    <input type="text" id="city" name="city" class="form-input" 
                                           value="<?php echo htmlspecialchars($user['city'] ?? 'Addis Ababa'); ?>" 
                                           placeholder="Addis Ababa">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label" for="zip_code">ZIP/Postal Code</label>
                                    <input type="text" id="zip_code" name="zip_code" class="form-input" 
                                           value="<?php echo htmlspecialchars($user['zip_code'] ?? ''); ?>" 
                                           placeholder="1000">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="country">Country</label>
                                <input type="text" id="country" name="country" class="form-input" 
                                       value="<?php echo htmlspecialchars($user['country'] ?? 'Ethiopia'); ?>" 
                                       readonly style="background-color: #475569;">
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Profile
                            </button>
                        </form>
                    </div>

                    <!-- Security Section -->
                    <div id="security" class="section">
                        <h2 class="section-title">Security & Password</h2>
                        <form method="POST" action="">
                            <input type="hidden" name="change_password" value="1">
                            
                            <div class="form-group">
                                <label class="form-label" for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password" class="form-input" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="new_password">New Password</label>
                                <input type="password" id="new_password" name="new_password" class="form-input" required minlength="8">
                                <div class="form-help">Must be at least 8 characters long</div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="confirm_password">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-input" required minlength="8">
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-key"></i> Change Password
                            </button>
                        </form>
                    </div>

                    <!-- Order History Section -->
                    <div id="orders" class="section">
                        <h2 class="section-title">Order History</h2>
                        
                        <?php if (!empty($orders)): ?>
                            <?php foreach ($orders as $order): ?>
                                <div class="order-card">
                                    <div class="order-header">
                                        <div>
                                            <div class="order-id"><?php echo htmlspecialchars($order['order_number']); ?></div>
                                            <div class="order-date">Placed on <?php echo date('F j, Y', strtotime($order['order_date'])); ?></div>
                                        </div>
                                        <div class="order-status status-<?php echo htmlspecialchars($order['status']); ?>">
                                            <?php echo ucfirst(htmlspecialchars($order['status'])); ?>
                                        </div>
                                    </div>
                                    <?php if (!empty($order['product_names'])): ?>
                                        <p><?php echo htmlspecialchars($order['product_names']); ?></p>
                                    <?php endif; ?>
                                    <p><strong>Total: $<?php echo number_format($order['total_amount'], 2); ?></strong></p>
                                    <p><?php echo intval($order['item_count']); ?> item(s)</p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-orders">
                                <i class="fas fa-shopping-bag"></i>
                                <h3>No orders yet</h3>
                                <p>Start shopping to see your order history here.</p>
                                <a href="products.php" class="btn btn-primary" style="margin-top: 1rem;">
                                    <i class="fas fa-shopping-bag"></i> Start Shopping
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Danger Zone Section -->
                    <div id="danger" class="section">
                        <h2 class="section-title">Danger Zone</h2>
                        <div class="danger-zone">
                            <h3 class="danger-title">Delete Account</h3>
                            <p class="danger-text">
                                Once you delete your account, there is no going back. This will permanently delete your account, 
                                order history, and all associated data.
                            </p>
                            <button class="btn btn-danger" onclick="confirmDelete()">
                                <i class="fas fa-trash"></i> Delete My Account
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2024 Voltra Tech. All rights reserved. | Privacy Policy | Terms of Service</p>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/js/all.min.js"></script>
    <script>
        function showSection(sectionId) {
            // Hide all sections
            document.querySelectorAll('.section').forEach(section => {
                section.classList.remove('active');
            });

            // Remove active class from all nav items
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });

            // Show selected section
            document.getElementById(sectionId).classList.add('active');

            // Add active class to clicked nav item
            event.target.classList.add('active');
        }

        function confirmDelete() {
            if (confirm('Are you sure you want to delete your account? This action cannot be undone.')) {
                alert('Account deletion would be processed here. In a real application, this would delete your account.');
            }
        }

        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const passwordForm = document.querySelector('form[action=""]');
            if (passwordForm) {
                passwordForm.addEventListener('submit', function(e) {
                    const newPassword = document.getElementById('new_password').value;
                    const confirmPassword = document.getElementById('confirm_password').value;
                    
                    if (newPassword !== confirmPassword) {
                        e.preventDefault();
                        alert('New passwords do not match!');
                    }
                });
            }

            // Ethiopian phone number formatting
            const phoneInput = document.getElementById('phone');
            if (phoneInput) {
                phoneInput.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/\D/g, '');
                    
                    // Ethiopian phone number format: +251 XX XXX XXXX
                    if (value.length > 0) {
                        if (value.startsWith('251')) {
                            value = value.substring(3);
                        }
                        
                        if (value.length <= 2) {
                            value = `+251 ${value}`;
                        } else if (value.length <= 5) {
                            value = `+251 ${value.slice(0, 2)} ${value.slice(2)}`;
                        } else if (value.length <= 8) {
                            value = `+251 ${value.slice(0, 2)} ${value.slice(2, 5)} ${value.slice(5)}`;
                        } else {
                            value = `+251 ${value.slice(0, 2)} ${value.slice(2, 5)} ${value.slice(5, 9)}`;
                        }
                    }
                    e.target.value = value;
                });
            }
        });
    </script>
</body>
</html>
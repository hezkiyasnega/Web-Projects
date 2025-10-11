<?php
// employee_login.php
session_start();
require_once "db_connect.php";

// Debug session data
error_log("Session data: " . print_r($_SESSION, true));

// Redirect if already logged in as employee
if (isset($_SESSION['employee_id'])) {
    error_log("Redirecting to delivery_management.php - employee already logged in");
    header('Location: delivery_management.php');
    exit;
}

// Only redirect customers if they're not trying to access employee portal
if (isset($_SESSION['user_id']) && !isset($_GET['force_employee'])) {
    error_log("Redirecting to index.php - customer logged in");
    header('Location: index.php');
    exit;
}

$error = "";
$shop_name = "VOLTRA";

// Handle employee login
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Validate and sanitize inputs
    $employee_code = isset($_POST['employee_code']) ? trim($_POST['employee_code']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    // Basic validation
    if (empty($employee_code) || empty($password)) {
        $error = "Employee code and password are required.";
    } else {
        // Validate employee code format (alphanumeric, 3-20 chars)
        if (!preg_match('/^[A-Z0-9]{3,20}$/', $employee_code)) {
            $error = "Invalid employee code format.";
        } else {
            // Check employee credentials with prepared statement
            $stmt = $conn->prepare("SELECT id, employee_code, name, email, password, role, department, is_active FROM employees WHERE employee_code = ?");
            
            if (!$stmt) {
                $error = "Database error. Please try again later.";
                error_log("Prepare failed: " . $conn->error);
            } else {
                $stmt->bind_param("s", $employee_code);
                
                if (!$stmt->execute()) {
                    $error = "Database error. Please try again later.";
                    error_log("Execute failed: " . $stmt->error);
                } else {
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows === 1) {
                        $employee = $result->fetch_assoc();
                        
                        // Check if employee is active
                        if (!$employee['is_active']) {
                            $error = "Your account has been deactivated. Please contact administration.";
                        } elseif (password_verify($password, $employee['password'])) {
                            // Regenerate session ID to prevent session fixation
                            session_regenerate_id(true);
                            
                            // Login successful - set session variables
                            $_SESSION['employee_id'] = $employee['id'];
                            $_SESSION['employee_code'] = $employee['employee_code'];
                            $_SESSION['employee_name'] = $employee['name'];
                            $_SESSION['employee_email'] = $employee['email'];
                            $_SESSION['employee_role'] = $employee['role'];
                            $_SESSION['employee_department'] = $employee['department'];
                            $_SESSION['employee_login_time'] = time();
                            $_SESSION['login_type'] = 'employee';
                            
                            // Clear any customer session data
                            unset($_SESSION['user_id']);
                            unset($_SESSION['username']);
                            unset($_SESSION['email']);
                            
                            error_log("Employee login successful: " . $employee_code);
                            
                            // Redirect based on role
                            if (in_array($employee['role'], ['admin', 'manager', 'delivery'])) {
                                header("Location: delivery_management.php");
                                exit();
                            } else {
                                header("Location: employee_dashboard.php");
                                exit();
                            }
                        } else {
                            $error = "Invalid employee code or password.";
                            // Log failed login attempt
                            error_log("Failed login attempt for employee code: " . $employee_code);
                        }
                    } else {
                        $error = "Invalid employee code or password.";
                    }
                }
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($shop_name); ?> - Employee Login</title>
<style>
:root {
    --primary-blue: #0077c9;
    --hover-blue: #00569a;
    --background-color: #f4f6f8;
    --card-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    --form-border: #ddd;
    --error-color: #d32f2f;
    --success-color: #2e7d32;
    --employee-color: #ff6b35;
}
* {
    box-sizing: border-box;
}
body {
    font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    margin: 0;
    padding: 20px;
    line-height: 1.6;
}
.login-container {
    width: 100%;
    max-width: 420px;
    background-color: #ffffff;
    padding: 40px 30px;
    border-radius: 12px;
    box-shadow: var(--card-shadow);
    position: relative;
}
.employee-badge {
    background: var(--employee-color);
    color: white;
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    position: absolute;
    top: -10px;
    right: 20px;
}
.logo {
    font-size: 32px;
    font-weight: 900;
    color: var(--primary-blue);
    letter-spacing: 3px;
    margin-bottom: 30px;
    text-align: center;
    text-transform: uppercase;
    position: relative;
}
.logo span {
    color: #444;
    font-weight: 300;
}
h2 {
    font-size: 24px;
    color: #333;
    margin-bottom: 10px;
    font-weight: 600;
    text-align: center;
}
.subtitle {
    color: #666;
    text-align: center;
    margin-bottom: 30px;
    font-size: 14px;
}
.input-group {
    margin-bottom: 20px;
    text-align: left;
}
label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #555;
    margin-bottom: 6px;
}
input[type="text"], input[type="password"] {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--form-border);
    border-radius: 6px;
    font-size: 16px;
    box-sizing: border-box;
    transition: border-color 0.3s, box-shadow 0.3s;
}
input:focus {
    border-color: var(--employee-color);
    box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.2);
    outline: none;
}
.submit-btn {
    width: 100%;
    padding: 14px;
    background-color: var(--employee-color);
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 17px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.3s, transform 0.1s;
    margin-top: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.submit-btn:hover {
    background-color: #e55a2b;
    transform: translateY(-1px);
}
.submit-btn:active {
    transform: translateY(0);
}
.submit-btn:disabled {
    background-color: #cccccc;
    cursor: not-allowed;
    transform: none;
}
.link-text {
    margin-top: 30px;
    font-size: 14px;
    text-align: center;
    color: #666;
}
.link-text a {
    color: var(--employee-color);
    text-decoration: none;
    font-weight: 500;
    transition: color 0.3s;
}
.link-text a:hover {
    color: #e55a2b;
    text-decoration: underline;
}
.error-text {
    color: var(--error-color);
    margin-bottom: 20px;
    text-align: center;
    padding: 12px;
    background-color: #ffebee;
    border: 1px solid #ffcdd2;
    border-radius: 6px;
    font-size: 14px;
}
.demo-accounts {
    background: #f8f9fa;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 15px;
    margin-top: 20px;
    font-size: 12px;
}
.demo-title {
    font-weight: 600;
    color: #374151;
    margin-bottom: 8px;
}
.demo-account {
    margin-bottom: 5px;
    color: #6b7280;
}
.employee-portal {
    text-align: center;
    margin-bottom: 20px;
}
.portal-icon {
    font-size: 3rem;
    color: var(--employee-color);
    margin-bottom: 10px;
}
.password-toggle {
    position: relative;
}
.toggle-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #666;
    cursor: pointer;
    font-size: 14px;
}
.loading {
    display: none;
}
.customer-notice {
    background: #e3f2fd;
    border: 1px solid #bbdefb;
    border-radius: 6px;
    padding: 12px;
    margin-bottom: 20px;
    font-size: 14px;
    color: #1565c0;
}
.force-login-btn {
    background: none;
    border: none;
    color: var(--employee-color);
    text-decoration: underline;
    cursor: pointer;
    font-weight: 500;
}
</style>
</head>
<body>
<div class="login-container">
    <div class="employee-badge">EMPLOYEE PORTAL</div>
    
    <div class="employee-portal">
        <div class="portal-icon">
            <i class="fas fa-user-tie"></i>
        </div>
    </div>
    
    <div class="logo"><?php echo htmlspecialchars($shop_name); ?><span>.TECH</span></div>
    
    <h2>Employee Portal</h2>
    <p class="subtitle">Access your delivery management dashboard</p>

    <?php if (isset($_SESSION['user_id'])): ?>
        <div class="customer-notice">
            <i class="fas fa-info-circle"></i> 
            You are currently logged in as a customer. 
            <br>
            <form method="GET" style="display: inline;">
                <button type="submit" name="force_employee" value="1" class="force-login-btn">
                    Continue to Employee Login →
                </button>
            </form>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="error-text">
            <i class="fas fa-exclamation-circle"></i> 
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="" id="loginForm">
        <div class="input-group">
            <label for="employee_code">Employee Code</label>
            <input type="text" id="employee_code" name="employee_code" placeholder="EMP001" required 
                   value="<?php echo isset($_POST['employee_code']) ? htmlspecialchars($_POST['employee_code']) : ''; ?>"
                   pattern="[A-Z0-9]{3,20}" 
                   title="Employee code must be 3-20 uppercase letters and numbers">
        </div>

        <div class="input-group password-toggle">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter your password" required
                   minlength="6">
            <button type="button" class="toggle-password" id="togglePassword">
                <i class="fas fa-eye"></i>
            </button>
        </div>

        <button type="submit" class="submit-btn" id="submitBtn">
            <i class="fas fa-sign-in-alt"></i> 
            <span id="btnText">Sign In to Employee Portal</span>
            <div class="loading" id="loadingSpinner">
                <i class="fas fa-spinner fa-spin"></i>
            </div>
        </button>
    </form>

    <div class="demo-accounts">
        <div class="demo-title">Demo Employee Accounts:</div>
        <div class="demo-account"><strong>EMP001</strong> - Admin (Password: password)</div>
        <div class="demo-account"><strong>EMP002</strong> - Delivery Manager (Password: password)</div>
        <div class="demo-account"><strong>EMP003</strong> - Delivery Staff (Password: password)</div>
    </div>

    <p class="link-text">
        Customer? <a href="login.php">Customer Login</a> | 
        <a href="logout.php">Logout All Sessions</a>
    </p>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/js/all.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const employeeCodeInput = document.getElementById('employee_code');
    const passwordInput = document.getElementById('password');
    const togglePasswordBtn = document.getElementById('togglePassword');
    const loginForm = document.getElementById('loginForm');
    const submitBtn = document.getElementById('submitBtn');
    const btnText = document.getElementById('btnText');
    const loadingSpinner = document.getElementById('loadingSpinner');

    // Auto-capitalize employee code
    employeeCodeInput.addEventListener('input', function() {
        this.value = this.value.toUpperCase();
    });

    // Toggle password visibility
    togglePasswordBtn.addEventListener('click', function() {
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
    });

    // Form validation and submission
    loginForm.addEventListener('submit', function(e) {
        const employeeCode = employeeCodeInput.value.trim();
        const password = passwordInput.value;
        
        // Basic client-side validation
        if (!/^[A-Z0-9]{3,20}$/.test(employeeCode)) {
            e.preventDefault();
            alert('Please enter a valid employee code (3-20 uppercase letters and numbers)');
            employeeCodeInput.focus();
            return false;
        }
        
        if (password.length < 6) {
            e.preventDefault();
            alert('Password must be at least 6 characters long');
            passwordInput.focus();
            return false;
        }

        // Show loading state
        btnText.style.display = 'none';
        loadingSpinner.style.display = 'block';
        submitBtn.disabled = true;
        
        // Form will submit normally
        return true;
    });

    // Remove loading state if form validation fails and page doesn't redirect
    window.addEventListener('pageshow', function() {
        btnText.style.display = 'block';
        loadingSpinner.style.display = 'none';
        submitBtn.disabled = false;
    });

    // Focus on employee code field when page loads
    employeeCodeInput.focus();
});
</script>
</body>
</html>
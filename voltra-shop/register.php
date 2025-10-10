<?php
// register.php
session_start();
header('Content-Type: text/html; charset=utf-8');

// Database connection (same as your login.php)
$host = "localhost";
$user = "root";
$password = "";
$dbname = "voltra_db";

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables
$error = "";
$shop_name = "VOLTRA"; // Changed to match your login page

// --- HANDLE FORM SUBMISSION ---
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $zip_code = trim($_POST['zip_code']);
    $country = trim($_POST['country']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Basic validation
    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error = "Name, email, phone and password are required fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if email already exists
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            $error = "This email is already registered.";
            $check_stmt->close();
        } else {
            $check_stmt->close();
            
            // Hash password for security
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Prepared statement for safe insertion with all fields
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, address, city, zip_code, country) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt) {
                die("Prepare failed: " . $conn->error);
            }

            $stmt->bind_param("ssssssss", $name, $email, $hashed_password, $phone, $address, $city, $zip_code, $country);

            if ($stmt->execute()) {
                // Registration successful - redirect to login with success message
                $_SESSION['registration_success'] = true;
                header("Location: login.php?registered=true");
                exit();
            } else {
                $error = "Registration failed. Please try again. Error: " . $stmt->error;
            }

            $stmt->close();
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($shop_name); ?> - Create Account</title>
<style>
:root {
    --primary-blue: #0077c9;
    --hover-blue: #00569a;
    --background-color: #f4f6f8;
    --card-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    --form-border: #ddd;
    --error-color: #d32f2f;
    --success-color: #2e7d32;
}
body {
    font-family: 'Inter', sans-serif;
    background-color: var(--background-color);
    display: flex;
    flex-direction: column;
    align-items: center;
    padding-top: 50px;
    margin: 0;
    min-height: 100vh;
}
.logo {
    font-size: 32px;
    font-weight: 900;
    color: var(--primary-blue);
    letter-spacing: 3px;
    margin-bottom: 30px;
    text-transform: uppercase;
}
.logo span {
    color: #444;
    font-weight: 300;
}
.register-container {
    width: 100%;
    max-width: 500px;
    background-color: #ffffff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: var(--card-shadow);
}
h2 {
    font-size: 24px;
    color: #333;
    margin-bottom: 25px;
    font-weight: 600;
    text-align: center;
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
input[type="text"], input[type="email"], input[type="password"], input[type="tel"], select {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--form-border);
    border-radius: 6px;
    font-size: 16px;
    box-sizing: border-box;
    transition: border-color 0.3s, box-shadow 0.3s;
}
input:focus, select:focus {
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 3px rgba(0,119,201,0.2);
    outline: none;
}
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}
.submit-btn {
    width: 100%;
    padding: 14px;
    background-color: var(--primary-blue);
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 17px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.3s, transform 0.1s;
    margin-top: 10px;
}
.submit-btn:hover {
    background-color: var(--hover-blue);
}
.submit-btn:active {
    transform: scale(0.98);
}
.link-text {
    margin-top: 30px;
    font-size: 14px;
    text-align: center;
    color: #666;
}
.link-text a {
    color: var(--primary-blue);
    text-decoration: none;
    font-weight: 500;
    transition: color 0.3s;
}
.link-text a:hover {
    color: var(--hover-blue);
    text-decoration: underline;
}
.info-text {
    font-size: 13px;
    color: var(--primary-blue);
    margin-top: -10px;
    margin-bottom: 20px;
    font-style: italic;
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
.success-text {
    color: var(--success-color);
    margin-bottom: 20px;
    text-align: center;
    padding: 12px;
    background-color: #e8f5e9;
    border: 1px solid #c8e6c9;
    border-radius: 6px;
    font-size: 14px;
}
.password-strength {
    font-size: 12px;
    margin-top: 5px;
}
.weak { color: #f44336; }
.medium { color: #ff9800; }
.strong { color: #4caf50; }
.required {
    color: var(--error-color);
}
.optional {
    color: #666;
    font-style: italic;
    font-weight: normal;
}
.section-title {
    font-size: 18px;
    font-weight: 600;
    color: #333;
    margin: 25px 0 15px 0;
    padding-bottom: 8px;
    border-bottom: 2px solid var(--primary-blue);
}
@media (max-width: 600px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    .register-container {
        margin: 20px;
        padding: 20px;
    }
}
</style>
</head>
<body>
<h1 class="logo"><?php echo htmlspecialchars($shop_name); ?><span>.TECH</span></h1>
<div class="register-container">
    <h2>Create Your <?php echo htmlspecialchars($shop_name); ?> Account</h2>

    <?php 
    if (!empty($error)) { 
        echo "<div class='error-text'>" . htmlspecialchars($error) . "</div>"; 
    }
    ?>

    <!-- Fixed: form submits to same file -->
    <form method="POST" action="">
        <h3 class="section-title">Personal Information</h3>
        
        <div class="input-group">
            <label for="name">Full Name <span class="required">*</span></label>
            <input type="text" id="name" name="name" placeholder="First and Last Name" required 
                   value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
        </div>

        <div class="input-group">
            <label for="email">Email Address <span class="required">*</span></label>
            <input type="email" id="email" name="email" placeholder="you@example.com" required
                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </div>

        <div class="input-group">
            <label for="phone">Phone Number <span class="required">*</span></label>
            <input type="tel" id="phone" name="phone" placeholder="+251 91 234 5678" required
                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
        </div>

        <h3 class="section-title">Address Information</h3>
        
        <div class="input-group">
            <label for="address">Street Address <span class="optional">(optional)</span></label>
            <input type="text" id="address" name="address" placeholder="Bole Road, House No. 123"
                   value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>">
        </div>

        <div class="form-row">
            <div class="input-group">
                <label for="city">City <span class="optional">(optional)</span></label>
                <input type="text" id="city" name="city" placeholder="Addis Ababa" value="Addis Ababa"
                       value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : 'Addis Ababa'; ?>">
            </div>
            
            <div class="input-group">
                <label for="zip_code">ZIP/Postal Code <span class="optional">(optional)</span></label>
                <input type="text" id="zip_code" name="zip_code" placeholder="1000"
                       value="<?php echo isset($_POST['zip_code']) ? htmlspecialchars($_POST['zip_code']) : ''; ?>">
            </div>
        </div>

        <div class="input-group">
            <label for="country">Country <span class="optional">(auto-filled)</span></label>
            <input type="text" id="country" name="country" value="Ethiopia" readonly
                   style="background-color: #f5f5f5; color: #666;">
        </div>

        <h3 class="section-title">Security</h3>

        <div class="input-group">
            <label for="password">Password <span class="required">*</span></label>
            <input type="password" id="password" name="password" placeholder="At least 8 characters" required minlength="8">
            <div id="password-strength" class="password-strength"></div>
        </div>
        <p class="info-text">Password must be at least 8 characters long</p>

        <div class="input-group">
            <label for="confirm_password">Confirm Password <span class="required">*</span></label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter your password" required minlength="8">
            <div id="password-match" class="password-strength"></div>
        </div>

        <button type="submit" class="submit-btn">Create Your <?php echo htmlspecialchars($shop_name); ?> Account</button>
    </form>

    <p class="link-text">
        Already have an account? <a href="login.php">Sign in</a>
    </p>
</div>

<script>
// Password strength indicator
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strengthText = document.getElementById('password-strength');
    
    if (password.length === 0) {
        strengthText.textContent = '';
        strengthText.className = 'password-strength';
        return;
    }
    
    let strength = 'weak';
    let className = 'weak';
    
    if (password.length >= 12) {
        strength = 'strong';
        className = 'strong';
    } else if (password.length >= 8) {
        strength = 'medium';
        className = 'medium';
    }
    
    strengthText.textContent = `Password strength: ${strength}`;
    strengthText.className = `password-strength ${className}`;
});

// Password match indicator
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirmPassword = this.value;
    const matchText = document.getElementById('password-match');
    
    if (confirmPassword.length === 0) {
        matchText.textContent = '';
        matchText.className = 'password-strength';
        return;
    }
    
    if (password === confirmPassword) {
        matchText.textContent = '✓ Passwords match';
        matchText.className = 'password-strength strong';
    } else {
        matchText.textContent = '✗ Passwords do not match';
        matchText.className = 'password-strength weak';
    }
});

// Ethiopian phone number formatting
document.getElementById('phone').addEventListener('input', function(e) {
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

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const phone = document.getElementById('phone').value;
    
    // Phone validation for Ethiopia
    const phoneRegex = /^\+251\s[1-9][0-9]\s[0-9]{3}\s[0-9]{4}$/;
    if (!phoneRegex.test(phone)) {
        e.preventDefault();
        alert('Please enter a valid Ethiopian phone number (e.g., +251 91 234 5678)');
        return false;
    }
    
    if (password.length < 8) {
        e.preventDefault();
        alert('Password must be at least 8 characters long');
        return false;
    }
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match');
        return false;
    }
});

// Set default values on page load
document.addEventListener('DOMContentLoaded', function() {
    // Set country to Ethiopia
    document.getElementById('country').value = 'Ethiopia';
    
    // Set city to Addis Ababa if empty
    const cityField = document.getElementById('city');
    if (!cityField.value) {
        cityField.value = 'Addis Ababa';
    }
    
    // Format phone placeholder for Ethiopia
    document.getElementById('phone').placeholder = '+251 91 234 5678';
});
</script>
</body>
</html>
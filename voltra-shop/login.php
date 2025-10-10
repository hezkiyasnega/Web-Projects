<?php
session_start();

// Database connection
$host = "localhost";
$user = "root";
$password = "";
$dbname = "voltra_db";

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$login_error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Validate and sanitize input
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $password_input = trim($_POST['password']);
    
    // Basic validation
    if (empty($email) || empty($password_input)) {
        $login_error = "Please enter both email and password";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $login_error = "Invalid email format";
    } else {
        // Prepare statement to get user data including ID
        $stmt = $conn->prepare("SELECT id, password FROM users WHERE email = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows === 1) {
                $stmt->bind_result($user_id, $password_db);
                $stmt->fetch();
                
                if (password_verify($password_input, $password_db)) {
                    // Regenerate session ID for security
                    session_regenerate_id(true);
                    
                    // Store user info in session
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['user_email'] = $email;
                    $_SESSION['logged_in'] = true;
                    
                    // Clear any old session data
                    session_write_close();
                    
                    // Redirect to mock5.html
                    header("Location: mock5.html");
                    exit();
                } else {
                    $login_error = "Incorrect email or password";
                }
            } else {
                $login_error = "Incorrect email or password"; // Generic message for security
            }
            $stmt->close();
        } else {
            $login_error = "Database error. Please try again.";
        }
    }
}

$conn->close();

$shop_name = "VOLTRA";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($shop_name); ?> - Sign In</title>
<style>
    :root {
        --primary-blue: #0077c9;
        --hover-blue: #00569a;
        --background-color: #f4f6f8;
        --card-shadow: 0 8px 25px rgba(0,0,0,0.15);
        --error-color: #d32f2f;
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
        text-shadow: 1px 1px 3px rgba(0,0,0,0.1);
    }
    .logo span { color: #444; font-weight: 300; }
    .login-container {
        width: 100%;
        max-width: 400px;
        background-color: #fff;
        padding: 30px;
        border-radius: 12px;
        box-shadow: var(--card-shadow);
        text-align: center;
    }
    h2 { font-size: 24px; color: #333; margin-bottom: 25px; font-weight: 600; }
    .input-group { margin-bottom: 20px; text-align: left; }
    label { display: block; font-size: 14px; font-weight: 600; color: #555; margin-bottom: 6px; }
    input[type="email"], input[type="password"] {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 6px;
        box-sizing: border-box;
        font-size: 16px;
        transition: border-color 0.3s, box-shadow 0.3s;
    }
    input[type="email"]:focus, input[type="password"]:focus {
        border-color: var(--primary-blue);
        box-shadow: 0 0 0 3px rgba(0,119,201,0.2);
        outline: none;
    }
    .submit-btn {
        width: 100%;
        padding: 12px;
        background-color: var(--primary-blue);
        color: white;
        border: none;
        border-radius: 6px;
        font-size: 17px;
        font-weight: 600;
        cursor: pointer;
        margin-top: 15px;
        transition: background-color 0.3s, transform 0.1s;
    }
    .submit-btn:hover { background-color: var(--hover-blue); }
    .submit-btn:active { transform: scale(0.99); }
    .submit-btn:disabled { 
        background-color: #ccc; 
        cursor: not-allowed; 
    }
    .link-text { margin-top: 25px; font-size: 14px; color: #666; }
    .link-text a { color: var(--primary-blue); text-decoration: none; font-weight: 500; transition: color 0.3s; }
    .link-text a:hover { color: var(--hover-blue); text-decoration: underline; }
    .error { 
        color: var(--error-color); 
        margin-bottom: 15px; 
        padding: 10px;
        background-color: #ffebee;
        border: 1px solid #ffcdd2;
        border-radius: 4px;
        font-size: 14px;
    }
    .success {
        color: #2e7d32;
        margin-bottom: 15px;
        padding: 10px;
        background-color: #e8f5e9;
        border: 1px solid #c8e6c9;
        border-radius: 4px;
        font-size: 14px;
    }
</style>
</head>
<body>

<h1 class="logo"><?php echo htmlspecialchars($shop_name); ?><span>.TECH</span></h1>

<div class="login-container">
    <h2>Access Your Account</h2>

    <?php 
    // Display login error
    if($login_error) echo "<div class='error'>" . htmlspecialchars($login_error) . "</div>"; 
    
    // Display success message if redirected from registration
    if(isset($_GET['registered']) && $_GET['registered'] === 'true') {
        echo "<div class='success'>Registration successful! Please sign in.</div>";
    }
    
    // Display logout message
    if(isset($_GET['logout']) && $_GET['logout'] === 'true') {
        echo "<div class='success'>You have been successfully logged out.</div>";
    }
    ?>

    <form method="POST" action="">
        <div class="input-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" 
                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                   placeholder="you@example.com" required autocomplete="email">
        </div>
        <div class="input-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" 
                   placeholder="••••••••" required autocomplete="current-password">
        </div>
        <button type="submit" class="submit-btn">Sign In</button>
    </form>

    <p class="link-text"><a href="forgot_password.php">Trouble signing in? (Forgot Password)</a></p>
    <p class="link-text">
        New to <?php echo htmlspecialchars($shop_name); ?>? <a href="register.php">Create Your Account</a>
    </p>
</div>

<script>
// Client-side validation
document.querySelector('form').addEventListener('submit', function(e) {
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    
    if (!email || !password) {
        e.preventDefault();
        alert('Please fill in all fields');
        return false;
    }
    
    if (!email.includes('@')) {
        e.preventDefault();
        alert('Please enter a valid email address');
        return false;
    }
});
</script>

</body>
</html>
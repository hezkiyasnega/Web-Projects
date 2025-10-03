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
    $email = trim($_POST['email']);
    $password_input = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT password FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($password_db);
        $stmt->fetch();

        if (password_verify($password_input, $password_db)) {
            $_SESSION['user_email'] = $email;
            header("Location: main_page/mock3.html");
            exit();
        } else {
            $login_error = "Incorrect password";
        }
    } else {
        $login_error = "Email not found";
    }

    $stmt->close();
}

$conn->close();

$shop_name = "VOLTRA";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $shop_name; ?> - Sign In</title>
<style>
    :root {
        --primary-blue: #0077c9;
        --hover-blue: #00569a;
        --background-color: #f4f6f8;
        --card-shadow: 0 8px 25px rgba(0,0,0,0.15);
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
    .link-text { margin-top: 25px; font-size: 14px; color: #666; }
    .link-text a { color: var(--primary-blue); text-decoration: none; font-weight: 500; transition: color 0.3s; }
    .link-text a:hover { color: var(--hover-blue); text-decoration: underline; }
    .error { color: red; margin-bottom: 15px; }
</style>
</head>
<body>

<h1 class="logo"><?php echo $shop_name; ?><span>.TECH</span></h1>

<div class="login-container">
    <h2>Access Your Account</h2>

    <?php if($login_error) echo "<div class='error'>$login_error</div>"; ?>

    <form method="POST">
        <div class="input-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="you@example.com" required>
        </div>
        <div class="input-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="••••••••" required>
        </div>
        <button type="submit" class="submit-btn">Sign In</button>
    </form>

    <p class="link-text"><a href="#">Trouble signing in? (Forgot Password)</a></p>
    <p class="link-text">
        New to <?php echo $shop_name; ?>? <a href="register.php">Create Your Account</a>
    </p>
</div>

</body>
</html>

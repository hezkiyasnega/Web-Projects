<?php
// register.php
header('Content-Type: text/html; charset=utf-8');

require_once "db_connect.php";

// --- HANDLE FORM SUBMISSION ---
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Basic validation
    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Hash password for security
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Prepared statement for safe insertion
        $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param("sss", $name, $email, $hashed_password);

        if ($stmt->execute()) {
            // Redirect to verify.php after registration
            header("Location: login.php");
            exit();
        } else {
            $error = "Error: " . $stmt->error;
        }

        $stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $shop_name; ?> - Create Account</title>
<style>
:root {
    --primary-blue: #0077c9;
    --hover-blue: #00569a;
    --background-color: #f4f6f8;
    --card-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    --form-border: #ddd;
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
    max-width: 400px;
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
}
label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #555;
    margin-bottom: 6px;
}
input[type="text"], input[type="email"], input[type="password"] {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--form-border);
    border-radius: 6px;
    font-size: 16px;
}
input:focus {
    border-color: var(--primary-blue);
    outline: none;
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
}
.submit-btn:hover {
    background-color: var(--hover-blue);
}
.link-text {
    margin-top: 30px;
    font-size: 14px;
    text-align: center;
}
.link-text a {
    color: var(--primary-blue);
    text-decoration: none;
}
.link-text a:hover {
    text-decoration: underline;
}
.info-text {
    font-size: 13px;
    color: #0077c9;
    margin-top: -10px;
    margin-bottom: 20px;
}
.error-text {
    color: red;
    margin-bottom: 20px;
    text-align: center;
}
</style>
</head>
<body>
<h1 class="logo"><?php echo $shop_name; ?><span>.TECH</span></h1>
<div class="register-container">
    <h2>Create Your <?php echo $shop_name; ?> Account</h2>

    <?php if (!empty($error)) { echo "<p class='error-text'>$error</p>"; } ?>

    <form action="login.php" method="POST">
        <div class="input-group">
            <label for="name">Your Name</label>
            <input type="text" id="name" name="name" placeholder="First and Last Name" required>
        </div>

        <div class="input-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="you@example.com" required>
        </div>

        <div class="input-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="At least 8 characters" required minlength="8">
        </div>
        <p class="info-text">Passwords must be at least 8 characters long.</p>

        <div class="input-group">
            <label for="confirm_password">Re-enter Password</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter password" required minlength="8">
        </div>

        <button type="submit" class="submit-btn">Create Your <?php echo $shop_name; ?> Account</button>
    </form>

    <p class="link-text">
        Already have an account? <a href="login.php">Sign in</a>
    </p>
</div>
</body>
</html>

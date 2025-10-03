<?php
// PHP script to handle login form submission, simulate database lookup,
// verify the password, and redirect to mock3.html on success.

// Ensure the request method is POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    // Redirect to the login form if accessed directly
    header("Location: voltra_login.php");
    exit;
}

// -----------------------------------------------------------
// 1. Data Retrieval and Sanitization
// -----------------------------------------------------------
$submitted_email = $_POST['email'] ?? '';
$submitted_password = $_POST['password'] ?? '';
$shop_name = "VOLTRA";

// Sanitize the email input
$safe_email = filter_var($submitted_email, FILTER_SANITIZE_EMAIL);


// -----------------------------------------------------------
// 2. Database Interaction Simulation
// -----------------------------------------------------------

// CONCEPTUAL DATABASE CONNECTION AND QUERY (For XAMPP/MySQL)

$servername = "localhost";
$username = "root";
$db_password = "";
$dbname = "voltra_shop"; 

try {
    // 1. Connect to the database
    $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $db_password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 2. Prepare statement to retrieve user data (including hashed password) by email
    $sql = "SELECT id, password FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$safe_email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $is_login_successful = false;
    if ($user && password_verify($submitted_password, $user['password'])) {
        // Success: Password matches the hash in the database
        // In a real application, you would start a session here.
        $is_login_successful = true;
    } 

} catch(PDOException $e) {
    // Database connection or query error
    // In a real app, log the error and display a generic message
    $is_login_successful = false; 
    // error_log("DB Error: " . $e->getMessage());
}


// -----------------------------------------------------------
// 2. SIMULATION FOR CANVAS (Use hardcoded credentials for testing)
// -----------------------------------------------------------
// Simulates the hash that would be stored in the database for 'password123'
$SIMULATED_HASH = password_hash("password123", PASSWORD_DEFAULT); 

if ($safe_email === "test@voltra.com") {
    // Check if the submitted password matches the simulated hash securely
    $is_login_successful = password_verify($submitted_password, $SIMULATED_HASH);
} else {
    // Any other email fails the initial lookup check
    $is_login_successful = false;
}


// -----------------------------------------------------------
// 3. Redirection Logic
// -----------------------------------------------------------

if ($is_login_successful) {
    // Success: Redirect to the requested success page
    header("Location: mock3.html");
    exit;
}

// If we reach here, login failed. Display error message.
$error_message = "Wrong email or password. Please try again.";

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $shop_name; ?> - Login Failed</title>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f4f6f8; text-align: center; padding-top: 50px; }
        .error-box { max-width: 400px; margin: 50px auto; padding: 40px; background-color: #ffffff; border-radius: 12px; box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15); border-left: 5px solid #cc0000; }
        h2 { color: #cc0000; margin-bottom: 20px; font-size: 24px; }
        p { color: #666; margin-bottom: 30px; font-size: 16px; }
        .back-link { color: #0077c9; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div class="error-box">
        <h2>Authentication Failed</h2>
        <p><?php echo htmlspecialchars($error_message); ?></p>
        <p>
            You can return to the <a href="voltra_login.php" class="back-link">Sign In Page</a>.
        </p>
        <p style="font-size: 13px; color: #999;">
            (Hint for testing: Try **test@voltra.com** and **password123**)
        </p>
    </div>
</body>
</html>
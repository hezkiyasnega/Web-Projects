<?php
// PHP script to output the HTML structure for a "Voltra Online Tech Shop" email verification page.

// Set the content type to HTML
header('Content-Type: text/html; charset=utf-8');

// Define the shop name and a placeholder email address
$shop_name = "VOLTRA";
// In a real app, this would be retrieved from a session or query parameter
$user_email = "user@example.com"; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $shop_name; ?> - Verify Email</title>
    <style>
        /* Define color variables for easy theming */
        :root {
            --primary-blue: #0077c9; /* A professional, techy blue */
            --hover-blue: #00569a;
            --background-color: #f4f6f8;
            --card-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            --form-border: #ddd;
        }

        /* Basic Styling for a Clean Tech Shop Look */
        body { 
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--background-color); 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
            padding-top: 50px; 
            margin: 0;
            min-height: 100vh;
        }
        
        /* Styled Text Logo */
        .logo { 
            font-size: 32px; 
            font-weight: 900;
            color: var(--primary-blue);
            letter-spacing: 3px;
            margin-bottom: 30px; 
            text-transform: uppercase;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.1);
        }

        .logo span {
            color: #444;
            font-weight: 300;
        }

        .verify-container { 
            width: 100%; 
            max-width: 400px; 
            background-color: #ffffff; 
            padding: 30px; 
            border-radius: 12px; 
            box-shadow: var(--card-shadow); 
            text-align: left; 
        }
        h2 { 
            font-size: 24px; 
            color: #333; 
            margin-bottom: 20px; 
            font-weight: 600;
        }
        .instruction-text {
            font-size: 14px;
            line-height: 1.5;
            color: #666;
            margin-bottom: 30px;
        }
        .instruction-text a {
            color: var(--primary-blue);
            text-decoration: none;
        }
        .instruction-text a:hover {
            text-decoration: underline;
        }
        .input-group { 
            margin-bottom: 25px; 
        }
        label { 
            display: block; 
            font-size: 14px; 
            font-weight: 600; 
            color: #555; 
            margin-bottom: 6px; 
        }
        input[type="text"] { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid var(--form-border); 
            border-radius: 6px; 
            box-sizing: border-box; 
            font-size: 16px; 
            transition: border-color 0.3s, box-shadow 0.3s; 
            text-align: center; /* Center the security code input */
        }
        input:focus { 
            border-color: var(--primary-blue); 
            box-shadow: 0 0 0 3px rgba(0, 119, 201, 0.2);
            outline: none; 
        }
        .verify-btn { 
            width: 100%; 
            padding: 14px; 
            /* Yellow/Gold color for verification buttons, common in e-commerce */
            background-color: #ffc107; 
            color: #333; 
            border: 1px solid #ffaa00;
            border-radius: 6px; 
            font-size: 17px; 
            font-weight: 600; 
            cursor: pointer; 
            transition: background-color 0.3s, transform 0.1s; 
        }
        .verify-btn:hover { 
            background-color: #ffb300; 
        }
        .resend-link {
            display: block;
            margin-top: 20px;
            text-align: left;
        }
        .resend-link a {
            color: var(--primary-blue); 
            text-decoration: none; 
            font-size: 14px;
            font-weight: 500;
        }
        .resend-link a:hover {
            text-decoration: underline;
        }
        /* Message Box Styling */
        #message-box {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 14px;
            text-align: center;
            display: none; /* Hidden by default */
        }
        .success {
            background-color: #e6ffed;
            color: #1a7e39;
            border: 1px solid #38c172;
        }
        .error {
            background-color: #ffe6e6;
            color: #cc0000;
            border: 1px solid #ff3d3d;
        }
    </style>
</head>
<body>

    <!-- Logo Display -->
    <h1 class="logo"><?php echo $shop_name; ?><span>.TECH</span></h1>
    
    <div class="verify-container">
        <h2>Verify Email Address</h2>
        
        <!-- Message Box Area -->
        <div id="message-box"></div>

        <p class="instruction-text">
            To verify your email, we've sent a One Time Password (OTP) to 
            <strong><?php echo htmlspecialchars($user_email); ?></strong>. 
            <a href="voltra_register.php">(Change)</a>
        </p>
        
        <form id="verification-form" action="#" method="POST">
            
            <div class="input-group">
                <label for="security_code">Enter security code</label>
                <!-- Retaining validation for good practice -->
                <input type="text" id="security_code" name="security_code" required maxlength="6" pattern="[0-9]{6}" placeholder="------">
            </div>
            
            <button type="submit" class="verify-btn">Verify</button>
        </form>

        <p class="resend-link">
            <a href="resend_code.php">Resend code</a>
        </p>
    </div>

    <script>
        document.getElementById('verification-form').addEventListener('submit', function(event) {
            event.preventDefault(); // Stop the default form submission

            const codeInput = document.getElementById('security_code');
            const messageBox = document.getElementById('message-box');
            const code = codeInput.value;

            messageBox.style.display = 'none';
            messageBox.className = '';

            // Simple validation simulation
            if (code.length === 6 && /^\d+$/.test(code)) {
                // Simulate success
                messageBox.textContent = "Success! Your account has been activated.";
                messageBox.classList.add('success');
                messageBox.style.display = 'block';

                // Simulate redirect to the next page (e.g., login or dashboard) after a delay
                setTimeout(() => {
                    // For this environment, we will redirect back to the login page for the flow demo
                    // In a real app, this would be: window.location.href = 'voltra_dashboard.php';
                    window.location.href = 'login.php'; 
                }, 1500);

            } else {
                // Simulate failure
                messageBox.textContent = "Invalid code. Please enter the 6-digit code sent to your email.";
                messageBox.classList.add('error');
                messageBox.style.display = 'block';
            }
        });
    </script>

</body>
</html>
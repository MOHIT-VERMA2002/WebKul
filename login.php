<?php
require_once 'config.php';

// Redirect logged-in users to their profile
if (isset($_SESSION['user_id'])) {
    header('Location: profile.php');
    exit;
}

$user = new User();
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($user->login($_POST['email'], $_POST['password'])) {
        header('Location: profile.php');
        exit;
    } else {
        $message = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Social Network Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="form-container">
        <h1>Social Network Login</h1>
        
        <form id="login-form" method="POST" action="login.php" novalidate>
            <?php if (!empty($message)): ?>
                <div class="error-message"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['status']) && $_GET['status'] == 'registered'): ?>
                <div class="success-message">Registration successful! Please log in.</div>
            <?php endif; ?>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required>
                <small class="error-text"></small>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
                <small class="error-text"></small>
            </div>

            <button type="submit" class="btn-primary">Login</button>
            <p class="form-switch">Don't have an account? <a href="signup.php">Create Account</a></p>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>

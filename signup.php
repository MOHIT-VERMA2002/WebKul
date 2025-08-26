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
    // --- Client-side validation is good, but server-side is essential ---
    if ($_POST['password'] !== $_POST['re_password']) {
        $message = "Passwords do not match.";
    } else {
        $result = $user->register($_POST, $_FILES['profile_pic']);
        if ($result === true) {
            // On successful registration, redirect to login page
            header('Location: login.php?status=registered');
            exit;
        } else {
            $message = $result; // Show error message from User class
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Social Network</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="form-container">
        <h1>Join Social Network</h1>

        <form id="signup-form" method="POST" action="signup.php" enctype="multipart/form-data" novalidate>
            <div class="profile-pic-upload">
                <img src="https://placehold.co/100x100/EFEFEF/AAAAAA&text=+" id="profile-pic-preview" alt="Profile Preview">
                <label for="profile-pic-input" class="upload-btn">Upload Profile Pic</label>
                <input id="profile-pic-input" type="file" name="profile_pic" accept="image/*">
            </div>

            <?php if (!empty($message)): ?>
                <div class="error-message"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" required>
                <small class="error-text"></small>
            </div>
            
            <div class="form-group">
                <label for="dob">Date of Birth</label>
                <input type="date" id="dob" name="dob" required>
                <small class="error-text"></small>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required>
                <small class="error-text"></small>
            </div>

            <div class="form-group-inline">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                    <small class="error-text"></small>
                </div>
                <div class="form-group">
                    <label for="re_password">Re-Password</label>
                    <input type="password" id="re_password" name="re_password" required>
                    <small class="error-text"></small>
                </div>
            </div>
            <small class="password-hint">Use 6+ characters, with a mix of letters, numbers & symbols.</small>

            <button type="submit" class="btn-primary">Sign Up</button>
            <p class="form-switch">Already have an account? <a href="login.php">Login</a></p>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>

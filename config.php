<?php
// config.php
// Purpose: Database configuration and session start.

// --- Database Credentials ---
// Replace with your actual database details.
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Use your MySQL password if you have one
define('DB_NAME', 'social_network_db');

// --- Start Session ---
// A session is used to keep the user logged in across pages.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- Autoloader for Classes ---
// This function automatically includes class files when they are needed.
spl_autoload_register(function ($class_name) {
    // Define the path to the classes directory.
    $class_file = __DIR__ . '/classes/' . $class_name . '.php';
    
    // Check if the file exists before including it.
    if (file_exists($class_file)) {
        require_once $class_file;
    }
});
?>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle language switching
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'fr'])) {
    $_SESSION['language'] = $_GET['lang'];
    
    // Redirect back to the referring page or home
    $redirect = $_SERVER['HTTP_REFERER'] ?? '/index.php';
    header('Location: ' . $redirect);
    exit;
}

// Redirect to home if accessed directly
header('Location: /index.php');
exit;
?>

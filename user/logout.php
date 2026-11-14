<?php
session_start();
require '../includes/db.php';

if (isset($_SESSION['user_id'])) {
    // Log logout activity
    $stmt = $pdo->prepare("INSERT INTO user_activities (user_id, activity_type, description, ip_address) VALUES (?, 'login', 'User logged out', ?)");
    $stmt->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR']]);
    
    // Clear all session variables
    $_SESSION = array();
    
    // Destroy the session
    session_destroy();
}

// Redirect to home page
header('Location: ../index.php');
exit;
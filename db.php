<?php
$conn = new mysqli("localhost", "root", "", "class_portal");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }

// Update last activity whenever a page is loaded
if (isset($_SESSION['reg_no'])) {
    $current_reg = $_SESSION['reg_no'];
    $conn->query("UPDATE students SET last_activity = NOW() WHERE reg_no = '$current_reg'");
}

// --- MASTER SECRET KEY FOR CHAT ENCRYPTION ---
// Do not change this key later, or old messages will become unreadable!
define('CHAT_SECRET_KEY', 'GIETU_Class_Portal_Secret_2026!'); 
?>
<?php
/**
 * AB-NET Office Management System
 * Database configuration (PDO / MySQL)
 * ---------------------------------------------------------
 * XAMPP/local default দেওয়া আছে - আপনার hosting এ বসানোর সময়
 * DB_HOST, DB_NAME, DB_USER, DB_PASS পরিবর্তন করে দিন।
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'ab_net');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('ডাটাবেজ কানেকশন ব্যর্থ হয়েছে: ' . htmlspecialchars($e->getMessage()));
}

// Helper: safe echo
function e($val) {
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
}

// Helper: format money
function money($val) {
    return number_format((float)$val, 2);
}

// ---------- Auth helpers ----------
function is_logged_in() {
    return isset($_SESSION['admin_id']);
}

// Protected pages: guests get sent to the public leave-application page.
function require_login($redirect = 'leave.php') {
    if (!is_logged_in()) {
        header('Location: ' . $redirect);
        exit;
    }
}


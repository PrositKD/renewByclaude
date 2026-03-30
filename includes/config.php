<?php
// includes/config.php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'renewal_tracker');
define('APP_NAME', 'RenewalTracker');
define('APP_URL', 'http://localhost/renewal');

// Email settings (configure with your SMTP)
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USER', 'your@email.com');
define('MAIL_PASS', 'your_app_password');
define('MAIL_FROM_NAME', 'RenewalTracker');

// Timezone
date_default_timezone_set('Asia/Dhaka');
session_start();

// DB Connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("<div style='font-family:sans-serif;padding:40px;background:#fff3cd;border:1px solid #ffc107;border-radius:8px;margin:40px auto;max-width:600px'>
        <h2>⚠️ Database Connection Error</h2>
        <p>Please configure your database in <code>includes/config.php</code></p>
        <p><small>" . $e->getMessage() . "</small></p>
    </div>");
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . APP_URL . '/index.php?error=unauthorized');
        exit;
    }
}

function flash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function getDaysUntilRenewal($renewalDate) {
    $today = new DateTime(date('Y-m-d'));  // current date, no time component
    $renew = new DateTime(date('Y-m-d', strtotime($renewalDate)));  // strip any time
    $diff  = $today->diff($renew);
    return $renew > $today ? (int)$diff->days : ($renew == $today ? 0 : -(int)$diff->days);
}

function getStatusBadge($status, $renewalDate) {
    $days = getDaysUntilRenewal($renewalDate);
    if ($status === 'expired' || $days < 0) {
        return ['label' => 'Expired', 'class' => 'badge-expired'];
    } elseif ($days <= 7) {
        return ['label' => 'Critical', 'class' => 'badge-critical'];
    } elseif ($days <= 30) {
        return ['label' => 'Due Soon', 'class' => 'badge-warning'];
    } else {
        return ['label' => 'Active', 'class' => 'badge-active'];
    }
}

<?php
/**
 * RESET ADMIN PASSWORD UTILITY
 * 
 * 1. Upload this file to your server (same folder as login.php)
 * 2. Open in browser: http://yoursite/renewal-tracker/reset_password.php
 * 3. It will set admin@renewal.com password to: admin123
 * 4. DELETE this file immediately after use!
 */

require_once 'includes/config.php';

$newPassword = 'admin123';
$hash = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = 'admin@renewal.com'");
$result = $stmt->execute([$hash]);

if ($result && $stmt->rowCount() > 0) {
    echo "<!DOCTYPE html><html><head>
    <link href='https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap' rel='stylesheet'>
    <style>body{font-family:Inter,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f0fdf4;margin:0;}
    .box{background:#fff;border:1px solid #bbf7d0;border-radius:12px;padding:40px;max-width:440px;text-align:center;box-shadow:0 4px 20px rgba(0,0,0,.08);}
    h2{color:#166534;margin-bottom:8px;} p{color:#374151;font-size:15px;line-height:1.6;}
    code{background:#dcfce7;padding:4px 10px;border-radius:6px;font-size:16px;font-weight:700;color:#166534;}
    .warn{margin-top:20px;background:#fef3c7;border:1px solid #fde68a;border-radius:8px;padding:14px;color:#92400e;font-size:14px;}
    a{display:inline-block;margin-top:16px;background:#4f46e5;color:#fff;padding:10px 24px;border-radius:8px;text-decoration:none;font-weight:600;}
    </style></head><body>
    <div class='box'>
        <div style='font-size:48px;margin-bottom:12px;'>✅</div>
        <h2>Password Reset Successful</h2>
        <p>Admin password has been set to:<br><code>admin123</code></p>
        <p style='margin-top:8px;'>Email: <strong>admin@renewal.com</strong></p>
        <div class='warn'>⚠️ <strong>Delete this file now!</strong><br>reset_password.php is a security risk. Remove it from your server immediately.</div>
        <a href='login.php'>→ Go to Login</a>
    </div></body></html>";
} else {
    echo "<!DOCTYPE html><html><head>
    <link href='https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap' rel='stylesheet'>
    <style>body{font-family:Inter,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#fef2f2;margin:0;}
    .box{background:#fff;border:1px solid #fecaca;border-radius:12px;padding:40px;max-width:440px;text-align:center;}
    h2{color:#991b1b;} p{color:#374151;font-size:14px;}
    </style></head><body>
    <div class='box'>
        <div style='font-size:48px;'>❌</div>
        <h2>Reset Failed</h2>
        <p>Could not find admin@renewal.com in the database.<br>Make sure you imported database.sql first.</p>
        <p><a href='login.php'>← Back to Login</a></p>
    </div></body></html>";
}

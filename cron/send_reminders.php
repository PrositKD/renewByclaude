<?php
// cron/send_reminders.php
// Run daily via cron: 0 8 * * * php /path/to/renewal-tracker/cron/send_reminders.php

define('CRON_RUN', true);
require_once dirname(__DIR__) . '/includes/config.php';

$count = 0;
$errors = [];

// Get all projects due for reminder
$stmt = $pdo->query("
    SELECT DISTINCT p.id, p.name, p.renewal_date, p.reminder_days, p.cost,
           u.id AS user_id, u.name AS user_name, u.email AS user_email
    FROM projects p
    JOIN users u ON p.assigned_to = u.id
    WHERE p.status = 'active'
      AND p.renewal_date >= CURDATE()
      AND DATEDIFF(p.renewal_date, CURDATE()) <= p.reminder_days
      AND u.is_active = 1
");
$projects = $stmt->fetchAll();

foreach ($projects as $p) {
    $days = (int)(strtotime($p['renewal_date']) - strtotime('today')) / 86400;

    // Skip if already reminded today
    $check = $pdo->prepare("SELECT id FROM reminder_logs WHERE project_id=? AND sent_to=? AND DATE(sent_at)=CURDATE()");
    $check->execute([$p['id'], $p['user_id']]);
    if ($check->fetch()) continue;

    // Build email content
    $subject = "⚠️ [{$p['name']}] Renews in $days day" . ($days !== 1 ? 's' : '');
    $body = <<<EMAIL
Hello {$p['user_name']},

This is an automated reminder from RenewalTracker.

PROJECT:  {$p['name']}
RENEWS:   {$p['renewal_date']} ($days days from today)
COST:     \${$p['cost']}

Please take action to renew this project on time.

View project: {APP_URL}/project_detail.php?id={$p['id']}

— RenewalTracker Automated System
EMAIL;

    $body = str_replace('{APP_URL}', APP_URL, $body);

    $headers = "From: " . MAIL_FROM_NAME . " <" . MAIL_USER . ">\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    $sent = mail($p['user_email'], $subject, $body, $headers);

    // Also notify admins
    $admins = $pdo->query("SELECT email, name FROM users WHERE role='admin' AND is_active=1")->fetchAll();
    foreach ($admins as $admin) {
        if ($admin['email'] !== $p['user_email']) {
            mail($admin['email'], "[Admin Copy] " . $subject, $body, $headers);
        }
    }

    // Log it
    $pdo->prepare("INSERT INTO reminder_logs (project_id, sent_to, days_before) VALUES (?,?,?)")
        ->execute([$p['id'], $p['user_id'], $days]);

    $count++;
    echo "[" . date('Y-m-d H:i:s') . "] Sent reminder for '{$p['name']}' to {$p['user_email']} ($days days)\n";
}

echo "[" . date('Y-m-d H:i:s') . "] Done. Total reminders sent: $count\n";

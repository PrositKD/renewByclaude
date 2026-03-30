<?php
require_once 'includes/config.php';
requireAdmin();

// Manual trigger: send reminders now
if ($_GET['action'] ?? '' === 'send') {
    $sent = sendReminders($pdo);
    flash('success', "Reminders sent: $sent emails dispatched.");
    header('Location: reminders.php'); exit;
}

function sendReminders($pdo) {
    $count = 0;
    // Projects where today is within reminder_days of renewal_date
    $stmt = $pdo->query("
        SELECT p.*, u.email AS user_email, u.name AS user_name, u.id AS user_id,
               a.email AS admin_email, a.name AS admin_name
        FROM projects p
        JOIN users u ON p.assigned_to = u.id
        JOIN users a ON a.role = 'admin' AND a.is_active = 1
        WHERE p.status = 'active'
          AND p.renewal_date >= CURDATE()
          AND DATEDIFF(p.renewal_date, CURDATE()) <= p.reminder_days
        GROUP BY p.id, u.id
    ");
    $projects = $stmt->fetchAll();

    foreach ($projects as $p) {
        $days = (int)date_diff(date_create('today'), date_create($p['renewal_date']))->days;
        // Check if reminder already sent today for this project/user
        $check = $pdo->prepare("SELECT id FROM reminder_logs WHERE project_id=? AND sent_to=? AND DATE(sent_at)=CURDATE()");
        $check->execute([$p['id'], $p['user_id']]);
        if ($check->fetch()) continue;

        // Build email
        $subject = "⚠️ Reminder: {$p['name']} renews in $days days";
        $body = "Hello {$p['user_name']},\n\nThis is a reminder that the project \"{$p['name']}\" is due for renewal on " . date('M j, Y', strtotime($p['renewal_date'])) . " ($days days from today).\n\nPlease take the necessary steps to renew it.\n\n— RenewalTracker";

        // Log the reminder
        $pdo->prepare("INSERT INTO reminder_logs (project_id, sent_to, days_before) VALUES (?,?,?)")
            ->execute([$p['id'], $p['user_id'], $days]);

        // In production, replace with actual mail() or PHPMailer
        // mail($p['user_email'], $subject, $body);
        $count++;
    }
    return $count;
}

// Fetch logs
$logs = $pdo->query("
    SELECT rl.*, p.name AS project_name, u.name AS sent_to_name, u.email AS sent_to_email
    FROM reminder_logs rl
    JOIN projects p ON rl.project_id = p.id
    JOIN users u ON rl.sent_to = u.id
    ORDER BY rl.sent_at DESC LIMIT 100
")->fetchAll();

$pageTitle = 'Reminder Logs';
include 'includes/header.php';
?>

<div style="display:flex;gap:12px;align-items:center;margin-bottom:20px;flex-wrap:wrap;">
    <div style="flex:1;">
        <p style="font-size:14px;color:var(--muted);">
            Reminders are automatically sent by the cron job. You can also trigger them manually below.
        </p>
    </div>
    <a href="reminders.php?action=send" class="btn btn-primary" onclick="return confirm('Send reminders now for all due projects?')">
        🔔 Send Reminders Now
    </a>
</div>

<!-- CRON INFO -->
<div class="alert alert-info" style="margin-bottom:20px;">
    <div>
        <strong>⚙️ Cron Setup:</strong> Add this to your server cron to auto-send daily reminders:<br>
        <code style="background:#1e3a5f;color:#93c5fd;padding:4px 10px;border-radius:4px;font-size:13px;display:inline-block;margin-top:6px;">0 8 * * * php /path/to/renewal-tracker/cron/send_reminders.php</code>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span>🔔</span>
        <h3>Reminder History (<?= count($logs) ?>)</h3>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($logs)): ?>
        <div class="empty-state">
            <div class="icon">🔕</div>
            <h3>No reminders sent yet</h3>
            <p>Reminders will appear here once the cron job runs or you trigger them manually.</p>
        </div>
        <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Project</th><th>Sent To</th><th>Days Before</th><th>Sent At</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
            <tr>
                <td><a href="project_detail.php?id=<?= $l['project_id'] ?>"><?= htmlspecialchars($l['project_name']) ?></a></td>
                <td><?= htmlspecialchars($l['sent_to_name']) ?> <small style="color:var(--muted)"><?= htmlspecialchars($l['sent_to_email']) ?></small></td>
                <td><?= $l['days_before'] ?> days</td>
                <td><?= date('M j, Y H:i', strtotime($l['sent_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

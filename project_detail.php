<?php
require_once 'includes/config.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: projects.php'); exit; }

$stmt = $pdo->prepare("SELECT p.*, u.name AS assigned_name, u.email AS assigned_email, u.phone AS assigned_phone, c.name AS creator_name FROM projects p JOIN users u ON p.assigned_to = u.id JOIN users c ON p.created_by = c.id WHERE p.id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) { flash('error', 'Project not found.'); header('Location: projects.php'); exit; }

// Non-admin can only see their own
if (!isAdmin() && $project['assigned_to'] != $_SESSION['user_id']) {
    flash('error', 'Access denied.'); header('Location: projects.php'); exit;
}

// Renewal history
$histStmt = $pdo->prepare("SELECT rh.*, u.name AS renewed_by_name FROM renewal_history rh JOIN users u ON rh.renewed_by = u.id WHERE rh.project_id = ? ORDER BY rh.renewed_at DESC");
$histStmt->execute([$id]);
$history = $histStmt->fetchAll();

$days = getDaysUntilRenewal($project['renewal_date']);
$badge = getStatusBadge($project['status'], $project['renewal_date']);
$pageTitle = htmlspecialchars($project['name']);
include 'includes/header.php';
?>

<div style="margin-bottom:16px;">
    <a href="projects.php" style="font-size:14px;color:var(--muted);">← Back to Projects</a>
</div>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start;">

<div>
    <!-- PROJECT INFO -->
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <span style="font-size:22px;">📁</span>
            <h3 style="font-size:18px;"><?= htmlspecialchars($project['name']) ?></h3>
            <span class="badge <?= $badge['class'] ?>"><?= $badge['label'] ?></span>
            <?php if (isAdmin()): ?>
            <a href="projects.php?action=edit&id=<?= $id ?>" class="btn btn-outline btn-sm">✏️ Edit</a>
            <a href="renew_project.php?id=<?= $id ?>" class="btn btn-success btn-sm">🔄 Renew</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                <div>
                    <div style="font-size:12px;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px;">Category</div>
                    <div><?= $project['category'] ?: '—' ?></div>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px;">Renewal Date</div>
                    <div style="font-weight:700;"><?= date('M j, Y', strtotime($project['renewal_date'])) ?></div>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px;">Days Remaining</div>
                    <div>
                        <?php if ($days < 0): ?>
                            <span style="color:var(--danger);font-weight:700;">Expired <?= abs($days) ?> days ago</span>
                        <?php elseif ($days <= 7): ?>
                            <span style="color:var(--danger);font-weight:700;"><?= $days ?> days ⚠️</span>
                        <?php elseif ($days <= 30): ?>
                            <span style="color:var(--warning);font-weight:700;"><?= $days ?> days</span>
                        <?php else: ?>
                            <span style="color:var(--success);font-weight:700;"><?= $days ?> days</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px;">Annual Cost</div>
                    <div><?= $project['cost'] > 0 ? '$'.number_format($project['cost'], 2) : '—' ?></div>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px;">Reminder</div>
                    <div><?= $project['reminder_days'] ?> days before renewal</div>
                </div>
                <div>
                    <div style="font-size:12px;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px;">Created By</div>
                    <div><?= htmlspecialchars($project['creator_name']) ?></div>
                </div>
            </div>
            <?php if ($project['description']): ?>
            <div style="margin-top:20px;">
                <div style="font-size:12px;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px;">Description</div>
                <div style="line-height:1.6;font-size:14px;"><?= nl2br(htmlspecialchars($project['description'])) ?></div>
            </div>
            <?php endif; ?>
            <?php if ($project['notes']): ?>
            <div style="margin-top:16px;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:14px;">
                <div style="font-size:12px;font-weight:600;color:#92400e;margin-bottom:4px;">📝 Notes</div>
                <div style="font-size:14px;color:#92400e;"><?= nl2br(htmlspecialchars($project['notes'])) ?></div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- RENEWAL HISTORY -->
    <div class="card">
        <div class="card-header">
            <span>🕐</span>
            <h3>Renewal History</h3>
        </div>
        <div class="card-body">
            <?php if (empty($history)): ?>
            <div style="text-align:center;color:var(--muted);padding:20px;">No renewal history yet.</div>
            <?php else: ?>
            <div class="timeline">
            <?php foreach ($history as $h): ?>
            <div class="timeline-item">
                <div class="timeline-dot"></div>
                <div class="timeline-date"><?= date('M j, Y H:i', strtotime($h['renewed_at'])) ?> — by <?= htmlspecialchars($h['renewed_by_name']) ?></div>
                <div class="timeline-content">
                    Renewed to <strong><?= date('M j, Y', strtotime($h['new_renewal_date'])) ?></strong>
                    <?php if ($h['old_renewal_date']): ?> <span style="color:var(--muted)">(from <?= date('M j, Y', strtotime($h['old_renewal_date'])) ?>)</span><?php endif; ?>
                    <?php if ($h['cost']): ?> · Cost: $<?= number_format($h['cost'], 2) ?><?php endif; ?>
                    <?php if ($h['notes']): ?><br><small style="color:var(--muted)"><?= htmlspecialchars($h['notes']) ?></small><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- RIGHT PANEL: ASSIGNEE -->
<div>
    <div class="card">
        <div class="card-header">
            <span>👤</span>
            <h3>Assigned To</h3>
        </div>
        <div class="card-body" style="text-align:center;">
            <div class="avatar" style="width:60px;height:60px;font-size:24px;margin:0 auto 12px;"><?= strtoupper(substr($project['assigned_name'], 0, 1)) ?></div>
            <div style="font-weight:700;font-size:16px;"><?= htmlspecialchars($project['assigned_name']) ?></div>
            <div style="color:var(--muted);font-size:13px;margin-top:4px;"><?= htmlspecialchars($project['assigned_email']) ?></div>
            <?php if ($project['assigned_phone']): ?>
            <div style="color:var(--muted);font-size:13px;"><?= htmlspecialchars($project['assigned_phone']) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

</div>

<?php include 'includes/footer.php'; ?>

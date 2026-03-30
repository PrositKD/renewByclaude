<?php
require_once 'includes/config.php';
requireLogin();
$pageTitle = 'Dashboard';

// Stats
$stats = [];
$stats['total']    = $pdo->query("SELECT COUNT(*) FROM projects WHERE status != 'cancelled'")->fetchColumn();
$stats['active']   = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'active' AND renewal_date >= CURDATE()")->fetchColumn();
$stats['expiring'] = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'active' AND renewal_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();
$stats['expired']  = $pdo->query("SELECT COUNT(*) FROM projects WHERE renewal_date < CURDATE() AND status = 'active'")->fetchColumn();
$stats['users']    = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();

// Projects expiring in next 30 days
$stmt = $pdo->prepare("
    SELECT p.*, u.name AS assigned_name, u.email AS assigned_email
    FROM projects p
    JOIN users u ON p.assigned_to = u.id
    WHERE p.status = 'active' AND p.renewal_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY p.renewal_date ASC LIMIT 10
");
$stmt->execute();
$expiring = $stmt->fetchAll();

// Expired projects
$stmt2 = $pdo->prepare("
    SELECT p.*, u.name AS assigned_name
    FROM projects p
    JOIN users u ON p.assigned_to = u.id
    WHERE p.renewal_date < CURDATE() AND p.status = 'active'
    ORDER BY p.renewal_date DESC LIMIT 5
");
$stmt2->execute();
$expired = $stmt2->fetchAll();

// Recent activity
$stmt3 = $pdo->prepare("
    SELECT rh.*, p.name AS project_name, u.name AS renewed_by_name
    FROM renewal_history rh
    JOIN projects p ON rh.project_id = p.id
    JOIN users u ON rh.renewed_by = u.id
    ORDER BY rh.renewed_at DESC LIMIT 8
");
$stmt3->execute();
$recentActivity = $stmt3->fetchAll();

include 'includes/header.php';
?>

<!-- STAT CARDS -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue">📁</div>
        <div>
            <div class="stat-value"><?= $stats['total'] ?></div>
            <div class="stat-label">Total Projects</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">✅</div>
        <div>
            <div class="stat-value"><?= $stats['active'] ?></div>
            <div class="stat-label">Active</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon yellow">⚠️</div>
        <div>
            <div class="stat-value"><?= $stats['expiring'] ?></div>
            <div class="stat-label">Expiring in 30 Days</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red">🔴</div>
        <div>
            <div class="stat-value"><?= $stats['expired'] ?></div>
            <div class="stat-label">Expired (Action Needed)</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple">👥</div>
        <div>
            <div class="stat-value"><?= $stats['users'] ?></div>
            <div class="stat-label">Team Members</div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start;">

<div>
    <!-- EXPIRING SOON -->
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <span style="font-size:18px;">⚠️</span>
            <h3>Expiring in 30 Days</h3>
            <a href="projects.php?filter=expiring" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($expiring)): ?>
            <div class="empty-state" style="padding:40px;">
                <div class="icon">🎉</div>
                <h3>All clear!</h3>
                <p>No projects expiring in the next 30 days.</p>
            </div>
            <?php else: ?>
            <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Project</th>
                        <th>Assigned To</th>
                        <th>Renewal Date</th>
                        <th>Days Left</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($expiring as $p):
                    $days = getDaysUntilRenewal($p['renewal_date']);
                    $cls = $days <= 7 ? 'days-critical' : 'days-warn';
                ?>
                <tr>
                    <td>
                        <a href="project_detail.php?id=<?= $p['id'] ?>" class="project-name-link"><?= htmlspecialchars($p['name']) ?></a>
                        <?php if ($p['category']): ?><br><small style="color:var(--muted)"><?= htmlspecialchars($p['category']) ?></small><?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($p['assigned_name']) ?></td>
                    <td><?= date('M j, Y', strtotime($p['renewal_date'])) ?></td>
                    <td><span class="days-badge <?= $cls ?>"><?= $days ?> days</span></td>
                    <td>
                        <?php if (isAdmin()): ?>
                        <a href="renew_project.php?id=<?= $p['id'] ?>" class="btn btn-success btn-sm">Renew</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- EXPIRED -->
    <?php if (!empty($expired)): ?>
    <div class="card">
        <div class="card-header">
            <span style="font-size:18px;">🔴</span>
            <h3>Expired Projects (Needs Attention)</h3>
            <a href="projects.php?filter=expired" class="btn btn-outline btn-sm">View All</a>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-wrap">
            <table>
                <thead><tr><th>Project</th><th>Assigned To</th><th>Expired</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($expired as $p): ?>
                <tr>
                    <td><a href="project_detail.php?id=<?= $p['id'] ?>" class="project-name-link"><?= htmlspecialchars($p['name']) ?></a></td>
                    <td><?= htmlspecialchars($p['assigned_name']) ?></td>
                    <td style="color:var(--danger);font-weight:600;"><?= date('M j, Y', strtotime($p['renewal_date'])) ?></td>
                    <td>
                        <?php if (isAdmin()): ?>
                        <a href="renew_project.php?id=<?= $p['id'] ?>" class="btn btn-primary btn-sm">Renew Now</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- RIGHT PANEL: RECENT ACTIVITY -->
<div>
    <div class="card">
        <div class="card-header">
            <span style="font-size:18px;">🕐</span>
            <h3>Recent Renewals</h3>
        </div>
        <div class="card-body">
            <?php if (empty($recentActivity)): ?>
            <div style="text-align:center;color:var(--muted);padding:20px;font-size:14px;">No renewals yet.</div>
            <?php else: ?>
            <div class="timeline">
            <?php foreach ($recentActivity as $act): ?>
            <div class="timeline-item">
                <div class="timeline-dot"></div>
                <div class="timeline-date"><?= date('M j, Y H:i', strtotime($act['renewed_at'])) ?></div>
                <div class="timeline-content">
                    <strong><?= htmlspecialchars($act['project_name']) ?></strong> renewed by <?= htmlspecialchars($act['renewed_by_name']) ?>
                    <br><small style="color:var(--muted)">→ <?= date('M j, Y', strtotime($act['new_renewal_date'])) ?></small>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</div>

<?php include 'includes/footer.php'; ?>

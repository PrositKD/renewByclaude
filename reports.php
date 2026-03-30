<?php
require_once 'includes/config.php';
requireAdmin();

// Projects by category
$byCat = $pdo->query("SELECT category, COUNT(*) AS cnt FROM projects WHERE status != 'cancelled' GROUP BY category ORDER BY cnt DESC")->fetchAll();

// Projects by assigned user
$byUser = $pdo->query("SELECT u.name, COUNT(*) AS cnt, SUM(p.cost) AS total_cost FROM projects p JOIN users u ON p.assigned_to = u.id WHERE p.status != 'cancelled' GROUP BY u.id ORDER BY cnt DESC")->fetchAll();

// Upcoming renewals per month (next 12 months)
$byMonth = $pdo->query("SELECT DATE_FORMAT(renewal_date,'%Y-%m') AS month, COUNT(*) AS cnt, SUM(cost) AS total FROM projects WHERE renewal_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 12 MONTH) AND status='active' GROUP BY month ORDER BY month")->fetchAll();

// Total cost of renewals next 12 months
$totalNext12 = $pdo->query("SELECT SUM(cost) FROM projects WHERE renewal_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 12 MONTH) AND status='active'")->fetchColumn();

$pageTitle = 'Reports';
include 'includes/header.php';
?>

<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon yellow">💰</div>
        <div>
            <div class="stat-value">$<?= number_format($totalNext12, 0) ?></div>
            <div class="stat-label">Total Renewal Cost (Next 12 Months)</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">📆</div>
        <div>
            <div class="stat-value"><?= count($byMonth) ?></div>
            <div class="stat-label">Months with Renewals</div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">

    <!-- BY CATEGORY -->
    <div class="card">
        <div class="card-header"><span>🏷</span><h3>Projects by Category</h3></div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($byCat)): ?>
            <div class="empty-state" style="padding:30px">No data yet.</div>
            <?php else: ?>
            <table><thead><tr><th>Category</th><th>Projects</th><th>Share</th></tr></thead><tbody>
            <?php $total = array_sum(array_column($byCat, 'cnt')); ?>
            <?php foreach ($byCat as $row): $pct = round($row['cnt']/$total*100); ?>
            <tr>
                <td><?= $row['category'] ?: '<em style="color:var(--muted)">Uncategorized</em>' ?></td>
                <td><?= $row['cnt'] ?></td>
                <td>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <div class="progress-wrap" style="width:80px;"><div class="progress-bar" style="width:<?= $pct ?>%;background:var(--primary);"></div></div>
                        <span style="font-size:12px;font-weight:600;"><?= $pct ?>%</span>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody></table>
            <?php endif; ?>
        </div>
    </div>

    <!-- BY USER -->
    <div class="card">
        <div class="card-header"><span>👥</span><h3>Projects by Assignee</h3></div>
        <div class="card-body" style="padding:0;">
            <?php if (empty($byUser)): ?>
            <div class="empty-state" style="padding:30px">No data yet.</div>
            <?php else: ?>
            <table><thead><tr><th>Person</th><th>Projects</th><th>Total Cost</th></tr></thead><tbody>
            <?php foreach ($byUser as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= $row['cnt'] ?></td>
                <td><?= $row['total_cost'] > 0 ? '$'.number_format($row['total_cost'], 0) : '—' ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody></table>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- UPCOMING RENEWALS BY MONTH -->
<div class="card">
    <div class="card-header"><span>📅</span><h3>Upcoming Renewals — Next 12 Months</h3></div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($byMonth)): ?>
        <div class="empty-state" style="padding:40px">No upcoming renewals in the next 12 months.</div>
        <?php else: ?>
        <?php $maxCnt = max(array_column($byMonth, 'cnt')); ?>
        <table><thead><tr><th>Month</th><th>Projects Due</th><th>Total Cost</th><th>Bar</th></tr></thead><tbody>
        <?php foreach ($byMonth as $row): ?>
        <tr>
            <td><strong><?= date('F Y', strtotime($row['month'].'-01')) ?></strong></td>
            <td><?= $row['cnt'] ?></td>
            <td><?= $row['total'] > 0 ? '$'.number_format($row['total'],0) : '—' ?></td>
            <td>
                <div class="progress-wrap" style="width:160px;">
                    <div class="progress-bar" style="width:<?= round($row['cnt']/$maxCnt*100) ?>%;background:var(--primary);"></div>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

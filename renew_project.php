<?php
require_once 'includes/config.php';
requireLogin();
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: projects.php'); exit; }

$stmt = $pdo->prepare("SELECT p.*, u.name AS assigned_name FROM projects p JOIN users u ON p.assigned_to = u.id WHERE p.id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) { flash('error', 'Project not found.'); header('Location: projects.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_renewal_date = $_POST['new_renewal_date'] ?? '';
    $cost             = floatval($_POST['cost'] ?? 0);
    $notes            = trim($_POST['notes'] ?? '');
    $today            = date('Y-m-d');

    if (!$new_renewal_date) {
        $formError = 'Please enter the new renewal date.';
    } elseif ($new_renewal_date <= $today) {
        $formError = 'New renewal date must be a future date (after today: ' . date('M j, Y') . '). Did you mean ' . date('M j, Y', strtotime($new_renewal_date . ' +1 year')) . '?';
    } else {
        // Log history
        $pdo->prepare("INSERT INTO renewal_history (project_id, old_renewal_date, new_renewal_date, renewed_by, cost, notes) VALUES (?,?,?,?,?,?)")
            ->execute([$id, $project['renewal_date'], $new_renewal_date, $_SESSION['user_id'], $cost, $notes]);
        // Update project
        $finalCost = ($cost > 0) ? $cost : $project['cost'];
        $pdo->prepare("UPDATE projects SET renewal_date = ?, status = 'active', cost = ?, updated_at = NOW() WHERE id = ?")
            ->execute([$new_renewal_date, $finalCost, $id]);
        flash('success', '✅ Project renewed to ' . date('M j, Y', strtotime($new_renewal_date)) . '.');
        header('Location: project_detail.php?id=' . $id);
        exit;
    }
}

$pageTitle = 'Renew: ' . $project['name'];
include 'includes/header.php';
?>

<div style="margin-bottom:16px;">
    <a href="project_detail.php?id=<?= $id ?>" style="font-size:14px;color:var(--muted);">← Back to Project</a>
</div>

<div style="max-width:560px;">
    <div class="card">
        <div class="card-header">
            <span style="font-size:20px;">🔄</span>
            <h3>Renew Project</h3>
        </div>
        <div class="card-body">
            <?php if (!empty($formError)): ?>
            <div class="alert alert-danger">❌ <?= htmlspecialchars($formError) ?></div>
            <?php endif; ?>
            <div style="background:var(--bg);border-radius:8px;padding:14px;margin-bottom:20px;">
                <div style="font-weight:700;font-size:16px;"><?= htmlspecialchars($project['name']) ?></div>
                <div style="font-size:13px;color:var(--muted);margin-top:4px;">Assigned to: <?= htmlspecialchars($project['assigned_name']) ?></div>
                <div style="font-size:13px;margin-top:4px;">
                    Current renewal date in DB: <strong><?= date('M j, Y', strtotime($project['renewal_date'])) ?></strong>
                    <?php $days = getDaysUntilRenewal($project['renewal_date']);
                    if ($days < 0): ?>
                        <span style="color:var(--danger);font-weight:600;"> — Expired <?= abs($days) ?> days ago</span>
                    <?php elseif ($days === 0): ?>
                        <span style="color:var(--danger);font-weight:600;"> — Expires TODAY</span>
                    <?php else: ?>
                        <span style="color:var(--warning);font-weight:600;"> — <?= $days ?> days left</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick pick buttons -->
            <div style="margin-bottom:18px;">
                <div style="font-size:13px;font-weight:600;margin-bottom:8px;">Quick select new date:</div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="btn btn-outline btn-sm" onclick="setDate('<?= date('Y-m-d', strtotime('+1 month')) ?>')">+1 Month</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="setDate('<?= date('Y-m-d', strtotime('+3 months')) ?>')">+3 Months</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="setDate('<?= date('Y-m-d', strtotime('+6 months')) ?>')">+6 Months</button>
                    <button type="button" class="btn btn-primary btn-sm" onclick="setDate('<?= date('Y-m-d', strtotime('+1 year')) ?>')">+1 Year ⭐</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="setDate('<?= date('Y-m-d', strtotime('+2 years')) ?>')">+2 Years</button>
                </div>
            </div>

            <form method="POST" id="renewForm">
                <div class="form-group">
                    <label>New Renewal Date <span class="required">*</span></label>
                    <input type="date" name="new_renewal_date" id="new_renewal_date"
                           value="<?= date('Y-m-d', strtotime('+1 year')) ?>"
                           min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                    <div id="date-warning" style="display:none;margin-top:6px;color:var(--danger);font-size:13px;font-weight:600;">
                        ⚠️ This date is in the past or today — please pick a future date!
                    </div>
                    <div class="form-hint">Must be a <strong>future date</strong>. Default is +1 year from today.</div>
                </div>
                <div class="form-group">
                    <label>Renewal Cost ($)</label>
                    <input type="number" name="cost" step="0.01" value="<?= $project['cost'] ?>" placeholder="0.00">
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" placeholder="e.g. Invoice #1234, renewed for 1 year..."></textarea>
                </div>
                <div style="display:flex;gap:10px;">
                    <a href="project_detail.php?id=<?= $id ?>" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-success" style="flex:1;justify-content:center;">✅ Confirm Renewal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
<script>
function setDate(val) {
    document.getElementById('new_renewal_date').value = val;
    checkDate();
}
function checkDate() {
    var d = document.getElementById('new_renewal_date').value;
    var today = '<?= date('Y-m-d') ?>';
    var warn = document.getElementById('date-warning');
    var btn = document.querySelector('#renewForm button[type=submit]');
    if (d && d <= today) {
        warn.style.display = 'block';
        btn.disabled = true;
        btn.style.opacity = '0.5';
    } else {
        warn.style.display = 'none';
        btn.disabled = false;
        btn.style.opacity = '1';
    }
}
document.getElementById('new_renewal_date').addEventListener('change', checkDate);
document.getElementById('new_renewal_date').addEventListener('input', checkDate);
</script>

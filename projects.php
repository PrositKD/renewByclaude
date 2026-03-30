<?php
require_once 'includes/config.php';
requireLogin();

$action = $_GET['action'] ?? '';
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['q'] ?? '';

// Handle DELETE
if ($action === 'delete' && isAdmin() && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $pdo->prepare("DELETE FROM projects WHERE id = ?")->execute([$id]);
    flash('success', 'Project deleted successfully.');
    header('Location: projects.php');
    exit;
}

// Handle ADD/EDIT form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAdmin()) {
    $id          = (int)($_POST['id'] ?? 0);
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category    = trim($_POST['category'] ?? '');
    $assigned_to = (int)($_POST['assigned_to'] ?? 0);
    $renewal_date= $_POST['renewal_date'] ?? '';
    $cost        = floatval($_POST['cost'] ?? 0);
    $status      = $_POST['status'] ?? 'active';
    $reminder_days = (int)($_POST['reminder_days'] ?? 30);
    $notes       = trim($_POST['notes'] ?? '');

    if (!$name || !$assigned_to || !$renewal_date) {
        flash('error', 'Name, assigned person, and renewal date are required.');
    } else {
        if ($id) {
            $pdo->prepare("UPDATE projects SET name=?, description=?, category=?, assigned_to=?, renewal_date=?, cost=?, status=?, reminder_days=?, notes=?, updated_at=NOW() WHERE id=?")
                ->execute([$name, $description, $category, $assigned_to, $renewal_date, $cost, $status, $reminder_days, $notes, $id]);
            flash('success', 'Project updated successfully.');
        } else {
            $pdo->prepare("INSERT INTO projects (name, description, category, assigned_to, renewal_date, cost, status, reminder_days, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)")
                ->execute([$name, $description, $category, $assigned_to, $renewal_date, $cost, $status, $reminder_days, $notes, $_SESSION['user_id']]);
            flash('success', 'Project added successfully.');
        }
        header('Location: projects.php');
        exit;
    }
}

// Fetch project for editing
$editProject = null;
if ($action === 'edit' && isAdmin() && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([(int)$_GET['id']]);
    $editProject = $stmt->fetch();
}

// Build query
$where = ['1=1'];
$params = [];

if (!isAdmin()) {
    $where[] = 'p.assigned_to = ?';
    $params[] = $_SESSION['user_id'];
}
if ($search) {
    $where[] = '(p.name LIKE ? OR p.description LIKE ? OR p.category LIKE ?)';
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
switch ($filter) {
    case 'expiring':
        $where[] = "p.status = 'active' AND p.renewal_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        break;
    case 'expired':
        $where[] = "p.renewal_date < CURDATE() AND p.status = 'active'";
        break;
    case 'active':
        $where[] = "p.status = 'active' AND p.renewal_date >= CURDATE()";
        break;
}

$whereStr = implode(' AND ', $where);
$stmt = $pdo->prepare("SELECT p.*, u.name AS assigned_name FROM projects p JOIN users u ON p.assigned_to = u.id WHERE $whereStr ORDER BY p.renewal_date ASC");
$stmt->execute($params);
$projects = $stmt->fetchAll();

// Users for dropdown
$users = $pdo->query("SELECT id, name FROM users WHERE is_active = 1 ORDER BY name")->fetchAll();

$pageTitle = 'Projects';
include 'includes/header.php';
?>

<div class="search-bar">
    <form method="GET" style="display:contents;">
        <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
        <div class="search-input-wrap">
            <span class="search-icon">🔍</span>
            <input type="text" name="q" placeholder="Search projects..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <button type="submit" class="btn btn-outline">Search</button>
        <?php if ($search || $filter !== 'all'): ?>
        <a href="projects.php" class="btn btn-outline">✕ Clear</a>
        <?php endif; ?>
    </form>
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <a href="?filter=all" class="btn btn-sm <?= $filter==='all'?'btn-primary':'btn-outline' ?>">All</a>
        <a href="?filter=active" class="btn btn-sm <?= $filter==='active'?'btn-primary':'btn-outline' ?>">Active</a>
        <a href="?filter=expiring" class="btn btn-sm <?= $filter==='expiring'?'btn-warning':'btn-outline' ?>">Expiring</a>
        <a href="?filter=expired" class="btn btn-sm <?= $filter==='expired'?'btn-danger':'btn-outline' ?>">Expired</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span>📁</span>
        <h3><?= count($projects) ?> Project<?= count($projects) !== 1 ? 's' : '' ?></h3>
        <?php if (isAdmin()): ?>
        <button class="btn btn-primary" onclick="openModal('project-modal')">＋ Add Project</button>
        <?php endif; ?>
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (empty($projects)): ?>
        <div class="empty-state">
            <div class="icon">📭</div>
            <h3>No projects found</h3>
            <p>Try adjusting your filters or add a new project.</p>
        </div>
        <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Project Name</th>
                    <th>Category</th>
                    <th>Assigned To</th>
                    <th>Renewal Date</th>
                    <th>Days Left</th>
                    <th>Cost</th>
                    <th>Status</th>
                    <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($projects as $p):
                $days = getDaysUntilRenewal($p['renewal_date']);
                $badge = getStatusBadge($p['status'], $p['renewal_date']);
                if ($days < 0) $daysCls = 'days-expired';
                elseif ($days <= 7) $daysCls = 'days-critical';
                elseif ($days <= 30) $daysCls = 'days-warn';
                else $daysCls = 'days-ok';
            ?>
            <tr>
                <td>
                    <a href="project_detail.php?id=<?= $p['id'] ?>" class="project-name-link"><?= htmlspecialchars($p['name']) ?></a>
                    <?php if ($p['description']): ?><br><small style="color:var(--muted);font-size:12px;"><?= htmlspecialchars(mb_strimwidth($p['description'], 0, 60, '...')) ?></small><?php endif; ?>
                </td>
                <td><?= $p['category'] ? '<span style="background:#f1f5f9;padding:2px 8px;border-radius:20px;font-size:12px;">'.htmlspecialchars($p['category']).'</span>' : '—' ?></td>
                <td><?= htmlspecialchars($p['assigned_name']) ?></td>
                <td><?= date('M j, Y', strtotime($p['renewal_date'])) ?></td>
                <td>
                    <span class="days-badge <?= $daysCls ?>">
                        <?= $days < 0 ? abs($days).' days ago' : $days.' days' ?>
                    </span>
                </td>
                <td><?= $p['cost'] > 0 ? '$'.number_format($p['cost'], 2) : '—' ?></td>
                <td><span class="badge <?= $badge['class'] ?>"><?= $badge['label'] ?></span></td>
                <?php if (isAdmin()): ?>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="renew_project.php?id=<?= $p['id'] ?>" class="btn btn-success btn-sm" title="Renew">🔄</a>
                        <a href="projects.php?action=edit&id=<?= $p['id'] ?>" class="btn btn-outline btn-sm" title="Edit">✏️</a>
                        <a href="projects.php?action=delete&id=<?= $p['id'] ?>" class="btn btn-danger btn-sm" title="Delete" onclick="return confirm('Delete this project?')">🗑</a>
                    </div>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if (isAdmin()): ?>
<!-- ADD / EDIT MODAL -->
<div class="modal-overlay <?= ($action === 'add' || $editProject) ? 'open' : '' ?>" id="project-modal">
    <div class="modal">
        <div class="modal-header">
            <h3><?= $editProject ? 'Edit Project' : 'Add New Project' ?></h3>
            <button class="modal-close" onclick="closeModal('project-modal')">✕</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <?php if ($editProject): ?>
                <input type="hidden" name="id" value="<?= $editProject['id'] ?>">
                <?php endif; ?>
                <div class="form-grid-2">
                    <div class="form-group" style="grid-column:1/-1;">
                        <label>Project Name <span class="required">*</span></label>
                        <input type="text" name="name" value="<?= htmlspecialchars($editProject['name'] ?? '') ?>" required placeholder="e.g. AWS EC2 License">
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" name="category" value="<?= htmlspecialchars($editProject['category'] ?? '') ?>" placeholder="e.g. Cloud, Domain, Software">
                    </div>
                    <div class="form-group">
                        <label>Assigned To <span class="required">*</span></label>
                        <select name="assigned_to" required>
                            <option value="">— Select Person —</option>
                            <?php foreach ($users as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= ($editProject['assigned_to'] ?? '') == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Renewal Date <span class="required">*</span></label>
                        <input type="date" name="renewal_date" value="<?= $editProject['renewal_date'] ?? '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Annual Cost ($)</label>
                        <input type="number" name="cost" step="0.01" value="<?= $editProject['cost'] ?? '' ?>" placeholder="0.00">
                    </div>
                    <div class="form-group">
                        <label>Reminder (days before)</label>
                        <select name="reminder_days">
                            <?php foreach ([7,14,30,60,90] as $d): ?>
                            <option value="<?= $d ?>" <?= ($editProject['reminder_days'] ?? 30) == $d ? 'selected' : '' ?>><?= $d ?> days before</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <?php foreach (['active','pending','cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= ($editProject['status'] ?? 'active') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:1/-1;">
                        <label>Description</label>
                        <textarea name="description" placeholder="Optional description..."><?= htmlspecialchars($editProject['description'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group" style="grid-column:1/-1;">
                        <label>Notes</label>
                        <textarea name="notes" placeholder="Internal notes..."><?= htmlspecialchars($editProject['notes'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('project-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><?= $editProject ? 'Update Project' : 'Add Project' ?></button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

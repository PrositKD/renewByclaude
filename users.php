<?php
require_once 'includes/config.php';
requireAdmin();

$action = $_GET['action'] ?? '';

// Handle DELETE
if ($action === 'delete' && isset($_GET['id'])) {
    $uid = (int)$_GET['id'];
    if ($uid === (int)$_SESSION['user_id']) { flash('error', 'You cannot delete yourself.'); }
    else {
        $check = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE assigned_to = ?");
        $check->execute([$uid]);
        if ($check->fetchColumn() > 0) {
            flash('error', 'Cannot delete user — they have projects assigned. Reassign first.');
        } else {
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
            flash('success', 'User deleted.');
        }
    }
    header('Location: users.php'); exit;
}

// Toggle active
if ($action === 'toggle' && isset($_GET['id'])) {
    $uid = (int)$_GET['id'];
    $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?")->execute([$uid]);
    flash('success', 'User status updated.'); header('Location: users.php'); exit;
}

// Handle form submit (add/edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid   = (int)($_POST['id'] ?? 0);
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role  = $_POST['role'] ?? 'user';
    $phone = trim($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!$name || !$email) { flash('error', 'Name and email are required.'); }
    else {
        if ($uid) {
            $fields = "name=?, email=?, role=?, phone=?";
            $params = [$name, $email, $role, $phone];
            if ($pass) { $fields .= ", password=?"; $params[] = password_hash($pass, PASSWORD_DEFAULT); }
            $params[] = $uid;
            $pdo->prepare("UPDATE users SET $fields WHERE id=?")->execute($params);
            flash('success', 'User updated.');
        } else {
            if (!$pass) { flash('error', 'Password is required for new users.'); goto end; }
            $pdo->prepare("INSERT INTO users (name, email, password, role, phone) VALUES (?,?,?,?,?)")
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role, $phone]);
            flash('success', 'User added successfully.');
        }
        header('Location: users.php'); exit;
    }
    end:
}

// Fetch edit target
$editUser = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([(int)$_GET['id']]);
    $editUser = $stmt->fetch();
}

$users = $pdo->query("SELECT u.*, (SELECT COUNT(*) FROM projects p WHERE p.assigned_to = u.id AND p.status='active') AS project_count FROM users u ORDER BY u.role DESC, u.name ASC")->fetchAll();
$pageTitle = 'Users';
include 'includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <span>👥</span>
        <h3><?= count($users) ?> Users</h3>
        <button class="btn btn-primary" onclick="openModal('user-modal')">＋ Add User</button>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Projects</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div class="avatar" style="width:32px;height:32px;font-size:13px;"><?= strtoupper(substr($u['name'],0,1)) ?></div>
                        <?= htmlspecialchars($u['name']) ?>
                        <?php if ($u['id'] == $_SESSION['user_id']): ?><span style="font-size:11px;color:var(--muted);margin-left:4px;">(you)</span><?php endif; ?>
                    </div>
                </td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="badge badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
                <td><?= $u['project_count'] ?> projects</td>
                <td>
                    <?php if ($u['is_active']): ?>
                        <span class="badge badge-active">Active</span>
                    <?php else: ?>
                        <span class="badge badge-expired">Inactive</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex;gap:6px;">
                        <a href="users.php?action=edit&id=<?= $u['id'] ?>" class="btn btn-outline btn-sm">✏️</a>
                        <a href="users.php?action=toggle&id=<?= $u['id'] ?>" class="btn btn-outline btn-sm" title="<?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>"><?= $u['is_active'] ? '🔒' : '🔓' ?></a>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <a href="users.php?action=delete&id=<?= $u['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this user?')">🗑</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<!-- USER MODAL -->
<div class="modal-overlay <?= ($action === 'add' || $editUser) ? 'open' : '' ?>" id="user-modal">
    <div class="modal">
        <div class="modal-header">
            <h3><?= $editUser ? 'Edit User' : 'Add New User' ?></h3>
            <button class="modal-close" onclick="closeModal('user-modal')">✕</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <?php if ($editUser): ?><input type="hidden" name="id" value="<?= $editUser['id'] ?>"><?php endif; ?>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Full Name <span class="required">*</span></label>
                        <input type="text" name="name" value="<?= htmlspecialchars($editUser['name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" value="<?= htmlspecialchars($editUser['email'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role">
                            <option value="user" <?= ($editUser['role'] ?? '') === 'user' ? 'selected' : '' ?>>User</option>
                            <option value="admin" <?= ($editUser['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" value="<?= htmlspecialchars($editUser['phone'] ?? '') ?>" placeholder="+880...">
                    </div>
                    <div class="form-group" style="grid-column:1/-1;">
                        <label>Password <?= $editUser ? '' : '<span class="required">*</span>' ?></label>
                        <input type="password" name="password" placeholder="<?= $editUser ? 'Leave blank to keep current' : 'Min 6 characters' ?>">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('user-modal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><?= $editUser ? 'Update User' : 'Add User' ?></button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

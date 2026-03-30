<?php
// includes/header.php
if (!isset($pageTitle)) $pageTitle = 'Dashboard';
$flash = getFlash();

// Count urgent renewals for sidebar badge
$stmt = $pdo->prepare("SELECT COUNT(*) FROM projects WHERE renewal_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND status = 'active'");
$stmt->execute();
$urgentCount = $stmt->fetchColumn();

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — RenewalTracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/style.css">
</head>
<body>
<div class="layout">
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="logo">🔄</div>
        <div>
            <h1>RenewalTracker</h1>
            <small>Project Management</small>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">Main</div>
        <a href="<?= APP_URL ?>/index.php" class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>">
            <span class="icon">📊</span> Dashboard
        </a>
        <a href="<?= APP_URL ?>/projects.php" class="nav-link <?= $currentPage === 'projects' ? 'active' : '' ?>">
            <span class="icon">📁</span> All Projects
            <?php if ($urgentCount > 0): ?>
                <span class="badge-count"><?= $urgentCount ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= APP_URL ?>/projects.php?filter=expiring" class="nav-link <?= ($currentPage === 'projects' && ($_GET['filter'] ?? '') === 'expiring') ? 'active' : '' ?>">
            <span class="icon">⚠️</span> Expiring Soon
        </a>
        <a href="<?= APP_URL ?>/projects.php?filter=expired" class="nav-link">
            <span class="icon">🔴</span> Expired
        </a>
        <?php if (isAdmin()): ?>
        <div class="nav-section">Admin</div>
        <a href="<?= APP_URL ?>/users.php" class="nav-link <?= $currentPage === 'users' ? 'active' : '' ?>">
            <span class="icon">👥</span> Users
        </a>
        <a href="<?= APP_URL ?>/reminders.php" class="nav-link <?= $currentPage === 'reminders' ? 'active' : '' ?>">
            <span class="icon">🔔</span> Reminder Logs
        </a>
        <a href="<?= APP_URL ?>/reports.php" class="nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
            <span class="icon">📈</span> Reports
        </a>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="avatar"><?= strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)) ?></div>
            <div>
                <div class="name"><?= htmlspecialchars($_SESSION['name'] ?? '') ?></div>
                <div class="role"><?= ucfirst($_SESSION['role'] ?? '') ?></div>
            </div>
            <a href="<?= APP_URL ?>/logout.php" class="logout-btn" title="Logout">↩</a>
        </div>
    </div>
</aside>
<div class="main">
    <div class="topbar">
        <div class="topbar-title"><?= htmlspecialchars($pageTitle) ?></div>
        <div class="topbar-actions">
            <?php if (isAdmin()): ?>
            <a href="<?= APP_URL ?>/projects.php?action=add" class="btn btn-primary">
                ＋ New Project
            </a>
            <?php endif; ?>
            <div style="font-size:13px;color:var(--muted);"><?= date('D, M j Y') ?></div>
        </div>
    </div>
    <div class="content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'danger' : 'warning') ?>">
        <?= $flash['type'] === 'success' ? '✅' : ($flash['type'] === 'error' ? '❌' : '⚠️') ?>
        <?= htmlspecialchars($flash['msg']) ?>
    </div>
    <?php endif; ?>

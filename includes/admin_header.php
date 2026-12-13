<?php
/**
 * Admin layout header. Pages must call require_admin() BEFORE including this file.
 * Set before including:  $pageTitle, $active
 */
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Dashboard';
$active    = $active ?? '';
$unread    = count_rows('contact_messages', 'is_read = 0');
$me        = admin_user();

$menu = [
    'dashboard' => ['dashboard.php',        'Dashboard',        '▦'],
    'classes'   => ['classes.php',          'Classes',          '▤'],
    'subjects'  => ['subjects.php',         'Subjects',         '✎'],
    'upload'    => ['upload-material.php',  'Upload Material',  '⇪'],
    'materials' => ['manage-materials.php', 'Manage Materials', '☰'],
    'teachers'  => ['teachers.php',         'Teachers',         '☺'],
    'news'      => ['announcements.php',    'Announcements',    '✉'],
    'gallery'   => ['gallery.php',          'Gallery',          '▣'],
    'messages'  => ['messages.php',         'Messages',         '✆'],
    'settings'  => ['settings.php',         'Settings',         '⚙'],
];
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e($pageTitle) ?> | Admin - <?= e(setting('school_name', 'Naz Public Model School')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/images/logo.svg')) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Nastaliq+Urdu:wght@400;600&amp;family=Poppins:wght@300;400;500;600&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-layout">
    <aside class="admin-sidebar" id="adminSidebar">
        <a class="admin-brand" href="<?= e(url('admin/dashboard.php')) ?>">
            <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="" width="40" height="40">
            <span><strong>NAZ School</strong><small>Admin Panel</small></span>
        </a>
        <nav class="admin-nav" aria-label="Admin">
            <?php foreach ($menu as $key => [$file, $label, $icon]): ?>
                <a href="<?= e(url('admin/' . $file)) ?>" class="<?= $key === $active ? 'active' : '' ?>">
                    <span class="ico" aria-hidden="true"><?= $icon ?></span><?= e($label) ?>
                    <?php if ($key === 'messages' && $unread > 0): ?><span class="count-pill"><?= (int)$unread ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
            <hr>
            <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener"><span class="ico" aria-hidden="true">↗</span>View Website</a>
            <a href="<?= e(url('admin/logout.php?token=' . rawurlencode(csrf_token()))) ?>"><span class="ico" aria-hidden="true">⏻</span>Logout</a>
        </nav>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar">
            <button class="admin-menu-btn" id="adminMenuBtn" aria-label="Toggle menu" aria-controls="adminSidebar">☰</button>
            <h1><?= e($pageTitle) ?></h1>
            <div class="admin-user">
                <span><?= e($me['full_name'] ?? '') ?> <em class="role-tag"><?= admin_is_super() ? 'Super Admin' : 'Editor' ?></em></span>
            </div>
        </header>
        <div class="admin-content">
            <?= render_flash() ?>

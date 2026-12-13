<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

if (is_admin()) {
    redirect('admin/dashboard.php');
}
$error    = '';
$username = '';
if (is_post()) {
    require_csrf();
    $username = post('username');
    $error    = admin_login($username, (string)($_POST['password'] ?? '')) ?? '';
    if ($error === '') {
        redirect('admin/dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Admin Login | <?= e(setting('school_name', 'Naz Public Model School')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/images/logo.svg')) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="login-body">
<div class="login-card">
    <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="" width="84" height="84">
    <h1><?= e(setting('school_name', 'Naz Public Model School')) ?></h1>
    <p class="muted">Administrator sign in</p>
    <?= render_flash() ?>
    <?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required maxlength="50" autocomplete="username" value="<?= e($username) ?>" autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-gold btn-block">Sign in</button>
    </form>
    <p class="auth-alt"><a href="<?= e(url('index.php')) ?>">&larr; Back to website</a></p>
</div>
</body>
</html>

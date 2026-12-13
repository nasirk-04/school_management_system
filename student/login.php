<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

$next = get_str('next', post('next'));
if (is_student()) {
    header('Location: ' . safe_next($next, 'student/dashboard.php'));
    exit;
}
$pageTitle = t('student_login');
$active    = '';
$errors    = [];
$email     = '';

if (is_post()) {
    require_csrf();
    $email = strtolower(post('email'));
    $err   = student_login($email, (string)($_POST['password'] ?? ''));
    if ($err === null) {
        header('Location: ' . safe_next($next, 'student/dashboard.php'));
        exit;
    }
    $errors[] = $err;
}

require dirname(__DIR__) . '/includes/header.php';
page_hero(t('student_login'), t('login_sub'));
?>
<section class="section">
    <div class="container auth-wrap">
        <div class="form-card reveal">
            <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="next" value="<?= e($next) ?>">
                <div class="form-group">
                    <label for="email"><?= e(t('email')) ?></label>
                    <input type="email" id="email" name="email" required maxlength="150" autocomplete="username" value="<?= e($email) ?>" autofocus>
                </div>
                <div class="form-group">
                    <label for="password"><?= e(t('password')) ?></label>
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-gold btn-block"><?= e(t('login')) ?></button>
            </form>
            <p class="auth-alt"><?= e(t('no_account')) ?> <a href="<?= e(url('student/register.php')) ?>"><?= e(t('register')) ?></a></p>
        </div>
    </div>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

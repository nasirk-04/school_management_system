<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

$me      = require_student();
$classes = get_classes();
$errors  = [];
$pwErr   = [];

if (is_post()) {
    require_csrf();
    $action = post('action');

    if ($action === 'profile') {
        $name  = post('full_name');
        $phone = post('phone');
        $cid   = post_int('class_id');
        if (str_len($name) < 2 || str_len($name) > 100) {
            $errors[] = t('err_name');
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{6,30}$/', $phone)) {
            $errors[] = t('err_phone');
        }
        $ok = false;
        foreach ($classes as $c) {
            $ok = $ok || (int)$c['id'] === $cid;
        }
        if (!$ok) {
            $errors[] = t('err_class');
        }
        if (!$errors) {
            db()->prepare('UPDATE students SET full_name = ?, phone = ?, class_id = ? WHERE id = ?')
                ->execute([$name, $phone !== '' ? $phone : null, $cid, $me['id']]);
            flash('success', t('profile_saved'));
            redirect('student/profile.php');
        }
        $me['full_name'] = $name; $me['phone'] = $phone; $me['class_id'] = $cid;
    } elseif ($action === 'password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $new2 = (string)($_POST['new_password2'] ?? '');
        if (!password_verify($cur, $me['password_hash'])) {
            $pwErr[] = t('err_pw_current');
        }
        if ($new !== $new2) {
            $pwErr[] = t('err_pw_match');
        } elseif (password_problem($new) !== null) {
            $pwErr[] = t('err_pw_rule');
        }
        if (!$pwErr) {
            db()->prepare('UPDATE students SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            session_regenerate_id(true);
            flash('success', t('password_changed'));
            redirect('student/profile.php');
        }
    }
}

$pageTitle = t('profile');
$active    = '';
require dirname(__DIR__) . '/includes/header.php';
page_hero(t('profile'));
?>
<section class="section">
    <div class="container two-col">
        <div class="form-card reveal">
            <h2><?= e(t('profile')) ?></h2>
            <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
            <form method="post" novalidate>
                <?= csrf_field() ?><input type="hidden" name="action" value="profile">
                <div class="form-group">
                    <label for="email"><?= e(t('email')) ?></label>
                    <input type="email" id="email" value="<?= e($me['email']) ?>" disabled>
                </div>
                <div class="form-group">
                    <label for="full_name"><?= e(t('full_name')) ?> *</label>
                    <input type="text" id="full_name" name="full_name" required maxlength="100" value="<?= e($me['full_name']) ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone"><?= e(t('phone')) ?></label>
                        <input type="tel" id="phone" name="phone" maxlength="30" value="<?= e((string)$me['phone']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="class_id"><?= e(t('class')) ?></label>
                        <select id="class_id" name="class_id">
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= (int)$me['class_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e(loc($c, 'name')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-gold"><?= e(t('save')) ?></button>
            </form>
        </div>
        <div class="form-card reveal">
            <h2><?= e(t('change_password')) ?></h2>
            <?php foreach ($pwErr as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
            <form method="post" novalidate autocomplete="off">
                <?= csrf_field() ?><input type="hidden" name="action" value="password">
                <div class="form-group">
                    <label for="current_password"><?= e(t('current_password')) ?></label>
                    <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label for="new_password"><?= e(t('new_password')) ?></label>
                    <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="new_password2"><?= e(t('confirm_password')) ?></label>
                    <input type="password" id="new_password2" name="new_password2" required minlength="8" autocomplete="new-password">
                </div>
                <p class="form-hint"><?= e(t('err_pw_rule')) ?></p>
                <button type="submit" class="btn btn-navy"><?= e(t('change_password')) ?></button>
            </form>
        </div>
    </div>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

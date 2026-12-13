<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

if (is_student()) {
    redirect('student/dashboard.php');
}
$pageTitle = t('register');
$active    = '';
$classes   = get_classes();
$errors    = [];
$v         = ['full_name' => '', 'email' => '', 'phone' => '', 'class_id' => 0];

if (is_post()) {
    require_csrf();
    $v = ['full_name' => post('full_name'), 'email' => strtolower(post('email')), 'phone' => post('phone'), 'class_id' => post_int('class_id')];
    $pw  = (string)($_POST['password'] ?? '');
    $pw2 = (string)($_POST['password2'] ?? '');

    if (str_len($v['full_name']) < 2 || str_len($v['full_name']) > 100) {
        $errors[] = t('err_name');
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 150) {
        $errors[] = t('err_email');
    }
    if ($v['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,30}$/', $v['phone'])) {
        $errors[] = t('err_phone');
    }
    $classOk = false;
    foreach ($classes as $c) {
        $classOk = $classOk || (int)$c['id'] === $v['class_id'];
    }
    if (!$classOk) {
        $errors[] = t('err_class');
    }
    if ($pw !== $pw2) {
        $errors[] = t('err_pw_match');
    } elseif (($p = password_problem($pw)) !== null) {
        $errors[] = t('err_pw_rule');
    }
    if (!$errors) {
        $st = db()->prepare('SELECT COUNT(*) FROM students WHERE email = ?');
        $st->execute([$v['email']]);
        if ((int)$st->fetchColumn() > 0) {
            $errors[] = t('err_email_taken');
        }
    }
    if (!$errors) {
        db()->prepare('INSERT INTO students (full_name, email, phone, password_hash, class_id) VALUES (?,?,?,?,?)')
            ->execute([$v['full_name'], $v['email'], $v['phone'] !== '' ? $v['phone'] : null, password_hash($pw, PASSWORD_DEFAULT), $v['class_id']]);
        flash('success', t('registered_ok'));
        redirect('student/login.php');
    }
}

require dirname(__DIR__) . '/includes/header.php';
page_hero(t('register'), t('register_sub'));
?>
<section class="section">
    <div class="container auth-wrap">
        <div class="form-card reveal">
            <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="full_name"><?= e(t('full_name')) ?> *</label>
                    <input type="text" id="full_name" name="full_name" required maxlength="100" value="<?= e($v['full_name']) ?>">
                </div>
                <div class="form-group">
                    <label for="email"><?= e(t('email')) ?> *</label>
                    <input type="email" id="email" name="email" required maxlength="150" autocomplete="email" value="<?= e($v['email']) ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone"><?= e(t('phone')) ?></label>
                        <input type="tel" id="phone" name="phone" maxlength="30" value="<?= e($v['phone']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="class_id"><?= e(t('class')) ?> *</label>
                        <select id="class_id" name="class_id" required>
                            <option value=""><?= e(t('select_class')) ?></option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= $v['class_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e(loc($c, 'name')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="password"><?= e(t('password')) ?> *</label>
                        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label for="password2"><?= e(t('confirm_password')) ?> *</label>
                        <input type="password" id="password2" name="password2" required minlength="8" autocomplete="new-password">
                    </div>
                </div>
                <p class="form-hint"><?= e(t('err_pw_rule')) ?></p>
                <button type="submit" class="btn btn-gold btn-block"><?= e(t('create_account')) ?></button>
            </form>
            <p class="auth-alt"><?= e(t('have_account')) ?> <a href="<?= e(url('student/login.php')) ?>"><?= e(t('student_login')) ?></a></p>
        </div>
    </div>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = t('nav_admissions');
$active    = 'admissions';
$info      = setting_lang('admissions_info');
$classes   = get_classes();
$errors    = [];
$v         = ['name' => '', 'email' => '', 'phone' => '', 'class_id' => 0, 'message' => ''];

if (is_post()) {
    require_csrf();
    $v = [
        'name' => post('name'), 'email' => strtolower(post('email')), 'phone' => post('phone'),
        'class_id' => post_int('class_id'), 'message' => post('message'),
    ];
    $className = '';
    foreach ($classes as $c) {
        if ((int)$c['id'] === $v['class_id']) {
            $className = $c['name'];
        }
    }
    if ($className === '') {
        $errors[] = t('err_class');
    }
    if (!$errors) {
        $msg = $v['message'] !== '' ? $v['message'] : '(No additional message)';
        $err = save_contact_message($v['name'], $v['email'], $v['phone'], 'Admission enquiry - ' . $className, $msg, post('website'));
        if ($err) {
            $errors[] = $err;
        } else {
            flash('success', t('enquiry_sent'));
            redirect('admissions.php');
        }
    }
}

require __DIR__ . '/includes/header.php';
page_hero(t('nav_admissions'), t('admissions_sub'));
?>
<section class="section">
    <div class="container two-col">
        <div class="reveal">
            <h2><?= e(t('admission_info')) ?></h2>
            <?php if ($info !== ''): ?>
                <div class="prose"><p><?= nl2br_e($info) ?></p></div>
            <?php else: ?>
                <p class="muted"><?= e(t('admissions_pending')) ?></p>
            <?php endif; ?>
            <?php if (setting('phone') !== ''): ?><p>&#9742; <strong><?= e(setting('phone')) ?></strong></p><?php endif; ?>
            <?php if (setting('office_hours') !== ''): ?><p>&#9719; <?= e(setting('office_hours')) ?></p><?php endif; ?>
        </div>
        <div class="form-card reveal">
            <h2><?= e(t('admission_enquiry')) ?></h2>
            <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                <div class="form-group">
                    <label for="name"><?= e(t('parent_name')) ?> *</label>
                    <input type="text" id="name" name="name" required maxlength="100" value="<?= e($v['name']) ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone"><?= e(t('phone')) ?></label>
                        <input type="tel" id="phone" name="phone" maxlength="30" value="<?= e($v['phone']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="email"><?= e(t('email')) ?></label>
                        <input type="email" id="email" name="email" maxlength="150" value="<?= e($v['email']) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="class_id"><?= e(t('class_applying')) ?> *</label>
                    <select id="class_id" name="class_id" required>
                        <option value=""><?= e(t('select_class')) ?></option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $v['class_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e(loc($c, 'name')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="message"><?= e(t('message_optional')) ?></label>
                    <textarea id="message" name="message" rows="4" maxlength="3000"><?= e($v['message']) ?></textarea>
                </div>
                <p class="form-hint"><?= e(t('provide_phone_or_email')) ?></p>
                <button type="submit" class="btn btn-gold btn-block"><?= e(t('send_enquiry')) ?></button>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

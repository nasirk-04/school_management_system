<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = t('nav_contact');
$active    = 'contact';
$errors    = [];
$v         = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];

if (is_post()) {
    require_csrf();
    $v = [
        'name' => post('name'), 'email' => strtolower(post('email')), 'phone' => post('phone'),
        'subject' => post('subject'), 'message' => post('message'),
    ];
    $err = save_contact_message($v['name'], $v['email'], $v['phone'], $v['subject'], $v['message'], post('website'));
    if ($err) {
        $errors[] = $err;
    } else {
        flash('success', t('message_sent'));
        redirect('contact.php');
    }
}

require __DIR__ . '/includes/header.php';
page_hero(t('nav_contact'), t('contact_sub'));
?>
<section class="section">
    <div class="container two-col">
        <div class="reveal">
            <h2><?= e(t('get_in_touch')) ?></h2>
            <ul class="contact-list">
                <?php if (setting('address') !== ''): ?><li><span>&#9906;</span><div><strong><?= e(t('address')) ?></strong><br><?= e(setting('address')) ?></div></li><?php endif; ?>
                <?php if (setting('phone') !== ''): ?><li><span>&#9742;</span><div><strong><?= e(t('phone')) ?></strong><br><?= e(setting('phone')) ?></div></li><?php endif; ?>
                <?php if (setting('email') !== ''): ?><li><span>&#9993;</span><div><strong><?= e(t('email')) ?></strong><br><?= e(setting('email')) ?></div></li><?php endif; ?>
                <?php if (setting('office_hours') !== ''): ?><li><span>&#9719;</span><div><strong><?= e(t('office_hours')) ?></strong><br><?= e(setting('office_hours')) ?></div></li><?php endif; ?>
            </ul>
            <?php if (setting('address') === '' && setting('phone') === '' && setting('email') === ''): ?>
                <p class="muted"><?= e(t('contact_pending')) ?></p>
            <?php endif; ?>
        </div>
        <div class="form-card reveal">
            <h2><?= e(t('send_message')) ?></h2>
            <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                <div class="form-group">
                    <label for="name"><?= e(t('full_name')) ?> *</label>
                    <input type="text" id="name" name="name" required maxlength="100" value="<?= e($v['name']) ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="email"><?= e(t('email')) ?></label>
                        <input type="email" id="email" name="email" maxlength="150" value="<?= e($v['email']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone"><?= e(t('phone')) ?></label>
                        <input type="tel" id="phone" name="phone" maxlength="30" value="<?= e($v['phone']) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="subject"><?= e(t('subject_line')) ?></label>
                    <input type="text" id="subject" name="subject" maxlength="200" value="<?= e($v['subject']) ?>">
                </div>
                <div class="form-group">
                    <label for="message"><?= e(t('message')) ?> *</label>
                    <textarea id="message" name="message" rows="5" required maxlength="3000"><?= e($v['message']) ?></textarea>
                </div>
                <p class="form-hint"><?= e(t('provide_phone_or_email')) ?></p>
                <button type="submit" class="btn btn-gold btn-block"><?= e(t('send_message')) ?></button>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

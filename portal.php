<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = t('nav_portal');
$active    = 'portal';
$student   = is_student() ? student_user() : null;
$defaultClass = 0;
if ($student) {
    $st = db()->prepare('SELECT class_id FROM students WHERE id = ?');
    $st->execute([$student['id']]);
    $defaultClass = (int)($st->fetchColumn() ?: 0);
}

require __DIR__ . '/includes/header.php';
page_hero(t('nav_portal'), t('portal_sub'));
?>
<section class="section">
    <div class="container">
        <?php if ($student): ?>
            <p class="welcome-line reveal"><?= e(t("welcome")) ?>, <strong><?= e($student["name"]) ?></strong> &middot; <a href="<?= e(url("student/dashboard.php")) ?>"><?= e(t("my_dashboard")) ?></a></p>
        <?php else: ?>
            <p class="welcome-line reveal"><?= e(t("portal_login_hint")) ?> <a href="<?= e(url("student/login.php")) ?>"><?= e(t("student_login")) ?></a> / <a href="<?= e(url("student/register.php")) ?>"><?= e(t("register")) ?></a></p>
        <?php endif; ?>
        <?= render_material_browser(['types' => array_keys(MATERIAL_TYPES), 'default_class' => $defaultClass]) ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

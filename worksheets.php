<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = t('nav_worksheets');
$active    = 'worksheets';
$student   = is_student() ? student_user() : null;
$defaultClass = 0;
if ($student) {
    $st = db()->prepare('SELECT class_id FROM students WHERE id = ?');
    $st->execute([$student['id']]);
    $defaultClass = (int)($st->fetchColumn() ?: 0);
}

require __DIR__ . '/includes/header.php';
page_hero(t('nav_worksheets'), t('worksheets_sub'));
?>
<section class="section">
    <div class="container">

        <?= render_material_browser(['types' => ['worksheet'], 'default_class' => $defaultClass]) ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

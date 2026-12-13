<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = t('nav_teachers');
$active    = 'teachers';
$teachers  = db()->query('SELECT * FROM teachers WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();

require __DIR__ . '/includes/header.php';
page_hero(t('nav_teachers'), t('teachers_sub'));
?>
<section class="section">
    <div class="container">
        <?php if (!$teachers): ?>
            <p class="muted center"><?= e(t('no_teachers')) ?></p>
        <?php else: ?>
            <div class="grid grid-4">
                <?php foreach ($teachers as $tc): $nm = loc($tc, 'name'); ?>
                    <article class="teacher-card reveal">
                        <?php if (!empty($tc['photo'])): ?>
                            <img class="teacher-photo" src="<?= e(image_url('teachers', $tc['photo'])) ?>" alt="<?= e($nm) ?>" loading="lazy">
                        <?php else: ?>
                            <div class="teacher-photo teacher-initial" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($nm, 0, 1))) ?></div>
                        <?php endif; ?>
                        <h3><?= e($nm) ?></h3>
                        <?php if (loc($tc, 'designation') !== ''): ?><p class="teacher-role"><?= e(loc($tc, 'designation')) ?></p><?php endif; ?>
                        <?php if (!empty($tc['qualification'])): ?><p class="teacher-meta"><?= e($tc['qualification']) ?></p><?php endif; ?>
                        <?php if (!empty($tc['subjects_taught'])): ?><p class="teacher-meta"><?= e($tc['subjects_taught']) ?></p><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

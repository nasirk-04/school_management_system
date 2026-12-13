<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$active = 'classes';
$id     = get_int('id');
$class  = null;

if ($id > 0) {
    $st = db()->prepare('SELECT * FROM classes WHERE id = ? AND is_active = 1');
    $st->execute([$id]);
    $class = $st->fetch() ?: null;
    if (!$class) {
        http_response_code(404);
    }
}

$pageTitle = $class ? loc($class, 'name') : t('nav_classes');
require __DIR__ . '/includes/header.php';

if ($class):
    $subjects = get_subjects((int)$class['id']);
    $counts   = [];
    $st = db()->prepare('SELECT material_type, COUNT(*) c FROM study_material WHERE class_id = ? GROUP BY material_type');
    $st->execute([$class['id']]);
    foreach ($st as $r) {
        $counts[$r['material_type']] = (int)$r['c'];
    }
    $latest = fetch_materials(['class_id' => (int)$class['id']], 1, 6)['rows'];
    page_hero(loc($class, 'name'), t('class_section_sub'));
?>
<section class="section">
    <div class="container">
        <p><a class="link-more" href="<?= e(url('classes.php')) ?>">&larr; <?= e(t('all_classes')) ?></a></p>

        <h2 class="mt-sm"><?= e(t('subjects')) ?></h2>
        <?php if (!$subjects): ?>
            <p class="muted"><?= e(t('no_subjects')) ?></p>
        <?php else: ?>
            <div class="chip-row">
                <?php foreach ($subjects as $s): ?>
                    <a class="chip" href="<?= e(url('portal.php?class_id=' . (int)$class['id'] . '&subject_id=' . (int)$s['id'])) ?>"><?= e(loc($s, 'name')) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2 class="mt"><?= e(t('study_material')) ?></h2>
        <div class="grid grid-5">
            <?php foreach (MATERIAL_TYPES as $k => $_): ?>
                <a class="type-tile reveal" href="<?= e(url('portal.php?class_id=' . (int)$class['id'] . '&material_type=' . $k)) ?>">
                    <strong><?= (int)($counts[$k] ?? 0) ?></strong>
                    <span><?= e(type_label($k)) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($latest): ?>
            <h2 class="mt"><?= e(t('latest_materials')) ?></h2>
            <div class="grid grid-3">
                <?php foreach ($latest as $m) { echo render_material_card($m); } ?>
            </div>
            <p class="center mt"><a class="btn btn-navy" href="<?= e(url('portal.php?class_id=' . (int)$class['id'])) ?>"><?= e(t('browse_all')) ?></a></p>
        <?php else: ?>
            <p class="muted mt"><?= e(t('no_materials_hint')) ?></p>
        <?php endif; ?>
    </div>
</section>
<?php
elseif ($id > 0):
    page_hero(t('not_found'));
    echo '<section class="section"><div class="container center"><p><a class="btn btn-navy" href="' . e(url('classes.php')) . '">' . e(t('all_classes')) . '</a></p></div></section>';
else:
    $rows = db()->query('SELECT c.*,
                (SELECT COUNT(*) FROM subjects s WHERE s.class_id = c.id) AS subject_count,
                (SELECT COUNT(*) FROM study_material m WHERE m.class_id = c.id) AS material_count
             FROM classes c WHERE c.is_active = 1 ORDER BY c.sort_order, c.id')->fetchAll();
    page_hero(t('nav_classes'), t('our_classes_sub'));
?>
<section class="section">
    <div class="container">
        <div class="grid grid-4">
            <?php foreach ($rows as $c): ?>
                <a class="class-card reveal" href="<?= e(url('classes.php?id=' . (int)$c['id'])) ?>">
                    <h3><?= e(loc($c, 'name')) ?></h3>
                    <?php if (!empty($c['description'])): ?><p><?= e($c['description']) ?></p><?php endif; ?>
                    <p class="class-meta"><?= (int)$c['subject_count'] ?> <?= e(t('subjects')) ?> &middot; <?= (int)$c['material_count'] ?> <?= e(t('files')) ?></p>
                    <span class="link-more"><?= e(t('open_section')) ?> &rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>

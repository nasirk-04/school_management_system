<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

$me = require_student();
$classes = get_classes();

// Class selection
if (is_post()) {
    require_csrf();
    $cid = post_int('class_id');
    foreach ($classes as $c) {
        if ((int)$c['id'] === $cid) {
            db()->prepare('UPDATE students SET class_id = ? WHERE id = ?')->execute([$cid, $me['id']]);
            flash('success', t('class_updated'));
            redirect('student/dashboard.php');
        }
    }
    flash('error', t('err_class'));
    redirect('student/dashboard.php');
}

$pageTitle = t('my_dashboard');
$active    = '';
$classId   = (int)($me['class_id'] ?? 0);
$className = '';
foreach ($classes as $c) {
    if ((int)$c['id'] === $classId) {
        $className = loc($c, 'name');
    }
}

$materials = $classId ? fetch_materials(['class_id' => $classId], 1, 6) : ['rows' => [], 'total' => 0];
$st = db()->prepare("SELECT COUNT(*) FROM download_history WHERE student_id = ? AND action = 'download'");
$st->execute([$me['id']]);
$totalDownloads = (int)$st->fetchColumn();

$st = db()->prepare('SELECT h.id, h.action, h.downloaded_at, m.id AS material_id, m.title, m.material_type,
                            s.name AS subject_name, s.name_ur AS subject_name_ur
                     FROM download_history h
                     JOIN study_material m ON m.id = h.material_id
                     JOIN subjects s ON s.id = m.subject_id
                     WHERE h.student_id = ? ORDER BY h.downloaded_at DESC, h.id DESC LIMIT 15');
$st->execute([$me['id']]);
$history = $st->fetchAll();

require dirname(__DIR__) . '/includes/header.php';
page_hero(t('welcome') . ', ' . $me['full_name']);
?>
<section class="section">
    <div class="container">
        <div class="dash-grid">
            <div class="dash-card reveal">
                <h3><?= e(t('my_class')) ?></h3>
                <p class="big"><?= $className !== '' ? e($className) : '—' ?></p>
                <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <label for="class_id" class="sr-only"><?= e(t('class')) ?></label>
                    <select id="class_id" name="class_id">
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $classId === (int)$c['id'] ? 'selected' : '' ?>><?= e(loc($c, 'name')) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-sm btn-navy" type="submit"><?= e(t('change_class')) ?></button>
                </form>
            </div>
            <div class="dash-card reveal"><h3><?= e(t('materials_for_class')) ?></h3><p class="big"><?= (int)$materials['total'] ?></p>
                <a class="link-more" href="<?= e(url('portal.php' . ($classId ? '?class_id=' . $classId : ''))) ?>"><?= e(t('open_portal')) ?> &rarr;</a></div>
            <div class="dash-card reveal"><h3><?= e(t('my_downloads')) ?></h3><p class="big"><?= $totalDownloads ?></p>
                <a class="link-more" href="<?= e(url('student/profile.php')) ?>"><?= e(t('profile')) ?> &rarr;</a></div>
        </div>

        <h2 class="mt"><?= e(t('materials_for_class')) ?></h2>
        <?php if (!$materials['rows']): ?>
            <p class="muted"><?= e(t('no_materials_hint')) ?></p>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($materials['rows'] as $m) { echo render_material_card($m); } ?>
            </div>
        <?php endif; ?>

        <h2 class="mt"><?= e(t('download_history')) ?></h2>
        <?php if (!$history): ?>
            <p class="muted"><?= e(t('no_history')) ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th><?= e(t('title')) ?></th><th><?= e(t('subject')) ?></th><th><?= e(t('type')) ?></th><th><?= e(t('action')) ?></th><th><?= e(t('date')) ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td><a href="<?= e(url('download.php?id=' . (int)$h['material_id'] . '&mode=view')) ?>" target="_blank" rel="noopener"><?= e($h['title']) ?></a></td>
                            <td><?= e(loc(['name' => $h['subject_name'], 'name_ur' => $h['subject_name_ur']], 'name')) ?></td>
                            <td><?= e(type_label($h['material_type'])) ?></td>
                            <td><?= e($h['action'] === 'view' ? t('preview') : t('download')) ?></td>
                            <td><?= e(date('d M Y, H:i', strtotime($h['downloaded_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

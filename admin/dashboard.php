<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

$pageTitle = 'Dashboard';
$active    = 'dashboard';

$cards = [
    ['Total Classes',         count_rows('classes'),                                              'classes.php'],
    ['Total Subjects',        count_rows('subjects'),                                             'subjects.php'],
    ['Uploaded Notes',        count_rows('study_material', "material_type = 'notes'"),            'manage-materials.php?material_type=notes'],
    ['Examination Papers',    count_rows('study_material', "material_type IN ('past_paper','model_paper')"), 'manage-materials.php?material_type=past_paper'],
    ['Worksheets',            count_rows('study_material', "material_type = 'worksheet'"),        'manage-materials.php?material_type=worksheet'],
    ['Syllabus Files',        count_rows('study_material', "material_type = 'syllabus'"),        'manage-materials.php?material_type=syllabus'],
    ['Registered Students',   count_rows('students'),                                             null],
    ['Unread Messages',       count_rows('contact_messages', 'is_read = 0'),                      'messages.php?filter=unread'],
];
$recent   = fetch_materials([], 1, 6)['rows'];
$messages = db()->query('SELECT * FROM contact_messages ORDER BY created_at DESC, id DESC LIMIT 5')->fetchAll();
$totalDl  = (int)db()->query('SELECT COALESCE(SUM(download_count),0) FROM study_material')->fetchColumn();

require dirname(__DIR__) . '/includes/admin_header.php';
?>
<div class="stat-cards">
    <?php foreach ($cards as [$label, $n, $link]): ?>
        <?php $tag = $link ? 'a href="' . e(url('admin/' . $link)) . '"' : 'div'; ?>
        <<?= $tag ?> class="stat-card">
            <strong><?= (int)$n ?></strong><span><?= e($label) ?></span>
        </<?= $link ? 'a' : 'div' ?>>
    <?php endforeach; ?>
</div>

<div class="admin-two">
    <section class="panel">
        <div class="panel-head"><h2>Recent uploads</h2><a class="btn btn-sm btn-gold" href="<?= e(url('admin/upload-material.php')) ?>">+ Upload</a></div>
        <?php if (!$recent): ?><p class="muted">Nothing uploaded yet.</p><?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Title</th><th>Class</th><th>Type</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $m): ?>
                <tr><td><?= e($m['title']) ?></td><td><?= e($m['class_name']) ?></td><td><?= e(MATERIAL_TYPES[$m['material_type']]) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
        <p class="muted small">Total downloads so far: <strong><?= $totalDl ?></strong></p>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Latest messages</h2><a class="btn btn-sm btn-outline" href="<?= e(url('admin/messages.php')) ?>">View all</a></div>
        <?php if (!$messages): ?><p class="muted">No messages yet.</p><?php else: ?>
        <ul class="msg-list">
            <?php foreach ($messages as $m): ?>
                <li class="<?= $m['is_read'] ? '' : 'unread' ?>">
                    <a href="<?= e(url('admin/messages.php?view=' . (int)$m['id'])) ?>"><strong><?= e($m['name']) ?></strong> — <?= e(excerpt((string)($m['subject'] ?: $m['message']), 60)) ?></a>
                    <small><?= e(date('d M, H:i', strtotime($m['created_at']))) ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
</div>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>

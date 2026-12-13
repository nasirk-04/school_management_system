<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

$classes  = get_classes(false);
$classIds = array_map(static fn($c) => (int)$c['id'], $classes);

if (is_post()) {
    require_csrf();
    $action  = post('action');
    $id      = post_int('id');
    $classId = post_int('class_id');
    $name    = post('name');
    $nameUr  = post('name_ur');
    $back    = 'admin/subjects.php' . ($classId ? '?class_id=' . $classId : '');

    if (in_array($action, ['add', 'edit'], true)) {
        $dup = db()->prepare('SELECT COUNT(*) FROM subjects WHERE class_id = ? AND name = ? AND id <> ?');
        $dup->execute([$classId, $name, $id]);
        if (!in_array($classId, $classIds, true)) {
            flash('error', 'Please choose a class.');
        } elseif (str_len($name) < 1 || str_len($name) > 100 || str_len($nameUr) > 150) {
            flash('error', 'Subject name is required (max 100 characters).');
        } elseif ((int)$dup->fetchColumn() > 0) {
            flash('error', 'That class already has a subject with this name.');
        } elseif ($action === 'add') {
            db()->prepare('INSERT INTO subjects (class_id, name, name_ur) VALUES (?,?,?)')->execute([$classId, $name, $nameUr ?: null]);
            flash('success', 'Subject added.');
        } else {
            db()->prepare('UPDATE subjects SET class_id=?, name=?, name_ur=? WHERE id=?')->execute([$classId, $name, $nameUr ?: null, $id]);
            // keep materials consistent if the subject moved to another class
            db()->prepare('UPDATE study_material SET class_id = ? WHERE subject_id = ?')->execute([$classId, $id]);
            flash('success', 'Subject updated.');
        }
    } elseif ($action === 'delete') {
        $st = db()->prepare('SELECT material_type, file_name FROM study_material WHERE subject_id = ?');
        $st->execute([$id]);
        delete_material_files($st->fetchAll());
        db()->prepare('DELETE FROM subjects WHERE id = ?')->execute([$id]);
        flash('success', 'Subject (and its materials) deleted.');
    }
    redirect($back);
}

$filterClass = get_int('class_id');
$edit = null;
if (get_int('edit') > 0) {
    $st = db()->prepare('SELECT * FROM subjects WHERE id = ?');
    $st->execute([get_int('edit')]);
    $edit = $st->fetch() ?: null;
}
$sql = 'SELECT s.*, c.name AS class_name, (SELECT COUNT(*) FROM study_material m WHERE m.subject_id = s.id) AS materials
        FROM subjects s JOIN classes c ON c.id = s.class_id' . ($filterClass ? ' WHERE s.class_id = ?' : '') . ' ORDER BY c.sort_order, s.name';
$st = db()->prepare($sql);
$st->execute($filterClass ? [$filterClass] : []);
$rows = $st->fetchAll();

$pageTitle = 'Manage Subjects';
$active    = 'subjects';
require dirname(__DIR__) . '/includes/admin_header.php';
$preClass = (int)($edit['class_id'] ?? $filterClass);
?>
<div class="admin-two">
    <section class="panel">
        <h2><?= $edit ? 'Edit subject' : 'Add subject' ?></h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
            <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
            <div class="form-group"><label for="class_id">Class *</label>
                <select id="class_id" name="class_id" required>
                    <option value="">— Select class —</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $preClass === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="form-group"><label for="name">Subject name *</label>
                <input id="name" name="name" required maxlength="100" value="<?= e($edit['name'] ?? '') ?>"></div>
            <div class="form-group"><label for="name_ur">Urdu name</label>
                <input id="name_ur" name="name_ur" maxlength="150" dir="rtl" value="<?= e($edit['name_ur'] ?? '') ?>"></div>
            <button class="btn btn-gold" type="submit"><?= $edit ? 'Save changes' : 'Add subject' ?></button>
            <?php if ($edit): ?><a class="btn btn-outline" href="<?= e(url('admin/subjects.php')) ?>">Cancel</a><?php endif; ?>
        </form>
    </section>
    <section class="panel">
        <div class="panel-head">
            <h2>Subjects (<?= count($rows) ?>)</h2>
            <form method="get" class="inline-form">
                <select name="class_id" data-autosubmit aria-label="Filter by class">
                    <option value="">All classes</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $filterClass === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Class</th><th>Subject</th><th>Files</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $s): ?>
                <tr>
                    <td><?= e($s['class_name']) ?></td>
                    <td><?= e($s['name']) ?><?php if ($s['name_ur']): ?> <small class="muted" dir="rtl"><?= e($s['name_ur']) ?></small><?php endif; ?></td>
                    <td><?= (int)$s['materials'] ?></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-outline" href="<?= e(url('admin/subjects.php?edit=' . (int)$s['id'])) ?>">Edit</a>
                        <form method="post" class="inline" data-confirm="Delete subject <?= e($s['name']) ?> and its <?= (int)$s['materials'] ?> uploaded file(s)?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <input type="hidden" name="class_id" value="<?= (int)$s['class_id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="4" class="muted">No subjects yet.</td></tr><?php endif; ?>
            </tbody></table></div>
    </section>
</div>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>

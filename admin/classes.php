<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

if (is_post()) {
    require_csrf();
    $action = post('action');
    $id     = post_int('id');
    $name   = post('name');
    $nameUr = post('name_ur');
    $desc   = post('description');
    $sort   = post_int('sort_order');
    $active = isset($_POST['is_active']) ? 1 : 0;

    if (in_array($action, ['add', 'edit'], true)) {
        $dup = db()->prepare('SELECT COUNT(*) FROM classes WHERE name = ? AND id <> ?');
        $dup->execute([$name, $id]);
        if (str_len($name) < 1 || str_len($name) > 60) {
            flash('error', 'Class name is required (max 60 characters).');
        } elseif (str_len($desc) > 255 || str_len($nameUr) > 100) {
            flash('error', 'Description or Urdu name is too long.');
        } elseif ((int)$dup->fetchColumn() > 0) {
            flash('error', 'A class with that name already exists.');
        } elseif ($action === 'add') {
            db()->prepare('INSERT INTO classes (name, name_ur, description, sort_order, is_active) VALUES (?,?,?,?,?)')
                ->execute([$name, $nameUr ?: null, $desc ?: null, $sort, $active]);
            flash('success', 'Class added.');
        } else {
            db()->prepare('UPDATE classes SET name=?, name_ur=?, description=?, sort_order=?, is_active=? WHERE id=?')
                ->execute([$name, $nameUr ?: null, $desc ?: null, $sort, $active, $id]);
            flash('success', 'Class updated.');
        }
    } elseif ($action === 'delete') {
        // Remove the PDF files of every material in this class, then the class (FK cascade removes rows).
        $st = db()->prepare('SELECT material_type, file_name FROM study_material WHERE class_id = ?');
        $st->execute([$id]);
        delete_material_files($st->fetchAll());
        db()->prepare('DELETE FROM classes WHERE id = ?')->execute([$id]);
        flash('success', 'Class and its subjects/materials deleted.');
    }
    redirect('admin/classes.php');
}

$edit = null;
if (get_int('edit') > 0) {
    $st = db()->prepare('SELECT * FROM classes WHERE id = ?');
    $st->execute([get_int('edit')]);
    $edit = $st->fetch() ?: null;
}
$rows = db()->query('SELECT c.*,
        (SELECT COUNT(*) FROM subjects s WHERE s.class_id = c.id) AS subjects,
        (SELECT COUNT(*) FROM study_material m WHERE m.class_id = c.id) AS materials
        FROM classes c ORDER BY c.sort_order, c.id')->fetchAll();

$pageTitle = 'Manage Classes';
$active    = 'classes';
require dirname(__DIR__) . '/includes/admin_header.php';
?>
<div class="admin-two">
    <section class="panel">
        <h2><?= $edit ? 'Edit class' : 'Add class' ?></h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
            <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
            <div class="form-group"><label for="name">Class name *</label>
                <input id="name" name="name" required maxlength="60" value="<?= e($edit['name'] ?? '') ?>"></div>
            <div class="form-group"><label for="name_ur">Urdu name</label>
                <input id="name_ur" name="name_ur" maxlength="100" dir="rtl" value="<?= e($edit['name_ur'] ?? '') ?>"></div>
            <div class="form-group"><label for="description">Short description</label>
                <input id="description" name="description" maxlength="255" value="<?= e($edit['description'] ?? '') ?>"></div>
            <div class="form-row">
                <div class="form-group"><label for="sort_order">Display order</label>
                    <input type="number" id="sort_order" name="sort_order" value="<?= (int)($edit['sort_order'] ?? count($rows) + 1) ?>"></div>
                <div class="form-group check"><label><input type="checkbox" name="is_active" <?= !$edit || $edit['is_active'] ? 'checked' : '' ?>> Visible on website</label></div>
            </div>
            <button class="btn btn-gold" type="submit"><?= $edit ? 'Save changes' : 'Add class' ?></button>
            <?php if ($edit): ?><a class="btn btn-outline" href="<?= e(url('admin/classes.php')) ?>">Cancel</a><?php endif; ?>
        </form>
    </section>
    <section class="panel">
        <h2>All classes (<?= count($rows) ?>)</h2>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>#</th><th>Name</th><th>Subjects</th><th>Files</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $c): ?>
                <tr>
                    <td><?= (int)$c['sort_order'] ?></td>
                    <td><?= e($c['name']) ?><?php if ($c['name_ur']): ?> <small class="muted" dir="rtl"><?= e($c['name_ur']) ?></small><?php endif; ?></td>
                    <td><a href="<?= e(url('admin/subjects.php?class_id=' . (int)$c['id'])) ?>"><?= (int)$c['subjects'] ?></a></td>
                    <td><?= (int)$c['materials'] ?></td>
                    <td><span class="badge <?= $c['is_active'] ? 'badge-ok' : 'badge-off' ?>"><?= $c['is_active'] ? 'Visible' : 'Hidden' ?></span></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-outline" href="<?= e(url('admin/classes.php?edit=' . (int)$c['id'])) ?>">Edit</a>
                        <form method="post" class="inline" data-confirm="Delete <?= e($c['name']) ?> with ALL its subjects and uploaded files? This cannot be undone.">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
    </section>
</div>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>

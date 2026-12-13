<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

if (is_post()) {
    require_csrf();
    $action = post('action');
    $id     = post_int('id');

    if ($action === 'delete') {
        $st = db()->prepare('SELECT photo FROM teachers WHERE id = ?');
        $st->execute([$id]);
        delete_upload('teachers', $st->fetchColumn() ?: null);
        db()->prepare('DELETE FROM teachers WHERE id = ?')->execute([$id]);
        flash('success', 'Teacher deleted.');
        redirect('admin/teachers.php');
    }

    if (in_array($action, ['add', 'edit'], true)) {
        $d = [
            'name' => post('name'), 'name_ur' => post('name_ur'), 'designation' => post('designation'),
            'designation_ur' => post('designation_ur'), 'qualification' => post('qualification'),
            'subjects_taught' => post('subjects_taught'), 'sort_order' => post_int('sort_order'),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        $err  = null;
        $file = $_FILES['photo'] ?? null;
        $hasPhoto = $file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if (str_len($d['name']) < 2 || str_len($d['name']) > 100) {
            $err = 'Teacher name is required (2-100 characters).';
        } elseif (str_len($d['designation']) > 100 || str_len($d['qualification']) > 150 || str_len($d['subjects_taught']) > 200
                  || str_len($d['name_ur']) > 150 || str_len($d['designation_ur']) > 150) {
            $err = 'One of the fields is too long.';
        } elseif ($hasPhoto) {
            $err = check_image_upload($file);
        }
        if ($err) {
            flash('error', $err);
            redirect('admin/teachers.php' . ($action === 'edit' ? '?edit=' . $id : ''));
        }
        $n = static fn(string $s) => $s !== '' ? $s : null;
        if ($action === 'add') {
            $photo = $hasPhoto ? store_image($file, 'teachers') : null;
            db()->prepare('INSERT INTO teachers (name,name_ur,designation,designation_ur,qualification,subjects_taught,photo,sort_order,is_active) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$d['name'], $n($d['name_ur']), $n($d['designation']), $n($d['designation_ur']), $n($d['qualification']), $n($d['subjects_taught']), $photo, $d['sort_order'], $d['is_active']]);
            flash('success', 'Teacher added.');
        } else {
            $st = db()->prepare('SELECT photo FROM teachers WHERE id = ?');
            $st->execute([$id]);
            $photo = $st->fetchColumn() ?: null;
            if ($hasPhoto && ($new = store_image($file, 'teachers'))) {
                delete_upload('teachers', $photo);
                $photo = $new;
            }
            db()->prepare('UPDATE teachers SET name=?,name_ur=?,designation=?,designation_ur=?,qualification=?,subjects_taught=?,photo=?,sort_order=?,is_active=? WHERE id=?')
                ->execute([$d['name'], $n($d['name_ur']), $n($d['designation']), $n($d['designation_ur']), $n($d['qualification']), $n($d['subjects_taught']), $photo, $d['sort_order'], $d['is_active'], $id]);
            flash('success', 'Teacher updated.');
        }
        redirect('admin/teachers.php');
    }
}

$edit = null;
if (get_int('edit') > 0) {
    $st = db()->prepare('SELECT * FROM teachers WHERE id = ?');
    $st->execute([get_int('edit')]);
    $edit = $st->fetch() ?: null;
}
$rows = db()->query('SELECT * FROM teachers ORDER BY sort_order, name')->fetchAll();

$pageTitle = 'Manage Teachers';
$active    = 'teachers';
require dirname(__DIR__) . '/includes/admin_header.php';
?>
<div class="admin-two">
    <section class="panel">
        <h2><?= $edit ? 'Edit teacher' : 'Add teacher' ?></h2>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
            <div class="form-group"><label for="name">Name *</label><input id="name" name="name" required maxlength="100" value="<?= e($edit['name'] ?? '') ?>"></div>
            <div class="form-group"><label for="name_ur">Name (Urdu)</label><input id="name_ur" name="name_ur" maxlength="150" dir="rtl" value="<?= e($edit['name_ur'] ?? '') ?>"></div>
            <div class="form-row">
                <div class="form-group"><label for="designation">Designation</label><input id="designation" name="designation" maxlength="100" value="<?= e($edit['designation'] ?? '') ?>"></div>
                <div class="form-group"><label for="designation_ur">Designation (Urdu)</label><input id="designation_ur" name="designation_ur" maxlength="150" dir="rtl" value="<?= e($edit['designation_ur'] ?? '') ?>"></div>
            </div>
            <div class="form-group"><label for="qualification">Qualification</label><input id="qualification" name="qualification" maxlength="150" value="<?= e($edit['qualification'] ?? '') ?>"></div>
            <div class="form-group"><label for="subjects_taught">Subjects taught</label><input id="subjects_taught" name="subjects_taught" maxlength="200" value="<?= e($edit['subjects_taught'] ?? '') ?>"></div>
            <div class="form-group"><label for="photo">Photo (JPG/PNG/WEBP, max 5 MB)</label><input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp"></div>
            <div class="form-row">
                <div class="form-group"><label for="sort_order">Display order</label><input type="number" id="sort_order" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 0) ?>"></div>
                <div class="form-group check"><label><input type="checkbox" name="is_active" <?= !$edit || $edit['is_active'] ? 'checked' : '' ?>> Visible on website</label></div>
            </div>
            <button class="btn btn-gold" type="submit"><?= $edit ? 'Save changes' : 'Add teacher' ?></button>
            <?php if ($edit): ?><a class="btn btn-outline" href="<?= e(url('admin/teachers.php')) ?>">Cancel</a><?php endif; ?>
        </form>
    </section>
    <section class="panel">
        <h2>Teachers (<?= count($rows) ?>)</h2>
        <div class="table-wrap"><table class="table">
            <thead><tr><th></th><th>Name</th><th>Designation</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $t): ?>
                <tr>
                    <td><?php if ($t['photo']): ?><img class="thumb" src="<?= e(image_url('teachers', $t['photo'])) ?>" alt=""><?php endif; ?></td>
                    <td><?= e($t['name']) ?></td><td><?= e((string)$t['designation']) ?></td>
                    <td><span class="badge <?= $t['is_active'] ? 'badge-ok' : 'badge-off' ?>"><?= $t['is_active'] ? 'Visible' : 'Hidden' ?></span></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-outline" href="<?= e(url('admin/teachers.php?edit=' . (int)$t['id'])) ?>">Edit</a>
                        <form method="post" class="inline" data-confirm="Delete <?= e($t['name']) ?>?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="5" class="muted">No teachers added yet.</td></tr><?php endif; ?>
            </tbody></table></div>
    </section>
</div>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>

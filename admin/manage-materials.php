<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/admin_forms.php';
require_admin();

$errors = [];

if (is_post()) {
    require_csrf();
    $action = post('action');
    $id     = post_int('id');
    $st = db()->prepare('SELECT * FROM study_material WHERE id = ?');
    $st->execute([$id]);
    $old = $st->fetch();

    if (!$old) {
        flash('error', 'Material not found.');
        redirect('admin/manage-materials.php');
    }
    if ($action === 'delete') {
        delete_material_files([$old]);
        db()->prepare('DELETE FROM study_material WHERE id = ?')->execute([$id]);
        flash('success', 'Material deleted.');
        redirect('admin/manage-materials.php');
    }
    if ($action === 'edit') {
        [$v, $errors] = validate_material_input();
        $file     = $_FILES['pdf'] ?? null;
        $replaced = $file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if (!$errors && $replaced && ($fe = check_pdf_upload($file)) !== null) {
            $errors[] = $fe;
        }
        if (!$errors) {
            $newName = $old['file_name'];
            $size    = (int)$old['file_size'];
            $orig    = $old['original_name'];
            $folder  = MATERIAL_DIRS[$v['material_type']];
            if ($replaced) {
                $stored = store_pdf($file, $folder);
                if ($stored === null) {
                    $errors[] = 'Could not save the new file.';
                } else {
                    delete_upload(MATERIAL_DIRS[$old['material_type']], $old['file_name']);
                    $newName = $stored; $size = (int)$file['size']; $orig = mb_substr(basename((string)$file['name']), 0, 255);
                }
            } elseif ($folder !== MATERIAL_DIRS[$old['material_type']]) {
                // type changed to a different folder: move the existing file
                $from = ROOT_PATH . '/uploads/' . MATERIAL_DIRS[$old['material_type']] . '/' . $old['file_name'];
                if (!@rename($from, upload_dir($folder) . '/' . $old['file_name'])) {
                    $errors[] = 'Could not move the file to the new folder.';
                }
            }
            if (!$errors) {
                db()->prepare('UPDATE study_material SET class_id=?, subject_id=?, title=?, material_type=?, language=?, description=?, file_name=?, original_name=?, file_size=? WHERE id=?')
                    ->execute([$v['class_id'], $v['subject_id'], $v['title'], $v['material_type'], $v['language'],
                               $v['description'] !== '' ? $v['description'] : null, $newName, $orig, $size, $id]);
                flash('success', 'Material updated.');
                redirect('admin/manage-materials.php');
            }
        }
        $_GET['edit'] = (string)$id;
    }
}

$editRow = null;
if (get_int('edit') > 0) {
    $st = db()->prepare('SELECT * FROM study_material WHERE id = ?');
    $st->execute([get_int('edit')]);
    $editRow = $st->fetch() ?: null;
    if ($editRow && $errors) {
        $editRow = array_merge($editRow, $v ?? []);
    }
}

$f = read_material_filters(array_keys(MATERIAL_TYPES));
$res = fetch_materials($f, $f['page'], 15);
$classes = get_classes(false);

$pageTitle = 'Manage Materials';
$active    = 'materials';
require dirname(__DIR__) . '/includes/admin_header.php';
?>
<?php if ($editRow): ?>
<section class="panel narrow-panel" id="edit">
    <h2>Edit material</h2>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
        <?= render_material_fields($editRow) ?>
        <div class="form-group">
            <label for="pdf">Replace PDF (optional)</label>
            <input type="file" id="pdf" name="pdf" accept="application/pdf,.pdf">
            <small class="muted">Current: <?= e((string)$editRow['original_name']) ?> (<?= e(format_bytes((int)$editRow['file_size'])) ?>) —
                <a target="_blank" rel="noopener" href="<?= e(url('download.php?id=' . (int)$editRow['id'] . '&mode=view')) ?>">preview</a></small>
        </div>
        <button class="btn btn-gold" type="submit">Save changes</button>
        <a class="btn btn-outline" href="<?= e(url('admin/manage-materials.php')) ?>">Cancel</a>
    </form>
</section>
<?php endif; ?>

<section class="panel">
    <form method="get" class="filter-bar admin-filter">
        <select name="class_id" data-autosubmit aria-label="Class"><option value="">All classes</option>
            <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $f['class_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <select name="material_type" data-autosubmit aria-label="Type"><option value="">All types</option>
            <?php foreach (MATERIAL_TYPES as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['material_type'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
        <select name="language" data-autosubmit aria-label="Language"><option value="">All languages</option>
            <option value="english" <?= $f['language'] === 'english' ? 'selected' : '' ?>>English</option>
            <option value="urdu" <?= $f['language'] === 'urdu' ? 'selected' : '' ?>>Urdu</option>
        </select>
        <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search title / subject…" maxlength="100">
        <button class="btn btn-navy" type="submit">Filter</button>
        <a class="btn btn-outline" href="?">Reset</a>
    </form>
    <p class="muted small"><?= (int)$res['total'] ?> file(s)</p>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Title</th><th>Class / Subject</th><th>Type</th><th>Lang</th><th>Size</th><th>DL</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($res['rows'] as $m): ?>
            <tr>
                <td><?= e($m['title']) ?></td>
                <td><?= e($m['class_name']) ?> / <?= e($m['subject_name']) ?></td>
                <td><?= e(MATERIAL_TYPES[$m['material_type']]) ?></td>
                <td><?= e(MATERIAL_LANGS[$m['language']]) ?></td>
                <td><?= e(format_bytes((int)$m['file_size'])) ?></td>
                <td><?= (int)$m['download_count'] ?></td>
                <td class="actions">
                    <a class="btn btn-sm btn-outline" target="_blank" rel="noopener" href="<?= e(url('download.php?id=' . (int)$m['id'] . '&mode=view')) ?>">View</a>
                    <a class="btn btn-sm btn-navy" href="<?= e(url('admin/manage-materials.php?edit=' . (int)$m['id'] . '#edit')) ?>">Edit</a>
                    <form method="post" class="inline" data-confirm="Delete “<?= e($m['title']) ?>” permanently?">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                        <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$res['rows']): ?><tr><td colspan="7" class="muted">No materials found.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?= render_pagination($res['page'], $res['pages'], $f) ?>
</section>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>

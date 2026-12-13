<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

if (is_post()) {
    require_csrf();
    $action = post('action');
    $id     = post_int('id');

    if ($action === 'delete') {
        $st = db()->prepare('SELECT image FROM gallery WHERE id = ?');
        $st->execute([$id]);
        delete_upload('gallery', $st->fetchColumn() ?: null);
        db()->prepare('DELETE FROM gallery WHERE id = ?')->execute([$id]);
        flash('success', 'Image deleted.');
    } elseif ($action === 'edit') {
        $title = post('title');
        if (str_len($title) > 150) {
            flash('error', 'Caption is too long.');
        } else {
            db()->prepare('UPDATE gallery SET title = ?, sort_order = ? WHERE id = ?')->execute([$title ?: null, post_int('sort_order'), $id]);
            flash('success', 'Image updated.');
        }
    } elseif ($action === 'upload') {
        $title = post('title');
        $files = $_FILES['images'] ?? null;
        $ok = 0; $bad = [];
        if ($files && is_array($files['name'])) {
            foreach ($files['name'] as $i => $nm) {
                if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $f = ['name' => $nm, 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
                $err = check_image_upload($f);
                $stored = $err ? null : store_image($f, 'gallery');
                if ($stored) {
                    db()->prepare('INSERT INTO gallery (title, image) VALUES (?,?)')->execute([$title !== '' ? mb_substr($title, 0, 150) : null, $stored]);
                    $ok++;
                } else {
                    $bad[] = basename((string)$nm) . ': ' . ($err ?? 'could not be saved');
                }
            }
        }
        if ($ok) { flash('success', $ok . ' image(s) uploaded.'); }
        foreach ($bad as $b) { flash('error', $b); }
        if (!$ok && !$bad) { flash('error', 'Please choose at least one image.'); }
    }
    redirect('admin/gallery.php');
}

$rows = db()->query('SELECT * FROM gallery ORDER BY sort_order, created_at DESC, id DESC')->fetchAll();
$pageTitle = 'Gallery';
$active    = 'gallery';
require dirname(__DIR__) . '/includes/admin_header.php';
?>
<section class="panel narrow-panel">
    <h2>Upload images</h2>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?><input type="hidden" name="action" value="upload">
        <div class="form-group"><label for="images">Images (JPG, PNG, WEBP — max 5 MB each) *</label>
            <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required></div>
        <div class="form-group"><label for="title">Caption (optional, applied to all selected)</label><input id="title" name="title" maxlength="150"></div>
        <button class="btn btn-gold" type="submit">Upload</button>
    </form>
</section>
<section class="panel">
    <h2>Gallery (<?= count($rows) ?>)</h2>
    <?php if (!$rows): ?><p class="muted">No images yet.</p><?php endif; ?>
    <div class="admin-gallery">
        <?php foreach ($rows as $g): ?>
            <div class="ag-item">
                <img src="<?= e(image_url('gallery', $g['image'])) ?>" alt="<?= e((string)$g['title']) ?>" loading="lazy">
                <form method="post">
                    <?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                    <input name="title" maxlength="150" placeholder="Caption" value="<?= e((string)$g['title']) ?>" aria-label="Caption">
                    <input type="number" name="sort_order" value="<?= (int)$g['sort_order'] ?>" aria-label="Order" title="Display order">
                    <button class="btn btn-sm btn-navy" type="submit">Save</button>
                </form>
                <form method="post" data-confirm="Delete this image?">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                    <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>

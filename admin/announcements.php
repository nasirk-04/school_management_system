<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

if (is_post()) {
    require_csrf();
    $action = post('action');
    $id     = post_int('id');

    if ($action === 'delete') {
        db()->prepare('DELETE FROM announcements WHERE id = ?')->execute([$id]);
        flash('success', 'Announcement deleted.');
    } elseif ($action === 'toggle') {
        db()->prepare('UPDATE announcements SET is_published = 1 - is_published WHERE id = ?')->execute([$id]);
        flash('success', 'Visibility changed.');
    } elseif (in_array($action, ['add', 'edit'], true)) {
        $title = post('title'); $titleUr = post('title_ur'); $body = post('body'); $bodyUr = post('body_ur');
        $date  = post('publish_date'); $pub = isset($_POST['is_published']) ? 1 : 0;
        $err = null;
        if (str_len($title) < 3 || str_len($title) > 200 || str_len($titleUr) > 250) {
            $err = 'Title is required (3-200 characters).';
        } elseif (str_len($body) < 3 || str_len($body) > 10000 || str_len($bodyUr) > 10000) {
            $err = 'Announcement text is required (max 10,000 characters).';
        } elseif (!valid_date($date)) {
            $err = 'Please enter a valid publish date.';
        }
        if ($err) {
            flash('error', $err);
            redirect('admin/announcements.php' . ($action === 'edit' ? '?edit=' . $id : ''));
        }
        if ($action === 'add') {
            db()->prepare('INSERT INTO announcements (title,title_ur,body,body_ur,publish_date,is_published,created_by) VALUES (?,?,?,?,?,?,?)')
                ->execute([$title, $titleUr ?: null, $body, $bodyUr ?: null, $date, $pub, admin_user()['id']]);
            flash('success', 'Announcement published.' . ($pub ? ' It now appears on the homepage.' : ' (saved as draft)'));
        } else {
            db()->prepare('UPDATE announcements SET title=?,title_ur=?,body=?,body_ur=?,publish_date=?,is_published=? WHERE id=?')
                ->execute([$title, $titleUr ?: null, $body, $bodyUr ?: null, $date, $pub, $id]);
            flash('success', 'Announcement updated.');
        }
    }
    redirect('admin/announcements.php');
}

$edit = null;
if (get_int('edit') > 0) {
    $st = db()->prepare('SELECT * FROM announcements WHERE id = ?');
    $st->execute([get_int('edit')]);
    $edit = $st->fetch() ?: null;
}
$rows = db()->query('SELECT * FROM announcements ORDER BY publish_date DESC, id DESC')->fetchAll();

$pageTitle = 'Announcements';
$active    = 'news';
require dirname(__DIR__) . '/includes/admin_header.php';
?>
<div class="admin-two">
    <section class="panel">
        <h2><?= $edit ? 'Edit announcement' : 'New announcement' ?></h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
            <div class="form-group"><label for="title">Title *</label><input id="title" name="title" required maxlength="200" value="<?= e($edit['title'] ?? '') ?>"></div>
            <div class="form-group"><label for="title_ur">Title (Urdu)</label><input id="title_ur" name="title_ur" maxlength="250" dir="rtl" value="<?= e($edit['title_ur'] ?? '') ?>"></div>
            <div class="form-group"><label for="body">Text *</label><textarea id="body" name="body" rows="5" required><?= e($edit['body'] ?? '') ?></textarea></div>
            <div class="form-group"><label for="body_ur">Text (Urdu)</label><textarea id="body_ur" name="body_ur" rows="4" dir="rtl"><?= e($edit['body_ur'] ?? '') ?></textarea></div>
            <div class="form-row">
                <div class="form-group"><label for="publish_date">Publish date *</label><input type="date" id="publish_date" name="publish_date" required value="<?= e($edit['publish_date'] ?? date('Y-m-d')) ?>"></div>
                <div class="form-group check"><label><input type="checkbox" name="is_published" <?= !$edit || $edit['is_published'] ? 'checked' : '' ?>> Published</label></div>
            </div>
            <button class="btn btn-gold" type="submit"><?= $edit ? 'Save changes' : 'Publish' ?></button>
            <?php if ($edit): ?><a class="btn btn-outline" href="<?= e(url('admin/announcements.php')) ?>">Cancel</a><?php endif; ?>
        </form>
    </section>
    <section class="panel">
        <h2>All announcements (<?= count($rows) ?>)</h2>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Date</th><th>Title</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $a): ?>
                <tr>
                    <td><?= e(format_date($a['publish_date'])) ?></td><td><?= e($a['title']) ?></td>
                    <td><span class="badge <?= $a['is_published'] ? 'badge-ok' : 'badge-off' ?>"><?= $a['is_published'] ? 'Published' : 'Draft' ?></span></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-outline" href="<?= e(url('admin/announcements.php?edit=' . (int)$a['id'])) ?>">Edit</a>
                        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                            <button class="btn btn-sm btn-navy" type="submit"><?= $a['is_published'] ? 'Unpublish' : 'Publish' ?></button></form>
                        <form method="post" class="inline" data-confirm="Delete this announcement?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                            <button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="4" class="muted">No announcements yet.</td></tr><?php endif; ?>
            </tbody></table></div>
    </section>
</div>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>

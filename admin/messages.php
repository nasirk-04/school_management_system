<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

if (is_post()) {
    require_csrf();
    $action = post('action');
    $id     = post_int('id');
    if ($action === 'delete') {
        db()->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
        flash('success', 'Message deleted.');
    } elseif ($action === 'read' || $action === 'unread') {
        db()->prepare('UPDATE contact_messages SET is_read = ? WHERE id = ?')->execute([$action === 'read' ? 1 : 0, $id]);
        flash('success', 'Message marked as ' . $action . '.');
    } elseif ($action === 'read_all') {
        db()->exec('UPDATE contact_messages SET is_read = 1');
        flash('success', 'All messages marked as read.');
    }
    redirect('admin/messages.php' . (post('filter') === 'unread' ? '?filter=unread' : ''));
}

$view = null;
if (get_int('view') > 0) {
    $st = db()->prepare('SELECT * FROM contact_messages WHERE id = ?');
    $st->execute([get_int('view')]);
    $view = $st->fetch() ?: null;
    if ($view && !$view['is_read']) {
        db()->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$view['id']]);
        $view['is_read'] = 1;
    }
}

$filter  = get_str('filter') === 'unread' ? 'unread' : '';
$perPage = 20;
$total   = count_rows('contact_messages', $filter ? 'is_read = 0' : '1=1');
$pages   = max(1, (int)ceil($total / $perPage));
$page    = min(max(1, get_int('page', 1)), $pages);
$rows    = db()->query('SELECT * FROM contact_messages ' . ($filter ? 'WHERE is_read = 0 ' : '') . 'ORDER BY created_at DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage))->fetchAll();

$pageTitle = 'Messages';
$active    = 'messages';
require dirname(__DIR__) . '/includes/admin_header.php';
?>
<?php if ($view): ?>
<section class="panel narrow-panel">
    <div class="panel-head"><h2><?= e($view['subject'] ?: 'Message') ?></h2><a class="btn btn-sm btn-outline" href="<?= e(url('admin/messages.php')) ?>">&larr; Back</a></div>
    <p><strong><?= e($view['name']) ?></strong>
        <?php if ($view['email']): ?> &middot; <a href="mailto:<?= e($view['email']) ?>"><?= e($view['email']) ?></a><?php endif; ?>
        <?php if ($view['phone']): ?> &middot; <?= e($view['phone']) ?><?php endif; ?></p>
    <p class="muted small"><?= e(date('d M Y, H:i', strtotime($view['created_at']))) ?></p>
    <div class="msg-body" dir="auto"><?= nl2br_e($view['message']) ?></div>
    <div class="actions mt-sm">
        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="unread"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><button class="btn btn-sm btn-navy">Mark unread</button></form>
        <form method="post" class="inline" data-confirm="Delete this message?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form>
    </div>
</section>
<?php endif; ?>

<section class="panel">
    <div class="panel-head">
        <div class="tabs">
            <a class="<?= $filter === '' ? 'active' : '' ?>" href="<?= e(url('admin/messages.php')) ?>">All</a>
            <a class="<?= $filter === 'unread' ? 'active' : '' ?>" href="<?= e(url('admin/messages.php?filter=unread')) ?>">Unread</a>
        </div>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="btn btn-sm btn-outline">Mark all as read</button></form>
    </div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th></th><th>From</th><th>Subject</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $m): ?>
            <tr class="<?= $m['is_read'] ? '' : 'row-unread' ?>">
                <td><?= $m['is_read'] ? '' : '<span class="dot" title="Unread"></span>' ?></td>
                <td><?= e($m['name']) ?></td>
                <td><a href="<?= e(url('admin/messages.php?view=' . (int)$m['id'])) ?>"><?= e(excerpt((string)($m['subject'] ?: $m['message']), 70)) ?></a></td>
                <td><?= e(date('d M Y, H:i', strtotime($m['created_at']))) ?></td>
                <td class="actions">
                    <?php if (!$m['is_read']): ?>
                        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="filter" value="<?= e($filter) ?>"><button class="btn btn-sm btn-outline">Mark read</button></form>
                    <?php endif; ?>
                    <form method="post" class="inline" data-confirm="Delete this message?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="filter" value="<?= e($filter) ?>"><button class="btn btn-sm btn-danger">Delete</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5" class="muted">No messages.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?= render_pagination($page, $pages, $filter ? ['q' => '', 'filter' => 'unread'] : []) ?>
</section>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>

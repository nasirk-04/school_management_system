<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = t('nav_news');
$active    = 'news';
$perPage   = 10;
$total     = count_rows('announcements', 'is_published = 1 AND publish_date <= CURDATE()');
$pages     = max(1, (int)ceil($total / $perPage));
$page      = min(max(1, get_int('page', 1)), $pages);
$st = db()->prepare('SELECT * FROM announcements WHERE is_published = 1 AND publish_date <= CURDATE()
                     ORDER BY publish_date DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage));
$st->execute();
$items = $st->fetchAll();

require __DIR__ . '/includes/header.php';
page_hero(t('nav_news'), t('news_sub'));
?>
<section class="section">
    <div class="container narrow">
        <?php if (!$items): ?>
            <p class="muted center"><?= e(t('no_news')) ?></p>
        <?php endif; ?>
        <?php foreach ($items as $n): ?>
            <article class="news-full reveal" id="a<?= (int)$n['id'] ?>">
                <time datetime="<?= e($n['publish_date']) ?>"><?= e(format_date($n['publish_date'])) ?></time>
                <h2><?= e(loc($n, 'title')) ?></h2>
                <p><?= nl2br_e(loc($n, 'body')) ?></p>
            </article>
        <?php endforeach; ?>
        <?= render_pagination($page, $pages, []) ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

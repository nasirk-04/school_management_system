<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = t('nav_gallery');
$active    = 'gallery';
$images    = db()->query('SELECT * FROM gallery ORDER BY sort_order, created_at DESC, id DESC')->fetchAll();

require __DIR__ . '/includes/header.php';
page_hero(t('nav_gallery'), t('gallery_sub'));
?>
<section class="section">
    <div class="container">
        <?php if (!$images): ?>
            <p class="muted center"><?= e(t('no_gallery')) ?></p>
        <?php else: ?>
            <div class="gallery-grid">
                <?php foreach ($images as $g): $src = image_url('gallery', $g['image']); ?>
                    <a class="gallery-item reveal" href="<?= e($src) ?>" data-lightbox data-caption="<?= e((string)$g['title']) ?>">
                        <img src="<?= e($src) ?>" alt="<?= e((string)($g['title'] ?? '')) ?>" loading="lazy">
                        <?php if (!empty($g['title'])): ?><span><?= e($g['title']) ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

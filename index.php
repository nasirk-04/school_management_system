<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = '';
$active    = 'home';

$stats = [
    ['n' => count_rows('classes', 'is_active = 1'),  'l' => t('stat_classes')],
    ['n' => count_rows('subjects'),                  'l' => t('stat_subjects')],
    ['n' => count_rows('study_material'),            'l' => t('stat_materials')],
    ['n' => count_rows('teachers', 'is_active = 1'), 'l' => t('stat_teachers')],
];
$classes = get_classes();
$news    = db()->query('SELECT * FROM announcements WHERE is_published = 1 AND publish_date <= CURDATE() ORDER BY publish_date DESC, id DESC LIMIT 3')->fetchAll();
$latest  = fetch_materials([], 1, 6)['rows'];

require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="hero-shapes" aria-hidden="true"><span></span><span></span><span></span></div>
    <div class="container hero-inner">
        <div class="hero-text">
            <p class="eyebrow"><?= e(t('hero_eyebrow')) ?></p>
            <h1><?= e(school_name()) ?></h1>
            <p class="hero-tagline"><?= e(school_tagline()) ?></p>
            <p class="hero-sub"><?= e(t('hero_sub')) ?></p>
            <div class="hero-cta">
                <a class="btn btn-gold btn-lg" href="<?= e(url('portal.php')) ?>"><?= e(t('open_portal')) ?></a>
                <a class="btn btn-ghost btn-lg" href="<?= e(url('admissions.php')) ?>"><?= e(t('nav_admissions')) ?></a>
            </div>
        </div>
        <div class="hero-card" aria-hidden="true">
            <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="" width="220" height="220">
        </div>
    </div>
</section>

<section class="stats-strip">
    <div class="container stats-grid">
        <?php foreach ($stats as $s): ?>
            <div class="stat reveal"><strong data-count="<?= (int)$s['n'] ?>">0</strong><span><?= e($s['l']) ?></span></div>
        <?php endforeach; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head reveal">
            <h2><?= e(t('our_classes')) ?></h2>
            <p><?= e(t('our_classes_sub')) ?></p>
        </div>
        <div class="class-pills">
            <?php foreach ($classes as $c): ?>
                <a class="class-pill reveal" href="<?= e(url('classes.php?id=' . (int)$c['id'])) ?>"><?= e(loc($c, 'name')) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head reveal">
            <h2><?= e(t('why_title')) ?></h2>
            <p><?= e(t('why_sub')) ?></p>
        </div>
        <div class="grid grid-4">
            <?php foreach ([['f1', '📘'], ['f2', '📝'], ['f3', '🌐'], ['f4', '⬇']] as [$k, $ic]): ?>
                <div class="feature-card reveal">
                    <div class="feature-icon" aria-hidden="true"><?= $ic ?></div>
                    <h3><?= e(t($k . '_title')) ?></h3>
                    <p><?= e(t($k . '_text')) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head reveal">
            <h2><?= e(t('latest_news')) ?></h2>
            <p><?= e(t('latest_news_sub')) ?></p>
        </div>
        <?php if (!$news): ?>
            <p class="muted center"><?= e(t('no_news')) ?></p>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($news as $n): ?>
                    <article class="news-card reveal">
                        <time datetime="<?= e($n['publish_date']) ?>"><?= e(format_date($n['publish_date'])) ?></time>
                        <h3><?= e(loc($n, 'title')) ?></h3>
                        <p><?= e(excerpt(loc($n, 'body'), 140)) ?></p>
                        <a class="link-more" href="<?= e(url('announcements.php#a' . (int)$n['id'])) ?>"><?= e(t('read_more')) ?> &rarr;</a>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="center mt"><a class="btn btn-outline" href="<?= e(url('announcements.php')) ?>"><?= e(t('all_news')) ?></a></p>
        <?php endif; ?>
    </div>
</section>

<?php if ($latest): ?>
<section class="section section-alt">
    <div class="container">
        <div class="section-head reveal">
            <h2><?= e(t('latest_materials')) ?></h2>
            <p><?= e(t('latest_materials_sub')) ?></p>
        </div>
        <div class="grid grid-3">
            <?php foreach ($latest as $m) { echo render_material_card($m); } ?>
        </div>
        <p class="center mt"><a class="btn btn-navy" href="<?= e(url('portal.php')) ?>"><?= e(t('browse_all')) ?></a></p>
    </div>
</section>
<?php endif; ?>

<section class="cta-band">
    <div class="container cta-inner reveal">
        <div>
            <h2><?= e(t('cta_title')) ?></h2>
            <p><?= e(t('cta_text')) ?></p>
        </div>
        <a class="btn btn-gold btn-lg" href="<?= e(url('admissions.php')) ?>"><?= e(t('apply_now')) ?></a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

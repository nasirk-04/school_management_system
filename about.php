<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = t('nav_about_school');
$active    = 'about';
$about     = setting_lang('about');
$mission   = setting_lang('mission');
$vision    = setting_lang('vision');

require __DIR__ . '/includes/header.php';
page_hero(t('nav_about_school'), school_tagline());
?>
<section class="section">
    <div class="container narrow">
        <div class="prose reveal">
            <?php if ($about !== ''): ?>
                <p><?= nl2br_e($about) ?></p>
            <?php else: ?>
                <p class="muted"><?= e(t('content_pending')) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($mission !== '' || $vision !== ''): ?>
            <div class="grid grid-2 mt">
                <?php if ($mission !== ''): ?>
                    <div class="info-card reveal"><h3><?= e(t('our_mission')) ?></h3><p><?= nl2br_e($mission) ?></p></div>
                <?php endif; ?>
                <?php if ($vision !== ''): ?>
                    <div class="info-card reveal"><h3><?= e(t('our_vision')) ?></h3><p><?= nl2br_e($vision) ?></p></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

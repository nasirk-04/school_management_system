<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = t('nav_principal');
$active    = 'principal';
$name      = setting('principal_name');
$message   = setting_lang('principal_message');

require __DIR__ . '/includes/header.php';
page_hero(t('nav_principal'));
?>
<section class="section">
    <div class="container narrow">
        <?php if ($message === ''): ?>
            <p class="muted center"><?= e(t('content_pending')) ?></p>
        <?php else: ?>
            <blockquote class="principal-msg reveal">
                <p><?= nl2br_e($message) ?></p>
                <?php if ($name !== ''): ?>
                    <footer><strong><?= e($name) ?></strong><br><span><?= e(t('principal')) ?>, <?= e(school_name()) ?></span></footer>
                <?php endif; ?>
            </blockquote>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

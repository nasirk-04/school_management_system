<?php
/**
 * Public site header + navigation.
 * Set before including:  $pageTitle (string), $active (nav key)
 */
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? '';
$active    = $active ?? '';
$curLang   = current_lang();
$otherLang = $curLang === 'ur' ? 'en' : 'ur';
$langHref  = '?' . http_build_query(array_merge($_GET, ['lang' => $otherLang]));

function nav_link(string $key, string $href, string $label, string $active): string
{
    $on = $key === $active ? ' class="active" aria-current="page"' : '';
    return '<a' . $on . ' href="' . e(url($href)) . '">' . e($label) . '</a>';
}

if (!function_exists('page_hero')) {
    function page_hero(string $title, string $subtitle = ''): void
    {
        echo '<section class="page-hero"><div class="container"><h1>' . e($title) . '</h1>';
        if ($subtitle !== '') {
            echo '<p>' . e($subtitle) . '</p>';
        }
        echo '</div></section>';
    }
}
?>
<!DOCTYPE html>
<html class="no-js" lang="<?= e($curLang) ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle !== '' ? $pageTitle . ' | ' : '') . school_name()) ?></title>
    <meta name="description" content="<?= e(school_name() . ' - ' . school_tagline()) ?>">
    <meta name="theme-color" content="#0B1F3A">
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/images/logo.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Nastaliq+Urdu:wght@400;600;700&amp;family=Playfair+Display:wght@600;700&amp;family=Poppins:wght@300;400;500;600&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="<?= is_rtl() ? 'is-rtl' : '' ?>">
<a class="skip-link" href="#main"><?= e(t('skip_to_content')) ?></a>

<div class="topbar">
    <div class="container topbar-inner">
        <div class="topbar-info">
            <?php if (setting('phone') !== ''): ?><span>&#9742; <?= e(setting('phone')) ?></span><?php endif; ?>
            <?php if (setting('email') !== ''): ?><span>&#9993; <?= e(setting('email')) ?></span><?php endif; ?>
            <?php if (setting('phone') === '' && setting('email') === ''): ?><span><?= e(school_tagline()) ?></span><?php endif; ?>
        </div>
        <div class="topbar-actions">
            <a class="lang-switch" href="<?= e($langHref) ?>" hreflang="<?= e($otherLang) ?>"><?= $curLang === 'ur' ? 'English' : 'اردو' ?></a>
            <?php if (is_student()): ?>
                <a href="<?= e(url('student/dashboard.php')) ?>"><?= e(t('my_dashboard')) ?></a>
                <a href="<?= e(url('student/logout.php?token=' . rawurlencode(csrf_token()))) ?>"><?= e(t('logout')) ?></a>
            <?php else: ?>
                <a href="<?= e(url('student/login.php')) ?>"><?= e(t('student_login')) ?></a>
                <a href="<?= e(url('student/register.php')) ?>"><?= e(t('register')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</div>

<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="" width="52" height="52">
            <span class="brand-text">
                <strong><?= e(school_name()) ?></strong>
                <small><?= e(school_tagline()) ?></small>
            </span>
        </a>
        <button class="nav-toggle" id="navToggle" aria-label="<?= e(t('menu')) ?>" aria-expanded="false" aria-controls="mainNav">
            <span></span><span></span><span></span>
        </button>
        <nav class="main-nav" id="mainNav" aria-label="Main">
            <?= nav_link('home', 'index.php', t('nav_home'), $active) ?>
            <div class="has-dropdown">
                <a href="#" class="dd-toggle<?= in_array($active, ['about', 'principal', 'teachers'], true) ? ' active' : '' ?>" aria-haspopup="true"><?= e(t('nav_about')) ?> <span class="caret">&#9662;</span></a>
                <div class="dropdown">
                    <?= nav_link('about', 'about.php', t('nav_about_school'), $active) ?>
                    <?= nav_link('principal', 'principal.php', t('nav_principal'), $active) ?>
                    <?= nav_link('teachers', 'teachers.php', t('nav_teachers'), $active) ?>
                </div>
            </div>
            <?= nav_link('classes', 'classes.php', t('nav_classes'), $active) ?>
            <?= nav_link('admissions', 'admissions.php', t('nav_admissions'), $active) ?>
            <div class="has-dropdown">
                <a href="#" class="dd-toggle<?= in_array($active, ['portal', 'notes', 'papers', 'worksheets'], true) ? ' active' : '' ?>" aria-haspopup="true"><?= e(t('nav_portal')) ?> <span class="caret">&#9662;</span></a>
                <div class="dropdown">
                    <?= nav_link('portal', 'portal.php', t('nav_portal'), $active) ?>
                    <?= nav_link('notes', 'notes.php', t('nav_notes'), $active) ?>
                    <?= nav_link('papers', 'papers.php', t('nav_papers'), $active) ?>
                    <?= nav_link('worksheets', 'worksheets.php', t('nav_worksheets'), $active) ?>
                </div>
            </div>
            <?= nav_link('gallery', 'gallery.php', t('nav_gallery'), $active) ?>
            <?= nav_link('news', 'announcements.php', t('nav_news'), $active) ?>
            <?= nav_link('contact', 'contact.php', t('nav_contact'), $active) ?>
        </nav>
    </div>
</header>

<main id="main">
<?php $flashHtml = render_flash(); if ($flashHtml !== ''): ?>
    <div class="container flash-wrap"><?= $flashHtml ?></div>
<?php endif; ?>

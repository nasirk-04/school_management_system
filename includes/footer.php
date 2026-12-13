</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-col footer-about">
            <div class="footer-brand">
                <img src="<?= e(url('assets/images/logo.svg')) ?>" alt="" width="46" height="46">
                <strong><?= e(school_name()) ?></strong>
            </div>
            <p class="footer-tagline"><?= e(school_tagline()) ?></p>
            <?php if (setting('facebook_url') !== ''): ?>
                <p><a href="<?= e(setting('facebook_url')) ?>" target="_blank" rel="noopener noreferrer">Facebook</a></p>
            <?php endif; ?>
        </div>
        <div class="footer-col">
            <h4><?= e(t('quick_links')) ?></h4>
            <ul>
                <li><a href="<?= e(url('about.php')) ?>"><?= e(t('nav_about_school')) ?></a></li>
                <li><a href="<?= e(url('principal.php')) ?>"><?= e(t('nav_principal')) ?></a></li>
                <li><a href="<?= e(url('teachers.php')) ?>"><?= e(t('nav_teachers')) ?></a></li>
                <li><a href="<?= e(url('admissions.php')) ?>"><?= e(t('nav_admissions')) ?></a></li>
                <li><a href="<?= e(url('announcements.php')) ?>"><?= e(t('nav_news')) ?></a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4><?= e(t('nav_portal')) ?></h4>
            <ul>
                <li><a href="<?= e(url('portal.php')) ?>"><?= e(t('nav_portal')) ?></a></li>
                <li><a href="<?= e(url('notes.php')) ?>"><?= e(t('nav_notes')) ?></a></li>
                <li><a href="<?= e(url('papers.php')) ?>"><?= e(t('nav_papers')) ?></a></li>
                <li><a href="<?= e(url('worksheets.php')) ?>"><?= e(t('nav_worksheets')) ?></a></li>
                <li><a href="<?= e(url('gallery.php')) ?>"><?= e(t('nav_gallery')) ?></a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4><?= e(t('nav_contact')) ?></h4>
            <ul class="footer-contact">
                <?php if (setting('address') !== ''): ?><li>&#9906; <?= e(setting('address')) ?></li><?php endif; ?>
                <?php if (setting('phone') !== ''): ?><li>&#9742; <?= e(setting('phone')) ?></li><?php endif; ?>
                <?php if (setting('email') !== ''): ?><li>&#9993; <?= e(setting('email')) ?></li><?php endif; ?>
                <?php if (setting('office_hours') !== ''): ?><li>&#9719; <?= e(setting('office_hours')) ?></li><?php endif; ?>
                <li><a href="<?= e(url('contact.php')) ?>"><?= e(t('send_message')) ?> &rarr;</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>&copy; <?= date('Y') ?> <?= e(school_name()) ?>. <?= e(t('rights')) ?></span>
            <a href="<?= e(url('admin/login.php')) ?>"><?= e(t('staff_login')) ?></a>
        </div>
    </div>
</footer>

<script src="<?= e(asset('js/main.js')) ?>" defer></script>
</body>
</html>

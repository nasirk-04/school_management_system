<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

// The token stops other sites from logging a student out via a hidden image/link.
$token = get_str('token');
if (is_student() && $token !== '' && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token)) {
    student_logout();
    flash('success', t('logged_out'));
}
redirect('index.php');

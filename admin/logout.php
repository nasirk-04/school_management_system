<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

$token = get_str('token');
if (is_admin() && $token !== '' && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token)) {
    admin_logout();
    flash('success', 'You have been signed out.');
}
redirect('admin/login.php');

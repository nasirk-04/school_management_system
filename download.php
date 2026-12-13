<?php
declare(strict_types=1);
/**
 * Serves PDFs from the protected uploads/ folder.
 *   download.php?id=12&mode=view      -> opens in the browser (preview)
 *   download.php?id=12&mode=download  -> forces a download
 * Logs history for logged-in students. If Admin > Settings "require student login"
 * is on, anonymous visitors are sent to the login page first.
 */
require_once __DIR__ . '/includes/functions.php';

$id   = get_int('id');
$mode = get_str('mode') === 'view' ? 'view' : 'download';

if (setting('require_student_login', '0') === '1' && !is_student() && !is_admin()) {
    flash('info', t('login_to_download'));
    redirect('student/login.php?next=' . rawurlencode(current_path()));
}

$st = db()->prepare('SELECT * FROM study_material WHERE id = ?');
$st->execute([$id]);
$m = $st->fetch();

$path = null;
if ($m && preg_match('/^[a-f0-9]{32}\.pdf$/', (string)$m['file_name']) && isset(MATERIAL_DIRS[$m['material_type']])) {
    $candidate = ROOT_PATH . '/uploads/' . MATERIAL_DIRS[$m['material_type']] . '/' . $m['file_name'];
    if (is_file($candidate)) {
        $path = $candidate;
    }
}
if (!$path) {
    http_response_code(404);
    exit('File not found.');
}

// Statistics / history (admin previews are not counted)
if (!is_admin()) {
    if ($mode === 'download') {
        db()->prepare('UPDATE study_material SET download_count = download_count + 1 WHERE id = ?')->execute([$id]);
    }
    if (is_student()) {
        db()->prepare('INSERT INTO download_history (student_id, material_id, action) VALUES (?,?,?)')
            ->execute([$_SESSION['student']['id'], $id, $mode]);
    }
}

$niceName = slugify_filename((string)$m['title'], 'material-' . $id) . '.pdf';
session_write_close();
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($path));
header('Content-Disposition: ' . ($mode === 'view' ? 'inline' : 'attachment') . '; filename="' . $niceName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, must-revalidate');
readfile($path);
exit;

<?php
/**
 * Core helpers: session, security headers, escaping, CSRF, flash messages,
 * language handling, settings, file-upload validation.
 */
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/config/database.php';

/* ------------------------------------------------------------------ */
/*  Session + security headers                                         */
/* ------------------------------------------------------------------ */
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('NAZSESSID');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

/* ------------------------------------------------------------------ */
/*  Constants                                                          */
/* ------------------------------------------------------------------ */
const MATERIAL_TYPES = [
    'notes'       => 'Notes',
    'past_paper'  => 'Past Paper',
    'model_paper' => 'Model Paper',
    'worksheet'   => 'Worksheet',
    'syllabus'    => 'Syllabus',
];
const MATERIAL_DIRS = [
    'notes'       => 'notes',
    'past_paper'  => 'papers',
    'model_paper' => 'papers',
    'worksheet'   => 'worksheets',
    'syllabus'    => 'syllabus',
];
const MATERIAL_LANGS = ['english' => 'English', 'urdu' => 'Urdu', 'both' => 'English & Urdu'];

/* ------------------------------------------------------------------ */
/*  URLs, escaping, redirects                                          */
/* ------------------------------------------------------------------ */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    if (BASE_URL_OVERRIDE !== null) {
        return $base = rtrim((string)BASE_URL_OVERRIDE, '/');
    }
    $doc  = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $root = realpath(ROOT_PATH) ?: '';
    $doc  = rtrim(str_replace('\\', '/', $doc), '/');
    $root = str_replace('\\', '/', $root);
    if ($doc !== '' && stripos($root, $doc) === 0) {
        return $base = rtrim(substr($root, strlen($doc)), '/');
    }
    return $base = '';
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = ROOT_PATH . '/assets/' . ltrim($path, '/');
    $v    = is_file($file) ? (string)filemtime($file) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Current request path+query (internal only) for "next" redirects. */
function current_path(): string
{
    $uri  = $_SERVER['REQUEST_URI'] ?? '/';
    $path = '/' . ltrim((string)parse_url($uri, PHP_URL_PATH), '/');
    $qs   = (string)parse_url($uri, PHP_URL_QUERY);
    return $path . ($qs !== '' ? '?' . $qs : '');
}

/** Only allow redirects back into this site. */
function safe_next(?string $next, string $fallback): string
{
    if ($next && $next[0] === '/' && !str_starts_with($next, '//') && !str_contains($next, '\\')) {
        $base = base_url();
        if ($base === '' || str_starts_with($next, $base . '/')) {
            return $next;
        }
    }
    return url($fallback);
}

/* ------------------------------------------------------------------ */
/*  CSRF + flash                                                       */
/* ------------------------------------------------------------------ */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $t = $_POST['csrf_token'] ?? '';
    return is_string($t) && $t !== '' && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

/** Call at the top of every POST handler. */
function require_csrf(): void
{
    if (!csrf_valid()) {
        http_response_code(419);
        exit('Your session expired or the request was invalid. Please go back, refresh the page and try again.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function render_flash(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $type = in_array($f['type'], ['success', 'error', 'info', 'warning'], true) ? $f['type'] : 'info';
        $out .= '<div class="alert alert-' . $type . '" role="alert">' . e($f['msg'])
              . '<button type="button" class="alert-close" aria-label="Close">&times;</button></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/* ------------------------------------------------------------------ */
/*  Input helpers                                                      */
/* ------------------------------------------------------------------ */
function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function post_int(string $key, int $default = 0): int
{
    $v = $_POST[$key] ?? null;
    return (is_string($v) && preg_match('/^-?\d{1,10}$/', trim($v))) ? (int)$v : $default;
}

function get_str(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function get_int(string $key, int $default = 0): int
{
    $v = $_GET[$key] ?? null;
    return (is_string($v) && preg_match('/^\d{1,10}$/', $v)) ? (int)$v : $default;
}

function str_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt !== false && $dt->format('Y-m-d') === $d;
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/** Password rule: 8+ chars, at least one letter and one number. */
function password_problem(string $pw): ?string
{
    if (strlen($pw) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Password must contain at least one letter and one number.';
    }
    return null;
}

/* ------------------------------------------------------------------ */
/*  Settings                                                           */
/* ------------------------------------------------------------------ */
function all_settings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache === null || $refresh) {
        $cache = [];
        foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $r) {
            $cache[$r['setting_key']] = (string)$r['setting_value'];
        }
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $s = all_settings();
    return isset($s[$key]) && $s[$key] !== '' ? $s[$key] : $default;
}

/** Bilingual setting: reads key_en / key_ur (falls back to English). */
function setting_lang(string $base): string
{
    $v = current_lang() === 'ur' ? setting($base . '_ur') : '';
    return $v !== '' ? $v : setting($base . '_en');
}

function save_setting(string $key, string $value): void
{
    $pdo  = db();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE setting_key = ?');
    $stmt->execute([$key]);
    if ((int)$stmt->fetchColumn() > 0) {
        $pdo->prepare('UPDATE settings SET setting_value = ? WHERE setting_key = ?')->execute([$value, $key]);
    } else {
        $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)')->execute([$key, $value]);
    }
}

function school_name(): string
{
    $n = current_lang() === 'ur' ? setting('school_name_ur') : '';
    return $n !== '' ? $n : setting('school_name', 'Naz Public Model School');
}

function school_tagline(): string
{
    $n = current_lang() === 'ur' ? setting('tagline_ur') : '';
    return $n !== '' ? $n : setting('tagline', 'Quality Education, Bright Future.');
}

/* ------------------------------------------------------------------ */
/*  Language (English / Urdu)                                          */
/* ------------------------------------------------------------------ */
function handle_language_switch(): void
{
    $valid = ['en', 'ur'];
    if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'], $valid, true)) {
        $_SESSION['lang'] = $_GET['lang'];
        if (!headers_sent()) {
            setcookie('naz_lang', $_GET['lang'], [
                'expires'  => time() + 86400 * 365,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            // Redirect to the same page without ?lang= (path is forced to start with a single "/").
            $uri   = $_SERVER['REQUEST_URI'] ?? '/';
            $path  = '/' . ltrim((string)parse_url($uri, PHP_URL_PATH), '/');
            parse_str((string)parse_url($uri, PHP_URL_QUERY), $q);
            unset($q['lang']);
            header('Location: ' . $path . ($q ? '?' . http_build_query($q) : ''));
            exit;
        }
    } elseif (!isset($_SESSION['lang']) && isset($_COOKIE['naz_lang']) && in_array($_COOKIE['naz_lang'], $valid, true)) {
        $_SESSION['lang'] = $_COOKIE['naz_lang'];
    }
}
handle_language_switch();

function current_lang(): string
{
    return (($_SESSION['lang'] ?? 'en') === 'ur') ? 'ur' : 'en';
}

function is_rtl(): bool
{
    return current_lang() === 'ur';
}

/** Translate a UI string key. Falls back to English, then to the key. */
function t(string $key): string
{
    static $tr = null;
    if ($tr === null) {
        $tr = require ROOT_PATH . '/includes/lang.php';
    }
    if (!isset($tr[$key])) {
        return $key;
    }
    $lang = current_lang();
    return $tr[$key][$lang] ?? $tr[$key]['en'];
}

/** Localised DB field: returns field_ur when Urdu is active and filled in. */
function loc(array $row, string $field): string
{
    if (current_lang() === 'ur' && !empty($row[$field . '_ur'])) {
        return (string)$row[$field . '_ur'];
    }
    return (string)($row[$field] ?? '');
}

function type_label(string $type): string
{
    return t('type_' . $type);
}

function lang_label(string $lang): string
{
    return t('lang_' . $lang);
}

/* ------------------------------------------------------------------ */
/*  Misc formatting                                                    */
/* ------------------------------------------------------------------ */
function format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    return max(1, (int)round($bytes / 1024)) . ' KB';
}

function format_date(?string $date): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : '';
}

/** Plain text excerpt (already-escaped on output by caller via e()). */
function excerpt(string $text, int $len = 140): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    if (function_exists('mb_strlen') && mb_strlen($text, 'UTF-8') > $len) {
        return mb_substr($text, 0, $len, 'UTF-8') . '…';
    }
    return $text;
}

/** Escape + keep line breaks. */
function nl2br_e(string $text): string
{
    return nl2br(e($text), false);
}

function slugify_filename(string $title, string $fallback): string
{
    $s = preg_replace('/[^A-Za-z0-9._-]+/', '_', $title) ?? '';
    $s = trim($s, '._-');
    return $s !== '' ? substr($s, 0, 80) : $fallback;
}

/* ------------------------------------------------------------------ */
/*  File uploads                                                       */
/* ------------------------------------------------------------------ */
function max_upload_bytes(): int
{
    $mb = max(1, min(100, (int)setting('max_upload_mb', '15')));
    return $mb * 1048576;
}

function upload_error_message(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is larger than the server upload limit (check upload_max_filesize / post_max_size in php.ini).',
        UPLOAD_ERR_PARTIAL                        => 'The file was only partially uploaded. Please try again.',
        UPLOAD_ERR_NO_FILE                        => 'Please choose a file to upload.',
        default                                   => 'The upload failed. Please try again.',
    };
}

function upload_dir(string $folder): string
{
    $dir = ROOT_PATH . '/uploads/' . $folder;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

/** Returns an error message, or null when the PDF is valid. */
function check_pdf_upload(?array $f): ?string
{
    if (!$f || !isset($f['error'])) {
        return 'Please choose a PDF file.';
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return upload_error_message((int)$f['error']);
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return 'Invalid upload.';
    }
    $max = max_upload_bytes();
    if ($f['size'] <= 0 || $f['size'] > $max) {
        return 'File must be between 1 byte and ' . format_bytes($max) . '.';
    }
    if (strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION)) !== 'pdf') {
        return 'Only files with the .pdf extension are allowed.';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if ($mime !== 'application/pdf') {
        return 'The file is not a valid PDF (detected type: ' . (string)$mime . ').';
    }
    $head = (string)file_get_contents($f['tmp_name'], false, null, 0, 1024);
    if (!str_contains($head, '%PDF-')) {
        return 'The file content does not look like a PDF document.';
    }
    return null;
}

/** Moves a validated PDF into uploads/<folder>/ under a random name. Returns stored filename or null. */
function store_pdf(array $f, string $folder): ?string
{
    $name = bin2hex(random_bytes(16)) . '.pdf';
    return move_uploaded_file($f['tmp_name'], upload_dir($folder) . '/' . $name) ? $name : null;
}

/** Returns an error message, or null when the image is valid. */
function check_image_upload(?array $f): ?string
{
    if (!$f || !isset($f['error'])) {
        return 'Please choose an image.';
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return upload_error_message((int)$f['error']);
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return 'Invalid upload.';
    }
    if ($f['size'] <= 0 || $f['size'] > 5 * 1048576) {
        return 'Image must be smaller than 5 MB.';
    }
    $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        return 'Only JPG, PNG or WEBP images are allowed.';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || @getimagesize($f['tmp_name']) === false) {
        return 'The file is not a valid image.';
    }
    return null;
}

function store_image(array $f, string $folder): ?string
{
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? 'jpg';
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    return move_uploaded_file($f['tmp_name'], upload_dir($folder) . '/' . $name) ? $name : null;
}

/** Deletes a stored upload; refuses anything that is not one of our random filenames. */
function delete_upload(string $folder, ?string $file): void
{
    if ($file && preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png|webp)$/', $file)) {
        $path = ROOT_PATH . '/uploads/' . $folder . '/' . $file;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

function delete_material_files(array $rows): void
{
    foreach ($rows as $m) {
        delete_upload(MATERIAL_DIRS[$m['material_type']] ?? 'notes', $m['file_name']);
    }
}

function image_url(string $folder, ?string $file): string
{
    return $file ? url('uploads/' . $folder . '/' . rawurlencode($file)) : '';
}

/* ------------------------------------------------------------------ */
/*  Data helpers shared by many pages                                  */
/* ------------------------------------------------------------------ */
function get_classes(bool $onlyActive = true): array
{
    $sql = 'SELECT * FROM classes' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order, id';
    return db()->query($sql)->fetchAll();
}

function get_subjects(int $classId = 0): array
{
    if ($classId > 0) {
        $st = db()->prepare('SELECT * FROM subjects WHERE class_id = ? ORDER BY name');
        $st->execute([$classId]);
        return $st->fetchAll();
    }
    return db()->query('SELECT s.*, c.name AS class_name FROM subjects s JOIN classes c ON c.id = s.class_id ORDER BY c.sort_order, s.name')->fetchAll();
}

/** [class_id => [[id, name], ...]] for dependent dropdowns in forms (JSON-encoded by caller). */
function subjects_by_class(): array
{
    $map = [];
    foreach (get_subjects() as $s) {
        $map[(int)$s['class_id']][] = ['id' => (int)$s['id'], 'name' => $s['name']];
    }
    return $map;
}

function count_rows(string $table, string $where = '1=1', array $params = []): int
{
    // $table / $where are always hard-coded by callers, never user input.
    $st = db()->prepare("SELECT COUNT(*) FROM `$table` WHERE $where");
    $st->execute($params);
    return (int)$st->fetchColumn();
}

/* ------------------------------------------------------------------ */
/*  Contact / admission enquiry (saved in contact_messages)            */
/* ------------------------------------------------------------------ */
/** Validates + stores a message. Returns an error string, or null on success. */
function save_contact_message(string $name, string $email, string $phone, string $subject, string $message, string $honeypot = ''): ?string
{
    if ($honeypot !== '') {
        return null; // bot: pretend success, store nothing
    }
    if (str_len($name) < 2 || str_len($name) > 100) {
        return t('err_name');
    }
    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150)) {
        return t('err_email');
    }
    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{6,30}$/', $phone)) {
        return t('err_phone');
    }
    if ($email === '' && $phone === '') {
        return t('err_contact_method');
    }
    if (str_len($message) < 5 || str_len($message) > 3000) {
        return t('err_message');
    }
    $st = db()->prepare('SELECT COUNT(*) FROM contact_messages WHERE ip_address = ? AND created_at > ?');
    $st->execute([client_ip(), date('Y-m-d H:i:s', time() - 3600)]);
    if ((int)$st->fetchColumn() >= 5) {
        return t('err_rate_limit');
    }
    db()->prepare('INSERT INTO contact_messages (name, email, phone, subject, message, ip_address) VALUES (?,?,?,?,?,?)')
        ->execute([$name, $email !== '' ? $email : null, $phone !== '' ? $phone : null,
                   $subject !== '' ? mb_substr($subject, 0, 200) : null, $message, client_ip()]);
    return null;
}

require_once ROOT_PATH . '/includes/materials.php';
require_once ROOT_PATH . '/includes/auth.php';

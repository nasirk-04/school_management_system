<?php
/**
 * Authentication + role-based access control.
 * Admin and student sessions are completely separate ($_SESSION['admin'] vs $_SESSION['student']).
 */
declare(strict_types=1);

const ADMIN_IDLE_TIMEOUT = 7200;   // 2 hours
const LOGIN_MAX_FAILS    = 5;      // per identifier+IP
const LOGIN_WINDOW_MIN   = 15;

/* ---------------------------- throttling --------------------------- */
function login_is_throttled(string $scope, string $identifier): bool
{
    $since = date('Y-m-d H:i:s', time() - LOGIN_WINDOW_MIN * 60);
    $st = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE scope = ? AND identifier = ? AND ip_address = ? AND attempted_at > ?');
    $st->execute([$scope, strtolower($identifier), client_ip(), $since]);
    return (int)$st->fetchColumn() >= LOGIN_MAX_FAILS;
}

function login_record_failure(string $scope, string $identifier): void
{
    $pdo = db();
    $pdo->prepare('INSERT INTO login_attempts (scope, identifier, ip_address, attempted_at) VALUES (?,?,?,?)')
        ->execute([$scope, strtolower(mb_substr($identifier, 0, 150)), client_ip(), date('Y-m-d H:i:s')]);
    // housekeeping: forget old rows
    $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([date('Y-m-d H:i:s', time() - 86400)]);
}

function login_clear_failures(string $scope, string $identifier): void
{
    db()->prepare('DELETE FROM login_attempts WHERE scope = ? AND identifier = ? AND ip_address = ?')
        ->execute([$scope, strtolower($identifier), client_ip()]);
}

/* ------------------------------ ADMIN ------------------------------ */
function is_admin(): bool
{
    return !empty($_SESSION['admin']['id']);
}

function admin_user(): ?array
{
    return $_SESSION['admin'] ?? null;
}

function admin_is_super(): bool
{
    return is_admin() && ($_SESSION['admin']['role'] ?? '') === 'super_admin';
}

/** Returns null on success or an error message. */
function admin_login(string $username, string $password): ?string
{
    if (login_is_throttled('admin', $username)) {
        return 'Too many failed attempts. Please wait ' . LOGIN_WINDOW_MIN . ' minutes and try again.';
    }
    $st = db()->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
    $st->execute([$username]);
    $row  = $st->fetch();
    // Always run password_verify so timing doesn't reveal whether the user exists.
    $hash = $row['password_hash'] ?? '$2y$10$usesomesillystringforsaltandnotarealhashvalueXXXXXXXXXXXXXXXXXXXXXX';
    $ok   = password_verify($password, $hash) && $row;
    if (!$ok) {
        login_record_failure('admin', $username);
        return 'Invalid username or password.';
    }
    login_clear_failures('admin', $username);
    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }
    session_regenerate_id(true);                 // prevent session fixation
    unset($_SESSION['csrf']);                    // fresh CSRF token for the new session
    $_SESSION['admin'] = [
        'id'        => (int)$row['id'],
        'username'  => $row['username'],
        'full_name' => $row['full_name'],
        'role'      => $row['role'],
        'last'      => time(),
    ];
    db()->prepare('UPDATE admins SET last_login = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), $row['id']]);
    return null;
}

function admin_logout(): void
{
    unset($_SESSION['admin']);
    session_regenerate_id(true);
}

/**
 * Guard for every admin page. $roles empty = any admin; otherwise the role must match.
 */
function require_admin(array $roles = []): void
{
    if (!is_admin()) {
        flash('error', 'Please sign in to continue.');
        redirect('admin/login.php');
    }
    if (time() - (int)($_SESSION['admin']['last'] ?? 0) > ADMIN_IDLE_TIMEOUT) {
        admin_logout();
        flash('warning', 'Your session timed out. Please sign in again.');
        redirect('admin/login.php');
    }
    $_SESSION['admin']['last'] = time();

    // Re-check the account on every request (deleted/demoted admins lose access immediately).
    $st = db()->prepare('SELECT id, username, full_name, role, must_change_password FROM admins WHERE id = ?');
    $st->execute([$_SESSION['admin']['id']]);
    $row = $st->fetch();
    if (!$row) {
        admin_logout();
        redirect('admin/login.php');
    }
    $_SESSION['admin']['role']      = $row['role'];
    $_SESSION['admin']['full_name'] = $row['full_name'];

    if ((int)$row['must_change_password'] === 1 && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'settings.php') {
        flash('warning', 'For security, please change the default password before using the dashboard.');
        redirect('admin/settings.php#password');
    }
    if ($roles && !in_array($row['role'], $roles, true)) {
        http_response_code(403);
        exit('<h2>403 - Forbidden</h2><p>Your account does not have permission to open this page.</p><p><a href="' . e(url('admin/dashboard.php')) . '">Back to dashboard</a></p>');
    }
}

/* ----------------------------- STUDENT ----------------------------- */
function is_student(): bool
{
    return !empty($_SESSION['student']['id']);
}

function student_user(): ?array
{
    return $_SESSION['student'] ?? null;
}

function student_login(string $email, string $password): ?string
{
    if (login_is_throttled('student', $email)) {
        return 'Too many failed attempts. Please wait ' . LOGIN_WINDOW_MIN . ' minutes and try again.';
    }
    $st = db()->prepare('SELECT * FROM students WHERE email = ? LIMIT 1');
    $st->execute([strtolower($email)]);
    $row  = $st->fetch();
    $hash = $row['password_hash'] ?? '$2y$10$usesomesillystringforsaltandnotarealhashvalueXXXXXXXXXXXXXXXXXXXXXX';
    if (!(password_verify($password, $hash) && $row)) {
        login_record_failure('student', $email);
        return 'Invalid email or password.';
    }
    if ((int)$row['is_active'] !== 1) {
        return 'This account has been disabled. Please contact the school.';
    }
    login_clear_failures('student', $email);
    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE students SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['student'] = ['id' => (int)$row['id'], 'name' => $row['full_name'], 'email' => $row['email']];
    db()->prepare('UPDATE students SET last_login = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), $row['id']]);
    return null;
}

function student_logout(): void
{
    unset($_SESSION['student']);
    session_regenerate_id(true);
}

/** Guard for student pages. Returns the fresh student DB row. */
function require_student(): array
{
    if (!is_student()) {
        flash('error', t('please_login'));
        redirect('student/login.php?next=' . rawurlencode(current_path()));
    }
    $st = db()->prepare('SELECT * FROM students WHERE id = ? AND is_active = 1');
    $st->execute([$_SESSION['student']['id']]);
    $row = $st->fetch();
    if (!$row) {
        student_logout();
        redirect('student/login.php');
    }
    $_SESSION['student']['name'] = $row['full_name'];
    return $row;
}

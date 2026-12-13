<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();   // must_change_password users are allowed on THIS page only (see auth.php)

$me = admin_user();

const SETTING_FIELDS = [
    'school_name' => ['School name', 'text', 100], 'school_name_ur' => ['School name (Urdu)', 'text', 100],
    'tagline' => ['Tagline', 'text', 150], 'tagline_ur' => ['Tagline (Urdu)', 'text', 150],
    'address' => ['Address', 'text', 250], 'phone' => ['Phone', 'text', 50], 'email' => ['Email', 'email', 150],
    'office_hours' => ['Office hours', 'text', 150], 'facebook_url' => ['Facebook page URL', 'url', 250],
    'principal_name' => ['Principal name', 'text', 100],
    'about_en' => ['About the school (English)', 'area', 5000], 'about_ur' => ['About the school (Urdu)', 'area', 5000],
    'mission_en' => ['Mission (English)', 'area', 2000], 'mission_ur' => ['Mission (Urdu)', 'area', 2000],
    'vision_en' => ['Vision (English)', 'area', 2000], 'vision_ur' => ['Vision (Urdu)', 'area', 2000],
    'principal_message_en' => ["Principal's message (English)", 'area', 5000], 'principal_message_ur' => ["Principal's message (Urdu)", 'area', 5000],
    'admissions_info_en' => ['Admissions information (English)', 'area', 5000], 'admissions_info_ur' => ['Admissions information (Urdu)', 'area', 5000],
];

if (is_post()) {
    require_csrf();
    $action = post('action');

    if ($action === 'password') {
        $st = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $st->execute([$me['id']]);
        $hash = (string)$st->fetchColumn();
        $new  = (string)($_POST['new_password'] ?? '');
        if (!password_verify((string)($_POST['current_password'] ?? ''), $hash)) {
            flash('error', 'Your current password is incorrect.');
        } elseif ($new !== (string)($_POST['new_password2'] ?? '')) {
            flash('error', 'The new passwords do not match.');
        } elseif (($p = password_problem($new)) !== null) {
            flash('error', $p);
        } elseif (password_verify($new, $hash)) {
            flash('error', 'Please choose a password different from the current one.');
        } else {
            db()->prepare('UPDATE admins SET password_hash = ?, must_change_password = 0 WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            session_regenerate_id(true);
            flash('success', 'Password changed successfully.');
        }
        redirect('admin/settings.php#password');
    }

    if (!admin_is_super()) {
        http_response_code(403);
        exit('Only a Super Admin can change these settings.');
    }

    if ($action === 'site') {
        $errs = [];
        $toSave = [];
        foreach (SETTING_FIELDS as $key => [$label, $type, $max]) {
            $val = post($key);
            if (str_len($val) > $max) {
                $errs[] = "$label is too long.";
            } elseif ($type === 'email' && $val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
                $errs[] = 'Please enter a valid email address.';
            } elseif ($type === 'url' && $val !== '' && !preg_match('#^https?://#i', $val)) {
                $errs[] = 'Facebook URL must start with http:// or https://';
            }
            $toSave[$key] = $val;
        }
        $mb = max(1, min(100, post_int('max_upload_mb', 15)));
        if ($errs) {
            foreach (array_unique($errs) as $er) { flash('error', $er); }
        } else {
            foreach ($toSave as $k => $v) { save_setting($k, $v); }
            save_setting('max_upload_mb', (string)$mb);
            save_setting('require_student_login', isset($_POST['require_student_login']) ? '1' : '0');
            flash('success', 'Settings saved.');
        }
        redirect('admin/settings.php');
    }

    if ($action === 'add_admin') {
        $u = post('username'); $fn = post('full_name'); $pw = (string)($_POST['password'] ?? '');
        $role = post('role') === 'super_admin' ? 'super_admin' : 'editor';
        $dup = db()->prepare('SELECT COUNT(*) FROM admins WHERE username = ?');
        $dup->execute([$u]);
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $u)) {
            flash('error', 'Username: 3-50 letters, numbers, dot, dash or underscore.');
        } elseif (str_len($fn) < 2 || str_len($fn) > 100) {
            flash('error', 'Full name is required.');
        } elseif ((int)$dup->fetchColumn() > 0) {
            flash('error', 'That username is taken.');
        } elseif (($p = password_problem($pw)) !== null) {
            flash('error', $p);
        } else {
            db()->prepare('INSERT INTO admins (username, full_name, password_hash, role, must_change_password) VALUES (?,?,?,?,1)')
                ->execute([$u, $fn, password_hash($pw, PASSWORD_DEFAULT), $role]);
            flash('success', 'Admin account created. They must change the password at first login.');
        }
        redirect('admin/settings.php#admins');
    }

    if ($action === 'delete_admin') {
        $id = post_int('id');
        if ($id === (int)$me['id']) {
            flash('error', 'You cannot delete your own account.');
        } else {
            db()->prepare('DELETE FROM admins WHERE id = ?')->execute([$id]);
            flash('success', 'Admin deleted.');
        }
        redirect('admin/settings.php#admins');
    }
}

$mustChange = (bool)db()->query('SELECT must_change_password FROM admins WHERE id = ' . (int)$me['id'])->fetchColumn();
$pageTitle  = 'Settings';
$active     = 'settings';
require dirname(__DIR__) . '/includes/admin_header.php';
$S = all_settings(true);
?>
<section class="panel narrow-panel" id="password">
    <h2>Change password</h2>
    <?php if ($mustChange): ?><div class="alert alert-warning">You are using the default password. Please set a new one now.</div><?php endif; ?>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <div class="form-group"><label for="cp">Current password</label><input type="password" id="cp" name="current_password" required autocomplete="current-password"></div>
        <div class="form-row">
            <div class="form-group"><label for="np">New password</label><input type="password" id="np" name="new_password" required minlength="8" autocomplete="new-password"></div>
            <div class="form-group"><label for="np2">Confirm new password</label><input type="password" id="np2" name="new_password2" required minlength="8" autocomplete="new-password"></div>
        </div>
        <p class="form-hint">At least 8 characters, with a letter and a number.</p>
        <button class="btn btn-gold" type="submit">Change password</button>
    </form>
</section>

<?php if (admin_is_super() && !$mustChange): ?>
<section class="panel" id="site">
    <h2>School information &amp; site settings</h2>
    <p class="muted small">This text is shown on the public website. Nothing is shown for fields left empty.</p>
    <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="site">
        <div class="form-grid">
        <?php foreach (SETTING_FIELDS as $key => [$label, $type, $max]): $rtl = str_ends_with($key, '_ur'); ?>
            <div class="form-group <?= $type === 'area' ? 'full' : '' ?>">
                <label for="s_<?= e($key) ?>"><?= e($label) ?></label>
                <?php if ($type === 'area'): ?>
                    <textarea id="s_<?= e($key) ?>" name="<?= e($key) ?>" rows="4" maxlength="<?= (int)$max ?>" <?= $rtl ? 'dir="rtl"' : '' ?>><?= e($S[$key] ?? '') ?></textarea>
                <?php else: ?>
                    <input type="<?= e($type === 'email' ? 'email' : ($type === 'url' ? 'url' : 'text')) ?>" id="s_<?= e($key) ?>" name="<?= e($key) ?>" maxlength="<?= (int)$max ?>" <?= $rtl ? 'dir="rtl"' : '' ?> value="<?= e($S[$key] ?? '') ?>">
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
            <div class="form-group"><label for="max_upload_mb">Max PDF size (MB)</label><input type="number" id="max_upload_mb" name="max_upload_mb" min="1" max="100" value="<?= (int)($S['max_upload_mb'] ?? 15) ?>"></div>
            <div class="form-group check full"><label><input type="checkbox" name="require_student_login" <?= ($S['require_student_login'] ?? '0') === '1' ? 'checked' : '' ?>> Require students to log in before previewing/downloading PDFs</label></div>
        </div>
        <button class="btn btn-gold" type="submit">Save settings</button>
    </form>
</section>

<section class="panel" id="admins">
    <h2>Admin accounts</h2>
    <?php $admins = db()->query('SELECT id, username, full_name, role, last_login FROM admins ORDER BY id')->fetchAll(); ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Username</th><th>Name</th><th>Role</th><th>Last login</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($admins as $a): ?>
            <tr><td><?= e($a['username']) ?></td><td><?= e($a['full_name']) ?></td><td><?= $a['role'] === 'super_admin' ? 'Super Admin' : 'Editor' ?></td>
                <td><?= $a['last_login'] ? e(date('d M Y, H:i', strtotime($a['last_login']))) : '—' ?></td>
                <td class="actions"><?php if ((int)$a['id'] !== (int)$me['id']): ?>
                    <form method="post" class="inline" data-confirm="Delete admin <?= e($a['username']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_admin"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form>
                <?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <h3 class="mt-sm">Add admin</h3>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_admin">
        <div class="form-row">
            <div class="form-group"><label for="a_u">Username</label><input id="a_u" name="username" required maxlength="50"></div>
            <div class="form-group"><label for="a_n">Full name</label><input id="a_n" name="full_name" required maxlength="100"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label for="a_p">Temporary password</label><input type="password" id="a_p" name="password" required minlength="8" autocomplete="new-password"></div>
            <div class="form-group"><label for="a_r">Role</label><select id="a_r" name="role"><option value="editor">Editor (content only)</option><option value="super_admin">Super Admin (settings + admins)</option></select></div>
        </div>
        <button class="btn btn-navy" type="submit">Create admin</button>
    </form>
</section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>

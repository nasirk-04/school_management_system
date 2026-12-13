<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/admin_forms.php';
require_admin();

$errors = [];
$v = ['class_id' => 0, 'subject_id' => 0, 'title' => '', 'material_type' => get_str('type', 'notes'),
      'language' => 'english', 'description' => ''];

if (is_post()) {
    require_csrf();
    [$v, $errors] = validate_material_input();
    $file = $_FILES['pdf'] ?? null;
    if (!$errors && ($fe = check_pdf_upload($file)) !== null) {
        $errors[] = $fe;
    }
    if (!$errors) {
        $folder = MATERIAL_DIRS[$v['material_type']];
        $stored = store_pdf($file, $folder);
        if ($stored === null) {
            $errors[] = 'Could not save the file. Check that the uploads folder is writable.';
        } else {
            db()->prepare('INSERT INTO study_material (class_id, subject_id, title, material_type, language, description, file_name, original_name, file_size, uploaded_by)
                           VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$v['class_id'], $v['subject_id'], $v['title'], $v['material_type'], $v['language'],
                           $v['description'] !== '' ? $v['description'] : null, $stored,
                           mb_substr(basename((string)$file['name']), 0, 255), (int)$file['size'], admin_user()['id']]);
            flash('success', 'Material uploaded. It is now visible in the student portal.');
            redirect('admin/upload-material.php?type=' . $v['material_type']);
        }
    }
}

$pageTitle = 'Upload Material';
$active    = 'upload';
require dirname(__DIR__) . '/includes/admin_header.php';
?>
<section class="panel narrow-panel">
    <h2>Upload a PDF</h2>
    <p class="muted small">Notes, past papers, model papers, worksheets or syllabus. PDF only, max <?= e(format_bytes(max_upload_bytes())) ?>.</p>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <?= render_material_fields($v) ?>
        <div class="form-group">
            <label for="pdf">PDF file *</label>
            <input type="file" id="pdf" name="pdf" accept="application/pdf,.pdf" required>
        </div>
        <button class="btn btn-gold" type="submit">Upload</button>
        <a class="btn btn-outline" href="<?= e(url('admin/manage-materials.php')) ?>">Manage materials</a>
    </form>
</section>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>

<?php
/**
 * Shared validation + form fields for uploading / editing study material.
 */
declare(strict_types=1);

/**
 * Validates the POSTed material fields.
 * Returns [array $clean, array $errors].
 */
function validate_material_input(): array
{
    $c = [
        'class_id'      => post_int('class_id'),
        'subject_id'    => post_int('subject_id'),
        'title'         => post('title'),
        'material_type' => post('material_type'),
        'language'      => post('language'),
        'description'   => post('description'),
    ];
    $err = [];
    if (!array_key_exists($c['material_type'], MATERIAL_TYPES)) {
        $err[] = 'Please choose a valid material type.';
    }
    if (!array_key_exists($c['language'], MATERIAL_LANGS)) {
        $err[] = 'Please choose a language.';
    }
    if (str_len($c['title']) < 3 || str_len($c['title']) > 200) {
        $err[] = 'Title must be 3 to 200 characters.';
    }
    if (str_len($c['description']) > 2000) {
        $err[] = 'Description is too long (max 2000 characters).';
    }
    $st = db()->prepare('SELECT COUNT(*) FROM subjects WHERE id = ? AND class_id = ?');
    $st->execute([$c['subject_id'], $c['class_id']]);
    if ($c['class_id'] <= 0 || $c['subject_id'] <= 0 || (int)$st->fetchColumn() === 0) {
        $err[] = 'Please choose a class and one of its subjects.';
    }
    return [$c, $err];
}

/** Class + subject (dependent) + type + language + title + description fields. */
function render_material_fields(array $v): string
{
    $classes = get_classes(false);
    ob_start(); ?>
    <script type="application/json" id="subjects-json"><?= json_encode(subjects_by_class(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
    <div class="form-row">
        <div class="form-group">
            <label for="class_id">Class *</label>
            <select name="class_id" id="class_id" required data-subject-target="#subject_id">
                <option value="">— Select class —</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)($v['class_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="subject_id">Subject *</label>
            <select name="subject_id" id="subject_id" required data-selected="<?= (int)($v['subject_id'] ?? 0) ?>">
                <option value="">— Select class first —</option>
            </select>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label for="material_type">Material type *</label>
            <select name="material_type" id="material_type" required>
                <?php foreach (MATERIAL_TYPES as $k => $label): ?>
                    <option value="<?= e($k) ?>" <?= ($v['material_type'] ?? 'notes') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="language">Language *</label>
            <select name="language" id="language" required>
                <?php foreach (MATERIAL_LANGS as $k => $label): ?>
                    <option value="<?= e($k) ?>" <?= ($v['language'] ?? 'english') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-group">
        <label for="title">Material title *</label>
        <input type="text" name="title" id="title" maxlength="200" required dir="auto" value="<?= e($v['title'] ?? '') ?>">
    </div>
    <div class="form-group">
        <label for="description">Description</label>
        <textarea name="description" id="description" rows="3" maxlength="2000" dir="auto"><?= e($v['description'] ?? '') ?></textarea>
    </div>
    <?php
    return (string)ob_get_clean();
}

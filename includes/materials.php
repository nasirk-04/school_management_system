<?php
/**
 * Study-material querying + rendering (used by portal, notes, papers,
 * worksheets, student dashboard and the admin manager).
 */
declare(strict_types=1);

/**
 * Search/filter study material with MySQL.
 *
 * $f keys: types[], class_id, subject_id, language (english|urdu), q, material_type
 * Returns ['rows'=>[], 'total'=>int, 'pages'=>int, 'page'=>int]
 */
function fetch_materials(array $f, int $page = 1, int $perPage = 12): array
{
    $where  = [];
    $params = [];

    $types = array_values(array_intersect(array_keys(MATERIAL_TYPES), $f['types'] ?? array_keys(MATERIAL_TYPES)));
    if (!empty($f['material_type']) && in_array($f['material_type'], $types, true)) {
        $types = [$f['material_type']];
    }
    if (!$types) {
        return ['rows' => [], 'total' => 0, 'pages' => 1, 'page' => 1];
    }
    $ph = [];
    foreach ($types as $i => $t) {
        $ph[] = ':t' . $i;
        $params[':t' . $i] = $t;
    }
    $where[] = 'm.material_type IN (' . implode(',', $ph) . ')';

    if (!empty($f['class_id'])) {
        $where[]              = 'm.class_id = :class_id';
        $params[':class_id']  = (int)$f['class_id'];
    }
    if (!empty($f['subject_id'])) {
        $where[]                = 'm.subject_id = :subject_id';
        $params[':subject_id']  = (int)$f['subject_id'];
    }
    if (!empty($f['language']) && in_array($f['language'], ['english', 'urdu'], true)) {
        // "both" materials are relevant to either language filter
        $where[]            = "(m.language = :lang OR m.language = 'both')";
        $params[':lang']    = $f['language'];
    }
    $q = trim((string)($f['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $where[] = '(m.title LIKE :q1 OR m.description LIKE :q2 OR s.name LIKE :q3 OR s.name_ur LIKE :q4 OR c.name LIKE :q5)';
        foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $k) {
            $params[':' . $k] = $like;
        }
    }

    $from = 'FROM study_material m
             JOIN classes  c ON c.id = m.class_id
             JOIN subjects s ON s.id = m.subject_id
             WHERE ' . implode(' AND ', $where);

    $pdo = db();
    $st  = $pdo->prepare('SELECT COUNT(*) ' . $from);
    $st->execute($params);
    $total = (int)$st->fetchColumn();

    $perPage = max(1, $perPage);
    $pages   = max(1, (int)ceil($total / $perPage));
    $page    = min(max(1, $page), $pages);
    $offset  = ($page - 1) * $perPage;

    $sql = 'SELECT m.*, c.name AS class_name, c.name_ur AS class_name_ur,
                   s.name AS subject_name, s.name_ur AS subject_name_ur '
         . $from . ' ORDER BY m.created_at DESC, m.id DESC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset;
    $st = $pdo->prepare($sql);
    $st->execute($params);

    return ['rows' => $st->fetchAll(), 'total' => $total, 'pages' => $pages, 'page' => $page];
}

/** Reads the filter values from $_GET (validated). */
function read_material_filters(array $allowedTypes): array
{
    $lang = get_str('language');
    $type = get_str('material_type');
    return [
        'types'         => $allowedTypes,
        'class_id'      => get_int('class_id'),
        'subject_id'    => get_int('subject_id'),
        'language'      => in_array($lang, ['english', 'urdu'], true) ? $lang : '',
        'material_type' => in_array($type, $allowedTypes, true) ? $type : '',
        'q'             => mb_substr(get_str('q'), 0, 100),
        'page'          => max(1, get_int('page', 1)),
    ];
}

/** Query string for pagination links, keeping the active filters. */
function filter_query(array $f, array $extra = []): string
{
    $keep = [];
    foreach (['class_id', 'subject_id', 'language', 'material_type', 'q'] as $k) {
        if (!empty($f[$k])) {
            $keep[$k] = $f[$k];
        }
    }
    return http_build_query($keep + $extra);
}

function render_pagination(int $page, int $pages, array $f): string
{
    if ($pages <= 1) {
        return '';
    }
    $out = '<nav class="pagination" aria-label="Pagination">';
    $link = static function (int $p, string $label, bool $active = false, bool $disabled = false) use ($f): string {
        if ($disabled) {
            return '<span class="disabled">' . $label . '</span>';
        }
        $href = '?' . filter_query($f, ['page' => $p]);
        return '<a href="' . e($href) . '"' . ($active ? ' class="active" aria-current="page"' : '') . '>' . $label . '</a>';
    };
    $out .= $link($page - 1, '&laquo;', false, $page <= 1);
    $start = max(1, $page - 2);
    $end   = min($pages, $page + 2);
    if ($start > 1) {
        $out .= $link(1, '1') . ($start > 2 ? '<span class="disabled">…</span>' : '');
    }
    for ($p = $start; $p <= $end; $p++) {
        $out .= $link($p, (string)$p, $p === $page);
    }
    if ($end < $pages) {
        $out .= ($end < $pages - 1 ? '<span class="disabled">…</span>' : '') . $link($pages, (string)$pages);
    }
    $out .= $link($page + 1, '&raquo;', false, $page >= $pages);
    return $out . '</nav>';
}

/** One study-material card. */
function render_material_card(array $m): string
{
    $id    = (int)$m['id'];
    $title = e($m['title']);
    $desc  = trim((string)$m['description']) !== '' ? '<p class="mat-desc">' . e(excerpt((string)$m['description'], 130)) . '</p>' : '';
    $html  = '<article class="material-card reveal">';
    $html .= '<div class="mat-top"><span class="badge badge-type type-' . e($m['material_type']) . '">' . e(type_label($m['material_type'])) . '</span>';
    $html .= '<span class="badge badge-lang">' . e(lang_label($m['language'])) . '</span></div>';
    $html .= '<div class="mat-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg></div>';
    $html .= '<h3 class="mat-title">' . $title . '</h3>';
    $html .= '<p class="mat-meta">' . e(loc(['name' => $m['class_name'], 'name_ur' => $m['class_name_ur']], 'name'))
           . ' &middot; ' . e(loc(['name' => $m['subject_name'], 'name_ur' => $m['subject_name_ur']], 'name')) . '</p>';
    $html .= $desc;
    $html .= '<p class="mat-info">' . e(format_bytes((int)$m['file_size'])) . ' &middot; ' . (int)$m['download_count'] . ' ' . e(t('downloads')) . ' &middot; ' . e(format_date($m['created_at'])) . '</p>';
    $html .= '<div class="mat-actions">';
    $html .= '<a class="btn btn-sm btn-outline" target="_blank" rel="noopener" href="' . e(url('download.php?id=' . $id . '&mode=view')) . '">' . e(t('preview')) . '</a>';
    $html .= '<a class="btn btn-sm btn-gold" href="' . e(url('download.php?id=' . $id . '&mode=download')) . '">' . e(t('download')) . '</a>';
    $html .= '</div></article>';
    return $html;
}

/**
 * The complete "browse materials" block: filter form + results grid + pagination.
 *
 * $opts: types[] (allowed material types), show_type (bool), default_class (int)
 */
function render_material_browser(array $opts): string
{
    $types   = $opts['types'];
    $f       = read_material_filters($types);
    if (!isset($_GET['class_id']) && !empty($opts['default_class'])) {
        $f['class_id'] = (int)$opts['default_class'];
    }
    $classes  = get_classes();
    $subjects = $f['class_id'] ? get_subjects($f['class_id']) : [];
    $res      = fetch_materials($f, $f['page'], 12);

    ob_start(); ?>
    <form method="get" class="filter-bar reveal" id="filterForm">
        <div class="filter-field">
            <label for="f_class"><?= e(t('class')) ?></label>
            <select name="class_id" id="f_class" data-autosubmit>
                <option value=""><?= e(t('all_classes')) ?></option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $f['class_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e(loc($c, 'name')) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="f_subject"><?= e(t('subject')) ?></label>
            <select name="subject_id" id="f_subject" data-autosubmit <?= $f['class_id'] ? '' : 'disabled' ?>>
                <option value=""><?= e($f['class_id'] ? t('all_subjects') : t('select_class_first')) ?></option>
                <?php foreach ($subjects as $s): ?>
                    <option value="<?= (int)$s['id'] ?>" <?= $f['subject_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= e(loc($s, 'name')) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if (count($types) > 1): ?>
        <div class="filter-field">
            <label for="f_type"><?= e(t('type')) ?></label>
            <select name="material_type" id="f_type" data-autosubmit>
                <option value=""><?= e(t('all_types')) ?></option>
                <?php foreach ($types as $tp): ?>
                    <option value="<?= e($tp) ?>" <?= $f['material_type'] === $tp ? 'selected' : '' ?>><?= e(type_label($tp)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="filter-field">
            <label for="f_lang"><?= e(t('language')) ?></label>
            <select name="language" id="f_lang" data-autosubmit>
                <option value=""><?= e(t('all_languages')) ?></option>
                <option value="english" <?= $f['language'] === 'english' ? 'selected' : '' ?>><?= e(t('lang_english')) ?></option>
                <option value="urdu" <?= $f['language'] === 'urdu' ? 'selected' : '' ?>><?= e(t('lang_urdu')) ?></option>
            </select>
        </div>
        <div class="filter-field filter-search">
            <label for="f_q"><?= e(t('search')) ?></label>
            <input type="search" name="q" id="f_q" value="<?= e($f['q']) ?>" placeholder="<?= e(t('search_placeholder')) ?>" maxlength="100">
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-navy"><?= e(t('apply')) ?></button>
            <a href="?" class="btn btn-outline"><?= e(t('reset')) ?></a>
        </div>
    </form>

    <p class="result-count"><?= (int)$res['total'] ?> <?= e(t('files_found')) ?></p>

    <?php if (!$res['rows']): ?>
        <div class="empty-state reveal">
            <div class="empty-icon" aria-hidden="true">📚</div>
            <h3><?= e(t('no_materials')) ?></h3>
            <p><?= e(t('no_materials_hint')) ?></p>
        </div>
    <?php else: ?>
        <div class="grid grid-3 materials-grid">
            <?php foreach ($res['rows'] as $m) { echo render_material_card($m); } ?>
        </div>
        <?= render_pagination($res['page'], $res['pages'], $f) ?>
    <?php endif;
    return (string)ob_get_clean();
}

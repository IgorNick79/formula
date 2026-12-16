<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/release-io.php';

function collectionSection(int $id, string $code): array
{
    $row = CIBlockSection::GetList([], ['ID' => $id, 'IBLOCK_ID' => 18, 'CHECK_PERMISSIONS' => 'N'],
        false, ['ID', 'CODE', 'NAME', 'ACTIVE', 'PICTURE', 'DETAIL_PICTURE', 'SORT', 'UF_INDEX_BLOCK', 'UF_INDEX_ANONS'])->Fetch();
    if (!$row || $row['CODE'] !== $code) {
        throw new RuntimeException("Check section #$id ($code) in catalog 18");
    }
    if (!array_key_exists('UF_INDEX_ANONS', $row) || !array_key_exists('UF_INDEX_BLOCK', $row)) {
        throw new RuntimeException('Check UF_INDEX_ANONS and UF_INDEX_BLOCK in catalog 18');
    }
    $row['SORT'] = (int)$row['SORT'];
    $row['UF_INDEX_BLOCK'] = (int)$row['UF_INDEX_BLOCK'];
    return $row;
}

// 0 removes the homepage assignment. Empty SORT and teaser keep the existing values.
function collectionLayout(array &$sections): array
{
    $blocks = collectionsIndexBlockIds();
    if (count($blocks) !== 3) throw new RuntimeException('Check UF_INDEX_BLOCK options');
    $file = csvInput(__DIR__ . '/collections.csv');
    if (csvRow($file) !== ['ID', 'CODE', 'SORT', 'UF_INDEX_BLOCK', 'UF_INDEX_ANONS']) {
        throw new RuntimeException('Invalid collections.csv header');
    }
    $layout = [];
    $counts = [1 => 0, 2 => 0, 3 => 0];
    while (($row = csvRow($file)) !== null) {
        if (count($row) !== 5) throw new RuntimeException('Invalid collections.csv row');
        [$id, $code, $sort, $block, $text] = $row;
        if (!ctype_digit($id) || !$code || isset($layout[$id]) ||
            (isset($sections[$id]) && $sections[$id][0] !== $code) ||
            !in_array($block, ['0','1','2','3'], true) ||
            ($sort !== '' && !ctype_digit($sort)) || ($block !== '0' && ($sort === '' || $text === ''))) {
            throw new RuntimeException("Invalid collections.csv entry #$id");
        }
        $sections[$id] ??= [$code, null, null];
        $layout[$id] = ['UF_INDEX_BLOCK' => $blocks[$block] ?? 0];
        if ($block !== '0') ++$counts[$block];
        if ($sort !== '') $layout[$id]['SORT'] = (int)$sort;
        if ($text !== '') $layout[$id]['UF_INDEX_ANONS'] = $text;
    }
    fclose($file);
    if (array_diff_key($sections, $layout) || $counts !== [1 => 2, 2 => 4, 3 => 4]) {
        throw new RuntimeException('Check collections.csv coverage and block sizes (2/4/4)');
    }
    return $layout;
}

function collectionFile(string $root, int $id): ?string
{
    $path = $id ? CFile::GetPath($id) : null;
    return $path && is_file($root . $path) ? $root . $path : null;
}

run(static function () use ($argv): void {
    $args = options($argv, ['mode', 'vases-id']);
    $mode = $args['mode'] ?? 'dry-run';
    if (!in_array($mode, ['dry-run', 'backup', 'apply'], true)) {
        throw new InvalidArgumentException('Use --mode=dry-run, --mode=backup or --mode=apply');
    }
    [$root] = catalogContext(['root' => dirname(__DIR__, 3), 'iblock' => '18', 'iblock-code' => 'aspro_next_catalog']);
    require_once $root . '/local/templates/aspro_next_custom/include/collections-data.php';
    $lock = $mode === 'dry-run' ? null : releaseLock($root);

    // DEV b_iblock_section: ID => [expected CODE, NAME, archive prefix].
    $sections = [
        59 => ['avtorskie_bukety', 'Авторские букеты', 'Author_Bouquets'],
        65 => ['rozy', 'Монобукеты с розой', 'Rose_Monobouquets'],
        69 => ['kollektsiya_light', 'Коллекция "Light"', 'Light_Collection'],
        74 => ['cvetochnye-kompozicii', 'Цветочные композиции', 'Flower_Arrangements'],
        83 => ['zefirnaya-kollekciya', 'Зефирная коллекция', 'Marshmallow_Collection'],
        107 => ['bukety-na-novyj-god', 'Новый год', 'New_Year'],
        117 => ['komnata_tsvetov', 'Комната цветов', 'Flower_Room'],
        119 => ['vozdushnye_shary', 'Воздушные шары', 'Balloons'],
        121 => ['buket_nevesty', 'Букет  невесты', 'Wedding'],
        130 => ['stabilizirovannaya_garmoniya', 'Интерьерные композиции', 'Interior_Compositions'],
        131 => ['piony', 'Монобукеты с пионом', 'Peony_Monobouquets'],
        132 => ['russkiy_buket', 'Русский букет', 'Russian_Bouquet'],
        134 => ['kollektsiya_luxsory_', 'Коллекция "Luxury"', 'Luxury_Collection'],
        136 => ['vazy', 'Вазы', 'Vases'],
    ];
    $layout = collectionLayout($sections);
    // CSV uses DEV IDs. Remap both sets of fields before validation and backup.
    $vasesId = filter_var($args['vases-id'] ?? 136, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$vasesId || ($vasesId !== 136 && isset($sections[$vasesId]))) {
        throw new RuntimeException('Invalid or conflicting --vases-id');
    }
    if ($vasesId !== 136) {
        $sections[$vasesId] = $sections[136];
        $layout[$vasesId] = $layout[136];
        unset($sections[136], $layout[136]);
        echo "Vases: #136 -> #$vasesId (required CODE: vazy)\n";
    }
    $plan = $before = $copies = [];
    $missing = $images = 0;
    foreach ($sections as $id => [$code, $name, $prefix]) {
        $row = $before[$id] = collectionSection($id, $code);
        $changes = $name === null || $row['NAME'] === $name ? [] : ['NAME' => $name];
        foreach ($layout[$id] as $field => $value) {
            if ($row[$field] !== $value) $changes[$field] = $value;
        }
        if ($layout[$id]['UF_INDEX_BLOCK'] && $row['ACTIVE'] !== 'Y') {
            echo "#$id inactive: will not appear on the homepage\n";
        }
        foreach (['PICTURE' => '960x960', 'DETAIL_PICTURE' => 'wide'] as $field => $suffix) {
            if ($prefix === null) continue;
            $fileId = (int)$row[$field];
            $old = collectionFile($root, $fileId);
            if ($old) {
                $ext = preg_replace('/[^a-z0-9]/i', '', pathinfo($old, PATHINFO_EXTENSION));
                $filename = "{$id}_{$field}_{$fileId}.$ext";
                $copies[$filename] = $old;
                $before[$id]['files'][$field] = $filename;
            } elseif ($fileId) {
                $before[$id]['missing'][] = $field;
                echo "#$id $field: old file #$fileId missing, continuing\n";
                ++$missing;
            }
            // The archive contains only a wide Luxury banner.
            if ($id === 134 && $field === 'PICTURE') continue;

            $new = __DIR__ . "/collection-images/{$prefix}_{$suffix}_2x.jpg";
            $size = is_file($new) ? getimagesize($new) : false;
            if (!$size || $size[2] !== IMAGETYPE_JPEG ||
                ($field === 'PICTURE' ? $size[0] !== $size[1] : $size[0] <= $size[1])) {
                throw new RuntimeException("Missing or invalid image: $new");
            }
            if (!$old || hash_file('sha256', $old) !== hash_file('sha256', $new)) {
                $changes[$field] = $new;
                ++$images;
            }
        }
        if ($changes) $plan[$id] = $changes;
        echo "#$id ", $name ?? $row['NAME'], ': ', implode(', ', array_keys($changes)) ?: 'unchanged', PHP_EOL;
    }
    echo "$mode: sections=", count($plan), ", images=$images, available originals=", count($copies), ", missing=$missing\n";
    if ($mode === 'dry-run' || (!$plan && $mode === 'apply')) return;

    $base = dirname($root) . '/backups';
    if (!is_dir($base) && !mkdir($base, 0700)) throw new RuntimeException("Cannot create $base");
    $backup = privateDirectory($base, $root) . '/collections-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3));
    if (!mkdir($backup, 0700)) throw new RuntimeException("Cannot create $backup");
    echo "Backup: $backup\n";
    foreach ($copies as $filename => $source) {
        $dest = "$backup/$filename";
        if (!copy($source, $dest) || hash_file('sha256', $source) !== hash_file('sha256', $dest)) {
            throw new RuntimeException("Backup failed: $filename");
        }
    }
    writeNewJson("$backup/sections.json", $before);
    if ($mode === 'backup') return;

    foreach ($plan as $id => $changes) {
        $code = $sections[$id][0];
        $current = collectionSection($id, $code);
        if ($current !== array_intersect_key($before[$id], $current)) {
            throw new RuntimeException("Section #$id changed during backup. Run again.");
        }
        $fields = $changes;
        foreach ($changes as $field => $value) {
            if ($field === 'UF_INDEX_BLOCK' && !$value) $fields[$field] = false;
            if (!in_array($field, ['PICTURE','DETAIL_PICTURE'], true)) continue;
            $fields[$field] = CFile::MakeFileArray($value);
            if (empty($fields[$field]['tmp_name'])) throw new RuntimeException("Cannot load $value");
        }
        $section = new CIBlockSection();
        if (!$section->Update($id, $fields, isset($changes['SORT']), true, false)) {
            throw new RuntimeException("#$id: " . $section->LAST_ERROR);
        }
        $saved = collectionSection($id, $code);
        foreach ($changes as $field => $value) {
            $ok = $saved[$field] === $value;
            if (in_array($field, ['PICTURE','DETAIL_PICTURE'], true)) {
                $path = collectionFile($root, (int)$saved[$field]);
                $ok = $path && hash_file('sha256', $path) === hash_file('sha256', $value);
            }
            if (!$ok) {
                throw new RuntimeException("Check #$id $field after update");
            }
        }
        echo "#$id updated\n";
    }
});

<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/release-io.php';

// Разовая синхронизация. В дальнейшем менеджер управляет отметками независимо.
run(static function () use ($argv): void {
    $mode = options($argv, ['mode'])['mode'] ?? 'dry-run';
    if (!in_array($mode, ['dry-run', 'apply'], true)) {
        throw new RuntimeException('Use --mode=dry-run or --mode=apply');
    }
    [$root] = catalogContext(['root' => dirname(__DIR__, 3), 'iblock' => '18', 'iblock-code' => 'aspro_next_catalog']);
    $lock = $mode === 'apply' ? releaseLock($root) : null;
    $props = CIBlockProperty::GetList([], ['IBLOCK_ID' => 18, 'CODE' => 'HIT']);
    $prop = $props->Fetch();
    if (!$prop || $props->Fetch() || $prop['CODE'] !== 'HIT' || $prop['ACTIVE'] !== 'Y'
        || $prop['PROPERTY_TYPE'] !== 'L' || $prop['MULTIPLE'] !== 'Y') {
        throw new RuntimeException('Check catalog 18: expected one active multiple HIT list');
    }
    $propertyId = (int)$prop['ID'];
    $rows = CIBlockPropertyEnum::GetList([], ['PROPERTY_ID' => $propertyId]);
    $enums = $valid = [];
    while ($row = $rows->Fetch()) {
        $id = (int)$row['ID'];
        $valid[$id] = true;
        $key = $row['XML_ID'];
        if (!in_array($key, ['NEW', 'SHOWCASE'], true)) continue;
        if (isset($enums[$key])) throw new RuntimeException("Duplicate HIT option: $key");
        $enums[$key] = $id;
    }
    if (!isset($enums['NEW'], $enums['SHOWCASE'])) {
        throw new RuntimeException('Missing NEW or SHOWCASE in HIT');
    }
    $read = static function (int $id) use ($propertyId, $valid): array {
        $rs = CIBlockElement::GetProperty(18, $id, ['sort' => 'asc'], ['ID' => $propertyId]);
        $values = [];
        while ($row = $rs->Fetch()) {
            $value = (int)$row['VALUE'];
            if (!isset($valid[$value])) throw new RuntimeException("Invalid HIT on #$id");
            $values[] = $value;
        }
        sort($values, SORT_NUMERIC);
        return $values;
    };

    // Включая временно неактивные товары. Активность и даты не меняем.
    $rs = CIBlockElement::GetList(['ID' => 'ASC'], [
        'IBLOCK_ID' => 18, 'PROPERTY_HIT' => $enums['NEW'], 'CHECK_PERMISSIONS' => 'N',
    ], ['ID'], false, ['ID']);
    $plan = [];
    $total = 0;
    while ($row = $rs->Fetch()) {
        $id = (int)$row['ID'];
        $before = $read($id);
        if (!in_array($enums['NEW'], $before, true)) throw new RuntimeException("Check NEW on #$id");
        ++$total;
        if (in_array($enums['SHOWCASE'], $before, true)) continue;
        $after = array_merge($before, [$enums['SHOWCASE']]);
        sort($after, SORT_NUMERIC);
        $plan[$id] = compact('before', 'after');
    }
    printf("%s: NEW=%d, already on showcase=%d, to add=%d\n", $mode, $total, $total-count($plan), count($plan));
    if (!$plan) return;
    echo "IDs: " . implode(', ', array_keys($plan)) . PHP_EOL;
    if ($mode === 'dry-run') return;

    $dir = dirname($root) . '/backups';
    if (!is_dir($dir) && !mkdir($dir, 0700, true)) throw new RuntimeException('Cannot create backup directory');
    $path = privateDirectory($dir, $root) . '/new-to-showcase-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json';
    writeNewJson($path, ['iblock' => 18, 'property' => $propertyId, 'options' => $enums, 'products' => $plan]);
    echo "Backup: $path\n";
    try {
        foreach ($plan as $id => $change) {
            if ($read($id) !== $change['before']) throw new RuntimeException("HIT changed on #$id, stopped");
            echo "#$id ";
            CIBlockElement::SetPropertyValuesEx($id, 18, ['HIT' => $change['after']]);
            if ($read($id) !== $change['after']) throw new RuntimeException("Check HIT after write on #$id");
            \Bitrix\Iblock\PropertyIndex\Manager::updateElementIndex(18, $id);
            echo "verified\n";
        }
    } finally {
        CIBlock::clearIblockTagCache(18);
    }
});

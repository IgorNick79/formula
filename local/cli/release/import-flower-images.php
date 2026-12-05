<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/release-io.php';

function flowerName(string $name): string
{
    return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)), 'UTF-8');
}

run(static function () use ($argv): void {
    $simpleRun = count($argv) === 1;
    $args = options($argv, ['root', 'iblock', 'iblock-code', 'mode', 'out', 'approve']);
    if ($simpleRun) {
        $args = ['root' => dirname(__DIR__, 3), 'iblock' => '18', 'iblock-code' => 'aspro_next_catalog'];
    }
    $mode = $simpleRun ? 'apply' : ($args['mode'] ?? 'dry-run');
    if (!$simpleRun && (!in_array($mode, ['dry-run', 'apply'], true) || empty($args['out']))) {
        throw new RuntimeException('Use --mode=dry-run|apply and a private --out directory');
    }

    [$root, , $iblock, $identity] = catalogContext($args);
    $out = $simpleRun ? null : privateDirectory($args['out'], $root);
    $lock = $mode === 'apply' ? releaseLock($root) : null;
    try {
        if (!\Bitrix\Main\Loader::includeModule('highloadblock')) throw new RuntimeException('Highloadblock is unavailable');
        $property = CIBlockProperty::GetList([], ['IBLOCK_ID' => (int)$iblock['ID'], 'CODE' => 'FLOWER_TYPE'])->Fetch();
        $table = $property['USER_TYPE_SETTINGS']['TABLE_NAME'] ?? '';
        if (($property['USER_TYPE'] ?? '') !== 'directory' || $table === '') {
            throw new RuntimeException('FLOWER_TYPE must point to a highload directory');
        }
        $hl = \Bitrix\Highloadblock\HighloadBlockTable::getList(['filter' => ['=TABLE_NAME' => $table]])->fetch();
        if (!$hl) throw new RuntimeException('Flower directory is missing');
        $class = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity($hl)->getDataClass();
        $directory = $root . '/local/templates/aspro_next_custom/assets/flower-types/';
        $mapping = json_decode(file_get_contents($directory . 'mapping.json'), true, 512, JSON_THROW_ON_ERROR);
        $fields = ['UF_NAME', 'UF_XML_ID', 'UF_IMAGE', 'UF_DESCRIPTION'];
        $rows = $class::getList(['select' => array_merge(['ID'], $fields)])->fetchAll();
        $byName = [];
        $byKey = [];
        foreach ($rows as $row) {
            $byName[flowerName($row['UF_NAME'])][] = $row;
            if ($row['UF_XML_ID'] !== '') $byKey[$row['UF_XML_ID']][] = $row;
        }
        $plan = ['target' => $identity, 'hl' => (int)$hl['ID'], 'items' => [], 'existing' => [], 'issues' => []];
        $seen = [];
        $imageCount = 0;
        $descriptionCount = 0;
        foreach ($mapping as $entry) {
            $file = $entry['file'];
            $description = $entry['description'] ?? '';
            $name = flowerName($entry['name']);
            $names = $byName[$name] ?? [];
            $keys = $byKey[$entry['xml_id']] ?? [];
            if (count($names) !== 1 || ($keys && (count($keys) !== 1 || $keys[0]['ID'] !== $names[0]['ID']))) {
                $plan['issues'][] = $entry['name'];
                continue;
            }
            $row = $names[0];
            $id = (int)$row['ID'];
            if (isset($seen[$id]) || !preg_match('/^\d{2}-[a-z-]+\.webp$/D', $file) || !is_readable($directory . $file)) {
                throw new RuntimeException("Invalid entry or missing image for $id");
            }
            $size = getimagesize($directory . $file);
            if (!$size || array_slice($size, 0, 3) !== [208, 340, IMAGETYPE_WEBP]) {
                throw new RuntimeException("Unexpected image format for $id");
            }
            if (!is_string($description) || $description === '' || mb_strlen($description) > 200
                || strip_tags($description) !== $description) {
                throw new RuntimeException("Invalid plain-text description for $id");
            }
            $seen[$id] = true;
            $changes = [];
            if ((string)$row['UF_DESCRIPTION'] !== $description) {
                $changes['description'] = $description;
                ++$descriptionCount;
            }
            if ((int)$row['UF_IMAGE'] <= 0) {
                $changes['image'] = ['file' => $file, 'sha256' => hash_file('sha256', $directory . $file)];
                ++$imageCount;
            }
            if ($changes) {
                unset($row['ID']);
                $plan['items'][$id] = ['before' => $row, 'changes' => $changes];
            } else {
                $plan['existing'][$id] = (int)$row['UF_IMAGE'];
            }
        }
        $digest = hash('sha256', jsonText($plan));
        echo "Images to attach: $imageCount; descriptions to update: $descriptionCount"
            . '; unchanged: ' . count($plan['existing'])
            . '; unresolved: ' . count($plan['issues']) . "; SHA-256: $digest\n";
        if ($mode === 'dry-run') writeNewJson($out . '/flower-image-plan.json', $plan);
        if ($plan['issues']) throw new RuntimeException('Review unmatched directory entries in the plan');
        if ($mode === 'dry-run') return;
        if (!$simpleRun && ($args['approve'] ?? '') !== $digest) {
            throw new RuntimeException('Approve the current image plan SHA-256');
        }

        if ($out !== null) writeNewJson($out . '/flower-image-intent.json', $plan);
        try {
            foreach ($plan['items'] as $id => $entry) {
                $current = $class::getByPrimary($id, ['select' => $fields])->fetch();
                if ($current !== $entry['before']) throw new RuntimeException("Directory record $id changed during apply");
                $changes = $entry['changes'];
                $update = [];
                if (isset($changes['description'])) $update['UF_DESCRIPTION'] = $changes['description'];
                if (isset($changes['image'])) {
                    $path = $directory . $changes['image']['file'];
                    if (hash_file('sha256', $path) !== $changes['image']['sha256']) {
                        throw new RuntimeException("Image $id changed during apply");
                    }
                    $update['UF_IMAGE'] = CFile::MakeFileArray($path);
                    if (!$update['UF_IMAGE']) throw new RuntimeException("Could not read image $id");
                }
                $result = $class::update($id, $update);
                if (!$result->isSuccess()) throw new RuntimeException("Could not update $id: " . implode('; ', $result->getErrorMessages()));
                $verified = $class::getByPrimary($id, ['select' => $fields])->fetch();
                if (!$verified || (string)$verified['UF_DESCRIPTION'] !== ($changes['description'] ?? (string)$current['UF_DESCRIPTION'])) {
                    throw new RuntimeException("Could not verify description $id");
                }
                if (isset($changes['image'])) {
                    $saved = CFile::GetPath((int)$verified['UF_IMAGE']);
                    if (!$saved || !is_readable($root . $saved) || hash_file('sha256', $root . $saved) !== $changes['image']['sha256']) {
                        throw new RuntimeException("Could not verify image $id");
                    }
                } elseif ($verified['UF_IMAGE'] !== $current['UF_IMAGE']) {
                    throw new RuntimeException("Existing image $id changed");
                }
                if ($out !== null) writeNewJson($out . "/flower-$id-updated.json", $verified);
                else echo "Updated: $id\n";
            }
        } finally {
            CIBlock::clearIblockTagCache((int)$iblock['ID']);
        }
        $result = ['status' => 'verified', 'attached' => $imageCount, 'descriptions' => $descriptionCount];
        if ($out !== null) writeNewJson($out . '/flower-image-result.json', $result);
        else echo jsonText($result);
    } finally {
        if ($lock !== null) fclose($lock);
    }
});

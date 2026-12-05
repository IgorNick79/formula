<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

final class CatalogProperties
{
    private $db;
    private $iblock;
    private $block;
    private $properties = [];
    private $enums = [];

    public function __construct($db, array $block)
    {
        $this->db = $db;
        $this->block = $block;
        $this->iblock = (int)$block['ID'];
        foreach (['POVOD', 'PERSON'] as $code) {
            $result = CIBlockProperty::GetList([], ['IBLOCK_ID' => $this->iblock, 'CODE' => $code]);
            $property = $result->Fetch();
            if (!$property || $result->Fetch() || $property['CODE'] !== $code ||
                $property['ACTIVE'] !== 'Y' || $property['PROPERTY_TYPE'] !== 'L' ||
                $property['MULTIPLE'] !== 'Y' || $property['IS_REQUIRED'] !== 'N') {
                throw new RuntimeException("Expected one active optional multiple list property $code");
            }
            $this->properties[$code] = (int)$property['ID'];
            $rows = CIBlockPropertyEnum::GetList([], ['PROPERTY_ID' => $property['ID']]);
            while ($row = $rows->Fetch()) {
                $label = $this->label($row['VALUE']);
                if ($label === '' || isset($this->enums[$code][$label])) {
                    throw new RuntimeException("Ambiguous enum label in $code");
                }
                $this->enums[$code][$label] = (int)$row['ID'];
            }
            if (empty($this->enums[$code])) throw new RuntimeException("Empty enum in $code");
        }
    }

    private function label(string $text): string
    {
        return mb_strtolower(trim($text), 'UTF-8');
    }

    public function schema(): array
    {
        return ['properties' => $this->properties, 'enums' => $this->enums];
    }

    public function productId(string $xmlId, bool $requireActive = true): ?int
    {
        $rows = CIBlockElement::GetList([], ['IBLOCK_ID' => $this->iblock, '=XML_ID' => $xmlId, 'SHOW_HISTORY' => 'N'],
            false, ['nTopCount' => 2], ['ID', 'XML_ID', 'ACTIVE']);
        $item = $rows->Fetch();
        if (!$item || $rows->Fetch() || $item['XML_ID'] !== $xmlId || ($requireActive && $item['ACTIVE'] !== 'Y')) return null;
        return (int)$item['ID'];
    }

    public function values(string $code, string $input): array
    {
        $ids = [];
        foreach (explode(',', $input) as $value) {
            $key = $this->label($value);
            if (!isset($this->enums[$code][$key])) throw new RuntimeException("Unknown enum in $code: $value");
            $ids[] = $this->enums[$code][$key];
        }
        $ids = array_values(array_unique($ids));
        sort($ids, SORT_NUMERIC);
        return $ids;
    }

    public function current(int $id, string $code): array
    {
        $rows = CIBlockElement::GetProperty($this->iblock, $id, ['sort' => 'asc'], ['ID' => $this->properties[$code]]);
        $values = [];
        while ($row = $rows->Fetch()) {
            // Legacy Bitrix returns the enum ID in VALUE, and the label in VALUE_ENUM.
            $enumId = $row['VALUE_ENUM_ID'] ?? $row['VALUE'] ?? null;
            if ($enumId === null || $enumId === false || $enumId === '') continue;
            if (!ctype_digit((string)$enumId) || (int)$enumId < 1) {
                throw new RuntimeException("Unexpected existing enum ID for $id / $code");
            }
            $values[] = (int)$enumId;
        }
        sort($values, SORT_NUMERIC);
        return array_values(array_unique($values));
    }

    public function name(int $id): string
    {
        $row = CIBlockElement::GetByID($id)->Fetch();
        return (string)($row['NAME'] ?? '');
    }

    public function assign(int $id, array $values): void
    {
        $update = [];
        foreach ($values as $code => $ids) {
            if (!isset($this->properties[$code]) || array_diff($ids, $this->enums[$code])) {
                throw new RuntimeException("Invalid enum assignment for $code");
            }
            $update[$this->properties[$code]] = $ids ?: false;
        }
        if ($update) CIBlockElement::SetPropertyValuesEx($id, $this->iblock, $update);
    }

    public function begin(): void
    {
        $tables = ['b_iblock_element'];
        if ((int)$this->block['VERSION'] === 2) {
            $tables[] = 'b_iblock_element_prop_m' . $this->iblock;
            $tables[] = 'b_iblock_element_prop_s' . $this->iblock;
        } else {
            $tables[] = 'b_iblock_element_property';
        }
        $query = "SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('"
            . implode("','", $tables) . "')";
        $rows = $this->db->query($query);
        $count = 0;
        while ($row = $rows->fetch()) {
            if (strcasecmp((string)$row['ENGINE'], 'InnoDB') !== 0) throw new RuntimeException('Non-transactional catalog table');
            ++$count;
        }
        if ($count !== count($tables)) throw new RuntimeException('Could not verify catalog table engines');
        $this->db->startTransaction();
    }

    public function lockProduct(int $id): void
    {
        $this->db->query('SELECT ID FROM b_iblock_element WHERE ID=' . $id . ' FOR UPDATE')->fetch();
    }

    public function finish(bool $commit): void
    {
        if ($commit) $this->db->commitTransaction();
        else $this->db->rollbackTransaction();
    }

    public function clearCache(): void
    {
        CIBlock::clearIblockTagCache($this->iblock);
    }
}

function reviewClientProperties(CatalogProperties $store, array $source, array $map): array
{
    $result = ['totals' => [], 'rows' => []];
    foreach ($source as $sourceId => $variants) {
        $key = $map[$sourceId][1] ?? '';
        $row = count($variants) === 1 ? $variants[0] : null;
        $id = $row && $key !== '' ? $store->productId($key, false) : null;
        $hold = !$row ? 'duplicate-source' : (!$id ? 'missing-or-unmapped' :
            (!sameOfferName($store->name($id), $row['name']) ? 'different-name' : null));
        foreach (['POVOD', 'PERSON'] as $code) {
            $current = $id && !$hold ? $store->current($id, $code) : [];
            $status = $hold;
            if ($status === null && $row['raw_props'][$code] === '') $status = 'empty';
            $values = [];
            if ($status === null) {
                foreach ($row['unknown'] as $unknown) {
                    if ($unknown['field'] === $code) $status = 'unrecognized';
                }
                if (!$row[$code]) $status = 'unrecognized';
            }
            if ($status === null) {
                try {
                    $values = $store->values($code, implode(',', $row[$code]));
                    $status = $values === $current ? 'match' : ($current ? 'change-conflict' : 'new-value');
                } catch (RuntimeException $error) {
                    $status = 'unrecognized';
                }
            }
            $result['totals'][$status] = ($result['totals'][$status] ?? 0) + 1;
            $result['rows'][] = ['source_id' => $sourceId, 'xml_id' => $key, 'field' => $code, 'current_enums' => $current,
                'source' => $row['raw_props'][$code] ?? '', 'normalized' => $row[$code] ?? [], 'next_enums' => $values,
                'status' => $status];
        }
    }
    ksort($result['totals'], SORT_STRING);
    return $result;
}

function keyedCsv(string $path, array $header): array
{
    $file = csvInput($path);
    $result = [];
    try {
        if (csvRow($file) !== $header) throw new RuntimeException('Unexpected CSV header in ' . basename($path));
        while (($row = csvRow($file)) !== null) {
            if (!array_filter($row, 'strlen')) continue;
            if (count($row) !== count($header) || !ctype_digit($row[0]) || (int)$row[0] < 1 || isset($result[(int)$row[0]])) {
                throw new RuntimeException('Bad or duplicate source ID in ' . basename($path));
            }
            $result[(int)$row[0]] = $row;
        }
    } finally {
        fclose($file);
    }
    if (!$result) throw new RuntimeException('CSV has no data rows');
    ksort($result, SORT_NUMERIC);
    return $result;
}

function catalogPlan($store, string $identity, string $csv, string $mapping): array
{
    $source = keyedCsv($csv, ['ID', 'POVOD', 'PERSON']);
    $map = keyedCsv($mapping, ['SOURCE_ID', 'XML_ID']);
    $mapKeys = array_column($map, 1);
    if (count($mapKeys) !== count(array_unique(array_map('strtolower', $mapKeys))) || array_diff_key($map, $source)) {
        throw new RuntimeException('Duplicate target key or mapping rows absent from source');
    }

    $plan = ['version' => 1, 'target' => $identity, 'policy' => 'fill-empty',
        'schema' => $store->schema(), 'rows' => [], 'issues' => [], 'unchanged' => 0];
    $resolved = [];
    foreach ($source as $sourceId => [, $occasion, $person]) {
        $xmlId = $map[$sourceId][1] ?? '';
        $id = $xmlId !== '' ? $store->productId($xmlId) : null;
        if (!$id || isset($resolved[$id])) {
            $plan['issues'][] = [$sourceId, $xmlId, 'missing, ambiguous, inactive or repeated target'];
            continue;
        }
        $resolved[$id] = true;
        $changes = [];
        foreach (['POVOD' => $occasion, 'PERSON' => $person] as $code => $value) {
            if ($value === '') continue;
            try {
                $after = $store->values($code, $value);
            } catch (RuntimeException $error) {
                $plan['issues'][] = [$sourceId, $xmlId, $error->getMessage()];
                continue;
            }
            $before = $store->current($id, $code);
            if ($before === $after) continue;
            if ($before) {
                $plan['issues'][] = [$sourceId, $xmlId, "existing $code conflicts with source", $before, $after];
                continue;
            }
            $changes[$code] = ['before' => $before, 'after' => $after];
        }
        if ($changes) $plan['rows'][] = ['source' => $sourceId, 'xml_id' => $xmlId, 'id' => $id, 'changes' => $changes];
        else ++$plan['unchanged'];
    }
    return $plan;
}

function applyCatalogPlan($store, array $plan, bool $rollback): int
{
    $from = $rollback ? 'after' : 'before';
    $to = $rollback ? 'before' : 'after';
    $count = 0;
    $store->begin();
    try {
        foreach ($plan['rows'] as $row) {
            if ($store->productId($row['xml_id']) !== $row['id']) throw new RuntimeException('Target identity changed');
            $store->lockProduct($row['id']);
            $updates = [];
            foreach ($row['changes'] as $code => $values) {
                if (!in_array($code, ['POVOD', 'PERSON'], true) || $values['before'] !== [] || !$values['after']) {
                    throw new RuntimeException('Unexpected change in approved payload');
                }
                $actual = $store->current($row['id'], $code);
                if ($actual === $values[$to]) continue;
                if ($actual !== $values[$from]) throw new RuntimeException("Concurrent edit to item {$row['id']} / $code");
                $updates[$code] = $values[$to];
            }
            if (!$updates) continue;
            $store->assign($row['id'], $updates);
            foreach ($updates as $code => $value) {
                if ($store->current($row['id'], $code) !== $value) {
                    throw new RuntimeException("Write verification failed for item {$row['id']} / $code");
                }
            }
            ++$count;
        }
        $store->finish(true);
    } catch (Throwable $e) {
        $store->finish(false);
        $store->clearCache();
        throw $e;
    }
    $store->clearCache();
    return $count;
}

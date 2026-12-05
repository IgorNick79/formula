<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/release-io.php';

$povodAliases = [
    'др'                     => 'День рождения',
    'д.р'                    => 'День рождения',
    'день рождения'          => 'День рождения',
    'св'                     => 'Свадьба',
    'сва'                    => 'Свадьба',
    'свадьба'                => 'Свадьба',
    'кор'                    => 'Корпоративный праздник',
    'корпар'                 => 'Корпоративный праздник',
    'корпоратив'             => 'Корпоративный праздник',
    'корпоративный праздник' => 'Корпоративный праздник',
    'юб'                     => 'Юбилей',
    'юбилей'                 => 'Юбилей',
    'ром'                    => 'Романтика',
    'романтика'              => 'Романтика',
    'пртак'                  => 'Просто так',
    'протак'                 => 'Просто так',
    'пр.так'                 => 'Просто так',
    'просто так'             => 'Просто так',
    'корпртак'               => ['Корпоративный праздник', 'Просто так'],
];

$personAliases = [
    'ж'            => 'Женщине',
    'женщине'      => 'Женщине',
    'ма'           => 'Маме',
    'м'            => 'Маме',
    'маме'         => 'Маме',
    'се'           => 'Сестре',
    'сес'          => 'Сестре',
    'с'            => 'Сестре',
    'сестре'       => 'Сестре',
    'д'            => 'Девушке',
    'де'           => 'Девушке',
    'дев'          => 'Девушке',
    'девушке'      => 'Девушке',
    'суп'          => 'Супруге',
    'супруге'      => 'Супруге',
    'муж'          => 'Мужчине',
    'мужчине'      => 'Мужчине',
    'рук'          => 'Руководителю',
    'руководителю' => 'Руководителю',
];

/* ───── Парсер одного поля ───── */

/**
 * Жадный матчинг: идём по строке, пытаемся найти самый длинный алиас
 * в текущей позиции. Если не нашли — до следующей точки в unknown.
 */
function parseValues(string $raw, array $aliases, int $id, string $field, array &$unknown): array
{
    if ($raw === '') return [];

    /* Нормализация */
    $s = $raw;
    $s = str_replace([',', ';'], '.', $s);
    $s = str_replace([' - ', '–', '—'], '.', $s);
    $s = preg_replace('/\.{2,}/u', '.', $s);
    $s = preg_replace('/\s+/u', ' ', $s);
    $s = trim($s, '. ');
    $s = mb_strtolower($s, 'UTF-8');
    if ($s === '') return [];

    /* Сортировка алиасов по длине (по убыванию) */
    static $cache = [];
    $cacheKey = md5(serialize(array_keys($aliases)));
    if (!isset($cache[$cacheKey])) {
        $keys = array_keys($aliases);
        usort($keys, fn($a, $b) => mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8'));
        $cache[$cacheKey] = $keys;
    }
    $sorted = $cache[$cacheKey];

    $result = [];
    $offset = 0;
    $len    = mb_strlen($s, 'UTF-8');

    while ($offset < $len) {
        $rest    = mb_substr($s, $offset, null, 'UTF-8');
        $matched = false;

        foreach ($sorted as $alias) {
            $aLen = mb_strlen($alias, 'UTF-8');
            if (mb_substr($rest, 0, $aLen, 'UTF-8') !== $alias) continue;

            $next = mb_substr($rest, $aLen, 1, 'UTF-8');
            if ($next !== '' && $next !== '.' && $next !== ' ') continue;

            $resolved = (array)$aliases[$alias];
            foreach ($resolved as $r) {
                $result[] = $r;
            }
            $offset  += $aLen;

            while ($offset < $len && in_array(mb_substr($s, $offset, 1, 'UTF-8'), ['.', ' '], true)) {
                $offset++;
            }
            $matched = true;
            break;
        }

        if (!$matched) {
            $end = mb_strpos($s, '.', $offset, 'UTF-8');
            if ($end === false) $end = $len;
            $bad = trim(mb_substr($s, $offset, $end - $offset, 'UTF-8'), '. ');
            if ($bad !== '') {
                $unknown[] = ['id' => $id, 'field' => $field, 'raw' => $bad];
            }
            $offset = $end + 1;
        }
    }

    return array_values(array_unique($result));
}

function writeClientCatalog($source, string $directory, array $occasions, array $people, bool $swapped): void
{
    $products = [];
    $badRows = [];
    while (($row = csvRow($source)) !== null) {
        if (!array_filter($row, 'strlen')) continue;
        if (count($row) !== 13 || !ctype_digit($row[5]) || (int)$row[5] < 1 || $row[1] === '') {
            $badRows[] = 'Invalid source record at byte ' . ftell($source);
            continue;
        }
        $id = (int)$row[5];
        $unknown = [];
        $rawPerson = $row[$swapped ? 7 : 8];
        $rawOccasion = $row[$swapped ? 8 : 7];
        $person = parseValues($rawPerson, $people, $id, 'PERSON', $unknown);
        $occasion = parseValues($rawOccasion, $occasions, $id, 'POVOD', $unknown);
        $prices = [];
        $issues = [];
        foreach (array_combine(['S', 'M', 'L', 'XL'], array_slice($row, 9)) as $size => $value) {
            if ($value === '') continue;
            $value = str_replace(["\u{00a0}", "\u{202f}", ','], [' ', ' ', '.'], $value);
            if (!preg_match('/^(?:[0-9]+|[0-9]{1,3}(?: [0-9]{3})+)(?:\.[0-9]{1,2})?$/D', $value)) {
                $issues[] = "Invalid price for $size";
                continue;
            }
            $value = str_replace(' ', '', $value);
            if (!preg_match('/^([0-9]{1,9})(?:\.([0-9]{1,2}))?$/D', $value, $parts)
                || (float)$value <= 0) {
                $issues[] = "Invalid price for $size";
                continue;
            }
            $prices[$size] = (int)$parts[1] . '.' . str_pad($parts[2] ?? '', 2, '0');
        }
        $availability = mb_strtolower($row[6], 'UTF-8');
        $active = mb_strtolower($row[2], 'UTF-8');
        $productType = mb_strtolower($row[0], 'UTF-8');
        if ($prices && ($productType !== 'простой' || !in_array($availability, ['да', 'нет'], true) || !in_array($active, ['да', 'нет'], true))) {
            $issues[] = 'Unrecognized type, availability or active flag';
        }
        $products[$id][] = ['name' => $row[1], 'source_type' => $productType, 'active' => $active === 'да',
            'available' => $availability === 'да', 'prices' => $prices, 'POVOD' => $occasion, 'PERSON' => $person,
            'raw_props' => ['POVOD' => $rawOccasion, 'PERSON' => $rawPerson], 'unknown' => $unknown, 'issues' => $issues];
    }
    fclose($source);
    ksort($products, SORT_NUMERIC);
    writeNewJson($directory . '/client-catalog.json', [
        'version' => 1, 'products' => $products, 'bad_rows' => $badRows,
    ]);
    echo 'Unique source IDs: ' . count($products) . '; invalid rows: ' . count($badRows) . PHP_EOL;
    if ($badRows || !$products) throw new RuntimeException('Client input has invalid rows');
}

run(function () use ($argv, $povodAliases, $personAliases): void {
    if (count($argv) !== 4 || !in_array($argv[1], ['--legacy-swapped', '--client-swapped', '--client-standard'], true)) {
        throw new RuntimeException('Usage: php csv-parse.php --legacy-swapped|--client-swapped|--client-standard INPUT.csv REPORT_DIR');
    }
    $source = csvInput($argv[2]);
    $directory = privateDirectory($argv[3]);
    $header = ['Тип товара', 'Название', 'Активность', 'Сортировка', 'Дата изменения', 'ID',
        'Доступность', 'Повод', 'Кому', 'S', 'M', 'L', 'XL'];
    $row = csvRow($source);
    if ($row !== null && !array_filter($row, 'strlen')) $row = csvRow($source);
    if ($row !== $header) throw new RuntimeException('Unexpected export header');

    if ($argv[1] !== '--legacy-swapped') {
        writeClientCatalog($source, $directory, $povodAliases, $personAliases, $argv[1] === '--client-swapped');
        return;
    }

    $seen = [];
    $clean = [['ID', 'POVOD', 'PERSON']];
    $unknown = [];
    $issues = [];
    while (($row = csvRow($source)) !== null) {
        if (!array_filter($row, 'strlen')) continue;
        if (count($row) !== count($header) || !ctype_digit($row[5]) || (int)$row[5] < 1) {
            $issues[] = 'Malformed record at input byte ' . ftell($source);
            continue;
        }
        $id = (int)$row[5];
        if (isset($seen[$id])) {
            $issues[] = "Duplicate source ID $id";
            continue;
        }
        $seen[$id] = true;
        if ($row[7] === '' && $row[8] === '') continue;
        $occasion = parseValues($row[8], $povodAliases, $id, 'POVOD', $unknown);
        $person = parseValues($row[7], $personAliases, $id, 'PERSON', $unknown);
        if (!$occasion && !$person && !$unknown) $issues[] = "No recognized value for $id";
        $clean[] = [(string)$id, implode(', ', $occasion), implode(', ', $person)];
    }
    fclose($source);

    if ($issues || $unknown) {
        writeNewJson($directory . '/parse-errors.json', ['issues' => $issues, 'unknown' => $unknown]);
        throw new RuntimeException('Input needs review. No clean CSV was generated.');
    }
    if (count($clean) === 1) throw new RuntimeException('No rows with classifications');
    $file = fopen($directory . '/clean-products.csv', 'xb');
    if ($file === false) throw new RuntimeException('Cannot create clean CSV');
    foreach ($clean as $row) {
        if (fputcsv($file, $row, ';', '"', '') === false) throw new RuntimeException('Cannot write clean CSV');
    }
    fclose($file);
    echo (count($clean) - 1) . " normalized source rows\n";
});

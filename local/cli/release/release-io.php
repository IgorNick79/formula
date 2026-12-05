<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

function run(callable $main): void
{
    try {
        $main();
    } catch (Throwable $e) {
        fwrite(STDERR, $e instanceof RuntimeException ? $e->getMessage() . PHP_EOL : 'Operation failed. Inspect the server log.' . PHP_EOL);
        exit(1);
    }
}

function csvInput(string $path)
{
    if (!is_file($path) || !is_readable($path) || filesize($path) > 25 * 1024 * 1024) {
        throw new RuntimeException('Input must be a readable CSV no larger than 25 MiB');
    }
    $file = fopen($path, 'rb');
    if ($file === false) throw new RuntimeException('Cannot open CSV');
    if (fread($file, 3) !== "\xEF\xBB\xBF") rewind($file);
    return $file;
}

function csvRow($file): ?array
{
    $start = ftell($file);
    $row = fgetcsv($file, 0, ';', '"', '');
    if ($row === false) {
        if (!feof($file)) throw new RuntimeException('CSV read failed');
        return null;
    }
    $end = ftell($file);
    if ($end <= $start || fseek($file, $start) !== 0) throw new RuntimeException('CSV positioning failed');
    $record = fread($file, $end - $start);
    $field = '(?:"(?:[^"]++|"")*"|[^";\r\n]*)';
    if ($record === false || strlen($record) !== $end - $start
        || !preg_match('/\A' . $field . '(?:;' . $field . ')*(?:\r\n|\n|\r)?\z/D', $record)) {
        throw new RuntimeException('Malformed CSV quoting');
    }
    $row = array_map(static function ($value): string { return trim((string)$value); }, $row);
    foreach ($row as $value) {
        if (!mb_check_encoding($value, 'UTF-8') || strpos($value, "\0") !== false) {
            throw new RuntimeException('CSV must contain valid UTF-8 text');
        }
    }
    return $row;
}

function privateDirectory(string $path, ?string $root = null): string
{
    $dir = realpath($path);
    if ($dir === false || !is_dir($dir) || !is_writable($dir)) {
        throw new RuntimeException('Create a private writable output directory first');
    }
    $normalize = static function (string $value): string {
        $value = rtrim(str_replace('\\','/',$value), '/') . '/';
        return DIRECTORY_SEPARATOR === '\\' ? strtolower($value) : $value;
    };
    if (strpos($normalize($dir), $normalize($root ?? dirname(__DIR__, 3))) === 0) {
        throw new RuntimeException('Output must be outside the web root');
    }
    return $dir;
}

function jsonText(array $data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
}

function writeNewJson(string $path, array $data): void
{
    $content = jsonText($data);
    $file = fopen($path, 'xb');
    if ($file === false) throw new RuntimeException('Refusing to overwrite an existing report or journal');
    try {
        if (fwrite($file, $content) !== strlen($content) || !fflush($file)
            || (function_exists('fsync') && !fsync($file))) {
            throw new RuntimeException('Could not write complete report or journal');
        }
    } finally {
        fclose($file);
    }
}

function options(array $args, array $allowed): array
{
    $out = [];
    foreach (array_slice($args, 1) as $arg) {
        if (!preg_match('/^--([a-z-]+)=(.+)$/D', $arg, $match)
            || !in_array($match[1], $allowed, true) || isset($out[$match[1]])) {
            throw new RuntimeException('Unknown, empty or repeated argument');
        }
        $out[$match[1]] = $match[2];
    }
    return $out;
}

function catalogContext(array $args): array
{
    $root = isset($args['root']) ? realpath($args['root']) : false;
    $scriptRoot = realpath(dirname(__DIR__, 3));
    $id = $args['iblock'] ?? '';
    if (!$root || $root !== $scriptRoot || !ctype_digit($id) || (int)$id < 1 || empty($args['iblock-code'])) {
        throw new RuntimeException('Provide the explicit root this script belongs to, catalog ID and CODE');
    }
    $root = str_replace('\\','/',$root);
    $bootstrap = $root . '/bitrix/modules/main/include/prolog_before.php';
    if (!is_file($bootstrap)) throw new RuntimeException('Bitrix bootstrap missing');
    $_SERVER['DOCUMENT_ROOT'] = $root;
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/';
    define('NO_AGENT_CHECK', true);
    define('NO_KEEP_STATISTIC', true);
    define('STOP_STATISTICS', true);
    define('DisableEventsCheck', true);
    require $bootstrap;
    if (!\Bitrix\Main\Loader::includeModule('iblock') || !\Bitrix\Main\Loader::includeModule('catalog')) {
        throw new RuntimeException('Required catalog modules are unavailable');
    }
    $id = (int)$id;
    $catalog = \CCatalog::GetByID($id);
    $iblock = \CIBlock::GetArrayByID($id);
    if (!$catalog || !is_array($iblock) || (int)$catalog['PRODUCT_IBLOCK_ID'] !== 0
        || $iblock['CODE'] !== $args['iblock-code']) {
        throw new RuntimeException('Provided ID and CODE do not identify the main product catalog');
    }
    $db = \Bitrix\Main\Application::getConnection();
    $database = $db->query('SELECT DATABASE() AS db_name, @@hostname AS db_host')->fetch();
    $identity = hash('sha256', implode('|', [$root, $database['db_name'], $database['db_host'], $id, $iblock['CODE'], $iblock['XML_ID']]));
    return [$root, $db, $iblock, $identity];
}

function releaseLock(string $root)
{
    $file = fopen(dirname($root) . '/.formula-catalog-release.lock', 'c');
    if (!$file || !flock($file, LOCK_EX | LOCK_NB)) {
        throw new RuntimeException('Another catalog release command holds the lock, or the lock is not writable');
    }
    return $file;
}

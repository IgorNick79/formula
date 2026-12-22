<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Data\Cache;
use Bitrix\Main\Application;

if (!defined('CATALOG_IBLOCK_ID')) {
    define('CATALOG_IBLOCK_ID', 18);
}

/**
 * Единственная точка получения данных о коллекциях.
 * Кэш на диск (тег iblock_id_18) + in-memory на время хита.
 */
function collections(bool $refresh = false): array
{
    static $data = null;
    if ($data !== null && !$refresh) return $data;

    $cacheId  = 'collections_v5_' . CATALOG_IBLOCK_ID;
    $cacheDir = '/collections_data/';
    $cache    = Cache::createInstance();
    $tagged   = Application::getInstance()->getTaggedCache();

    if (!$refresh) {
        $tagged->startTagCache($cacheDir);
        if ($cache->initCache(3600, $cacheId, $cacheDir)) {
            $data = $cache->getVars();
            $tagged->endTagCache();
            return $data;
        }
        if (!$cache->startDataCache()) {
            $tagged->endTagCache();
            return $data = collectionsEmpty();
        }
        $tagged->registerTag('iblock_id_' . CATALOG_IBLOCK_ID);
    }

    $data = collectionsBuild();

    if (!$refresh) {
        empty($data['FLAT']) ? $cache->abortDataCache() : $cache->endDataCache($data);
        $tagged->endTagCache();
    }

    return $data;
}

/** Общий порядок и разделение коллекций для меню и футера. */
function collectionsMenuSections(): array
{
    static $menu = null;
    if ($menu !== null) return $menu;

    $data = collections();
    $compositionGroups = [];
    foreach ($data['GROUPS'] as $group) {
        $label = trim(preg_replace('/\s+/u', ' ', mb_strtolower($group['label'])));
        if (in_array($label, ['композиции и оформление', 'композиции'], true)) {
            $compositionGroups[(int)$group['enum_id']] = true;
        }
    }

    $sections = array_filter($data['FLAT'], static fn($s) =>
        (int)$s['DEPTH_LEVEL'] === 1 && (int)$s['GROUP'] > 0
    );
    usort($sections, static fn($a, $b) =>
        ($a['SORT'] <=> $b['SORT']) ?: strcmp($a['NAME'], $b['NAME'])
    );
    $menu = ['collections' => [], 'compositions' => []];
    foreach ($sections as $section) {
        $key = isset($compositionGroups[(int)$section['GROUP']]) ? 'compositions' : 'collections';
        $menu[$key][] = $section;
    }
    return $menu;
}

function collectionsEmpty(): array
{
    return [
        'TREE'             => [],
        'FLAT'             => [],
        'BY_ID'            => [],
        'BY_CODE'          => [],
        'GROUPS'           => [],
        'INDEX_BLOCKS'     => [1 => [], 2 => [], 3 => []],
        'COLLECTIONS_PAGE' => [],
    ];
}

function collectionsBuild(): array
{
    \CModule::IncludeModule('iblock');
    $r = collectionsEmpty();

    // ── Разделы ────────────────────────────────────────
    $rs = \CIBlockSection::GetList(
        ['LEFT_MARGIN' => 'ASC'],
        ['IBLOCK_ID' => CATALOG_IBLOCK_ID, 'ACTIVE' => 'Y', 'GLOBAL_ACTIVE' => 'Y'],
        false,
        [
            'ID','CODE','NAME','PICTURE','DETAIL_PICTURE','DESCRIPTION',
            'DEPTH_LEVEL','IBLOCK_SECTION_ID','SORT',
            'UF_GROUP','UF_INDEX_BLOCK','UF_INDEX_ANONS',
        ]
    );

    $flat = [];
    while ($s = $rs->Fetch()) {
        $id  = (int)$s['ID'];
        $url = SITE_DIR . 'catalog/';
        $nav = \CIBlockSection::GetNavChain(CATALOG_IBLOCK_ID, $id, ['ID','CODE']);
        while ($n = $nav->Fetch()) {
            if (strlen($n['CODE'])) $url .= $n['CODE'] . '/';
        }

        $groupRaw = $s['UF_GROUP'];
        if (is_array($groupRaw)) $groupRaw = reset($groupRaw);
        $group = ($groupRaw === null || $groupRaw === '' || $groupRaw === false)
                    ? null : (int)$groupRaw;

        $blockRaw = $s['UF_INDEX_BLOCK'];
        if (is_array($blockRaw)) $blockRaw = reset($blockRaw);
        $block = ($blockRaw === null || $blockRaw === '' || $blockRaw === false)
                    ? null : (int)$blockRaw;

        $flat[$id] = [
            'ID'          => $id,
            'CODE'        => (string)$s['CODE'],
            'NAME'        => (string)$s['NAME'],
            'URL'         => $url,
            'ANONS'       => (string)($s['UF_INDEX_ANONS'] ?: ($s['DESCRIPTION'] ?? '')),
            'PICTURE'     => !empty($s['PICTURE'])
                                ? \CFile::GetPath($s['PICTURE'])
                                : SITE_TEMPLATE_PATH . '/images/no-photo.webp',
            'BIG_PICTURE' => !empty($s['DETAIL_PICTURE'])
                                ? \CFile::GetPath($s['DETAIL_PICTURE'])
                                : '',
            'DEPTH_LEVEL' => (int)$s['DEPTH_LEVEL'],
            'PARENT_ID'   => (int)$s['IBLOCK_SECTION_ID'],
            'SORT'        => (int)$s['SORT'],
            'GROUP'       => $group,
            'BLOCK'       => $block,
            'CHILDREN'    => [],
        ];
    }

    // ── Дерево ─────────────────────────────────────────
    foreach ($flat as &$item) {
        if ($item['DEPTH_LEVEL'] === 1 || !isset($flat[$item['PARENT_ID']])) {
            $r['TREE'][$item['ID']] = &$item;
        } else {
            $flat[$item['PARENT_ID']]['CHILDREN'][$item['ID']] = &$item;
        }
    }
    unset($item);

    $r['FLAT'] = array_values($flat);
    foreach ($flat as $item) {
        $r['BY_ID'][$item['ID']]     = $item;
        $r['BY_CODE'][$item['CODE']] = $item;
    }

    // ── Разделы 1-го уровня, по SORT ───────────────────
    $topLevel = array_values(array_filter(
        $r['FLAT'],
        static fn($s) => (int)$s['DEPTH_LEVEL'] === 1
    ));
    usort($topLevel, static function ($a, $b) {
        return ($a['SORT'] <=> $b['SORT']) ?: strcmp($a['NAME'], $b['NAME']);
    });

    $r['GROUPS']           = collectionsGroups();
    $r['INDEX_BLOCKS']     = collectionsBuildIndexBlocks($topLevel);
    $r['COLLECTIONS_PAGE'] = collectionsBuildPage($topLevel, $r['GROUPS']);

    return $r;
}

/**
 * Упорядоченные группы из enum UF_GROUP (порядок = SORT enum).
 * code/anchor = XML_ID; если пуст — транслит из VALUE.
 */
function collectionsGroups(): array
{
    // CUserFieldEnum фильтрует по ID поля, но не по ENTITY_ID.
    $field = \CUserTypeEntity::GetList([], [
        'ENTITY_ID' => 'IBLOCK_' . CATALOG_IBLOCK_ID . '_SECTION',
        'FIELD_NAME' => 'UF_GROUP',
    ])->Fetch();
    if (!$field) return [];

    $out = [];
    $rs  = \CUserFieldEnum::GetList(
        ['SORT' => 'ASC', 'ID' => 'ASC'],
        ['USER_FIELD_ID' => (int)$field['ID']]
    );
    while ($e = $rs->Fetch()) {
        $id    = (int)$e['ID'];
        $label = (string)$e['VALUE'];
        $code  = trim((string)$e['XML_ID']);

        if ($code === '') {
            $code = \CUtil::translit($label ?: ('group-' . $id), 'ru', [
                'replace_space' => '-',
                'replace_other' => '-',
            ]);
            $code = trim(preg_replace('/-+/', '-', strtolower($code)), '-');
        }
        if ($code === '') $code = 'group-' . $id;

        $out[] = [
            'enum_id' => $id,
            'code'    => $code,
            'anchor'  => 'collection-' . $code,
            'label'   => $label,
        ];
    }
    return $out;
}

/** Номера блоков на главной → ID вариантов списка в текущей базе. */
function collectionsIndexBlockIds(): array
{
    $labels = [1 => 'Первый блок', 2 => 'Второй блок', 3 => 'Третий блок'];
    $ids = [];
    $items = CUserFieldEnum::GetList([], [
        'USER_FIELD_NAME' => 'UF_INDEX_BLOCK',
        'USER_FIELD_ENTITY_ID' => 'IBLOCK_' . CATALOG_IBLOCK_ID . '_SECTION',
    ]);
    while ($item = $items->Fetch()) {
        $number = array_search(trim($item['VALUE']), $labels, true);
        if ($number !== false) $ids[$number] = (int)$item['ID'];
    }
    return $ids;
}

/** Только явно назначенные коллекции, уже отсортированные по SORT. */
function collectionsBuildIndexBlocks(array $topLevel): array
{
    $numbers = array_flip(collectionsIndexBlockIds());
    $limits = [1 => 2, 2 => 4, 3 => 4];
    $blocks = [1 => [], 2 => [], 3 => []];
    foreach ($topLevel as $section) {
        $number = $numbers[$section['BLOCK']] ?? null;
        if ($number) {
            $blocks[$number][] = $section;
        }
    }

    // Продолжение предыдущего блока идёт перед коллекциями, назначенными в этот блок.
    $overflow = [];
    foreach ($limits as $number => $limit) {
        $blocks[$number] = array_merge($overflow, $blocks[$number]);
        $overflow = array_splice($blocks[$number], $limit);
    }
    return $blocks;
}

/**
 * Группировка для /collections/. Порядок групп = порядок $groups.
 * Пустые группы остаются (шаблон сам их отфильтрует).
 */
function collectionsBuildPage(array $topLevel, array $groups): array
{
    $byEnum = [];
    foreach ($groups as $g) $byEnum[$g['enum_id']] = $g + ['items' => []];
    foreach ($topLevel as $s) {
        if ($s['GROUP'] !== null && isset($byEnum[$s['GROUP']])) {
            $byEnum[$s['GROUP']]['items'][] = $s;
        }
    }
    return array_values($byEnum);
}

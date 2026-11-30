<?
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
CModule::IncludeModule('iblock');

if (!defined('CATALOG_IBLOCK_ID')) {
    define('CATALOG_IBLOCK_ID', 18);
}

/**
 * Разделы каталога (один запрос).
 * Оставлен как низкоуровневый хелпер: если где-то нужен только этот
 * срез без полного дерева — можно звать напрямую.
 * Для остального — используйте collections()['FLAT'] / ['TREE'].
 */
function getIndexSections($filter = [])
{
    $base = [
        'IBLOCK_ID'     => CATALOG_IBLOCK_ID,
        'ACTIVE'        => 'Y',
        'GLOBAL_ACTIVE' => 'Y',
        'DEPTH_LEVEL'   => 1,
    ];
    $filter = array_merge($base, $filter);

    $rs = CIBlockSection::GetList(
        ['SORT' => 'ASC', 'NAME' => 'ASC'],
        $filter,
        false,
        ['ID', 'NAME', 'PICTURE', 'SECTION_PAGE_URL', 'SORT',
         'UF_INDEX_BLOCK', 'UF_INDEX_ANONS', 'UF_INDEX_GROUP']
    );

    $items = [];
    while ($ar = $rs->Fetch()) {
        $url = SITE_DIR . 'catalog/';
        $navChain = CIBlockSection::GetNavChain(CATALOG_IBLOCK_ID, $ar['ID'], ['ID', 'CODE']);
        while ($nav = $navChain->Fetch()) {
            if (strlen($nav['CODE'])) $url .= $nav['CODE'] . '/';
        }
        $items[] = [
            'ID'      => (int)$ar['ID'],
            'NAME'    => $ar['NAME'],
            'ANONS'   => $ar['UF_INDEX_ANONS'],
            'PICTURE' => !empty($ar['PICTURE'])
                ? CFile::GetPath($ar['PICTURE'])
                : SITE_TEMPLATE_PATH . '/images/no-photo.webp',
            'URL'     => $url,
            'SORT'    => (int)$ar['SORT'],
            'BLOCK'   => $ar['UF_INDEX_BLOCK'],
            'GROUP'   => $ar['UF_INDEX_GROUP'],
        ];
    }
    return $items;
}

/**
 * Раскладка разделов по 3 блокам главной.
 * Принимает МАССИВ (а не делает запрос сам), чтобы переиспользовать
 * уже собранный collections()['FLAT'].
 *
 * @param array $all      Разделы верхнего уровня (с полями BLOCK, GROUP, SORT, NAME)
 * @param int   $perBlock1/2/3  Лимиты (0 = без лимита)
 * @param int   $enum1/2/3      ID значений UF_INDEX_BLOCK
 * @return array [1 => [...], 2 => [...], 3 => [...]]
 */
function buildIndexBlocks($all, $perBlock1 = 2, $perBlock2 = 2, $perBlock3 = 6,
                          $enum1 = 19, $enum2 = 20, $enum3 = 21)
{
    if (!$all) return [1 => [], 2 => [], 3 => []];

    // Стабильная сортировка — чтобы поведение не зависело от порядка FLAT
    usort($all, static function ($a, $b) {
        return ($a['SORT'] <=> $b['SORT']) ?: strcmp($a['NAME'], $b['NAME']);
    });

    $blocks   = [1 => [], 2 => [], 3 => []];
    $usedIds  = [];
    $unmarked = [];

    foreach ($all as $s) {
        if     ($s['BLOCK'] == $enum1) $blocks[1][] = $s;
        elseif ($s['BLOCK'] == $enum2) $blocks[2][] = $s;
        elseif ($s['BLOCK'] == $enum3) $blocks[3][] = $s;
        else                           $unmarked[] = $s;
    }

    $limits = [1 => $perBlock1, 2 => $perBlock2, 3 => $perBlock3];

    foreach ([1, 2, 3] as $num) {
        if ($limits[$num] > 0) {
            $blocks[$num] = array_slice($blocks[$num], 0, $limits[$num]);
        }
        foreach ($blocks[$num] as $s) $usedIds[] = $s['ID'];
    }

    foreach ([1, 2, 3] as $num) {
        if ($limits[$num] > 0 && count($blocks[$num]) >= $limits[$num]) continue;
        foreach ($unmarked as $s) {
            if ($limits[$num] > 0 && count($blocks[$num]) >= $limits[$num]) break;
            if (in_array($s['ID'], $usedIds, true)) continue;
            $blocks[$num][] = $s;
            $usedIds[] = $s['ID'];
        }
    }

    return $blocks;
}

/**
 * Группировка разделов по UF_INDEX_GROUP (для страницы /collections/).
 *
 * @param array $all
 * @return array<string,array>  ['group_code' => [items...], 'other' => [...]]
 */
function buildIndexGrouped($all)
{
    $grouped = [];
    foreach ((array)$all as $section) {
        $group = $section['GROUP'] ?: 'other';
        $grouped[$group][] = $section;
    }
    return $grouped;
}
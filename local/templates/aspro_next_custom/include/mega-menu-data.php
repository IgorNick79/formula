<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Data\Cache;

if (!defined('CATALOG_IBLOCK_ID')) {
    define('CATALOG_IBLOCK_ID', 18);
}

/**
 * Три случайных товара из витрины (HIT = 163) для мега-меню.
 * Набор ID фиксируется на 30 минут для всех пользователей.
 *
 * @param int $limit      Сколько товаров
 * @param int $hitEnumId  Значение HIT «витрина»
 * @param int $ttl        TTL кэша, сек (1800 = 30 мин)
 * @return array{ITEMS:array,SECTIONS:array}
 */
function megaMenuGoods(int $limit = 3, int $hitEnumId = 163, int $ttl = 1800): array
{
    static $memory = null;
    if ($memory !== null) return $memory;

    $cache    = Cache::createInstance();
    $cacheId  = 'mega_menu_goods_v1_' . $hitEnumId . '_' . $limit;
    $cacheDir = '/mega_menu/';

    // ── 1. ID случайных товаров (кэш 30 мин, без тега) ──
    if ($cache->initCache($ttl, $cacheId, $cacheDir)) {
        $ids = (array)($cache->getVars()['IDS'] ?? []);
    } elseif ($cache->startDataCache()) {
        $rs = \CIBlockElement::GetList(
            [],
            [
                'IBLOCK_ID'    => CATALOG_IBLOCK_ID,
                'ACTIVE'       => 'Y',
                'ACTIVE_DATE'  => 'Y',
                'PROPERTY_HIT' => $hitEnumId,
            ],
            false,
            false,
            ['ID']
        );
        $allIds = [];
        while ($ar = $rs->Fetch()) $allIds[] = (int)$ar['ID'];

        if (!$allIds) {
            $cache->abortDataCache();
            return $memory = ['ITEMS' => [], 'SECTIONS' => []];
        }

        shuffle($allIds);
        $ids = array_slice($allIds, 0, $limit);
        $cache->endDataCache(['IDS' => $ids]);
    } else {
        return $memory = ['ITEMS' => [], 'SECTIONS' => []];
    }

    if (!$ids) return $memory = ['ITEMS' => [], 'SECTIONS' => []];

    // ── 2. Полные данные по этим ID ─────────────────────
    $rs = \CIBlockElement::GetList(
        ['SORT' => 'ASC'],
        ['ID' => $ids, 'IBLOCK_ID' => CATALOG_IBLOCK_ID],
        false,
        false,
        ['ID', 'NAME', 'DETAIL_PAGE_URL', 'IBLOCK_SECTION_ID', 'DETAIL_PICTURE', 'PREVIEW_PICTURE']
    );

    $items      = [];
    $sectionIds = [];

    while ($ob = $rs->GetNextElement()) {
        $f = $ob->GetFields();
        $p = $ob->GetProperties();

        $frontId  = !empty($f['DETAIL_PICTURE']) ? $f['DETAIL_PICTURE'] : $f['PREVIEW_PICTURE'];
        $imgFront = $frontId ? \CFile::GetPath($frontId) : '';

        $imgHover = '';
        if (!empty($p['MORE_PHOTO']['VALUE'][0])) {
            $imgHover = \CFile::GetPath($p['MORE_PHOTO']['VALUE'][0]);
        }

        if ($f['IBLOCK_SECTION_ID']) $sectionIds[] = (int)$f['IBLOCK_SECTION_ID'];

        $items[] = [
            'ID'         => (int)$f['ID'],
            'NAME'       => $f['NAME'],
            'URL'        => $f['DETAIL_PAGE_URL'],
            'SECTION_ID' => (int)$f['IBLOCK_SECTION_ID'],
            'IMG_FRONT'  => $imgFront,
            'IMG_HOVER'  => $imgHover,
            'PRICE'      => $p['MINIMUM_PRICE']['VALUE'] ?? null,
        ];
    }

    // ── 3. Названия разделов ────────────────────────────
    $sections = [];
    $sectionIds = array_unique($sectionIds);
    if ($sectionIds) {
        $rsSec = \CIBlockSection::GetList(
            [],
            ['ID' => $sectionIds, 'IBLOCK_ID' => CATALOG_IBLOCK_ID],
            false,
            ['ID', 'NAME']
        );
        while ($s = $rsSec->Fetch()) {
            $sections[(int)$s['ID']] = ['NAME' => $s['NAME']];
        }
    }

    return $memory = ['ITEMS' => $items, 'SECTIONS' => $sections];
}

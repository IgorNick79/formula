<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader;

if (!defined('CATALOG_IBLOCK_ID')) define('CATALOG_IBLOCK_ID', 18);

// Возвращает для каждого товара ID доступных позиций с ценой для текущего покупателя.
// Кеш действует только в пределах запроса, включая повторные карточки в слайдерах.
function catalogBuyableUnits(array $ids): array
{
    static $cache = [];
    $keys = array_fill_keys($ids, []);
    $missing = array_keys(array_diff_key($keys, $cache));
    if ($missing) {
        Loader::includeModule('catalog');
        $basePrice = CIBlockPriceTools::GetCatalogPrices(CATALOG_IBLOCK_ID, ['BASE'])['BASE'] ?? [];
        $cache += $keys;
        if (!empty($basePrice['CAN_BUY'])) {
            $offers = CCatalogSKU::getOffersList($missing, CATALOG_IBLOCK_ID, [
                'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y',
            ], ['ID']) ?: [];
            $units = [];
            foreach ($missing as $id) {
                foreach (isset($offers[$id]) ? array_keys($offers[$id]) : [$id] as $unitId) {
                    $units[$unitId] = $id;
                }
            }

            $prices = \Bitrix\Catalog\PriceTable::getList([
                'select' => ['PRODUCT_ID'],
                'filter' => [
                    '@PRODUCT_ID' => array_keys($units),
                    '=CATALOG_GROUP_ID' => $basePrice['ID'],
                    '>PRICE' => 0,
                    '=PRODUCT.AVAILABLE' => 'Y',
                    '!=PRODUCT.TYPE' => \Bitrix\Catalog\ProductTable::TYPE_SKU,
                ],
            ]);
            while ($row = $prices->fetch()) {
                $unitId = (int)$row['PRODUCT_ID'];
                $cache[$units[$unitId]][$unitId] = true;
            }
        }
    }
    return array_intersect_key($cache, $keys);
}

if (!function_exists('catalogBadgeMap')) {
    function catalogBadgeMap(): array {
        return [
            65  => ['Хит',               'hit'],
            67  => ['Новинка',           'new'],
            68  => ['Акция',             'sale'],
            150 => ['Советуем',          'recommend'],
            151 => ['Экспресс-доставка', 'express'],
        ];
    }
}

if (!function_exists('catalogSizesOrder')) {
    function catalogSizesOrder(int $skuIblockId): array {
        static $cache = [];
        if (isset($cache[$skuIblockId])) return $cache[$skuIblockId];
        $order = [];
        if ($skuIblockId > 0) {
            $rs = CIBlockPropertyEnum::GetList(
                ['SORT' => 'ASC', 'ID' => 'ASC'],
                ['IBLOCK_ID' => $skuIblockId, 'CODE' => 'SIZES']
            );
            while ($e = $rs->Fetch()) $order[$e['VALUE']] = (int)$e['SORT'];
        }
        return $cache[$skuIblockId] = $order;
    }
}

if (!function_exists('catalogBatchPrices')) {
    function catalogBatchPrices(array $offerIds, array $priceCodes = []): array {
        if (!$offerIds) return [];
        Loader::includeModule('catalog');

        $priceGroupId = 0;
        if ($priceCodes) {
            $rs = \Bitrix\Catalog\GroupTable::getList([
                'filter' => ['=NAME' => $priceCodes],
                'select' => ['ID'], 'limit' => 1,
            ]);
            if ($g = $rs->fetch()) $priceGroupId = (int)$g['ID'];
        }

        $map = [];
        $rsP = \Bitrix\Catalog\PriceTable::getList([
            'filter' => ['=PRODUCT_ID' => array_values(array_unique($offerIds))],
            'select' => ['PRODUCT_ID', 'CATALOG_GROUP_ID', 'PRICE', 'CURRENCY'],
        ]);
        while ($p = $rsP->fetch()) {
            $oid = (int)$p['PRODUCT_ID'];
            if ($priceGroupId && (int)$p['CATALOG_GROUP_ID'] !== $priceGroupId) continue;
            if (isset($map[$oid])) continue;

            $price = (float)$p['PRICE'];
            $print = trim(str_replace(
                "\xC2\xA0", ' ',
                html_entity_decode(strip_tags(\CCurrencyLang::CurrencyFormat($price, $p['CURRENCY'], true)), ENT_QUOTES, 'UTF-8')
            ));
            $map[$oid] = [
                'price'     => $price,
                'print'     => $print,
                'price_old' => 0.0,
                'print_old' => '',
            ];
        }
        return $map;
    }
}

if (!function_exists('catalogNormalizeItems')) {
    function catalogNormalizeItems(array $items, array $arParams = []): array {
        if (!$items) return [];
        if (!empty($items[0]['_normalized'])) return $items;

        $priceCodes = (array)($arParams['PRICE_CODE'] ?? ['BASE']);

        $allOfferIds   = [];
        $allSectionIds = [];
        $skuIblockId   = 0;
        foreach ($items as $it) {
            if (!empty($it['OFFERS']) && is_array($it['OFFERS'])) {
                foreach ($it['OFFERS'] as $o) {
                    if (!empty($o['ID'])) $allOfferIds[] = (int)$o['ID'];
                    if (!$skuIblockId && !empty($o['IBLOCK_ID'])) $skuIblockId = (int)$o['IBLOCK_ID'];
                }
            }
            $sid = (int)($it['IBLOCK_SECTION_ID'] ?? $it['SECTION_ID'] ?? 0);
            if ($sid) $allSectionIds[] = $sid;
        }

        $offerPrices = catalogBatchPrices($allOfferIds, $priceCodes);
        $sizesOrder  = catalogSizesOrder($skuIblockId);

        $sectionsMap = [];
        if (function_exists('collections')) {
            $sectionsMap = collections()['BY_ID'];
        } elseif ($allSectionIds) {
            $rsSec = CIBlockSection::GetList(
                [], ['ID' => array_unique($allSectionIds), 'IBLOCK_ID' => $arParams['IBLOCK_ID'] ?? CATALOG_IBLOCK_ID],
                false, ['ID', 'NAME', 'CODE']
            );
            while ($s = $rsSec->Fetch()) {
                $url = SITE_DIR . 'catalog/';
                $nav = CIBlockSection::GetNavChain($arParams['IBLOCK_ID'] ?? CATALOG_IBLOCK_ID, $s['ID'], ['ID', 'CODE']);
                while ($n = $nav->Fetch()) if (strlen($n['CODE'])) $url .= $n['CODE'] . '/';
                $sectionsMap[(int)$s['ID']] = ['NAME' => $s['NAME'], 'URL' => $url];
            }
        }

        $badgeMap = catalogBadgeMap();
        $result   = [];
        foreach ($items as $it) {
            $n = catalogNormalizeItem($it, $offerPrices, $sectionsMap, $badgeMap, $sizesOrder);
            if ($n) $result[] = $n;
        }
        return $result;
    }
}

if (!function_exists('catalogNormalizeItem')) {
    function catalogNormalizeItem(array $it, array $offerPrices, array $sectionsMap, array $badgeMap, array $sizesOrder): ?array {
        if (empty($it['ID'])) return null;
        $id   = (int)$it['ID'];
        $name = (string)($it['NAME'] ?? '');
        if ($name === '') return null;

        $url       = (string)($it['DETAIL_PAGE_URL'] ?? $it['URL'] ?? '');
        $sectionId = (int)($it['IBLOCK_SECTION_ID'] ?? $it['SECTION_ID'] ?? 0);
        $section   = $sectionsMap[$sectionId] ?? null;

        /* Картинки */
        $imgFront = ''; $imgHover = '';
        if (isset($it['IMG_FRONT'])) {
            $imgFront = (string)$it['IMG_FRONT'];
            $imgHover = (string)($it['IMG_HOVER'] ?? '');
        } else {
            $imgFront = $it['PREVIEW_PICTURE']['SRC'] ?? ($it['DETAIL_PICTURE']['SRC'] ?? '');
            if (!empty($it['PROPERTIES']['MORE_PHOTO']['VALUE'][0])) {
                $imgHover = CFile::GetPath($it['PROPERTIES']['MORE_PHOTO']['VALUE'][0]);
            }
        }

        /* Цена */
        $priceText = ''; $priceNum = 0.0; $priceOld = '';
        if (isset($it['PRICE']) && !isset($it['MIN_PRICE'])) {
            $priceNum = (float)$it['PRICE'];
            if ($priceNum > 0) {
                $priceText = trim(str_replace("\xC2\xA0", ' ',
                    html_entity_decode(strip_tags(\CCurrencyLang::CurrencyFormat($priceNum, 'RUB', true)), ENT_QUOTES, 'UTF-8')));
            }
        } elseif (!empty($it['MIN_PRICE'])) {
            $m = $it['MIN_PRICE'];
            $priceNum  = (float)($m['DISCOUNT_VALUE'] ?? $m['VALUE'] ?? 0);
            $priceText = trim(str_replace("\xC2\xA0", ' ',
                html_entity_decode(strip_tags($m['PRINT_DISCOUNT_VALUE'] ?? $m['PRINT_VALUE'] ?? ''), ENT_QUOTES, 'UTF-8')));
            if (!empty($m['PRINT_VALUE']) && (float)($m['VALUE'] ?? 0) > $priceNum) {
                $priceOld = trim(str_replace("\xC2\xA0", ' ',
                    html_entity_decode(strip_tags($m['PRINT_VALUE']), ENT_QUOTES, 'UTF-8')));
            }
        }

        /* Бейджи */
        $badges = [];
        if (!empty($it['BADGES'])) {
            $badges = (array)$it['BADGES'];
        } else {
            foreach ((array)($it['PROPERTIES']['HIT']['VALUE_ENUM_ID'] ?? []) as $eid) {
                $eid = (int)$eid;
                if ($eid === 63) continue;
                if (isset($badgeMap[$eid])) $badges[] = $badgeMap[$eid];
            }
        }

        /* Размеры */
        $sizes = []; $firstOfferId = 0;
        if (!empty($it['OFFERS']) && is_array($it['OFFERS'])) {
            foreach ($it['OFFERS'] as $o) {
                $sizeVal = (string)($o['PROPERTIES']['SIZES']['VALUE'] ?? '');
                $offerId = (int)($o['ID'] ?? 0);
                if (!$offerId || $sizeVal === '') continue;
                if (isset($sizes[$sizeVal])) continue;

                $p = $offerPrices[$offerId] ?? null;
                $sizes[$sizeVal] = [
                    'id'        => $offerId,
                    'price'     => $p['print'] ?? '',
                    'price_old' => $p['print_old'] ?? '',
                    'price_num' => $p['price'] ?? 0.0,
                ];
            }
            if ($sizes && $sizesOrder) {
                uksort($sizes, static fn($a, $b) =>
                    ($sizesOrder[$a] ?? PHP_INT_MAX) <=> ($sizesOrder[$b] ?? PHP_INT_MAX));
            }
            if ($sizes) $firstOfferId = (int)reset($sizes)['id'];
        }

        return [
            'ID'           => $id,
            'NAME'         => $name,
            'URL'          => $url,
            'IMG_FRONT'    => $imgFront,
            'IMG_HOVER'    => $imgHover,
            'PRICE_TEXT'   => $priceText,
            'PRICE_NUM'    => $priceNum,
            'PRICE_OLD'    => $priceOld,
            'SECTION_ID'   => $sectionId,
            'SECTION_NAME' => $section['NAME'] ?? '',
            'SECTION_URL'  => $section['URL'] ?? '',
            'BADGES'       => $badges,
            'SIZES'        => $sizes,
            'BUY_ITEM_ID'  => $firstOfferId ?: $id,
            '_normalized'  => true,
        ];
    }
}

if (!function_exists('catalogLoadItemsByIds')) {
    /**
     * Загружает товары (с офферами) по массиву ID, сохраняя порядок.
     *
     * @param array $ids            ID товаров
     * @param int   $productIblockId ID инфоблока (0 = CATALOG_IBLOCK_ID)
     * @param array $priceCodes     Коды цен для простых товаров (по умолчанию ['BASE'])
     * @return array
     */
    function catalogLoadItemsByIds(array $ids, int $productIblockId = 0, array $priceCodes = ['BASE']): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) return [];

        if (!$productIblockId) {
            $productIblockId = defined('CATALOG_IBLOCK_ID') ? CATALOG_IBLOCK_ID : 0;
        }
        if (!$productIblockId) return [];

        Loader::includeModule('iblock');
        Loader::includeModule('catalog');

        $skuInfo       = \CCatalogSKU::GetInfoByProductIBlock($productIblockId);
        $offerIblockId = $skuInfo ? (int)$skuInfo['IBLOCK_ID'] : 0;

        /* ── 1. Товары ── */
        $rs = CIBlockElement::GetList(
            ['SORT' => 'ASC', 'ID' => 'ASC'],
            [
                'IBLOCK_ID'   => $productIblockId,
                'ACTIVE'      => 'Y',
                'ACTIVE_DATE' => 'Y',
                'ID'          => $ids,
            ],
            false, false,
            ['ID', 'IBLOCK_ID', 'NAME', 'CODE', 'IBLOCK_SECTION_ID',
             'PREVIEW_PICTURE', 'DETAIL_PICTURE', 'DETAIL_PAGE_URL']
        );

        $byId = [];
        while ($ob = $rs->GetNextElement()) {
            $f               = $ob->GetFields();
            $f['PROPERTIES'] = $ob->GetProperties();

            /* Картинка → массив с SRC (normalize ждёт массив) */
            if (!empty($f['PREVIEW_PICTURE'])) {
                $f['PREVIEW_PICTURE'] = [
                    'ID'  => $f['PREVIEW_PICTURE'],
                    'SRC' => CFile::GetPath($f['PREVIEW_PICTURE']),
                ];
            } elseif (!empty($f['DETAIL_PICTURE'])) {
                $f['DETAIL_PICTURE'] = [
                    'ID'  => $f['DETAIL_PICTURE'],
                    'SRC' => CFile::GetPath($f['DETAIL_PICTURE']),
                ];
            }

            /* URL карточки — GetFields() не заполняет, собираем по шаблону ИБ */
            if (empty($f['DETAIL_PAGE_URL'])) {
                static $tpl = null;
                if ($tpl === null) {
                    $ib  = CIBlock::GetArrayByID($productIblockId);
                    $tpl = str_replace('#SITE_DIR#', SITE_DIR, (string)($ib['DETAIL_PAGE_URL'] ?? ''));
                }
                $sectionCode = '';
                if (!empty($f['IBLOCK_SECTION_ID'])) {
                    $nav = CIBlockSection::GetNavChain(
                        $productIblockId, (int)$f['IBLOCK_SECTION_ID'], ['CODE']
                    );
                    while ($n = $nav->Fetch()) {
                        if (strlen($n['CODE'])) $sectionCode = $n['CODE'];
                    }
                }
                $f['DETAIL_PAGE_URL'] = $tpl !== ''
                    ? CComponentEngine::MakePathFromTemplate($tpl, [
                        'SECTION_ID'        => (int)($f['IBLOCK_SECTION_ID'] ?? 0),
                        'SECTION_CODE'      => $sectionCode,
                        'SECTION_CODE_PATH' => $sectionCode,
                        'ELEMENT_ID'        => (int)$f['ID'],
                        'ELEMENT_CODE'      => (string)($f['CODE'] ?? ''),
                    ])
                    : SITE_DIR . 'catalog/' . ($sectionCode ? $sectionCode . '/' : '') . $f['ID'] . '/';
            }

            /* ── 2. Офферы ── */
            $offers = [];
            if ($offerIblockId) {
                $rsO = CIBlockElement::GetList(
                    ['SORT' => 'ASC', 'ID' => 'ASC'],
                    [
                        'IBLOCK_ID'          => $offerIblockId,
                        'ACTIVE'             => 'Y',
                        'ACTIVE_DATE'        => 'Y',
                        'PROPERTY_CML2_LINK' => (int)$f['ID'],
                    ],
                    false, false,
                    ['ID', 'IBLOCK_ID', 'NAME', 'PREVIEW_PICTURE', 'DETAIL_PICTURE']
                );
                while ($obO = $rsO->GetNextElement()) {
                    $of               = $obO->GetFields();
                    $of['PROPERTIES'] = $obO->GetProperties();
                    $offers[]         = $of;
                }
            }
            $f['OFFERS'] = $offers;

            $byId[(int)$f['ID']] = $f;
        }

        /* ── 3. Порядок как пришёл ── */
        $out = [];
        foreach ($ids as $id) {
            if (isset($byId[$id])) $out[] = $byId[$id];
        }

        /* ── 4. Простые товары (без офферов): базовая цена в PRICE ── */
        $simpleIdx = [];
        foreach ($out as $i => $it) {
            if (empty($it['OFFERS'])) $simpleIdx[$i] = (int)$it['ID'];
        }
        if ($simpleIdx) {
            $priceMap = catalogBatchPrices(array_values($simpleIdx), $priceCodes);
            foreach ($simpleIdx as $i => $pid) {
                if (isset($priceMap[$pid])) {
                    $out[$i]['PRICE'] = $priceMap[$pid]['price'];
                }
            }
        }

        return $out;
    }
}

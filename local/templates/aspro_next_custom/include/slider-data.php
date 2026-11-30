<?
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
CModule::IncludeModule('iblock');

if (!defined('CATALOG_IBLOCK_ID')) {
    define('CATALOG_IBLOCK_ID', 18);
}

// ============================================================
// Карта бейджей: enum ID => [текст, css-класс]
// SHOWCASE (163) сюда НЕ входит — это фильтр, а не бейдж
// ============================================================
function getBadgeMap()
{
    return [
        65  => ['Хит',              'hit'],
        67  => ['Новинка',          'new'],
        68  => ['Акция',            'sale'],
        150 => ['Советуем',         'recommend'],
        151 => ['Экспресс-доставка','express'],
    ];
}

/**
 * Выборка товаров по значению HIT (enum ID)
 *
 * @param int $enumId   Значение свойства HIT (63=витрина, 65=хит, 67=новинка)
 * @param int $limit    Сколько товаров
 * @return array
 */
function getShowcaseItems($enumId, $limit = 10)
{
    // 1. Уникальные ID с группировкой (без дублей)
    $rs = CIBlockElement::GetList(
        ['SORT' => 'ASC', 'ID' => 'DESC'],
        [
            'IBLOCK_ID'    => CATALOG_IBLOCK_ID,
            'ACTIVE'       => 'Y',
            'ACTIVE_DATE'  => 'Y',
            'PROPERTY_HIT' => $enumId,
        ],
        ['ID'],                        // ← группировка только для ID
        ['nTopCount' => $limit],
        ['ID']                         // ← только ID в select
    );

    $ids = [];
    while ($ar = $rs->Fetch()) {
        $ids[] = (int)$ar['ID'];
    }
    if (!$ids) return ['ITEMS' => [], 'SECTIONS' => []];

    // 2. Полные данные по этим ID (без фильтра по HIT)
    $rs = CIBlockElement::GetList(
        ['SORT' => 'ASC'],
        [
            'ID'        => $ids,       // ← конкретные ID
            'IBLOCK_ID' => CATALOG_IBLOCK_ID,
        ],
        false,                         // ← без группировки, дублей не будет
        false,
        [
            'ID', 'NAME', 'DETAIL_PAGE_URL', 'IBLOCK_SECTION_ID',
            'DETAIL_PICTURE', 'PREVIEW_PICTURE',
        ]
    );

    $items = [];
    $sectionIds = [];

    while ($ob = $rs->GetNextElement()) {
        $arFields = $ob->GetFields();
        $arProps  = $ob->GetProperties();

        // --- Картинки ---
        $frontId = !empty($arFields['DETAIL_PICTURE'])
            ? $arFields['DETAIL_PICTURE']
            : $arFields['PREVIEW_PICTURE'];

        $imgFront = $frontId ? CFile::GetPath($frontId) : '';

        $imgHover = '';
        if (!empty($arProps['MORE_PHOTO']['VALUE'][0])) {
            $imgHover = CFile::GetPath($arProps['MORE_PHOTO']['VALUE'][0]);
        }

        if ($arFields['IBLOCK_SECTION_ID']) {
            $sectionIds[] = (int)$arFields['IBLOCK_SECTION_ID'];
        }

        // --- Бейджи ---
        $badges = [];
        $hitEnumIds = (array)$arProps['HIT']['VALUE_ENUM_ID'];
        $badgeMap = getBadgeMap();

        foreach ($hitEnumIds as $enumId_) {
            $enumId_ = (int)$enumId_;
            // 63 = SHOWCASE → пропускаем, это фильтр, а не бейдж
            if ($enumId_ === 63) continue;
            if (isset($badgeMap[$enumId_])) {
                $badges[] = $badgeMap[$enumId_];
            }
        }

        $items[] = [
            'ID'         => (int)$arFields['ID'],
            'NAME'       => $arFields['NAME'],
            'URL'        => $arFields['DETAIL_PAGE_URL'],
            'SECTION_ID' => (int)$arFields['IBLOCK_SECTION_ID'],
            'IMG_FRONT'  => $imgFront,
            'IMG_HOVER'  => $imgHover,
            'PRICE'      => $arProps['MINIMUM_PRICE']['VALUE'],
            'BADGES'     => $badges,
        ];
    }

    // --- Разделы одним запросом (для label «Коллекция») ---
    $sectionsMap = [];
    $sectionIds = array_unique($sectionIds);
    if ($sectionIds) {
        $rsSec = CIBlockSection::GetList(
            [],
            [
                'ID'        => $sectionIds,
                'IBLOCK_ID' => CATALOG_IBLOCK_ID,
            ],
            false,
            [
                'ID', 'NAME', 'CODE', 'IBLOCK_ID', 'IBLOCK_SECTION_ID',
                'LEFT_MARGIN', 'RIGHT_MARGIN', 'DEPTH_LEVEL',
                'SECTION_PAGE_URL'
            ]
        );
        while ($arSec = $rsSec->Fetch()) {
            $url = SITE_DIR . 'catalog/';
            $navChain = CIBlockSection::GetNavChain(
                CATALOG_IBLOCK_ID,
                $arSec['ID'],
                ['ID', 'CODE']
            );
            while ($nav = $navChain->Fetch()) {
                if (strlen($nav['CODE'])) {
                    $url .= $nav['CODE'] . '/';
                }
            }
            $sectionsMap[(int)$arSec['ID']] = [
                'NAME' => $arSec['NAME'],
                'URL'  => $url,
            ];
        }
    }

    return ['ITEMS' => $items, 'SECTIONS' => $sectionsMap];
}
?>
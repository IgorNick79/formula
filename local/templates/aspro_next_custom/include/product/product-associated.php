<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$arResult  = is_array($arParams['RESULT'] ?? null) ? $arParams['RESULT'] : [];
$currentId = (int)($arResult['ID'] ?? 0);
$limit     = 5;

if (!$currentId) return;

\Bitrix\Main\Loader::includeModule('iblock');
\Bitrix\Main\Loader::includeModule('catalog');

require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/catalog-data.php';
require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/catalog-render.php';

$IBLOCK_ID = 18;

if (!function_exists('getAsproAssociatedPrice')) {
    function getAsproAssociatedPrice(int $id): float
    {
        $opt = \CCatalogProduct::GetOptimalPrice($id, 1, [], 'N', [], SITE_ID);
        if (!empty($opt['RESULT_PRICE']['DISCOUNT_PRICE'])) return (float)$opt['RESULT_PRICE']['DISCOUNT_PRICE'];
        if (!empty($opt['DISCOUNT_PRICE'])) return (float)$opt['DISCOUNT_PRICE'];
        if (!empty($opt['PRICE'])) return (float)$opt['PRICE'];
        return 0.0;
    }
}

/* ── 1. ASSOCIATED ── */
$ids = [];
$assocProp = $arResult['PROPERTIES']['ASSOCIATED'] ?? null;
if ($assocProp && !empty($assocProp['VALUE'])) {
    $ids = array_filter(array_map('intval', (array)$assocProp['VALUE']));
    $ids = array_values(array_diff($ids, [$currentId]));
}
$ids = array_slice($ids, 0, $limit);

/* ── 2. Добор по FLOWER_TYPE / COLOR_REF2 + дельта цены ── */
$need = $limit - count($ids);

if ($need > 0) {
    $currentPrice = getAsproAssociatedPrice($currentId);

    $flowerVals = array_filter((array)($arResult['PROPERTIES']['FLOWER_TYPE']['VALUE'] ?? []));
    $colorVals  = array_filter((array)($arResult['PROPERTIES']['COLOR_REF2']['VALUE'] ?? []));

    if ($flowerVals || $colorVals) {
        $excluded = array_merge([$currentId], $ids);
        $baseFilter = [
            'IBLOCK_ID'   => $IBLOCK_ID,
            'ACTIVE'      => 'Y',
            'ACTIVE_DATE' => 'Y',
            '!ID'         => $excluded,
        ];

        $byFlower = $byColor = [];

        if ($flowerVals) {
            $f = $baseFilter;
            $f['PROPERTY_FLOWER_TYPE'] = $flowerVals;
            $rs = \CIBlockElement::GetList(['ID' => 'ASC'], $f, false, false, ['ID']);
            while ($el = $rs->Fetch()) $byFlower[] = (int)$el['ID'];
        }
        if ($colorVals) {
            $f = $baseFilter;
            $f['PROPERTY_COLOR_REF2'] = $colorVals;
            $rs = \CIBlockElement::GetList(['ID' => 'ASC'], $f, false, false, ['ID']);
            while ($el = $rs->Fetch()) $byColor[] = (int)$el['ID'];
        }

        $intersect = array_values(array_intersect($byFlower, $byColor));
        $union     = array_values(array_unique(array_merge($byFlower, $byColor)));

        $sortByDelta = static function (array $candidateIds) use ($currentPrice): array {
            if (!$candidateIds) return [];
            if ($currentPrice <= 0) return $candidateIds;
            $deltas = [];
            foreach ($candidateIds as $id) {
                $p = getAsproAssociatedPrice($id);
                $deltas[$id] = $p > 0 ? abs($p - $currentPrice) : PHP_INT_MAX;
            }
            asort($deltas);
            return array_keys($deltas);
        };

        foreach ($sortByDelta($intersect) as $id) {
            if ($need <= 0) break;
            $ids[] = $id;
            $need--;
        }
        if ($need > 0) {
            $remaining = array_values(array_diff($union, $ids));
            foreach ($sortByDelta($remaining) as $id) {
                if ($need <= 0) break;
                $ids[] = $id;
                $need--;
            }
        }
    }
}

/* ── 3. Пусто — return ── */
if (!$ids) return;

/* ── 4. Загрузка, нормализация, рендер ── */
if (!function_exists('catalogLoadItemsByIds')) return;

$rawItems = catalogLoadItemsByIds($ids, $IBLOCK_ID, ['BASE']);
if (!$rawItems) return;

$items = catalogNormalizeItems($rawItems, ['PRICE_CODE' => ['BASE']]);
if (!$items) return;
?>

<section class="section-catalog">
    <div class="wrap">
        <div class="head-title heading l">Вам подойдет</div>
        <?renderCatalogItems($items, ['COLS' => 5]);?>
    </div>
</section>
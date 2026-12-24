<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$arResult  = is_array($arParams['RESULT'] ?? null) ? $arParams['RESULT'] : [];
$currentId = (int)($arResult['ID'] ?? 0);
$limit     = 5;

if (!$currentId) return;

\Bitrix\Main\Loader::includeModule('iblock');
\Bitrix\Main\Loader::includeModule('catalog');

require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/catalog-data.php';
require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/catalog-render.php';

$IBLOCK_ID = CATALOG_IBLOCK_ID;

if (!function_exists('getAsproAssociatedPrice')) {
    function getAsproAssociatedPrice(int $id): float
    {
        $opt = \CCatalogProduct::GetOptimalPrice($id, 1, [], 'N', [], SITE_ID);
        if (!empty($opt['RESULT_PRICE']['DISCOUNT_PRICE'])) return (float)$opt['RESULT_PRICE']['DISCOUNT_PRICE'];
        if (!empty($opt['DISCOUNT_PRICE'])) return (float)$opt['DISCOUNT_PRICE'];
        if (!empty($opt['PRICE'])) return (float)($opt['PRICE']['PRICE'] ?? $opt['PRICE']);
        return 0.0;
    }
}

// Порядок внутри каждой группы сохраняем: ручной выбор, цветок + цвет, одно совпадение.
$manual = array_values(array_unique(array_filter(
    array_map('intval', (array)($arResult['PROPERTIES']['ASSOCIATED']['VALUE'] ?? [])),
    static fn($id) => $id > 0 && $id !== $currentId
)));
$active = ['ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y'];
$filter = $active + ['IBLOCK_ID' => $IBLOCK_ID, 'CHECK_PERMISSIONS' => 'Y'];
$findIds = static function (array $where) use ($filter): array {
    $rows = CIBlockElement::GetList(['ID' => 'ASC'], $filter + $where, false, false, ['ID']);
    $ids = [];
    while ($row = $rows->Fetch()) $ids[(int)$row['ID']] = true;
    return array_keys($ids);
};

$available = $onOrder = [];
$currentPrice = null;
$collect = static function (array $ids, bool $automatic) use (
    &$available, &$onOrder, &$currentPrice, $currentId, $limit
): void {
    if (!$ids || count($available) >= $limit) return;

    $buyable = catalogBuyableUnits($ids);
    if ($automatic) {
        // Если запасных позиций уже достаточно, цены недоступных товаров не нужны.
        if (count($available) + count($onOrder) + count(array_filter($buyable)) >= $limit) {
            $ids = array_filter($ids, static fn($id) => !empty($buyable[$id]));
        }
        if (!$ids) return;
        $currentPrice ??= getAsproAssociatedPrice($currentId);
        if ($currentPrice > 0) {
            $deltas = [];
            foreach ($ids as $id) {
                $price = getAsproAssociatedPrice($id);
                $deltas[$id] = $price > 0 ? abs($price - $currentPrice) : PHP_INT_MAX;
            }
            asort($deltas);
            $ids = array_keys($deltas);
        }
    }
    foreach ($ids as $id) {
        if (!empty($buyable[$id])) {
            $available[$id] = true;
            if (count($available) === $limit) break;
        } elseif (count($onOrder) < $limit) {
            $onOrder[$id] = true;
        }
    }
};

if ($manual) $collect(array_intersect($manual, $findIds(['ID' => $manual])), false);
if (count($available) < $limit) {
    $exclude = ['!ID' => array_merge([$currentId], $manual)];
    $flowers = array_filter((array)($arResult['PROPERTIES']['FLOWER_TYPE']['VALUE'] ?? []));
    $colors = array_filter((array)($arResult['PROPERTIES']['COLOR_REF2']['VALUE'] ?? []));
    $byFlower = $flowers ? $findIds($exclude + ['PROPERTY_FLOWER_TYPE' => $flowers]) : [];
    $byColor = $colors ? $findIds($exclude + ['PROPERTY_COLOR_REF2' => $colors]) : [];
    $both = array_intersect($byFlower, $byColor);
    $collect($both, true);
    $collect(array_diff(array_unique(array_merge($byFlower, $byColor)), $both), true);
}

$ids = array_slice(array_keys($available + $onOrder), 0, $limit);
if (!$ids) return;
$rawItems = catalogLoadItemsByIds($ids, $IBLOCK_ID, ['BASE']);
$items = catalogNormalizeItems($rawItems, ['PRICE_CODE' => ['BASE']]);
if (!$items) return;
?>

<section class="section-catalog">
    <div class="wrap">
        <div class="head-title heading l">Вам подойдет</div>
        <?renderCatalogItems($items, ['COLS' => 5]);?>
    </div>
</section>

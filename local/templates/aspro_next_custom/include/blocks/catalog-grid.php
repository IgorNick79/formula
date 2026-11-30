<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();?>

<?
if (!function_exists('catalogNormalizeItems')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/catalog-data.php';
}
if (!function_exists('renderCatalogItems')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/catalog-render.php';
}

$items = $arParams['ITEMS'] ?? [];
if (!$items) return;

$items = catalogNormalizeItems($items, $arParams);

renderCatalogItems($items, [
    'COLS'         => (int)($arParams['COLS'] ?? 3),
    'SHOW_SIZES'   => (bool)($arParams['SHOW_SIZES']   ?? true),
    'SHOW_BADGES'  => (bool)($arParams['SHOW_BADGES']  ?? true),
    'SHOW_FAV'     => (bool)($arParams['SHOW_FAV']     ?? true),
    'SHOW_PRICE'   => (bool)($arParams['SHOW_PRICE']   ?? true),
    'SHOW_SECTION' => (bool)($arParams['SHOW_SECTION'] ?? true),
    'WRAPPER'      => (bool)($arParams['WRAPPER']      ?? true),
    'CLASS'        => (string)($arParams['CLASS'] ?? ''),
]);
?>
<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

if (!\Bitrix\Main\Loader::includeModule('iblock') || !\Bitrix\Main\Loader::includeModule('catalog')) return;
require_once dirname(__DIR__) . '/catalog-data.php';

$featuredNames = ['Ягодный зефир', 'Чувства', 'Вальс цветов', 'Малиновый каприз', 'Объятия утра'];
$nameFilter = ['LOGIC' => 'OR'];
foreach ($featuredNames as $name) {
    $nameFilter[] = ['%NAME' => $name];
}
$result = CIBlockElement::GetList(['SORT' => 'ASC', 'ID' => 'ASC'], [
    'IBLOCK_ID' => CATALOG_IBLOCK_ID,
    'ACTIVE' => 'Y',
    'ACTIVE_DATE' => 'Y',
    'CHECK_PERMISSIONS' => 'Y',
    'CATALOG_AVAILABLE' => 'Y',
    $nameFilter,
], false, false, ['ID', 'NAME']);

$matches = [];
while ($product = $result->Fetch()) {
    foreach ($featuredNames as $index => $name) {
        if (!isset($matches[$index]) && mb_stripos($product['NAME'], $name) !== false) {
            $matches[$index] = (int)$product['ID'];
        }
    }
}
ksort($matches);
$businessItems = catalogLoadItemsByIds($matches);
if (!$businessItems) return;
?>
<section class="business-examples wrap">
    <div class="flex space-between">
        <h2 class="heading l">Примеры и цены</h2>
        <a class="ui l link-slide underline" href="<?=SITE_DIR?>catalog/all/">весь каталог</a>
    </div>
    <?php $APPLICATION->IncludeFile(
        SITE_TEMPLATE_PATH . '/include/blocks/catalog-grid.php',
        ['ITEMS' => $businessItems, 'COLS' => 5, 'CLASS' => 'business-track', 'SHOW_SIZES' => false],
        ['MODE' => 'php', 'NAME' => 'Примеры и цены']
    ); ?>
</section>

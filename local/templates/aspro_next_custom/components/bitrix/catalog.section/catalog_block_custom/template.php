<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?$this->setFrameMode(true);?>

<?
require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/catalog-data.php';
require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/catalog-render.php';

if (!defined('CATALOG_IBLOCK_ID')) define('CATALOG_IBLOCK_ID', $arParams['IBLOCK_ID']);

if (($arParams['FORMULA_SEARCH_LAYOUT'] ?? '') === 'Y') {
    $navigation = $arResult['NAV_RESULT'] ?? null;
    $count = is_object($navigation) ? (int)$navigation->NavRecordCount : count($arResult['ITEMS']);
    $limited = !empty($arParams['FORMULA_SEARCH_SOURCE_LIMIT']);
    $lastDigit = $count % 10;
    $lastTwoDigits = $count % 100;
    $unit = 'букетов';
    if (!$limited && ($lastTwoDigits < 11 || $lastTwoDigits > 14)) {
        $unit = $lastDigit === 1 ? 'букет' : ($lastDigit >= 2 && $lastDigit <= 4 ? 'букета' : $unit);
    }
    $this->SetViewTarget('formula_search_total');
    ?>
    <p class="catalog-search-page__count label" data-search-total="<?= $count ?>"><?= $limited ? 'Не менее ' : '' ?><?= number_format($count, 0, ',', ' ') ?> <?= $unit ?></p>
    <?
    $this->EndViewTarget();
}

if (count($arResult['ITEMS'])):
    $items = catalogNormalizeItems($arResult['ITEMS'], $arParams);
    renderCatalogItems($items, ['COLS' => 4]);

    if ($arParams['DISPLAY_BOTTOM_PAGER'] == 'Y' && !empty($arResult['NAV_STRING'])):?>
    <?=$arResult['NAV_STRING']?>
    <?endif;
else:?>
    <div class="no_goods"><?if (($arParams['FORMULA_ALL_CATALOG'] ?? '') === 'Y'):?><?$APPLICATION->IncludeFile(SITE_DIR . 'include/section_no_products_filter.php');?><?else:?>...<?endif;?></div>
<?endif?>

<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

if (($_POST['INPUT_ID'] ?? '') !== $arParams['INPUT_ID'] || ($_POST['ajax_call'] ?? '') !== 'y') {
    return;
}

if (($_POST['search_lay_mode'] ?? '') === 'popular' && CModule::IncludeModule('iblock')) {
    $arResult['CATEGORIES'] = [];
    $products = CIBlockElement::GetList(
        ['SHOW_COUNTER' => 'DESC', 'ID' => 'ASC'],
        ['IBLOCK_ID' => 18, 'IBLOCK_LID' => SITE_ID, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y', 'CHECK_PERMISSIONS' => 'Y', 'CATALOG_AVAILABLE' => 'Y'],
        false,
        ['nTopCount' => 6],
        ['ID', 'IBLOCK_ID', 'IBLOCK_SECTION_ID', 'NAME', 'DETAIL_PAGE_URL']
    );
    while ($product = $products->GetNext(false, false)) {
        $arResult['CATEGORIES'][0]['ITEMS'][] = [
            'ITEM_ID' => $product['ID'],
            'MODULE_ID' => 'iblock',
            'PARAM2' => $product['IBLOCK_ID'],
            'NAME' => $product['NAME'],
            'URL' => $product['DETAIL_PAGE_URL'],
        ];
    }
}

require __DIR__ . '/../corp/result_modifier.php';


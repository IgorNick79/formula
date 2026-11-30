<?
    if(!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

    $arFilter = Array(
        "IBLOCK_ID" => $arParams['IBLOCK_ID'],
        "IBLOCK_TYPE" => $arParams['IBLOCK_TYPE'],
        "!PROPERTY_BASKET_OTHER_ITEM" => false,
        "ACTIVE_DATE" => "Y",
        "ACTIVE" => "Y"
    );
    $arSelect = Array("*", "PROPERTY_*");

    $res = CIBlockElement::GetList(Array("SORT" => "ASC"), $arFilter, false, Array("nPageSize" => 10), $arSelect);
    while($ob = $res->GetNextElement()) {
        $arFields = $ob->GetFields();
        $arProps  = $ob->GetProperties();
        $arFields['PROPERTIES'] = $arProps;
        $arResult['BASKET_OTHER'][] = $arFields;
    }
?>
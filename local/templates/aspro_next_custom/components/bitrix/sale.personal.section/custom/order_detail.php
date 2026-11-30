<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$accountNumber = (string)($arResult['VARIABLES']['ID'] ?? '');
$order = $USER->IsAuthorized() && \Bitrix\Main\Loader::includeModule('sale')
    ? \Bitrix\Sale\Order::getList([
        'filter' => ['=USER_ID' => (int)$USER->GetID(), '=ACCOUNT_NUMBER' => $accountNumber],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch()
    : false;
$url = $arResult['PATH_TO_ORDERS'];
if ($order) {
    $url .= '?order=' . (int)$order['ID'] . '#order-active';
}
LocalRedirect($url);

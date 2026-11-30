<?php

const FORMULA_CHECKOUT_BONUS_AMOUNT = 1000;
const FORMULA_CHECKOUT_BONUS_PREVIEW_ENABLED = false;

// The fixed discount is a checkout preview. Logictim receives zero on every order path.
AddEventHandler('sale', 'OnSaleComponentOrderCreated', static function ($order, $userResult, $request, $params): void {
    if (($params['ACTION_VARIABLE'] ?? '') !== 'soa-action'
        || ($params['PATH_TO_BASKET'] ?? '') !== SITE_DIR . 'basket/') {
        return;
    }

    foreach ($order->getPropertyCollection() as $property) {
        if ($property->getField('CODE') === 'LOGICTIM_PAYMENT_BONUS') {
            $property->setValue(0);
        }
    }
}, 10);

AddEventHandler('sale', 'OnSaleComponentOrderResultPrepared', static function (
    $order, &$userResult, $request, &$params, &$result
): void {
    if (($params['ACTION_VARIABLE'] ?? '') !== 'soa-action'
        || ($params['PATH_TO_BASKET'] ?? '') !== SITE_DIR . 'basket/'
        || !isset($result['JS_DATA']['TOTAL'], $result['ORDER_TOTAL_PRICE'])) {
        return;
    }

    $total = &$result['JS_DATA']['TOTAL'];
    $before = (float)$result['ORDER_TOTAL_PRICE'];
    $currency = $order->getCurrency();
    $user = $GLOBALS['USER'];
    $available = FORMULA_CHECKOUT_BONUS_PREVIEW_ENABLED
        && $currency === 'RUB' && $before >= FORMULA_CHECKOUT_BONUS_AMOUNT
        && $user->IsAuthorized() && (int)$user->GetID() === (int)$order->getUserId()
        && \Bitrix\Main\Loader::includeModule('logictim.balls')
        && \Logictim\Balls\Helpers::UserBallance($order->getUserId()) >= FORMULA_CHECKOUT_BONUS_AMOUNT;
    $preview = $available && $request->isPost() && $request->getPost('formulaBonusPreview') === 'Y'
        && in_array($request->get('soa-action'), ['refreshOrderAjax', 'enterCoupon', 'removeCoupon'], true)
        && check_bitrix_sessid();
    $amount = $preview ? FORMULA_CHECKOUT_BONUS_AMOUNT : 0;

    $bonus = &$result['JS_DATA']['LOGICTIM_BONUS'];
    $bonus['FORMULA_FIXED_BONUS_AVAILABLE'] = $available;
    $bonus['PAY_BONUS'] = $amount;
    $bonus['PAY_BONUS_FORMATED'] = SaleFormatCurrency($amount, $currency);
    $total['ORDER_TOTAL_PRICE'] = $before - $amount;
    $total['ORDER_TOTAL_PRICE_FORMATED'] = SaleFormatCurrency($before - $amount, $currency);
}, 1000);

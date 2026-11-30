<?php

const FORMULA_CHECKOUT_BONUS_AMOUNT = 1000;

// Only calculation actions may carry a positive bonus property. The save path always receives zero.
AddEventHandler('sale', 'OnSaleComponentOrderCreated', static function ($order, $userResult, $request, $params) {
    if (($params['ACTION_VARIABLE'] ?? '') !== 'soa-action'
        || ($params['PATH_TO_BASKET'] ?? '') !== SITE_DIR . 'basket/') {
        return;
    }

    $action = $request->get('soa-action');
    $preview = in_array($action, ['refreshOrderAjax', 'enterCoupon', 'removeCoupon'], true)
        && $request->isPost() && $request->getPost('formulaBonusPreview') === 'Y'
        && check_bitrix_sessid() && $GLOBALS['USER']->IsAuthorized()
        && \Bitrix\Main\Loader::includeModule('logictim.balls');

    $amount = $preview && \Logictim\Balls\Helpers::UserBallance($order->getUserId()) >= FORMULA_CHECKOUT_BONUS_AMOUNT
        ? FORMULA_CHECKOUT_BONUS_AMOUNT : 0;
    foreach ($order->getPropertyCollection() as $property) {
        if ($property->getField('CODE') === 'LOGICTIM_PAYMENT_BONUS') {
            $property->setValue($amount);
        }
    }
}, 10);

// A change in eligibility must never show a partial deduction as a fixed bonus.
AddEventHandler('sale', 'OnSaleComponentOrderResultPrepared', static function (
    $order, &$userResult, $request, &$params, &$result
): void {
    if (($params['ACTION_VARIABLE'] ?? '') !== 'soa-action'
        || ($params['PATH_TO_BASKET'] ?? '') !== SITE_DIR . 'basket/'
        || $request->getPost('formulaBonusPreview') !== 'Y'
        || !isset($result['JS_DATA']['LOGICTIM_BONUS'], $result['JS_DATA']['TOTAL'])) {
        return;
    }

    $bonus = &$result['JS_DATA']['LOGICTIM_BONUS'];
    $total = &$result['JS_DATA']['TOTAL'];
    $expected = FORMULA_CHECKOUT_BONUS_AMOUNT;
    $before = (float)$result['ORDER_TOTAL_PRICE'];
    if ((float)($bonus['PAY_BONUS'] ?? 0) === (float)$expected
        && abs($before - (float)$total['ORDER_TOTAL_PRICE'] - $expected) < 0.005) {
        return;
    }

    $total['ORDER_TOTAL_PRICE'] = $before;
    $total['ORDER_TOTAL_PRICE_FORMATED'] = SaleFormatCurrency($before, $order->getCurrency());
    $bonus['PAY_BONUS'] = 0;
    $bonus['FORMULA_FIXED_BONUS_REJECTED'] = true;
}, 1000);

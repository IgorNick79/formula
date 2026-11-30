<?php

// Бонусный блок скрыт до согласования с клиентом.
// Чтобы вернуть блок и предпросмотр в checkout, поменяйте false на true в этой строке.
// Фактическое списание подключается отдельно после проверки сохранения заказа и списания в Logictim.
const FORMULA_CHECKOUT_BONUS_PREVIEW_ENABLED = false;

function formulaCheckoutIsBonusPreview($order, $request): bool
{
    $user = $GLOBALS['USER'];

    // Bitrix replaces the request values with the nested order data during refresh.
    return FORMULA_CHECKOUT_BONUS_PREVIEW_ENABLED
        && $request->isPost()
        && $request->getPost('via_ajax') === 'Y'
        && $request->getPost('formulaBonusPreview') === 'Y'
        && in_array($request->getPost('soa-action'), ['refreshOrderAjax', 'enterCoupon', 'removeCoupon'], true)
        && $request->getPost('sessid') === bitrix_sessid()
        && $order->getCurrency() === 'RUB'
        && $user->IsAuthorized() && (int)$user->GetID() === (int)$order->getUserId();
}

// Logictim reads the order property when it prepares the quote. Keep it zero on every save path.
AddEventHandler('sale', 'OnSaleComponentOrderCreated', static function ($order, $userResult, $request, $params): void {
    if (($params['ACTION_VARIABLE'] ?? '') !== 'soa-action'
        || ($params['PATH_TO_BASKET'] ?? '') !== SITE_DIR . 'basket/') {
        return;
    }

    $preview = formulaCheckoutIsBonusPreview($order, $request);
    $postedOrder = $preview ? $request->getPost('order') : [];
    foreach ($order->getPropertyCollection() as $property) {
        if ($property->getField('CODE') === 'LOGICTIM_PAYMENT_BONUS') {
            $value = $postedOrder['ORDER_PROP_' . $property->getField('ORDER_PROPS_ID')] ?? 0;
            $property->setValue(is_numeric($value) && is_finite((float)$value) && (float)$value > 0 ? (float)$value : 0);
        }
    }
}, 10);

AddEventHandler('sale', 'OnSaleComponentOrderResultPrepared', static function (
    $order, &$userResult, $request, &$params, &$result
): void {
    if (($params['ACTION_VARIABLE'] ?? '') !== 'soa-action'
        || ($params['PATH_TO_BASKET'] ?? '') !== SITE_DIR . 'basket/'
        || !isset($result['JS_DATA']['TOTAL'], $result['JS_DATA']['LOGICTIM_BONUS'], $result['ORDER_TOTAL_PRICE'])) {
        return;
    }

    $total = &$result['JS_DATA']['TOTAL'];
    $bonus = &$result['JS_DATA']['LOGICTIM_BONUS'];
    $before = (float)$result['ORDER_TOTAL_PRICE'];
    $currency = $order->getCurrency();
    $user = $GLOBALS['USER'];
    $bonus['FORMULA_BONUS_PREVIEW_AVAILABLE'] = FORMULA_CHECKOUT_BONUS_PREVIEW_ENABLED
        && $currency === 'RUB' && $before > 0
        && $user->IsAuthorized() && (int)$user->GetID() === (int)$order->getUserId()
        && (int)($bonus['ORDER_PROP_PAYMENT_BONUS_ID'] ?? 0) > 0
        && (float)($bonus['MAX_BONUS'] ?? 0) > 0;

    $confirmed = (float)($bonus['PAY_BONUS'] ?? 0);
    $amount = $bonus['FORMULA_BONUS_PREVIEW_AVAILABLE'] && formulaCheckoutIsBonusPreview($order, $request)
        && $confirmed > 0 && $confirmed <= $before ? $confirmed : 0;
    $bonus['PAY_BONUS'] = $amount;
    $bonus['PAY_BONUS_FORMATED'] = SaleFormatCurrency($amount, $currency);
    // Start from the Bitrix order amount, since Logictim can already reduce the JS total.
    $total['ORDER_TOTAL_PRICE'] = $before - $amount;
    $total['ORDER_TOTAL_PRICE_FORMATED'] = SaleFormatCurrency($before - $amount, $currency);
}, 1000);

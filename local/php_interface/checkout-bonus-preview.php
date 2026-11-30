<?php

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

    foreach ($order->getPropertyCollection() as $property) {
        if ($property->getField('CODE') === 'LOGICTIM_PAYMENT_BONUS') {
            $property->setValue($preview ? (float)\Logictim\Balls\Helpers::UserBallance($order->getUserId()) : 0);
        }
    }
}, 10);

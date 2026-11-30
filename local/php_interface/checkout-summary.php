<?php

AddEventHandler('sale', 'OnSaleComponentOrderResultPrepared', static function (
    $order, &$userResult, $request, &$params, &$result
): void {
    if (($params['ACTION_VARIABLE'] ?? '') !== 'soa-action'
        || ($params['PATH_TO_BASKET'] ?? '') !== SITE_DIR . 'basket/'
        || empty($result['JS_DATA']['TOTAL'])) {
        return;
    }

    $total = &$result['JS_DATA']['TOTAL'];
    $discount = (float)$total['DISCOUNT_PRICE'];
    $beforeDiscounts = (float)$total['ORDER_TOTAL_PRICE'] + $discount;
    $total['FORMULA_ORIGINAL_TOTAL'] = $beforeDiscounts;
    $total['FORMULA_ORIGINAL_TOTAL_FORMATED'] = SaleFormatCurrency($beforeDiscounts, $order->getCurrency());

    $appliedCoupons = array_filter($result['JS_DATA']['COUPON_LIST'] ?? [], static function (array $coupon): bool {
        return ($coupon['JS_STATUS'] ?? '') === 'APPLIED';
    });
    if (!$appliedCoupons || $discount <= 0) {
        return;
    }

    // The aggregate can be attributed to coupons only when all applied rules require a coupon.
    $rules = $order->getDiscount()->getApplyResult()['DISCOUNT_LIST'] ?? [];
    $applied = array_filter($rules, static fn (array $rule): bool => ($rule['APPLY'] ?? '') === 'Y');
    if ($applied && !array_filter($applied, static fn (array $rule): bool => ($rule['USE_COUPONS'] ?? '') !== 'Y')) {
        $total['FORMULA_COUPON_DISCOUNT_FORMATED'] = $total['DISCOUNT_PRICE_FORMATED'];
    }
}, 20);

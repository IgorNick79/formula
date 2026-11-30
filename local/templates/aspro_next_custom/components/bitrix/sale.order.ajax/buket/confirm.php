<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Sale;

global $USER;
$order = null;
if (!empty($arResult['ORDER']['ID'])) {
    // Bitrix sets ORDER only after validating ownership or the guest session.
    $candidate = Sale\Order::load((int)$arResult['ORDER']['ID']);
    if ($candidate && $candidate->getSiteId() === SITE_ID
        && (!$USER->IsAuthorized() || (int)$candidate->getUserId() === (int)$USER->GetID())) {
        $order = $candidate;
    }
}

if ($arParams['SET_TITLE'] === 'Y') {
    $APPLICATION->SetTitle($order ? 'Ваш заказ принят' : 'Статус заказа');
}
if (!$order) {
    $resultMessage = 'Не удалось открыть заказ. Проверьте его в личном кабинете или свяжитесь с нами.';
    require __DIR__ . '/result-error.php';
    return;
}

$escape = static fn($value) => htmlspecialcharsbx((string)$value);
$props = $order->getPropertyCollection();
$read = static function ($property): string {
    if (!$property) return '';
    $value = $property->getValue();
    if (!is_scalar($value)) return '';
    foreach (($property->getProperty()['OPTIONS'] ?? []) as $key => $option) {
        if ((string)$key === (string)$value && is_scalar($option)) return (string)$option;
    }
    return trim((string)$value);
};
$date = $read($props->getItemByOrderPropertyId(10));
$time = $read($props->getItemByOrderPropertyId(15)) ?: $read($props->getItemByOrderPropertyId(23));
$deliveryNames = [];
foreach ($order->getShipmentCollection() as $shipment) {
    if (!$shipment->isSystem() && $shipment->getDeliveryName() !== '') $deliveryNames[] = $shipment->getDeliveryName();
}
$details = [
    'Номер заказа' => '№ ' . $order->getField('ACCOUNT_NUMBER'),
    $date ? 'Дата доставки: ' . $date : 'Доставка' => implode(', ', array_filter([
        ctype_digit($time) ? '' : $time,
        'доставка — ' . strip_tags(SaleFormatCurrency($order->getDeliveryPrice(), $order->getCurrency())),
    ])),
    'Способ доставки' => implode(', ', array_unique($deliveryNames)),
    'Адрес доставки' => $read($props->getAddress()) ?: $read($props->getItemByOrderPropertyId(7)),
    'Контактный телефон' => $read($props->getPhone()) ?: $read($props->getItemByOrderPropertyId(3)),
    'Статус заказа' => Sale\OrderStatus::getAllStatusesNames(LANGUAGE_ID)[$order->getField('STATUS_ID')] ?? '',
];

$basketItems = [];
foreach ($order->getBasket() as $item) {
    $productId = (int)$item->getProductId();
    if ($productId > 0) $basketItems[$productId] = $item->getField('NAME');
}
$images = [];
if ($basketItems && \Bitrix\Main\Loader::includeModule('iblock')) {
    $elements = CIBlockElement::GetList([], ['ID' => array_keys($basketItems)], false, false,
        ['ID', 'DETAIL_PICTURE', 'PREVIEW_PICTURE']);
    while ($element = $elements->Fetch()) {
        $picture = (int)($element['DETAIL_PICTURE'] ?: $element['PREVIEW_PICTURE']);
        if ($picture && ($path = CFile::GetPath($picture))) $images[(int)$element['ID']] = $path;
    }
}
$isMember = $USER->IsAuthorized() && ($arParams['NO_PERSONAL'] ?? '') !== 'Y';
$paymentFailed = false;
$paymentRows = [];
foreach ($arResult['PAYMENT'] ?? [] as $payment) {
    if ($payment['PAID'] === 'Y') continue;
    $system = $arResult['PAY_SYSTEM_LIST_BY_PAYMENT_ID'][$payment['ID']] ?? [];
    $failed = !$system || !empty($system['ERROR']);
    $paymentFailed = $paymentFailed || $failed;
    $payUrl = $arParams['PATH_TO_PAYMENT'] . '?ORDER_ID='
        . rawurlencode(rawurlencode($arResult['ORDER']['ACCOUNT_NUMBER']))
        . '&PAYMENT_ID=' . rawurlencode($payment['ACCOUNT_NUMBER']);
    $paymentRows[] = [$payment, $system, $failed, $payUrl];
}
?>
<section class="order-result container" data-order-result="<?= $paymentFailed ? 'payment-error' : ($isMember ? 'member' : 'guest') ?>">
    <a class="order-result__back ui m beige" href="<?= SITE_DIR ?>order/">‹ Оформление заказа</a>
    <h1 class="display page"><?= $paymentFailed ? 'Что-то пошло не так' : 'Спасибо!<br>Ваш заказ принят' ?></h1>
    <?php if ($paymentFailed): ?>
        <p class="body m">Заказ № <?= $escape($order->getField('ACCOUNT_NUMBER')) ?> создан. Не удалось открыть оплату. Попробуйте ещё раз или свяжитесь с нами.</p>
    <?php elseif ($images): ?>
        <div class="order-result__images">
            <?php foreach ($basketItems as $id => $name): ?>
                <?php if (isset($images[$id])): ?>
                    <img class="round-clip" src="<?= $escape($images[$id]) ?>" alt="<?= $escape($name) ?>">
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="order-result__body">
        <?php if (!$paymentFailed): ?>
            <dl class="order-result__details">
                <?php foreach ($details as $label => $value): ?>
                    <?php if ($value !== ''): ?>
                        <div><dt class="heading m beige"><?= $escape($label) ?></dt><dd class="body m"><?= $escape($value) ?></dd></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </dl>
        <?php endif; ?>
        <?php foreach ($paymentRows as [$payment, $system, $failed, $payUrl]): ?>
            <?php if ($failed || (($system['NEW_WINDOW'] ?? '') === 'Y' && ($system['IS_CASH'] ?? '') !== 'Y')): ?>
                <p><a class="button beige" href="<?= $escape($payUrl) ?>"<?= ($system['NEW_WINDOW'] ?? '') === 'Y' ? ' target="_blank" rel="noopener"' : '' ?>><?= $failed ? 'Оплатить ещё раз' : 'Перейти к оплате' ?></a></p>
            <?php endif; ?>
            <?php if (!$failed): ?>
                <?= $system['BUFFERED_OUTPUT'] ?? '' ?>
                <?php if (!empty($system['IS_AFFORD_PDF']) && CSalePdf::isPdfAvailable()): ?>
                    <p><a class="und ui m" href="<?= $escape($payUrl . '&pdf=1&DOWNLOAD=Y') ?>">Скачать счёт</a></p>
                <?php endif; ?>
            <?php endif; ?>
        <?php endforeach; ?>
        <nav class="order-result__links ui m" aria-label="Продолжить покупки">
            <a href="<?= SITE_DIR ?>catalog/all/" class="und">Вернуться в каталог</a>
            <a href="<?= SITE_DIR ?>contacts/#feedback-contact" class="und">Написать менеджеру</a>
            <?php if ($isMember): ?><a href="<?= $escape($arParams['PATH_TO_PERSONAL']) ?>" class="und">Личный кабинет</a><?php endif; ?>
        </nav>
        <?php if (!$USER->IsAuthorized() && ($arParams['NO_PERSONAL'] ?? '') !== 'Y' && !$paymentFailed): ?>
            <div class="order-result__card">
                <svg class="icon" aria-hidden="true"><use href="#icon-flower"></use></svg>
                <p class="heading s">Личный кабинет</p>
                <p class="body s">Зарегистрируйтесь, чтобы пользоваться личным кабинетом.</p>
                <a href="<?= SITE_DIR ?>auth/registration/" data-auth-open="registration" class="button beige">Завершить регистрацию</a>
            </div>
        <?php endif; ?>
        <?php if ($paymentFailed) require __DIR__ . '/result-support.php'; ?>
    </div>
</section>

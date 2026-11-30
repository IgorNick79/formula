<?
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Localization\Loc;
use Bitrix\Sale;

global $USER;
$userId = (int)$USER->GetID();
if (!$userId) LocalRedirect('/auth/');

$APPLICATION->SetTitle("Заказы");

$request = \Bitrix\Main\Context::getCurrent()->getRequest();
if ($request->isPost() && $request->getPost('COPY_ORDER') === 'Y') {
    $accountNumber = $request->getPost('ID');
    $ownedOrder = is_string($accountNumber) && check_bitrix_sessid() && Sale\Order::getList([
        'filter' => ['=USER_ID' => $userId, '=ACCOUNT_NUMBER' => $accountNumber],
        'select' => ['ID'],
        'limit' => 1,
    ])->fetch();
    if (!$ownedOrder) {
        LocalRedirect($arResult['PATH_TO_ORDERS']);
    }
    include __DIR__ . '/_header.php';
    $APPLICATION->IncludeComponent('bitrix:sale.personal.order.list', '', [
        'PATH_TO_BASKET' => $arParams['PATH_TO_BASKET'],
        'PATH_TO_DETAIL' => $arResult['PATH_TO_ORDER_DETAIL'],
        'CACHE_TYPE' => 'N',
    ], $component);
    include __DIR__ . '/_footer.php';
    return;
}

/* ---------- 1. ВСЕ заказы юзера ---------- */
$res = Sale\Order::getList([
    'filter' => ['=USER_ID' => $userId],
    'order'  => ['ID' => 'DESC'],
    'select' => ['ID', 'ACCOUNT_NUMBER', 'DATE_INSERT', 'STATUS_ID', 'CANCELED', 'PRICE', 'CURRENCY'],
    'limit'  => 500,
]);

$allOrders = [];
while ($row = $res->fetch()) $allOrders[] = $row;

/* ---------- 2. ВЫБРАННЫЙ заказ ---------- */
$selectedId    = is_scalar($_GET['order'] ?? null) ? (int)$_GET['order'] : 0;
$selectedOrder = null;
$historyOrders = $allOrders;

if ($selectedId > 0) {
    $selectedOrder = Sale\Order::getList([
        'filter' => ['=ID' => $selectedId, '=USER_ID' => $userId],
        'select' => ['ID', 'ACCOUNT_NUMBER', 'DATE_INSERT', 'STATUS_ID', 'CANCELED', 'PRICE', 'CURRENCY'],
        'limit' => 1,
    ])->fetch() ?: null;
    if ($selectedOrder) {
        $historyOrders = array_values(array_filter($allOrders, static fn($order) => (int)$order['ID'] !== $selectedId));
    }
}

/* ---------- 3. Годы для табов ---------- */
$years = [];
foreach ($historyOrders as $o) {
    if ($o['DATE_INSERT'] instanceof \Bitrix\Main\Type\Date) {
        $years[$o['DATE_INSERT']->format('Y')] = true;
    }
}
$years = array_keys($years);
rsort($years);
$years = array_slice($years, 0, 4);

/* ---------- 4. Фильтр истории ---------- */
$period = is_string($_GET['period'] ?? null) ? $_GET['period'] : '';
$filteredHistory = $historyOrders;

if ($period === '3m') {
    $from = new \Bitrix\Main\Type\DateTime();
    $from->add('-3 months');
    $tsFrom = $from->getTimestamp();
    $filteredHistory = array_filter($filteredHistory, fn($o) =>
        $o['DATE_INSERT'] instanceof \Bitrix\Main\Type\Date
        && $o['DATE_INSERT']->getTimestamp() >= $tsFrom
    );
} elseif (preg_match('/^\d{4}$/', $period)) {
    $filteredHistory = array_filter($filteredHistory, fn($o) =>
        $o['DATE_INSERT'] instanceof \Bitrix\Main\Type\Date
        && $o['DATE_INSERT']->format('Y') === $period
    );
}
$filteredHistory = array_values($filteredHistory);

/* ---------- 5. Пагинация ---------- */
$pageSize    = 10;
$totalItems  = count($filteredHistory);
$totalPages  = max(1, (int)ceil($totalItems / $pageSize));
$currentPage = max(1, (int)($_REQUEST['page'] ?? 1));
$currentPage = min($currentPage, $totalPages);
$offset      = ($currentPage - 1) * $pageSize;
$pagedHistory = array_slice($filteredHistory, $offset, $pageSize);

/* ---------- 6. ДАННЫЕ ВЫБРАННОГО ЗАКАЗА (доставка, оплата) ---------- */
$selectedShipments = [];
$selectedPayments  = [];
$orderDetails = [];
if ($selectedOrder) {
    $orderObj = Sale\Order::load($selectedOrder['ID']);
    if ($orderObj && (int)$orderObj->getUserId() === $userId) {
        $properties = $orderObj->getPropertyCollection();
        $address = $properties->getAddress();
        $otherRecipient = $properties->getItemByOrderPropertyId(18)?->getValue() === 'Y';
        $postcardRequested = $properties->getItemByOrderPropertyId(21)?->getValue() === 'Y';
        $orderDetails = [
            'Адрес доставки' => $address?->getValue(),
            'Получатель' => $properties->getItemByOrderPropertyId($otherRecipient ? 19 : 1)?->getValue(),
            'Текст открытки' => $postcardRequested ? $properties->getItemByOrderPropertyId(22)?->getValue() : null,
        ];
        // Доставка
        foreach ($orderObj->getShipmentCollection() as $shipment) {
            if ($shipment->isSystem()) continue;
            $deliveryId = $shipment->getDeliveryId();
            $deliveryObj = $deliveryId ? \Bitrix\Sale\Delivery\Services\Manager::getObjectById($deliveryId) : null;
            $priceMoney  = $shipment->getPrice();

            $selectedShipments[] = [
                'NAME'    => $deliveryObj ? $deliveryObj->getName() : '',
                'PRICE'   => $priceMoney ? \CCurrencyLang::CurrencyFormat($priceMoney, $orderObj->getCurrency()) : '',
                'STATUS'  => $shipment->getField('DELIVERY_NAME') ?: '',
                'DEDUCTED'=> $shipment->isShipped() ? 'Отгружено' : 'Ожидает отгрузки',
                'TRACKING'=> $shipment->getField('TRACKING_NUMBER') ?: '',
            ];
        }
        // Оплата
        foreach ($orderObj->getPaymentCollection() as $payment) {
            $psId   = $payment->getPaymentSystemId();
            $ps     = $psId ? \Bitrix\Sale\PaySystem\Manager::getById($psId) : null;
            $sum    = $payment->getSum();
            $payUrl = '';
            if ($ps && !$payment->isPaid() && !$orderObj->isCanceled() && $orderObj->isAllowPay()) {
                $payUrl = $arParams['PATH_TO_PAYMENT'] . '?' . http_build_query([
                    'ORDER_ID' => $selectedOrder['ACCOUNT_NUMBER'],
                    'PAYMENT_ID' => $payment->getId(),
                ]);
            }
            $selectedPayments[] = [
                'NAME'   => $ps ? $ps['NAME'] : '',
                'SUM'    => $sum ? \CCurrencyLang::CurrencyFormat($sum, $orderObj->getCurrency()) : '',
                'PAID'   => $payment->isPaid(),
                'PAY_URL' => $payUrl, 
            ];
        }
    }
}

/* ---------- 7. Позиции ---------- */
$orderIds = array_merge(
    $selectedOrder ? [$selectedOrder['ID']] : [],
    array_column($pagedHistory, 'ID')
);

$basketByOrder = [];
$productIds    = [];
if ($orderIds) {
    $br = \CSaleBasket::GetList(
        ['ID' => 'ASC'],
        ['ORDER_ID' => $orderIds],
        false, false,
        ['ID', 'ORDER_ID', 'PRODUCT_ID', 'NAME', 'PRICE', 'CURRENCY',
         'QUANTITY', 'DETAIL_PAGE_URL']
    );
    while ($b = $br->Fetch()) {
        $basketByOrder[$b['ORDER_ID']][] = $b;
        if (!empty($b['PRODUCT_ID'])) $productIds[] = (int)$b['PRODUCT_ID'];
    }
}

/* ---------- 8. Картинки ---------- */
$productImages = [];
if ($productIds) {
    $elRes = \CIBlockElement::GetList(
        ['ID' => 'ASC'],
        ['ID' => array_unique($productIds)],
        false, false,
        ['ID', 'PREVIEW_PICTURE', 'DETAIL_PICTURE']
    );
    while ($el = $elRes->Fetch()) {
        $picId = $el['PREVIEW_PICTURE'] ?: $el['DETAIL_PICTURE'];
        if ($picId) $productImages[$el['ID']] = \CFile::GetPath($picId);
    }
}

$statusNames = Sale\OrderStatus::getAllStatusesNames();
$makeOrderUrl = fn($id) => $APPLICATION->GetCurPageParam('order='.$id, ['order']);

include(__DIR__.'/_header.php');
?>

<div class="orders">

    <?/* ========== ВЫБРАННЫЙ ЗАКАЗ ========== */?>
    <?if ($selectedOrder):
        $ordId = (int)$selectedOrder['ID'];
        $items = $basketByOrder[$ordId] ?? [];
        $price = \CCurrencyLang::CurrencyFormat($selectedOrder['PRICE'], $selectedOrder['CURRENCY']);
        $date  = $selectedOrder['DATE_INSERT'] instanceof \Bitrix\Main\Type\Date
               ? $selectedOrder['DATE_INSERT']->format('d.m.Y') : '';
        ?>
        <div class="order-active section" id="order-active">
            <div class="order-hd flex">
                <div class="heading s">Заказ №<?=htmlspecialcharsbx($selectedOrder['ACCOUNT_NUMBER'])?></div>
                <div class="body m flex-grow">Оформлен <?=$date?></div>
                <div class="price s"><?=$price?></div>
            </div>

            <div class="personal-order-status">
                <span class="label">Статус заказа</span>
                <p class="heading s"><?=htmlspecialcharsbx($selectedOrder['CANCELED'] === 'Y' ? 'Отменён' : ($statusNames[$selectedOrder['STATUS_ID']] ?? ''))?></p>
            </div>
            <div class="order-content grid per4 ar-portrait">
                <?foreach ($items as $item):
                    $img = $productImages[$item['PRODUCT_ID']] ?? '';
                    ?>
                    <div class="item">
                        <?if ($img):?>
                            <div class="im cover round-clip"><img src="<?=$img?>" alt=""></div>
                        <?endif?>
                        <div class="heading card">
                            <a href="<?=htmlspecialcharsbx($item['DETAIL_PAGE_URL'] ?: '#')?>">
                                <?=htmlspecialcharsbx($item['NAME'])?>
                            </a>
                        </div>
                        <div class="data price-s">
                            <?=\CCurrencyLang::CurrencyFormat($item['PRICE'], $item['CURRENCY'])?>
                        </div>
                    </div>
                <?endforeach?>
            </div>

            <div class="order-details">
                <?php foreach ($orderDetails as $label => $value):
                    if (!is_scalar($value) || (string)$value === '') continue;
                    ?>
                    <div class="detail-item">
                        <div class="heading card beige"><?=htmlspecialcharsbx($label)?></div>
                        <p class="body m"><?=htmlspecialcharsbx($value)?></p>
                    </div>
                <?php endforeach; ?>

                <?/* ---- ДОСТАВКА ---- */?>
                <?foreach ($selectedShipments as $sh):?>
                    <div class="detail-item">
                        <div class="heading card beige">
                            Доставка<?= $sh['NAME'] ? ': '.htmlspecialcharsbx($sh['NAME']) : '' ?>
                        </div>
                        <div class="body m">
                            <?=htmlspecialcharsbx($sh['DEDUCTED'])?>
                            <?if ($sh['PRICE']):?>
                                , стоимость – <?=$sh['PRICE']?>
                            <?endif?>
                            <?if ($sh['TRACKING']):?>
                                <br>Трек-номер: <?=htmlspecialcharsbx($sh['TRACKING'])?>
                            <?endif?>
                        </div>
                    </div>
                <?endforeach?>

                <?/* ---- ОПЛАТА ---- */?>
                <?foreach ($selectedPayments as $pay):?>
                    <div class="detail-item">
                        <div class="heading card beige">
                            Оплата<?= $pay['NAME'] ? ': '.htmlspecialcharsbx($pay['NAME']) : '' ?>
                        </div>
                        <div class="body m">
                            <?if ($pay['PAID']):?>
                                Оплачено
                            <?else:?>
                                Не оплачено
                            <?endif?>
                            <?if ($pay['SUM']):?>
                                , сумма – <?=$pay['SUM']?>
                            <?endif?>
                            <?if (!empty($pay['PAY_URL'])):?>
                                <div class="pay-button">
                                    <a href="<?=htmlspecialcharsbx($pay['PAY_URL'])?>" class="button sm">
                                        Оплатить
                                    </a>
                                </div>
                            <?endif?>
                        </div>
                    </div>
                <?endforeach?>

                <?/* ---- fallback, если ничего нет ---- */?>
                <?if (empty($selectedShipments) && empty($selectedPayments)):?>
                    <div class="detail-item">
                        <div class="body m">Информация о доставке и оплате появится позже.</div>
                    </div>
                <?endif?>
            </div>
        </div>
    <?endif?>

    <?/* ========== ИСТОРИЯ ========== */?>
    <?if (!empty($historyOrders)):?>
        <div class="personal-hd heading l">История заказов</div>

        <ul class="tags">
            <li<?if($period === ''):?> class="active"<?endif?>>
                <?if($period === ''):?><a>Все</a>
                <?else:?><a href="<?=$APPLICATION->GetCurPageParam('', ['period','page'])?>">Все</a><?endif?>
            </li>

            <li<?if($period === '3m'):?> class="active"<?endif?>>
                <?if($period === '3m'):?><a>За три месяца</a>
                <?else:?><a href="<?=$APPLICATION->GetCurPageParam('period=3m', ['period','page'])?>">За три месяца</a><?endif?>
            </li>

            <?foreach ($years as $y):?>
                <li<?if($period === (string)$y):?> class="active"<?endif?>>
                    <?if($period === (string)$y):?><a><?=$y?> год</a>
                    <?else:?><a href="<?=$APPLICATION->GetCurPageParam('period='.$y, ['period','page'])?>"><?=$y?> год</a><?endif?>
                </li>
            <?endforeach?>
        </ul>

        <?if (empty($filteredHistory)):?>
            <p class="body m">За выбранный период заказов нет.</p>
        <?else:?>
            <?foreach ($pagedHistory as $order):
                $ordId = (int)$order['ID'];
                $items = $basketByOrder[$ordId] ?? [];
                $price = \CCurrencyLang::CurrencyFormat($order['PRICE'], $order['CURRENCY']);
                $statusName = $order['CANCELED'] === 'Y' ? 'Отменён' : ($statusNames[$order['STATUS_ID']] ?? '');
                $url = $makeOrderUrl($ordId);
                ?>
                <div class="order-item" id="order-<?=$ordId?>">
                    <div class="order-hd flex">
                        <div class="heading s">Заказ №<?=htmlspecialcharsbx($order['ACCOUNT_NUMBER'])?></div>
                        <div class="body m flex-grow"><?=htmlspecialcharsbx($statusName)?></div>
                        <div class="price s"><?=$price?></div>
                    </div>

                    <div class="order-content flex sm ar-items">
                        <?$shown = 0; foreach ($items as $item):
                            if ($shown++ >= 3) break;
                            $img = $productImages[$item['PRODUCT_ID']] ?? '';
                            ?>
                            <?if ($img):?>
                                <div class="im cover round-clip"><img src="<?=$img?>" alt=""></div>
                            <?endif?>
                        <?endforeach?>
                    </div>

                    <div class="order-bt flex space-between">
                        <form method="post" action="<?=htmlspecialcharsbx($arResult['PATH_TO_ORDERS'])?>" class="repeat">
                            <?=bitrix_sessid_post()?>
                            <input type="hidden" name="ID" value="<?=htmlspecialcharsbx($order['ACCOUNT_NUMBER'])?>">
                            <button type="submit" name="COPY_ORDER" value="Y" class="button xs beige">Повторить заказ</button>
                        </form>
                        <a href="<?=$url?>#order-active" class="more flex">
                            <span class="link-slide underline dashed">подробнее</span>
                            <svg class="icon s" viewBox="0 0 16 16" fill="none">
                                <path d="M13 6L8 11L3 6" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
                            </svg>
                        </a>
                    </div>
                </div>
            <?endforeach?>

            <?/* ---------- ПАГИНАЦИЯ ---------- */?>
            <?if ($totalPages > 1):
                $pageUrl = fn($p) => $APPLICATION->GetCurPageParam($p == 1 ? '' : 'page='.$p, ['page']);
                ?>
                <div class="pagination">
                    <div class="pageline flex space-between">
                        <?if ($currentPage > 1):?>
                            <a href="<?=$pageUrl($currentPage - 1)?>" class="page-prev flex ui l">
                                <svg class="icon s" viewBox="0 0 16 16" fill="none">
                                    <path d="M10 13L5 8L10 3" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>Назад</span>
                            </a>
                        <?else:?>
                            <span class="page-prev flex ui l disabled">
                                <svg class="icon s" viewBox="0 0 16 16" fill="none">
                                    <path d="M10 13L5 8L10 3" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>Назад</span>
                            </span>
                        <?endif?>

                        <ul class="ui l">
                            <?php
                            $pages = [];
                            if ($totalPages <= 7) {
                                for ($i = 1; $i <= $totalPages; $i++) $pages[] = $i;
                            } else {
                                $pages[] = 1;
                                if ($currentPage > 3) $pages[] = '...';
                                for ($i = max(2, $currentPage - 1); $i <= min($totalPages - 1, $currentPage + 1); $i++) {
                                    $pages[] = $i;
                                }
                                if ($currentPage < $totalPages - 2) $pages[] = '...';
                                $pages[] = $totalPages;
                            }
                            foreach ($pages as $p):
                                if ($p === '...'):?>
                                    <li><span class="dots">...</span></li>
                                <?elseif ($p == $currentPage):?>
                                    <li class="active"><a><?=$p?></a></li>
                                <?else:?>
                                    <li><a href="<?=$pageUrl($p)?>"><?=$p?></a></li>
                                <?endif;
                            endforeach;
                            ?>
                        </ul>

                        <?if ($currentPage < $totalPages):?>
                            <a href="<?=$pageUrl($currentPage + 1)?>" class="page-next flex ui l">
                                <span>Вперед</span>
                                <svg class="icon s" viewBox="0 0 16 16" fill="none">
                                    <path d="M10 13L5 8L10 3" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </a>
                        <?else:?>
                            <span class="page-next flex ui l disabled">
                                <span>Вперед</span>
                                <svg class="icon s" viewBox="0 0 16 16" fill="none">
                                    <path d="M10 13L5 8L10 3" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                        <?endif?>
                    </div>
                </div>
            <?endif?>
        <?endif?>
    <?endif?>

    <?if (!$selectedOrder && empty($historyOrders)):?>
        <div class="personal-orders-empty">
            <div class="personal-orders-empty-photos" aria-hidden="true">
                <img src="<?= $templateFolder ?>/images/orders-empty-left.webp" alt="" loading="lazy">
                <img src="<?= $templateFolder ?>/images/orders-empty-right.webp" alt="" loading="lazy">
            </div>
            <p class="body m">Здесь будет ваша история заказов.<br>Каждый букет бережно сохраним — чтобы повторить в нужный момент.</p>
        </div>
    <?endif?>

</div>

<script>
(function(){
    if (location.hash === '#order-active') {
        var el = document.getElementById('order-active');
        if (el) el.scrollIntoView({behavior: 'smooth', block: 'start'});
    }
})();
</script>

<?include(__DIR__.'/_footer.php');?>
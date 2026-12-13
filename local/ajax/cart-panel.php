<?php
define('NO_KEEP_STATISTIC', 'Y');
define('NO_AGENT_STATISTIC', 'Y');
define('NO_AGENT_CHECK', true);
define('PUBLIC_AJAX_MODE', true);
define('STOP_STATISTICS', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Bitrix\Main\Loader;
use Bitrix\Sale;

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

if (!Loader::includeModule('sale') || !Loader::includeModule('catalog') || !Loader::includeModule('iblock')) {
    die('<div class="cart-empty">Ошибка загрузки корзины</div>');
}

$siteId  = defined('SITE_ID') ? SITE_ID : 's1';
$fuserId = Sale\Fuser::getId();
$basket  = Sale\Basket::loadItemsForFUser($fuserId, $siteId);

$productIds = [];
$basketCount = 0;
$cartProductIds = [];
foreach ($basket as $item) {
    $productIds[] = (int)$item->getProductId();
    if (!$item->isDelay()) {
        $cartProductIds[] = (int)$item->getProductId();
        $basketCount += (int)$item->canBuy();
    }
}
$productIds = array_values(array_unique($productIds));

$products = [];
$offerParents = [];
if ($productIds) {
    foreach (\CCatalogSKU::getProductList($productIds) ?: [] as $offerId => $parent) {
        if ((int)$parent['IBLOCK_ID'] === 18) {
            $offerParents[(int)$offerId] = (int)$parent['ID'];
        }
    }

    $rs = \CIBlockElement::GetList(
        [],
        ['ID' => array_values(array_unique(array_merge($productIds, array_values($offerParents)))), 'IBLOCK_ID' => 18],
        false,
        false,
        ['*']
    );
    while ($ob = $rs->GetNextElement()) {
        $el = $ob->GetFields();
        $products[$el['ID']] = $el;
    }
}

$cartItems    = [];
$baseTotal    = 0.0;
$total        = 0.0;
$discountSum  = 0.0;

foreach ($basket as $item) {
    $productId = (int)$item->getProductId();
    $displayId = $offerParents[$productId] ?? $productId;
    if (!isset($products[$displayId])) continue;

    $p     = $products[$displayId];
    $name  = $displayId !== $productId ? trim((string)$item->getField('NAME')) : '';
    $imgId = $p['DETAIL_PICTURE'] ?: $p['PREVIEW_PICTURE'];
    $img   = $imgId ? \CFile::GetPath($imgId) : SITE_TEMPLATE_PATH . '/images/no_photo_medium.png';

    $quantity  = (float)$item->getQuantity();
    $price     = (float)$item->getPrice();
    $basePrice = (float)$item->getBasePrice();

    $baseTotal   += $basePrice * $quantity;
    $total       += $price * $quantity;
    $discountSum += ($basePrice - $price) * $quantity;

    $section = null;
    if ($p['IBLOCK_SECTION_ID'] && function_exists('collections')) {
        $s = collections()['BY_ID'][(int)$p['IBLOCK_SECTION_ID']] ?? null;
        if ($s) $section = ['NAME' => $s['NAME'], 'URL' => $s['URL']];
    }

    $cartItems[] = [
        'ID'              => (int)$item->getId(),
        'PRODUCT_ID'      => $productId,
        'NAME'            => $name !== '' ? htmlspecialcharsbx($name) : $p['NAME'],
        'URL'             => $p['DETAIL_PAGE_URL'] ?: '#',
        'IMG'             => $img,
        'SECTION'         => $section,
        'QUANTITY'        => $quantity,
        'PRICE_HTML'      => \CCurrencyLang::CurrencyFormat($price, 'RUB'),
        'BASE_PRICE_HTML' => ($basePrice > $price) ? \CCurrencyLang::CurrencyFormat($basePrice, 'RUB') : '',
    ];
}

$totalHtml    = \CCurrencyLang::CurrencyFormat($total, 'RUB');
$baseTotalHtml = \CCurrencyLang::CurrencyFormat($baseTotal, 'RUB');
$discountHtml = $discountSum > 0 ? '— ' . \CCurrencyLang::CurrencyFormat($discountSum, 'RUB') : '';

$isAuth = $GLOBALS['USER'] && $GLOBALS['USER']->IsAuthorized();
$percent = 0;
if ($isAuth && $discountSum > 0 && $baseTotal > 0) {
    $percent = round($discountSum / $baseTotal * 100);
}
?>

<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
    <symbol id="icon-minus" viewBox="0 0 16 16" fill="none">
        <path d="M3 8H13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
    </symbol>

    <symbol id="icon-plus" viewBox="0 0 16 16" fill="none">
        <path d="M7.99512 2.25488C8.40923 2.25495 8.74505 2.59077 8.74512 3.00488V7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H8.74512V13.0049C8.74512 13.4191 8.40927 13.7548 7.99512 13.7549C7.5809 13.7549 7.24512 13.4191 7.24512 13.0049V8.75H3C2.58579 8.75 2.25 8.41421 2.25 8C2.25 7.58579 2.58579 7.25 3 7.25H7.24512V3.00488C7.24518 2.59072 7.58094 2.25488 7.99512 2.25488Z" fill="currentColor"/>
    </symbol>

    <symbol id="icon-trash" viewBox="0 0 16 16" fill="none">
        <path d="M2.66675 4H13.3334L12.28 13.4806C12.205 14.1558 11.6342 14.6667 10.9548 14.6667H5.04532C4.36592 14.6667 3.79517 14.1558 3.72015 13.4806L2.66675 4Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M4.89661 2.09778C5.11671 1.63091 5.58649 1.33301 6.10264 1.33301H9.89733C10.4135 1.33301 10.8833 1.63091 11.1034 2.09778L12 3.99967H4L4.89661 2.09778Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M1.33325 4H14.6666" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M6.66675 7.33301V10.6663" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M9.33325 7.33301V10.6663" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
    </symbol>
</svg>

<div class="panel-top flex space-between" data-cart-position-count="<?=$basketCount?>">
    <div class="heading l">Ваша корзина</div>
    <div class="icons flex">
        <svg class="icon pointer cart-trigger" aria-hidden="true" viewBox="0 0 24 24" fill="none">
            <path d="M20.4697 2.46966C20.7626 2.17677 21.2373 2.17678 21.5302 2.46966C21.823 2.76256 21.8231 3.23734 21.5302 3.53021L13.0605 11.9999L21.5302 20.4697C21.8229 20.7626 21.823 21.2374 21.5302 21.5302C21.2374 21.823 20.7626 21.8229 20.4697 21.5302L11.9999 13.0605L3.53022 21.5302C3.23733 21.8229 2.7625 21.823 2.46967 21.5302C2.17685 21.2374 2.17697 20.7626 2.46967 20.4697L10.9394 11.9999L2.46967 3.53021C2.17678 3.23732 2.17678 2.76256 2.46967 2.46966C2.76256 2.17678 3.23733 2.17677 3.53022 2.46966L11.9999 10.9394L20.4697 2.46966Z" fill="#333333"/>
        </svg>
    </div>
</div>

<?if (!$cartItems):?>
    <div class="panel-main panel-main-empty flex-grow">
        <div class="cart-empty flex-column">
            <div class="heading s">В корзине пока пусто</div>
            <div class="body s">Загляните в каталог — там букеты на любой повод</div>
            <a href="/catalog/" class="button beige long">Продолжить покупки</a>

                        <?php
            // ─── Блок недавно просмотренных ───
            $cookieKey = 'NEXT_VIEWED_ITEMS_' . $siteId;
            $viewedIds = [];

            if (!empty($_COOKIE[$cookieKey])) {
                $decoded = json_decode((string)$_COOKIE[$cookieKey], true);
                if (is_array($decoded) && $decoded) {
                    uasort($decoded, static function ($a, $b) {
                        return ((int)($b[0] ?? 0)) <=> ((int)($a[0] ?? 0));
                    });
                    foreach (array_keys($decoded) as $id) {
                        if ((int)$id > 0) $viewedIds[] = (int)$id;
                    }
                }
            }

            if ($viewedIds) {
                $viewedIds = array_slice($viewedIds, 0, 2); // Берем 2 последних

                $rsViewed = \CIBlockElement::GetList(
                    [], // Сортируем как в куке (по порядку из массива)
                    ['ID' => $viewedIds, 'IBLOCK_ID' => 18, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y'],
                    false,
                    false,
                    ['ID', 'NAME', 'DETAIL_PAGE_URL', 'PREVIEW_PICTURE', 'DETAIL_PICTURE', 'IBLOCK_SECTION_ID']
                );

                $viewedItems = [];
                while ($ob = $rsViewed->GetNextElement()) {
                    $el = $ob->GetFields();
                    $imgId = $el['PREVIEW_PICTURE'] ?: $el['DETAIL_PICTURE'];
                    $img = $imgId ? \CFile::GetPath($imgId) : SITE_TEMPLATE_PATH . '/images/no_photo_medium.png';

                    $price = 0;
                    $opt = \CCatalogProduct::GetOptimalPrice($el['ID'], 1, [], 'N', [], $siteId);
                    if (!empty($opt['RESULT_PRICE']['DISCOUNT_PRICE'])) {
                        $price = (float)$opt['RESULT_PRICE']['DISCOUNT_PRICE'];
                    } elseif (!empty($opt['DISCOUNT_PRICE'])) {
                        $price = (float)$opt['DISCOUNT_PRICE'];
                    } elseif (!empty($opt['PRICE'])) {
                        $price = (float)$opt['PRICE'];
                    }

                    $viewedItems[$el['ID']] = [
                        'NAME'       => $el['~NAME'] ?? $el['NAME'],
                        'URL'        => $el['DETAIL_PAGE_URL'] ?: '#',
                        'IMG'        => $img,
                        'PRICE_HTML' => $price > 0 ? \CCurrencyLang::CurrencyFormat($price, 'RUB') : '',
                    ];
                }

                // Собираем в нужном порядке
                $orderedViewed = [];
                foreach ($viewedIds as $id) {
                    if (isset($viewedItems[$id])) $orderedViewed[] = $viewedItems[$id];
                }

                if ($orderedViewed):
            ?>
                <!-- Верстка блока недавно просмотренных для панели -->
                <div class="viewed-in-panel">
                    <div class="heading s viewed-in-panel-title">Вы недавно смотрели</div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <?foreach ($orderedViewed as $vItem):?>
                            <div class="item" style="display: flex; flex-direction: column; gap: 5px;">
                                <div class="im round-clip ar" style="position: relative; aspect-ratio: 1/1; overflow: hidden; border-radius: 8px;">
                                    <a href="<?=htmlspecialcharsbx($vItem['URL'])?>" style="display: block; width: 100%; height: 100%;">
                                        <img src="<?=htmlspecialcharsbx($vItem['IMG'])?>" alt="<?=htmlspecialcharsbx($vItem['NAME'])?>" data-skip-moving="true" style="width: 100%; height: 100%; object-fit: cover;">
                                    </a>
                                </div>
                                <div style="text-align: left;">
                                    <div class="heading s" style="margin-bottom: 3px; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">
                                        <a href="<?=htmlspecialcharsbx($vItem['URL'])?>" style="color: inherit; text-decoration: none;"><?=htmlspecialcharsbx($vItem['NAME'])?></a>
                                    </div>
                                    <?if ($vItem['PRICE_HTML']):?>
                                        <div class="data price-s"><?=$vItem['PRICE_HTML']?></div>
                                    <?endif;?>
                                </div>
                            </div>
                        <?endforeach;?>
                    </div>
                </div>
            <?php 
                endif; 
            }
            if (empty($orderedViewed)):?>
                <nav class="cart-empty-links ui m" aria-label="Продолжить покупки">
                    <a href="/catalog/all/">Каталог</a>
                    <a href="/catalog/">Коллекции</a>
                </nav>
            <?endif;?>
        </div>
    </div>
<?else:?>
     <div class="panel-main flex-grow">
        <div class="cart-items">
            <?foreach ($cartItems as $item):?>
                <div class="item" data-basket-item="<?=$item['ID']?>" data-current-quantity="<?=$item['QUANTITY']?>" data-product-id="<?=$item['PRODUCT_ID']?>">
                    <div class="im round-clip cover ar">
                        <a href="<?=htmlspecialcharsbx($item['URL'])?>">
                            <img src="<?=htmlspecialcharsbx($item['IMG'])?>" alt="<?=htmlspecialcharsbx($item['NAME'])?>">
                        </a>
                    </div>
                    <div class="flex-grow">
                        <div class="title flex">
                            <div class="heading s">
                                <a href="<?=htmlspecialcharsbx($item['URL'])?>"><?=$item['NAME']?></a>
                            </div>
                        </div>
                        <?if ($item['SECTION']):?>
                            <div class="label beige">
                                <a href="<?=htmlspecialcharsbx($item['SECTION']['URL'])?>"><?=htmlspecialcharsbx($item['SECTION']['NAME'])?></a>
                            </div>
                        <?endif;?>
                        <div class="action flex center space-between">
                            <?$isRemove = ((float)$item['QUANTITY'] <= 1);?>
                            <div class="quantity flex center">
                                <button type="button"
                                        class="qty-btn <?=$isRemove ? 'qty-remove' : 'qty-minus'?>"
                                        data-qty-dec
                                        data-basket-delete="<?=$item['ID']?>"  
                                        data-product-id="<?=$item['PRODUCT_ID']?>"
                                        aria-label="<?=$isRemove ? 'Удалить из корзины' : 'Уменьшить количество'?>"
                                        title="<?=$isRemove ? 'Удалить' : 'Уменьшить'?>">
                                    <svg class="icon s" aria-hidden="true">
                                        <use href="<?=$isRemove ? '#icon-trash' : '#icon-minus'?>"></use>
                                    </svg>
                                </button>
                                <input type="text" value="<?=(float)$item['QUANTITY']?>" class="input body s" autocomplete="off" data-basket-qty>
                                <button type="button" class="qty-btn qty-plus" data-qty-inc aria-label="Увеличить количество">
                                <svg class="icon s" aria-hidden="true"><use href="#icon-plus"></use></svg>
                            </button>
                            </div>
                            <div class="flex body s">
                                <?if ($item['BASE_PRICE_HTML']):?>
                                    <span class="muted"><?=$item['BASE_PRICE_HTML']?></span>
                                <?endif;?>
                                <span><?=$item['PRICE_HTML']?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?endforeach;?>
        </div>

        <?php
        require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/functions.php';
        $APPLICATION->IncludeFile(
            SITE_TEMPLATE_PATH . '/include/product/product-set.php',
            ['PANEL' => true, 'BASKET_IDS' => $cartProductIds],
            ['MODE' => 'php', 'NAME' => 'Дополнения к заказу']
        ); ?>
        <div class="block-total flex-column">
            <div class="item flex space-between">
                <div class="label strong">доставка</div>
                <div class="body s">0 ₽</div>
            </div>
            <?if ($discountSum > 0):?>
                <div class="item flex space-between beige">
                    <div class="label strong">
                        <?if ($percent > 0):?>
                            скидка <?=$percent?>%
                        <?else:?>
                            скидка
                        <?endif;?>
                    </div>
                    <div class="body s"><?=$discountHtml?></div>
                </div>
            <?endif;?>
            <div class="item flex space-between total">
                <div class="label strong">Итого</div>
                <div class="flex center">
                    <?if ($discountSum > 0):?>
                        <div class="body s muted"><?=$baseTotalHtml?></div>
                    <?endif;?>
                    <div class="data price-s"><?=$totalHtml?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="panel-bottom">
        <a href="/order/" class="button long l beige">Оформить заказ</a>
    </div>
<?endif;?>


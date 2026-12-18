<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?
$this->setFrameMode(true);
$this->addExternalJs($templateFolder . '/mobile-scroll.js');
$this->addExternalCss(SITE_TEMPLATE_PATH . '/include/home/motion.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/include/home/motion.js');

$isGiftCertificate = (int)$arResult['IBLOCK_ID'] === \FormulaBuketa\GiftCertificate::CATALOG_ID
    && $arResult['CODE'] === \FormulaBuketa\GiftCertificate::PRODUCT_CODE;
if ($isGiftCertificate) {
    $giftDirectory = $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/product/gift-card/';
    require $giftDirectory . 'content.php';
    $this->addExternalCss(SITE_TEMPLATE_PATH . '/include/product/gift-card/style.css');
    $this->addExternalJs(SITE_TEMPLATE_PATH . '/include/product/gift-card/accordion.js');
}

/* ─────────────────────────────────────────────────────
   СЛУЖЕБНЫЕ ДАННЫЕ (нужны для корзины, избранного, JS)
   ───────────────────────────────────────────────────── */
$currencyList = '';
if (!empty($arResult['CURRENCIES'])) {
    $templateLibrary[] = 'currency';
    $currencyList = CUtil::PhpToJSObject($arResult['CURRENCIES'], false, true, true);
}

$strMainID = $this->GetEditAreaId($arResult['ID']);
$arResult["strMainID"] = $strMainID;
$strObName = 'ob'.preg_replace("/[^a-zA-Z0-9_]/", "x", $strMainID);
$arItemIDs = CNext::GetItemsIDs($arResult, "Y");

$totalCount     = CNext::GetTotalCount($arResult, $arParams);
$arQuantityData = CNext::GetQuantityArray($totalCount, $arItemIDs["ALL_ITEM_IDS"], "Y");

$strMeasure = '';

$arAddToBasketData = CNext::GetAddToBasketArray(
    $arResult,
    $totalCount,
    $arParams["DEFAULT_COUNT"],
    $arParams["BASKET_URL"],
    true,
    $arItemIDs["ALL_ITEM_IDS"],
    'btn-lg w_icons',
    $arParams
);

// Начальное состояние «Избранного» — из cookie
$wishlistIds = [];
if (!empty($_COOKIE['WISHLIST'])) {
    $decoded = json_decode($_COOKIE['WISHLIST'], true);
    if (is_array($decoded)) {
        $wishlistIds = array_map('intval', $decoded);
    }
}
$isWished = in_array((int)$arResult['ID'], $wishlistIds, true);

/* ─────────────────────────────────────────────────────
   «НЕДАВНО СМОТРЕЛИ» — данные для setViewedProduct
   ───────────────────────────────────────────────────── */
$arFirstPhoto = reset($arResult['MORE_PHOTO']);
$arItemPrices = $arResult['MIN_PRICE'];

if (isset($arResult['PRICE_MATRIX']) && $arResult['PRICE_MATRIX']) {
    $priceSelected = $arResult['ITEM_PRICE_SELECTED'];
    if (isset($arResult['FIX_PRICE_MATRIX']) && $arResult['FIX_PRICE_MATRIX']) {
        $priceSelected = $arResult['FIX_PRICE_MATRIX']['PRICE_SELECT'];
    }
    $arItemPrices = $arResult['ITEM_PRICES'][$priceSelected];
    $arItemPrices['VALUE']                = $arItemPrices['BASE_PRICE'];
    $arItemPrices['PRINT_VALUE']          = \Aspro\Functions\CAsproItem::getCurrentPrice('BASE_PRICE', $arItemPrices);
    $arItemPrices['DISCOUNT_VALUE']       = $arItemPrices['PRICE'];
    $arItemPrices['PRINT_DISCOUNT_VALUE'] = \Aspro\Functions\CAsproItem::getCurrentPrice('PRICE', $arItemPrices);
}

$arViewedData = [
    'PRODUCT_ID'            => $arResult['ID'],
    'IBLOCK_ID'             => $arResult['IBLOCK_ID'],
    'NAME'                  => $arResult['NAME'],
    'DETAIL_PAGE_URL'       => $arResult['DETAIL_PAGE_URL'],
    'PICTURE_ID'            => $arResult['PREVIEW_PICTURE']
                                ? $arResult['PREVIEW_PICTURE']['ID']
                                : ($arFirstPhoto ? $arFirstPhoto['ID'] : false),
    'CATALOG_MEASURE_NAME'  => $arResult['CATALOG_MEASURE_NAME'],
    'MIN_PRICE'             => $arItemPrices,
    'CAN_BUY'               => $arResult['CAN_BUY'] ? 'Y' : 'N',
    'IS_OFFER'              => 'N',
    'WITH_OFFERS'           => 'N',
];

/* ─────────────────────────────────────────────────────
   БЕЙДЖИ / СТИКЕРЫ (Хит, Новинка, Акция)
   ───────────────────────────────────────────────────── */
$stickersProp = $arParams["STIKERS_PROP"] ?: "HIT";
$stickers     = CNext::GetItemStickers($arResult["PROPERTIES"][$stickersProp]);

$saleSticker = ($arParams["SALE_STIKER"] && $arResult["PROPERTIES"][$arParams["SALE_STIKER"]]["VALUE"])
    ? $arResult["PROPERTIES"][$arParams["SALE_STIKER"]]["VALUE"]
    : '';

/* ─────────────────────────────────────────────────────
   ГАЛЕРЕЯ — все фото + логика гарантии
   ─────────────────────────────────────────────────────
   При нечётном числе карточек (фото + гарантия) первое фото занимает всю ширину.
   Гарантия всегда завершает галерею.
   ───────────────────────────────────────────────────── */
$allPhotos = $isGiftCertificate ? $giftGallery : ($arResult['MORE_PHOTO'] ?: []);
if (empty($allPhotos) && !empty($arResult['DETAIL_PICTURE'])) {
    $allPhotos = [[
        'SRC'   => CFile::GetPath($arResult['DETAIL_PICTURE']),
        'ALT'   => $arResult['NAME'],
        'TITLE' => '',
    ]];
}

$wideFirstPhoto = $allPhotos && (count($allPhotos) + 1) % 2 !== 0;
$firstPhotoKey = array_key_first($allPhotos);

// ПУТЬ К КАРТИНКЕ ГАРАНТИИ — поправьте под себя, если файл в другом месте
$garantyImg = SITE_TEMPLATE_PATH . '/images/garanty.png';

/* ─────────────────────────────────────────────────────
   АРТИКУЛ + ЛЕЙБЛ КОЛЛЕКЦИИ
   ───────────────────────────────────────────────────── */
$article     = $arResult['DISPLAY_PROPERTIES']['CML2_ARTICLE']['VALUE'] ?? $arResult['ID'];
$sectionId = (int)($arResult['IBLOCK_SECTION_ID'] ?? $arResult['SECTION']['ID'] ?? 0);
$section   = $sectionId ? (collections()['BY_ID'][$sectionId] ?? null) : null;

$sectionName = $section['NAME'] ?? '';
$sectionUrl  = $section['URL']  ?? '';
?>

<?
require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/catalog-data.php';
$catalogProduct = null;
if (function_exists('catalogNormalizeItems')) {
    $normalized     = catalogNormalizeItems([$arResult], $arParams);
    $catalogProduct = $normalized[0] ?? null;
}
$offerSizes = $catalogProduct['SIZES'] ?? [];
$offerBasketHtml = [];
$selectedOfferId = 0;
if ($offerSizes) {
    $offersById = array_column($arResult['OFFERS'], null, 'ID');
    foreach ($offerSizes as $size) {
        $id = (int)$size['id'];
        if (empty($offersById[$id]['CAN_BUY']) || $size['price_num'] <= 0) continue;
        $basketOffer = $offersById[$id];
        $basketOffer['IS_OFFER'] = 'Y';
        $basketData = CNext::GetAddToBasketArray(
            $basketOffer,
            CNext::GetTotalCount($basketOffer, $arParams),
            $arParams['DEFAULT_COUNT'],
            $arParams['BASKET_URL'],
            true,
            $arItemIDs['ALL_ITEM_IDS'],
            'btn-lg w_icons',
            $arParams
        );
        if (!empty($basketData['HTML'])) $offerBasketHtml[$id] = $basketData['HTML'];
    }
    $selectedOfferId = (int)array_key_first($offerBasketHtml);
}
?>

<script type="text/javascript">
setViewedProduct(<?=$arResult['ID']?>, <?=CUtil::PhpToJSObject($arViewedData, false)?>);
</script>
<script>
$(document).ready(function(){
    if (typeof setStatusButton === 'function') setStatusButton();
});
</script>

<?
/* ───── Хлебные крошки ───── */
$breadcrumbs   = [];

if ($sectionId && !$isGiftCertificate) {
    $breadcrumbs[] = ['NAME' => 'Каталог цветов', 'URL' => SITE_DIR . 'catalog/all/'];

    $navChain = CIBlockSection::GetNavChain(
        $arResult['IBLOCK_ID'],
        $sectionId,
        ['ID', 'NAME', 'CODE']
    );
    $url = SITE_DIR . 'catalog/';
    while ($nav = $navChain->Fetch()) {
        if (strlen($nav['CODE'])) {
            $url .= $nav['CODE'] . '/';
        }
        $breadcrumbs[] = [
            'NAME' => $nav['NAME'],
            'URL'  => $url,
        ];
    }
}

$breadcrumbs[] = ['NAME' => $arResult['NAME'], 'URL' => ''];

/* ── Статус наличия ── */
$availability = 'in-stock';
$availabilityText = 'в наличии';

if (empty($arResult['CAN_BUY'])) {
    /* Нельзя купить: либо под заказ, либо нет */
    if ($arAddToBasketData['ACTION'] === 'SUBSCRIBE') {
        $availability     = 'out-of-stock';
        $availabilityText = 'нет в наличии';
    } else {
        $availability     = 'on-order';
        $availabilityText = 'под заказ';
    }
} elseif ((float)($arResult['CATALOG_QUANTITY'] ?? 0) > 0
          && (float)$arResult['CATALOG_QUANTITY'] <= 3) {
    #$availability     = 'low-stock';
    #$availabilityText = 'Осталось мало';
}
?>

<?$APPLICATION->IncludeFile(
    SITE_TEMPLATE_PATH . '/include/blocks/breadcrumbs.php',
    [
        'ITEMS'     => $breadcrumbs,
    ],
    ['MODE' => 'php', 'NAME' => 'Хлебные крошки']
);?>

<section class="section-product<?=$isGiftCertificate ? ' section-gift-certificate' : ''?>" data-product-scroll>
    <div class="container grid-gap">
        <div class="product-images slider dots desktop-deny" data-mobile='{"slidesToShow":1,"infinite":false}'>
            <?if ($stickers || $saleSticker):?>
                <div class="stickers">
                    <?if (!empty($stickers)):?>
                        <div class="ui badge <?=htmlspecialcharsbx($stickers[0]['CLASS'])?>"><?=$stickers[0]['VALUE']?></div>
                    <?endif;?>
                    <?if ($saleSticker):?>
                        <div class="ui badge sale"><?=$saleSticker?></div>
                    <?endif;?>
                </div>
            <?endif?>
            <button type="button" class="product-gallery-favorite<?=$isWished ? ' added' : ''?>"
                    data-wish data-item="<?=$arResult['ID']?>" data-iblock="<?=$arResult['IBLOCK_ID']?>"
                    title="<?=$isWished ? 'Удалить из избранного' : 'Добавить в избранное'?>"
                    aria-label="<?=$isWished ? 'Удалить из избранного' : 'Добавить в избранное'?>"
                    aria-pressed="<?=$isWished ? 'true' : 'false'?>">
                <svg class="icon" aria-hidden="true" fill="none"><use href="#icon-heart"></use></svg>
                <img src="<?=htmlspecialcharsbx($templateFolder)?>/mobile-gallery-heart.svg" width="14" height="14" alt="">
            </button>
            <div class="grid per2 ar-items items">
                <?if ($allPhotos):?>
                    <?foreach ($allPhotos as $i => $photo):?>
                        <div class="product-image item<?=$wideFirstPhoto && $i === $firstPhotoKey ? ' product-image--wide' : ''?>">
                            <div class="im cover">
                                <img src="<?=htmlspecialcharsbx(($photo['BIG']['src'] ?? '') ?: $photo['SRC'])?>"
                                     alt="<?=htmlspecialcharsbx($photo['ALT'] ?: $arResult['NAME'])?>"
                                     title="<?=htmlspecialcharsbx($photo['TITLE'])?>">
                            </div>
                        </div>
                    <?endforeach;?>
                <?else:?>
                    <div class="product-image item">
                        <div class="im cover">
                            <img src="<?=SITE_TEMPLATE_PATH?>/images/no_photo_medium.png" alt="<?=htmlspecialcharsbx($arResult['NAME'])?>">
                        </div>
                    </div>
                <?endif;?>

                <div class="product-image item">
                    <?if ($isGiftCertificate):?>
                        <?include $giftDirectory . 'guarantee.php';?>
                    <?else:?>
                	<div class="im cover">
                    	<img src="<?=$garantyImg?>" alt="Соберем бережно, доставим свежим">
                    </div>
                    <?endif;?>
                </div>
            </div>

        </div>

		<div class="mb-navigation mobile-only">
			<?if ($isGiftCertificate):?>
                <a href="<?=SITE_DIR?>catalog/all/" class="flex ui meta">
                    <svg class="icon s" aria-hidden="true"><use href="#icon-arrs"></use></svg>
                    <span>Каталог</span>
                </a>
			<?elseif ($sectionName && $sectionUrl):?>
		        <a href="<?=htmlspecialcharsbx($sectionUrl)?>" class="flex ui meta">
					<svg class="icon s"><use href="#icon-arrs"></use></svg>
					<span><?=$sectionName?></span>
				</a>
		    <?endif;?>
		</div>

        <div class="product-block">
            <h1 class="display page" data-product-title><?=htmlspecialcharsbx(typographQuotes($arResult['~NAME'] ?? $arResult['NAME']))?></h1>
            <div class="product-info flex">
				<div class="flex-grow">
					<?if ($isGiftCertificate):?>
                        <span class="label beige"><?=htmlspecialcharsbx($arResult['~PREVIEW_TEXT'] ?? $arResult['PREVIEW_TEXT'])?></span>
					<?elseif ($sectionName && $sectionUrl):?>
				        <a href="<?=htmlspecialcharsbx($sectionUrl)?>"
				           class="label beige"><?=typographQuotes($sectionName)?></a>
				    <?elseif ($sectionName):?>
				        <span class="label beige"><?=typographQuotes($sectionName)?></span>
				    <?endif;?>
				</div>
                
                <div class="body caption nowrap"><?=$availabilityText?></div>
                <?if ($article):?>
                    <div class="label default nowrap">арт. <?=$article?></div>
                <?endif;?>

				<button type="button"
					class="share flex center"
			        aria-label="Поделиться ссылкой"
			        aria-pressed="false">
				    <svg class="icon" viewBox="0 0 24 24" fill="none">
						<path d="M9 13.5L15 16.5M15 7.5L9 10.5M18 21C16.3431 21 15 19.6569 15 18C15 16.3431 16.3431 15 18 15C19.6569 15 21 16.3431 21 18C21 19.6569 19.6569 21 18 21ZM6 15C4.34315 15 3 13.6569 3 12C3 10.3431 4.34315 9 6 9C7.65685 9 9 10.3431 9 12C9 13.6569 7.65685 15 6 15ZM18 9C16.3431 9 15 7.65685 15 6C15 4.34315 16.3431 3 18 3C19.6569 3 21 4.34315 21 6C21 7.65685 19.6569 9 18 9Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</button>
				<button type="button"
			        class="fav flex desktop-only center<?=$isWished ? ' added' : ''?>"
			        data-wish
			        data-item="<?=$arResult['ID']?>"
			        data-iblock="<?=$arResult['IBLOCK_ID']?>"
			        title="<?=$isWished ? 'Удалить из избранного' : 'Добавить в избранное'?>"
			        aria-label="<?=$isWished ? 'Удалить из избранного' : 'Добавить в избранное'?>"
			        aria-pressed="<?=$isWished ? 'true' : 'false'?>">
				    <svg class="icon" aria-hidden="true" fill="none"><use href="#icon-heart"></use></svg>
				</button>

            </div>

            <div class="product-item">
                <div class="price flex space-between">
                    <?if ($offerSizes):?>
                    <p class="product-size-label heading s mobile-only">Размер букета</p>
                    <ul class="sizes" aria-label="Размер букета" role="list" data-product-id="<?=$arResult['ID']?>">
                        <?foreach ($offerSizes as $sizeName => $sizeData):?>
                            <?$selected = (int)$sizeData['id'] === $selectedOfferId;?>
                            <li>
                                <button type="button"
                                        class="<?=$selected ? 'active' : ''?>"
                                        aria-pressed="<?=$selected ? 'true' : 'false'?>"
                                        <?=isset($offerBasketHtml[(int)$sizeData['id']]) ? '' : 'disabled'?>
                                        data-offer-id="<?=$sizeData['id']?>"
                                        data-price="<?=htmlspecialcharsbx($sizeData['price'])?>">
                                    <?=htmlspecialcharsbx($sizeName)?>
                                </button>
                                <span class="product-size-price data price-s mobile-only"><?=htmlspecialcharsbx($sizeData['price'])?></span>
                            </li>
                        <?endforeach;?>
                    </ul>
                    <?endif;?>

                    <div class="data price-l">
					    <?
					    $min_price_id = null;
					    $arCurPriceType = current($arResult['PRICE_MATRIX']['COLS'] ?? []);
					    if ($arCurPriceType) {
					        $min_price_id = $arCurPriceType['ID'] ?? null;
					    }
					    if (!$min_price_id && !empty($arResult['MIN_PRICE']['PRICE_ID'])) {
					        $min_price_id = $arResult['MIN_PRICE']['PRICE_ID'];
					    }

					    if (isset($arResult['PRICE_MATRIX']) && $arResult['PRICE_MATRIX']) {
					        echo CNext::showPriceMatrix($arResult, $arParams, $strMeasure, $arAddToBasketData);
					    } else {
					        \Aspro\Functions\CAsproItem::showItemPrices(
					            $arParams,
					            $arResult["PRICES"] ?? [],
					            $strMeasure,
					            $min_price_id,
					            ($arParams["SHOW_DISCOUNT_PERCENT_NUMBER"] == "Y" ? "N" : "Y")
					        );
					    }
					    ?>
					</div>
                </div>
                <?if ($isGiftCertificate):?>
                <div class="body caption">Сертификат действует до 31.12.27</div>
                <?endif?>

                <div class="buy">
				    <div class="counter_wrapp">
				        <?
				        $basketHtmls = $offerBasketHtml ?: [0 => $arAddToBasketData['HTML'] ?? ''];
				        $basketClassFrom = ['btn btn-default', 'btn-lg', 'w_icons', 'transition_bg', 'class="more_text"', '>В корзину<'];
				        $basketClassTo = ['button l beige', '', '', '', 'class="more_text body s center"', '>Положить в корзину<'];
				        ?>
				        <?if ($offerBasketHtml):?>
				            <div id="<?=$arItemIDs["ALL_ITEM_IDS"]['BASKET_ACTIONS']?>">
				                <?foreach ($basketHtmls as $offerId => $basketHtml):?>
				                    <div class="button_block" data-offer-basket="<?=$offerId?>" <?=$offerId === $selectedOfferId ? '' : 'hidden'?>>
				                        <?=str_replace($basketClassFrom, $basketClassTo, $basketHtml)?>
				                    </div>
				                <?endforeach;?>
				            </div>
				        <?elseif ($basketHtmls[0]):?>
				            <div id="<?=$arItemIDs["ALL_ITEM_IDS"]['BASKET_ACTIONS']?>" class="button_block">
				                <?=str_replace($basketClassFrom, $basketClassTo, $basketHtmls[0])?>
				            </div>
				        <?else:?>
				            <button type="button" class="button l beige" disabled>Нет в наличии</button>
				        <?endif;?>
				    </div>

				    <?/* "Купить сейчас" — отдельно, см. ниже */?>
				    <?if ($arAddToBasketData["ACTION"] == "ADD" && $arAddToBasketData["CAN_BUY"]):?>
				        <?$this->addExternalJs(SITE_TEMPLATE_PATH . '/js/jqModal.min.js');?>
				        <?$this->addExternalCss(SITE_TEMPLATE_PATH . '/css/one-click.css');?>
				        <div class="fast ui l center">
				            <a href="javascript:void(0)"
				               class="link-slide underline one_click"
				               data-one-click-popup
				               data-item="<?=$arResult["ID"]?>"
				               data-iblockID="<?=$arParams["IBLOCK_ID"]?>"
				               data-quantity="<?=$arAddToBasketData["MIN_QUANTITY_BUY"]?>"
				               onclick="oneClickBuy('<?=$arResult["ID"]?>', '<?=$arParams["IBLOCK_ID"]?>', this)">
				                <span>Купить сейчас</span>
				            </a>
				        </div>
				    <?endif;?>
				</div>
            </div>

            <?if ($isGiftCertificate):?>
                <div class="product-item">
                    <?$giftAccordion = $giftTabs; $giftAnswerSize = 's'; include $giftDirectory . 'accordion.php';?>
                </div>
            <?else:?>
            <?$APPLICATION->IncludeFile(
                SITE_TEMPLATE_PATH . '/include/product/product-set.php',
                ['RESULT' => $arResult],
                ['MODE' => 'php', 'NAME' => 'Сеты «добавить к заказу»']
            );?>

			<?$APPLICATION->IncludeFile(
			    SITE_TEMPLATE_PATH . '/include/product/product-tab.php',
			    [
			    	'MODE' => 'php',
			    	'NAME' => 'Аккордеон карточки',
					'RESULT' => $arResult,
					'PARAMS' => $arParams,
			    ]
			);?>
            <?endif;?>

			<?$APPLICATION->IncludeFile(
			    SITE_TEMPLATE_PATH . '/include/product/feedback.php',
			    [],
			    ['MODE' => 'php', 'NAME' => 'Нужна помощь с выбором']
			);?>

        </div>
    </div>
</section>

<?
$buyBarPhoto = $allPhotos[$firstPhotoKey]['BIG']['src'] ?? $allPhotos[$firstPhotoKey]['SRC'] ?? '';
if ($buyBarPhoto === '') {
    $buyBarPhoto = SITE_TEMPLATE_PATH . '/images/no_photo_medium.png';
}
?>
<div class="product-buy-bar" data-product-buy-bar aria-hidden="true" inert>
    <img class="product-buy-bar__photo" src="<?=htmlspecialcharsbx($buyBarPhoto)?>" width="72" height="72" alt="">
    <?if ($offerSizes):?>
        <button type="button" class="product-buy-bar__size data size" aria-label="Размер букета"
                aria-controls="product-size-sheet" aria-haspopup="dialog" aria-expanded="false">
            <span data-current-size></span>
            <img src="<?=htmlspecialcharsbx($templateFolder)?>/mobile-size-chevron.svg" width="16" height="16" alt="">
        </button>
    <?endif;?>
    <button type="button" class="button beige product-buy-bar__buy" data-product-buy disabled></button>
</div>
<?if ($offerSizes):?>
    <dialog id="product-size-sheet" class="product-size-sheet" aria-labelledby="product-size-sheet-title">
        <h2 id="product-size-sheet-title" class="heading s">Размер букета</h2>
        <div class="product-size-sheet__options"></div>
    </dialog>
<?endif;?>

<?$APPLICATION->IncludeFile(
    SITE_TEMPLATE_PATH . '/include/blocks/advantages.php',
    ['SLIDER' => true, 'CARDS' => $giftAdvantages ?? null],
    ['MODE' => 'php', 'NAME' => 'Преимущества']
);?>

<?if ($isGiftCertificate):?>
    <?include $giftDirectory . 'details.php';?>
<?else:?>
<?$APPLICATION->IncludeFile(
    SITE_TEMPLATE_PATH . '/include/product/product-description.php',
    ['RESULT' => $arResult],
    ['MODE' => 'php', 'NAME' => 'Описание товара']
);?>

<?$this->addExternalCss(SITE_TEMPLATE_PATH . '/css/product-care.css');?>
<?$APPLICATION->IncludeFile(
    SITE_TEMPLATE_PATH . '/include/product/product-care.php',
    [],
    ['MODE' => 'php', 'NAME' => 'Уход за букетом']
);?>

<?$APPLICATION->IncludeFile(
    SITE_TEMPLATE_PATH . '/include/product/special-offer.php',
    [],
    ['MODE' => 'php', 'NAME' => 'Специальные предложения']
);?>
<?endif;?>

<?$APPLICATION->IncludeFile(
    SITE_TEMPLATE_PATH . '/include/product/product-associated.php',
    ['RESULT' => $arResult],
    ['MODE' => 'php', 'NAME' => 'Вам подойдет']
);?>

<?$APPLICATION->IncludeFile(
    SITE_TEMPLATE_PATH . '/include/product/product-viewed.php',
    ['RESULT' => $arResult],
    ['MODE' => 'php', 'NAME' => 'Вы недавно смотрели']
);?>

<script type="text/javascript">
BX.message({
    ADD_ERROR_BASKET: '<?=GetMessage("ADD_ERROR_BASKET")?>',
    ADD_ERROR_COMPARE: '<?=GetMessage("ADD_ERROR_COMPARE")?>',
    ONE_CLICK_BUY:    '<?=GetMessage("ONE_CLICK_BUY")?>',
    SITE_ID:          '<?=SITE_ID?>'
});
</script>

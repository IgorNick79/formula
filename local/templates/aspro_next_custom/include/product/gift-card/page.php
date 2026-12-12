<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

require __DIR__ . '/content.php';
$giftTabs['Доставка и оплата'] = 'Привезём сертификат в фирменном конверте по Санкт-Петербургу до 23:00, отдельно или вместе с букетом. Способ оплаты можно согласовать с менеджером.';
$giftSteps['Оформите заказ'] = 'Нажмите «Заказать сертификат» и оставьте номер телефона. Менеджер перезвонит и поможет оформить заказ.';
$giftQuestions['Можно ли совместить со скидкой или промокодом?'] = 'Скидка по сертификату не суммируется с другими акциями и промокодами.';

$templateAssets = \Bitrix\Main\Page\Asset::getInstance();
$catalogTemplate = SITE_TEMPLATE_PATH . '/components/bitrix/catalog.element/main5';
$giftAssets = SITE_TEMPLATE_PATH . '/include/product/gift-card';
$templateAssets->addCss($catalogTemplate . '/style.css');
$templateAssets->addCss($giftAssets . '/style.css');
$templateAssets->addJs($giftAssets . '/accordion.js');
$giftTitle = 'Подарочный сертификат';

$APPLICATION->IncludeFile(
    SITE_TEMPLATE_PATH . '/include/blocks/breadcrumbs.php',
    ['ITEMS' => [['NAME' => $giftTitle, 'URL' => '']]],
    ['MODE' => 'php', 'NAME' => 'Хлебные крошки']
);
?>
<section class="section-product section-gift-certificate">
    <div class="container grid-gap">
        <div class="product-images slider dots desktop-deny" data-mobile='{"slidesToShow":1,"infinite":false}'>
            <div class="grid per2 ar-items items">
                <?php foreach ($giftGallery as $photo): ?>
                    <div class="product-image item">
                        <div class="im cover">
                            <img src="<?=htmlspecialcharsbx($photo['SRC'])?>" alt="<?=htmlspecialcharsbx($photo['ALT'])?>">
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="product-image item"><?php include __DIR__ . '/guarantee.php'; ?></div>
            </div>
        </div>
        <div class="mb-navigation mobile-only">
            <a href="<?=SITE_DIR?>catalog/all/" class="flex ui meta">
                <svg class="icon s" aria-hidden="true"><use href="#icon-arrs"></use></svg>
                <span>Каталог</span>
            </a>
        </div>
        <div class="product-block">
            <h1 class="display page"><?=$giftTitle?></h1>
            <div class="product-item">
                <div class="price flex space-between">
                    <div class="data price-l">5&nbsp;000 ₽</div>
                </div>
                <div class="body caption">Сертификат действует до 31.12.27</div>
                <div class="buy">
                    <button class="button l beige" type="button" data-popup="callback">Заказать сертификат</button>
                </div>
            </div>
            <div class="product-item">
                <?php $giftAccordion = $giftTabs; $giftAnswerSize = 's'; include __DIR__ . '/accordion.php'; ?>
            </div>
            <?php $APPLICATION->IncludeFile(
                SITE_TEMPLATE_PATH . '/include/product/feedback.php',
                [],
                ['MODE' => 'php', 'NAME' => 'Нужна помощь с выбором']
            ); ?>
        </div>
    </div>
</section>
<?php
$APPLICATION->IncludeFile(
    SITE_TEMPLATE_PATH . '/include/blocks/advantages.php',
    ['SLIDER' => true, 'CARDS' => $giftAdvantages],
    ['MODE' => 'php', 'NAME' => 'Преимущества']
);
include __DIR__ . '/details.php';

<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$this->setFrameMode(true);
require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/promotion.php';

$name = (string)($arResult['~NAME'] ?? $arResult['NAME']);
$saleUrl = SITE_DIR . 'sale/';
$expired = $arParams['PROMOTION_EXPIRED'] === 'Y';
$period = formulaPromotionPeriod($arResult);
$end = MakeTimeStamp($arResult['DATE_ACTIVE_TO'] ?? $arResult['ACTIVE_TO'] ?? '');
$preview = formulaPromotionDescription($arResult);
$terms = trim((string)($arResult['DETAIL_TEXT'] ?? ''));
$replacePreview = $preview === '';
if ($replacePreview && $terms !== '') {
    $preview = trim(html_entity_decode(strip_tags($terms), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if (mb_strlen($preview) <= 220) $terms = '';
}
if ($terms === '' && mb_strlen($preview) > 220) {
    $terms = nl2br(htmlspecialcharsbx($preview));
    $replacePreview = true;
}
if ($replacePreview && mb_strlen($preview) > 220) {
    $preview = rtrim(mb_substr($preview, 0, 217)) . '…';
}
?>
<article class="promotion-detail">
    <section class="section-image indent-null<?= $expired ? ' inactive' : '' ?>">
        <div class="wrap">
            <div class="block round-clip tone">
                <div class="im gradient cover"><img src="<?= htmlspecialcharsbx(formulaPromotionImage($arResult, true)) ?>" alt=""></div>
                <div class="text">
                    <?php if ($period !== '' || $expired): ?>
                        <div class="action-date label strong">
                            <span><?= htmlspecialcharsbx(implode(' · ', array_filter([$period, $expired ? 'Акция завершена' : '']))) ?></span>
                        </div>
                    <?php endif; ?>
                    <h1 class="display page"><?= htmlspecialcharsbx($name) ?></h1>
                </div>
            </div>
        </div>
    </section>

    <?php $APPLICATION->IncludeFile(SITE_TEMPLATE_PATH . '/include/blocks/breadcrumbs.php', [
        'ITEMS' => [
            ['NAME' => 'Акции', 'URL' => $saleUrl],
            ['NAME' => htmlspecialcharsbx($name)],
        ],
    ], ['MODE' => 'php', 'SHOW_BORDER' => false]); ?>
    <nav class="promotion-back container mobile-only" aria-label="Хлебные крошки">
        <a class="ui meta" href="<?= htmlspecialcharsbx($saleUrl) ?>"><img src="<?= $templateFolder ?>/images/back-arrow.svg" alt="">Акции</a>
    </nav>

    <?php if (($expired && $end) || $preview !== '' || $terms !== ''): ?>
        <section class="promotion-terms wrap">
            <?php if ($expired && $end): ?>
                <div class="heading m beige">Акция закончилась <?= htmlspecialcharsbx(FormatDate('j F Y', $end)) ?> г.</div>
            <?php endif; ?>
            <?php if ($preview !== ''): ?>
                <div class="promotion-preview editorial m"><?= nl2br(htmlspecialcharsbx($preview)) ?></div>
            <?php endif; ?>
            <?php if ($terms !== ''): ?>
                <details<?= $replacePreview ? ' class="promotion-expanded-preview"' : '' ?>>
                    <summary class="ui l">
                        <span class="promotion-show">читать полные условия акции</span>
                        <span class="promotion-hide">свернуть условия акции</span>
                        <img src="<?= $templateFolder ?>/images/disclosure-arrow.svg" alt="">
                    </summary>
                    <div class="editorial m promotion-full"><?= $terms ?></div>
                </details>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php
    $filterName = 'formulaPromotionRelated';
    $savedFilter = $GLOBALS[$filterName] ?? null;
    $GLOBALS[$filterName] = [(array)$arParams['PROMOTION_REGION_FILTER'], '!ID' => (int)$arResult['ID']];
    try {
        $APPLICATION->IncludeComponent('bitrix:news.list', 'promotions', [
            'IBLOCK_TYPE' => $arParams['IBLOCK_TYPE'],
            'IBLOCK_ID' => $arParams['IBLOCK_ID'],
            'NEWS_COUNT' => 2,
            'FILTER_NAME' => $filterName,
            'SORT_BY1' => 'ACTIVE_FROM',
            'SORT_ORDER1' => 'DESC',
            'SORT_BY2' => 'SORT',
            'SORT_ORDER2' => 'ASC',
            'FIELD_CODE' => ['PREVIEW_TEXT', 'PREVIEW_PICTURE', 'DETAIL_PICTURE', 'DATE_ACTIVE_FROM', 'DATE_ACTIVE_TO'],
            'PROPERTY_CODE' => ['PERIOD'],
            'DETAIL_URL' => $arParams['DETAIL_URL'],
            'CHECK_DATES' => 'Y',
            'SET_TITLE' => 'N',
            'SET_BROWSER_TITLE' => 'N',
            'SET_META_KEYWORDS' => 'N',
            'SET_META_DESCRIPTION' => 'N',
            'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
            'DISPLAY_BOTTOM_PAGER' => 'N',
            'CACHE_TYPE' => $arParams['CACHE_TYPE'],
            'CACHE_TIME' => $arParams['CACHE_TIME'],
            'CACHE_FILTER' => 'Y',
            'CACHE_GROUPS' => 'Y',
            'PROMOTION_RELATED' => 'Y',
            'PROMOTION_EXPIRED' => $expired ? 'Y' : 'N',
        ], $component, ['HIDE_ICONS' => 'Y']);
    } finally {
        if ($savedFilter === null) unset($GLOBALS[$filterName]);
        else $GLOBALS[$filterName] = $savedFilter;
    }
    ?>
</article>

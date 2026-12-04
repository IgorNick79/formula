<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$this->setFrameMode(true);

require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/promotion.php';

$items = $arResult['ITEMS'];
if (!empty($arParams['PROMOTION_RELATED'])) {
    if (!$items) return;
    ?>
    <section class="section-actions promotion-related">
        <div class="container">
            <h2 class="heading l"><?= $arParams['PROMOTION_EXPIRED'] === 'Y' ? 'Не успели? <br class="mobile-only">Посмотрите на эти акции!' : 'Другие акции' ?></h2>
        </div>
        <div class="container grid per2 white">
            <?php foreach ($items as $item): ?>
                <?php require $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/blocks/promotion-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
    return;
}

$page = (int)($arResult['NAV_RESULT']->NavPageNomer ?? 1);
$featured = $page === 1 ? array_shift($items) : null;
?>
<div class="promotions">
    <section class="section-head indent-s">
        <div class="container grid-gap">
            <div class="block flex-column">
                <h1 class="display page">Акции</h1>
            </div>
        </div>
    </section>

    <?php if ($featured): ?>
        <?php $description = formulaPromotionDescription($featured); ?>
        <section class="section-image">
            <div class="container">
                <a class="block round-clip tone" href="<?= htmlspecialcharsbx($featured['DETAIL_PAGE_URL']) ?>">
                    <div class="im gradient cover"><img src="<?= htmlspecialcharsbx(formulaPromotionImage($featured, true)) ?>" alt=""></div>
                    <div class="text">
                        <?php if ($date = formulaPromotionPeriod($featured)): ?>
                            <div class="action-date label strong"><span><?= htmlspecialcharsbx($date) ?></span></div>
                        <?php endif; ?>
                        <h2 class="display page"><?= htmlspecialcharsbx($featured['~NAME']) ?></h2>
                        <?php if ($description !== ''): ?>
                            <div class="promotion-description body m"><?= nl2br(htmlspecialcharsbx($description)) ?></div>
                        <?php endif; ?>
                    </div>
                </a>
            </div>
        </section>
    <?php elseif (!$items): ?>
        <section class="container"><p class="body m">Сейчас акций нет.</p></section>
    <?php endif; ?>

    <?php foreach (array_chunk($items, 2) as $row): ?>
        <section class="section-actions">
            <div class="container grid per2 white">
                <?php foreach ($row as $item): ?>
                    <?php require $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/blocks/promotion-card.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <?php if ($arParams['DISPLAY_BOTTOM_PAGER'] && !empty($arResult['NAV_STRING'])): ?>
        <div class="container"><?= $arResult['NAV_STRING'] ?></div>
    <?php endif; ?>
</div>

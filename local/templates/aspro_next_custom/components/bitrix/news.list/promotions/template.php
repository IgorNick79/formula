<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$this->setFrameMode(true);

$picture = static function (array $item, bool $isBanner): string {
    $fields = $isBanner ? ['DETAIL_PICTURE', 'PREVIEW_PICTURE'] : ['PREVIEW_PICTURE', 'DETAIL_PICTURE'];
    foreach ($fields as $field) {
        $src = $item[$field]['SRC'] ?? '';
        if ($src !== '' && (strncmp($src, '/upload/', 8) !== 0 || is_file($_SERVER['DOCUMENT_ROOT'] . $src))) {
            return $src;
        }
    }
    return SITE_TEMPLATE_PATH . '/images/' . ($isBanner ? 'promo.webp' : 'image-3.webp');
};
$period = static function (array $item): string {
    $label = $item['PROPERTIES']['PERIOD']['~VALUE'] ?? '';
    if (is_string($label) && trim($label) !== '') return trim($label);
    $end = MakeTimeStamp($item['DATE_ACTIVE_TO'] ?? '');
    if ($end) return 'До ' . FormatDate('j F', $end);

    $start = MakeTimeStamp($item['DATE_ACTIVE_FROM'] ?? '');
    return $start ? 'С ' . FormatDate('j F Y', $start) : '';
};

$descriptionText = static function (array $item): string {
    $description = trim((string)($item['~PREVIEW_TEXT'] ?? ''));
    if (($item['PREVIEW_TEXT_TYPE'] ?? '') === 'html') {
        return trim(html_entity_decode(strip_tags($description), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
    return $description;
};

$items = $arResult['ITEMS'];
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
        <?php $description = $descriptionText($featured); ?>
        <section class="section-image">
            <div class="container">
                <a class="block round-clip tone" href="<?= htmlspecialcharsbx($featured['DETAIL_PAGE_URL']) ?>">
                    <div class="im gradient cover"><img src="<?= htmlspecialcharsbx($picture($featured, true)) ?>" alt=""></div>
                    <div class="text">
                        <?php if ($date = $period($featured)): ?>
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
                    <?php $description = $descriptionText($item); ?>
                    <a href="<?= htmlspecialcharsbx($item['DETAIL_PAGE_URL']) ?>" class="item round-clip ar">
                        <div class="im fill cover"><img src="<?= htmlspecialcharsbx($picture($item, false)) ?>" alt="" loading="lazy"></div>
                        <div class="flex-column">
                            <?php if ($date = $period($item)): ?>
                                <div class="action-date label strong"><span><?= htmlspecialcharsbx($date) ?></span></div>
                            <?php endif; ?>
                            <div class="display m"><?= htmlspecialcharsbx($item['~NAME']) ?></div>
                            <?php if ($description !== ''): ?>
                                <div class="body legal muted"><?= nl2br(htmlspecialcharsbx($description)) ?></div>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <?php if ($arParams['DISPLAY_BOTTOM_PAGER'] && !empty($arResult['NAV_STRING'])): ?>
        <div class="container"><?= $arResult['NAV_STRING'] ?></div>
    <?php endif; ?>
</div>

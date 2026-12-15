<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$slides = [];
foreach ($arResult['ITEMS'] as $item) {
    $photo = $item['DETAIL_PICTURE']['SRC'] ?? '';
    if (!$photo) continue;
    $props = $item['PROPERTIES'];
    $url = trim($props['URL_STRING']['~VALUE'] ?? '') ?: trim($props['BUTTON1LINK']['~VALUE'] ?? '');
    if (!preg_match('~^(?:/(?!/)|https?://|#)~i', $url)) $url = '/catalog/all/';
    $slides[] = [
        'photo' => $photo,
        'mobile' => CFile::GetPath((int)($props['TABLET_IMAGE']['VALUE'] ?? 0)),
        'title' => strip_tags($item['~NAME']),
        'subtitle' => trim(strip_tags(preg_replace('~<br\s*/?>~i', "\n", $item['~PREVIEW_TEXT'] ?? ''))),
        'url' => $url,
        'blank' => ($props['TARGETS']['VALUE_XML_ID'] ?? '') === '_blank',
        'button' => trim($props['BUTTON1TEXT']['~VALUE'] ?? '') ?: 'Выбрать букет',
    ];
}
if (!$slides) {
    $slides[] = [
        'photo' => SITE_TEMPLATE_PATH . '/images/1.webp', 'mobile' => null,
        'title' => 'Роскошная комната цветов', 'url' => '/catalog/all/', 'blank' => false,
        'subtitle' => 'Сеты композиций в едином стиле: продуманные сочетания оттенков, фактур и настроений. Подберём цветовую гамму под ваш запрос и создадим композиции по индивидуальной идее.',
        'button' => 'Выбрать букет',
    ];
}
?>
<div class="item home-hero round-clip" role="region" aria-label="Баннеры">
    <?php foreach ($slides as $index => $slide): ?>
        <a class="home-slide grid-gap<?= $index === 0 ? ' is-active' : '' ?>" href="<?=htmlspecialcharsbx($slide['url'])?>"
           <?= $slide['blank'] ? 'target="_blank" rel="noopener"' : '' ?> <?= $index ? 'inert' : '' ?>>
            <picture class="home-photo">
                <?php if ($slide['mobile']): ?>
                    <source media="(max-width: 767px)" srcset="<?=htmlspecialcharsbx($slide['mobile'])?>">
                <?php endif; ?>
                <img src="<?=htmlspecialcharsbx($slide['photo'])?>" alt="" fetchpriority="<?= $index ? 'low' : 'high' ?>">
            </picture>
            <div class="home-copy">
                <div class="display xl"><?=htmlspecialcharsbx($slide['title'])?></div>
                <div class="home-description">
                    <div class="editorial m"><?=nl2br(htmlspecialcharsbx($slide['subtitle']), false)?></div>
                    <span class="button sm white"><?=htmlspecialcharsbx($slide['button'])?></span>
                </div>
            </div>
        </a>
    <?php endforeach; ?>
    <?php if (count($slides) > 1): ?>
        <?php foreach (['prev' => 'Предыдущий баннер', 'next' => 'Следующий баннер'] as $side => $label): ?>
            <button type="button" class="hotarea <?=$side?>" aria-label="<?=$label?>" hidden>
                <span class="arr <?=$side?>">
                    <svg aria-hidden="true" viewBox="0 0 64 64" fill="none">
                        <path d="M42.75 8.5L18.75 32.5L42.75 56.5" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
            </button>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

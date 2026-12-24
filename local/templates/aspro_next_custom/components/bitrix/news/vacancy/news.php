<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$this->setFrameMode(true);
$this->addExternalCss($templateFolder . '/style.css');
$this->addExternalJs($templateFolder . '/script.js');

$benefits = [
    ['flowers.webp', 'Свежие цветы', 'каждый день', 'Каждый день работаете с самыми свежими цветами и редкими сортами'],
    ['creative.webp', 'Место для', 'творчества', 'Кроме букетов из каталога, собираем индивидуальные заказы и оформляем события'],
    ['team-care.webp', 'Забота', 'о команде', 'Своевременная оплата, наставники рядом и обучение внутри команды'],
    ['history.webp', 'Компания', 'с историей', 'Работаем с 2006 года, два салона в центре города'],
];
?>
<div class="vacancy-page">
    <header class="vacancy-intro">
        <div class="vacancy-wrap">
            <a class="label beige" href="<?= SITE_DIR ?>company/">О компании</a>
            <h1 class="display page">Вакансии</h1>
            <p class="editorial l">Ищем тех, кто любит цветы так же, как и мы,<br class="vacancy-desktop-break">
                и хочет расти вместе с командой «Формулы букета».</p>
        </div>
    </header>
    <?php $APPLICATION->IncludeFile($arResult['FOLDER'] . 'index_inc.php', [], ['MODE' => 'html', 'NAME' => 'Текст страницы вакансий']); ?>
    <div class="vacancy-wrap vacancy-advantages" data-vacancy-advantages>
        <div class="vacancy-benefits" id="vacancy-benefits" tabindex="0" aria-label="Преимущества работы">
            <?php foreach ($benefits as [$image, $firstLine, $secondLine, $description]): ?>
                <article class="vacancy-benefit">
                    <img src="<?= $templateFolder ?>/images/<?= $image ?>" alt="" width="152" height="152">
                    <div class="vacancy-benefit-copy">
                        <h2 class="display s beige"><?= $firstLine ?><br><?= $secondLine ?></h2>
                        <p class="label"><?= $description ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="vacancy-benefit-dots" aria-label="Выбрать преимущество">
            <?php foreach ($benefits as $index => [, $firstLine, $secondLine]): ?>
                <button type="button" aria-controls="vacancy-benefits" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
                        aria-label="<?= $firstLine . ' ' . $secondLine ?>"></button>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    $listParams = array_intersect_key($arParams, array_flip([
        'IBLOCK_TYPE', 'IBLOCK_ID', 'NEWS_COUNT', 'SORT_BY1', 'SORT_ORDER1', 'SORT_BY2', 'SORT_ORDER2',
        'CHECK_DATES', 'CACHE_TYPE', 'CACHE_TIME', 'CACHE_GROUPS', 'CACHE_FILTER',
        'USE_PERMISSIONS', 'GROUP_PERMISSIONS', 'PAGER_TEMPLATE', 'DISPLAY_BOTTOM_PAGER',
        'PAGER_SHOW_ALWAYS', 'PAGER_DESC_NUMBERING', 'PAGER_DESC_NUMBERING_CACHE_TIME', 'PAGER_SHOW_ALL',
        'SHOW_DETAIL_LINK', 'FORM',
    ]));
    $APPLICATION->IncludeComponent('bitrix:news.list', 'formula_vacancy', $listParams + [
        'FIELD_CODE' => $arParams['LIST_FIELD_CODE'],
        'PROPERTY_CODE' => $arParams['LIST_PROPERTY_CODE'],
        'DETAIL_URL' => $arResult['FOLDER'] . $arResult['URL_TEMPLATES']['detail'],
        'INCLUDE_SUBSECTIONS' => 'Y',
        'PAGER_TITLE' => 'Вакансии',
        'SET_TITLE' => 'N',
        'ADD_SECTIONS_CHAIN' => 'N',
    ], $component);
    ?>
</div>

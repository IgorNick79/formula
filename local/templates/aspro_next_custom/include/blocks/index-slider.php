<?
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

// Подключаем логику нормализации и рендера карточек
if (!function_exists('catalogNormalizeItems')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/catalog-data.php';
}
if (!function_exists('renderCatalogItem')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/catalog-render.php';
}

$items    = isset($ITEMS)    && is_array($ITEMS)    ? $ITEMS    : [];
$title    = isset($TITLE)    ? $TITLE    : '';
$link     = isset($LINK)     ? $LINK     : '';
$linkText = isset($LINK_TEXT) ? $LINK_TEXT : 'смотреть все';
$slides   = isset($SLIDES_TO_SHOW) ? (int)$SLIDES_TO_SHOW : 4;
$extraCls = isset($CLASS) ? ' ' . $CLASS : '';

if (!$items) return;

// Нормализуем товары (получаем размеры, цены, бейджи и т.д.)
$normalizedItems = catalogNormalizeItems($items, []);
if (!$normalizedItems) return;

// Уникальный ID для инициализации конкретного слайдера
$uid = 'slider_' . substr(md5($title . $link . $slides), 0, 8);
?>

<section class="section-catalog<?=$extraCls?>">
    <div class="wrap">
        <div class="slider mobile-deny" id="<?=$uid?>" data-settings='{"slidesToShow":<?=$slides?>}'>
            <div class="block-head flex">
                <?if ($title):?>
                    <div class="heading l flex-grow"><?=htmlspecialcharsbx($title)?></div>
                <?endif;?>
                <?if ($link && $linkText):?>
                    <div class="all-link ui l">
                        <a href="<?=htmlspecialcharsbx($link)?>" class="link-slide underline">
                            <span><?=htmlspecialcharsbx($linkText)?></span>
                        </a>
                    </div>
                <?endif;?>
                <button type="button" class="arr flex center prev" aria-label="Предыдущий слайд">
                    <svg class="icon" aria-hidden="true"><use href="#icon-arr"></use></svg>
                </button>
                <button type="button" class="arr flex center next" aria-label="Следующий слайд">
                    <svg class="icon" aria-hidden="true"><use href="#icon-arr"></use></svg>
                </button>
            </div>

            <!-- Обертка для слайдера. Внутри рендерим карточки через renderCatalogItem -->
            <div class="catalog items">
                <?foreach ($normalizedItems as $arItem):?>
                    <?renderCatalogItem($arItem, ['SHOW_SIZES' => true]);?>
                <?endforeach;?>
            </div>
        </div>
    </div>
</section>
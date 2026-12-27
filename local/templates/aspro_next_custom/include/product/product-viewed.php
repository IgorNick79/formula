<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$arResult = is_array($arParams['RESULT'] ?? null) ? $arParams['RESULT'] : [];
$currentId = (int)($arResult['ID'] ?? 0);
$limit = 3; // сколько показывать (как в статике)

/* ── Читаем cookie, которую пишет setViewedProduct ── */
$cookieKey = 'NEXT_VIEWED_ITEMS_' . SITE_ID;
$viewedIds = [];

if (!empty($_COOKIE[$cookieKey])) {
    $decoded = json_decode((string)$_COOKIE[$cookieKey], true);
    if (is_array($decoded) && $decoded) {
        // cookie: { "PRODUCT_ID": [timestamp, picture_id], ... }
        // сортируем свежие первыми
        uasort($decoded, static function ($a, $b) {
            return ((int)($b[0] ?? 0)) <=> ((int)($a[0] ?? 0));
        });

        foreach (array_keys($decoded) as $id) {
            $id = (int)$id;
            if ($id > 0 && $id !== $currentId) {
                $viewedIds[] = $id;
            }
        }
    }
}

if (!$viewedIds) return;

$viewedIds = array_slice($viewedIds, 0, $limit);

/* ── Тянем актуальные данные из БД ── */
\Bitrix\Main\Loader::includeModule('iblock');
\Bitrix\Main\Loader::includeModule('catalog');

$rs = \CIBlockElement::GetList(
    ['SORT' => 'ASC'],
    ['ID' => $viewedIds, 'IBLOCK_ID' => 18, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y'],
    false,
    false,
    ['*']
);

$photos = array_fill_keys($viewedIds, []);
CIBlockElement::GetPropertyValuesArray($photos, 18, ['ID' => $viewedIds], ['CODE' => ['MORE_PHOTO']]);
$items = [];
while ($ob = $rs->GetNextElement()) {
    $el = $ob->GetFields();
    $imgId = $el['PREVIEW_PICTURE'] ?: $el['DETAIL_PICTURE'];
    $img = $imgId ? \CFile::GetPath($imgId) : SITE_TEMPLATE_PATH . '/images/no_photo_medium.png';
    $hover = '';
    foreach ((array)($photos[$el['ID']]['MORE_PHOTO']['VALUE'] ?? []) as $photoId) {
        if (!$photoId || (int)$photoId === (int)$imgId) continue;
        $preview = CFile::ResizeImageGet((int)$photoId, ['width' => 600, 'height' => 600], BX_RESIZE_IMAGE_EXACT);
        if (empty($preview['src'])) continue;
        $hover = $preview['src'];
        break;
    }

    $price = 0;
    $opt = \CCatalogProduct::GetOptimalPrice($el['ID'], 1, [], 'N', [], SITE_ID);
    if (!empty($opt['RESULT_PRICE']['DISCOUNT_PRICE'])) {
        $price = (float)$opt['RESULT_PRICE']['DISCOUNT_PRICE'];
    } elseif (!empty($opt['DISCOUNT_PRICE'])) {
        $price = (float)$opt['DISCOUNT_PRICE'];
    } elseif (!empty($opt['PRICE'])) {
        $price = (float)$opt['PRICE'];
    }

    $sectionId = (int)$el['IBLOCK_SECTION_ID'];
    $section = $sectionId && function_exists('collections')
        ? (collections()['BY_ID'][$sectionId] ?? null)
        : null;

    $items[$el['ID']] = [
        'ID'         => (int)$el['ID'],
        'NAME'       => typographQuotes($el['~NAME'] ?? $el['NAME']),
        'URL'        => $el['DETAIL_PAGE_URL'] ?: '#',
        'IMG'        => $img,
        'IMG_HOVER'  => $hover,
        'PRICE_HTML' => $price > 0 ? \CCurrencyLang::CurrencyFormat($price, 'RUB') : '',
        'SECTION'    => $section ? [
            'NAME' => $section['NAME'],
            'URL'  => $section['URL'],
        ] : null,
    ];
}

if (!$items) return;

/* Собираем в порядке $viewedIds (свежие первыми) */
$ordered = [];
foreach ($viewedIds as $id) {
    if (isset($items[$id])) $ordered[] = $items[$id];
}

if (!$ordered) return;
?>

<section class="section-soon">
    <div class="wrap">
        <div class="head-title heading l">Вы недавно смотрели</div>
        <div class="catalog items grid per3">
            <?foreach ($ordered as $item):?>
                <div class="item">
                    <div class="image ar round-clip">
                        <button type="button"
                                class="fav flex center"
                                data-wish
                                data-item="<?=$item['ID']?>"
                                aria-label="Добавить в избранное"
                                aria-pressed="false">
                            <svg class="icon s" aria-hidden="true" fill="none"><use href="#icon-heart"></use></svg>
                        </button>
                        <div class="im cover">
                            <a href="<?=htmlspecialcharsbx($item['URL'])?>">
                                <img src="<?=htmlspecialcharsbx($item['IMG'])?>"
                                     alt="<?=htmlspecialcharsbx($item['NAME'])?>"
                                     data-skip-moving="true">
                                <?if ($item['IMG_HOVER']):?>
                                    <picture class="viewed-alt fill">
                                        <source media="(min-width: 1000px) and (hover: hover) and (pointer: fine)"
                                                srcset="<?=htmlspecialcharsbx($item['IMG_HOVER'])?>">
                                        <img src="<?=htmlspecialcharsbx($item['IMG'])?>" alt="" loading="lazy" data-skip-moving="true">
                                    </picture>
                                <?endif?>
                            </a>
                        </div>
                    </div>
                    <div class="text flex-column">
                        <div class="heading card">
                            <a href="<?=htmlspecialcharsbx($item['URL'])?>"><?=htmlspecialcharsbx($item['NAME'])?></a>
                        </div>
                        <?if ($item['SECTION']):?>
                            <div class="label beige">
                                <a href="<?=htmlspecialcharsbx($item['SECTION']['URL'])?>"><?=$item['SECTION']['NAME']?></a>
                            </div>
                        <?endif;?>
                        <?if ($item['PRICE_HTML']):?>
                            <div class="data price-s"><?=$item['PRICE_HTML']?></div>
                        <?endif;?>
                    </div>
                </div>
            <?endforeach;?>
        </div>
    </div>
</section>

<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$arResult = is_array($arParams['RESULT'] ?? null) ? $arParams['RESULT'] : [];
$inPanel = ($arParams['PANEL'] ?? false) === true;
$ELEMENT_ID = (int)($arResult['ID'] ?? 0);
$LIMIT      = $inPanel ? 5 : 10;
$IBLOCK_ID  = 18;

\Bitrix\Main\Loader::includeModule('iblock');
\Bitrix\Main\Loader::includeModule('catalog');

$tabs = [
    'balls' => ['code' => 'vozdushnye_shary', 'label' => 'шары',     'items' => []],
    'cards' => ['code' => 'otkrytki',         'label' => 'открытку', 'items' => []],
    'vases' => ['code' => 'vazy',             'label' => 'вазу',     'items' => []],
];

$sectionIds = [];
$sections = \Bitrix\Iblock\SectionTable::getList([
    'select' => ['ID', 'CODE'],
    'filter' => ['=IBLOCK_ID' => $IBLOCK_ID, '=DEPTH_LEVEL' => 1, '@CODE' => array_column($tabs, 'code')],
]);
while ($section = $sections->fetch()) {
    $sectionIds[$section['CODE']] = (int)$section['ID'];
}

/* ── Цвета текущего товара ── */
$productColors = [];
$colorProp = $arResult['PROPERTIES']['COLOR_REF2'] ?? [];
if (!empty($colorProp['VALUE'])) {
    $vals = is_array($colorProp['VALUE']) ? $colorProp['VALUE'] : [$colorProp['VALUE']];
    $productColors = array_values(array_filter(array_map('strval', $vals)));
}

foreach ($tabs as $key => &$tab) {
    $sectionId = $sectionIds[$tab['code']] ?? null;
    if (!$sectionId) continue;
    $baseFilter = [
        'IBLOCK_ID'           => $IBLOCK_ID,
        'SECTION_ID'          => $sectionId,
        'INCLUDE_SUBSECTIONS' => 'Y',
        'ACTIVE'              => 'Y',
        'ACTIVE_DATE'         => 'Y',
    ];
    if ($ELEMENT_ID) {
        $baseFilter['!ID'] = $ELEMENT_ID;
    }
    if ($inPanel) {
        $baseFilter['CHECK_PERMISSIONS'] = 'Y';
        $baseFilter['CATALOG_AVAILABLE'] = 'Y';
    }

    $collectedIds = [];
    $items        = [];

    /* ── Проход 1: совпадающие по цвету ── */
    if ($productColors) {
        $colorFilter           = $baseFilter;
        $colorFilter['PROPERTY_COLOR_REF2'] = $productColors;

        $rsColor = \CIBlockElement::GetList(
            $inPanel ? ['SORT' => 'ASC', 'ID' => 'ASC'] : ['RAND' => 'RAND'],
            $colorFilter,
            false,
            ['nTopCount' => $LIMIT],
            ['ID']
        );
        while ($row = $rsColor->Fetch()) {
            $collectedIds[] = (int)$row['ID'];
        }
    }

    /* ── Проход 2: добираем остальными (если не хватило) ── */
    $need = $LIMIT - count($collectedIds);
    if ($need > 0) {
        $restFilter = $baseFilter;
        if ($collectedIds) {
            $restFilter['!ID'] = array_merge(
                [$ELEMENT_ID ?: 0],
                $collectedIds
            );
            $restFilter['!ID'] = array_filter($restFilter['!ID']);
        }

        $rsRest = \CIBlockElement::GetList(
            $inPanel ? ['SORT' => 'ASC', 'ID' => 'ASC'] : ['RAND' => 'RAND'],
            $restFilter,
            false,
            ['nTopCount' => $need],
            ['ID']
        );
        while ($row = $rsRest->Fetch()) {
            $collectedIds[] = (int)$row['ID'];
        }
    }

    if (!$collectedIds) continue;

    /* ── Загружаем полные данные по собранным ID (порядок сохраняем) ── */
    $rs = \CIBlockElement::GetList(
        ['SORT' => 'ASC'],
        [
            'IBLOCK_ID'   => $IBLOCK_ID,
            'ACTIVE'      => 'Y',
            'ACTIVE_DATE' => 'Y',
            'ID'          => $collectedIds,
        ],
        false,
        false,
        ['ID', 'NAME', 'CODE', 'IBLOCK_SECTION_ID', 'DETAIL_PAGE_URL',
         'PREVIEW_PICTURE', 'DETAIL_PICTURE']
    );

    $byId = [];
    while ($ob = $rs->GetNextElement()) {
        $el = $ob->GetFields();
        $el['PROPERTIES'] = $ob->GetProperties();  
        $byId[(int)$el['ID']] = $el;
    }

    foreach ($collectedIds as $pid) {
        if (!isset($byId[$pid])) continue;
        $el = $byId[$pid];

        $imgId = $el['PREVIEW_PICTURE'] ?: $el['DETAIL_PICTURE'];
        $img   = $imgId ? \CFile::GetPath($imgId) : SITE_TEMPLATE_PATH . '/images/no_photo_medium.png';
        $hoverId = (int)($el['PROPERTIES']['MORE_PHOTO']['VALUE'][0] ?? 0);
        $imgHover = $hoverId && $hoverId !== (int)$imgId ? \CFile::GetPath($hoverId) : '';

        $price = 0;
        $opt = \CCatalogProduct::GetOptimalPrice($el['ID'], 1, [], 'N', [], SITE_ID);
        if (!empty($opt['RESULT_PRICE']['DISCOUNT_PRICE'])) {
            $price = (float)$opt['RESULT_PRICE']['DISCOUNT_PRICE'];
        } elseif (!empty($opt['DISCOUNT_PRICE'])) {
            $price = (float)$opt['DISCOUNT_PRICE'];
        } elseif (!empty($opt['PRICE'])) {
            $price = (float)$opt['PRICE'];
        }
        if ($inPanel && ($price <= 0 || empty($el['DETAIL_PAGE_URL']))) continue;

        $displayName = $el['NAME'];
        $shortName   = $el['PROPERTIES']['SHORT_NAME']['VALUE'] ?? '';
        if (is_array($shortName)) {
            $shortName = reset($shortName) ?: '';
        }
        $shortName = trim((string)$shortName);
        if ($shortName !== '') {
            $displayName = $shortName;
        }

        $tab['items'][] = [
            'ID'         => (int)$el['ID'],
            'NAME'       => $displayName,
            'URL'        => $el['DETAIL_PAGE_URL'] ?: '#',
            'IMG'        => $img,
            'IMG_HOVER'  => $imgHover,
            'PRICE_HTML' => $price > 0 ? \CCurrencyLang::CurrencyFormat($price, 'RUB') : '',
        ];
    }
}
unset($tab);

$active = array_filter($tabs, static fn($t) => !empty($t['items']));
if (!$active) return;

$firstKey = array_key_first($active);
$basketIds = $arParams['BASKET_IDS'] ?? [];
?>

<div class="product-item product-set<?= $inPanel ? ' panel-addons' : '' ?>" data-addons<?= $inPanel ? ' data-panel-addons' : '' ?>>
    <div class="tab-nav flex center space-between">
        <div class="ui l flex">
            <span class="beige">Добавить:</span>
            <ul class="flex">
                <?foreach ($active as $key => $tab):?>
                    <li class="<?=($key === $firstKey ? 'active' : '')?>" data-tab="<?=htmlspecialcharsbx($key)?>">
                        <?=htmlspecialcharsbx($tab['label'])?>
                    </li>
                <?endforeach;?>
            </ul>
        </div>
    </div>

    <?foreach ($active as $key => $tab):?>
        <div class="tab-data<?= $inPanel ? '' : ' slider mobile-deny' ?>"
             <?if (!$inPanel):?>data-settings='{"slidesToShow":5, "slidesToScroll":5}'<?endif;?>
             data-tab-content="<?=htmlspecialcharsbx($key)?>"
             <?=($key !== $firstKey ? 'style="display:none"' : '')?>>
            <div class="items">
                <?foreach ($tab['items'] as $item):?>
                    <?$inBasket = $inPanel && in_array($item['ID'], $basketIds, true);?>
                    <div class="item">
                        <div class="im ar round-clip cover">
                            <a href="<?=htmlspecialcharsbx($item['URL'])?>">
                                <img src="<?=htmlspecialcharsbx($item['IMG'])?>"
                                     alt="<?=htmlspecialcharsbx($item['NAME'])?>"
                                     data-skip-moving="true">
                                <?if ($item['IMG_HOVER']):?>
                                    <picture class="img-hover fill">
                                        <source media="(min-width: 1000px) and (hover: hover) and (pointer: fine)"
                                                srcset="<?=htmlspecialcharsbx($item['IMG_HOVER'])?>">
                                        <img src="<?=htmlspecialcharsbx($item['IMG'])?>" alt="" loading="lazy" data-skip-moving="true">
                                    </picture>
                                <?endif?>
                            </a>
                            <?if ($item['PRICE_HTML']):?>
                                <button type="button" class="buy-set to-cart" title="Добавить к заказу"
                                        data-item="<?=(int)$item['ID']?>"
                                        data-iblockid="<?=$IBLOCK_ID?>"
                                        data-quantity="1"
                                        data-tab="<?=htmlspecialcharsbx($key)?>"
                                        aria-label="Добавить в заказ"
                                        aria-pressed="false"<?=$inBasket ? ' style="display: none;"' : ''?>>
                                    <svg class="icon s buy-set__plus" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M7.99512 2.25488C8.40923 2.25495 8.74505 2.59077 8.74512 3.00488V7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H8.74512V13.0049C8.74512 13.4191 8.40927 13.7548 7.99512 13.7549C7.5809 13.7549 7.24512 13.4191 7.24512 13.0049V8.75H3C2.58579 8.75 2.25 8.41421 2.25 8C2.25 7.58579 2.58579 7.25 3 7.25H7.24512V3.00488C7.24518 2.59072 7.58094 2.25488 7.99512 2.25488Z" fill="currentColor"/></svg>
                                    <svg class="buy-set__loader" width="20" height="4" viewBox="0 0 20 4" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <circle opacity="0.3" cx="2" cy="2" r="2" fill="white"/>
                                        <circle cx="10" cy="2" r="2" fill="white"/>
                                        <circle cx="18" cy="2" r="2" fill="white"/>
                                    </svg>
                                </button>
                                <button type="button" class="buy-set in-cart" title="Убрать из корзины"
                                        data-item="<?=(int)$item['ID']?>" aria-label="Убрать из корзины"
                                        style="display: none;">
                                    <svg class="icon s" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <path d="M12.6904 4.19238C12.9914 3.90783 13.4793 3.90783 13.7803 4.19238C14.0811 4.47694 14.0812 4.93815 13.7803 5.22266L6.84277 11.7793C6.83982 11.7822 6.83797 11.7862 6.83496 11.7891C6.53402 12.0735 6.04516 12.0734 5.74414 11.7891L2.23438 8.4707C1.93357 8.18614 1.93344 7.72492 2.23438 7.44043C2.53531 7.15595 3.0232 7.15608 3.32422 7.44043L6.28906 10.2432L12.6904 4.19238Z" fill="currentColor"/>
                                    </svg>
                                </button>
                            <?endif;?>
                        </div>
                        <div class="text">
                            <div class="heading s">
                                <a href="<?=htmlspecialcharsbx($item['URL'])?>"><?=htmlspecialcharsbx(typographQuotes($item['NAME']), ENT_QUOTES, false)?></a>
                            </div>
                            <?if ($item['PRICE_HTML']):?>
                                <div class="price s"><?=$item['PRICE_HTML']?></div>
                            <?endif;?>
                        </div>
                    </div>
                <?endforeach;?>
            </div>

            <div class="arrows desktop-only flex center">
                <button type="button" class="arr flex center prev" aria-label="Предыдущий слайд"<?=$inPanel ? ' data-addon-step="-1" disabled' : ''?>>
                    <svg class="icon s" aria-hidden="true"><use href="#icon-arrs"></use></svg>
                </button>
                <button type="button" class="arr flex center next" aria-label="Следующий слайд"<?=$inPanel ? ' data-addon-step="1"' : ''?>>
                    <svg class="icon s" aria-hidden="true"><use href="#icon-arrs"></use></svg>
                </button>
            </div>
        </div>
    <?endforeach;?>
</div>

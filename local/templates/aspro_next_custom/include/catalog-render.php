<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

if (!function_exists('renderCatalogItem')) {
    function renderCatalogItem(array $item, array $opts = []): void {
        $opts = array_merge([
            'SHOW_SIZES'   => true,
            'SHOW_BADGES'  => true,
            'SHOW_FAV'     => true,
            'SHOW_PRICE'   => true,
            'SHOW_SECTION' => true,
        ], $opts);

        $id       = (int)$item['ID'];
        $name     = (string)$item['NAME'];
        $url      = (string)$item['URL'];
        $imgFront = (string)$item['IMG_FRONT'];
        $imgHover = (string)$item['IMG_HOVER'];
        $badges   = (array)$item['BADGES'];
        $sizes    = (array)$item['SIZES'];
        $units = $opts['BUYABLE_UNITS'][$id] ?? catalogBuyableUnits([$id])[$id];
        $sizes = array_filter($sizes, static fn($size) => isset($units[$size['id']]));
        $buyId = $sizes ? (int)reset($sizes)['id'] : (int)array_key_first($units);
        $hasSizes = $opts['SHOW_SIZES'] && !empty($sizes);
        ?>
        <div class="item">
            <div class="image round-clip">
                <?if($opts['SHOW_BADGES'] && $badges):?>
                    <div class="badges">
                        <?foreach($badges as $b):?>
                            <div class="ui badge <?=$b[1]?>"><?=$b[0]?></div>
                        <?endforeach?>
                    </div>
                <?endif?>

                <?if($opts['SHOW_FAV']):?>
                    <button type="button" class="fav hover flex center"
                            aria-label="Добавить в избранное"
                            aria-pressed="false" data-wish data-item="<?=$id?>">
                        <svg class="icon s" aria-hidden="true"><use href="#icon-heart"></use></svg>
                    </button>
                <?endif?>

                <div class="im pointer cover">
                    <a href="<?=htmlspecialcharsbx($url)?>">
                        <?if($imgFront):?>
                            <img src="<?=htmlspecialcharsbx($imgFront)?>" alt="<?=htmlspecialcharsbx($name)?>" class="img-front" data-skip-moving="true">
                        <?endif?>
                        <?if($imgHover):?>
                            <img src="<?=htmlspecialcharsbx($imgHover)?>" alt="" class="img-hover" data-skip-moving="true">
                        <?endif?>
                    </a>
                </div>

                <div class="buy hover">
                    <?if($hasSizes):?>
                        <ul class="sizes" role="list">
                            <?$first = true;?>
                            <?foreach($sizes as $sizeName => $s):?>
                                <li>
                                    <button type="button"
                                            class="<?=($first ? 'active' : '')?>"
                                            aria-pressed="<?=($first ? 'true' : 'false')?>"
                                            data-offer-id="<?=$s['id']?>"
                                            data-price="<?=htmlspecialcharsbx($s['price'])?>"
                                            <?if ($s['price_old']):?>data-price-old="<?=htmlspecialcharsbx($s['price_old'])?>"<?endif?>
                                            data-price-num="<?=$s['price_num']?>">
                                        <?=htmlspecialcharsbx($sizeName)?>
                                    </button>
                                </li>
                                <?$first = false;?>
                            <?endforeach?>
                        </ul>
                    <?else:?>
                        <div></div>
                    <?endif?>

                    <?if (!$buyId):?>
                        <button type="button" class="button long white sm" disabled style="cursor: default">Под заказ</button>
                    <?else:?>
                        <button type="button" class="button<?= $hasSizes ? '' : ' long' ?> white sm to-cart" data-catalog-buy
                                data-item="<?=$buyId?>"
                                data-iblockid="<?=CATALOG_IBLOCK_ID?>"
                                data-quantity="1">
                            Положить в корзину
                        </button>
                    <?endif?>
                </div>
            </div>

            <div class="text">
                <div class="heading card">
                    <a href="<?=htmlspecialcharsbx($url)?>"><?=typographQuotes($name)?></a>
                </div>

                <?if($opts['SHOW_SECTION'] && $item['SECTION_NAME']):?>
                    <div class="label beige">
                        <a href="<?=htmlspecialcharsbx($item['SECTION_URL'])?>"><?=typographQuotes($item['SECTION_NAME'])?></a>
                    </div>
                <?endif?>

                <?if($opts['SHOW_PRICE'] && $item['PRICE_TEXT']):?>
                    <div class="data price-s">
                        <?if($item['PRICE_OLD']):?>
                            <span class="muted" style="text-decoration:line-through"><?=htmlspecialcharsbx($item['PRICE_OLD'])?></span>
                        <?endif?>
                        <?=htmlspecialcharsbx($item['PRICE_TEXT'])?>
                    </div>
                <?endif?>
            </div>
        </div>
        <?
    }
}

if (!function_exists('renderCatalogItems')) {
    function renderCatalogItems(array $items, array $opts = []): void {
        if (!$items) return;
        $opts = array_merge(['COLS' => 3, 'WRAPPER' => true, 'CLASS' => ''], $opts);

        $wrapClass = 'catalog grid per' . (int)$opts['COLS'] . ' items';
        if ($opts['CLASS']) $wrapClass .= ' ' . $opts['CLASS'];

        if ($opts['WRAPPER']) echo '<div class="' . htmlspecialcharsbx($wrapClass) . '">';
        $opts['BUYABLE_UNITS'] = catalogBuyableUnits(array_column($items, 'ID'));
        foreach ($items as $item) renderCatalogItem($item, $opts);
        if ($opts['WRAPPER']) echo '</div>';
    }
}

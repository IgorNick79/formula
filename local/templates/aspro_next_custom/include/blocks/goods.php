<?
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$items    = isset($ITEMS)    && is_array($ITEMS)    ? $ITEMS    : [];
$sections = isset($SECTIONS) && is_array($SECTIONS) ? $SECTIONS : [];
if (!$items) return;
?>

<?foreach ($items as $arItem):
    $collection = isset($sections[$arItem['SECTION_ID']])
        ? $sections[$arItem['SECTION_ID']]
        : null;
?>
    <div class="item">
        <div class="image round-clip">

           <?if (!empty($arItem['BADGES'])):?>
                <div class="ui badges">
                    <?foreach ($arItem['BADGES'] as $badge):?>
                        <div class="badge <?=$badge[1]?>"><?=$badge[0]?></div>
                    <?endforeach;?>
                </div>
            <?endif;?>

            <button type="button" class="fav hover flex center"
                    aria-label="Добавить в избранное"
                    aria-pressed="false"
                    data-item="<?=$arItem['ID']?>">
                <svg class="icon s" aria-hidden="true"><use href="#icon-heart"></use></svg>
            </button>

            <div class="im pointer cover">
                <a href="<?=htmlspecialchars($arItem['URL'])?>">
                    <img src="<?=htmlspecialchars($arItem['IMG_FRONT'])?>"
                         alt="<?=htmlspecialchars($arItem['NAME'])?>"
                         class="img-front"
                         data-skip-moving="true">
                    <?if ($arItem['IMG_HOVER']):?>
                        <img src="<?=htmlspecialchars($arItem['IMG_HOVER'])?>"
                             alt=""
                             class="img-hover"
                             data-skip-moving="true">
                    <?endif;?>
                </a>
            </div>

            <div class="buy hover">
                <ul class="sizes" role="list">
                    <li><button type="button" class="active" aria-pressed="true">M</button></li>
                    <li><button type="button" aria-pressed="false">L</button></li>
                    <li><button type="button" aria-pressed="false">XL</button></li>
                </ul>
                <button type="button"
                        class="button white sm to-cart"
                        data-item="<?=$arItem['ID']?>"
                        data-iblockid="<?=CATALOG_IBLOCK_ID?>"
                        data-quantity="1">
                    Положить в корзину
                </button>
            </div>
        </div>

        <div class="text">
            <div class="heading card">
                <a href="<?=htmlspecialchars($arItem['URL'])?>">
                    <?=$arItem['NAME']?>
                </a>
            </div>

            <?if ($collection):?>
                <div class="label beige">
                    <a href="<?=htmlspecialchars($collection['URL'])?>">
                        <?=$collection['NAME']?>
                    </a>
                </div>
            <?endif;?>

            <?if ($arItem['PRICE']):?>
                <div class="data price-s"><?=$arItem['PRICE']?> &#8381;</div>
            <?endif;?>
        </div>
    </div>
<?endforeach;?>

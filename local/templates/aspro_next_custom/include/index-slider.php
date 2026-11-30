<?
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
CModule::IncludeModule('iblock');

if (!defined('CATALOG_IBLOCK_ID')) {
    define('CATALOG_IBLOCK_ID', 18);
}
if (!defined('HIT_ENUM_ID')) {
    define('HIT_ENUM_ID', 67); // enum ID значения "Да" свойства HIT
}

// ============================================================
// 1. Выборка товаров
// ============================================================
$rs = CIBlockElement::GetList(
    ['SORT' => 'ASC', 'ID' => 'DESC'],
    [
        'IBLOCK_ID'    => CATALOG_IBLOCK_ID,
        'ACTIVE'       => 'Y',
        'ACTIVE_DATE'  => 'Y',
        'PROPERTY_HIT' => HIT_ENUM_ID,
    ],
    false,
    ['nTopCount' => 12],
    [
        'ID', 'NAME', 'DETAIL_PAGE_URL', 'IBLOCK_SECTION_ID',
        'DETAIL_PICTURE', 'PREVIEW_PICTURE',
        'PROPERTY_MINIMUM_PRICE',
        'PROPERTY_MORE_PHOTO',
        'PROPERTY_HIT',
    ]
);

$items = [];
$sectionIds = [];

while ($ob = $rs->GetNextElement()) {
    $arFields = $ob->GetFields();
    $arProps  = $ob->GetProperties();

    // --- Картинки ---
    $imgFront = '';
    $imgHover = '';

    // Первая — DETAIL_PICTURE (если нет, берём PREVIEW_PICTURE)
    $frontId = !empty($arFields['DETAIL_PICTURE'])
        ? $arFields['DETAIL_PICTURE']
        : $arFields['PREVIEW_PICTURE'];
    if ($frontId) {
        $imgFront = CFile::GetPath($frontId);
    }

    // Вторая — первое значение MORE_PHOTO
    if (!empty($arProps['MORE_PHOTO']['VALUE'][0])) {
        $imgHover = CFile::GetPath($arProps['MORE_PHOTO']['VALUE'][0]);
    }

    // --- Коллекция (раздел) ---
    if ($arFields['IBLOCK_SECTION_ID']) {
        $sectionIds[] = (int)$arFields['IBLOCK_SECTION_ID'];
    }

    $items[] = [
        'ID'         => (int)$arFields['ID'],
        'NAME'       => $arFields['NAME'],
        'URL'        => $arFields['DETAIL_PAGE_URL'],
        'SECTION_ID' => (int)$arFields['IBLOCK_SECTION_ID'],
        'IMG_FRONT'  => $imgFront,
        'IMG_HOVER'  => $imgHover,
        'PRICE'      => $arProps['MINIMUM_PRICE']['VALUE'],
        'IS_HIT'     => !empty($arProps['HIT']['VALUE']),
    ];
}

// ============================================================
// 2. Разделы одним запросом (для label-коллекции)
// ============================================================
$sectionsMap = [];
$sectionIds = array_unique($sectionIds);
if ($sectionIds) {
    $rsSec = CIBlockSection::GetList(
        [],
        ['ID' => $sectionIds, 'IBLOCK_ID' => CATALOG_IBLOCK_ID],
        false,
        ['ID', 'NAME', 'SECTION_PAGE_URL']
    );
    while ($arSec = $rsSec->Fetch()) {
        $sectionsMap[(int)$arSec['ID']] = [
            'NAME' => $arSec['NAME'],
            'URL'  => $arSec['SECTION_PAGE_URL'],
        ];
    }
}
?>

<?if ($items):?>
<div class="catalog items">

    <?foreach ($items as $arItem):
        $collection = isset($sectionsMap[$arItem['SECTION_ID']])
            ? $sectionsMap[$arItem['SECTION_ID']]
            : null;
    ?>
        <div class="item">
            <div class="image round-clip">

                <?if ($arItem['IS_HIT']):?>
                    <div class="ui badge">Хит</div>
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
                        <?=htmlspecialchars($arItem['NAME'])?>
                    </a>
                </div>

                <?if ($collection):?>
                    <div class="label beige">
                        <a href="<?=htmlspecialchars($collection['URL'])?>">
                            <?=htmlspecialchars($collection['NAME'])?>
                        </a>
                    </div>
                <?endif;?>

                <?if ($arItem['PRICE']):?>
                    <div class="data price-s"><?=$arItem['PRICE']?> &#8381;</div>
                <?endif;?>
            </div>
        </div>
    <?endforeach;?>

</div>
<?endif;?>
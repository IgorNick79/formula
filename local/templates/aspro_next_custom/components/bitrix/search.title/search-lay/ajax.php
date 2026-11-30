<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$cards = [];
foreach ($arResult['CATEGORIES'] as $category) {
    foreach ($category['ITEMS'] as $item) {
        $id = $item['ITEM_ID'] ?? null;
        $product = $arResult['ELEMENTS'][$id] ?? null;
        if ($id && is_array($product) && isset($arResult['CATALOG_ELEMENTS'][$id]) && !empty($item['URL'])) {
            $cards[$id] = [$item, $product];
        }
    }
}
?>
<div data-search-response>
    <?php if ($cards): ?>
        <div class="catalog items search-card-grid">
            <?php foreach (array_slice($cards, 0, 3) as [$item, $product]):
                $pictureId = $product['PREVIEW_PICTURE'] ?: $product['DETAIL_PICTURE'];
                $picture = $pictureId ? CFile::GetPath($pictureId) : SITE_TEMPLATE_PATH . '/images/no_photo_small.png';
                $price = $product['MIN_PRICE'] ?? null;
                if (!$price) {
                    foreach ($product['PRICES'] ?? [] as $candidate) {
                        if ($candidate['CAN_ACCESS']) {
                            $price = $candidate;
                            break;
                        }
                    }
                }
                $section = !empty($product['IBLOCK_SECTION_ID']) ? CIBlockSection::GetByID($product['IBLOCK_SECTION_ID'])->Fetch() : false;
                $name = html_entity_decode(strip_tags($item['NAME']), ENT_QUOTES, 'UTF-8');
                ?>
                <div class="item search-product">
                    <div class="image ar round-clip cover">
                        <a href="<?= htmlspecialcharsbx($item['URL']) ?>" aria-label="<?= htmlspecialcharsbx($name) ?>"><img src="<?= htmlspecialcharsbx($picture) ?>" alt=""></a>
                        <button type="button" class="fav flex center" aria-label="Добавить в избранное" aria-pressed="false" data-wish data-item="<?= (int)$item['ITEM_ID'] ?>">
                            <svg class="icon s" aria-hidden="true"><use href="#icon-heart"></use></svg>
                        </button>
                    </div>
                    <div class="text">
                        <h3 class="heading s"><a href="<?= htmlspecialcharsbx($item['URL']) ?>"><?= htmlspecialcharsbx($name) ?></a></h3>
                        <?php if ($section): ?><div class="label beige"><?= htmlspecialcharsbx($section['NAME']) ?></div><?php endif ?>
                        <?php if ($price): ?>
                            <div class="price-s">
                                <?= $price['PRINT_DISCOUNT_VALUE'] ?: $price['PRINT_VALUE'] ?>
                                <?php if ($price['DISCOUNT_VALUE'] < $price['VALUE']): ?><s><?= $price['PRINT_VALUE'] ?></s><?php endif ?>
                            </div>
                        <?php endif ?>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</div>


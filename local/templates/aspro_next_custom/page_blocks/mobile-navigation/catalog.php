<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

require_once dirname(__DIR__, 2) . '/include/mega-menu-data.php';
$mobileGoods = megaMenuGoods(3);
?>
<div class="mobile-shortcuts heading l">
    <a class="link-slide underline" href="/catalog/all/filter/hit-is-showcase/apply/">Витрина</a>
    <a class="link-slide underline" href="/catalog/all/filter/hit-is-hit/apply/">Популярные</a>
    <a class="link-slide underline" href="/catalog/all/filter/hit-is-new/apply/">Новинки</a>
    <a class="link-slide underline" href="/catalog/">Коллекции</a>
</div>
<?php if ($mobileGoods['ITEMS']): ?>
    <div class="mobile-products">
        <?php foreach ($mobileGoods['ITEMS'] as $product):
            $collectionName = $mobileGoods['SECTIONS'][$product['SECTION_ID']]['NAME'] ?? '';
        ?>
            <div class="mobile-product">
                <a href="<?=htmlspecialcharsbx($product['URL'])?>">
                    <img class="round-clip" src="<?=htmlspecialcharsbx($product['IMG_FRONT'] ?: $product['IMG_HOVER'])?>" data-alternate="<?=htmlspecialcharsbx($product['IMG_HOVER'])?>" alt="" loading="lazy">
                    <div class="ui l"><?=htmlspecialcharsbx(typographQuotes($product['NAME']))?></div>
                    <div class="label beige"><?=htmlspecialcharsbx($collectionName)?></div>
                    <?php if ($product['PRICE']): ?>
                        <div class="data price-s"><?=number_format((float)$product['PRICE'], 0, '.', ' ')?> ₽</div>
                    <?php endif ?>
                </a>
                <button type="button" class="mobile-wish" data-wish data-item="<?=(int)$product['ID']?>" aria-pressed="false" aria-label="Добавить в избранное">
                    <svg class="icon s" aria-hidden="true"><use href="#icon-heart"></use></svg>
                </button>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>
<div class="mobile-filters ui l">
    <?php foreach ($catalogGroups as $groupTitle => $links): ?>
        <?php if (!$links) continue; ?>
        <details <?=in_array($groupTitle, ['Найти букет по поводу', 'Найти букет по бюджету'], true) ? 'open' : ''?>>
            <summary class="beige"><?=htmlspecialcharsbx($groupTitle)?></summary>
            <ul>
                <?php foreach ($links as $link): ?>
                    <li><a class="link-slide underline" href="<?=htmlspecialcharsbx($link['URL'])?>"><?=htmlspecialcharsbx($link['NAME'])?></a></li>
                <?php endforeach ?>
            </ul>
        </details>
    <?php endforeach ?>
</div>

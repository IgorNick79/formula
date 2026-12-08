<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>
<section class="product-set panel-addons" data-addons data-panel-addons aria-label="Добавить к заказу">
    <div class="tab-nav flex space-between">
        <div class="flex ui m">
            <span class="beige">Добавить:</span>
            <ul class="flex">
                <?php foreach ($active as $key => $tab): ?>
                    <li<?= $key === $firstKey ? ' class="active"' : '' ?>>
                        <button type="button" data-panel-addon-tab="<?= htmlspecialcharsbx($key) ?>"
                                aria-pressed="<?= $key === $firstKey ? 'true' : 'false' ?>"><?= htmlspecialcharsbx($tab['label']) ?></button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="arrows flex center" aria-label="Листать товары">
            <button type="button" class="arr flex center prev" data-panel-addon-step="-1" aria-label="Предыдущий товар" disabled>
                <svg class="icon s" aria-hidden="true"><use href="#icon-arrs"></use></svg>
            </button>
            <span class="body legal" data-panel-addon-count aria-live="polite">1 из <?= count($active[$firstKey]['items']) ?></span>
            <button type="button" class="arr flex center next" data-panel-addon-step="1" aria-label="Следующий товар"
                    <?= count($active[$firstKey]['items']) < 2 ? 'disabled' : '' ?>>
                <svg class="icon s" aria-hidden="true"><use href="#icon-arrs"></use></svg>
            </button>
        </div>
    </div>

    <?php foreach ($active as $key => $tab): ?>
        <div class="tab-data round-clip" data-panel-addon-items="<?= htmlspecialcharsbx($key) ?>"<?= $key !== $firstKey ? ' hidden' : '' ?>>
            <?php foreach ($tab['items'] as $index => $item): ?>
                <?php $inBasket = in_array($item['ID'], $arParams['BASKET_IDS'], true); ?>
                <div class="item flex" data-panel-addon-item<?= $index ? ' hidden' : '' ?>>
                    <a class="im ar cover round-clip" href="<?= htmlspecialcharsbx($item['URL']) ?>">
                        <img src="<?= htmlspecialcharsbx($item['IMG']) ?>" alt="" loading="lazy">
                    </a>
                    <div class="flex-grow">
                        <a class="heading m" href="<?= htmlspecialcharsbx($item['URL']) ?>"><?= htmlspecialcharsbx($item['NAME'], ENT_QUOTES, false) ?></a>
                        <div class="price s"><?= $item['PRICE_HTML'] ?></div>
                    </div>
                    <div class="icons flex">
                        <button type="button" class="fav flex center" data-wish data-item="<?= $item['ID'] ?>"
                                data-iblock="<?= $IBLOCK_ID ?>" aria-label="Добавить в избранное" aria-pressed="false">
                            <svg class="icon s" aria-hidden="true"><use href="#icon-heart"></use></svg>
                        </button>
                        <?php if ($inBasket): ?>
                            <span class="panel-addon-buy flex center" role="img" aria-label="Товар уже в корзине">
                                <svg class="icon s" aria-hidden="true"><use href="#icon-tick"></use></svg>
                            </span>
                        <?php else: ?>
                            <button type="button" class="panel-addon-buy buy-set to-cart flex center" data-item="<?= $item['ID'] ?>"
                                    data-iblockid="<?= $IBLOCK_ID ?>" data-quantity="1" aria-label="Добавить в заказ">
                                <svg class="icon s" aria-hidden="true"><use href="#icon-plus"></use></svg>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</section>

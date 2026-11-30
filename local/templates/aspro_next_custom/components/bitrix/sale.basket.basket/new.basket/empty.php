<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>

<div class="bx-sbb-empty-cart-container" id="formula-basket-empty">
    <div class="cart-empty flex-column">
        <div class="heading m">В корзине пока пусто</div>
        <div class="body s">Загляните в каталог — там букеты на любой повод</div>
        <div><a href="<?= htmlspecialcharsbx(SITE_DIR . 'catalog/') ?>" class="button beige">Перейти в каталог</a></div>
    </div>
</div>
<?php
$APPLICATION->IncludeFile(
    SITE_TEMPLATE_PATH . '/include/product/product-viewed.php',
    [],
    ['MODE' => 'php']
);

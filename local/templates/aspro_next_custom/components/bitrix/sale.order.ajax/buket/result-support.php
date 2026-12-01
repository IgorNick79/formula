<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>
<div class="wrap grid-gap order-result__support">
    <section class="search-help-card col-6">
        <h2 class="heading l beige">Возникли проблемы?</h2>
        <p class="body s">Просто свяжитесь с нами, мы проверим статус заказа <br class="order-result__compact-break">и поможем завершить оформление</p>
        <?php
        $orderHelp = true;
        $helpAssets = SITE_TEMPLATE_PATH . '/components/bitrix/search.title/search-lay/assets';
        require $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/help-contacts.php';
        ?>
    </section>
</div>

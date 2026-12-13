<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>
<div class="search-help-links ui <?= !empty($orderHelp) ? 'l' : 'm' ?>">
    <div class="search-help-contact">
        <img src="<?= $helpAssets ?>/phone.svg" width="24" height="24" alt="">
        <a href="tel:+78123170800">+7 (812) 317-08-00</a>
        <div><a class="link-slide underline" href="tel:+78123170800" data-popup="callback"><span>Обратный звонок</span></a></div>
    </div>
    <?php if (!empty($orderHelp)): ?>
        <div class="search-help-contact">
            <img src="<?= SITE_TEMPLATE_PATH ?>/components/bitrix/sale.order.ajax/buket/images/support-telegram.svg" width="24" height="24" alt="">
            <span>Формула букета</span>
            <div><a class="link-slide underline" href="https://t.me/formulabuketa_online"><span>Напишите нам</span></a></div>
        </div>
    <?php endif; ?>
    <div class="search-help-contact">
        <img src="<?= $helpAssets ?>/mail.svg" width="24" height="24" alt="">
        <a href="mailto:info@formulabuketa.ru">info@formulabuketa.ru</a>
        <div><a class="link-slide underline" href="<?= SITE_DIR ?>contacts/#feedback-contact"><span>Задать вопрос</span></a></div>
    </div>
</div>

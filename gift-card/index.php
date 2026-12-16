<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';

$APPLICATION->SetTitle('Подарочный сертификат');
$APPLICATION->SetPageProperty('description', 'Подарочный сертификат «Формула букета» за 5 000 ₽ в фирменном конверте.');

require $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/product/gift-card/page.php';
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';

<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$loyalty = ($_GET['section'] ?? '') === 'loyalty';
$APPLICATION->SetTitle($loyalty ? 'Мои баллы' : 'Личный кабинет');
include __DIR__ . '/_header.php';

if ($loyalty) {
    include __DIR__ . '/loyalty.php';
} else {
    ?>
    <div class="personal_wrapper">
        <p class="body m">В личном кабинете доступны ваши заказы, адреса доставки и настройки профиля.</p>
        <a class="button l beige" href="<?= htmlspecialcharsbx($arResult['PATH_TO_ORDERS']) ?>">К заказам</a>
    </div>
    <?php
}
include __DIR__ . '/_footer.php';

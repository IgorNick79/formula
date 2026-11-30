<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>
<section class="order-result order-result--error container" data-order-result="unavailable">
    <h1 class="display page" tabindex="-1">Что-то пошло не так</h1>
    <p class="body m" data-order-result-message><?= htmlspecialcharsbx($resultMessage ?? '') ?></p>
    <button class="button beige" data-order-result-return type="button" hidden>Вернуться к оформлению</button>
    <p><a class="und ui m" href="<?= SITE_DIR ?>personal/">Личный кабинет</a></p>
    <?php require __DIR__ . '/result-support.php'; ?>
</section>

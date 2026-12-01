<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>
<section class="order-result order-result--error" data-order-result="<?= !empty($paymentFailed) ? 'payment-error' : 'unavailable' ?>">
    <div class="wrap order-result__intro">
        <?php if (!empty($paymentFailed)): ?>
            <a class="order-result__back ui m beige" href="<?= SITE_DIR ?>order/">‹ Оформление заказа</a>
        <?php endif; ?>
        <h1 class="display page" tabindex="-1">Что-то пошло <br class="order-result__mobile-break">не так</h1>
        <p class="body m" data-order-result-message><?= htmlspecialcharsbx($resultMessage ?? '') ?></p>
        <?php if (!empty($paymentFailed) || !empty($canReturnToCheckout)): ?>
            <div class="order-result__actions">
                <?php if (!empty($paymentFailed)): ?>
                    <?php require __DIR__ . '/result-payments.php'; ?>
                <?php else: ?>
                    <button class="button beige l" data-order-result-return type="button" hidden>Вернуться к оформлению</button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/result-support.php'; ?>
</section>

<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>
<link rel="stylesheet" href="<?= SITE_TEMPLATE_PATH ?>/include/feedback/style.css">
<script src="<?= SITE_TEMPLATE_PATH ?>/include/feedback/script.js" defer></script>
<dialog id="feedback-dialog" class="t-callback" aria-labelledby="feedback-title"
    data-feedback-url="/local/ajax/feedback.php?kind=callback"
    <?php if ($APPLICATION->GetCurDir() === SITE_DIR . 'contacts/'): ?> data-contact-form<?php endif; ?>>
    <button type="button" class="feedback-close" data-feedback-close aria-label="Закрыть">
        <svg class="icon" aria-hidden="true"><use href="#icon-close"></use></svg>
    </button>
    <div class="heading l" id="feedback-title">Заказ звонка</div>
    <p class="body s">Мы перезвоним в течение 20 минут.<br>ПН–ЧТ 9:00–18:00, ПТ 9:00–17:00</p>
    <div data-feedback-content></div>
</dialog>

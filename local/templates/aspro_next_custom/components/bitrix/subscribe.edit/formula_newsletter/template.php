<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>
<?php if (isset($arResult['MESSAGE']['SENT'])): ?>
    <p data-feedback-status data-feedback-success role="status">Проверьте почту, чтобы подтвердить подписку.</p>
<?php elseif (!empty($arResult['ERROR'])): ?>
    <p data-feedback-status role="alert"><?= htmlspecialcharsbx(implode(' ', array_map('strip_tags', $arResult['ERROR']))) ?></p>
<?php endif; ?>

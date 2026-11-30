<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$authVkClick = $arResult['AUTH_SERVICES']['VKontakte']['ONCLICK'] ?? '';
$authVkReady = $authVkClick !== ''
    && trim((string) CSocServVKontakte::GetOption('vkontakte_appid')) !== ''
    && trim((string) CSocServVKontakte::GetOption('vkontakte_appsecret')) !== '';
?>
<div class="auth-vk">
    <p class="auth-vk-caption"><?= $authVkRegistration ? 'или зарегистрироваться через сервисы' : 'или войти через сервисы' ?></p>
    <button type="button" class="auth-vk-button"
        <?php if ($authVkReady): ?>onclick="<?= htmlspecialcharsbx($authVkClick) ?>"<?php else: ?>disabled<?php endif; ?>>
        <img src="<?= SITE_TEMPLATE_PATH ?>/include/auth-modal/assets/vk.svg" alt="">
        <?= $authVkRegistration ? 'Зарегистрироваться через VK' : 'Войти через VK' ?>
    </button>
    <?php if (!$authVkReady): ?>
        <p class="body xs auth-vk-status">Вход через VK сейчас недоступен</p>
    <?php endif; ?>
</div>

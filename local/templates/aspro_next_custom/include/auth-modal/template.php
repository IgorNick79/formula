<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$authModalPath = SITE_TEMPLATE_PATH . '/include/auth-modal';
$accountReturn = \FormulaBuketa\AccountAuthNavigation::homeReturnTarget();
$autoMode = \FormulaBuketa\AccountAuthNavigation::homePopupMode();
?>
<link rel="stylesheet" href="<?= $authModalPath ?>/style.css">
<script src="<?= $authModalPath ?>/script.js" defer></script>
<dialog id="auth-modal" class="display page" aria-label="Вход и регистрация" data-auth-url="<?= SITE_DIR ?>auth/"<?php if ($autoMode !== null): ?>
        data-auto-mode="<?= htmlspecialcharsbx($autoMode) ?>"<?php endif; ?><?php if ($accountReturn !== null): ?>
        data-account-return="<?= htmlspecialcharsbx($accountReturn) ?>"<?php endif; ?>>
    <div class="auth-modal-layout">
        <img class="auth-modal-photo" data-auth-photo-url="<?= $authModalPath ?>/assets/flowers.webp" alt="" loading="lazy">
        <div class="auth-modal-body">
            <button class="auth-modal-close" type="button" aria-label="Закрыть авторизацию">
                <img src="<?= $authModalPath ?>/assets/close.svg" alt="">
            </button>
            <p class="auth-modal-status body m" role="status">Загрузка…</p>
            <iframe title="Форма авторизации" data-auth-frame></iframe>
        </div>
    </div>
</dialog>

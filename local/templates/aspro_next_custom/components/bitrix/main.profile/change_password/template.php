<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Config\Option;
use Bitrix\Main\Context;

global $USER, $APPLICATION;
if (!$USER->IsAuthorized()) {
    return;
}

$login = $USER->GetLogin();
$user = CUser::GetByID((int)$USER->GetID())->Fetch();
$external = !empty($user['EXTERNAL_AUTH_ID']);
if ($external) {
    ?>
    <div class="personal-password"><p class="body m">Паролем этой учётной записи управляет сервис входа.</p></div>
    <?php
    return;
}

$request = Context::getCurrent()->getRequest();
$result = null;
if ($request->isPost() && $request->getPost('change_account_password') === 'Y') {
    $current = $request->getPost('USER_CURRENT_PASSWORD');
    $password = $request->getPost('USER_PASSWORD');
    $confirm = $request->getPost('USER_CONFIRM_PASSWORD');
    $captchaWord = $request->getPost('captcha_word');
    $captchaSid = $request->getPost('captcha_sid');
    if (!check_bitrix_sessid()) {
        $result = ['TYPE' => 'ERROR', 'MESSAGE' => 'Сессия истекла. Повторите попытку.'];
    } elseif (!is_string($current) || !is_string($password) || !is_string($confirm)
        || $current === '' || $password === '' || $password !== $confirm) {
        $result = ['TYPE' => 'ERROR', 'MESSAGE' => 'Введите текущий пароль и повторите новый пароль.'];
    } else {
        $result = $USER->ChangePassword(
            $login, '', $password, $confirm, SITE_ID,
            is_string($captchaWord) ? $captchaWord : '',
            is_string($captchaSid) ? $captchaSid : '',
            true, '', $current
        );
    }
}
$useCaptcha = Option::get('main', 'captcha_restoring_password', 'N') === 'Y'
    || $APPLICATION->NeedCAPTHAForLogin($login);
$captcha = $useCaptcha ? $APPLICATION->CaptchaGetCode() : null;
$minLength = (int)CUser::getPolicy((int)$USER->GetID())->getPasswordLength();
if ($minLength <= 0) {
    $minLength = 6;
}
$currentPasswordError = ($result['TYPE'] ?? '') === 'ERROR' && ($result['FIELD'] ?? '') === 'CURRENT_PASSWORD';
?>
<link rel="stylesheet" href="<?= SITE_TEMPLATE_PATH ?>/components/bitrix/sale.personal.section/custom/style.css">
<div class="personal-password" data-personal-password>
    <div class="personal-password-emblem" aria-hidden="true">
        <img src="<?= $templateFolder ?>/settings-lock.svg" alt="">
    </div>
    <h1 class="heading l">Смена пароля</h1>
    <?php if ($result && !$currentPasswordError): ?>
        <p class="body m personal-password-message" role="<?= $result['TYPE'] === 'OK' ? 'status' : 'alert' ?>">
            <?= nl2br(htmlspecialcharsbx(trim(strip_tags(str_replace('<br>', "\n", $result['MESSAGE']))))) ?>
        </p>
    <?php endif; ?>
    <?php if (($result['TYPE'] ?? '') !== 'OK'): ?>
        <p class="body s">Введите текущий пароль и придумайте новый</p>
        <form method="post" action="<?= SITE_DIR ?>personal/change-password/" class="form" autocomplete="off">
            <?= bitrix_sessid_post() ?>
            <?php foreach ([
                'USER_CURRENT_PASSWORD' => ['Текущий пароль', 'current-password'],
                'USER_PASSWORD' => ['Новый пароль', 'new-password'],
                'USER_CONFIRM_PASSWORD' => ['Повторите новый пароль', 'new-password'],
            ] as $name => [$label, $autocomplete]): ?>
                <div class="personal-password-field">
                    <div class="personal-password-input personal-settings-field<?= $currentPasswordError && $autocomplete === 'current-password' ? ' personal-password-input--invalid' : '' ?>">
                        <label class="label" for="<?= $name ?>"><?= $label ?></label>
                        <input class="input body m" id="<?= $name ?>" name="<?= $name ?>" type="password"
                               autocomplete="<?= $autocomplete ?>" <?= $autocomplete === 'new-password' ? 'minlength="' . $minLength . '"' : '' ?>
                               <?= $name === 'USER_CONFIRM_PASSWORD' ? 'aria-describedby="settings-password-mismatch"' : '' ?>
                               <?= $currentPasswordError && $autocomplete === 'current-password' ? 'aria-invalid="true" aria-describedby="settings-current-password-error"' : '' ?> required>
                        <button class="personal-password-toggle" type="button" aria-label="Показать пароль" aria-pressed="false" hidden>
                            <img src="<?= SITE_TEMPLATE_PATH ?>/include/auth-modal/assets/password.svg" width="16" height="16" alt="">
                        </button>
                    </div>
                    <?php if ($autocomplete === 'current-password'): ?>
                        <?php if ($currentPasswordError): ?>
                            <p id="settings-current-password-error" class="personal-password-mismatch body xs" role="alert">Неверный пароль</p>
                        <?php endif; ?>
                        <a class="link-slide underline dashed personal-settings-edit" href="<?= SITE_DIR ?>auth/forgot-password/" target="_top">Забыли пароль?</a>
                    <?php endif; ?>
                    <?php if ($name === 'USER_CONFIRM_PASSWORD'): ?>
                        <p id="settings-password-mismatch" class="personal-password-mismatch body xs" role="status" hidden>Пароли не совпадают.</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <p class="personal-password-rule body s">Минимальная длина по правилам вашего аккаунта: <?= $minLength ?>.</p>
            <?php if ($useCaptcha): ?>
                <label class="personal-password-captcha body s">
                    <img src="/bitrix/tools/captcha.php?captcha_sid=<?= htmlspecialcharsbx($captcha) ?>" alt="Код с картинки">
                    <span>Введите код с картинки</span>
                    <input type="hidden" name="captcha_sid" value="<?= htmlspecialcharsbx($captcha) ?>">
                    <input type="text" name="captcha_word" class="input body m" autocomplete="off" required>
                </label>
            <?php endif; ?>
            <button class="button l beige" type="submit" name="change_account_password" value="Y">Сохранить пароль</button>
        </form>
    <?php endif; ?>
</div>

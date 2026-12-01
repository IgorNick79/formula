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
$policy = CUser::getPolicy((int)$USER->GetID());
$minLength = max(8, (int)$policy->getPasswordLength());
$email = trim((string)$user['EMAIL']);
$result = null;
$fieldErrors = [];
if ($request->isPost() && $request->getPost('change_account_password') === 'Y') {
    $current = $request->getPost('USER_CURRENT_PASSWORD');
    $password = $request->getPost('USER_PASSWORD');
    $confirm = $request->getPost('USER_CONFIRM_PASSWORD');
    $captchaWord = $request->getPost('captcha_word');
    $captchaSid = $request->getPost('captcha_sid');
    if (!check_bitrix_sessid()) {
        $result = ['TYPE' => 'ERROR', 'MESSAGE' => 'Сессия истекла. Повторите попытку.'];
    } else {
        if (!is_string($current) || $current === '') {
            $fieldErrors['USER_CURRENT_PASSWORD'] = 'Введите текущий пароль.';
        }
        if (!is_string($password) || mb_strlen($password) < $minLength) {
            $fieldErrors['USER_PASSWORD'] = "Введите не менее {$minLength} символов.";
        } elseif (!preg_match('/\p{L}/u', $password) || !preg_match('/\p{Nd}/u', $password)) {
            $fieldErrors['USER_PASSWORD'] = 'Добавьте буквы и цифры.';
        } elseif (mb_strtolower($password) === mb_strtolower($email)) {
            $fieldErrors['USER_PASSWORD'] = 'Пароль не должен совпадать с e-mail.';
        } elseif ($policyErrors = CUser::CheckPasswordAgainstPolicy($password, $policy->getValues())) {
            $fieldErrors['USER_PASSWORD'] = implode(' ', $policyErrors);
        }
        if (!is_string($confirm) || $confirm === '') {
            $fieldErrors['USER_CONFIRM_PASSWORD'] = 'Повторите новый пароль.';
        } elseif ($confirm !== $password) {
            $fieldErrors['USER_CONFIRM_PASSWORD'] = 'Пароли не совпадают.';
        }
        if (!$fieldErrors) {
            $result = $USER->ChangePassword(
                $login, '', $password, $confirm, SITE_ID,
                is_string($captchaWord) ? $captchaWord : '',
                is_string($captchaSid) ? $captchaSid : '',
                true, '', $current
            );
            if (($result['TYPE'] ?? '') === 'ERROR' && ($result['FIELD'] ?? '') === 'CURRENT_PASSWORD') {
                $fieldErrors['USER_CURRENT_PASSWORD'] = 'Неверный пароль.';
                $result = null;
            }
        }
    }
}
$useCaptcha = Option::get('main', 'captcha_restoring_password', 'N') === 'Y'
    || $APPLICATION->NeedCAPTHAForLogin($login);
$captcha = $useCaptcha ? $APPLICATION->CaptchaGetCode() : null;
?>
<link rel="stylesheet" href="<?= SITE_TEMPLATE_PATH ?>/components/bitrix/sale.personal.section/custom/style.css">
<div class="personal-password" data-personal-password>
    <div class="personal-password-emblem" aria-hidden="true">
        <img src="<?= $templateFolder ?>/settings-lock.svg" alt="">
    </div>
    <h1 class="heading l">Смена пароля</h1>
    <?php if ($result): ?>
        <p class="body m personal-password-message" role="<?= $result['TYPE'] === 'OK' ? 'status' : 'alert' ?>">
            <?= nl2br(htmlspecialcharsbx(trim(strip_tags(str_replace('<br>', "\n", $result['MESSAGE']))))) ?>
        </p>
    <?php endif; ?>
    <?php if (($result['TYPE'] ?? '') !== 'OK'): ?>
        <p class="body s">Введите текущий пароль и придумайте новый.</p>
        <form method="post" action="<?= SITE_DIR ?>personal/change-password/" class="form" autocomplete="off"
              data-password-email="<?= htmlspecialcharsbx($email) ?>" data-password-min-length="<?= $minLength ?>">
            <?= bitrix_sessid_post() ?>
            <?php foreach ([
                'USER_CURRENT_PASSWORD' => ['Текущий пароль', 'current-password'],
                'USER_PASSWORD' => ['Новый пароль', 'new-password'],
                'USER_CONFIRM_PASSWORD' => ['Повторите новый пароль', 'new-password'],
            ] as $name => [$label, $autocomplete]): ?>
                <?php $error = $fieldErrors[$name] ?? ''; ?>
                <div class="personal-password-field">
                    <div class="personal-password-input personal-settings-field inputbox">
                        <label class="label form-label" for="<?= $name ?>"><?= $label ?></label>
                        <input class="input body m" id="<?= $name ?>" name="<?= $name ?>" type="password"
                               autocomplete="<?= $autocomplete ?>" placeholder="<?= $label ?>" aria-describedby="<?= $name ?>-error<?= $name === 'USER_PASSWORD' ? ' settings-password-rules' : '' ?>"
                               <?= $error !== '' ? 'aria-invalid="true"' : '' ?> required>
                        <button class="personal-password-toggle" type="button" aria-label="Показать пароль" aria-pressed="false" hidden>
                            <img src="<?= $templateFolder ?>/password-visible.svg" alt="">
                            <img src="<?= $templateFolder ?>/password-hidden.svg" alt="">
                        </button>
                    </div>
                    <p id="<?= $name ?>-error" class="personal-field-error personal-password-mismatch body xs" role="status"<?= $error === '' ? ' hidden' : '' ?>><?= htmlspecialcharsbx($error) ?></p>
                    <?php if ($autocomplete === 'current-password'): ?>
                        <a class="link-slide underline personal-settings-edit" href="<?= SITE_DIR ?>auth/forgot-password/?auth_frame=1" data-personal-recovery target="_top">Забыли пароль?</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="personal-password-rule body xs" id="settings-password-rules">
                <p data-password-strength-label aria-live="polite">Надёжность пароля</p>
                <div class="personal-password-meter" data-password-strength="0" aria-hidden="true">
                    <span></span><span></span><span></span><span></span>
                </div>
                <ul>
                    <?php foreach ([
                        'length' => "Не короче {$minLength} символов",
                        'characters' => 'Буквы и цифры',
                        'email' => 'Не совпадает с e-mail',
                    ] as $rule => $label): ?>
                        <li data-password-rule="<?= $rule ?>">
                            <img src="<?= $templateFolder ?>/requirement-check.svg" alt="" aria-hidden="true">
                            <?= htmlspecialcharsbx($label) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <label class="personal-password-other-devices body xs" title="Завершение других сессий недоступно">
                <input type="checkbox" class="personal-settings-checkbox" disabled>
                Выйти на других устройствах
            </label>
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

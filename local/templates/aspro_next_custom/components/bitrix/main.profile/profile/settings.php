<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$user = $arResult['arUser'];
$phone = trim((string)($user['PHONE_NUMBER'] ?? '')) ?: trim((string)($user['PERSONAL_PHONE'] ?? ''));
if (preg_match('/^[78]([0-9]{3})([0-9]{3})([0-9]{2})([0-9]{2})$/D', preg_replace('/[^0-9]/', '', $phone), $parts)) {
    $phone = "+7 ({$parts[1]}) {$parts[2]}-{$parts[3]}-{$parts[4]}";
}
?>
<?php if (!empty($arResult['strProfileError'])): ?>
    <div class="personal-settings-feedback body xs" role="alert"><?= $arResult['strProfileError'] ?></div>
<?php elseif (($arResult['DATA_SAVED'] ?? '') === 'Y'): ?>
    <div class="personal-settings-feedback body xs" role="status"><?= GetMessage('PROFILE_DATA_SAVED') ?></div>
<?php endif; ?>
<form class="form personal-settings-form" data-personal-settings-form method="post" action="<?= $arResult['FORM_TARGET'] ?>?">
    <?= $arResult['BX_SESSION_CHECK'] ?>
    <input type="hidden" name="lang" value="<?= htmlspecialcharsbx(LANG) ?>">
    <input type="hidden" name="ID" value="<?= (int)$arResult['ID'] ?>">
    <div class="personal-settings-fields">
        <div>
            <div class="personal-settings-field inputbox">
                <label class="label form-label" for="settings-name">Имя</label>
                <input id="settings-name" class="input" type="text" name="NAME" maxlength="50" autocomplete="given-name" placeholder="Имя" value="<?= $user['NAME'] ?>" aria-describedby="settings-name-error" required>
            </div>
            <p id="settings-name-error" class="personal-field-error body xs" role="status" hidden></p>
        </div>
        <div class="personal-settings-contact">
            <div class="personal-settings-field personal-settings-field--locked inputbox">
                <label class="label form-label" for="settings-phone">Телефон</label>
                <input id="settings-phone" class="input" type="tel" value="<?= htmlspecialcharsbx($phone) ?>" readonly>
            </div>
            <button type="button" class="link-slide underline dashed personal-settings-edit" disabled aria-label="Изменение телефона недоступно">Изменить</button>
        </div>
        <div>
            <div class="personal-settings-contact">
                <div class="personal-settings-field inputbox">
                    <label class="label form-label" for="settings-email">E-mail</label>
                    <input id="settings-email" class="input" type="email" name="EMAIL" maxlength="50" autocomplete="email" placeholder="E-mail" value="<?= $user['EMAIL'] ?>" aria-describedby="settings-email-error" required>
                </div>
                <button type="button" class="link-slide underline dashed personal-settings-edit" data-personal-email-edit hidden aria-controls="settings-email" aria-label="Изменить e-mail">Изменить</button>
            </div>
            <p id="settings-email-error" class="personal-field-error body xs" role="status" hidden></p>
        </div>
    </div>
    <button class="button beige personal-settings-save" type="submit" name="save" value="Y">Сохранить</button>
</form>

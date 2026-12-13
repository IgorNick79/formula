<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$callback = $kind === 'callback';
$about = $kind === 'about';
$contacts = $kind === 'contacts';
$services = $kind === 'services';
$business = $kind === 'business';
$requiresConsent = $contacts || $about || $services || $business;
$floatingLabels = $contacts || $about || $business;
$messageSid = $services || $business ? 'QUESTION' : 'POST';
$feedbackAction = '/local/ajax/feedback.php?kind=' . rawurlencode($kind);
if ($services && !empty($arParams['FORMULA_SERVICE'])) {
    $feedbackAction .= '&service=' . rawurlencode($arParams['FORMULA_SERVICE']);
}
$fields = [
    'CLIENT_NAME' => [$callback ? 'Имя' : 'Ваше имя', 'text', 'name'],
    'PHONE' => ['Телефон', 'tel', 'tel'],
    'EMAIL' => ['Эл. почта', 'email', 'email'],
    $messageSid => ['Ваше сообщение', 'text', 'off'],
];
?>
<?php if (($arResult['FORM_RESULT'] ?? '') === 'addok'): ?>
    <?php require __DIR__ . '/success.php'; ?>
<?php elseif (!empty($arResult['ERROR']) || (int)$arResult['F_RIGHT'] < 10): ?>
    <p data-feedback-status role="alert">Форма сейчас недоступна.</p>
<?php else: ?>
    <form action="<?=htmlspecialcharsbx($feedbackAction)?>" method="post" class="form" data-feedback-form<?= $requiresConsent ? ' data-feedback-consent' : '' ?>>
        <?= bitrix_sessid_post() ?>
        <input type="hidden" name="WEB_FORM_ID" value="<?= (int)$arParams['WEB_FORM_ID'] ?>">
        <input type="hidden" name="web_form_submit" value="Y">
        <div class="flex-column">
            <?php if (!$callback): ?><div class="heading <?= $about || $business ? 's' : 'm' ?>"><?= $about || $business ? 'Контакты' : 'контакты' ?></div><?php endif; ?>
            <?php foreach ($fields as $sid => [$label, $type, $autocomplete]):
                $question = $arResult['QUESTIONS'][$sid] ?? null;
                if (($about || $business) && $sid === 'EMAIL' && ($question['REQUIRED'] ?? '') !== 'Y') continue;
                $answer = $question ? reset($question['STRUCTURE']) : null;
                if (!$answer) continue;
                $name = 'form_' . $answer['FIELD_TYPE'] . '_' . (int)$answer['ID'];
                $value = $arResult['arrVALUES'][$name] ?? '';
                $value = is_string($value) ? htmlspecialcharsbx($value) : '';
                $required = $question['REQUIRED'] === 'Y' ? 'required' : '';
                $fieldLabel = $label . ($about && $required ? ' *' : '');
                ?>
                <?php if ($sid === $messageSid): ?></div><div class="flex-column"><div class="heading <?= $about || $business ? 's' : 'm' ?>"><?= $about || $business ? 'Сообщение' : 'сообщение' ?></div><?php endif; ?>
                <div class="inputbox<?= $floatingLabels ? ' floating-label-field' : '' ?>">
                    <?php if (($about || $business) && $sid === $messageSid): ?>
                        <textarea name="<?= htmlspecialcharsbx($name) ?>" rows="1" class="input body s"
                                  placeholder="<?= htmlspecialcharsbx($business ? 'Например: 30 букетов к 8 Марта с доставкой в офис' : $fieldLabel) ?>" aria-label="<?= htmlspecialcharsbx($label) ?>" <?= $required ?>><?= $value ?></textarea>
                    <?php else: ?>
                        <input type="<?= $type ?>" name="<?= htmlspecialcharsbx($name) ?>" value="<?= $value ?>"
                        class="input body <?= $about ? 's' : 'm' ?>" placeholder="<?= htmlspecialcharsbx($fieldLabel) ?>"
                        aria-label="<?= htmlspecialcharsbx($label) ?>" autocomplete="<?= $autocomplete ?>" <?= $required ?>>
                    <?php endif; ?>
                    <?php if ($floatingLabels): ?>
                        <span class="form-label" aria-hidden="true"><?= htmlspecialcharsbx($fieldLabel) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($business && $sid === 'PHONE'): ?>
                    <div class="inputbox floating-label-field">
                        <input type="text" name="company" class="input body s" autocomplete="organization" maxlength="150"
                               placeholder="Компания" aria-label="Компания" value="<?=htmlspecialcharsbx(is_string($_POST['company'] ?? null) ? $_POST['company'] : '')?>">
                        <span class="form-label" aria-hidden="true">Компания</span>
                    </div>
                <?php endif; ?>
                <?php if ($about && $sid === 'PHONE'): ?>
                    <div class="inputbox about-request-date body s">
                        <input type="date" id="about-event-date" name="event_date" class="input body s">
                        <label for="about-event-date" class="form-label">Дата события</label>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php if ($arResult['isUseCaptcha'] === 'Y'): ?>
            <div><label>Код с картинки <?= $arResult['CAPTCHA_IMAGE'] ?> <?= $arResult['CAPTCHA_FIELD'] ?></label></div>
        <?php endif; ?>
        <?php if ($callback): ?>
            <div class="text body xs">Отправляя заявку, Вы даёте <a href="/soglasie/" class="und">согласие на обработку персональных данных</a>.</div>
            <input type="hidden" name="agree" value="Y">
            <div class="buttons flex">
                <button type="button" class="button border white" data-feedback-close>Отмена</button>
                <button type="submit" class="button beige">Заказать звонок</button>
            </div>
        <?php elseif ($about || $contacts): ?>
            <?php require __DIR__ . '/' . ($about ? 'about.php' : 'contacts.php'); ?>
        <?php else: ?>
            <label class="checkbox">
                <input type="checkbox" name="agree" value="Y" required>
                <span class="box top"></span>
                <p class="body xs">Нажимая кнопку «Отправить сообщение», я подтверждаю ознакомление и согласие с <a href="/oferta/" class="und">Условиями оферты</a> и <a href="/politika_konfidencialnosti/" class="und">Политикой конфиденциальности</a>, а также даю <a href="/soglasie/" class="und">согласие на обработку персональных данных</a>.</p>
            </label>
            <button type="submit" class="button l long beige"<?= $requiresConsent ? ' disabled' : '' ?>><?= $business ? 'Отправить запрос' : 'Отправить сообщение' ?></button>
        <?php endif; ?>
        <?php if (!empty($arResult['FORM_ERRORS'])): ?>
            <p data-feedback-status role="alert"><?= htmlspecialcharsbx(implode(' ', array_map('strip_tags', (array)$arResult['FORM_ERRORS']))) ?></p>
        <?php else: ?>
            <p data-feedback-status role="status" hidden></p>
        <?php endif; ?>
    </form>
<?php endif; ?>

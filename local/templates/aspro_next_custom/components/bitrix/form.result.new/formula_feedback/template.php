<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$kind = $arParams['FORMULA_KIND'];
if ($kind === 'resume') {
    require __DIR__ . '/resume.php';
    return;
}
$callback = $kind === 'callback';
$about = $kind === 'about';
$contacts = $kind === 'contacts';
$messageSid = $kind === 'services' ? 'QUESTION' : 'POST';
$fields = [
    'CLIENT_NAME' => [$callback ? 'Имя' : 'Ваше имя', 'text', 'name'],
    'PHONE' => ['Телефон', 'tel', 'tel'],
    'EMAIL' => ['Эл. почта', 'email', 'email'],
    $messageSid => ['Ваше сообщение', 'text', 'off'],
];
?>
<?php if (($arResult['FORM_RESULT'] ?? '') === 'addok'): ?>
    <p data-feedback-status data-feedback-success role="status">
        <?= $callback ? 'Заказ на звонок принят!' : 'Сообщение отправлено.' ?>
    </p>
<?php elseif (!empty($arResult['ERROR']) || (int)$arResult['F_RIGHT'] < 10): ?>
    <p data-feedback-status role="alert">Форма сейчас недоступна.</p>
<?php else: ?>
    <form action="/local/ajax/feedback.php?kind=<?= $kind ?>" method="post" class="form" data-feedback-form>
        <?= bitrix_sessid_post() ?>
        <input type="hidden" name="WEB_FORM_ID" value="<?= (int)$arParams['WEB_FORM_ID'] ?>">
        <input type="hidden" name="web_form_submit" value="Y">
        <div class="flex-column">
            <?php if (!$callback): ?><div class="heading m">контакты</div><?php endif; ?>
            <?php foreach ($fields as $sid => [$label, $type, $autocomplete]):
                $question = $arResult['QUESTIONS'][$sid] ?? null;
                if ($about && $sid === 'EMAIL' && ($question['REQUIRED'] ?? '') !== 'Y') continue;
                $answer = $question ? reset($question['STRUCTURE']) : null;
                if (!$answer) continue;
                $name = 'form_' . $answer['FIELD_TYPE'] . '_' . (int)$answer['ID'];
                $value = $arResult['arrVALUES'][$name] ?? '';
                $value = is_string($value) ? htmlspecialcharsbx($value) : '';
                $required = $question['REQUIRED'] === 'Y' ? 'required' : '';
                ?>
                <?php if ($sid === $messageSid): ?></div><div class="flex-column"><div class="heading m">сообщение</div><?php endif; ?>
                <div class="inputbox<?= $contacts ? ' floating-label-field' : '' ?>">
                    <?php if ($about && $sid === 'POST'): ?>
                        <textarea name="<?= htmlspecialcharsbx($name) ?>" rows="1" class="input body m"
                                  placeholder="<?= htmlspecialcharsbx($label) ?>" aria-label="<?= htmlspecialcharsbx($label) ?>" <?= $required ?>><?= $value ?></textarea>
                    <?php else: ?>
                        <input type="<?= $type ?>" name="<?= htmlspecialcharsbx($name) ?>" value="<?= $value ?>"
                        class="input body m" placeholder="<?= htmlspecialcharsbx($label) ?>"
                        aria-label="<?= htmlspecialcharsbx($label) ?>" autocomplete="<?= $autocomplete ?>" <?= $required ?>>
                    <?php endif; ?>
                    <?php if ($contacts): ?>
                        <span class="form-label" aria-hidden="true"><?= htmlspecialcharsbx($label) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($about && $sid === 'PHONE'): ?>
                    <div class="about-request-date"><label for="about-event-date" class="label">Дата события</label>
                        <input type="date" id="about-event-date" name="event_date" class="input body m"></div>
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
        <?php elseif ($about): ?>
            <label class="checkbox">
                <input type="checkbox" name="agree" value="Y" required>
                <span class="box top"></span>
                <span class="body xs">Даю согласие на обработку персональных данных в соответствии с <a href="/politika_konfidencialnosti/" class="und">Политикой конфиденциальности</a></span>
            </label>
            <button type="submit" class="button l long beige">Отправить заявку</button>
        <?php else: ?>
            <label class="checkbox">
                <input type="checkbox" name="agree" value="Y" required>
                <span class="box top"></span>
                <p class="body xs">Нажимая кнопку «Отправить сообщение», я подтверждаю ознакомление и согласие с <a href="/oferta/" class="und">Условиями оферты</a> и <a href="/politika_konfidencialnosti/" class="und">Политикой конфиденциальности</a>, а также даю <a href="/soglasie/" class="und">согласие на обработку персональных данных</a>.</p>
            </label>
            <button type="submit" class="button l long beige">Отправить сообщение</button>
        <?php endif; ?>
        <?php if (!empty($arResult['FORM_ERRORS'])): ?>
            <p data-feedback-status role="alert"><?= htmlspecialcharsbx(implode(' ', array_map('strip_tags', (array)$arResult['FORM_ERRORS']))) ?></p>
        <?php else: ?>
            <p data-feedback-status role="status" hidden></p>
        <?php endif; ?>
    </form>
<?php endif; ?>

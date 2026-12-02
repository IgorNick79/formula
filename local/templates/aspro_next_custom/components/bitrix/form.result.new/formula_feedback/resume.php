<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

if (($arResult['FORM_RESULT'] ?? '') === 'addok'): ?>
    <p data-feedback-status data-feedback-success role="status">Отклик отправлен.</p>
<?php elseif (!empty($arResult['ERROR']) || (int)$arResult['F_RIGHT'] < 10): ?>
    <p data-feedback-status role="alert">Форма сейчас недоступна.</p>
<?php else:
    $questions = $arResult['QUESTIONS'];
    $fields = [
        'CLIENT_NAME' => ['Ваше имя', 'text', 'name'],
        'PHONE' => ['Телефон', 'tel', 'tel'],
        'POST' => ['Вакансия', 'text', 'off'],
        'RESUME_TEXT' => ['Опыт, ссылка на портфолио или соцсети', 'textarea', 'off'],
        'FILE' => ['Резюме', 'file', 'off'],
        'EMAIL' => ['Эл. почта', 'email', 'email'],
    ];
    ?>
    <form action="/local/ajax/feedback.php?kind=resume" method="post" enctype="multipart/form-data" class="form vacancy-application-form" data-feedback-form>
        <?= bitrix_sessid_post() ?>
        <input type="hidden" name="WEB_FORM_ID" value="<?= (int)$arParams['WEB_FORM_ID'] ?>">
        <input type="hidden" name="web_form_submit" value="Y">
        <?php foreach ($fields as $sid => [$label, $type, $autocomplete]):
            $question = $questions[$sid] ?? null;
            if (!$question) continue;
            if (in_array($sid, ['FILE', 'EMAIL'], true) && $question['REQUIRED'] !== 'Y') continue;
            $answer = reset($question['STRUCTURE']);
            if (!$answer) continue;
            $name = 'form_' . $answer['FIELD_TYPE'] . '_' . (int)$answer['ID'];
            $required = $question['REQUIRED'] === 'Y' ? 'required' : '';
            ?>
            <div class="vacancy-application-field">
                <?php if ($sid === 'POST' || $type === 'file'): ?>
                    <label class="label" for="resume-<?= $sid ?>"><?= $label ?><?= $required ? ' *' : '' ?></label>
                <?php endif; ?>
                <?php if ($type === 'textarea'): ?>
                    <textarea id="resume-<?= $sid ?>" name="<?= htmlspecialcharsbx($name) ?>" class="input body m" rows="1"
                              placeholder="<?= $label ?>" aria-label="<?= $label ?>" <?= $required ?>></textarea>
                <?php else: ?>
                    <input id="resume-<?= $sid ?>" type="<?= $type ?>" name="<?= htmlspecialcharsbx($name) ?>" <?= $type === 'file' ? 'class="body xs"' : 'class="input body m"' ?>
                           autocomplete="<?= $autocomplete ?>" placeholder="<?= $label ?>" aria-label="<?= $label ?>"
                           <?= $sid === 'POST' ? 'data-feedback-vacancy' : '' ?> <?= $required ?>>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if ($arResult['isUseCaptcha'] === 'Y'): ?>
            <div><label>Код с картинки <?= $arResult['CAPTCHA_IMAGE'] ?> <?= $arResult['CAPTCHA_FIELD'] ?></label></div>
        <?php endif; ?>
        <label class="checkbox">
            <input type="checkbox" name="agree" value="Y" required>
            <span class="box top"></span>
            <span class="body xs">Даю согласие на обработку персональных данных в соответствии с <a href="/politika_konfidencialnosti/" class="und">Политикой конфиденциальности</a></span>
        </label>
        <button type="submit" class="button l beige">Отправить отклик</button>
        <?php if (!empty($arResult['FORM_ERRORS'])): ?>
            <p data-feedback-status role="alert"><?= htmlspecialcharsbx(implode(' ', array_map('strip_tags', (array)$arResult['FORM_ERRORS']))) ?></p>
        <?php else: ?>
            <p data-feedback-status role="status" hidden></p>
        <?php endif; ?>
    </form>
<?php endif; ?>

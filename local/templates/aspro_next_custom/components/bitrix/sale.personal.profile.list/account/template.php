<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (!empty($arResult['ERROR_MESSAGE'])) {
    ShowError($arResult['ERROR_MESSAGE']);
}
?>
<div class="personal-address-list" id="nav_start">
    <?php if (!empty($arResult['PROFILES'])): ?>
        <details class="personal-address-sort">
            <summary class="link-slide underline">Сортировка</summary>
            <ul>
                <?php foreach (['DATE_UPDATE' => 'Дата', 'NAME' => 'Название', 'ID' => 'Номер', 'PERSON_TYPE_ID' => 'Тип'] as $field => $label): ?>
                    <li class="body s">
                        <span><?= $label ?></span>
                        <a class="link-slide" href="<?= $arResult['URL'] ?>by=<?= $field ?>&amp;order=asc#nav_start" aria-label="<?= $label ?> по возрастанию">↑</a>
                        <a class="link-slide" href="<?= $arResult['URL'] ?>by=<?= $field ?>&amp;order=desc#nav_start" aria-label="<?= $label ?> по убыванию">↓</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </details>
        <ul class="personal-address-cards">
            <?php foreach ($arResult['PROFILES'] as $profile): ?>
                <li>
                    <h2 class="heading s"><?= $profile['NAME'] ?></h2>
                    <p class="body s"><?= $profile['DATE_UPDATE'] ?> · <?= $profile['PERSON_TYPE']['NAME'] ?></p>
                    <div class="personal-address-actions">
                        <a class="link-slide underline" href="<?= htmlspecialcharsbx($profile['URL_TO_DETAIL']) ?>">Изменить</a>
                        <a class="link-slide underline" href="<?= htmlspecialcharsbx(html_entity_decode($profile['URL_TO_DETELE'], ENT_QUOTES, 'UTF-8')) ?>"
                           onclick="return confirm('Удалить этот адрес?')">Удалить</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <?= $arResult['NAV_STRING'] ?? '' ?>
    <?php elseif (($arResult['USER_IS_NOT_AUTHORIZED'] ?? '') !== 'Y'): ?>
        <p class="body m">Сохранённых адресов пока нет.</p>
    <?php endif; ?>
</div>

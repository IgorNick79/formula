<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$this->setFrameMode(true);
$showForm = ($arParams['FORM'] ?? '') === 'Y';
$steps = [
    ['Отклик', 'Заполните форму или позвоните нам'],
    ['Звонок', 'Перезвоним, расскажем об условиях и ответим на вопросы'],
    ['Знакомство', 'Пригласим в салон и познакомим с командой'],
    ['Пробный день', 'Поработаете вместе с нами и решим, подходим ли друг другу'],
];
?>
<?php if (!$arResult['ITEMS']): ?>
    <section class="vacancy-wrap vacancy-empty">
        <h2 class="display s beige">Сейчас открытых вакансий нет</h2>
        <p class="body s">Но мы всегда рады новым людям, которые любят цветы.<br class="vacancy-desktop-break">
            Расскажите о себе, и мы будем знать о вас, когда появится подходящее место.</p>
        <?php if ($showForm): ?><button type="button" class="button l beige" data-popup="resume">Отправить отклик</button><?php endif; ?>
    </section>
<?php else: ?>
    <section class="vacancy-wrap vacancy-list" aria-labelledby="vacancy-open">
        <h2 class="heading l" id="vacancy-open">Открытые вакансии</h2>
        <?php foreach ($arResult['ITEMS'] as $item):
            $this->AddEditAction($item['ID'], $item['EDIT_LINK'], CIBlock::GetArrayByID($item['IBLOCK_ID'], 'ELEMENT_EDIT'));
            $this->AddDeleteAction($item['ID'], $item['DELETE_LINK'], CIBlock::GetArrayByID($item['IBLOCK_ID'], 'ELEMENT_DELETE'));
            $name = htmlspecialcharsbx($item['~NAME']);
            $preview = (string)($item['~PREVIEW_TEXT'] ?? '');
            $detail = (string)($item['~DETAIL_TEXT'] ?? '');
            $description = $preview !== '' ? $preview : $detail;
            $descriptionType = $preview !== '' ? $item['PREVIEW_TEXT_TYPE'] : $item['DETAIL_TEXT_TYPE'];
            $salary = trim(implode(', ', (array)($item['DISPLAY_PROPERTIES']['PAY']['VALUE'] ?? [])));
            if (preg_match('/^(от\s+)?(\d{1,3}(?:[.\h]\d{3})+|\d+)(?:\h*₽)?$/iu', $salary, $salaryParts)) {
                $salary = $salaryParts[1] . number_format((int)preg_replace('/\D/', '', $salaryParts[2]), 0, ',', ' ') . ' ₽';
            }
            ?>
            <article id="<?= $this->GetEditAreaId($item['ID']) ?>" class="vacancy-item">
                <h3 class="display s beige"><?= $name ?></h3>
                <div class="vacancy-description body s">
                    <?= $descriptionType === 'html' ? $description : nl2br(htmlspecialcharsbx($description)) ?>
                    <?php if (($arParams['SHOW_DETAIL_LINK'] ?? '') === 'Y' && $preview !== '' && $detail !== '' && !empty($item['DETAIL_PAGE_URL'])): ?>
                        <a class="link-slide underline" href="<?= htmlspecialcharsbx($item['DETAIL_PAGE_URL']) ?>">Подробнее о вакансии</a>
                    <?php endif; ?>
                </div>
                <div class="vacancy-item-action">
                    <?php if ($salary !== ''): ?><p class="data metric-m"><?= htmlspecialcharsbx($salary) ?></p><?php endif; ?>
                    <?php if ($showForm): ?><button type="button" class="button l beige" data-popup="resume" data-vacancy-title="<?= $name ?>">Откликнуться</button><?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        <?= $arResult['NAV_STRING'] ?>
    </section>
    <section class="vacancy-wrap vacancy-steps">
        <h2 class="heading l">Как мы знакомимся</h2>
        <ol>
            <?php foreach ($steps as $index => [$title, $description]): ?>
                <li><span class="label strong">Шаг <?= $index + 1 ?></span><h3 class="data metric-m"><?= $title ?></h3><p class="body m"><?= $description ?></p></li>
            <?php endforeach; ?>
        </ol>
    </section>
<?php endif; ?>

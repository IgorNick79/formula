<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$channels = ['SMS', 'E-mail', 'Telegram'];
$notificationTypes = ['Статус заказа', 'Напоминания о важных датах'];
?>
<section class="personal-settings-section" aria-labelledby="settings-notifications-title">
    <h2 class="heading l" id="settings-notifications-title">Уведомления</h2>
    <p class="body xs personal-settings-unavailable" id="settings-notifications-note">Настройки уведомлений пока недоступны.</p>
    <table class="personal-settings-notifications body s" aria-describedby="settings-notifications-note">
        <thead>
            <tr>
                <td></td>
                <?php foreach ($channels as $channel): ?>
                    <th scope="col" class="label strong"><?= $channel ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($notificationTypes as $type): ?>
                <tr>
                    <th scope="row"><?= $type ?></th>
                    <?php foreach ($channels as $channel): ?>
                        <td><input type="checkbox" class="personal-settings-checkbox"
                                   aria-label="<?= htmlspecialcharsbx($type . ' — ' . $channel) ?>" disabled></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<section class="personal-settings-section" aria-labelledby="settings-consents-title">
    <h2 class="heading l" id="settings-consents-title">Согласия на рекламные рассылки</h2>
    <div class="personal-settings-consent-controls body s" role="group" aria-describedby="settings-consents-note">
        <?php foreach ($channels as $channel): ?>
            <label><input type="checkbox" class="personal-settings-checkbox" disabled><?= $channel ?></label>
        <?php endforeach; ?>
    </div>
    <p class="body xs personal-settings-consent-status" id="settings-consents-note">Управление согласиями пока недоступно.</p>
    <div class="personal-settings-revoke">
        <span class="link-slide underline dashed ui m" aria-disabled="true">Отозвать согласие</span>
        <p class="body xs">Отзыв согласия приведёт к удалению аккаунта</p>
    </div>
    <a class="link-slide underline dashed ui m" href="<?= SITE_DIR ?>politika_konfidencialnosti/">Политика обработки персональных данных</a>
</section>
<section class="personal-settings-section" aria-labelledby="settings-deletion-title">
    <h2 class="heading l" id="settings-deletion-title">Удаление аккаунта</h2>
    <p class="body s">Удалим профиль, адреса, избранное, важные даты и баллы. После подтверждения вернуть данные будет нельзя.</p>
    <span class="link-slide underline dashed ui m personal-settings-delete" aria-disabled="true">Удалить аккаунт</span>
</section>

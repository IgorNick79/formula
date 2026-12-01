<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$providerIcons = [
    'YandexOAuth' => 'settings-yandex.svg',
    'VKontakte' => 'settings-vk.svg',
    'MailRu2' => 'settings-mail.svg',
    'MyMailRu' => 'settings-mail.svg',
];
$accounts = [];
$legacyServices = [];
foreach ($arResult['DB_SOCSERV_USER'] as $profile) {
    $accounts[] = [$profile['EXTERNAL_AUTH_ID'], $profile, $arResult['AUTH_SERVICES_ICONS'][$profile['EXTERNAL_AUTH_ID']] ?? []];
}
foreach ($arResult['AUTH_SERVICES'] as $provider => $service) {
    if (is_array($service['FORM_HTML']) && !empty($service['FORM_HTML']['ON_CLICK'])) {
        $accounts[] = [$provider, null, $service];
    } else {
        $legacyServices[$provider] = $service;
    }
}
$order = array_flip(array_keys($providerIcons));
usort($accounts, static function ($first, $second) use ($order) {
    return ($order[$first[0]] ?? PHP_INT_MAX) <=> ($order[$second[0]] ?? PHP_INT_MAX);
});
?>
<section class="soc-avt personal-settings-social" aria-label="Вход через соцсети">
    <h3 class="heading s">Вход через соцсети</h3>
    <ul class="soc-serv-accounts">
        <?php foreach ($accounts as [$provider, $profile, $service]): ?>
            <li class="personal-settings-social-row">
                <div class="personal-settings-social-identity body s">
                    <?php if (isset($providerIcons[$provider])): ?>
                        <img src="<?= $templateFolder ?>/images/<?= $providerIcons[$provider] ?>" alt="">
                    <?php else: ?>
                        <i class="bx-ss-icon <?= htmlspecialcharsbx($service['ICON'] ?? 'openid') ?>" aria-hidden="true"></i>
                    <?php endif; ?>
                    <span><?= htmlspecialcharsbx($service['NAME'] ?? $provider) ?></span>
                    <?php if ($profile && $profile['VIEW_NAME'] !== ''): ?>
                        <em><?= $profile['VIEW_NAME'] ?></em>
                    <?php endif; ?>
                </div>
                <span class="personal-settings-social-state body s">
                    <?php if ($profile): ?><svg width="16" height="16" aria-hidden="true"><use href="#icon-tick"></use></svg><?php endif; ?>
                    <?= $profile ? 'Привязан' : 'Не привязан' ?>
                </span>
                <?php if (!$profile): ?>
                    <a class="button sm beige border" href="javascript:void(0)" <?= $service['FORM_HTML']['ON_CLICK'] ?>>Привязать</a>
                <?php elseif (!empty($profile['DELETE_LINK'])): ?>
                    <a class="button sm beige border" href="<?= htmlspecialcharsbx($profile['DELETE_LINK']) ?>" onclick="return confirm(<?= htmlspecialcharsbx(json_encode(GetMessage('SS_PROFILE_DELETE_CONFIRM'), JSON_HEX_APOS | JSON_HEX_QUOT)) ?>)">Отвязать</a>
                <?php else: ?>
                    <button class="button sm beige border" disabled type="button">Отвязать</button>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($legacyServices): ?>
        <?php $APPLICATION->IncludeComponent('bitrix:socserv.auth.form', 'main', [
            'AUTH_SERVICES' => $legacyServices,
            'CURRENT_SERVICE' => $arResult['CURRENT_SERVICE'],
            'AUTH_URL' => $arResult['CURRENTURL'],
            'POST' => $arResult['POST'],
            'SHOW_TITLES' => 'N',
            'FOR_SPLIT' => 'Y',
            'AUTH_LINE' => 'N',
        ], $component, ['HIDE_ICONS' => 'Y']); ?>
    <?php endif; ?>
    <p class="body xs personal-settings-social-note">Нельзя отвязать единственный способ входа</p>
</section>

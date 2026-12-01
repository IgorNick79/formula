<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
use Bitrix\Main\Localization\Loc;

$APPLICATION->AddChainItem(Loc::getMessage("SPS_CHAIN_PRIVATE"));
$APPLICATION->SetTitle("Настройки");

$isSettingsPage = true;
$passwordChanges = \Bitrix\Main\Authentication\Internal\UserPasswordTable::getList([
    'select' => ['DATE_CHANGE'],
    'filter' => ['=USER_ID' => (int)$USER->GetID()],
    'order' => ['ID' => 'DESC'],
    'limit' => 2,
])->fetchAll();
// Bitrix adds the first history entry when it creates the account.
$passwordChanged = count($passwordChanges) > 1 ? $passwordChanges[0]['DATE_CHANGE'] : null;
include(__DIR__.'/_header.php');
?>
<section class="personal-settings">
<h2 class="heading l">Личные данные</h2>
<?$APPLICATION->IncludeComponent(
	"bitrix:main.profile",
	"profile",
	array(
		"SET_TITLE" => "N",
		"FORMULA_SETTINGS" => "Y",
		"AJAX_MODE" => $arParams['AJAX_MODE_PRIVATE'],
		"SEND_INFO" => $arParams["SEND_INFO_PRIVATE"],
		"CHECK_RIGHTS" => $arParams['CHECK_RIGHTS_PRIVATE']
	),
	$component
);?>
<div class="personal-settings-security">
    <h2 class="heading l">Вход и безопасность</h2>
    <div class="personal-settings-password-row">
        <div>
            <p class="body s">Пароль</p>
            <?php if ($passwordChanged instanceof \Bitrix\Main\Type\DateTime): ?>
                <p class="body xs personal-password-date">Изменён <time datetime="<?= $passwordChanged->format('Y-m-d') ?>"><?= $passwordChanged->format('d.m.Y') ?></time></p>
            <?php endif; ?>
        </div>
        <a class="button sm beige border" data-personal-password-open href="<?= SITE_DIR ?>personal/change-password/" aria-label="Изменить пароль">Изменить</a>
    </div>
    <?php if (\Bitrix\Main\Loader::includeModule('socialservices')): ?>
        <?php $APPLICATION->IncludeComponent('bitrix:socserv.auth.split', 'main', [
            'SUFFIX' => 'form',
            'SHOW_PROFILES' => 'Y',
            'ALLOW_DELETE' => 'Y',
            'FORMULA_SETTINGS' => 'Y',
        ], $component); ?>
    <?php endif; ?>
<dialog class="personal-password-dialog" aria-label="Смена пароля" data-personal-password-dialog>
    <button type="button" class="personal-password-close" aria-label="Закрыть">
        <img src="<?= SITE_TEMPLATE_PATH ?>/include/auth-modal/assets/close.svg" width="24" height="24" alt="">
    </button>
    <iframe data-personal-password-frame title="Форма смены пароля"></iframe>
</dialog>
<a href="<?= SITE_DIR ?>auth/forgot-password/?auth_frame=1" data-auth-open="recovery" data-personal-recovery-trigger hidden>Забыли пароль?</a>
<script src="<?= $templateFolder ?>/account.js" defer></script>
</div>
<?php require __DIR__ . '/settings-preferences.php'; ?>
</section>
<?include(__DIR__.'/_footer.php');?>

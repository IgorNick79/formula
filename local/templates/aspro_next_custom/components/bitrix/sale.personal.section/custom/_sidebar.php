<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$base = ($arResult['SEF_FOLDER'] ?? '') ?: SITE_DIR . 'personal/';
$pages = [];
if (($arParams['SHOW_ORDER_PAGE'] ?? 'Y') === 'Y') $pages[] = [$arResult['PATH_TO_ORDERS'] ?? $base . 'orders/', 'Заказы'];
$pages[] = [SITE_DIR . 'favorites/', 'Избранное'];
$pages[] = [$base . '?section=loyalty', 'Мои баллы'];
if (($arParams['SHOW_PROFILE_PAGE'] ?? 'Y') === 'Y') $pages[] = [$arResult['PATH_TO_PROFILE'] ?? $base . 'profiles/', 'Мои адреса'];
if (($arParams['SHOW_PRIVATE_PAGE'] ?? 'Y') === 'Y') $pages[] = [$arResult['PATH_TO_PRIVATE'] ?? $base . 'private/', 'Настройки'];

$currentPath = rtrim($APPLICATION->GetCurPage(false), '/') . '/';
$loyalty = $currentPath === rtrim($base, '/') . '/' && ($_GET['section'] ?? '') === 'loyalty';
?>
<nav class="personal-navigation" aria-label="Разделы личного кабинета">
    <ul class="block-sticky heading s personal-nav">
        <?php foreach ($pages as [$url, $label]):
            $active = $label === 'Мои баллы' ? $loyalty : strpos($currentPath, rtrim(parse_url($url, PHP_URL_PATH), '/') . '/') === 0;
        ?>
            <li<?= $active ? ' class="active"' : '' ?>><a href="<?= htmlspecialcharsbx($url) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= htmlspecialcharsbx($label) ?></a></li>
        <?php endforeach ?>
        <li>
            <form method="post" action="<?= htmlspecialcharsbx(SITE_DIR) ?>">
                <?= bitrix_sessid_post() ?>
                <input type="hidden" name="logout" value="yes">
                <button class="heading s" type="submit">Выйти</button>
            </form>
        </li>
    </ul>
</nav>

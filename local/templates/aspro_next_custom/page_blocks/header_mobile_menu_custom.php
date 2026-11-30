<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$menuAssets = SITE_TEMPLATE_PATH . '/page_blocks/mobile-navigation';
$collectionLinks = $_mmListCollections;
if ($_mmFirst) array_unshift($collectionLinks, $_mmFirst);

$catalogGroups = [
    'Найти букет по поводу' => $mmFinderData['POVOD'] ?? [],
    'Найти букет по цветку' => $mmFinderData['FLOWER_TYPE'] ?? [],
];
$levels = [
    'catalog' => [
        'title' => 'Каталог', 'all' => 'Весь каталог', 'url' => SITE_DIR . 'catalog/all/',
        'groups' => $catalogGroups,
    ],
    'collections' => [
        'title' => 'Коллекции', 'all' => 'Все коллекции', 'url' => SITE_DIR . 'catalog/',
        'groups' => ['Коллекции' => $collectionLinks, 'Композиции' => $_mmListCompositions],
    ],
];
?>
<link rel="stylesheet" href="<?= $menuAssets ?>/style.css" media="(max-width: 999px)">
<script src="<?= $menuAssets ?>/script.js" defer></script>
<dialog id="mobile-navigation" class="mobile-only" aria-label="Меню сайта">
    <div class="mobile-navigation-bar">
        <button type="button" data-mobile-close aria-label="Закрыть меню">
            <svg class="icon" aria-hidden="true"><use href="#icon-close"></use></svg>
        </button>
        <a class="mb-logo" href="<?= SITE_DIR ?>" aria-label="На главную">
            <svg width="72" height="40" aria-hidden="true"><use href="<?= SITE_TEMPLATE_PATH ?>/sprites/logo.svg#logo-mobile"></use></svg>
        </a>
        <div class="icons">
            <button type="button" class="search-trigger" data-mobile-launch aria-label="Поиск">
                <svg class="icon" aria-hidden="true"><use href="#icon-search"></use></svg>
            </button>
            <a href="<?= SITE_DIR ?>basket/" class="cart-trigger" data-mobile-launch aria-label="Корзина">
                <svg class="icon" aria-hidden="true"><use href="#icon-cart"></use></svg>
            </a>
        </div>
    </div>
    <div class="mobile-navigation-scroll">
        <nav aria-label="Разделы сайта">
            <div data-mobile-panel="root">
                <?php $APPLICATION->IncludeComponent('bitrix:menu', 'mobile_navigation', [
                    'ROOT_MENU_TYPE' => 'top',
                    'CHILD_MENU_TYPE' => 'top',
                    'MAX_LEVEL' => '1',
                    'USE_EXT' => 'N',
                    'DELAY' => 'N',
                    'ALLOW_MULTI_SELECT' => 'N',
                    'MENU_CACHE_TYPE' => 'A',
                    'MENU_CACHE_TIME' => '3600',
                    'MENU_CACHE_USE_GROUPS' => 'Y',
                    'MENU_CACHE_GET_VARS' => [],
                ], false, ['HIDE_ICONS' => 'Y']); ?>
                <ul class="mobile-navigation-list mobile-navigation-account ui l">
                    <li><a href="<?= SITE_DIR ?>personal/" data-mobile-launch<?= !$USER->IsAuthorized() && !str_starts_with($APPLICATION->GetCurDir(), SITE_DIR . 'order/') ? ' data-auth-open' : '' ?>>Личный кабинет</a></li>
                    <li><a href="<?= SITE_DIR ?>favorites/">Избранное</a></li>
                </ul>
                <address class="mobile-navigation-contact body m">
                    <a href="tel:+78123170800">+7 (812) 317-08-00</a>
                </address>
            </div>
            <?php foreach ($levels as $name => $level): ?>
                <section id="mobile-level-<?= $name ?>" data-mobile-panel="<?= $name ?>" hidden>
                    <button class="mobile-navigation-back ui l" type="button" data-mobile-level="root"><span aria-hidden="true">‹</span> Назад</button>
                    <h2 class="heading l"><?= htmlspecialcharsbx($level['title']) ?></h2>
                    <a class="link-slide underline" href="<?= htmlspecialcharsbx($level['url']) ?>"><span><?= htmlspecialcharsbx($level['all']) ?></span></a>
                    <?php if ($name === 'catalog'): ?>
                        <ul class="mobile-navigation-list ui l">
                            <?php foreach (['showcase' => 'Витрина', 'popular' => 'Популярные', 'new' => 'Новинки'] as $filter => $label): ?>
                                <li><a href="<?= SITE_DIR ?>catalog/all/?filter=<?= $filter ?>"><?= $label ?></a></li>
                            <?php endforeach ?>
                        </ul>
                    <?php endif ?>
                    <?php foreach ($level['groups'] as $label => $links): ?>
                        <?php if (!$links) continue; ?>
                        <h3 class="mobile-navigation-group ui l beige"><?= htmlspecialcharsbx($label) ?></h3>
                        <ul class="mobile-navigation-list ui l">
                            <?php foreach ($links as $link): ?>
                                <li><a href="<?= htmlspecialcharsbx($link['URL']) ?>"><?= htmlspecialcharsbx($link['NAME']) ?></a></li>
                            <?php endforeach ?>
                        </ul>
                    <?php endforeach ?>
                </section>
            <?php endforeach ?>
        </nav>
    </div>
</dialog>

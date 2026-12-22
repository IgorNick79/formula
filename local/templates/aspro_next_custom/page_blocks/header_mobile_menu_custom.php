<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$menuAssets = SITE_TEMPLATE_PATH . '/page_blocks/mobile-navigation';

$catalogGroups = [
    'Найти букет по поводу' => $mmFinderData['POVOD'] ?? [],
    'Найти букет по цветку' => $mmFinderData['FLOWER_TYPE'] ?? [],
    'Найти букет по бюджету' => $mmBudgetLinks,
    'Аксессуары и подарки' => [
        ['NAME' => 'Подарочная карта', 'URL' => SITE_DIR . 'gift-card/'],
        ['NAME' => 'Воздушные шары', 'URL' => SITE_DIR . 'catalog/vozdushnye_shary/'],
        ['NAME' => 'Вазы', 'URL' => SITE_DIR . 'catalog/vazy/'],
    ],
];
$menuCollections = array_merge($_mmListCollections, $_mmListCompositions);
$menuPromo = $_mmListCollections[0] ?? null;
$levels = [
    'catalog' => ['title' => 'Каталог', 'all' => 'весь каталог', 'url' => SITE_DIR . 'catalog/all/'],
    'collections' => ['title' => 'Коллекции', 'all' => 'все коллекции', 'url' => SITE_DIR . 'catalog/'],
] + $navigationPanels;
$menuVersion = max(filemtime(__DIR__ . '/mobile-navigation/style.css'), filemtime(__DIR__ . '/mobile-navigation/script.js'));
?>
<link rel="stylesheet" href="<?= $menuAssets ?>/style.css?v=<?=$menuVersion?>" media="(max-width: 999px)">
<script src="<?= $menuAssets ?>/script.js?v=<?=$menuVersion?>" defer></script>
<dialog id="mobile-navigation" class="mobile-only" aria-label="Меню сайта">
    <div class="mb-main mobile-navigation-bar">
        <button type="button" data-mobile-close aria-label="Закрыть меню">
            <svg class="icon" aria-hidden="true"><use href="#icon-close"></use></svg>
            <svg class="icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M3 6H21M3 12H21M3 18H21" stroke-width="1.5" stroke-linecap="round" stroke="currentColor"/>
            </svg>
        </button>
        <a class="mb-logo" href="<?= SITE_DIR ?>" aria-label="На главную">
            <img src="<?= SITE_TEMPLATE_PATH ?>/images/logo-mobile.png" width="72" height="40" alt="" style="display: block">
        </a>
        <div class="icons">
            <button type="button" class="search-trigger" data-mobile-launch aria-label="Поиск">
                <svg class="icon" aria-hidden="true"><use href="#icon-search"></use></svg>
            </button>
            <?php $renderHeaderCart('formula-cart-menu', true); ?>
        </div>
    </div>
    <nav class="mobile-navigation-scroll" aria-label="Разделы сайта">
        <div class="mobile-menu-bg"></div>
        <div data-mobile-panel="root">
            <?php if ($menuPromo && $menuPromo['CODE']): ?>
                <a class="mobile-promo" href="<?=htmlspecialcharsbx($menuPromo['URL'])?>">
                    <img width="56" height="56" src="<?=htmlspecialcharsbx($menuPromo['PICTURE'])?>" alt="" loading="lazy">
                    <div class="ui l"><?=htmlspecialcharsbx($menuPromo['PREVIEW_NAME'])?>
                        <div class="label"><?=htmlspecialcharsbx(strip_tags($menuPromo['ANONS']))?></div>
                    </div>
                </a>
            <?php endif ?>
            <?php $APPLICATION->IncludeComponent('bitrix:menu', 'mobile_navigation', [
                'ROOT_MENU_TYPE' => 'top',
                'CHILD_MENU_TYPE' => 'top',
                'MAX_LEVEL' => '1',
                'USE_EXT' => 'Y',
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
            <div class="mobile-help">
                <div class="heading m beige">Нужна помощь с выбором?</div>
                <p class="body s">Просто свяжитесь с нами и мы с радостью поможем найти ваш идеальный букет</p>
                <div class="ui m">
                    <a href="tel:+78123170800"><img src="<?=$menuAssets?>/phone.svg" width="24" height="24" alt="">+7 (812) 317-08-00</a>
                    <a class="link-slide underline" href="tel:+78123170800" data-popup="callback" data-mobile-launch>Обратный звонок</a>
                </div>
                <div class="ui m">
                    <a href="mailto:info@formulabuketa.ru"><img src="<?=$menuAssets?>/mail.svg" width="24" height="24" alt="">info@formulabuketa.ru</a>
                    <a class="link-slide underline" href="/contacts/#feedback-contact">Задать вопрос</a>
                </div>
            </div>
            <div class="mobile-social">
                <?php foreach (['telegram' => ['Telegram', 'https://t.me/formulabuketa_online'], 'vk' => ['ВКонтакте', 'https://vk.ru/formulabuketaspb']] as $icon => [$label, $href]): ?>
                    <a href="<?=$href?>" target="_blank" rel="noopener nofollow" aria-label="<?=$label?>">
                        <svg width="32" height="32" aria-hidden="true"><use href="<?=SITE_TEMPLATE_PATH?>/sprites/common.svg#<?=$icon?>"></use></svg>
                    </a>
                <?php endforeach ?>
            </div>
        </div>
        <?php foreach ($levels as $name => $level): ?>
            <section id="mobile-level-<?= $name ?>" data-mobile-panel="<?= $name ?>" inert hidden>
                <div class="mobile-subhead ui m">
                    <button class="mobile-navigation-back" type="button" data-mobile-level="root">
                        <svg width="16" height="16" aria-hidden="true"><use href="#icon-arrs"></use></svg>
                        <span class="link-slide underline">Меню</span>
                    </button>
                    <h2 class="ui l"><?=htmlspecialcharsbx($level['title'])?></h2>
                    <?php if (isset($level['url'])): ?>
                        <a class="link-slide underline" href="<?=htmlspecialcharsbx($level['url'])?>"><?=htmlspecialcharsbx(mb_strtolower($level['all']))?></a>
                    <?php endif ?>
                </div>
                <?php if ($name === 'catalog'): ?>
                    <?php require __DIR__ . '/mobile-navigation/catalog.php'; ?>
                <?php else: ?>
                    <div class="mobile-menu-cards">
                        <?php foreach ($name === 'collections' ? $menuCollections : $level['items'] as $key => $card):
                            if ($name === 'collections') {
                                if (!$card['CODE']) continue;
                                $title = $card['PREVIEW_NAME'];
                                $url = $card['URL'];
                                $photo = $card['PICTURE'];
                                $description = strip_tags($card['ANONS']);
                            } else {
                                [$title, $url, $photo, $description] = $card;
                                if ($key === 'company') $photo = $menuAssets . '/company.jpg';
                                if ($key === 'individual' && !$url) $url = SITE_DIR . 'services/#services-request';
                            }
                            if (!$url) continue;
                        ?>
                            <a class="mobile-menu-card round-clip" href="<?=htmlspecialcharsbx($url)?>">
                                <img src="<?=htmlspecialcharsbx($photo)?>" loading="lazy" alt="">
                                <div class="display s"><?=htmlspecialcharsbx($title)?></div>
                                <?php if ($description !== ''): ?><div class="body s"><?=htmlspecialcharsbx($description)?></div><?php endif ?>
                            </a>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            </section>
        <?php endforeach ?>
    </nav>
</dialog>

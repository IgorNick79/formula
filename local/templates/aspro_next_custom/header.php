<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();?>
<?IncludeTemplateLangFile(__FILE__);?>
<?
global $APPLICATION;
$bIncludedModule = \Bitrix\Main\Loader::includeModule("aspro.next");
$isPrint = (isset($_REQUEST['print']));
$isCheckoutPage = $APPLICATION->GetCurDir() === SITE_DIR . 'order/';
$isFavoritesPage = $APPLICATION->GetCurDir() === SITE_DIR . 'favorites/';
$isAccountFavorites = $USER->IsAuthorized() && $isFavoritesPage;
$isAboutOverview = in_array($APPLICATION->GetCurPage(false), [SITE_DIR . 'company/', SITE_DIR . 'company/index.php'], true);
$isServicesOverview = in_array($APPLICATION->GetCurPage(false), [SITE_DIR . 'services/', SITE_DIR . 'services/index.php'], true);
$catalogPagePath = $APPLICATION->GetCurPage(false);
if (preg_match('~^/catalog(?:/|$)~', $catalogPagePath)) {
    // bitrix:catalog main-custom: #SECTION_CODE_PATH#/#ELEMENT_ID#/
    $isCatalogProductPage = preg_match('~^/catalog/(?:[^/]+/)+[0-9]+/?$~D', $catalogPagePath);
    $isCollectionsOverview = in_array($catalogPagePath, ['/catalog', '/catalog/', '/catalog/index.php'], true);
    $APPLICATION->SetPageProperty('HAS_HERO', ($isCollectionsOverview || $isCatalogProductPage) ? 'N' : 'Y');
}
$navigationAssets = \Bitrix\Main\Page\Asset::getInstance();
if ($APPLICATION->GetPageProperty('HAS_HERO') === 'Y' || $isAboutOverview || $APPLICATION->GetCurPage(false) === SITE_DIR . 'corporative/') {
    $navigationAssets->addCss(SITE_TEMPLATE_PATH . '/include/home/motion.css');
    $navigationAssets->addJs(SITE_TEMPLATE_PATH . '/include/home/motion.js');
}
$navigationAssets->addCss(SITE_TEMPLATE_PATH . '/include/navigation/style.css');
if ($isServicesOverview) {
    $navigationAssets->addCss(SITE_TEMPLATE_PATH . '/include/about/style.css');
    $navigationAssets->addCss(SITE_TEMPLATE_PATH . '/include/service/overview/style.css');
}
$legalPages = require __DIR__ . '/include/blocks/legal-pages.php';
$legalPage = $APPLICATION->GetCurPage(false);
if (str_ends_with($legalPage, '/index.php')) {
    $legalPage = substr($legalPage, 0, -strlen('index.php'));
}
$isLegalPage = isset($legalPages[$legalPage]) && (!defined('ERROR_404') || ERROR_404 !== 'Y');
if ($isLegalPage) {
    \Bitrix\Main\Page\Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/include/blocks/legal-pages.css');
}
if ($isAboutOverview) {
    $aboutAssets = \Bitrix\Main\Page\Asset::getInstance();
    $aboutAssets->addCss(SITE_TEMPLATE_PATH . '/include/about/style.css');
    $aboutAssets->addJs(SITE_TEMPLATE_PATH . '/include/about/script.js');
}
?>
<?
require_once __DIR__ . '/include/functions.php';

$headerCartCount = 0;
if (\Bitrix\Main\Loader::includeModule('sale') && ($basketUserId = \Bitrix\Sale\Fuser::getId(true))) {
    $headerCartCount = (int)\Bitrix\Sale\Internals\BasketTable::getCount([
        '=FUSER_ID' => $basketUserId,
        '=LID' => SITE_ID,
        '=ORDER_ID' => null,
        '=CAN_BUY' => 'Y',
        '=DELAY' => 'N',
    ]);
}

$renderHeaderCart = static function (string $areaId, bool $mobileLaunch = false) use ($headerCartCount): void {
    ?>
    <a href="<?=SITE_DIR?>basket/" aria-label="Корзина" aria-describedby="<?=$areaId?>-value" class="cart-trigger"<?= $mobileLaunch ? ' data-mobile-launch' : '' ?>>
        <svg class="icon" aria-hidden="true"><use href="#icon-cart"></use></svg>
        <span id="<?=$areaId?>">
            <?php
            // Shared composite HTML must contain no visitor-specific basket data.
            $frame = new \Bitrix\Main\Composite\BufferArea($areaId, false);
            $frame->setBrowserStorage(false);
            $frame->begin();
            ?>
            <span id="<?=$areaId?>-value" data-cart-count<?= $headerCartCount === 0 ? ' hidden' : '' ?>><?=$headerCartCount?></span>
            <?php $frame->beginStub(); ?>
            <span id="<?=$areaId?>-value" data-cart-count hidden></span>
            <?php $frame->end(); ?>
        </span>
    </a>
    <?php
};
?>
<!DOCTYPE html>
<html lang="<?=LANGUAGE_ID?>">
<head>
    <meta charset="UTF-8">
    <title><?$APPLICATION->ShowTitle()?></title>
    <meta name="viewport" content="width=device-width,initial-scale=1.0">

    <style>
        :root {
            --formula-flower-icon: url('<?= SITE_TEMPLATE_PATH ?>/images/flower.svg');
            --formula-bonus-icon: url('<?= SITE_TEMPLATE_PATH ?>/images/balls.svg');
        }
    </style>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=PT+Sans:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
    
    <?php if ($isFavoritesPage): ?>
        <link rel="stylesheet" href="<?= SITE_TEMPLATE_PATH ?>/components/bitrix/sale.personal.section/custom/style.css">
    <?php endif; ?>
    <?php if ($isCheckoutPage): ?>
        <link rel="stylesheet" href="<?= SITE_TEMPLATE_PATH ?>/css/checkout-chrome.css">
    <?php endif; ?>
    <?$APPLICATION->ShowHead();?>
    <?php require __DIR__ . '/images/favicons/kod-dlya-head.html'; ?>
    <?$APPLICATION->AddHeadString('<script>BX.message('.CUtil::PhpToJSObject($MESS, false).')</script>', true);?>

<script>
window.arNextOptions = window.arNextOptions || {
    SITE_DIR: '/',
    SITE_ID: '<?=SITE_ID?>',
    THEME: {
        PHONE_MASK: '+7 (999) 999-99-99',
        VALIDATE_PHONE_MASK: '^[+][0-9] [(][0-9]{3}[)] [0-9]{3}[-][0-9]{2}[-][0-9]{2}$',
        VALIDATE_FILE_EXT: 'png|jpg|jpeg|gif|doc|docx|xls|xlsx|txt|pdf|odt|rtf',
        DATE_MASK: 'd.m.y',
        VALIDATE_DATE_MASK: '^[0-9]{1,2}\\.[0-9]{1,2}\\.[0-9]{4}$',
        DATETIME_MASK: 'd.m.y h:s',
        VALIDATE_DATETIME_MASK: '^[0-9]{1,2}\\.[0-9]{1,2}\\.[0-9]{4} [0-9]{1,2}\\:[0-9]{1,2}$'
    },
    PRICES: { MIN_PRICE: 0 },
    PAGES: {},
    FORM: {},
    COUNTERS: {}
};
window.setBasketStatusBtn = window.setBasketStatusBtn || function () {};
</script>

    <?
    if($bIncludedModule) {
        CNext::Start(SITE_ID);

        $arTheme = $APPLICATION->IncludeComponent(
            "aspro:theme.next",
            ".default",
            array("COMPONENT_TEMPLATE" => ".default"),
            false,
            array("HIDE_ICONS" => "Y")
        );

        include_once('defines.php');
        CNext::SetJSOptions();
        require_once __DIR__ . '/include/collections-data.php';
        collections(true);
    }
    ?>
</head>

<body class="site_<?=SITE_ID?><?=($APPLICATION->GetPageProperty("HAS_HERO") === "Y" ? " has-hero" : "")?>" id="main">

    <div id="panel"><?$APPLICATION->ShowPanel();?></div>

    <?if(!$bIncludedModule):?>
        <h1>Модуль aspro.next не подключён</h1>
        <p>Включите модуль в админке: Marketplace → Установленные решения.</p>
        </body></html><?die();?>
    <?endif;?>

<!--noindex-->
<svg xmlns="http://www.w3.org/2000/svg" style="display:none;">
    <symbol id="icon-search" viewBox="0 0 24 24" fill="none">
        <path d="M21.0078 21L17.0078 17" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
        <rect x="2.75" y="2.75" width="16.5" height="16.5" rx="8.25" stroke="currentColor" stroke-width="1.5"/>
    </symbol>
    <symbol id="icon-user" viewBox="0 0 24 24" fill="none">
        <rect x="2.75" y="2.75" width="18.5" height="18.5" rx="9.25" stroke="currentColor" stroke-width="1.5"/>
        <path d="M8.95557 10C8.95557 11.6568 10.2987 13 11.9556 13C13.6124 13 14.9556 11.6568 14.9556 10C14.9556 8.34314 13.6124 7 11.9556 7C10.2987 7 8.95557 8.34314 8.95557 10Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M17.9556 19C17.9556 17.3432 15.2693 16 11.9556 16C8.64186 16 5.95557 17.3432 5.95557 19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
    </symbol>
    <symbol id="icon-heart" viewBox="0 0 24 24">
        <path d="M20.4879 5.50292C20.0116 5.02645 19.4462 4.64848 18.8238 4.39061C18.2015 4.13273 17.5344 4 16.8607 4C16.187 4 15.52 4.13273 14.8976 4.39061C14.2752 4.64848 13.7098 5.02645 13.2335 5.50292L12.2452 6.4913L11.2568 5.50292C10.2948 4.54094 8.99005 4.0005 7.6296 4.0005C6.26914 4.0005 4.96441 4.54094 4.00242 5.50292C3.04044 6.46491 2.5 7.76964 2.5 9.1301C2.5 10.4906 3.04044 11.7953 4.00242 12.7573L4.99081 13.7457L12.2452 21L19.4995 13.7457L20.4879 12.7573C20.9644 12.281 21.3423 11.7156 21.6002 11.0932C21.8581 10.4708 21.9908 9.80377 21.9908 9.1301C21.9908 8.45642 21.8581 7.78935 21.6002 7.16699C21.3423 6.54463 20.9644 5.97917 20.4879 5.50292V5.50292Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
    </symbol>
    <symbol id="icon-cart" viewBox="0 0 24 24" fill="none">
        <path d="M21 6V20C21 20.5304 20.7893 21.0391 20.4142 21.4142C20.0391 21.7893 19.5304 22 19 22H5C4.46957 22 3.96086 21.7893 3.58579 21.4142C3.21071 21.0391 3 20.5304 3 20V6L6 2H18L21 6ZM3 6H21M16 10C16 11.0609 15.5786 12.0783 14.8284 12.8284C14.0783 13.5786 13.0609 14 12 14C10.9391 14 9.92172 13.5786 9.17158 12.8284C8.42143 12.0783 8 11.0609 8 10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
    </symbol>
    <symbol id="icon-arr" viewBox="0 0 24 24" fill="none">
        <path d="M8.25 4.5L15.75 12L8.25 19.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
    </symbol>
    <symbol id="icon-arrs" viewBox="0 0 16 16" fill="none">
        <path d="M11 13L6 8L11 3" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
    </symbol>
    <symbol id="icon-flower" viewBox="0 0 24 24" fill="none">
        <path d="M12.517 10.3667L11.6003 7.93333C11.4871 7.64444 11.4306 7.34444 11.4306 7.03333C11.4306 6.34444 11.7927 6 12.517 6C13.2186 6 13.5694 6.33333 13.5694 7C13.5694 7.36667 13.5129 7.67778 13.3997 7.93333L12.517 10.3667ZM11.0571 11.1333L8.4429 10.6667C8.11471 10.6111 7.79218 10.4833 7.47531 10.2833C7.15844 10.0833 7 9.83889 7 9.55C7 9.38333 7.04527 9.21111 7.1358 9.03333C7.22634 8.84444 7.35082 8.68889 7.50926 8.56667C7.6677 8.43333 7.83745 8.36667 8.01852 8.36667C8.44856 8.36667 8.89558 8.63333 9.35957 9.16667L11.0571 11.1333ZM13.9769 11.1333L15.6744 9.16667C15.8668 8.94444 16.0818 8.75556 16.3194 8.6C16.5684 8.44444 16.7948 8.36667 16.9985 8.36667C17.1795 8.36667 17.3436 8.43333 17.4907 8.56667C17.6492 8.68889 17.7737 8.84444 17.8642 9.03333C17.9547 9.21111 18 9.38333 18 9.55C18 9.73889 17.9264 9.91667 17.7793 10.0833C17.6322 10.2389 17.4455 10.3667 17.2191 10.4667C17.0041 10.5667 16.7834 10.6333 16.5571 10.6667L13.9769 11.1333ZM12.517 13.2333C12.1662 13.2333 11.8663 13.1167 11.6173 12.8833C11.3796 12.65 11.2608 12.3556 11.2608 12C11.2608 11.6556 11.3796 11.3667 11.6173 11.1333C11.8663 10.8889 12.1662 10.7667 12.517 10.7667C12.8678 10.7667 13.162 10.8889 13.3997 11.1333C13.6487 11.3667 13.7731 11.6556 13.7731 12C13.7731 12.3444 13.6487 12.6389 13.3997 12.8833C13.162 13.1167 12.8678 13.2333 12.517 13.2333ZM8.00154 15.6333C7.80916 15.6333 7.63374 15.5722 7.47531 15.45C7.32819 15.3167 7.20936 15.1556 7.11883 14.9667C7.03961 14.7778 7 14.6056 7 14.45C7 14.1611 7.15844 13.9167 7.47531 13.7167C7.79218 13.5167 8.11471 13.3889 8.4429 13.3333L11.0571 12.8667L9.35957 14.8333C8.90689 15.3667 8.45422 15.6333 8.00154 15.6333ZM16.9815 15.6333C16.7778 15.6333 16.5571 15.5556 16.3194 15.4C16.0818 15.2333 15.8668 15.0444 15.6744 14.8333L13.9769 12.8667L16.5571 13.3333C16.8853 13.3889 17.2078 13.5167 17.5247 13.7167C17.8416 13.9167 18 14.1611 18 14.45C18 14.7056 17.9038 14.9667 17.7114 15.2333C17.5303 15.5 17.287 15.6333 16.9815 15.6333ZM12.517 18C11.7927 18 11.4306 17.6222 11.4306 16.8667C11.4306 16.7333 11.4475 16.6 11.4815 16.4667C11.5154 16.3333 11.555 16.2 11.6003 16.0667L12.517 13.6333L13.3997 16.0667C13.4563 16.2111 13.4959 16.3611 13.5185 16.5167C13.5525 16.6611 13.5694 16.8111 13.5694 16.9667C13.5694 17.6556 13.2186 18 12.517 18Z" fill="currentColor"/>
    </symbol>
    <symbol id="icon-close" viewBox="0 0 24 24" fill="none">
        <path d="M17.1903 6.11224C17.4832 5.81941 17.958 5.81938 18.2509 6.11224C18.5436 6.40513 18.5437 6.87994 18.2509 7.17279L13.2421 12.1806L18.2509 17.1894C18.5435 17.4821 18.5433 17.957 18.2509 18.2499C17.958 18.5428 17.4823 18.5428 17.1894 18.2499L12.1806 13.2411L7.17276 18.2499C6.87987 18.5428 6.4051 18.5428 6.11222 18.2499C5.81969 17.957 5.81947 17.4822 6.11222 17.1894L11.12 12.1806L6.11222 7.17279C5.81934 6.87992 5.81939 6.40514 6.11222 6.11224C6.40511 5.81936 6.87987 5.81935 7.17276 6.11224L12.1816 11.1201L17.1903 6.11224Z" fill="currentColor"/>
    </symbol>
    <symbol id="arr-down" viewBox="0 0 16 16" fill="none">
        <path d="M13.5 6.5L8.5 11.5L3.5 6.5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
    </symbol>
    <symbol id="icon-plus" viewBox="0 0 16 16" fill="none">
        <path d="M7.99512 2.25488C8.40923 2.25495 8.74505 2.59077 8.74512 3.00488V7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H8.74512V13.0049C8.74512 13.4191 8.40927 13.7548 7.99512 13.7549C7.5809 13.7549 7.24512 13.4191 7.24512 13.0049V8.75H3C2.58579 8.75 2.25 8.41421 2.25 8C2.25 7.58579 2.58579 7.25 3 7.25H7.24512V3.00488C7.24518 2.59072 7.58094 2.25488 7.99512 2.25488Z" fill="currentColor"/>
    </symbol>

    <symbol id="icon-tick" viewBox="0 0 16 16" fill="none">
        <path d="M12.6904 4.19214C12.9914 3.90759 13.4793 3.90759 13.7803 4.19214C14.0812 4.4767 14.0812 4.9379 13.7803 5.22241L6.84277 11.7791C6.83982 11.7819 6.83797 11.786 6.83496 11.7888C6.53402 12.0733 6.04516 12.0732 5.74414 11.7888L2.23438 8.47046C1.93362 8.18592 1.93353 7.72467 2.23438 7.44019C2.5353 7.15571 3.02319 7.15586 3.32422 7.44019L6.28906 10.2429L12.6904 4.19214Z" fill="currentColor"/>
    </symbol>

    <symbol id="tab-open" viewBox="0 0 16 16" fill="none">
        <path d="M7.99512 2.25488C8.40923 2.25495 8.74505 2.59077 8.74512 3.00488V7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H8.74512V13.0049C8.74512 13.4191 8.40927 13.7548 7.99512 13.7549C7.5809 13.7549 7.24512 13.4191 7.24512 13.0049V8.75H3C2.58579 8.75 2.25 8.41421 2.25 8C2.25 7.58579 2.58579 7.25 3 7.25H7.24512V3.00488C7.24518 2.59072 7.58094 2.25488 7.99512 2.25488Z" fill="currentColor"/>
    </symbol>
    <symbol id="tab-close" viewBox="0 0 16 16" fill="none">
        <path d="M3 8H13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
    </symbol>

    <symbol id="view-grid" viewBox="0 0 24 24" fill="none">
        <rect x="2.65" y="2.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="8.15" y="2.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="13.65" y="2.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="19.15" y="2.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="2.65" y="8.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="8.15" y="8.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="13.65" y="8.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="19.15" y="8.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="2.65" y="13.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="8.15" y="13.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="13.65" y="13.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="19.15" y="13.65" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="2.65" y="19.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="8.15" y="19.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="13.65" y="19.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
        <rect x="19.15" y="19.15" width="2.7" height="2.7" rx="0.85" fill="currentColor" stroke="currentColor" stroke-width="0.7"/>
    </symbol>
    <symbol id="view-default" viewBox="0 0 24 24" fill="none">
        <path d="M3 4C3 4.55228 3.44772 5 4 5C4.55228 5 5 4.55228 5 4C5 3.44772 4.55228 3 4 3C3.44772 3 3 3.44772 3 4Z" stroke="currentColor" stroke-width="2"/>
        <path d="M11 4C11 4.55228 11.4477 5 12 5C12.5523 5 13 4.55228 13 4C13 3.44772 12.5523 3 12 3C11.4477 3 11 3.44772 11 4Z" stroke="currentColor" stroke-width="2"/>
        <path d="M19 4C19 4.55228 19.4477 5 20 5C20.5523 5 21 4.55228 21 4C21 3.44772 20.5523 3 20 3C19.4477 3 19 3.44772 19 4Z" stroke="currentColor" stroke-width="2"/>
        <path d="M3 12C3 12.5523 3.44772 13 4 13C4.55228 13 5 12.5523 5 12C5 11.4477 4.55228 11 4 11C3.44772 11 3 11.4477 3 12Z" stroke="currentColor" stroke-width="2"/>
        <path d="M11 12C11 12.5523 11.4477 13 12 13C12.5523 13 13 12.5523 13 12C13 11.4477 12.5523 11 12 11C11.4477 11 11 11.4477 11 12Z" stroke="currentColor" stroke-width="2"/>
        <path d="M19 12C19 12.5523 19.4477 13 20 13C20.5523 13 21 12.5523 21 12C21 11.4477 20.5523 11 20 11C19.4477 11 19 11.4477 19 12Z" stroke="currentColor" stroke-width="2"/>
        <path d="M3 20C3 20.5523 3.44772 21 4 21C4.55228 21 5 20.5523 5 20C5 19.4477 4.55228 19 4 19C3.44772 19 3 19.4477 3 20Z" stroke="currentColor" stroke-width="2"/>
        <path d="M11 20C11 20.5523 11.4477 21 12 21C12.5523 21 13 20.5523 13 20C13 19.4477 12.5523 19 12 19C11.4477 19 11 19.4477 11 20Z" stroke="currentColor" stroke-width="2"/>
        <path d="M19 20C19 20.5523 19.4477 21 20 21C20.5523 21 21 20.5523 21 20C21 19.4477 20.5523 19 20 19C19.4477 19 19 19.4477 19 20Z" stroke="currentColor" stroke-width="2"/>
    </symbol>
</svg>
<!--/noindex-->

<header class="header<?= $isCheckoutPage ? ' checkout-header' : '' ?>">
    <?php if ($isCheckoutPage): ?>
        <?php include __DIR__ . '/include/checkout-header.php'; ?>
    <?php else: ?>
    <div class="topline desktop-only">
        <div class="wrap">
            <div class="columns">
                <div class="slogan ui meta">Премиальные букеты с доставкой по Санкт-Петербургу</div>
                <div class="phone ui l"><a href="tel:88123170800">+7 (812) 317-08-00</a></div>
                <button data-popup="callback" class="button sm beige"><span>Заказать звонок</span></button>
            </div>
        </div>
    </div>
    <div class="main desktop-only">
        <div class="wrap">
            <a href="/" class="logo">
                <svg><use href="<?=SITE_TEMPLATE_PATH?>/sprites/logo.svg#logo"></use></svg>
                <svg class="compact"><use href="<?=SITE_TEMPLATE_PATH?>/sprites/logo.svg#logo-compact"></use></svg>
            </a>
            <?$APPLICATION->IncludeComponent(
                "bitrix:menu",
                "custom",
                [
                    "ROOT_MENU_TYPE"         => "top",
                    "MAX_LEVEL"              => "1",
                    "CHILD_MENU_TYPE"        => "top",
                    "USE_EXT"                => "Y",
                    "DELAY"                  => "N",
                    "ALLOW_MULTI_SELECT"     => "N",
                    "MENU_CACHE_TYPE"        => "A",
                    "MENU_CACHE_TIME"        => "3600",
                    "MENU_CACHE_USE_GROUPS"  => "Y",
                    "MENU_CACHE_GET_VARS"    => [],
                    "COMPONENT_TEMPLATE"     => "custom",
                ],
                false,
                ['HIDE_ICONS' => 'Y']
            );?>
            <div class="icons">
                <button type="button" aria-label="Поиск" class="search-trigger">
                    <svg class="icon" aria-hidden="true"><use href="#icon-search"></use></svg>
                </button>
                <a href="/personal/" aria-label="Профиль"<?= !$USER->IsAuthorized() && !str_starts_with($APPLICATION->GetCurDir(), SITE_DIR . 'order/') ? ' data-auth-open' : '' ?>>
                    <svg class="icon" aria-hidden="true"><use href="#icon-user"></use></svg>
                </a>
                <a href="/favorites/" aria-label="Избранное">
                    <svg class="icon" aria-hidden="true"><use href="#icon-heart"></use></svg>
                </a>
                <?php $renderHeaderCart('formula-cart-desktop'); ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <div class="mb-main mobile-only">
        <button type="button" class="burger" aria-label="Открыть меню" aria-controls="mobile-navigation" aria-expanded="false">
            <svg class="icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M3 6L21 6" stroke-width="1.5" stroke-linecap="round" stroke="#333333"/>
            <path d="M3 12L21 12" stroke-width="1.5" stroke-linecap="round" stroke="#333333"/>
            <path d="M3 18L21 18" stroke-width="1.5" stroke-linecap="round" stroke="#333333"/>
        </svg>
        </button>

        <a href="/" class="mb-logo">
            <img src="<?=SITE_TEMPLATE_PATH?>/images/logo-mobile.png" width="72" height="40" alt="Формула букета" style="display: block">
        </a>

        <div class="icons">
            <button type="button" aria-label="Поиск" class="search-trigger">
                <svg class="icon" aria-hidden="true"><use href="#icon-search"></use></svg>
            </button>
            <?php $renderHeaderCart('formula-cart-mobile'); ?>
        </div>
    </div>
</header>

<?
require_once __DIR__ . '/include/blocks/finder-data.php';

$mmFinderData = getFinderFilterData([
    'POVOD'       => 'Найти букет по поводу',
    'FLOWER_TYPE' => 'Найти букет по цветку',
], 6, 18, true);
$mmBudgetLinks = [
    ['NAME' => 'до 5 000 ₽', 'URL' => '/catalog/all/filter/price-base-to-5000/apply/'],
    ['NAME' => '5 000 – 10 000 ₽', 'URL' => '/catalog/all/filter/price-base-from-5000-to-10000/apply/'],
    ['NAME' => '10 000 – 20 000 ₽', 'URL' => '/catalog/all/filter/price-base-from-10000-to-20000/apply/'],
    ['NAME' => 'от 20 000 ₽', 'URL' => '/catalog/all/filter/price-base-from-20000/apply/'],
];
?>

<div class="mega-menu" id="menu-catalog" aria-hidden="true">
    <?$APPLICATION->IncludeFile(
            SITE_TEMPLATE_PATH . '/include/blocks/mega-menu-goods.php',
            [],
            ['MODE' => 'php', 'NAME' => 'Случайные товары в мега-меню']
    );?>

    <div class="column-main flex-column links-slides underline">
        <div class="block-head heading l">
            <div class="items columns">
                <a href="/catalog/all/filter/hit-is-showcase/apply/">Витрина</a>
                <a href="/catalog/all/filter/hit-is-hit/apply/">Популярные</a>
                <a href="/catalog/all/filter/hit-is-new/apply/">Новинки</a>
                <a href="/catalog/">Коллекции</a>
            </div>
        </div>
        <div class="block-main border flex-grow">
            <div class="items grid per4">
                <div class="item">
                    <div class="ui l beige">Найти букет по поводу</div>
                    <ul class="flex-column ui l">
                        <?if (!empty($mmFinderData['POVOD'])):?>
                            <?foreach ($mmFinderData['POVOD'] as $it):?>
                                <li>
                                    <a href="<?=htmlspecialcharsbx($it['URL'])?>"><?=typographQuotes($it['NAME'])?></a>
                                </li>
                            <?endforeach?>
                        <?endif?>
                    </ul>
                </div>
                <div class="item">
                    <div class="ui l beige">Найти букет по цветку</div>
                    <ul class="flex-column ui l">
                        <?if (!empty($mmFinderData['FLOWER_TYPE'])):?>
                            <?foreach ($mmFinderData['FLOWER_TYPE'] as $it):?>
                                <li>
                                    <a href="<?=htmlspecialcharsbx($it['URL'])?>"><?=typographQuotes($it['NAME'])?></a>
                                </li>
                            <?endforeach?>
                        <?endif?>
                    </ul>
                </div>
                <div class="item">
                    <div class="ui l beige">Найти букет по бюджету</div>
                    <ul class="flex-column ui l">
                        <?foreach ($mmBudgetLinks as $it):?>
                            <li><a href="<?=htmlspecialcharsbx($it['URL'])?>"><?=htmlspecialcharsbx($it['NAME'])?></a></li>
                        <?endforeach?>
                    </ul>
                </div>
                <div class="item">
                    <div class="ui l beige">Аксессуары и подарки</div>
                    <ul class="flex-column ui l">
                        <li><a href="<?=SITE_DIR?>gift-card/"><span>Подарочная карта</span></a></li>
                        <li><a href="/catalog/vozdushnye_shary/"><span>Воздушные шары</span></a></li>
                        <li><a href="/catalog/vazy/"><span>Вазы</span></a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?
$_mmListCollections   = [];
$_mmListCompositions  = [];
$_mmCompositionGroups = [];
foreach (collections()['GROUPS'] as $group) {
    $groupLabel = trim(preg_replace('/\s+/u', ' ', mb_strtolower($group['label'])));
    if (in_array($groupLabel, ['композиции и оформление', 'композиции'], true)) {
        $_mmCompositionGroups[(int)$group['enum_id']] = true;
    }
}

$_mmSections = array_filter(collections()['FLAT'], static fn($s) =>
    (int)$s['DEPTH_LEVEL'] === 1 && (int)$s['GROUP'] > 0
);
usort($_mmSections, static function ($a, $b) {
    return ($a['SORT'] <=> $b['SORT']) ?: strcmp($a['NAME'], $b['NAME']);
});
foreach ($_mmSections as $s) {
    $s['PREVIEW_NAME'] = typographQuotes($s['NAME']);
    $s['NAME'] = trim( str_replace('композиции', '', $s['NAME']) );
    if (isset($_mmCompositionGroups[(int)$s['GROUP']])) {
        $_mmListCompositions[] = $s;
    } else {
        $_mmListCollections[] = $s;
    }
}

// Превью не должно удалять ссылку из меню.
$_mmFirst = $_mmListCollections[0] ?? $_mmListCompositions[0] ?? null;
?>

<div class="mega-menu" id="menu-collection" aria-hidden="true" data-menu-preview>
    <div class="column-images tone">
        <div class="items gradient">
            <?if ($_mmFirst):?>
            <div class="item ar" data-default="images/6.webp">
                <div class="im item-a active fill cover">
                    <img src="<?=htmlspecialchars($_mmFirst['PICTURE'])?>" alt="">
                    <div class="flex-column white">
                        <div class="display compact"><?=$_mmFirst['PREVIEW_NAME']?></div>
                        <div class="body m"><?=$_mmFirst['ANONS']?></div>
                    </div>
                </div>
                <div class="im item-b fill cover">
                    <img alt="">
                    <div class="flex-column white">
                        <div class="display compact"></div>
                        <div class="body m"></div>
                    </div>
                </div>
            </div>
            <?endif?>
        </div>
    </div>
    <div class="column-main flex-column links-slides underline">
        <div class="block-main flex-grow">
            <div class="items columns same">
                <div class="item">
                    <div class="ui l beige">Коллекции</div>
                    <ul class="flex-column heading l">
                        <?foreach ($_mmListCollections as $s):?>
                        <li data-src="<?=htmlspecialchars($s['PICTURE'])?>" data-title="<?=htmlspecialchars($s['PREVIEW_NAME'])?>"><a href="<?=htmlspecialchars($s['URL'])?>"><?=typographQuotes($s['NAME'])?></a></li>
                        <?endforeach?>
                    </ul>
                </div>
                <div class="item">
                    <div class="ui l beige">Композиции</div>
                    <ul class="flex-column heading l">
                        <?foreach ($_mmListCompositions as $s):?>
                        <li data-src="<?=htmlspecialchars($s['PICTURE'])?>" data-title="<?=htmlspecialchars($s['PREVIEW_NAME'])?>"><a href="<?=htmlspecialchars($s['URL'])?>"><?=typographQuotes($s['NAME'])?></a></li>
                        <?endforeach?>
                    </ul>
                </div>
                <div class="item">
                </div>
            </div>
        </div>
        <div class="block-all border">
            <div class="items ui l"><a href="/catalog/">Все коллекции</a></div>
        </div>
    </div>
</div>

<?php
$navigationPanels = require __DIR__ . '/include/navigation/panels.php';
include __DIR__ . '/include/navigation/mega-panels.php';
include __DIR__ . '/page_blocks/header_mobile_menu_custom.php';
$APPLICATION->IncludeComponent('bitrix:search.title', 'search-lay', [
    'NUM_CATEGORIES' => '1',
    'TOP_COUNT' => '10',
    'ORDER' => 'date',
    'USE_LANGUAGE_GUESS' => 'Y',
    'CHECK_DATES' => 'Y',
    'SHOW_OTHERS' => 'N',
    'PAGE' => SITE_DIR . 'catalog/',
    'CATEGORY_0_TITLE' => 'Товары',
    'CATEGORY_0' => ['iblock_aspro_next_catalog'],
    'CATEGORY_0_iblock_aspro_next_catalog' => ['all'],
    'INPUT_ID' => 'catalog-search-query',
    'PRICE_CODE' => ['BASE'],
    'PRICE_VAT_INCLUDE' => 'Y',
    'SHOW_PREVIEW' => 'N',
    'CONVERT_CURRENCY' => 'N',
], false, ['HIDE_ICONS' => 'Y']);
?>
<?php
$currentDir = $APPLICATION->GetCurDir();
$isSettingsRecoveryFrame = $currentDir === SITE_DIR . 'auth/forgot-password/'
    && \Bitrix\Main\Context::getCurrent()->getRequest()->getQuery('auth_frame') === '1';
if (!$USER->IsAuthorized() || $isSettingsRecoveryFrame
    || in_array($currentDir, [SITE_DIR . 'personal/private/', SITE_DIR . 'personal/change-password/'], true)):
?>
    <?php include __DIR__ . '/include/auth-modal/template.php'; ?>
<?php endif; ?>
<div class="cart-panel" id="cart-panel"></div>
<div class="cart-panel-overlay" id="cart-panel-overlay"></div>

<main class="content<?= $isAccountFavorites ? ' personal-favorites' : '' ?><?= $isServicesOverview ? ' services-overview' : '' ?>" id="content">
<?php if ($isAccountFavorites): ?>
    <div class="personal-favorites-nav">
        <?php include __DIR__ . '/components/bitrix/sale.personal.section/custom/_sidebar.php'; ?>
    </div>
<?php endif; ?>
<?php
if ($isAboutOverview) {
    // The existing route writes its legacy body between the standard header and footer.
    ob_start();
    $aboutBodyBufferLevel = ob_get_level();
}
if ($isLegalPage) {
    ob_start();
    $legalBodyBufferLevel = ob_get_level();
}
?>

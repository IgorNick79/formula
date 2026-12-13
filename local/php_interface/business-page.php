<?php

namespace FormulaBuketa;

final class BusinessPage
{
    public static function render(): void
    {
        global $APPLICATION;

        if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)
            || rtrim((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/') . '/' !== SITE_DIR . 'corporative/') {
            return;
        }

        $APPLICATION->SetTitle('Для бизнеса');
        $APPLICATION->SetPageProperty('description', 'Букеты и подарки для компаний, цветы в офис и оформление корпоративных событий в Санкт-Петербурге.');
        $assets = \Bitrix\Main\Page\Asset::getInstance();
        $assets->addCss(SITE_TEMPLATE_PATH . '/include/business/style.css');
        $serviceTemplate = SITE_TEMPLATE_PATH . '/components/bitrix/news.detail/service';
        $assets->addCss($serviceTemplate . '/style.css');
        $assets->addJs($serviceTemplate . '/script.js');

        $root = $_SERVER['DOCUMENT_ROOT'];
        require $root . BX_ROOT . '/modules/main/include/prolog_after.php';
        require $root . SITE_TEMPLATE_PATH . '/include/business/page.php';
        require $root . '/bitrix/footer.php';
        exit;
    }
}

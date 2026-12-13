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
        \Bitrix\Main\Page\Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/include/business/style.css');

        $root = $_SERVER['DOCUMENT_ROOT'];
        require $root . BX_ROOT . '/modules/main/include/prolog_after.php';
        require $root . SITE_TEMPLATE_PATH . '/include/business/page.php';
        require $root . '/bitrix/footer.php';
        exit;
    }
}

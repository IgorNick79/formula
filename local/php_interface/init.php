<?
require_once __DIR__ . "/password-recovery-limiter.php";
require_once __DIR__ . "/checkout-bonus-preview.php";
require_once __DIR__ . "/checkout-summary.php";
require_once __DIR__ . "/checkout-pickup.php";
require_once __DIR__ . "/account-auth-navigation.php";
require_once __DIR__ . "/gift-certificate.php";
require_once __DIR__ . "/business-page.php";
AddEventHandler('main', 'OnProlog', [\FormulaBuketa\BusinessPage::class, 'render'], 10000);
AddEventHandler('search', 'BeforeIndex', [\FormulaBuketa\GiftCertificate::class, 'excludeFromSearch']);
AddEventHandler('main', 'OnProlog', [\FormulaBuketa\GiftCertificate::class, 'redirectLegacyCatalog'], 10000);
AddEventHandler('main', 'OnBeforeProlog', [\FormulaBuketa\AccountAuthNavigation::class, 'redirectPublicNavigation']);
AddEventHandler("main", "OnBeforeUserSendPassword", [\FormulaBuketa\PasswordRecoveryLimiter::class, "beforeSend"]);

AddEventHandler('main', 'OnBeforeProlog', static function (): void {
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
        return;
    }

    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    // Fallback when the web server passes a slashless catalog URL to Bitrix.
    if (preg_match('~^/catalog/[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*$~D', (string)$path)
        && !file_exists($_SERVER['DOCUMENT_ROOT'] . $path)) {
        $query = $_SERVER['QUERY_STRING'] ?? '';
        LocalRedirect($path . '/' . ($query !== '' ? '?' . $query : ''), false, '301 Moved Permanently');
    }

    if (in_array($path, ['/flower-care', '/flower-care/', '/flower-care/index.php'], true)) {
        $article = '/blog/ukhod-za-tsvetami/ukhod-za-tsvetami-kak-sokhranit-buket-i-kompozitsiyu-svezhimi/';
        $query = $_SERVER['QUERY_STRING'] ?? '';
        LocalRedirect($article . ($query !== '' ? '?' . $query : ''), false, '301 Moved Permanently');
    }
});

include_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/wsrubi.smtp/classes/general/wsrubismtp.php");

// Local OSPanel compatibility for the legacy CrossSales query.
if (strcasecmp(str_replace('\\', '/', __DIR__), 'C:/OSPanel_new/home/formula.local/www/local/php_interface') === 0) {
    $formulaLocalConnection = \Bitrix\Main\Application::getConnection();
    if ($formulaLocalConnection instanceof \Bitrix\Main\DB\MysqliConnection
        && strcasecmp($formulaLocalConnection->getHost(), 'MySQL-5.7') === 0
    ) {
        $formulaLocalConnection->queryExecute(
            "SET SESSION sql_mode = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', @@SESSION.sql_mode, ','), ',ONLY_FULL_GROUP_BY,', ','))"
        );
    }
    unset($formulaLocalConnection);
}

/**
 * Фильтр клиентского HTML.
 * Чистит CSS/JS Аспро, добавляет класс has-hero, при необходимости убирает lazyload.
 *
 * ⚠️ ВАЖНО:
 *   DISABLE_LAZYLOAD = true  → на тестовом (медиа через .htaccess-редирект)
 *   DISABLE_LAZYLOAD = false → на боевом (lazyload работает штатно)
 */
define('DISABLE_LAZYLOAD', true);  // ← ПЕРЕКЛЮЧАТЕЛЬ

AddEventHandler('main', 'OnEndBufferContent', function (&$content) {

    $isAjax  = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');
    // Drop the two legacy Aspro tags only when the custom icon set is present.
    if (!$isAjax && str_contains($content, '/images/favicons/site.webmanifest')) {
        $content = preg_replace(
            '~<link rel="(?:shortcut icon|apple-touch-icon)" (?![^>]*?/images/favicons/)[^>]*>~i',
            '',
            $content
        );
    }
    // Keep checkout selector assets in Bitrix order through the local allowlist.
    if (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) === SITE_DIR . 'order/') {
        $content = preg_replace(
            '~(/bitrix/components/bitrix/sale\.location\.selector\.(search|steps)/templates/\.default/script(?:\.min)?\.js)(?:\?[0-9]+)?(?=["\x27])~',
            '/local/ajax/checkout-location-script.php?type=$2',
            $content
        );
        $content = preg_replace(
            '~(/bitrix/components/bitrix/sale\.location\.selector\.(search|steps)/templates/\.default/style(?:\.min)?\.css)(?:\?[0-9]+)?(?=["\x27])~',
            '/local/ajax/checkout-location-script.php?type=$2&amp;asset=css',
            $content
        );
    }

    $logFile = $_SERVER['DOCUMENT_ROOT'] . '/upload/init-debug.log';

    if ($isAjax) {
        file_put_contents($logFile, "BEFORE: " . strlen($content) . " bytes\n", FILE_APPEND | LOCK_EX);
    }

    // ============================================================
    // 1. CSS — что вырезаем из HTML
    // ============================================================
    $cssPatterns = [
        // --- Дизайн Аспро ---
        'user_font_s1\.css',              // Montserrat из настроек темы
        'themes/custom_s1/theme\.css',    // тема Аспро (цвета)
        'bg_color/light/bgcolors\.css',   // фон темы
        'css/width-\d+\.css',             // ширина контента Аспро
        'css/font-\d+\.css',              // размер шрифта Аспро
        'css/h1-(normal|bold)\.css',      // стиль H1 Аспро

        // --- Bootstrap и плагины ---
        'bootstrap\.css',
        'font-awesome',
        'css/jquery\.fancybox\.css',
        'css/animation/animation_ext\.css',
        'vendor/css/footable',
        'css/jquery\.mCustomScrollbar',
        'css/media\.css',
        'css/print\.css',
        'css/xzoom\.css',
        'css/jquery-ui',
        'css/slick\.css',
        'css/swiper\.min\.css',

        'css/jquery\.fancybox\.css',
        'jquery\.fancybox\.css',

        // --- Стили конкретных компонентов ---
        'ajax/ajax\.css',
        'components/bitrix/news\.list/season-slider/style\.css',
        'components/bitrix/news\.list/popular-slider/style\.css',
        'components/bitrix/sender\.subscribe/home/style\.css',
        'css/custom\.css',
    ];
    $content = preg_replace(
        '#<link[^>]+(?:' . implode('|', $cssPatterns) . ')[^>]*>#i',
        '',
        $content
    );

    // ============================================================
    // 2. JS — что вырезаем
    // ============================================================
    $jsPatterns = [
        // --- Декор/анимации (не нужно) ---
        'jquery\.actual\.min\.js',
        'jquery\.bxslider\.js',
        'jquery\.appear\.js',
        'jquery\.flexslider\.js',
        'velocity/velocity\.js',
        'velocity/velocity\.ui\.js',
        'rating_likes\.js',
        'video_banner\.js',
        'jquery\.dotdotdot\.js',
        'jquery\.countdown\.min\.js',
        'jquery\.countdown-ru\.js',
        'jquery\.alphanumeric\.js',
        'xzoom\.js',
        'setTheme\.php',

        // --- Fancybox и его зависимости ---
        'jquery\.fancybox\.js',
        'jquery\.fancybox\.min\.js',
        'jquery\.fancybox\.pack\.js',
        'jquery\.mousewheel\.js',          // часто идёт с fancybox
        'helpers/jquery\.fancybox-buttons', // если есть
        'helpers/jquery\.fancybox-thumbs',

        // --- Плагины (пока не нужны, вернём по мере надобности) ---
        'jqModal\.js',
        'vendor/js/bootstrap\.js',
        'jquery\.fancybox\.js',
        // 'jquery\.inputmask\.bundle\.min\.js',
        'jquery\.easing\.1\.3\.js',
        'equalize\.min\.js',
        'jquery\.plugin\.min\.js',
        'jquery\.ikSelect\.js',
        'jquery\.mobile\.custom\.touch\.min\.js',
        'jquery\.mCustomScrollbar\.min\.js',
        'lazysizes\.min\.js',
        'js/custom\.js',

        // --- Компонентные ---
        'components/bitrix/news\.list/season-slider/script\.js',
        'components/bitrix/news\.list/popular-slider/script\.js',
        'components/aspro/com\.banners\.next/top_big_banners/script\.js',

        // --- Прочее ---
        'logictim\.balls/basket\.js',
    ];

    $content = preg_replace(
        '#<script[^>]+(?:' . implode('|', $jsPatterns) . ')[^>]*>\s*</script>#i',
        '',
        $content
    );

    // ============================================================
    // 3. Мета-мусор
    // ============================================================
    $content = preg_replace('#<meta name="(keywords|description)"[^>]*>#i', '', $content);
    $content = preg_replace('#<meta http-equiv="Content-Type"[^>]*>#i', '', $content);

    // ============================================================
    // 4. Lazyload → src (только когда DISABLE_LAZYLOAD = true)
    // ============================================================
    if (DISABLE_LAZYLOAD) {
        $content = preg_replace_callback(
            '#<img\b[^>]*>#i',
            function ($m) {
                $tag = $m[0];

                // нет data-src → это не lazyload, не трогаем
                if (!preg_match('#\bdata-src="([^"]+)"#i', $tag, $srcMatch)) {
                    return $tag;
                }
                $realSrc = $srcMatch[1];

                // убираем placeholder src (data:image/gif;base64,...)
                $tag = preg_replace('#\bsrc="data:[^"]*"#i', '', $tag);

                // убираем data-src и data-lazyload
                $tag = preg_replace('#\bdata-src="[^"]*"#i', '', $tag);
                $tag = preg_replace('#\bdata-lazyload(?:="[^"]*")?#i', '', $tag);

                // чистим class="... lazyload ..." от служебных классов
                $tag = preg_replace_callback(
                    '#\bclass="([^"]*)"#i',
                    function ($cm) {
                        $classes = preg_split('/\s+/', trim($cm[1]));
                        $classes = array_filter($classes, function ($c) {
                            return $c !== 'lazyload' && $c !== 'lazyloaded';
                        });
                        return $classes ? 'class="' . implode(' ', $classes) . '"' : '';
                    },
                    $tag
                );

                // удаляем пустые class=""
                $tag = preg_replace('#\s+class=""#i', '', $tag);

                // схлопываем множественные пробелы
                $tag = preg_replace('#\s{2,}#', ' ', $tag);

                // вставляем src после <img
                $tag = preg_replace('#^<img#i', '<img src="' . $realSrc . '"', $tag);

                return $tag;
            },
            $content
        );
    }

    // ============================================================
    // 6. Montserrat из Google Fonts (если где-то пролез)
    // ============================================================
    $content = preg_replace(
        '#<link[^>]+fonts\.googleapis\.com[^>]*Montserrat[^>]*>#i',
        '',
        $content
    );

    // ============================================================
    // 7. Скрипт конверсии Битрикса
    // ============================================================
    $content = preg_replace(
        '#<script>\s*\(function \(\) \{\s*"use strict";\s*var counter = function.*?BITRIX_CONVERSION_CONTEXT.*?\}\)\(\);\s*</script>#is',
        '',
        $content
    );

    // ============================================================
    // 8. Аналитика bitrix.info (ba.js)
    // ============================================================
    $content = preg_replace(
        '#<script>\s*var _ba = _ba \|\| \[\];.*?</script>#is',
        '',
        $content
    );

    // ============================================================
    // 9. PRESETS из arNextOptions (огромный массив)
    // ============================================================
    $content = preg_replace(
        '#"PRESETS":\s*\[.*?\],\s*"REGIONALITY"#s',
        '"REGIONALITY"',
        $content
    );

    // ============================================================
    // 10. lazySizesConfig (если lazyload вырезан)
    // ============================================================
    if (DISABLE_LAZYLOAD) {
        $content = preg_replace(
            '#<script>window\.lazySizesConfig.*?</script>#is',
            '',
            $content
        );
    }

    // ============================================================
    // 11. Дубль styles.css из папки css шаблона
    // ============================================================
    $content = preg_replace(
        '#<link[^>]+aspro_next_custom/css/styles\.css[^>]*>#i',
        '',
        $content
    );

    // ============================================================
    // 12. JS Аспро, оставшиеся после чистки
    // ============================================================
    $content = preg_replace(
        '#<script[^>]+(?:moment\.min\.js|footable\.js|search\.title/script\.js|search\.title/fixed/script\.js)[^>]*>\s*</script>#i',
        '',
        $content
    );

    // ============================================================
    // 13. BX.message от Аспро (огромный список переводов)
    // ============================================================
    $content = preg_replace(
        '#<script>BX\.message\(\{\'PHONE\':.*?\}\)</script>#s',
        '',
        $content
    );

    // ============================================================
    // 14. arNextOptions (main.js вырезан, значит не нужен)
    // ============================================================
    $content = preg_replace(
        '#<script>\s*window\.onload=function\(\)\{.*?var arNextOptions = \(\{.*?\}\);\s*</script>#is',
        '',
        $content
    );

    // ============================================================
    // 15. Pull (long-polling Битрикса) — если не нужен live-чат/уведомления
    // ============================================================
    $content = preg_replace(
        '#<script[^>]+(?:pull/protobuf|pull/model|rest/client|pull/client/pull\.client)[^>]*>\s*</script>#i',
        '',
        $content
    );

    // ============================================================
    // 16. Схлопываем пустые строки (только если не внутри <pre> и <script>)
    // ============================================================
    if (preg_match('#<head[^>]*>(.*?)</head>#is', $content, $m)) {
        $headClean = preg_replace('#(\r?\n){2,}#', "\n", $m[1]);
        $content = str_replace($m[0], '<head>' . $headClean . '</head>', $content);
    }

    // ============================================================
    // 17. Вырезаем div корзины из head (main.js вырезан — не нужен)
    // ============================================================
    $content = preg_replace(
        '#<div id="ajax_basket"></div>#i',
        '',
        $content
    );

    // ============================================================
    // 18. Убираем технические комментарии кэша Битрикса
    // ============================================================
    $content = preg_replace(
        '#<!--[\'"]?start_frame_cache_[^>]*-->#i',
        '',
        $content
    );
    $content = preg_replace(
        '#<!--[\'"]?end_frame_cache_[^>]*-->#i',
        '',
        $content
    );

    // ============================================================
    // 19. registerExtension для pull и rest.client (если pull вырезан)
    // ============================================================
    $content = preg_replace(
        '#<script>BX\.Runtime\.registerExtension\(\{\'name\':\'pull[^\}]*\}\);</script>#i',
        '',
        $content
    );
    $content = preg_replace(
        '#<script>BX\.Runtime\.registerExtension\(\{\'name\':\'rest\.client\'[^\}]*\}\);</script>#i',
        '',
        $content
    );
    $content = preg_replace(
        '#<script>\(window\.BX\|\|top\.BX\)\.message\(\{\'pull_[^\}]*\}\);\(window\.BX\|\|top\.BX\)\.message\(\{\'PULL_OLD_REVISION\'[^\}]*\}\);</script>#i',
        '',
        $content
    );

    if ($isAjax) {
        file_put_contents($logFile, "AFTER:  " . strlen($content) . " bytes\n---\n", FILE_APPEND | LOCK_EX);
    }
}, PHP_INT_MAX); 

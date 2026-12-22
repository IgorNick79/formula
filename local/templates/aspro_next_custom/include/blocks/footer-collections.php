<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;

require_once dirname(__DIR__) . '/collections-data.php';

$footerCollections = (static function (): array
{
    $groups = $GLOBALS['USER']->GetUserGroupArray();
    sort($groups, SORT_NUMERIC);
    $key = implode('_', ['footer_collections_v1', SITE_ID, LANGUAGE_ID, CATALOG_IBLOCK_ID, implode('-', $groups)]);
    $dir = '/formula/footer_collections/';
    $cache = Cache::createInstance();
    if ($cache->initCache(3600, $key, $dir)) return $cache->getVars()['links'];

    $links = [];
    foreach (collectionsMenuSections()['collections'] as $section) {
        if (trim($section['CODE']) === '' || $section['URL'] === SITE_DIR . 'catalog/') continue;
        $links[$section['URL']] = typographQuotes($section['NAME']);
        if (count($links) === 6) break;
    }

    if ($links && $cache->startDataCache()) {
        $tagged = Application::getInstance()->getTaggedCache();
        $tagged->startTagCache($dir);
        $tagged->registerTag('iblock_id_' . CATALOG_IBLOCK_ID);
        $tagged->endTagCache();
        $cache->endDataCache(['links' => $links]);
    }
    return $links;
})();
if (!$footerCollections) return;
?>
<div class="column">
    <div class="heading s">Коллекции</div>
    <ul class="ui m links-slides underline">
        <?php foreach ($footerCollections as $url => $name): ?>
            <li><a href="<?=htmlspecialcharsbx($url)?>"><?=htmlspecialcharsbx($name)?></a></li>
        <?php endforeach; ?>
    </ul>
</div>

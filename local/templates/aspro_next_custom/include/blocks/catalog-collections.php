<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$currentSectionId = isset($SECTION_ID) ? (int)$SECTION_ID : 0;
$rootSectionId = 138;

/* collections() подключается в header.php, но на всякий случай — fallback */
if (!function_exists('collections')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/collections-data.php';
}

/* Только разделы 1-го уровня, у которых заполнена группа (UF_INDEX_GROUP → GROUP) */
$topLevel = array_filter(collections()['FLAT'], static function ($s) {
    if ((int)$s['DEPTH_LEVEL'] !== 1) return false;
    if (empty($s['GROUP'])) return false;
    return true;
});

if (!$topLevel) return;

/* Сохраняем порядок по SORT */
usort($topLevel, static fn($a, $b) => ((int)$a['SORT'] <=> (int)$b['SORT']) ?: strcmp($a['NAME'], $b['NAME']));

$collections = [];
foreach ($topLevel as $s) {
    $collections[] = [
        'ID'   => (int)$s['ID'],
        'NAME' => $s['NAME'],
        'URL'  => $s['URL'],
    ];
}

array_unshift($collections, [
    'ID'     => $rootSectionId,
    'NAME'   => 'Все букеты',
    'URL'    => SITE_DIR . 'catalog/all/',
    'IS_ALL' => true,
]);
?>

<div class="block-links">
    <ul class="flex center ui xl links-slides underline">
        <?foreach ($collections as $collection):
            $isActive = ($currentSectionId === $collection['ID']);
        ?>
            <li<?=($isActive ? ' class="beige active"' : '')?>>
                <?if ($isActive):?>
                    <span><?=typographQuotes($collection['NAME'])?></span>
                <?else:?>
                    <a href="<?=htmlspecialcharsbx($collection['URL'])?>"><?=typographQuotes($collection['NAME'])?></a>
                <?endif;?>
            </li>
        <?endforeach;?>
    </ul>
</div>
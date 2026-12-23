<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();?>

<?
\Bitrix\Main\Loader::includeModule('iblock');

$IBLOCK_ID = 19; // ID инфоблока блога
$totalNeed = 4;  // 1 featured + 3 в сетке

/* ─── Кэш ─── */
$cache    = \Bitrix\Main\Data\Cache::createInstance();
$tagged   = \Bitrix\Main\Application::getInstance()->getTaggedCache();
$cacheId  = 'blog_main_v1_' . $IBLOCK_ID;
$cacheDir = '/blog_main/';

if ($cache->initCache(1800, $cacheId, $cacheDir)) {
    $data = $cache->getVars();
} elseif ($cache->startDataCache()) {
    $tagged->startTagCache($cacheDir);
    $tagged->registerTag('iblock_id_' . $IBLOCK_ID);

    /* ─── 1. Собираем статьи (featured + 3) ─── */
    $articles = [];
    $featured = null;

    /* Featured: с PROPERTY_POSITION_BLOCK=top */
    $rs = CIBlockElement::GetList(
        ['SORT' => 'ASC'],
        [
            'IBLOCK_ID'               => $IBLOCK_ID,
            'ACTIVE'                  => 'Y',
            'ACTIVE_DATE'             => 'Y',
            'PROPERTY_POSITION_BLOCK' => 'top',
        ],
        false,
        ['nTopCount' => 1],
        ['ID', 'CODE', 'NAME', 'PREVIEW_PICTURE', 'DETAIL_PICTURE',
         'DATE_ACTIVE_FROM', 'DATE_CREATE', 'IBLOCK_SECTION_ID']
    );
    if ($ob = $rs->GetNextElement()) {
        $featured = $ob->GetFields();
    }

    /* Fallback — самая свежая, если featured не помечен */
    if (!$featured) {
        $rs = CIBlockElement::GetList(
            ['SORT' => 'ASC'],
            ['IBLOCK_ID' => $IBLOCK_ID, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y'],
            false,
            ['nTopCount' => 1],
            ['ID', 'CODE', 'NAME', 'PREVIEW_PICTURE', 'DETAIL_PICTURE',
             'DATE_ACTIVE_FROM', 'DATE_CREATE', 'IBLOCK_SECTION_ID']
        );
        if ($ob = $rs->GetNextElement()) {
            $featured = $ob->GetFields();
        }
    }

    /* Три следующих по дате */
    $listFilter = [
        'IBLOCK_ID'   => $IBLOCK_ID,
        'ACTIVE'      => 'Y',
        'ACTIVE_DATE' => 'Y',
    ];
    if ($featured) {
        $listFilter['!ID'] = [(int)$featured['ID']];
    }

    $rs = CIBlockElement::GetList(
        ['DATE_ACTIVE_FROM' => 'DESC', 'ID' => 'DESC'],
        $listFilter,
        false,
        ['nTopCount' => 3],
        ['ID', 'CODE', 'NAME', 'PREVIEW_PICTURE', 'DETAIL_PICTURE',
         'DATE_ACTIVE_FROM', 'DATE_CREATE', 'IBLOCK_SECTION_ID']
    );
    while ($ob = $rs->GetNextElement()) {
        $articles[] = $ob->GetFields();
    }

    /* ─── 2. Разделы (для метки) ─── */
    $sectionsMap = [];
    $sectionIds  = [];
    if ($featured && !empty($featured['IBLOCK_SECTION_ID'])) {
        $sectionIds[] = (int)$featured['IBLOCK_SECTION_ID'];
    }
    foreach ($articles as $a) {
        if (!empty($a['IBLOCK_SECTION_ID'])) $sectionIds[] = (int)$a['IBLOCK_SECTION_ID'];
    }
    if ($sectionIds) {
        $rsSec = CIBlockSection::GetList(
            [],
            ['ID' => array_unique($sectionIds), 'IBLOCK_ID' => $IBLOCK_ID],
            false,
            ['ID', 'NAME', 'CODE']
        );
        while ($s = $rsSec->GetNext()) {
            $sectionsMap[(int)$s['ID']] = $s;
        }
    }

    $data = [
        'FEATURED'     => $featured,
        'ARTICLES'     => $articles,
        'SECTIONS_MAP' => $sectionsMap,
    ];

    $tagged->endTagCache();
    $cache->endDataCache($data);
} else {
    return;
}

if (!$data['FEATURED'] && !$data['ARTICLES']) return;

$featured    = $data['FEATURED'];
$articles    = $data['ARTICLES'];
$sectionsMap = $data['SECTIONS_MAP'];

/* ─── helpers ─── */
$months = ['января','февраля','марта','апреля','мая','июня',
           'июля','августа','сентября','октября','ноября','декабря'];

$getImg = static function (array $item): string {
    $picId = !empty($item['PREVIEW_PICTURE']) ? $item['PREVIEW_PICTURE']
           : (!empty($item['DETAIL_PICTURE']) ? $item['DETAIL_PICTURE'] : 0);
    return $picId ? \CFile::GetPath($picId) : '';
};

$getDate = static function (array $item) use ($months): string {
    $d = $item['DATE_ACTIVE_FROM'] ?: $item['DATE_CREATE'];
    if (!$d) return '';
    $ts = MakeTimeStamp($d);
    return date('j', $ts) . ' ' . $months[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
};

$getSection = static function (array $item) use ($sectionsMap): ?array {
    $sid = (int)$item['IBLOCK_SECTION_ID'];
    return $sid && isset($sectionsMap[$sid]) ? $sectionsMap[$sid] : null;
};

$getUrl = static function (array $item) use ($sectionsMap): string {
    $sid         = (int)$item['IBLOCK_SECTION_ID'];
    $sectionCode = ($sid && isset($sectionsMap[$sid])) ? (string)$sectionsMap[$sid]['CODE'] : '';

    return CComponentEngine::MakePathFromTemplate(
        SITE_DIR . 'blog/#SECTION_CODE#/#ELEMENT_CODE#/',
        [
            'SECTION_CODE' => $sectionCode,
            'SECTION_ID'   => $sid,
            'ELEMENT_CODE' => (string)$item['CODE'],
            'ELEMENT_ID'   => (int)$item['ID'],
        ]
    );
};
?>

<section class="section-blog-main">
    <div class="container">
        <div class="block-head flex">
            <div class="heading l flex-grow">Идеи и вдохновение</div>
            <div class="all-link ui l">
                <a href="<?=SITE_DIR?>blog/" class="link-slide underline">
                    <span>все статьи</span>
                </a>
            </div>
        </div>

        <?if ($featured):
            $fSec  = $getSection($featured);
            $fImg  = $getImg($featured);
            $fDate = $getDate($featured);
            $fUrl  = $getUrl($featured);
        ?>
            <div class="block-main">
                <div class="item grid-gap">
                    <?if ($fImg):?>
                        <div class="im round-clip fill cover tone">
                            <a href="<?=htmlspecialcharsbx($fUrl)?>">
                                <img src="<?=htmlspecialcharsbx($fImg)?>" alt="<?=htmlspecialcharsbx($featured['NAME'])?>">
                            </a>
                        </div>
                    <?endif?>
                    <div class="flex-column">
                        <div class="heading xl">
                            <a href="<?=htmlspecialcharsbx($fUrl)?>"><?=htmlspecialcharsbx($featured['NAME'])?></a>
                        </div>
                        <?if ($fSec):?>
                            <div class="label">
                                <a href="<?=SITE_DIR?>blog/<?=htmlspecialcharsbx($fSec['CODE'])?>/"><?=htmlspecialcharsbx($fSec['NAME'])?></a>
                            </div>
                        <?endif?>
                        <?if ($fDate):?>
                            <div class="body caption"><?=$fDate?></div>
                        <?endif?>
                    </div>
                </div>
            </div>
        <?endif?>

        <?if ($articles):?>
            <div class="items grid per3 mb-column">
                <?foreach ($articles as $item):
                    $sec  = $getSection($item);
                    $img  = $getImg($item);
                    $date = $getDate($item);
                    $url  = $getUrl($item);
                ?>
                    <div class="item gap">
                        <?if ($img):?>
                        <div class="image">
                            <div class="im round-clip ar cover">
                                <a href="<?=htmlspecialcharsbx($url)?>">
                                    <img src="<?=htmlspecialcharsbx($img)?>" alt="<?=htmlspecialcharsbx($item['NAME'])?>">
                                </a>
                            </div>
                        </div>
                        <?endif?>
                        <div class="flex-column">
                            <div class="heading l">
                                <a href="<?=htmlspecialcharsbx($url)?>"><?=htmlspecialcharsbx($item['NAME'])?></a>
                            </div>
                            <?if ($sec):?>
                                <div class="label beige">
                                    <a href="<?=SITE_DIR?>blog/<?=htmlspecialcharsbx($sec['CODE'])?>/"><?=mb_strtoupper($sec['NAME'])?></a>
                                </div>
                            <?endif?>
                            <?if ($date):?>
                                <div class="body caption"><?=$date?></div>
                            <?endif?>
                        </div>
                    </div>
                <?endforeach?>
            </div>
        <?endif?>
    </div>
</section>

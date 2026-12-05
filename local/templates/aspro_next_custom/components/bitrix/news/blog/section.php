<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?$this->setFrameMode(true);?>
<?
\Bitrix\Main\Loader::includeModule('iblock');
require_once __DIR__ . '/blog-tags.php';

$IBLOCK_ID = (int)$arParams['IBLOCK_ID'];
$perPage   = (int)($arParams['NEWS_COUNT'] ?: 6);

/* ─── 1. Текущий раздел ─── */
$sectionCode = (string)($arResult['VARIABLES']['SECTION_CODE'] ?? '');
$sectionId   = (int)($arResult['VARIABLES']['SECTION_ID'] ?? 0);

$currentSection = null;
$secFilter = ['IBLOCK_ID' => $IBLOCK_ID, 'ACTIVE' => 'Y', 'GLOBAL_ACTIVE' => 'Y'];
if ($sectionId) {
    $secFilter['ID'] = $sectionId;
} elseif ($sectionCode !== '') {
    $secFilter['=CODE'] = $sectionCode;
} else {
    \Bitrix\Iblock\Component\Tools::process404('', true, true, true, '');
    return;
}

$rsCur = CIBlockSection::GetList(
    ['SORT' => 'ASC'],
    $secFilter,
    false,
    ['ID', 'NAME', 'CODE', 'SECTION_PAGE_URL', 'DESCRIPTION', 'PICTURE', 'DETAIL_PICTURE', 'IBLOCK_ID']
);
if ($s = $rsCur->GetNext()) {
    $currentSection = $s;
}

if (!$currentSection) {
    \Bitrix\Iblock\Component\Tools::process404('', true, true, true, '');
    return;
}

/* H1 + meta */
$APPLICATION->SetTitle($currentSection['NAME']);

/* ─── 2. Все категории ─── */
$arSections  = [];
$sectionsMap = [];
$rsSec = CIBlockSection::GetList(
    ['SORT' => 'ASC', 'NAME' => 'ASC'],
    ['IBLOCK_ID' => $IBLOCK_ID, 'ACTIVE' => 'Y', 'GLOBAL_ACTIVE' => 'Y',
     'DEPTH_LEVEL' => 1, 'CNT_ACTIVE' => 'Y'],
    false,
    ['ID', 'NAME', 'CODE', 'SECTION_PAGE_URL', 'ELEMENT_CNT']
);
while ($s = $rsSec->GetNext()) {
    $arSections[]          = $s;
    $sectionsMap[$s['ID']] = $s;
}

/* ─── 3. Список статей текущей категории ─── */
$listFilter = formulaBlogPublicationFilter($IBLOCK_ID) + ['SECTION_ID' => (int)$currentSection['ID']];
$tagIndex = formulaBlogTagIndex($listFilter);
$selectedTag = formulaBlogSelectedTag();
$tagBaseUrl = $currentSection['SECTION_PAGE_URL'];
$pageHeading = $selectedTag === '' ? $currentSection['NAME'] : ($tagIndex[$selectedTag]['label'] ?? 'Тег не найден');
if ($selectedTag !== '') $listFilter['ID'] = $tagIndex[$selectedTag]['ids'] ?? [0];

$rsList = CIBlockElement::GetList(
    ['DATE_ACTIVE_FROM' => 'DESC', 'ID' => 'DESC'],
    $listFilter,
    false,
    false,
    ['ID', 'CODE', 'NAME', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 'DETAIL_PICTURE',
     'DATE_ACTIVE_FROM', 'DATE_CREATE', 'IBLOCK_SECTION_ID']
);
$rsList->NavStart($perPage, false);

$items = [];
while ($ob = $rsList->GetNextElement()) {
    $items[] = $ob->GetFields();
}

$navString = $rsList->GetPageNavString('', 'custom', false);

/* ─── 4. Популярные (по всему блогу) ─── */
$popular = [];
$rsP = CIBlockElement::GetList(
    ['SHOW_COUNTER' => 'DESC', 'DATE_ACTIVE_FROM' => 'DESC'],
    ['IBLOCK_ID' => $IBLOCK_ID, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y'],
    false,
    ['nTopCount' => 6],
    ['ID', 'CODE', 'NAME', 'IBLOCK_SECTION_ID']
);
while ($ob = $rsP->GetNextElement()) {
    $popular[] = $ob->GetFields();
}

/* ─── helpers ─── */
$getImg = static function (array $item): string {
    $picId = !empty($item['PREVIEW_PICTURE']) ? $item['PREVIEW_PICTURE']
           : (!empty($item['DETAIL_PICTURE']) ? $item['DETAIL_PICTURE'] : 0);
    return $picId ? \CFile::GetPath($picId) : '';
};

$getDate = static function (array $item): string {
    $date = $item['DATE_ACTIVE_FROM'] ?: $item['DATE_CREATE'];
    if (!$date) return '';
    $ts = MakeTimeStamp($date);
    $months = ['января','февраля','марта','апреля','мая','июня',
               'июля','августа','сентября','октября','ноября','декабря'];
    return date('j', $ts) . ' ' . $months[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
};

$getSection = static function (array $item) use ($sectionsMap): ?array {
    $sid = (int)$item['IBLOCK_SECTION_ID'];
    return $sid && isset($sectionsMap[$sid]) ? $sectionsMap[$sid] : null;
};

$getUrl = static function (array $item) use ($arResult, $sectionsMap): string {
    $sid         = (int)$item['IBLOCK_SECTION_ID'];
    $sectionCode = ($sid && isset($sectionsMap[$sid])) ? (string)$sectionsMap[$sid]['CODE'] : '';

    $template = $arResult['URL_TEMPLATES']['detail'] ?? '';
    if (!$template) {
        return $item['DETAIL_PAGE_URL'] ?? '';
    }

    return CComponentEngine::MakePathFromTemplate(
        $arResult['FOLDER'] . $template,
        [
            'SECTION_CODE' => $sectionCode,
            'SECTION_ID'   => $sid,
            'ELEMENT_CODE' => (string)$item['CODE'],
            'ELEMENT_ID'   => (int)$item['ID'],
        ]
    );
};
?>

<?// ─── Категории ───?>
<section class="section-head indent-s">
    <div class="wrap">
        <div class="block display page">
            <h1><?=htmlspecialcharsbx($pageHeading)?></h1>
        </div>
        <ul class="categories heading l">
            <li>
                <a href="<?=htmlspecialcharsbx($arResult['FOLDER'] ?: SITE_DIR . 'blog/')?>" class="link-slide underline">
                    <span>Все</span>
                </a>
            </li>
            <?foreach($arSections as $s):
                $isActive = $selectedTag === '' && (int)$s['ID'] === (int)$currentSection['ID'];
            ?>
                <li class="<?=($isActive ? 'active' : '')?>">
                    <?if($isActive):?>
                        <span><?=htmlspecialcharsbx($s['NAME'])?></span>
                    <?else:?>
                        <a href="<?=htmlspecialcharsbx($s['SECTION_PAGE_URL'])?>" class="link-slide underline">
                            <span><?=htmlspecialcharsbx($s['NAME'])?></span>
                        </a>
                    <?endif?>
                </li>
            <?endforeach?>
        </ul>
    </div>
</section>

<?// ─── Список статей + популярные ───?>
<section class="section-blog-list">
    <div class="container grid-gap">
        <div class="column-last">
            <?php require __DIR__ . '/tag-navigation.php'; ?>
            <?if($items):?>
                <div class="title heading l">Свежие публикации</div>
                <div class="blog items grid per2">
                    <?foreach($items as $item):
                        $sec  = $getSection($item);
                        $img  = $getImg($item);
                        $date = $getDate($item);
                        $url  = $getUrl($item);
                    ?>
                        <div class="item">
                            <?if($img):?>
                                <div class="im ar cover">
                                    <a href="<?=htmlspecialcharsbx($url)?>">
                                        <img src="<?=htmlspecialcharsbx($img)?>" alt="<?=htmlspecialcharsbx($item['NAME'])?>">
                                    </a>
                                </div>
                            <?endif?>
                            <div class="block">
                                <div class="heading l">
                                    <a href="<?=htmlspecialcharsbx($url)?>"><?=htmlspecialcharsbx($item['NAME'])?></a>
                                </div>
                                <?if($sec):?>
                                    <div class="label beige">
                                        <a href="<?=htmlspecialcharsbx($sec['SECTION_PAGE_URL'])?>"><?=mb_strtoupper($sec['NAME'])?></a>
                                    </div>
                                <?endif?>
                                <?if($date):?>
                                    <div class="body caption"><?=$date?></div>
                                <?endif?>
                            </div>
                        </div>
                    <?endforeach?>
                </div>

                <?=$navString?>
            <?else:?>
                <div class="alert alert-warning"> <?=$selectedTag !== '' ? 'По этому тегу нет статей' : 'В этой категории пока нет статей'?></div>
            <?endif?>
        </div>

        <?if($popular && $selectedTag === ''):?>
            <div class="column-popular">
                <div class="title heading l">Популярные публикации</div>
                <ul>
                    <?foreach($popular as $item):
                        $sec = $getSection($item);
                        $url = $getUrl($item);
                    ?>
                        <li>
                            <p class="heading s">
                                <a href="<?=htmlspecialcharsbx($url)?>"><?=htmlspecialcharsbx($item['NAME'])?></a>
                            </p>
                            <?if($sec):?>
                                <p class="label beige">
                                    <a href="<?=htmlspecialcharsbx($sec['SECTION_PAGE_URL'])?>"><?=mb_strtoupper($sec['NAME'])?></a>
                                </p>
                            <?endif?>
                        </li>
                    <?endforeach?>
                </ul>
            </div>
        <?endif?>
    </div>
</section>

<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?$this->setFrameMode(true);?>
<?
\Bitrix\Main\Loader::includeModule('iblock');
require_once __DIR__ . '/blog-tags.php';

$IBLOCK_ID = (int)$arParams['IBLOCK_ID'];
$perPage   = (int)($arParams['NEWS_COUNT'] ?: 6);

$publication = formulaBlogPublicationFilter($IBLOCK_ID);
$tagIndex = formulaBlogTagIndex($publication);
$selectedTag = formulaBlogSelectedTag();
$tagBaseUrl = ($arResult['FOLDER'] ?: SITE_DIR . 'blog/') . ($arResult['URL_TEMPLATES']['news'] ?? '');
$pageHeading = $selectedTag === '' ? 'Журнал' : ($tagIndex[$selectedTag]['label'] ?? 'Тег не найден');

/* ─── 1. Категории ─── */
$arSections  = [];
$sectionsMap = [];
$rsSec = CIBlockSection::GetList(
    ['SORT' => 'ASC', 'NAME' => 'ASC'],
    ['IBLOCK_ID' => $IBLOCK_ID, 'ACTIVE' => 'Y', 'GLOBAL_ACTIVE' => 'Y', 'DEPTH_LEVEL' => 1, 'CNT_ACTIVE' => 'Y'],
    false,
    ['ID', 'NAME', 'CODE', 'SECTION_PAGE_URL', 'ELEMENT_CNT']
);
while ($s = $rsSec->GetNext()) {
    $arSections[]           = $s;
    $sectionsMap[$s['ID']]  = $s;
}

/* ─── 2. Featured ─── */
$featured = null;

if ($selectedTag === '') {
    $rsF = CIBlockElement::GetList(
        ['SORT' => 'ASC'],
        $publication + ['PROPERTY_POSITION_BLOCK' => 'top'],
        false,
        ['nTopCount' => 1],
        ['ID', 'CODE', 'NAME', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 'DETAIL_PICTURE',
         'DATE_ACTIVE_FROM', 'DATE_CREATE', 'IBLOCK_SECTION_ID']
    );
    if ($ob = $rsF->GetNextElement()) {
        $featured = $ob->GetFields();
    }

    /* Fallback: если явно не помечено — берём самый свежий */
    if (!$featured) {
        $rsF2 = CIBlockElement::GetList(
            ['SORT' => 'ASC'],
            $publication,
            false,
            ['nTopCount' => 1],
            ['ID', 'CODE', 'NAME', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 'DETAIL_PICTURE',
             'DATE_ACTIVE_FROM', 'DATE_CREATE', 'IBLOCK_SECTION_ID']
        );
        if ($ob = $rsF2->GetNextElement()) {
            $featured = $ob->GetFields();
        }
    }
}

/* ─── 3. Основной список (без featured) ─── */
$filter = $publication;
if ($selectedTag !== '') $filter['ID'] = $tagIndex[$selectedTag]['ids'] ?? [0];
if ($featured) {
    $filter['!ID'] = [(int)$featured['ID']];
}

$rsList = CIBlockElement::GetList(
    ['DATE_ACTIVE_FROM' => 'DESC', 'ID' => 'DESC'],
    $filter,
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

/* ─── 4. Популярные ─── */
$popularFilter = ['IBLOCK_ID' => $IBLOCK_ID, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y'];
if ($featured) {
    $popularFilter['!ID'] = [(int)$featured['ID']];
}
$popular = [];
$rsP = CIBlockElement::GetList(
    ['SHOW_COUNTER' => 'DESC', 'DATE_ACTIVE_FROM' => 'DESC'],
    $popularFilter,
    false,
    ['nTopCount' => 6],
    ['ID', 'CODE', 'NAME', 'IBLOCK_SECTION_ID']
);
while ($ob = $rsP->GetNextElement()) {
    $popular[] = $ob->GetFields();
}

/* ─── helpers ─── */
$getImg = static function ($item, string $size = 'full'): string {
    $picId = !empty($item['PREVIEW_PICTURE']) ? $item['PREVIEW_PICTURE']
           : (!empty($item['DETAIL_PICTURE']) ? $item['DETAIL_PICTURE'] : 0);
    if (!$picId) return '';
    if ($size === 'full') return \CFile::GetPath($picId);
    $r = \CFile::ResizeImageGet($picId, ['width' => $size, 'height' => $size], BX_RESIZE_IMAGE_EXACT);
    return $r['src'] ?? '';
};

$getDate = static function ($item): string {
    $date = $item['DATE_ACTIVE_FROM'] ?: $item['DATE_CREATE'];
    if (!$date) return '';
    $ts = MakeTimeStamp($date);
    $months = ['января','февраля','марта','апреля','мая','июня',
               'июля','августа','сентября','октября','ноября','декабря'];
    return date('j', $ts) . ' ' . $months[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
};

$getSection = static function ($item) use ($sectionsMap): ?array {
    $sid = (int)$item['IBLOCK_SECTION_ID'];
    return $sid && isset($sectionsMap[$sid]) ? $sectionsMap[$sid] : null;
};

$getUrl = static function (array $item) use ($arResult, $sectionsMap): string {
    $sectionCode = '';
    $sid = (int)$item['IBLOCK_SECTION_ID'];
    if ($sid && isset($sectionsMap[$sid])) {
        $sectionCode = (string)$sectionsMap[$sid]['CODE'];
    }

    /* Шаблон детальной из комплексного компонента */
    $template = $arResult['URL_TEMPLATES']['detail'] ?? '';
    if (!$template) {
        return $featured['DETAIL_PAGE_URL'] ?? '';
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

<?// intro text?>
<div class="text_before_items">
    <?$APPLICATION->IncludeComponent(
        "bitrix:main.include", "",
        ["AREA_FILE_SHOW" => "page", "AREA_FILE_SUFFIX" => "inc", "EDIT_TEMPLATE" => ""]
    );?>
</div>

<?if($featured || $items || $selectedTag !== ''):?>

    <?// ─── Категории под H1 ───?>
    <?if($arSections || $selectedTag !== ''):?>
        <section class="section-head indent-s">
            <div class="wrap">
				<div class="block display page">
					<h1><?=htmlspecialcharsbx($pageHeading)?></h1>
				</div>
                <ul class="categories heading l">
                    <?if($selectedTag === ''):?>
                        <li class="active"><span>Все</span></li>
                    <?else:?>
                        <li><a href="<?=htmlspecialcharsbx($tagBaseUrl)?>" class="link-slide underline"><span>Все</span></a></li>
                    <?endif?>
                    <?foreach($arSections as $s):?>
                        <li>
                            <a href="<?=htmlspecialcharsbx($s['SECTION_PAGE_URL'])?>" class="link-slide underline">
                                <span><?=htmlspecialcharsbx($s['NAME'])?></span>
                            </a>
                        </li>
                    <?endforeach?>
                </ul>
            </div>
        </section>
    <?endif?>

    <?// ─── Featured ───?>
    <?if($featured):
        $fSection = $getSection($featured);
        $fImg     = $getImg($featured);
        $fDate    = $getDate($featured);
        $fUrl     = $getUrl($featured);
    ?>
        <section class="section-blog-image">
            <div class="container">
                <div class="block grid-gap">
                    <?if($fImg):?>
                        <div class="im fill round-clip cover">
                            <a href="<?=htmlspecialcharsbx($fUrl)?>">
                                <img src="<?=htmlspecialcharsbx($fImg)?>" alt="<?=htmlspecialcharsbx($featured['NAME'])?>">
                            </a>
                        </div>
                    <?endif?>
                    <div class="flex-column white">
                        <div class="heading xl">
                            <a href="<?=htmlspecialcharsbx($fUrl)?>"><?=htmlspecialcharsbx($featured['NAME'])?></a>
                        </div>
                        <?if($fSection):?>
                            <div class="label"><a href="<?=htmlspecialcharsbx($fSection['SECTION_PAGE_URL'])?>"><?=htmlspecialcharsbx($fSection['NAME'])?></a></div>
                        <?endif?>
                        <?if($fDate):?>
                            <div class="body caption"><?=$fDate?></div>
                        <?endif?>
                    </div>
                </div>
            </div>
        </section>
    <?endif?>

    <?// ─── Список + популярные ───?>
    <section class="section-blog-list">
        <div class="container grid-gap">
            <div class="column-last">
                <?php require __DIR__ . '/tag-navigation.php'; ?>
                <?if($items):?>
                    <div class="title heading l">Свежие публикации</div>
                    <div class="blog items grid per2">
                        <?foreach($items as $item):
                            $sec   = $getSection($item);
                            $img   = $getImg($item);
                            $date  = $getDate($item);
                            $url   = $getUrl($item);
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
                    <div class="alert alert-warning"> <?=$selectedTag !== '' ? 'По этому тегу нет статей' : 'Статей пока нет'?></div>
                <?endif?>
            </div>

            <?if($popular && $selectedTag === ''):?>
                <div class="column-popular">
                    <div class="block-sticky">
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
                </div>
            <?endif?>
        </div>
    </section>

<?else:?>
    <div class="alert alert-warning"><?=GetMessage("SECTION_EMPTY") ?: 'Статей пока нет'?></div>
<?endif?>

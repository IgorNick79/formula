<?if(!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();?>
<?$this->setFrameMode(true);?>
<?
\Bitrix\Main\Loader::includeModule('iblock');
require_once __DIR__ . '/blog-tags.php';

$IBLOCK_ID   = (int)$arParams['IBLOCK_ID'];
$elementCode = (string)($arResult['VARIABLES']['ELEMENT_CODE'] ?? '');

if ($elementCode === '') {
    \Bitrix\Iblock\Component\Tools::process404('', true, true, true, '');
    return;
}

/* ─── Элемент ─── */
$rsEl = CIBlockElement::GetList(
    [],
    formulaBlogPublicationFilter($IBLOCK_ID) + ['=CODE' => $elementCode],
    false,
    false,
    ['ID', 'CODE', 'NAME', 'PREVIEW_TEXT', 'DETAIL_TEXT', 'PREVIEW_PICTURE', 'DETAIL_PICTURE',
     'DATE_ACTIVE_FROM', 'DATE_CREATE', 'IBLOCK_SECTION_ID', 'TAGS']
);
if (!$ob = $rsEl->GetNextElement()) {
    \Bitrix\Iblock\Component\Tools::process404('', true, true, true, '');
    return;
}
$el = $ob->GetFields();

$APPLICATION->SetTitle($el['NAME']);

/* ─── Разделы ─── */
$sectionsMap = [];
$rsSec = CIBlockSection::GetList(
    ['SORT' => 'ASC', 'NAME' => 'ASC'],
    ['IBLOCK_ID' => $IBLOCK_ID, 'ACTIVE' => 'Y', 'GLOBAL_ACTIVE' => 'Y', 'DEPTH_LEVEL' => 1],
    false,
    ['ID', 'NAME', 'CODE', 'SECTION_PAGE_URL']
);
while ($s = $rsSec->GetNext()) {
    $sectionsMap[(int)$s['ID']] = $s;
}
$section = $sectionsMap[(int)$el['IBLOCK_SECTION_ID']] ?? null;

/* ─── Месяцы + дата ─── */
$months = ['января','февраля','марта','апреля','мая','июня',
           'июля','августа','сентября','октября','ноября','декабря'];

$dateRaw = $el['DATE_ACTIVE_FROM'] ?: $el['DATE_CREATE'];
$date    = '';
if ($dateRaw) {
    $ts   = MakeTimeStamp($dateRaw);
    $date = date('j', $ts) . ' ' . $months[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

/* ─── Контент + оглавление из <h2> ─── */
$content = (string)($el['DETAIL_TEXT'] ?: '');
$toc     = [];
if ($content !== '') {
    $i = 0;
    $content = preg_replace_callback(
        '/<(h[23])([^>]*)>(.*?)<\/\1>/is',
        static function ($m) use (&$toc, &$i) {
            $i++;
            $tag   = strtolower($m[1]);
            $attrs = $m[2];
            $inner = $m[3];

            /* 1. Класс: heading l — мержим с существующими */
            if (preg_match('/\bclass\s*=\s*["\']([^"\']*)["\']/i', $attrs, $cm)) {
                $merged = trim($cm[1] . ' heading l');
                $attrs  = preg_replace(
                    '/\bclass\s*=\s*["\'][^"\']*["\']/i',
                    'class="' . $merged . '"',
                    $attrs
                );
            } else {
                $attrs .= ' class="heading l"';
            }

            /* 2. id — если нет, ставим section-N */
            if (preg_match('/\bid\s*=\s*["\']([^"\']*)["\']/i', $attrs, $im)) {
                $id = $im[1];
            } else {
                $id     = 'section-' . $i;
                $attrs .= ' id="' . $id . '"';
            }

            /* 3. В TOC — только непустые */
            $title = html_entity_decode(trim(strip_tags($inner)), ENT_QUOTES, 'UTF-8');
            if ($title !== '') {
                $toc[] = [
                    'id'    => $id,
                    'title' => $title,
                    'level' => $tag === 'h3' ? 3 : 2,
                ];
            }

            return '<' . $m[1] . $attrs . '>' . $inner . '</' . $m[1] . '>';
        },
        $content
    );
}

/* ─── Теги ─── */
$tags = formulaBlogParseTags((string)($el['~TAGS'] ?? $el['TAGS']));

/* ─── Related: 2 статьи по дате рядом ─── */
$related = [];

$relFilter = [
    'IBLOCK_ID'   => $IBLOCK_ID,
    'ACTIVE'      => 'Y',
    'ACTIVE_DATE' => 'Y',
    '!ID'         => [(int)$el['ID']],
];
if (!empty($el['IBLOCK_SECTION_ID'])) {
    $relFilter['SECTION_ID'] = (int)$el['IBLOCK_SECTION_ID'];
}

$rsRel = CIBlockElement::GetList(
    ['DATE_ACTIVE_FROM' => 'DESC', 'ID' => 'DESC'],
    $relFilter,
    false,
    ['nTopCount' => 2],
    ['ID', 'CODE', 'NAME', 'PREVIEW_PICTURE', 'DETAIL_PICTURE',
     'DATE_ACTIVE_FROM', 'DATE_CREATE', 'IBLOCK_SECTION_ID']
);
while ($ob = $rsRel->GetNextElement()) {
    $related[] = $ob->GetFields();
}

/* Если в разделе мало статей — добираем из общего блога */
if (count($related) < 2) {
    $excludeIds   = array_column($related, 'ID');
    $excludeIds[] = (int)$el['ID'];

    $rsRel2 = CIBlockElement::GetList(
        ['DATE_ACTIVE_FROM' => 'DESC', 'ID' => 'DESC'],
        ['IBLOCK_ID' => $IBLOCK_ID, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y', '!ID' => $excludeIds],
        false,
        ['nTopCount' => 2 - count($related)],
        ['ID', 'CODE', 'NAME', 'PREVIEW_PICTURE', 'DETAIL_PICTURE',
         'DATE_ACTIVE_FROM', 'DATE_CREATE', 'IBLOCK_SECTION_ID']
    );
    while ($ob = $rsRel2->GetNextElement()) {
        $related[] = $ob->GetFields();
    }
}

/* ─── Back URL ─── */
$backUrl = ($arResult['FOLDER'] ?: SITE_DIR . 'blog/') . ($arResult['URL_TEMPLATES']['news'] ?? '');

/* ─── Helpers ─── */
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

$getUrl = static function (array $item) use ($arResult, $sectionsMap): string {
    $sid   = (int)$item['IBLOCK_SECTION_ID'];
    $sCode = ($sid && isset($sectionsMap[$sid])) ? (string)$sectionsMap[$sid]['CODE'] : '';

    $template = $arResult['URL_TEMPLATES']['detail'] ?? '';
    if (!$template) {
        return $item['DETAIL_PAGE_URL'] ?? '';
    }

    return CComponentEngine::MakePathFromTemplate(
        $arResult['FOLDER'] . $template,
        [
            'SECTION_CODE' => $sCode,
            'SECTION_ID'   => $sid,
            'ELEMENT_CODE' => (string)$item['CODE'],
            'ELEMENT_ID'   => (int)$item['ID'],
        ]
    );
};

/* ─── ID товаров из свойства статьи ─── */
$linkedProducts   = [];
$productsPropCode = 'LINK_GOODS';

if ($productsPropCode !== '') {
    // 1. ID из свойства
    $productIds = [];
    $rsProp = CIBlockElement::GetProperty(
        $IBLOCK_ID, (int)$el['ID'], ['sort' => 'asc'], ['CODE' => $productsPropCode]
    );
    while ($prop = $rsProp->Fetch()) {
        $val = $prop['VALUE'] ?? null;
        if ($val === null || $val === '') continue;
        if (is_numeric($val)) {
            $productIds[] = (int)$val;
        } else {
            foreach (preg_split('/[,;\s]+/', (string)$val) as $pid) {
                if ((int)$pid > 0) $productIds[] = (int)$pid;
            }
        }
    }
    $productIds = array_values(array_unique(array_filter($productIds)));

    if ($productIds) {
        \Bitrix\Main\Loader::includeModule('catalog');
        \Bitrix\Main\Loader::includeModule('iblock');

        // Нужны CATALOG_IBLOCK_ID и catalogBatchPrices
        if (!function_exists('catalogBatchPrices') || !defined('CATALOG_IBLOCK_ID')) {
            require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/catalog-data.php';
        }

        $skuInfo       = \CCatalogSKU::GetInfoByProductIBlock(CATALOG_IBLOCK_ID);
        $offerIblockId = $skuInfo ? (int)$skuInfo['IBLOCK_ID'] : 0;

        // 2. Товары
        $rsProd = CIBlockElement::GetList(
            ['SORT' => 'ASC', 'ID' => 'ASC'],
            [
                'IBLOCK_ID'   => CATALOG_IBLOCK_ID,
                'ACTIVE'      => 'Y',
                'ACTIVE_DATE' => 'Y',
                'ID'          => $productIds,
            ],
            false, false,
            ['ID', 'IBLOCK_ID', 'NAME', 'PREVIEW_PICTURE', 'DETAIL_PICTURE',
             'CODE', 'IBLOCK_SECTION_ID']
        );

        $byId = [];
        while ($obP = $rsProd->GetNextElement()) {
            $f               = $obP->GetFields();
            $f['PROPERTIES'] = $obP->GetProperties();

            // Картинка → массив с SRC (normalize ждёт массив)
            if (!empty($f['PREVIEW_PICTURE'])) {
                $src = CFile::GetPath($f['PREVIEW_PICTURE']);
                $f['PREVIEW_PICTURE'] = ['ID' => $f['PREVIEW_PICTURE'], 'SRC' => $src];
            } elseif (!empty($f['DETAIL_PICTURE'])) {
                $src = CFile::GetPath($f['DETAIL_PICTURE']);
                $f['DETAIL_PICTURE'] = ['ID' => $f['DETAIL_PICTURE'], 'SRC' => $src];
            }

            // URL карточки — GetFields DETAIL_PAGE_URL не заполняет
            $sectionPath = '';
            $nav = CIBlockSection::GetNavChain(CATALOG_IBLOCK_ID, (int)$f['IBLOCK_SECTION_ID'], ['CODE']);
            while ($n = $nav->Fetch()) {
                if (strlen($n['CODE'])) $sectionPath .= $n['CODE'] . '/';
            }
            $f['DETAIL_PAGE_URL'] = SITE_DIR . 'catalog/' . $sectionPath . $f['ID'] . '/';

            // 3. Офферы (только ID/IBLOCK_ID/SIZES — цены подтянет normalize)
            $offers = [];
            if ($offerIblockId) {
                $rsOff = CIBlockElement::GetList(
                    ['SORT' => 'ASC', 'ID' => 'ASC'],
                    [
                        'IBLOCK_ID'          => $offerIblockId,
                        'ACTIVE'             => 'Y',
                        'ACTIVE_DATE'        => 'Y',
                        'PROPERTY_CML2_LINK' => (int)$f['ID'],
                    ],
                    false, false,
                    ['ID', 'IBLOCK_ID']
                );
                while ($obO = $rsOff->GetNextElement()) {
                    $of               = $obO->GetFields();
                    $of['PROPERTIES'] = $obO->GetProperties(); // тут будет SIZES
                    $offers[]         = $of;
                }
            }
            $f['OFFERS'] = $offers;

            $byId[(int)$f['ID']] = $f;
        }

        // 4. Сохраняем порядок из свойства
        foreach ($productIds as $pid) {
            if (isset($byId[$pid])) $linkedProducts[] = $byId[$pid];
        }

        // 5. Простые товары (без офферов): PRICE → чтобы показалась цена
        $simpleIdx = [];
        foreach ($linkedProducts as $i => $item) {
            if (empty($item['OFFERS'])) $simpleIdx[$i] = (int)$item['ID'];
        }
        if ($simpleIdx) {
            $priceMap = catalogBatchPrices(array_values($simpleIdx), ['BASE']);
            foreach ($simpleIdx as $i => $pid) {
                if (isset($priceMap[$pid])) {
                    $linkedProducts[$i]['PRICE'] = $priceMap[$pid]['price'];
                }
            }
        }
    }
}
?>

<?// ─── Шапка статьи ───?>
<section class="section-head">
    <div class="container grid-gap">
        <div class="block flex-column gap-16">
            <?if($section):?>
                <div class="label beige"><a href="<?=$section['SECTION_PAGE_URL']?>"><?=htmlspecialcharsbx(mb_strtoupper($section['NAME']))?></a></div>
            <?endif?>
            <h1 class="display page"><?=htmlspecialcharsbx($el['NAME'])?></h1>
            <?if($date):?>
                <div class="body caption muted"><?=$date?></div>
            <?endif?>
        </div>
    </div>
</section>

<?// ─── Тело статьи + содержание ───?>
<section class="section-text-item">
    <div class="container grid-gap col-8-3">
        <div class="column-main col-8">
            <div class="column-text flex-grow">
                <div class="block-item text editorial m only-p">
                	<?if (!empty($el['PREVIEW_TEXT'])):?>
		    		<div class="item">
						<div class="editorial lead beige">
							<?=$el['PREVIEW_TEXT']?>
						</div>
					</div>
					<?endif?>
					<?if (!empty($content)):?>
					<div class="item blog-text">
                    <?=$content?>
                    </div>
                    <?endif?>
                    <?if($tags):?>
                        <div class="item-tags blog-tags--detail">
                            <ul class="tags blog-tags ui l">
                                <?foreach($tags as $key => $tag):?>
                                    <li>
                                        <a class="blog-tag" href="<?=htmlspecialcharsbx(formulaBlogTagUrl($backUrl, (string)$key))?>"><?=htmlspecialcharsbx($tag)?></a>
                                    </li>
                                <?endforeach?>
                            </ul>
                        </div>
                    <?endif?>

                    <div class="bottom-info flex space-between">
                        <a href="<?=htmlspecialcharsbx($backUrl)?>" class="go-back">
                            <svg class="icon" viewBox="0 0 24 24" fill="none">
                                <path d="M16.7803 3.29114C17.0732 2.99825 17.0732 2.5225 16.7803 2.22962C16.4875 1.93718 16.0126 1.93702 15.7198 2.22962L6.47467 11.4747L6.42388 11.5314C6.37574 11.5903 6.33812 11.655 6.3106 11.7228C6.2922 11.7681 6.27876 11.8149 6.26959 11.8624C6.25134 11.9569 6.25128 12.0541 6.26959 12.1486C6.2925 12.2668 6.34377 12.3805 6.42388 12.4786L6.47467 12.5353L15.7198 21.7804C16.0126 22.0732 16.4874 22.0732 16.7803 21.7804C17.0732 21.4875 17.0732 21.0127 16.7803 20.7199L8.06646 12.006L16.7803 3.29114Z" fill="currentColor"/>
                            </svg>
                            <span class="ui l">Вернуться к статьям</span>
                        </a>
                        <div class="share flex pointer" data-share>
                            <svg class="icon" viewBox="0 0 24 24" fill="none">
                                <path d="M9 13.5L15 16.5M15 7.5L9 10.5M18 21C16.3431 21 15 19.6569 15 18C15 16.3431 16.3431 15 18 15C19.6569 15 21 16.3431 21 18C21 19.6569 19.6569 21 18 21ZM6 15C4.34315 15 3 13.6569 3 12C3 10.3431 4.34315 9 6 9C7.65685 9 9 10.3431 9 12C9 13.6569 7.65685 15 6 15ZM18 9C16.3431 9 15 7.65685 15 6C15 4.34315 16.3431 3 18 3C19.6569 3 21 4.34315 21 6C21 7.65685 19.6569 9 18 9Z" stroke="#333333" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span class="body s">Поделиться</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?if($toc):?>
            <div class="column-contents col-3">
                <div class="block-sticky">
                    <div class="head-title heading l">Содержание</div>
                    <ul class="heading s toc-list">
                        <?foreach($toc as $t):?>
		                    <li class="toc-level-<?=$t['level']?>">
		                        <a href="#<?=$t['id']?>"><?=htmlspecialcharsbx($t['title'])?></a>
		                    </li>
		                <?endforeach?>
                    </ul>
                </div>
            </div>
        <?endif?>
    </div>
</section>

<?// ─── Связанные статьи ───?>
<?if($related):?>
<section class="section-blog-list">
    <div class="container grid-gap">
        <div class="column-last col-8">
            <div class="blog items grid per2">
                <?foreach($related as $item):
                    $rSec  = $sectionsMap[(int)$item['IBLOCK_SECTION_ID']] ?? null;
                    $rImg  = $getImg($item);
                    $rDate = $getDate($item);
                    $rUrl  = $getUrl($item);
                ?>
                    <div class="item">
                        <?if($rImg):?>
                            <div class="im ar round-clip cover">
                                <a href="<?=htmlspecialcharsbx($rUrl)?>">
                                    <img src="<?=htmlspecialcharsbx($rImg)?>" alt="<?=htmlspecialcharsbx($item['NAME'])?>">
                                </a>
                            </div>
                        <?endif?>
                        <div class="block">
                            <div class="heading l">
                                <a href="<?=htmlspecialcharsbx($rUrl)?>"><?=htmlspecialcharsbx($item['NAME'])?></a>
                            </div>
                            <?if($rSec):?>
                                <div class="label beige">
                                    <a href="<?=htmlspecialcharsbx($rSec['SECTION_PAGE_URL'])?>"><?=htmlspecialcharsbx(mb_strtoupper($rSec['NAME']))?></a>
                                </div>
                            <?endif?>
                            <?if($rDate):?>
                                <div class="body caption"><?=$rDate?></div>
                            <?endif?>
                        </div>
                    </div>
                <?endforeach?>
            </div>
        </div>
    </div>
</section>
<?endif?>

<?// ─── Связанные товары ───?>
<?if($linkedProducts):?>
<section class="section-catalog">
    <div class="wrap">
        <div class="block-head flex">
            <div class="heading l flex-grow">Вам подойдет</div>
        </div>
        <?$APPLICATION->IncludeFile(
            SITE_TEMPLATE_PATH . '/include/blocks/catalog-grid.php',
            ['ITEMS' => $linkedProducts, 'COLS' => 5],
            ['MODE' => 'php']
        );?>
    </div>
</section>
<?endif?>

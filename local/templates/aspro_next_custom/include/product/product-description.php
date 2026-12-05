<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

require_once __DIR__ . '/../blocks/finder-data.php';

$arResult = is_array($arParams['RESULT'] ?? null) ? $arParams['RESULT'] : [];

/* Состав букета */
$prop = $arResult['PROPERTIES']['FLOWER_TYPE'] ?? null;
if (!$prop || empty($prop['VALUE'])) return;
if (($prop['PROPERTY_TYPE'] ?? '') !== 'S' || ($prop['USER_TYPE'] ?? '') !== 'directory') return;

$values = array_filter((array)$prop['VALUE']);
if (!$values) return;

$tableName = $prop['USER_TYPE_SETTINGS']['TABLE_NAME'] ?? '';
if (!$tableName) return;

\Bitrix\Main\Loader::includeModule('highloadblock');

$hl = \Bitrix\Highloadblock\HighloadBlockTable::getList([
    'filter' => ['=TABLE_NAME' => $tableName],
])->fetch();
if (!$hl) return;

$entity    = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity($hl);
$dataClass = $entity->getDataClass();

$select = ['ID', 'UF_XML_ID', 'UF_NAME', 'UF_IMAGE', 'UF_DESCRIPTION'];

/* Штатный поиск по UF_XML_ID */
$rows = [];
$rs = $dataClass::getList(['filter' => ['=UF_XML_ID' => $values], 'select' => $select]);
while ($r = $rs->fetch()) {
    $rows[$r['UF_XML_ID']] = $r;
}

/* Fallback: по ID или UF_NAME для тех, что не нашлись */
foreach (array_diff($values, array_keys($rows)) as $val) {
    if (is_numeric($val)) {
        $r = $dataClass::getList(['filter' => ['=ID' => (int)$val], 'select' => $select])->fetch();
        if ($r) { $rows[$val] = $r; continue; }
    }
    $r = $dataClass::getList(['filter' => ['=UF_NAME' => $val], 'select' => $select])->fetch();
    if ($r) $rows[$val] = $r;
}

$composition = [];
foreach ($values as $val) {
    $row = $rows[$val] ?? null;
    if (!$row) continue;

    $img = SITE_TEMPLATE_PATH . '/images/no_photo_medium.png';
    if (!empty($row['UF_IMAGE'])) {
        $path = \CFile::GetPath($row['UF_IMAGE']);
        if ($path) $img = $path;
    }

    $desc = trim((string)($row['UF_DESCRIPTION'] ?? ''));
    if (mb_strlen($desc) > 200) $desc = mb_substr($desc, 0, 200) . '…';

    $name = $row['UF_NAME'] ?: $val;

    $composition[] = [
        'NAME' => $name,
        'URL'  => finderDirectoryFilterUrl('FLOWER_TYPE', (string)$row['UF_XML_ID'], $name),
        'IMG'  => $img,
        'DESC' => $desc,
    ];
}

/* Текст описания — из свойства DESC_DESC (HTML) */
$text = '';
$descProp = $arResult['PROPERTIES']['DESC_DESC'] ?? null;
if ($descProp) {
    if (isset($descProp['~VALUE']['TEXT'])) {
        $text = (string)$descProp['~VALUE']['TEXT'];
    } elseif (is_string($descProp['~VALUE'] ?? null)) {
        $text = $descProp['~VALUE'];
    } elseif (is_string($descProp['VALUE'] ?? null)) {
        $text = $descProp['VALUE'];
    }
}
$text = trim($text);

/* Картинка справа — первая из MORE_PHOTO */
$img = '';
if (!empty($arResult['MORE_PHOTO'][1])) {
    $first = $arResult['MORE_PHOTO'][1];
    $img = $first['BIG']['src'] ?? $first['SRC'] ?? '';
}

if ($text === '' && $img === '' && empty($composition)) return;
?>

<section class="section-product-text">
    <div class="container">
        <div class="grid-gap col-6-4">
            <?if ($text !== ''):?>
                <div class="col-6">
                    <div class="head-title heading l">Описание</div>
                    <div class="editorial l"><?=$text?></div>
                </div>
            <?endif;?>
            <?if ($img !== ''):?>
                <div class="col-4">
                    <div class="im cover">
                        <img src="<?=htmlspecialcharsbx($img)?>" alt="<?=htmlspecialcharsbx($arResult['NAME'] ?? '')?>">
                    </div>
                </div>
            <?endif;?>
        </div>
        <?if (!empty($composition)):?>
        <div class="composition<?=(count($composition) === 1)? ' half':''?>">
            <div class="head-title heading l">Состав букета</div>
            <div class="columns same">
            <?foreach ($composition as $item):?>
                <div class="item flex">
                    <div class="im cover">
                        <img src="<?=htmlspecialcharsbx($item['IMG'])?>" alt="<?=htmlspecialcharsbx($item['NAME'])?>">
                    </div>
                    <div class="flex-column flex-grow">
                        <div class="heading m beige"><a href="<?=htmlspecialcharsbx($item['URL'])?>"><?=htmlspecialcharsbx($item['NAME'])?></a></div>
                        <?if ($item['DESC']):?>
                            <div class="body m"><?=$item['DESC']?></div>
                        <?endif;?>
                        <div>
                            <a href="/catalog/all/" class="link-slide underline">
                                <span>Подробнее</span>
                            </a>
                        </div>
                    </div>
                </div>
            <?endforeach;?>
            </div>
        </div>
        <?endif?>
    </div>
</section>

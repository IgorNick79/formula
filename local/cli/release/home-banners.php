<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/release-io.php';

$mode = options($argv, ['mode'])['mode'] ?? 'dry-run';
if (!in_array($mode, ['dry-run', 'apply'], true)) {
    throw new InvalidArgumentException('Use --mode=dry-run or --mode=apply');
}
$root = str_replace('\\', '/', dirname(__DIR__, 3));
$_SERVER['DOCUMENT_ROOT'] = $root;
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
define('NO_AGENT_CHECK', true);
define('NO_KEEP_STATISTIC', true);
define('STOP_STATISTICS', true);
define('DisableEventsCheck', true);
require $root . '/bitrix/modules/main/include/prolog_before.php';
if (!CModule::IncludeModule('iblock') || CIBlock::GetArrayByID(3, 'CODE') !== 'aspro_next_banners') {
    throw new RuntimeException('Check banner iblock 3');
}
$type = CIBlockElement::GetList([], ['IBLOCK_ID' => 1, '=CODE' => 'TOP', 'ACTIVE' => 'Y'], false, false, ['ID'])->Fetch();
$mobile = CIBlockProperty::GetList([], ['IBLOCK_ID' => 3, 'CODE' => 'TABLET_IMAGE'])->Fetch();
if (!$type || !$mobile || $mobile['PROPERTY_TYPE'] !== 'F') {
    throw new RuntimeException('TOP or TABLET_IMAGE is missing');
}
$banners = [
    'novyj-god' => [
        'Встречайте зиму вместе с нами!',
        "Новогодняя коллекция уже на сайте: композиции со свечами, хвоей и золотыми акцентами.\nУкрасят праздничный стол и станут подарком, который запомнится.",
        '/catalog/all/',
    ],
    'promo-zakaz-10' => [
        'Минус 10% на первый заказ',
        'Для новых клиентов: введите промокод FLOWER при оформлении заказа. Так мы говорим спасибо, что выбрали нас.',
        '/catalog/all/',
    ],
    'vau-effekt' => [
        'Вау-эффект без лишних слов',
        'Большие композиции в коробках и корзинах: сотни цветов, продуманная палитра и впечатление с первого взгляда.',
        '/catalog/cvetochnye-kompozicii/',
    ],
];
$lock = $mode === 'apply' ? releaseLock($root) : null;
$ids = [];
$sort = 0;
foreach ($banners as $code => [$name, $text, $url]) {
    $sort += 100;
    $xml = 'formula-home-' . $code;
    $matches = CIBlockElement::GetList([], ['IBLOCK_ID' => 3, '=XML_ID' => $xml], false, false, ['ID']);
    $existing = $matches->Fetch();
    if ($existing) {
        if ($matches->Fetch()) throw new RuntimeException("Duplicate XML_ID: $xml");
        $ids[] = (int)$existing['ID'];
        echo "Existing {$existing['ID']} $code\n";
        continue;
    }
    $prefix = $root . '/local/templates/aspro_next_custom/include/home/images/banner-flower-' . $code;
    $desktop = $prefix . '_1872x954_2x.jpg';
    $phone = $prefix . '_375x563_2x.jpg';
    if (!getimagesize($desktop) || !getimagesize($phone)) {
        throw new RuntimeException("Invalid images for $code");
    }
    if ($mode === 'dry-run') {
        echo "Create $code $url\n";
        continue;
    }
    $api = new CIBlockElement();
    $fields = [
        'IBLOCK_ID' => 3, 'XML_ID' => $xml, 'CODE' => $xml, 'SORT' => $sort,
        'ACTIVE' => 'Y', 'NAME' => $name, 'PREVIEW_TEXT' => $text, 'PREVIEW_TEXT_TYPE' => 'text',
        'DETAIL_PICTURE' => CFile::MakeFileArray($desktop),
        'PROPERTY_VALUES' => [
            'TYPE_BANNERS' => $type['ID'], 'TABLET_IMAGE' => CFile::MakeFileArray($phone),
            'URL_STRING' => $url, 'BUTTON1TEXT' => 'Выбрать букет', 'BUTTON1LINK' => $url,
        ],
    ];
    $id = $api->Add($fields);
    if (!$id) throw new RuntimeException($api->LAST_ERROR);
    $ids[] = (int)$id;
    echo "Created $id $code\n";
}

// Only retire records older than the first imported slide. Keep future editorial additions.
foreach ($ids as $id) {
    $slide = CIBlockElement::GetList([], [
        'IBLOCK_ID' => 3, 'ID' => $id, 'ACTIVE' => 'Y', 'ACTIVE_DATE' => 'Y',
        'PROPERTY_TYPE_BANNERS' => $type['ID'],
    ], false, false, ['ID', 'DETAIL_PICTURE', 'PROPERTY_TABLET_IMAGE'])->Fetch();
    if (!$slide || !$slide['DETAIL_PICTURE'] || !$slide['PROPERTY_TABLET_IMAGE_VALUE']) {
        throw new RuntimeException("Check activity, TOP and both images for banner $id. Old banners unchanged.");
    }
}
$filter = ['IBLOCK_ID' => 3, 'ACTIVE' => 'Y'];
if ($ids) $filter['<ID'] = min($ids);
$old = CIBlockElement::GetList(['ID' => 'ASC'], $filter, false, false, ['ID', 'NAME']);
$count = 0;
while ($row = $old->Fetch()) {
    $id = (int)$row['ID'];
    echo "Deactivate $id {$row['NAME']}\n";
    if ($mode === 'apply') {
        $api = new CIBlockElement();
        if (!$api->Update($id, ['ACTIVE' => 'N'])) throw new RuntimeException($api->LAST_ERROR);
        $check = CIBlockElement::GetList([], ['IBLOCK_ID' => 3, 'ID' => $id], false, false, ['ACTIVE'])->Fetch();
        if (!$check || $check['ACTIVE'] !== 'N') throw new RuntimeException("Failed to deactivate $id");
    }
    ++$count;
}
echo "$mode: old banners to deactivate: $count\n";

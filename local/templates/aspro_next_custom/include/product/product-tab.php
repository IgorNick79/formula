<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

require_once __DIR__ . '/../blocks/finder-data.php';

$arResult = is_array($arParams['RESULT'] ?? null) ? $arParams['RESULT'] : [];
$arParams = is_array($arParams['PARAMS'] ?? null) ? $arParams['PARAMS'] : [];

/* ───── Парсер справочного поля ───── */
if (!function_exists('productTabParseRef')) {
    function productTabParseRef(array $prop, string $filterCode = ''): array
    {
        $out = [];
        if (empty($prop['VALUE'])) return $out;

        $values = is_array($prop['VALUE']) ? $prop['VALUE'] : [$prop['VALUE']];

        // 1) Привязка к элементам ИБ (type=E) — без изменений
        if (!empty($prop['LINK_IBLOCK_ID'])) {
            $ids = array_filter(array_map('intval', $values));
            if ($ids) {
                $rs = \CIBlockElement::GetList(
                    ['SORT' => 'ASC'],
                    ['ID' => $ids, 'IBLOCK_ID' => (int)$prop['LINK_IBLOCK_ID']],
                    false, false,
                    ['ID', 'NAME', 'DETAIL_PAGE_URL']
                );
                while ($el = $rs->Fetch()) {
                    $out[] = [
                        'NAME' => $el['NAME'],
                        'URL'  => $el['DETAIL_PAGE_URL'] ?: '#',
                    ];
                }
            }
            return $out;
        }

        // 2) Справочник (highload / directory)
        if (($prop['PROPERTY_TYPE'] ?? '') === 'S' && ($prop['USER_TYPE'] ?? '') === 'directory') {
            $tableName = $prop['USER_TYPE_SETTINGS']['TABLE_NAME'] ?? '';
            if ($tableName) {
                \Bitrix\Main\Loader::includeModule('highloadblock');
                $hl = \Bitrix\Highloadblock\HighloadBlockTable::getList([
                    'filter' => ['=TABLE_NAME' => $tableName],
                ])->fetch();

                if ($hl) {
                    $entity    = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity($hl);
                    $dataClass = $entity->getDataClass();

                    // есть ли в HL поле UF_RGB
                    $entityFields = $dataClass::getEntity()->getFields();
                    $hasRgb       = isset($entityFields['UF_RGB']);

                    $select = ['UF_XML_ID', 'UF_NAME'];
                    if ($hasRgb) $select[] = 'UF_RGB';

                    $rs = $dataClass::getList([
                        'filter' => ['=UF_XML_ID' => $values],
                        'select' => $select,
                    ]);
                    while ($row = $rs->fetch()) {
                        $name = $row['UF_NAME'] ?: $row['UF_XML_ID'];
                        $item = [
                            'NAME' => $name,
                            'URL'  => $filterCode !== '' ? finderDirectoryFilterUrl($filterCode, $row['UF_XML_ID'], $name) : '#',
                        ];
                        if ($hasRgb && !empty($row['UF_RGB'])) {
                            $item['RGB'] = (string)$row['UF_RGB'];
                        }
                        $out[] = $item;
                    }
                }
            }
            return $out;
        }

        // 3) Обычные строки
        foreach ($values as $v) {
            if ($v === '' || $v === null) continue;
            $out[] = ['NAME' => (string)$v, 'URL' => '#'];
        }
        return $out;
    }
}

$flowers = productTabParseRef($arResult['PROPERTIES']['FLOWER_TYPE'] ?? [], 'FLOWER_TYPE');
$colors  = productTabParseRef($arResult['PROPERTIES']['COLOR_REF2'] ?? []);

foreach ($colors as &$c) {
    $hex = $c['RGB'] ?? '';

    $c['STYLE']    = $hex !== '' ? 'background-color:' . $hex : '';
    $c['IS_WHITE'] = false;

    if ($hex !== '') {
        // белый по RGB
        if (in_array($hex, ['#fff', '#ffffff'], true)) {
            $c['IS_WHITE'] = true;
        }
    }
    // страховка по названию — даже если UF_RGB пуст или пришёл в неизвестном формате
    if (!$c['IS_WHITE'] && mb_strtolower(trim((string)$c['NAME'])) === 'белый') {
        $c['IS_WHITE'] = true;
    }
}
unset($c);

/* Какой таб открыть первым — первый с данными, иначе «Доставка» */
$order = [];
if ($flowers) $order[] = 'flowers';
if ($colors)  $order[] = 'colors';
$order[] = 'delivery';
$firstOpen = $order[0];
?>

<div class="product-item product-tabs accordeon">
    <?if ($flowers):?>
        <div class="tab-item<?=($firstOpen === 'flowers' ? ' active' : '')?>">
            <div class="flex space-between pointer heading s beige">
                <span>Состав</span>
                <svg class="icon s open" viewBox="0 0 16 16" fill="none">
                    <path d="M7.99512 2.25488C8.40923 2.25495 8.74505 2.59077 8.74512 3.00488V7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H8.74512V13.0049C8.74512 13.4191 8.40927 13.7548 7.99512 13.7549C7.5809 13.7549 7.24512 13.4191 7.24512 13.0049V8.75H3C2.58579 8.75 2.25 8.41421 2.25 8C2.25 7.58579 2.58579 7.25 3 7.25H7.24512V3.00488C7.24518 2.59072 7.58094 2.25488 7.99512 2.25488Z" fill="#282828"/>
                </svg>
                <svg class="icon s close" viewBox="0 0 16 16" fill="none">
                    <path d="M3 8H13" stroke="#282828" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="block"><div class="inner">
                <div class="text ui l">
                    <ul class="flex links-slides underline">
                        <?foreach ($flowers as $f):?>
                            <li><a href="<?=htmlspecialcharsbx($f['URL'])?>"><?=htmlspecialcharsbx($f['NAME'])?></a></li>
                        <?endforeach;?>
                    </ul>
                </div>
            </div></div>
        </div>
    <?endif;?>

    <?if ($colors):?>
        <div class="tab-item<?=($firstOpen === 'colors' ? ' active' : '')?>">
            <div class="flex space-between pointer heading s beige">
                <span>Цвет</span>
                <svg class="icon s open" viewBox="0 0 16 16" fill="none">
                    <path d="M7.99512 2.25488C8.40923 2.25495 8.74505 2.59077 8.74512 3.00488V7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H8.74512V13.0049C8.74512 13.4191 8.40927 13.7548 7.99512 13.7549C7.5809 13.7549 7.24512 13.4191 7.24512 13.0049V8.75H3C2.58579 8.75 2.25 8.41421 2.25 8C2.25 7.58579 2.58579 7.25 3 7.25H7.24512V3.00488C7.24518 2.59072 7.58094 2.25488 7.99512 2.25488Z" fill="#282828"/>
                </svg>
                <svg class="icon s close" viewBox="0 0 16 16" fill="none">
                    <path d="M3 8H13" stroke="#282828" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="block"><div class="inner">
                <div class="text ui l">
                    <ul class="flex colors">
                        <?foreach ($colors as $c):?>
                        <li><a href="<?=htmlspecialcharsbx($c['URL'])?>">
                            <span class="icon<?=$c['IS_WHITE'] ? ' white' : ''?>"
                                <?if ($c['STYLE']):?>style="<?=htmlspecialcharsbx($c['STYLE'])?>"<?endif?>>
                            </span>
                            <span><?=htmlspecialcharsbx($c['NAME'])?></span>
                        </a></li>
                        <?endforeach;?>
                    </ul>
                </div>
            </div></div>
        </div>
    <?endif;?>

    <div class="tab-item<?=($firstOpen === 'delivery' ? ' active' : '')?>">
        <div class="flex space-between pointer heading s beige">
            <span>Доставка и оплата</span>
            <svg class="icon s open" viewBox="0 0 16 16" fill="none">
                <path d="M7.99512 2.25488C8.40923 2.25495 8.74505 2.59077 8.74512 3.00488V7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H8.74512V13.0049C8.74512 13.4191 8.40927 13.7548 7.99512 13.7549C7.5809 13.7549 7.24512 13.4191 7.24512 13.0049V8.75H3C2.58579 8.75 2.25 8.41421 2.25 8C2.25 7.58579 2.58579 7.25 3 7.25H7.24512V3.00488C7.24518 2.59072 7.58094 2.25488 7.99512 2.25488Z" fill="#282828"/>
            </svg>
            <svg class="icon s close" viewBox="0 0 16 16" fill="none">
                <path d="M3 8H13" stroke="#282828" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <div class="block"><div class="inner">
            <div class="text editorial m">
                При оформлении заказа выберите курьерскую доставку или самовывоз из салона. Подробнее о <a class="link-slide underline" href="/help/delivery/">доставке</a> и <a class="link-slide underline" href="/help/payment/">способах оплаты</a>.
            </div>
        </div></div>
    </div>

    <div class="tab-item">
        <div class="flex space-between pointer heading s beige">
            <span>Программа лояльности</span>
            <svg class="icon s open" viewBox="0 0 16 16" fill="none">
                <path d="M7.99512 2.25488C8.40923 2.25495 8.74505 2.59077 8.74512 3.00488V7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H8.74512V13.0049C8.74512 13.4191 8.40927 13.7548 7.99512 13.7549C7.5809 13.7549 7.24512 13.4191 7.24512 13.0049V8.75H3C2.58579 8.75 2.25 8.41421 2.25 8C2.25 7.58579 2.58579 7.25 3 7.25H7.24512V3.00488C7.24518 2.59072 7.58094 2.25488 7.99512 2.25488Z" fill="#282828"/>
            </svg>
            <svg class="icon s close" viewBox="0 0 16 16" fill="none">
                <path d="M3 8H13" stroke="#282828" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <div class="block"><div class="inner">
            <div class="text editorial m">
                Баланс бонусов и историю операций можно посмотреть в личном кабинете. Подробнее об <a class="link-slide underline" href="/help/loyality/">условиях программы лояльности</a>.
            </div>
        </div></div>
    </div>

    <div class="tab-item">
        <div class="flex space-between pointer heading s beige">
            <span>Уход за букетом</span>
            <svg class="icon s open" viewBox="0 0 16 16" fill="none">
                <path d="M7.99512 2.25488C8.40923 2.25495 8.74505 2.59077 8.74512 3.00488V7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H8.74512V13.0049C8.74512 13.4191 8.40927 13.7548 7.99512 13.7549C7.5809 13.7549 7.24512 13.4191 7.24512 13.0049V8.75H3C2.58579 8.75 2.25 8.41421 2.25 8C2.25 7.58579 2.58579 7.25 3 7.25H7.24512V3.00488C7.24518 2.59072 7.58094 2.25488 7.99512 2.25488Z" fill="#282828"/>
            </svg>
            <svg class="icon s close" viewBox="0 0 16 16" fill="none">
                <path d="M3 8H13" stroke="#282828" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <div class="block"><div class="inner">
            <div class="text editorial m">
                Подрежьте стебли под углом, поставьте букет в чистую воду и держите его подальше от батарей и прямого солнца. <a class="link-slide underline" href="/blog/ukhod-za-tsvetami/ukhod-za-tsvetami-kak-sokhranit-buket-i-kompozitsiyu-svezhimi/">Больше советов по уходу за цветами</a> — в журнале.
            </div>
        </div></div>
    </div>
</div>

<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

if (!function_exists('finderShortName')) {
    function finderShortName(string $name): string
    {
        static $map = [
            'Корпоративный праздник' => 'Корпоративный',
            // новые пары — сюда
        ];
        return $map[$name] ?? $name;
    }
}

if (!function_exists('getFinderFilterData')) {
    /**
     * Данные для finder / мега-меню: значения свойства каталога
     * (список L или HL-справочник), отсортированные и обрезанные.
     *
     * @param array $filterConfig  ['POVOD' => 'по поводу', ...] — код свойства → подпись
     * @param int   $maxItems      Максимум значений на группу
     * @param int   $iblockId      ID инфоблока каталога
     * @return array               ['POVOD' => [['NAME'=>'', 'URL'=>''], ...], ...]
     */
    function getFinderFilterData(array $filterConfig, int $maxItems = 6, int $iblockId = 18): array
    {
        static $cache = [];
        $key = $iblockId . '|' . $maxItems . '|' . md5(serialize($filterConfig));
        if (isset($cache[$key])) return $cache[$key];

        \Bitrix\Main\Loader::includeModule('iblock');
        \Bitrix\Main\Loader::includeModule('highloadblock');

        $filterData = [];

        foreach ($filterConfig as $code => $label) {
            $items = [];

            $rsProp = \CIBlockProperty::GetList([], ['IBLOCK_ID' => $iblockId, 'CODE' => $code]);
            if (!$prop = $rsProp->Fetch()) continue;

            $propCodeUrl = mb_strtolower($code, 'UTF-8');

            /* ─── 1. Обычный список (L) ─── */
            if ($prop['PROPERTY_TYPE'] === 'L') {
                $rsEnum = \CIBlockPropertyEnum::GetList(
                    ['SORT' => 'ASC'],
                    ['IBLOCK_ID' => $iblockId, 'PROPERTY_ID' => $prop['ID']]
                );
                while ($enum = $rsEnum->Fetch()) {
                    $urlCode = trim((string)$enum['XML_ID']);
                    if ($urlCode === '') {
                        $urlCode = \CUtil::translit($enum['VALUE'], 'ru', [
                            'replace_space' => '-',
                            'replace_other' => '-',
                        ]);
                    }
                    $urlCode = mb_strtolower($urlCode, 'UTF-8');

                    $items[] = [
                        'NAME' => finderShortName($enum['VALUE']),
                        'URL'  => '/catalog/all/filter/' . $propCodeUrl . '-is-' . $urlCode . '/apply/',
                    ];
                }
            }
            /* ─── 2. Справочник (directory / HLBLOCK) ─── */
            elseif (in_array($prop['USER_TYPE'], ['directory', 'HLBLOCK'], true)) {
                $settings = $prop['USER_TYPE_SETTINGS'] ?? [];
                if (is_string($settings)) {
                    $settings = @unserialize($settings, ['allowed_classes' => false]);
                }
                if (!is_array($settings)) $settings = [];

                $tableName = null;

                if (!empty($settings['TABLE_NAME'])) {
                    $tableName = $settings['TABLE_NAME'];
                } elseif (!empty($settings['HLBLOCK_ID'])) {
                    $hlBlock = \Bitrix\Highloadblock\HighloadBlockTable::getById((int)$settings['HLBLOCK_ID'])->fetch();
                    if ($hlBlock) $tableName = $hlBlock['TABLE_NAME'];
                }

                if ($tableName) {
                    global $DB;
                    /* Сортировка по UF_SORT, затем ID — чтобы «6 записей» были осмысленными */
                    $sql = "SELECT * FROM `" . $DB->ForSql($tableName) . "` ORDER BY UF_SORT ASC, ID ASC";
                    $rs  = $DB->Query($sql);
                    while ($row = $rs->Fetch()) {
                        $name = '';
                        foreach (['UF_NAME', 'UF_VALUE', 'UF_TITLE', 'UF_NAME_RU'] as $f) {
                            if (!empty($row[$f])) { $name = $row[$f]; break; }
                        }
                        if ($name === '') continue;

                        $urlCode = trim((string)($row['UF_XML_ID'] ?? ''));
                        if ($urlCode === '') {
                            $urlCode = \CUtil::translit($name, 'ru', [
                                'replace_space' => '-',
                                'replace_other' => '-',
                            ]);
                        }
                        $urlCode = mb_strtolower($urlCode, 'UTF-8');

                        $items[] = [
                            'NAME' => $name,
                            'URL'  => '/catalog/all/filter/' . $propCodeUrl . '-is-' . $urlCode . '/apply/',
                        ];
                    }
                }
            }

            if ($items) {
                $filterData[$code] = array_slice($items, 0, $maxItems);
            }
        }

        return $cache[$key] = $filterData;
    }
}
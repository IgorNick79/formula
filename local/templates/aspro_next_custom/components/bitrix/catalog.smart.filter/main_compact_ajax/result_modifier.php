<?if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();

if($arResult['ITEMS']){
	$arParams["POPUP_POSITION"] = (isset($arParams["POPUP_POSITION"]) && in_array($arParams["POPUP_POSITION"], array("left", "right"))) ? $arParams["POPUP_POSITION"] : "left";
	foreach($arResult["ITEMS"] as $key => $arItem)
	{
		/*unset empty values*/
		if (
			(
			 ($arItem["DISPLAY_TYPE"] == "A" || isset($arItem["PRICE"]))
			 && ($arItem["VALUES"]["MAX"]["VALUE"] - $arItem["VALUES"]["MIN"]["VALUE"] <= 0)
			)
			|| !$arItem["VALUES"]
		)
			unset($arResult["ITEMS"][$key]);
		/**/
		
		if($arItem["CODE"]=="IN_STOCK"){
			sort($arResult["ITEMS"][$key]["VALUES"]);
			if($arResult["ITEMS"][$key]["VALUES"])
				$arResult["ITEMS"][$key]["VALUES"][0]["VALUE"]=$arItem["NAME"];
		}

		if(isset($arItem['PRICE']) && $arItem['PRICE']){
			if(isset($arItem['VALUES']['MIN']['HTML_VALUE']) || $arItem['VALUES']['MAX']['HTML_VALUE']){
				$arResult['PRICE_SET'] = 'Y';
				break;
			}
		}

		$i = 0;

		if($arItem['PROPERTY_TYPE'] == 'S' || $arItem['PROPERTY_TYPE'] == 'L' || $arItem['PROPERTY_TYPE'] == 'E'){
			foreach($arItem['VALUES'] as $arValue){
				if(isset($arValue['CHECKED']) && $arValue['CHECKED']){
					$arResult["ITEMS"][$key]['PROPERTY_SET'] = 'Y';
					++$i;
				}
			}

			if($i){
				$arResult["ITEMS"][$key]['COUNT_SELECTED'] = $i;
			}
		}

		if($arItem['PROPERTY_TYPE'] == 'N'){
			foreach($arItem['VALUES'] as $arValue){
				if(isset($arValue['HTML_VALUE']) && $arValue['HTML_VALUE']){
					$arResult['ITEMS'][$key]['PROPERTY_SET'] = 'Y';
				}
			}
		}
	}
}

\Bitrix\Main\Localization\Loc::loadLanguageFile(__FILE__);

// sort
include 'sort.php';

global $sotbitFilterResult;
$sotbitFilterResult = $arResult;
?>

<?
if (!empty($arResult['ITEMS'])) {
    \Bitrix\Main\Loader::includeModule('highloadblock');

    foreach ($arResult['ITEMS'] as &$arItem) {
        if (($arItem['USER_TYPE'] ?? '') !== 'directory') continue;
        if (($arItem['PROPERTY_TYPE'] ?? '') !== 'S') continue;
        if (empty($arItem['VALUES'])) continue;

        /* Только цвет — только у него есть UF_RGB */
        if (($arItem['CODE'] ?? '') !== 'COLOR_REF2') continue;

        $tableName = $arItem['USER_TYPE_SETTINGS']['TABLE_NAME'] ?? '';
        if (!$tableName) continue;

        $hl = \Bitrix\Highloadblock\HighloadBlockTable::getList([
            'filter' => ['=TABLE_NAME' => $tableName],
        ])->fetch();
        if (!$hl) continue;

        /* Проверяем, что поле UF_RGB реально существует в HL-блоке
           (b_user_field, ENTITY_ID = HLBLOCK_<ID>) */
        $hasRgb = CUserTypeEntity::GetList(
            [],
            ['ENTITY_ID' => 'HLBLOCK_' . (int)$hl['ID'], 'FIELD_NAME' => 'UF_RGB']
        )->Fetch();
        if (!$hasRgb) continue;

        $entity    = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity($hl);
        $dataClass = $entity->getDataClass();

        $xmlIds = array_keys($arItem['VALUES']);
        $xmlIds = array_filter($xmlIds, 'strlen');
        if (!$xmlIds) continue;

        try {
            $rs = $dataClass::getList([
                'filter' => ['=UF_XML_ID' => $xmlIds],
                'select' => ['UF_XML_ID', 'UF_RGB'],
            ]);
            $rgb = [];
            while ($row = $rs->fetch()) {
                if (!empty($row['UF_RGB'])) $rgb[$row['UF_XML_ID']] = $row['UF_RGB'];
            }
            foreach ($arItem['VALUES'] as $xmlId => &$v) {
                if (isset($rgb[$xmlId])) $v['UF_RGB'] = $rgb[$xmlId];
            }
            unset($v);
        } catch (\Exception $e) {
            /* Не ломаем страницу, если что-то пошло не так */
        }
    }
    unset($arItem);
}
?>

<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();

foreach ($arResult['ITEMS'] as &$arItem) {
    if (empty($arItem['VALUES'])) continue;

    $propType = $arItem['PROPERTY_TYPE'] ?? '';

    /* ── 1) Свойство типа «Список» (L) ── */
    if ($propType === 'L') {
        $enumById    = [];
        $enumByValue = [];
        $rsEnum = CIBlockPropertyEnum::GetList(
            ['SORT' => 'ASC'],
            ['PROPERTY_ID' => $arItem['ID']]
        );
        while ($e = $rsEnum->Fetch()) {
            $enumById[(int)$e['ID']]        = $e['XML_ID'];
            $enumByValue[(string)$e['VALUE']] = $e['XML_ID'];
        }

        foreach ($arItem['VALUES'] as &$ar) {
            if (!empty($ar['XML_ID'])) continue;
            if (!empty($ar['VALUE_ENUM_ID']) && isset($enumById[(int)$ar['VALUE_ENUM_ID']])) {
                $ar['XML_ID'] = $enumById[(int)$ar['VALUE_ENUM_ID']];
            } elseif (isset($enumByValue[(string)$ar['VALUE']])) {
                $ar['XML_ID'] = $enumByValue[(string)$ar['VALUE']];
            }
        }
        unset($ar);
    }
    /* ── 2) HL-справочник (S + directory) ── */
    elseif ($propType === 'S' && ($arItem['USER_TYPE'] ?? '') === 'directory') {
        $tableName = $arItem['USER_TYPE_SETTINGS']['TABLE_NAME'] ?? '';
        if ($tableName) {
            \Bitrix\Main\Loader::includeModule('highloadblock');
            $hl = \Bitrix\Highloadblock\HighloadBlockTable::getList([
                'filter' => ['=TABLE_NAME' => $tableName],
            ])->fetch();
            if ($hl) {
                $entity    = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity($hl);
                $dataClass = $entity->getDataClass();

                $byName = [];
                $rs = $dataClass::getList([
                    'select' => ['UF_XML_ID', 'UF_NAME'],
                ]);
                while ($row = $rs->fetch()) {
                    if (!empty($row['UF_NAME'])) {
                        $byName[(string)$row['UF_NAME']] = $row['UF_XML_ID'];
                    }
                }

                foreach ($arItem['VALUES'] as &$ar) {
                    if (!empty($ar['XML_ID'])) continue;
                    if (isset($byName[(string)$ar['VALUE']])) {
                        $ar['XML_ID'] = $byName[(string)$ar['VALUE']];
                    }
                }
                unset($ar);
            }
        }
    }
}
unset($arItem);
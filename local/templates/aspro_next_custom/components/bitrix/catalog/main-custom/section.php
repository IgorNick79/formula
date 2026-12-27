<?
if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();
$this->setFrameMode(true);

use Bitrix\Main\Loader,
	Bitrix\Main\ModuleManager;

Loader::includeModule("iblock");

$this->addExternalCss(SITE_TEMPLATE_PATH . '/include/home/motion.css');
$this->addExternalJs(SITE_TEMPLATE_PATH . '/include/home/motion.js');

global $arTheme, $NextSectionID, $arRegion;
$arPageParams = $arSectionFilter = $arSection = $section = array();

// get current section ID
if($arResult["VARIABLES"]["SECTION_ID"] > 0){
	$arSectionFilter = array('GLOBAL_ACTIVE' => 'Y', "ID" => $arResult["VARIABLES"]["SECTION_ID"], "IBLOCK_ID" => $arParams["IBLOCK_ID"]);
}
elseif(strlen(trim($arResult["VARIABLES"]["SECTION_CODE"])) > 0){
	$arSectionFilter = array('GLOBAL_ACTIVE' => 'Y', "=CODE" => $arResult["VARIABLES"]["SECTION_CODE"], "IBLOCK_ID" => $arParams["IBLOCK_ID"]);
}
if($arSectionFilter){
	$arSectionFilter['ACTIVE'] = 'Y';
	if ((int)$arParams['IBLOCK_ID'] === \FormulaBuketa\GiftCertificate::CATALOG_ID) {
		$arSectionFilter['!CODE'] = \FormulaBuketa\GiftCertificate::SECTION_CODE;
	}
	$section = CNextCache::CIBlockSection_GetList(array('CACHE' => array("MULTI" =>"N", "TAG" => CNextCache::GetIBlockCacheTag($arParams["IBLOCK_ID"]))), CNext::makeSectionFilterInRegion($arSectionFilter), false, array("ID", "IBLOCK_ID", "NAME", "DESCRIPTION", "UF_SECTION_DESCR", "UF_OFFERS_TYPE", 'UF_FILTER_VIEW', $arParams["SECTION_DISPLAY_PROPERTY"], "IBLOCK_SECTION_ID", "DEPTH_LEVEL", "LEFT_MARGIN", "RIGHT_MARGIN"));
}

$typeSKU = '';

if($section){
	$arSection["ID"] = $section["ID"];
	$arSection["NAME"] = $section["NAME"];
	$arSection["IBLOCK_SECTION_ID"] = $section["IBLOCK_SECTION_ID"];
	if($section[$arParams["SECTION_DISPLAY_PROPERTY"]]){
		$arDisplayRes = CUserFieldEnum::GetList(array(), array("ID" => $section[$arParams["SECTION_DISPLAY_PROPERTY"]]));
		if($arDisplay = $arDisplayRes->GetNext()){
			$arSection["DISPLAY"] = $arDisplay["XML_ID"];
		}
	}
	if(strlen($section["DESCRIPTION"]))
		$arSection["DESCRIPTION"] = $section["DESCRIPTION"];
	if(strlen($section["UF_SECTION_DESCR"]))
		$arSection["UF_SECTION_DESCR"] = $section["UF_SECTION_DESCR"];
	$posSectionDescr = COption::GetOptionString("aspro.next", "SHOW_SECTION_DESCRIPTION", "BOTTOM", SITE_ID);

	global $arSubSectionFilter;
	$arSubSectionFilter = array(
		"SECTION_ID" => $arSection["ID"],
		"IBLOCK_ID" => $arParams['IBLOCK_ID'],
		"ACTIVE" => "Y",
		"GLOBAL_ACTIVE" => "Y",
	);
	$iSectionsCount = CNextCache::CIBlockSection_GetCount(array('CACHE' => array("TAG" => CNextCache::GetIBlockCacheTag($arParams["IBLOCK_ID"]))), CNext::makeSectionFilterInRegion($arSubSectionFilter));

	$catalog_available = $arParams['HIDE_NOT_AVAILABLE'];
	if (!isset($arParams['HIDE_NOT_AVAILABLE']))
		$catalog_available = 'N';
	if ($arParams['HIDE_NOT_AVAILABLE'] != 'Y' && $arParams['HIDE_NOT_AVAILABLE'] != 'L')
		$catalog_available = 'N';
	if($arParams['HIDE_NOT_AVAILABLE'] == 'Y')
		$catalog_available = 'Y';
	$arElementFilter = array("SECTION_ID" => $arSection["ID"], "ACTIVE" => "Y", "INCLUDE_SUBSECTIONS" => $arParams["INCLUDE_SUBSECTIONS"], "IBLOCK_ID" => $arParams["IBLOCK_ID"]);
	if($arParams["INCLUDE_SUBSECTIONS"] == "A")
	{
		$arElementFilter["INCLUDE_SUBSECTIONS"] = "Y";
		$arElementFilter["SECTION_GLOBAL_ACTIVE"] = "Y";
		$arElementFilter["SECTION_ACTIVE "] = "Y";
	}
	if($arParams['HIDE_NOT_AVAILABLE'] == 'Y')
		$arElementFilter["CATALOG_AVAILABLE"] = $catalog_available;

	$itemsCnt = CNextCache::CIBlockElement_GetList(array("CACHE" => array("TAG" => CNextCache::GetIBlockCacheTag($arParams["IBLOCK_ID"]))), CNext::makeElementFilterInRegion($arElementFilter), array());

	// set offer type & smartfilter view
	$typeTmpSKU = $viewTmpFilter = 0;
	if($section['UF_OFFERS_TYPE']){
		$typeTmpSKU = $section['UF_OFFERS_TYPE'];
	}
	if($section['UF_FILTER_VIEW']){
		$viewTmpFilter = $section['UF_FILTER_VIEW'];
	}
	if(!$typeTmpSKU || !$viewTmpFilter){
		if($section['DEPTH_LEVEL'] > 1){
			$sectionParent = CNextCache::CIBlockSection_GetList(array('CACHE' => array("MULTI" =>"N", "TAG" => CNextCache::GetIBlockCacheTag($arParams["IBLOCK_ID"]))), array('GLOBAL_ACTIVE' => 'Y', "ID" => $section["IBLOCK_SECTION_ID"], "IBLOCK_ID" => $arParams["IBLOCK_ID"]), false, array("ID", "IBLOCK_ID", "NAME", "UF_OFFERS_TYPE", 'UF_FILTER_VIEW'));
			if($sectionParent['UF_OFFERS_TYPE'] && !$typeTmpSKU){
				$typeTmpSKU = $sectionParent['UF_OFFERS_TYPE'];
			}
			if($sectionParent['UF_FILTER_VIEW'] && !$viewTmpFilter){
				$viewTmpFilter = $sectionParent['UF_FILTER_VIEW'];
			}

			if($section['DEPTH_LEVEL'] > 2){
				if(!$typeTmpSKU || !$viewTmpFilter){
					$sectionRoot = CNextCache::CIBlockSection_GetList(array('CACHE' => array("MULTI" =>"N", "TAG" => CNextCache::GetIBlockCacheTag($arParams["IBLOCK_ID"]))), array('GLOBAL_ACTIVE' => 'Y', "<=LEFT_BORDER" => $section["LEFT_MARGIN"], ">=RIGHT_BORDER" => $section["RIGHT_MARGIN"], "DEPTH_LEVEL" => 1, "IBLOCK_ID" => $arParams["IBLOCK_ID"]), false, array("ID", "IBLOCK_ID", "NAME", "UF_OFFERS_TYPE", 'UF_FILTER_VIEW'));
					if($sectionRoot['UF_OFFERS_TYPE'] && !$typeTmpSKU){
						$typeTmpSKU = $sectionRoot['UF_OFFERS_TYPE'];
					}
					if($sectionRoot['UF_FILTER_VIEW'] && !$viewTmpFilter){
						$viewTmpFilter = $sectionRoot['UF_FILTER_VIEW'];
					}
				}
			}
		}
	}
	if($typeTmpSKU){
		$rsTypes = CUserFieldEnum::GetList(array(), array("ID" => $typeTmpSKU));
		if($arType = $rsTypes->Fetch()){
			$typeSKU = $arType['XML_ID'];
			$arTheme['TYPE_SKU']['VALUE'] = $typeSKU;
		}
	}
	if($viewTmpFilter){
		$rsViews = CUserFieldEnum::GetList(array(), array('ID' => $viewTmpFilter));
		if($arView = $rsViews->Fetch()){
			$viewFilter = $arView['XML_ID'];
			$arTheme['FILTER_VIEW']['VALUE'] = strtoupper($viewFilter);
		}
	}
}
else{
	\Bitrix\Iblock\Component\Tools::process404(
		""
		,($arParams["SET_STATUS_404"] === "Y")
		,($arParams["SET_STATUS_404"] === "Y")
		,($arParams["SHOW_404"] === "Y")
		,($arParams["FILE_404"] ?: SITE_TEMPLATE_PATH . '/include/catalog-404.php')
	);
	return;
}

if($arRegion)
{
	if($arRegion['LIST_PRICES'])
	{
		if(reset($arRegion['LIST_PRICES']) != 'component')
			$arParams['PRICE_CODE'] = array_keys($arRegion['LIST_PRICES']);
	}
	if($arRegion['LIST_STORES'])
	{
		if(reset($arRegion['LIST_STORES']) != 'component')
			$arParams['STORES'] = $arRegion['LIST_STORES'];
	}
}

if($arParams['LIST_PRICES'])
{
	foreach($arParams['LIST_PRICES'] as $key => $price)
	{
		if(!$price)
			unset($arParams['LIST_PRICES'][$key]);
	}
}

if($arParams['STORES'])
{
	foreach($arParams['STORES'] as $key => $store)
	{
		if(!$store)
			unset($arParams['STORES'][$key]);
	}
}

$NextSectionID = $arSection["ID"];?>

<?
//seo
$catalogInfoIblockId = CNextCache::$arIBlocks[SITE_ID]["aspro_next_catalog"]["aspro_next_catalog_info"][0];
if($catalogInfoIblockId){
	$arSeoItems = CNextCache::CIBLockElement_GetList(array('SORT' => 'ASC', 'CACHE' => array("MULTI" => "Y", "TAG" => CNextCache::GetIBlockCacheTag($catalogInfoIblockId))), array("IBLOCK_ID" => $catalogInfoIblockId, "ACTIVE" => "Y"), false, false, array("ID", "IBLOCK_ID", "PROPERTY_FILTER_URL", "PROPERTY_LINK_REGION"));
	$arSeoItem = $arTmpRegionsLanding = array();
	if($arSeoItems)
	{
		$iLandingItemID = 0;
		$current_url =  $APPLICATION->GetCurDir();
		$url = urldecode(str_replace(' ', '+', $current_url));
		foreach($arSeoItems as $arItem)
		{
			if(!is_array($arItem['PROPERTY_LINK_REGION_VALUE']))
				$arItem['PROPERTY_LINK_REGION_VALUE'] = (array)$arItem['PROPERTY_LINK_REGION_VALUE'];

			if(!$arSeoItem)
			{
				$urldecoded = urldecode($arItem["PROPERTY_FILTER_URL_VALUE"]);
				if($urldecoded == $url || $urldecoded == $current_url)
				{
					if($arItem['PROPERTY_LINK_REGION_VALUE'])
					{
						if($arRegion && in_array($arRegion['ID'], $arItem['PROPERTY_LINK_REGION_VALUE']))
							$arSeoItem = $arItem;
					}
					else
					{
						$arSeoItem = $arItem;
					}

					if($arSeoItem)
					{
						$iLandingItemID = $arSeoItem['ID'];
						$arSeoItem = CNextCache::CIBLockElement_GetList(array('SORT' => 'ASC', 'CACHE' => array("MULTI" => "N", "TAG" => CNextCache::GetIBlockCacheTag($catalogInfoIblockId))), array("IBLOCK_ID" => $catalogInfoIblockId, "ID" => $iLandingItemID), false, false, array("ID", "IBLOCK_ID", "NAME", "PREVIEW_TEXT", "DETAIL_PICTURE", "PROPERTY_FILTER_URL", "PROPERTY_LINK_REGION", "PROPERTY_FORM_QUESTION", "PROPERTY_SECTION_SERVICES", "PROPERTY_TIZERS", "PROPERTY_SECTION", "DETAIL_TEXT", "PROPERTY_I_ELEMENT_PAGE_TITLE", "PROPERTY_I_ELEMENT_PREVIEW_PICTURE_FILE_ALT", "PROPERTY_I_ELEMENT_PREVIEW_PICTURE_FILE_TITLE", "PROPERTY_I_SKU_PAGE_TITLE", "PROPERTY_I_SKU_PREVIEW_PICTURE_FILE_ALT", "PROPERTY_I_SKU_PREVIEW_PICTURE_FILE_TITLE", "ElementValues"));

						$arIBInheritTemplates = array(
							"ELEMENT_PAGE_TITLE" => $arSeoItem["PROPERTY_I_ELEMENT_PAGE_TITLE_VALUE"],
							"ELEMENT_PREVIEW_PICTURE_FILE_ALT" => $arSeoItem["PROPERTY_I_ELEMENT_PREVIEW_PICTURE_FILE_ALT_VALUE"],
							"ELEMENT_PREVIEW_PICTURE_FILE_TITLE" => $arSeoItem["PROPERTY_I_ELEMENT_PREVIEW_PICTURE_FILE_TITLE_VALUE"],
							"SKU_PAGE_TITLE" => $arSeoItem["PROPERTY_I_SKU_PAGE_TITLE_VALUE"],
							"SKU_PREVIEW_PICTURE_FILE_ALT" => $arSeoItem["PROPERTY_I_SKU_PREVIEW_PICTURE_FILE_ALT_VALUE"],
							"SKU_PREVIEW_PICTURE_FILE_TITLE" => $arSeoItem["PROPERTY_I_SKU_PREVIEW_PICTURE_FILE_TITLE_VALUE"],
						);
					}
				}
			}

			if($arItem['PROPERTY_LINK_REGION_VALUE'])
			{
				if(!$arRegion || !in_array($arRegion['ID'], $arItem['PROPERTY_LINK_REGION_VALUE']))
					$arTmpRegionsLanding[] = $arItem['ID'];
			}
		}
	}
}

if(!$arParams["FILTER_NAME"]){
	$arParams["FILTER_NAME"] = 'arrProductsFilter';
}

if($arRegion)
{
	if($arRegion["LIST_STORES"] && $arParams["HIDE_NOT_AVAILABLE"] == "Y")
	{
		if($arParams['STORES']){
			if(CNext::checkVersionModule('18.6.200', 'iblock')){
				$arStoresFilter = array(
					'STORE_NUMBER' => $arParams['STORES'],
					'>STORE_AMOUNT' => 0,
				);
			}
			else{
				if(count($arParams['STORES']) > 1){
					$arStoresFilter = array('LOGIC' => 'OR');
					foreach($arParams['STORES'] as $storeID)
					{
						$arStoresFilter[] = array(">CATALOG_STORE_AMOUNT_".$storeID => 0);
					}
				}
				else{
					foreach($arParams['STORES'] as $storeID)
					{
						$arStoresFilter = array(">CATALOG_STORE_AMOUNT_".$storeID => 0);
					}
				}
			}

			$arTmpFilter = array('!TYPE' => '2');
			if($arStoresFilter){
				if(!CNext::checkVersionModule('18.6.200', 'iblock') && count($arStoresFilter) > 1){
					$arTmpFilter[] = $arStoresFilter;
				}
				else{
					$arTmpFilter = array_merge($arTmpFilter, $arStoresFilter);
				}

				$GLOBALS[$arParams["FILTER_NAME"]][] = array(
					'LOGIC' => 'OR',
					array('TYPE' => '2'),
					$arTmpFilter,
				);
			}
		}
	}
	$arParams["USE_REGION"] = "Y";

	$GLOBALS[$arParams['FILTER_NAME']]['IBLOCK_ID'] = $arParams['IBLOCK_ID'];
	CNext::makeElementFilterInRegion($GLOBALS[$arParams['FILTER_NAME']]);
}

/* hide compare link from module options */
if(CNext::GetFrontParametrValue('CATALOG_COMPARE') == 'N')
	$arParams["USE_COMPARE"] = 'N';
/**/
?>
<?if(!in_array("DETAIL_PAGE_URL", (array)$arParams["LIST_OFFERS_FIELD_CODE"]))
	$arParams["LIST_OFFERS_FIELD_CODE"][] = "DETAIL_PAGE_URL";?>

<?$arTransferParams = array(
	"SHOW_ABSENT" => $arParams["SHOW_ABSENT"],
	"HIDE_NOT_AVAILABLE_OFFERS" => $arParams["HIDE_NOT_AVAILABLE_OFFERS"],
	"PRICE_CODE" => $arParams["PRICE_CODE"],
	"OFFER_TREE_PROPS" => $arParams["OFFER_TREE_PROPS"],
	"OFFER_SHOW_PREVIEW_PICTURE_PROPS" => $arParams["OFFER_SHOW_PREVIEW_PICTURE_PROPS"],
	"CACHE_TIME" => $arParams["CACHE_TIME"],
	"CONVERT_CURRENCY" => $arParams["CONVERT_CURRENCY"],
	"CURRENCY_ID" => $arParams["CURRENCY_ID"],
	"OFFERS_SORT_FIELD" => $arParams["OFFERS_SORT_FIELD"],
	"OFFERS_SORT_ORDER" => $arParams["OFFERS_SORT_ORDER"],
	"OFFERS_SORT_FIELD2" => $arParams["OFFERS_SORT_FIELD2"],
	"OFFERS_SORT_ORDER2" => $arParams["OFFERS_SORT_ORDER2"],
	"LIST_OFFERS_LIMIT" => $arParams["LIST_OFFERS_LIMIT"],
	"CACHE_GROUPS" => $arParams["CACHE_GROUPS"],
	"LIST_OFFERS_PROPERTY_CODE" => $arParams["LIST_OFFERS_PROPERTY_CODE"],
	"SHOW_DISCOUNT_TIME" => $arParams["SHOW_DISCOUNT_TIME"],
	"SHOW_COUNTER_LIST" => $arParams["SHOW_COUNTER_LIST"],
	"PRICE_VAT_INCLUDE" => $arParams["PRICE_VAT_INCLUDE"],
	"USE_PRICE_COUNT" => $arParams["USE_PRICE_COUNT"],
	"SHOW_MEASURE" => $arParams["SHOW_MEASURE"],
	"SHOW_OLD_PRICE" => $arParams["SHOW_OLD_PRICE"],
	"SHOW_DISCOUNT_PERCENT" => $arParams["SHOW_DISCOUNT_PERCENT"],
	"SHOW_DISCOUNT_PERCENT_NUMBER" => $arParams["SHOW_DISCOUNT_PERCENT_NUMBER"],
	"USE_REGION" => $arParams["USE_REGION"],
	"STORES" => $arParams["STORES"],
	"DEFAULT_COUNT" => $arParams["DEFAULT_COUNT"],
	"BASKET_URL" => $arParams["BASKET_URL"],
	"OFFERS_CART_PROPERTIES" => $arParams["OFFERS_CART_PROPERTIES"],
	"PRODUCT_PROPERTIES" => $arParams["PRODUCT_PROPERTIES"],
	"PARTIAL_PRODUCT_PROPERTIES" => $arParams["PARTIAL_PRODUCT_PROPERTIES"],
	"ADD_PROPERTIES_TO_BASKET" => $arParams["ADD_PROPERTIES_TO_BASKET"],
	"SHOW_DISCOUNT_TIME_EACH_SKU" => $arParams["SHOW_DISCOUNT_TIME_EACH_SKU"],
	"SHOW_ARTICLE_SKU" => $arParams["SHOW_ARTICLE_SKU"],
	"OFFER_ADD_PICT_PROP" => $arParams["OFFER_ADD_PICT_PROP"],
	"PRODUCT_QUANTITY_VARIABLE" => $arParams["PRODUCT_QUANTITY_VARIABLE"],
	"MAIN_IBLOCK_ID" => $arParams["IBLOCK_ID"],
	"IBINHERIT_TEMPLATES" => $arSeoItem ? $arIBInheritTemplates : array(),
);?>

<?// section elements?>


<?
// ============================================================
// Баннер раздела + хлебные крошки
// ============================================================
$sectionName = !empty($arSection['NAME']) ? $arSection['NAME'] : 'Каталог';

// Добор картинок и данных раздела
$sectionPicture = '';
$sectionPreview = '';
$h1 = $sectionName;
$sectionDescription = '';

if (!empty($arSection['ID'])) {
    $rsSec = CIBlockSection::GetList(
        [],
        ['ID' => $arSection['ID'], 'IBLOCK_ID' => $arParams['IBLOCK_ID']],
        false,
        ['ID', 'NAME', 'CODE', 'DESCRIPTION', 'DETAIL_PICTURE', 'PICTURE', 'IPROPERTY_VALUES', 'UF_SECTION_DESCR']
    );
    if ($sec = $rsSec->Fetch()) {
        // H1 из SEO-свойства раздела, если задано
        if (!empty($sec['IPROPERTY_VALUES']['SECTION_PAGE_TITLE'])) {
            $h1 = $sec['IPROPERTY_VALUES']['SECTION_PAGE_TITLE'];
        } else {
            $h1 = $sec['NAME'];
        }

        if (!empty($sec['PICTURE'])) {
            $sectionPreview = CFile::GetPath($sec['PICTURE']);
        }
        $sectionPicture = !empty($sec['DETAIL_PICTURE'])
            ? CFile::GetPath($sec['DETAIL_PICTURE']) : $sectionPreview;

	    if (trim((string)$sec['DESCRIPTION']) !== '') {
	        $sectionDescription = $sec['DESCRIPTION'];
	    } elseif (trim((string)($sec['UF_SECTION_DESCR'] ?? '')) !== '') {
	        $sectionDescription = $sec['UF_SECTION_DESCR'];
	    }
    }
}

// Хлебные крошки
$breadcrumbs = [];

$curDir       = $APPLICATION->GetCurDir();
$isAllSection = !empty($arSection['ID']) && ($sec['CODE'] ?? '') === 'all'
    && strpos($curDir, SITE_DIR . 'catalog/all/') === 0;

$publicCatalogSectionIds = [];
if ($isAllSection) {
    // The detail route requires an active canonical (primary) section.
    $publicSectionFilter = [
        'IBLOCK_ID' => $arParams['IBLOCK_ID'], 'GLOBAL_ACTIVE' => 'Y',
        'CHECK_PERMISSIONS' => 'Y',
    ];
    if ((int)$arParams['IBLOCK_ID'] === \FormulaBuketa\GiftCertificate::CATALOG_ID) {
        $publicSectionFilter['!CODE'] = \FormulaBuketa\GiftCertificate::SECTION_CODE;
    }
    $publicSections = CIBlockSection::GetList(
        ['ID' => 'ASC'],
        CNext::makeSectionFilterInRegion($publicSectionFilter),
        false,
        ['ID', 'CODE']
    );
    while ($publicSection = $publicSections->Fetch()) {
        if ($publicSection['CODE'] !== '') {
            $publicCatalogSectionIds[] = (int)$publicSection['ID'];
        }
    }
    $GLOBALS['formulaAllCatalogPreFilter'] = (array)($GLOBALS[$arParams['FILTER_NAME']] ?? []);
    if ($publicCatalogSectionIds) {
        $GLOBALS['formulaAllCatalogPreFilter']['SECTION_ID'] = $publicCatalogSectionIds;
        $withoutCanonicalSection = CNextCache::CIBLockElement_GetList(
            ['CACHE' => ['MULTI' => 'Y', 'TAG' => CNextCache::GetIBlockCacheTag($arParams['IBLOCK_ID'])]],
            [
                'IBLOCK_ID' => $arParams['IBLOCK_ID'], 'CHECK_PERMISSIONS' => 'N',
                'SECTION_ID' => $publicCatalogSectionIds,
                '!IBLOCK_SECTION_ID' => $publicCatalogSectionIds,
            ],
            false,
            false,
            ['ID']
        );
        if ($withoutCanonicalSection) {
            $GLOBALS['formulaAllCatalogPreFilter']['!ID'] = array_merge(
                (array)($GLOBALS['formulaAllCatalogPreFilter']['!ID'] ?? []),
                array_map('intval', array_column($withoutCanonicalSection, 'ID'))
            );
        }
    } else {
        $GLOBALS['formulaAllCatalogPreFilter']['ID'] = -1;
    }
    // The legacy list guard must not depend on manual bindings to all.
    $itemsCnt = true;
    $seoValues = (new \Bitrix\Iblock\InheritedProperty\SectionValues(
        $arParams['IBLOCK_ID'], $arSection['ID']
    ))->getValues();
    $h1 = ($seoValues['SECTION_PAGE_TITLE'] ?? '') ?: $sectionName;
    $APPLICATION->SetTitle($h1);
    $APPLICATION->SetPageProperty('title', ($seoValues['SECTION_META_TITLE'] ?? '') ?: $sectionName);
    $APPLICATION->SetPageProperty('description', $seoValues['SECTION_META_DESCRIPTION'] ?? '');
}

if (!$isAllSection && !empty($arSection['ID'])) {
    $breadcrumbs[] = ['NAME' => 'Каталог цветов', 'URL' => SITE_DIR . 'catalog/all/'];
}

if (!empty($arSection['ID'])) {
    $chainItems = [];
    $navChain = CIBlockSection::GetNavChain(
        $arParams['IBLOCK_ID'],
        $arSection['ID'],
        ['ID', 'NAME', 'CODE']
    );
    while ($nav = $navChain->Fetch()) {
        $chainItems[] = $nav;
    }

    $url = SITE_DIR . 'catalog/';
    foreach ($chainItems as $nav) {
        if (strlen($nav['CODE'])) {
            $url .= $nav['CODE'] . '/';
        }
        // всегда с URL — последний «погасим» ниже
        $breadcrumbs[] = [
            'NAME' => $nav['NAME'],
            'URL'  => $url,
        ];
    }
}

/* ───── Фильтр в хлебных крошках ───── */
$smartFilterPath = (string)($arResult['VARIABLES']['SMART_FILTER_PATH'] ?? '');
$stockLabels = ['in-stock' => 'В наличии', 'on-order' => 'Под заказ'];
$stockSelected = [];
$propertyPath = [];
foreach (explode('/', $smartFilterPath) as $segment) {
    if (str_starts_with($segment, 'availability-is-')) {
        $stockSelected = explode('-or-', substr($segment, strlen('availability-is-')));
    } else {
        $propertyPath[] = $segment;
    }
}
if (isset($_GET['set_filter']) || isset($_GET['del_filter'])) {
    $stockSelected = [];
    foreach ($stockLabels as $code => $label) {
        if (($_GET['arrFilter_availability_' . $code] ?? '') === 'Y') $stockSelected[] = $code;
    }
}
if ($smartFilterPath !== '') {

    /* Кеш свойств ИБ: lowercase CODE → данные свойства */
    static $iblockPropsCache = null;
    if ($iblockPropsCache === null) {
        $iblockPropsCache = [];
        $rsProps = CIBlockProperty::GetList(
            ['SORT' => 'ASC'],
            ['IBLOCK_ID' => $arParams['IBLOCK_ID']]
        );
        while ($p = $rsProps->Fetch()) {
            if (!empty($p['CODE'])) {
                $iblockPropsCache[strtolower($p['CODE'])] = $p;
            }
        }
    }

    /* Резолвер: propCode + valueCode → человекочитаемое */
    if (!function_exists('resolveSmartFilterValue')) {
        function resolveSmartFilterValue(array $prop, string $valueCode): string
        {
            static $hlCache = []; // tableName → dataClass | false

            // 1) Список (L)
            if (($prop['PROPERTY_TYPE'] ?? '') === 'L') {
                $rsEnum = CIBlockPropertyEnum::GetList(
                    ['SORT' => 'ASC'],
                    ['PROPERTY_ID' => $prop['ID'], '=XML_ID' => $valueCode]
                );
                if ($enum = $rsEnum->Fetch()) {
                    return !empty($enum['VALUE']) ? $enum['VALUE'] : $valueCode;
                }
                return $valueCode;
            }

            // 2) HL-блок (S + directory)
            if (($prop['PROPERTY_TYPE'] ?? '') === 'S'
                && ($prop['USER_TYPE'] ?? '') === 'directory') {
                $tableName = $prop['USER_TYPE_SETTINGS']['TABLE_NAME'] ?? '';
                if ($tableName === '') return $valueCode;

                if (!array_key_exists($tableName, $hlCache)) {
                    \Bitrix\Main\Loader::includeModule('highloadblock');
                    $hl = \Bitrix\Highloadblock\HighloadBlockTable::getList([
                        'filter' => ['=TABLE_NAME' => $tableName],
                    ])->fetch();

                    if ($hl) {
                        $entity = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity($hl);
                        $hlCache[$tableName] = $entity->getDataClass();
                    } else {
                        $hlCache[$tableName] = false;
                    }
                }

                $dataClass = $hlCache[$tableName];
                if ($dataClass === false) return $valueCode;

                $row = $dataClass::getList([
                    'filter' => ['=UF_XML_ID' => $valueCode],
                    'select' => ['UF_XML_ID', 'UF_NAME'],
                    'limit'  => 1,
                ])->fetch();

                if ($row && !empty($row['UF_NAME'])) {
                    return (string)$row['UF_NAME'];
                }
                return $valueCode;
            }

            return $valueCode;
        }
    }

    /* Разбор SMART_FILTER_PATH */
    $parts  = array_filter(explode('/', $smartFilterPath));
    $labels = [];

    foreach ($parts as $part) {
        // prop-is-value1-or-value2  (множественные значения)
        if (preg_match('/^([^-]+)-is-(.+)$/', $part, $m)) {
		    $prop     = $iblockPropsCache[strtolower($m[1])] ?? null;
		    $values   = array_filter(array_map('trim', explode('-or-', $m[2])));
		    $resolved = [];
		    foreach ($values as $i => $v) {
		        $label = $m[1] === 'availability' ? ($stockLabels[$v] ?? '') : ($prop ? resolveSmartFilterValue($prop, $v) : $v);
		        // все значения, кроме первого — с маленькой буквы
		        if ($i > 0) {
		            $label = mb_strtolower(mb_substr($label, 0, 1)) . mb_substr($label, 1);
		        }
		        $resolved[] = $label;
		    }
		    if ($resolved) $labels[] = implode(', ', $resolved);  // ← запятая
		}
        // prop-from-X-to-Y  (диапазон)
        elseif (preg_match('/^([^-]+)-from-(.+?)-to-(.+)$/', $part, $m)) {
            $labels[] = $m[2] . '–' . $m[3];
        }
        // prop-from-X
        elseif (preg_match('/^([^-]+)-from-(.+)$/', $part, $m)) {
            $labels[] = 'от ' . $m[2];
        }
        // prop-to-Y
        elseif (preg_match('/^([^-]+)-to-(.+)$/', $part, $m)) {
            $labels[] = 'до ' . $m[2];
        }
    }

    if ($labels) {
        $breadcrumbs[] = [
            'NAME' => implode(' / ', $labels),
            'URL'  => '',
        ];
    }
}

/* Последний пункт всегда неактивен — независимо от того, фильтр это или раздел */
$lastIdx = count($breadcrumbs) - 1;
if ($lastIdx > 0) {
    $breadcrumbs[$lastIdx]['URL'] = '';
}
?>

<?// ============ Баннер раздела ============?>
<?if ($sectionPicture):?>
<section class="section-image indent-null catalog-hero">
    <div class="wrap">
        <div class="block tone">
            <picture class="im gradient topdown cover round-clip">
                <?if ($sectionPreview):?>
                    <source media="(max-width: 999px)" srcset="<?=htmlspecialchars($sectionPreview)?>">
                <?endif;?>
                <source media="(min-width: 1000px)" srcset="<?=htmlspecialchars($sectionPicture)?>">
                <img src="<?=htmlspecialchars($sectionPicture)?>"
                     alt="<?=htmlspecialchars($sectionName)?>"
                     data-skip-moving="true">
            </picture>
            <div class="text">
                <h1 class="display xl"><?=typographQuotes($isAllSection ? $h1 : $sectionName)?></h1>
            </div>
        </div>
    </div>
</section>
<?endif;?>

<?if ($isAllSection && !$sectionPicture):?>
<section class="section-head"><div class="container"><h1 class="display xl"><?=typographQuotes($h1)?></h1></div></section>
<?endif;?>
<?// ============ Хлебные крошки ============?>
<?$APPLICATION->IncludeFile(
    SITE_TEMPLATE_PATH . '/include/blocks/breadcrumbs.php',
    [
        'ITEMS'     => $breadcrumbs,
    ],
    ['MODE' => 'php', 'NAME' => 'Хлебные крошки']
);?>

<?
$totalItems = 0;

if (!$isAllSection && !empty($arSection['ID'])) {
    $countFilter = [
        'IBLOCK_ID'           => $arParams['IBLOCK_ID'],
        'ACTIVE'              => 'Y',
        'SECTION_ID'          => $arSection['ID'],
        'INCLUDE_SUBSECTIONS' => 'Y',
    ];

    // Подмешиваем фильтр смарт-фильтра, если он есть
    if (!empty($arParams['FILTER_NAME']) && !empty($GLOBALS[$arParams['FILTER_NAME']]) && is_array($GLOBALS[$arParams['FILTER_NAME']])) {
        $countFilter = array_merge($countFilter, $GLOBALS[$arParams['FILTER_NAME']]);
    }

    $rsCount = CIBlockElement::GetList(
        false,           // ← 3-й параметр: false, не []
        $countFilter,
        false,           // ← 4-й: false
        false,
        ['ID']
    );

    if (is_object($rsCount)) {
        $totalItems = (int)$rsCount->SelectedRowsCount();
    }
}
?>

<?
/* автоприменение */
if (empty($_REQUEST['set_filter']) && empty($_REQUEST['del_filter'])) {
    foreach (array_keys($_REQUEST) as $k) {
        if (strpos($k, 'arrFilter_') === 0) {
            $_REQUEST['set_filter'] = 'Y';
            $_GET['set_filter']     = 'Y';
            break;
        }
    }
}
?>
	<section class="section-catalog">
		<div class="wrap">
			<?$APPLICATION->IncludeComponent(
			    "bitrix:catalog.smart.filter",
			    "main_compact_ajax",
			    [
			        "IBLOCK_TYPE"          => $arParams["IBLOCK_TYPE"],
			        "IBLOCK_ID"            => $arParams["IBLOCK_ID"],
			        "AJAX_FILTER_FLAG"     => $isAjaxFilter,
			        "SECTION_ID"           => $isAllSection ? 0 : ($arSection["ID"] ?? ''),
                    "SHOW_ALL_WO_SECTION"  => $isAllSection ? "Y" : "N",
                    "PREFILTER_NAME"       => $isAllSection ? "formulaAllCatalogPreFilter" : "",
                    "INCLUDE_SUBSECTIONS"  => $isAllSection ? "N" : "Y",
                    "FORMULA_ALL_CATALOG"  => $isAllSection ? "Y" : "N",
                    "FORMULA_DEFAULT_ORDER" => $isAllSection ? $arParams["ELEMENT_SORT_ORDER"] : "desc",
			        "FILTER_NAME"          => $arParams["FILTER_NAME"],
			        "PRICE_CODE"           => $arParams["PRICE_CODE"],
			        "CACHE_TYPE"           => $arParams["CACHE_TYPE"],
			        "CACHE_TIME"           => $arParams["CACHE_TIME"],
			        "CACHE_GROUPS"         => $isAllSection ? "Y" : $arParams["CACHE_GROUPS"],
			        "CACHE_FILTER"         => "Y",
			        "SAVE_IN_SESSION"      => "N",
			        "XML_EXPORT"           => "Y",
			        "SECTION_TITLE"        => "NAME",
			        "SECTION_DESCRIPTION"  => "DESCRIPTION",
			        "SHOW_HINTS"           => $arParams["SHOW_HINTS"],
			        "CONVERT_CURRENCY"     => $arParams["CONVERT_CURRENCY"],
			        "CURRENCY_ID"          => $arParams["CURRENCY_ID"],
			        "DISPLAY_ELEMENT_COUNT"=> $arParams["DISPLAY_ELEMENT_COUNT"],
			        "INSTANT_RELOAD"       => "Y",
			        "VIEW_MODE"            => strtolower($arTheme["FILTER_VIEW"]["VALUE"] ?? 'compact'),
			        "SEF_MODE"             => "Y",
			        "SEF_RULE"             => $isAllSection
                        ? SITE_DIR . "catalog/all/filter/#SMART_FILTER_PATH#/apply/"
                        : "/catalog/#SECTION_CODE_PATH#/filter/#SMART_FILTER_PATH#/apply/",
			        "SMART_FILTER_PATH"    => implode('/', $propertyPath),
                    "FORMULA_STOCK" => $stockLabels,
                    "FORMULA_STOCK_SELECTED" => $stockSelected,
			        "HIDE_NOT_AVAILABLE"   => $arParams["HIDE_NOT_AVAILABLE"],
			        "SORT_BUTTONS"         => $arParams["SORT_BUTTONS"],
			        "SORT_PRICES"          => $arParams["SORT_PRICES"],
			        "AVAILABLE_SORT"       => $arAvailableSort,
			        "SORT"                 => $sort,
			        "SORT_ORDER"           => $sort_order,
			        "TOTAL_ITEMS"          => $totalItems,
			    ],
			    false,
			    ['HIDE_ICONS' => 'Y']
			);?>

			<div class="js_wrapper_items" id="catalog-products" data-params='<?=str_replace('\'', '"', CUtil::PhpToJSObject($arTransferParams, false))?>'>
				<?@include_once('page_blocks/'.$arParams["SECTION_ELEMENTS_TYPE_VIEW"].'.php');?>
			</div>
		</div>
	</section>

<?if (!empty($sectionDescription)):?>
	<section class="section-text">
	    <div class="container grid-gap">
	        <div class="block spoiler" data-spoiler>
	            <div class="editorial l" data-spoiler-content>
	                <?=$sectionDescription?>
	            </div>
	            <div class="more ui l" data-spoiler-more>
	                <a href="#" class="link-slide underline" data-spoiler-toggle>
	                    <span>Читать далее</span>
	                </a>
	            </div>
	        </div>
	    </div>
	</section>
<?endif;?>

<?CNext::checkBreadcrumbsChain($arParams, $arSection);?>
<?$APPLICATION->AddHeadScript(SITE_TEMPLATE_PATH.'/js/jquery.history.js');?>

<?if(\Bitrix\Main\Loader::includeModule("sotbit.seometa")):?>
	<?
	// unset, because the sotbit:seo.meta component may have already been included
	unset($APPLICATION->__view['sotbit_seometa_h1']);
	unset($APPLICATION->__view['sotbit_seometa_top_desc']);
	unset($APPLICATION->__view['sotbit_seometa_bottom_desc']);
	unset($APPLICATION->__view['sotbit_seometa_add_desc']);
	unset($APPLICATION->__view['sotbit_seometa_file']);
	?>
	<?$APPLICATION->IncludeComponent(
		"sotbit:seo.meta",
		".default",
		array(
			"FILTER_NAME" => $arParams["FILTER_NAME"],
			"SECTION_ID" => $arSection['ID'],
			"CACHE_TYPE" => $arParams["CACHE_TYPE"],
			"CACHE_TIME" => $arParams["CACHE_TIME"],
		)
	);?>
	<?
	if($arTheme['PRIORITY_SECTION_DESCRIPTION_SOURCE']['VALUE'] !== 'NOT'){
		$top_desc = trim($APPLICATION->GetViewContent('top_desc'));
		$bottom_desc = trim($APPLICATION->GetViewContent('bottom_desc'));
		$sotbit_top_desc = trim($APPLICATION->GetViewContent('sotbit_seometa_top_desc'));
		$sotbit_bottom_desc = trim($APPLICATION->GetViewContent('sotbit_seometa_bottom_desc'));
		$sotbit_add_desc = trim($APPLICATION->GetViewContent('sotbit_seometa_add_desc'));

		if($arTheme['PRIORITY_SECTION_DESCRIPTION_SOURCE']['VALUE'] !== 'IBLOCK'){
			if(strlen($top_desc) && strlen($sotbit_top_desc)){
				unset($APPLICATION->__view['top_desc']);
			}
			if(strlen($bottom_desc) && strlen($sotbit_bottom_desc.$sotbit_add_desc)){
				unset($APPLICATION->__view['bottom_desc']);
			}
		}
		else{
			if(strlen($top_desc) && strlen($sotbit_top_desc)){
				unset($APPLICATION->__view['sotbit_seometa_top_desc']);
			}
			if(strlen($bottom_desc) && strlen($sotbit_bottom_desc.$sotbit_add_desc)){
				unset($APPLICATION->__view['sotbit_seometa_bottom_desc'], $APPLICATION->__view['sotbit_seometa_add_desc']);
			}
		}
	}
	?>
<?endif;?>

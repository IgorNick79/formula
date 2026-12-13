<?
if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
use Bitrix\Main\Localization\Loc;

$profileId = (int)($arResult['VARIABLES']['ID'] ?? 0);
if (!$USER->IsAuthorized() || !\Bitrix\Main\Loader::includeModule('sale')
    || !CSaleOrderUserProps::GetList([], ['ID' => $profileId, 'USER_ID' => (int)$USER->GetID()])->Fetch()
) {
    LocalRedirect($arResult['PATH_TO_PROFILE']);
}

$APPLICATION->SetTitle('Адрес доставки');
// $APPLICATION->AddChainItem(Loc::getMessage("SPS_CHAIN_MAIN"), $arResult['SEF_FOLDER']);
$APPLICATION->AddChainItem(Loc::getMessage("SPS_CHAIN_PROFILE"), $arResult['PATH_TO_PROFILE']);
$APPLICATION->AddChainItem(Loc::getMessage("SPS_CHAIN_PROFILE_INFO", array("#ID#" => $arResult["VARIABLES"]["ID"])));?>

<?
$arUserPropValue = array();
$iPersonType = 0;
$rsUserPropValue = CSaleOrderUserPropsValue::GetList(
	array('ID' => 'ASC'), 
	array('USER_PROPS_ID' => $arResult["VARIABLES"]["ID"], 'IS_PHONE' => 'Y')
);
while($arUserPropValueTmp = $rsUserPropValue->fetch())
{
	$arUserPropValue[$arUserPropValueTmp['ORDER_PROPS_ID']] = $arUserPropValueTmp;
	$iPersonType = $arUserPropValueTmp['PROP_PERSON_TYPE_ID'];
}
if($arUserPropValue)
{
	$arPhoneProp = CSaleOrderProps::GetList(
		array('SORT' => 'ASC'),
		array(
				'PERSON_TYPE_ID' => $iPersonType,
				'IS_PHONE' => 'Y',
			),
		false,
		false,
		array()
	)->fetch(); // get phone prop
	if($arPhoneProp)
	{
		if($arUserPropValue[$arPhoneProp['ID']])
		{

			?>
			<script>
				$(document).ready(function()
				{
					$('input[name="ORDER_PROP_<?=(int)$arPhoneProp['ID']?>"]').inputmask('mask', {'mask': arNextOptions['THEME']['PHONE_MASK']});
				})
			</script>
		<?}
	}
}
?>

<?php include __DIR__ . '/_header.php'; ?>
<div class="personal_wrapper personal-address">
	<?$APPLICATION->IncludeComponent(
		"bitrix:sale.personal.profile.detail",
		"",
		array(
			"PATH_TO_LIST" => $arResult["PATH_TO_PROFILE"],
			"PATH_TO_DETAIL" => $arResult["PATH_TO_PROFILE_DETAIL"],
			"SET_TITLE" =>$arParams["SET_TITLE"],
			"USE_AJAX_LOCATIONS" => $arParams['USE_AJAX_LOCATIONS_PROFILE'],
			"ID" => $arResult["VARIABLES"]["ID"],
		),
		$component
	);
	?>
</div>
<?php include __DIR__ . '/_footer.php'; ?>

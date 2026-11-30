<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
use Bitrix\Main\Localization\Loc;

$APPLICATION->SetTitle("Мои адреса");
$APPLICATION->AddChainItem(Loc::getMessage("SPS_CHAIN_PROFILE"));

include(__DIR__.'/_header.php');
?>
<?$APPLICATION->IncludeComponent(
	"bitrix:sale.personal.profile.list",
	"account",
	array(
		"PATH_TO_DETAIL" => $arResult['PATH_TO_PROFILE_DETAIL'],
		"PATH_TO_DELETE" => $arResult['PATH_TO_PROFILE_DELETE'],
		"PER_PAGE" => $arParams["PER_PAGE"],
		"SET_TITLE" =>$arParams["SET_TITLE"],
	),
	$component
);?>
<?include(__DIR__.'/_footer.php');?>

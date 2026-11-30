<?

	if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();

	$this->setFrameMode( true ); 

?>





<? if($arResult["SECTIONS"]): ?>

	<div class="newSections">

		<? 

			foreach($arResult["SECTIONS"] as $arItems):

				$this->AddEditAction($arItems['ID'], $arItems['EDIT_LINK'], CIBlock::GetArrayByID($arItems["IBLOCK_ID"], "SECTION_EDIT"));

				$this->AddDeleteAction($arItems['ID'], $arItems['DELETE_LINK'], CIBlock::GetArrayByID($arItems["IBLOCK_ID"], "SECTION_DELETE"), array("CONFIRM" => GetMessage('CT_BNL_SECTION_DELETE_CONFIRM')));



				$detailImage = CFile::GetPath($arItems['DETAIL_PICTURE']);

		?>

			<div class="sectionCard">

				<a href="<?=$arItems["SECTION_PAGE_URL"]?>" title="купить <?=$arItems['NAME'];?> в СПБ" >

					<img src="<?=$detailImage?>" alt="<?=$arItems['NAME'];?>" class="sectionBackground">

					<div class="sectionCardInner">

						<span class="cardName">

							<?=$arItems['NAME'];?>

						</span>

					</div>

				</a>

			</div>

		<? endforeach; ?>

	</div>

<? endif; ?>
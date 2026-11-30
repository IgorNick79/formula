<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<? $this->setFrameMode( true ); ?>
<style>
.swiper-slide {
	left:-3%; width: 30%;
		/* left:-7%; width: 32%; */
}
</style>
<div class="tizers_block">
	<div class="row">
		<?foreach($arResult["ITEMS"] as $arItem){
			$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT"));
			$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => GetMessage('CT_BNL_ELEMENT_DELETE_CONFIRM')));
			$name=strip_tags($arItem["~NAME"], "<br><br/>");
			?>

		<?if (!$arItem["PROPERTIES"]["SHOW_ON_INDEX_PAGE"]["VALUE"]){
				continue;
			} ?>

			<div class="col-md-3 col-sm-6 col-xs-6">
				<div id="<?=$this->GetEditAreaId($arItem['ID']);?>" class="item">
					<?if($arItem["PREVIEW_PICTURE"]["SRC"]){?>
						<div class="img">
							<?if($arItem["PROPERTIES"]["LINK"]["VALUE"]):?>
								<a class="name" href="<?=$arItem["PROPERTIES"]["LINK"]["VALUE"]?>">
							<?endif;?>
							<img src="<?=$arItem["PREVIEW_PICTURE"]["SRC"]?>" alt="<?=$name;?>" title="<?=$name;?>"/>
							<?if($arItem["PROPERTIES"]["LINK"]["VALUE"]):?>
								</a>
							<?endif;?>
						</div>
					<?}?>
					<div class="title">
						<?if($arItem["PROPERTIES"]["LINK"]["VALUE"]):?>
							<a class="name" href="<?=$arItem["PROPERTIES"]["LINK"]["VALUE"]?>">
						<?endif;?>
							<?=$name;?>
						<?if($arItem["PROPERTIES"]["LINK"]["VALUE"]):?>
							</a>
						<?endif;?>
					</div>
				</div>
			</div>
		<?}?>
	</div>
</div>

<!-- Swiper -->
<div class="swiper-container swiper-text swiper-container-horizontal">
		<?foreach($arResult["ITEMS"] as $arItem){
			$name=strip_tags($arItem["~NAME"], "<br><br/>");
			?>
			<div class="title" id="txt_<?=$arItem['ID'];?>" >
				<span class="bold"><?=$arItem["PROPERTIES"]["NAME_MOBILE"]["VALUE"]["TEXT"];?></span>
			</div>
		<?}?>
</div>
<div class="swiper-container swiper-container-horizontal">
	<div class="swiper-wrapper">
				<?$first = TRUE;?>
				<?foreach($arResult["ITEMS"] as $arItem){
					$name=strip_tags($arItem["~NAME"], "<br><br/>");
					$WhiteFile = CFile::GetPath($arItem["PROPERTIES"]["WHITE_IMG"]["VALUE"]); 
					?>
					<div class="swiper-slide">
						<label for="<?=$arItem['ID'];?>">
							<?if ($first == TRUE) {?>
							<input type="radio" name="check" id="<?=$arItem['ID'];?>" checked="" >
							<? $first = FALSE;?>
							<?}else{?>
							<input type="radio" name="check" id="<?=$arItem['ID'];?>" >
							<?}?>
								<div class="img" id="<?=$arItem['ID'];?>" onclick="swDisplayText(this.id)">
									<div class=""></div>
									<div class="swip-pre-img" style="background-image: url(<?=$arItem["PREVIEW_PICTURE"]["SRC"]?>)"></div>
									<div class="swip-wht-img" style="background-image: url(<?=$WhiteFile?>)"></div>
								</div>
						</label>
					</div>
				<?}?>
	</div>
</div>
<!-- Initialize Swiper -->

<script>
		function swDisplayText(el) {
		$('.swiper-container .title').hide();
		$('#txt_' + el).show();
	}

	var swiper = new Swiper('.swiper-container', {
		slidesPerView: 'auto',
		spaceBetween: 0,
		loop: false,
		pagination: {
			el: '.swiper-pagination',
			clickable: true,
		},
	});

</script>
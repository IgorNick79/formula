<div class="maxwidth-theme">
	<div class="slider-sale">
		<?foreach($arResult["ITEMS"] as $arItem) {?>
		<div class="slider-sale__item">
			<div class="slider-sale__left col-sm-6">
				<div class="slider-sale__content">
					<div class="slider-sale__title"><?=$arItem["NAME"]?></div>
					<? if ($arItem["PREVIEW_TEXT"]) {?>
						<div class="slider-sale__text"><?=$arItem["PREVIEW_TEXT"]?></div>
					<? } ?>
					<? if ($arItem["SALE_URL"]) {?>
					<a class="btn slider-sale__btn" href="<?=$arItem["SALE_URL"]?>">Подробнее об условиях</a>
					<? } ?>
				</div>
			</div>
			<div class="slider-sale__right col-sm-6" style="background-image:url(<?=$arItem["PICTURE"]?>);"></div>
		</div>
		<? } ?>
	</div>
</div>
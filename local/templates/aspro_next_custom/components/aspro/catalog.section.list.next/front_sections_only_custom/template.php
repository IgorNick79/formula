<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?$this->setFrameMode(true);?>
<?$bCompactViewMobile = $arParams['COMPACT_VIEW_MOBILE'] === 'Y';?>

<?if($arResult['SECTIONS']):?>
    <?/*if (strlen($arParams['ALL_URL']) > 0):?>
        <a class="all-link-custom" href="<?=$arParams['ALL_LINK']?>">Смотреть всё</a>
    <?endif*/?>

	<div class="sections_wrapper <?=($bCompactViewMobile ? 'compact-view-mobile' : '')?>">
		<?if($arParams["TITLE_BLOCK"] || $arParams["TITLE_BLOCK_ALL"]):?>
			<div class="top_block">
				<div class="title_block"><?=$arParams["TITLE_BLOCK"];?></div>
				<a href="<?=SITE_DIR.$arParams["ALL_URL"];?>"><?=$arParams["TITLE_BLOCK_ALL"] ;?></a>
			</div>
		<?endif;?>
		<div class="list items">
			<div class="row margin0 flexbox">
				<?foreach($arResult['SECTIONS'] as $arSection):
					$this->AddEditAction($arSection['ID'], $arSection['EDIT_LINK'], CIBlock::GetArrayByID($arSection["IBLOCK_ID"], "ELEMENT_EDIT"));
					$this->AddDeleteAction($arSection['ID'], $arSection['DELETE_LINK'], CIBlock::GetArrayByID($arSection["IBLOCK_ID"], "ELEMENT_DELETE"), array("CONFIRM" => GetMessage('CT_BNL_ELEMENT_DELETE_CONFIRM')));?>
					<?if($arParams['USE_FILTER_SECTION'] == 'Y' && $arParams['BRAND_NAME'])
					{
						$arSection["SECTION_PAGE_URL"] .= "filter/brand-is-".$arParams['BRAND_CODE']."/apply/";
					}?>
					<div class="col-sm-6 col-md-6 col-xs-<?=($bCompactViewMobile ? 12 : 6)?>">
						<div style="padding: 5px;" id="<?=$this->GetEditAreaId($arSection['ID']);?>"> <?// class="item" ?>

								<?if($arSection["DETAIL_PICTURE"]):?>
									<?$img = CFile::GetPath($arSection["DETAIL_PICTURE"]); ?>
									<a href="<?=$arSection["SECTION_PAGE_URL"]?>" class="thumb" title="купить <?=$arSection["NAME"]?> в СПБ"><div class="cat_bak_ig" style="background: url('<?=$img?>') no-repeat center center; background-size: cover;"></div>
								<?elseif($arSection["~DETAIL_PICTURE"]):?>
									<?$img = CFile::GetPath($arSection["~DETAIL_PICTURE"]); ?>
									<a href="<?=$arSection["SECTION_PAGE_URL"]?>" class="thumb" title="купить <?=$arSection["NAME"]?> в СПБ"><div class="cat_bak_ig" style="background: url('<?=$img?>') no-repeat center center; background-size: cover;"></div>
								<?else:?>
									<a href="<?=$arSection["SECTION_PAGE_URL"]?>" class="thumb" title="купить <?=$arSection["NAME"]?> в СПБ"><img src="<?=SITE_TEMPLATE_PATH?>/images/no_photo_medium.png" alt="<?=$arSection["NAME"]?>" title="<?=$arSection["NAME"]?>" height="90" />
								<?endif;?>

										<?
											$arFilter = Array('IBLOCK_ID'=>18,'ID'=>$arSection["ID"], 'GLOBAL_ACTIVE'=>'Y');
											$db_list = CIBlockSection::GetList(Array("timestamp_x"=>"DESC"), $arFilter, false, Array("UF_TEXT_FRAME", "UF_CATALOG_PRICE"));
											  if($uf_value = $db_list->GetNext()):
												 $text_frame = $uf_value["UF_TEXT_FRAME"];
												 $catalog_price = $uf_value["UF_CATALOG_PRICE"];
											  endif;
										?>
		
										<div class="pos_cat ">
											<ul class="cat_ups">
												<?if ($text_frame){ ?>
													<li style="width: 115px;font-weight: 400;color: #ffffff  !important"><?=$text_frame?></li>
												<?}?>
												<?if ($catalog_price){ ?>
													<li class="twoz" style="font-size: 18px;color: #000000  !important;background: #ffffff  !important;border-color: #ffffff !important;"><?=$catalog_price?></li>
												<?}?>
											</ul>
											<div class="pos_cat_text ">
												<?=$arSection['NAME'];?>
											</div>
										</div>
									</a>

						</div>
					</div>
				<?endforeach;?>
			</div>
		</div>
	</div>
<?endif;?>

<?if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();?>
<?$this->setFrameMode(true);?>
<?
global $arTheme;
$iVisibleItemsMenu = ($arTheme['MAX_VISIBLE_ITEMS_MENU']['VALUE'] ? $arTheme['MAX_VISIBLE_ITEMS_MENU']['VALUE'] : 10);
?>
<?if($arResult):?>
	<?foreach($arResult as $arItem):?>
		<?if($arItem["CHILD"]):?>
			<div class="header-custom__item has-submenu">
			  <a href="<?=$arItem["LINK"]?>" tabindex="0"><?if($arItem["TEXT"]=='Каталог'):?><svg class="header-custom__itemIcon" width="16" height="16" viewBox="0 0 16 16" fill="none"
              xmlns="http://www.w3.org/2000/svg">
              <rect y="2" width="16" height="1.14286" rx="0.571429" />
              <rect y="8" width="16" height="1" rx="0.5" />
              <rect y="14" width="16" height="1" rx="0.5" />
            </svg><?endif;?><?=$arItem["TEXT"]?></a>
			  <div class="submenu">
				<?foreach($arItem["CHILD"] as $arSubItem):?>
					<div class="subitem"><a href="<?=$arSubItem["LINK"]?>"><?=$arSubItem["TEXT"]?></a></div>
				<?endforeach;?>
			  </div>
			</div>
		<?else:?>
			<div class="header-custom__item"><a href="<?=$arItem["LINK"]?>"><?=$arItem["TEXT"]?></a></div>
		<?endif;?>
	<?endforeach;?>
<?endif;?>
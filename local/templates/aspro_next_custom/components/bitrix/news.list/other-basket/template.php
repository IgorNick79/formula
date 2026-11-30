<?
    if(!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
    $this->setFrameMode(true);

    if($arResult['BASKET_OTHER']):
?>

<div class="pp-bordered">
    <h1 class="pp-pagetitle">
        Вместе с этим покупают
    </h1>

    <div class="pp-slider">
        <? 
            foreach($arResult['BASKET_OTHER'] as $arItem): 
            $previewPicture = CFile::GetPath($arItem['PREVIEW_PICTURE']);
        ?>

        <div class="pp-slide">
            <div class="pp-image">
                <a href="<?=$arItem['DETAIL_PAGE_URL']?>">
                    <img src="<?=$previewPicture?>" alt="">
                </a>
            </div>
            <div class="pp-item-info">
                <div class="pp-item-title">
                    <a href="<?=$arItem['DETAIL_PAGE_URL']?>">
                        <span><?=$arItem['NAME']?></span>
                    </a>
                </div>
                <div class="pp-item-price">
                    <?=$arItem["PROPERTIES"]["MINIMUM_PRICE"]["~VALUE"]?> руб.
                </div>
            </div>
        </div>

        <? endforeach; ?>
    </div>
</div>

<? endif; ?>
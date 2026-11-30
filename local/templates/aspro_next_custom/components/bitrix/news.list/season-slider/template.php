<?

    if(!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

    $this->setFrameMode(true);



    if($arResult['SEASON_ITEMS']):

?>



<div class="pagetitle sliderTitle">

    Онлайн витрина

    <?if (strlen($arParams['ALL_LINK']) > 0):?>

        <a href="<?=$arParams['ALL_LINK']?>">Смотреть всё</a>

    <?endif?>

</div>



<div class="sp-slider swipeignore">

    <? 

        foreach($arResult['SEASON_ITEMS'] as $arItem): 

        $previewPicture = CFile::GetPath($arItem['PREVIEW_PICTURE']);

    ?>



    <div class="sp-slide">

        <div class="sp-image">

            <a href="<?=$arItem['DETAIL_PAGE_URL']?>" title="купить <?=$arItem['NAME']?> в СПБ">

                <img src="<?=$previewPicture?>" alt="<?=$arItem['NAME']?>">

            </a>

        </div>

        <div class="sp-item-info">

            <div class="sp-item-title">

                <a href="<?=$arItem['DETAIL_PAGE_URL']?>" title="купить <?=$arItem['NAME']?> в СПБ">

                    <span><?=$arItem['NAME']?></span>

                </a>

            </div>

            <div class="sp-item-price">

                <?=$arItem["PROPERTIES"]["MINIMUM_PRICE"]["~VALUE"]?> руб.

            </div>

        </div>

    </div>



    <? endforeach; ?>

</div>



<? endif; ?>
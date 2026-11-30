<?

    if(!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

    $this->setFrameMode(true);



    if($arResult['POPULAR_ITEMS']):

?>



<div class="pagetitle sliderTitle">

    Популярное

    <?if (strlen($arParams['ALL_LINK']) > 0):?>

        <a href="<?=$arParams['ALL_LINK']?>">Смотреть всё</a>

    <?endif?>

</div>



<div class="pp-slider swipeignore">

    <? 

        foreach($arResult['POPULAR_ITEMS'] as $arItem): 

        $previewPicture = CFile::GetPath($arItem['PREVIEW_PICTURE']);

    ?>



    <div class="pp-slide">

        <div class="pp-image">

            <a href="<?=$arItem['DETAIL_PAGE_URL']?>" title="купить <?=$arItem['NAME']?> в СПБ">

                <img src="<?=$previewPicture?>" alt="<?=$arItem['NAME']?>">

            </a>

        </div>

        <div class="pp-item-info">

            <div class="pp-item-title">

                <a href="<?=$arItem['DETAIL_PAGE_URL']?>" title="купить <?=$arItem['NAME']?> в СПБ">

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



<? endif; ?>
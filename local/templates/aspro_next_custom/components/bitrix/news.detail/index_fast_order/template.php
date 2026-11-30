<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();
$this->setFrameMode(true);
?>

<div class="maxwidth-theme">
    <div class="unique-bouquet">
        <div class="unique-bouquet--left">
            <div class="unique-bouquet__title">
                <?=$arResult['PROPERTIES']['TITLE']['~VALUE']['TEXT']?>
            </div>
            <div class="unique-bouquet__text"><?=$arResult['PROPERTIES']['TEXT']['VALUE']['TEXT']?></div>
        </div>
        <div class="unique-bouquet--right" style="background-image:url(<?=$arResult['PREVIEW_PICTURE']['SRC']?>);">
            <button class="btn unique-bouquet__btn unique-bouquet__btn-modal-open"><?=$arResult['PROPERTIES']['BTN_TEXT']['VALUE']?></button>
        </div>
    </div>
</div>
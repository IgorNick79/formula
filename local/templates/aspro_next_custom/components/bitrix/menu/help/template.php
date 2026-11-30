<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();?>
<?if (empty($arResult)) return;?>

<ul class="block-sticky heading s">
    <?foreach ($arResult as $item):?>
        <li<?if (!empty($item['SELECTED'])):?> class="active"<?endif?>>
            <?if (!empty($item['SELECTED'])):?>
                <span><?=htmlspecialcharsbx($item['TEXT'])?></span>
            <?else:?>
                <a href="<?=htmlspecialcharsbx($item['LINK'])?>"><?=htmlspecialcharsbx($item['TEXT'])?></a>
            <?endif?>
        </li>
    <?endforeach?>
</ul>
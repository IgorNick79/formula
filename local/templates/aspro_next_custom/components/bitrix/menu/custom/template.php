<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>
<?
/* Пункты, которые открывают мега-меню: ссылка => id блока */
$megaMap = [
    '/catalog/all/'    => 'menu-catalog',
    '/catalog/' => 'menu-collection',
];
?>
<nav class="menu flex center flex-grow ui">
    <ul>
    <?foreach($arResult as $item):
        $link   = (string)($item['LINK'] ?? '');
        $name   = (string)($item['TEXT'] ?? '');
        $megaId = $megaMap[$link] ?? '';
        if ($link === '' || $name === '') continue;
    ?>
        <li<?if ($megaId !== ''):?> data-menu="<?=htmlspecialcharsbx($megaId)?>" aria-expanded="false" aria-controls="<?=htmlspecialcharsbx($megaId)?>"<?endif?>>
            <a href="<?=htmlspecialcharsbx($link)?>" class="link-slide"><span><?=htmlspecialcharsbx($name)?></span></a>
        </li>
    <?endforeach?>
    </ul>
</nav>
<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$breadcrumbs = $arParams["ITEMS"] ?? [];
if (empty($breadcrumbs)) return;

array_unshift($breadcrumbs, [
    'NAME'   => 'Формула Букета',
    'URL'    => SITE_DIR,
]);
?>

<section class="section-breadcrumbs indent-null desktop-only">
    <div class="wrap">
        <ul>
        <?foreach ($breadcrumbs as $bc):?>
            <li>
                <?if (!empty($bc['URL'])):?>
                    <a href="<?=htmlspecialchars($bc['URL'])?>"><?=$bc['NAME']?></a>
                <?else:?>
                    <span><?=$bc['NAME']?></span>
                <?endif;?>
            </li>
        <?endforeach;?>
        </ul>
    </div>
</section>
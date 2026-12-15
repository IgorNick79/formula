<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();?>
<?
$this->setFrameMode(true);

/* ─── Коллекции ─── */
$groups = array_values(array_filter(
    collections()['COLLECTIONS_PAGE'] ?? [],
    static fn($g) => !empty($g['items'])
));

$h1 = 'Каталог цветов'; // ← поменяйте на 'Коллекции', если нужно
?>

<section class="section-head indent-s">
    <div class="wrap">
        <div class="block display page">
            <h1>Коллекции</h1>
        </div>
    </div>
</section>

<?if ($groups):?>

    <section class="section-anchor">
        <div class="container">
            <div class="block flex">
                <ul class="flex flex-grow ui l">
                    <?$first = true;?>
                    <?foreach ($groups as $g):?>
                        <li data-target="#<?=htmlspecialcharsbx($g['anchor'])?>"<?=($first ? ' class="active"' : '')?>>
                            <?=htmlspecialcharsbx($g['label'])?>
                        </li>
                        <?$first = false;?>
                    <?endforeach;?>
                </ul>
                <div class="viewtype flex">
                    <div class="item" data-view="grid">
                        <svg class="icon"><use href="#view-grid"></use></svg>
                    </div>
                    <div class="item active" data-view="default">
                        <svg class="icon"><use href="#view-default"></use></svg>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?foreach ($groups as $g):
        $first    = $g['items'][0];
        $rest     = array_slice($g['items'], 1);
        $firstBig = $first['BIG_PICTURE'] ?: $first['PICTURE'];
    ?>
        <section class="section-collection" id="<?=htmlspecialcharsbx($g['anchor'])?>">
            <div class="container">
                <div class="head-title heading l"><?=htmlspecialcharsbx($g['label'])?></div>
                <div class="items">

                    <div class="collection item round-clip">
                        <div class="im cover tone">
                            <a href="<?=htmlspecialcharsbx($first['URL'])?>">
                                <img src="<?=htmlspecialcharsbx($firstBig)?>"
                                     alt="<?=htmlspecialcharsbx($first['NAME'])?>">
                            </a>
                        </div>
                        <div class="flex-column">
                            <div class="display l"><?=htmlspecialcharsbx($first['NAME'])?></div>
                            <?if (!empty($first['ANONS'])):?>
                                <div class="body m"><?=htmlspecialcharsbx($first['ANONS'])?></div>
                            <?endif?>
                        </div>
                    </div>

                    <div class="grid per2">
                        <div class="item round-clip grid-only">
                            <div class="im cover tone">
                                <a href="<?=htmlspecialcharsbx($first['URL'])?>">
                                    <img src="<?=htmlspecialcharsbx($first['PICTURE'])?>"
                                         alt="<?=htmlspecialcharsbx($first['NAME'])?>">
                                </a>
                            </div>
                            <div class="flex-column">
                                <div class="display l"><?=htmlspecialcharsbx($first['NAME'])?></div>
                                <?if (!empty($first['ANONS'])):?>
                                    <div class="body m"><?=htmlspecialcharsbx($first['ANONS'])?></div>
                                <?endif?>
                            </div>
                        </div>
                        <?foreach ($rest as $item):?>
                            <div class="item ar round-clip">
                                <div class="im cover tone">
                                    <a href="<?=htmlspecialcharsbx($item['URL'])?>">
                                        <img src="<?=htmlspecialcharsbx($item['PICTURE'])?>"
                                             alt="<?=htmlspecialcharsbx($item['NAME'])?>">
                                    </a>
                                </div>
                                <div class="flex-column">
                                    <div class="display l"><?=htmlspecialcharsbx($item['NAME'])?></div>
                                    <?if (!empty($item['ANONS'])):?>
                                        <div class="body m"><?=htmlspecialcharsbx($item['ANONS'])?></div>
                                    <?endif?>
                                </div>
                            </div>
                        <?endforeach?>
                    </div>
                </div>
            </div>
        </section>
    <?endforeach?>

<?else:?>

    <section class="section-catalog">
        <div class="wrap">
            <p class="body m">Коллекции пока не добавлены.</p>
        </div>
    </section>

<?endif?>

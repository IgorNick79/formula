<?
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

/**
 * Ожидает на входе:
 *   $ITEMS    — массив разделов из getIndexSections()
 *   $BLOCK    — (опц.) номер блока, для CSS-класса
 *   $SINGLE   — (опц.) true, чтобы принудительно добавить класс single
 */
$items = isset($ITEMS) && is_array($ITEMS) ? $ITEMS : [];
if (!$items) return;

$blockClass = !empty($BLOCK) ? ' block-' . (int)$BLOCK : '';
$singleClass = (count($items) === 1 || !empty($SINGLE)) ? ' single' : '';
?>

    <section class="section-collection">
        <div class="container grid per2<?=$blockClass?><?=$singleClass?>">
            <?foreach ($items as $item):?>
            <div class="item ar round-clip">
                <div class="im cover"><a href="<?=htmlspecialchars($item['URL'])?>"><img src="<?=htmlspecialchars($item['PICTURE'])?>" alt="<?=htmlspecialchars($item['NAME'])?>" data-skip-moving="true"></a></div>
                <div class="flex-column">
                    <div class="display l"><?=htmlspecialchars($item['NAME'])?></div>
                    <?if (!empty($item['ANONS'])):?>
                        <div class="body s"><?=htmlspecialchars($item['ANONS'])?></div>
                    <?endif;?>
                </div>
            </div>
            <?endforeach;?>
        </div>
        <?if ($BLOCK === 3):?>
        <div class="all-collections">
            <a href="/catalog/" class="link-slide underline"><span>Посмотреть все коллекции</span></a>
        </div>
        <?endif?>
    </section>
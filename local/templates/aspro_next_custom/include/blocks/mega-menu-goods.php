<?if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();?>
<?
if (!function_exists('megaMenuGoods')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/mega-menu-data.php';
}

$goods    = megaMenuGoods(3);
$items    = $goods['ITEMS'];
$sections = $goods['SECTIONS'];

if (!$items) return;

$formatPrice = static function ($v): string {
    if ($v === null || $v === '' || (float)$v == 0) return '';
    return number_format((float)$v, 0, '.', ' ') . ' ₽';
};
?>
<div class="column-goods slider dots dots-white white">
    <div class="items">
        <?foreach ($items as $item):
            $label = $sections[$item['SECTION_ID']]['NAME'] ?? '';
        ?>
            <div class="item ar">
                <a href="<?=htmlspecialchars($item['URL'])?>" class="im fill cover">
                    <img src="<?=htmlspecialchars($item['IMG_FRONT'])?>" alt="<?=htmlspecialchars($item['NAME'])?>">
                </a>
                <div class="flex-column">
                    <div class="display m">
                        <a href="<?=htmlspecialchars($item['URL'])?>"><?=typographQuotes($item['NAME'])?></a>
                    </div>
                    <?if ($label):?>
                        <div class="label"><?=htmlspecialchars($label)?></div>
                    <?endif;?>
                    <?if ($item['PRICE']):?>
                        <div class="data price-s"><?=$formatPrice($item['PRICE'])?></div>
                    <?endif;?>
                </div>
            </div>
        <?endforeach;?>
    </div>
    <?if (count($items) > 1):?>
        <?foreach (['prev' => 'Предыдущий слайд', 'next' => 'Следующий слайд'] as $side => $label):?>
            <button type="button" class="hotarea <?=$side?>" aria-label="<?=$label?>">
                <span class="arr <?=$side?>">
                    <svg aria-hidden="true" viewBox="0 0 64 64" fill="none">
                        <path d="M42.75 8.5L18.75 32.5L42.75 56.5" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
            </button>
        <?endforeach?>
    <?endif?>
</div>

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
    <div class="arrows">
        <button type="button" class="arr flex center prev" aria-label="Предыдущий слайд">
            <svg class="icon" aria-hidden="true"><use href="#icon-arr"></use></svg>
        </button>
        <button type="button" class="arr flex center next" aria-label="Следующий слайд">
            <svg class="icon" aria-hidden="true"><use href="#icon-arr"></use></svg>
        </button>
    </div>
</div>
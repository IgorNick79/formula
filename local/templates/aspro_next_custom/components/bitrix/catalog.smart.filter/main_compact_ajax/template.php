<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
$this->setFrameMode(true);
use \Bitrix\Main\Localization\Loc;

if(!$arResult["ITEMS"]) return;

\Bitrix\Main\Page\Asset::getInstance()->addCss(
    SITE_TEMPLATE_PATH . '/css/ion.rangeSlider.min.css'
);
\Bitrix\Main\Page\Asset::getInstance()->addJs(
    SITE_TEMPLATE_PATH . '/js/ion.rangeSlider.min.js'
);

$hitItem = null;
$visibleItems = [];
foreach ($arResult["ITEMS"] as $key => $arItem) {
    if (isset($arItem["PRICE"]) && $arItem["PRICE"]) {
	    $priceItem = $arItem;
	    continue;
	}
    if (isset($arItem["ASPRO_FILTER_SORT"])) continue;

    if ($arItem["CODE"] === 'HIT') { $hitItem = $arItem; continue; }

    if ($arItem["DISPLAY_TYPE"] == "A"
        && ($arItem["VALUES"]["MAX"]["VALUE"] - $arItem["VALUES"]["MIN"]["VALUE"] <= 0)) continue;

    $visibleItems[$key] = $arItem;
}

$priceBeforeCode = 'COLOR_REF2';

/* Рендер блока цены — вызывается из цикла */
if (!function_exists('renderPriceFilterBlock')) {
    function renderPriceFilterBlock(array $priceItem): void
    {
        if (empty($priceItem)) return;

	    $minHtml = (string)($priceItem['VALUES']['MIN']['HTML_VALUE'] ?? '');
	    $maxHtml = (string)($priceItem['VALUES']['MAX']['HTML_VALUE'] ?? '');
	    $priceMin = (float)($priceItem['VALUES']['MIN']['VALUE'] ?? 0);
	    $priceMax = (float)($priceItem['VALUES']['MAX']['VALUE'] ?? 0);

	    if (floatval($minHtml) === $priceMin) $minHtml = '';
	    if (floatval($maxHtml) === $priceMax) $maxHtml = '';
	    
	    $priceChange = ($minHtml !== '' || $maxHtml !== '');

	    $fmt = static function (float $n): string {
	        return number_format($n, 0, '.', ' ') . ' ₽';
	    };

	    $buttonLabel = 'Применить';
	    $circLabel = '';
	    if ($priceChange) {
	    	if ($maxHtml !== '') {
	    		$circLabel = '< ' . $fmt((float)$maxHtml);
	    	} elseif ($minHtml !== '') {
	            $circLabel = '> ' . $fmt((float)$minHtml);
	        }
	        if ($minHtml !== '' && $maxHtml !== '') {
	            $buttonLabel = 'от ' . $fmt((float)$minHtml) . ' до ' . $fmt((float)$maxHtml);
	        } elseif ($minHtml !== '') {
	            $buttonLabel = 'от ' . $fmt((float)$minHtml);
	        } elseif ($maxHtml !== '') {
	            $buttonLabel = 'до ' . $fmt((float)$maxHtml);
	        }
	    }
        ?>
        <div class="item select filter-price" data-price-select data-prop-code="price">
        	<div class="select-trigger flex">
	            <div class="title">Стоимость</div>
	            <div class="circ-wrap flex center label strong<?=$priceChange ? ' active':''?>">
	            	<span class="circ"><?= $circLabel?></span>
	            </div>
	            <svg class="icon s"><use href="#arr-down"></use></svg>
	        </div>
            <div class="select-lay">
            	<div class="price-control">Выберите диапазон</div>
                <div class="price-range-wrap">
                    <input type="text" class="price-range-input" />
                    <input type="hidden" class="min-price"
                           name="<?=htmlspecialcharsbx($priceItem['VALUES']['MIN']['CONTROL_NAME'])?>"
                           id="<?=htmlspecialcharsbx($priceItem['VALUES']['MIN']['CONTROL_ID'])?>"
                           value="<?=htmlspecialcharsbx($priceItem['VALUES']['MIN']['HTML_VALUE'])?>">
                    <input type="hidden" class="max-price"
                           name="<?=htmlspecialcharsbx($priceItem['VALUES']['MAX']['CONTROL_NAME'])?>"
                           id="<?=htmlspecialcharsbx($priceItem['VALUES']['MAX']['CONTROL_ID'])?>"
                           value="<?=htmlspecialcharsbx($priceItem['VALUES']['MAX']['HTML_VALUE'])?>">
                </div>
                <div class="buttons flex-column">
                    <button type="button" class="button long beige sm" data-price-apply><?=$buttonLabel?></button>
                    <span class="link-slide dashed pointer reset" data-price-reset><span>Сбросить</span></span>
                </div>
            </div>
        </div>
        <?
    }
}

/* Сортировка */
$currentSort  = strtoupper($_GET['sort']  ?? 'SHOWS');
$currentOrder = strtolower($_GET['order'] ?? 'desc');
$sortOptions  = [
    'SHOWS' => ['order' => 'desc', 'label' => 'популярности'],
    'NAME'  => ['order' => 'asc',  'label' => 'алфавиту'],
    'PRICE' => ['order' => 'asc',  'label' => 'стоимости'],
];
$allCatalog = ($arParams['FORMULA_ALL_CATALOG'] ?? '') === 'Y';
$defaultOrder = $arParams['FORMULA_DEFAULT_ORDER'] ?? 'desc';
if ($allCatalog) {
    $currentSort = strtoupper((string)($_GET['sort'] ?? $_SESSION['sort'] ?? 'SHOWS'));
    $currentSort = isset($sortOptions[$currentSort]) ? $currentSort : 'SHOWS';
    $currentOrder = strtolower((string)($_GET['order'] ?? $_SESSION['order'] ?? $defaultOrder));
    $currentOrder = in_array($currentOrder, ['asc', 'desc'], true) ? $currentOrder : $defaultOrder;
}
$activeLabel = $sortOptions[$currentSort]['label'] ?? 'популярности';

$totalItems = (int)($arResult['ELEMENT_COUNT'] ?? 0);

if (!empty($arParams['FORMULA_STOCK'])) {
    require_once $_SERVER['DOCUMENT_ROOT'] . SITE_TEMPLATE_PATH . '/include/catalog-data.php';
    // Сначала учитываем все остальные условия, включая цену и раздел, до пагинации.
    $filterName = $arParams['FILTER_NAME'];
    $countFilter = CProductQueryBuilder::convertOldFilter($component->makeFilter($filterName));
    $rows = CIBlockElement::GetList([], $countFilter, false, false, ['ID']);
    $ids = [];
    while ($row = $rows->Fetch()) $ids[(int)$row['ID']] = true;
    $groups = ['in-stock' => [], 'on-order' => []];
    foreach (catalogBuyableUnits(array_keys($ids)) as $id => $units) {
        $groups[$units ? 'in-stock' : 'on-order'][] = $id;
    }
    $selected = array_intersect_key($groups, array_flip($arParams['FORMULA_STOCK_SELECTED'] ?? []));
    $totalItems = count($ids);
    if (count($selected) === 1) {
        $matching = reset($selected);
        $GLOBALS[$filterName][] = ['ID' => $matching ?: -1];
        $totalItems = count($matching);
    }
    $stockValues = [];
    foreach ($arParams['FORMULA_STOCK'] as $code => $label) {
        if (!$groups[$code] && !isset($selected[$code])) continue;
        $name = 'arrFilter_availability_' . $code;
        $stockValues[$code] = [
            'VALUE' => $label, 'XML_ID' => $code, 'HTML_VALUE' => 'Y',
            'CONTROL_ID' => $name, 'CONTROL_NAME' => $name,
            'CHECKED' => isset($selected[$code]), 'DISABLED' => false,
        ];
    }
    if ($groups['on-order'] || ($totalItems === 0 && $selected)) {
        $visibleItems[] = [
            'NAME' => 'Наличие', 'CODE' => 'availability', 'ID' => 0,
            'DISPLAY_TYPE' => 'F', 'VALUES' => $stockValues,
        ];
    }
} elseif (($arParams['FORMULA_ALL_CATALOG'] ?? '') === 'Y') {
    if (!isset($arResult['ELEMENT_COUNT'])) {
        $countFilter = $component->makeFilter($arParams['FILTER_NAME']);
        $totalItems = (int)CIBlockElement::GetList([], CProductQueryBuilder::convertOldFilter($countFilter), [], false);
    }
} elseif (!$totalItems) {
    $countFilter = [
        'IBLOCK_ID' => (int)$arParams['IBLOCK_ID'],
        'ACTIVE'    => 'Y',
    ];
    if (!empty($arParams['SECTION_ID'])) {
        $countFilter['SECTION_ID'] = (int)$arParams['SECTION_ID'];
        $countFilter['INCLUDE_SUBSECTIONS'] = 'Y';
    }

    /* Фильтр уже установлен catalog.smart.filter до рендера этого шаблона */
    $filterName = $arParams['FILTER_NAME'] ?: 'arrFilter';
    if (!empty($GLOBALS[$filterName]) && is_array($GLOBALS[$filterName])) {
        $countFilter = array_merge($countFilter, $GLOBALS[$filterName]);
    }

    $rsCount = CIBlockElement::GetList(false, $countFilter, false, false, ['ID']);
    if (is_object($rsCount)) {
        $totalItems = (int)$rsCount->SelectedRowsCount();
    }
}

if (($arParams['FORMULA_ALL_CATALOG'] ?? '') !== 'Y' && !$totalItems) {
    $totalItems = (int)($arParams['TOTAL_ITEMS'] ?? 0);
}

$SECTION_ID = !empty($arParams['SECTION_ID']) ? (int)$arParams['SECTION_ID'] : 0;
$colorBackground = static function ($key, array $value): string {
    foreach ([$key, $value['XML_ID'] ?? '', $value['VALUE'] ?? ''] as $name) {
        switch (mb_strtolower(trim((string)$name))) {
            case 'gold':
            case 'золото':
            case 'золотой':
                return 'linear-gradient(127deg, #B48A36 14%, #DDBD67 40%, #FFF0BF 49%, #CFAC52 59%, #B48A36 86%)';
            case 'bronze':
            case 'бронза':
            case 'бронзовый':
                return 'linear-gradient(127deg, #B77B46 14%, #DCA770 40%, #FFE6BE 49%, #C58C53 59%, #B77B46 86%)';
            case 'silver':
            case 'серебро':
            case 'серебристый':
            case 'серебряный':
                return 'linear-gradient(127deg, #939BA3 14%, #C9CED3 40%, #FFFFFF 49%, #B3BAC1 59%, #939BA3 86%)';
        }
    }
    return (string)($value['UF_RGB'] ?? '');
};
?>

<form name="<?=$arResult["FILTER_NAME"]?>_form"
      action="<?=$arResult["FORM_ACTION"]?>"
      method="get"
      class="smartfilter catalog-options">

    <?if ($allCatalog):?>
        <input type="hidden" name="sort" value="<?=htmlspecialcharsbx($currentSort)?>">
        <input type="hidden" name="order" value="<?=htmlspecialcharsbx($currentOrder)?>">
    <?endif;?>
    <?foreach($arResult["HIDDEN"] as $arItem):?>
        <input type="hidden"
               name="<?=htmlspecialcharsbx($arItem["CONTROL_NAME"])?>"
               id="<?=htmlspecialcharsbx($arItem["CONTROL_ID"])?>"
               value="<?=htmlspecialcharsbx($arItem["HTML_VALUE"])?>" />
    <?endforeach?>

	<div class="mb-navigation mobile-only">
		<a href="/catalog/" class="flex ui meta">
			<svg class="icon s"><use href="#icon-arr"></use></svg>
			<span>Коллекции</span>
		</a>
	    <div class="count label" data-products-count>
	        <?=$totalItems?> <?=declension($totalItems, ['букет', 'букета', 'букетов'])?>
	    </div>
	</div>

    <?$APPLICATION->IncludeFile(
	    SITE_TEMPLATE_PATH . '/include/blocks/catalog-collections.php',
	    ['SECTION_ID' => $SECTION_ID],
	    ['MODE' => 'php', 'NAME' => 'Коллекции каталога']
	);?>

    <div class="block-filters flex">
	    <?/* ───── 1. Фильтры .select ───── */?>
	    <div class="filters flex-grow ui l" id="catalog-filter-options">
		    <?foreach($visibleItems as $key => $arItem):
		     /* Вставляем цену ПЕРЕД указанным свойством */
		        if (!$priceRendered && $arItem['CODE'] === $priceBeforeCode && !empty($priceItem)) {
		            renderPriceFilterBlock($priceItem);
		            $priceRendered = true;
		        }
		        $countChecked = 0;
		        foreach ($arItem["VALUES"] as $ar) if (!empty($ar["CHECKED"])) $countChecked++;
		        $isColor = in_array($arItem["DISPLAY_TYPE"], ['G', 'H', 'R'])
               		|| $arItem['CODE'] === 'COLOR_REF2';
    			$colorClass = $isColor ? ' filter-color' : '';

    			$circDots = '<span class="circ">' . $countChecked . '</span>';
			    if ($isColor && $countChecked > 0 && $countChecked <= 3) {
			        $dots = '';
			        foreach ($arItem['VALUES'] as $val => $ar) {
			            if (empty($ar['CHECKED'])) continue;
			            $background = $colorBackground($val, $ar);
			            if ($background === '') continue;
			        	$class = ($ar["VALUE"] === 'Белый') ? ' white' : '';
			            $dots .= '<span class="circ dot-color'.$class.'" style="background:' . htmlspecialcharsbx($background) . '"></span>';
			        }
			        if ($dots !== '') $circDots = $dots;
			    }
		    ?>
	        <div class="item select<?=$colorClass?>"
	             data-filter-select
	             data-prop-code="<?=strtolower(htmlspecialcharsbx($arItem["CODE"]))?>"
	             data-property-id="<?=(int)$arItem["ID"]?>">

	            <div class="select-trigger flex">
		            <div class="title"><?=htmlspecialcharsbx($arItem["NAME"])?></div>
		            <div class="circ-wrap flex center label strong<?=($countChecked > 0)? ' active': ''?>">
		            	<?=$circDots?>
		            </div>
		            <svg class="icon s"><use href="#arr-down"></use></svg>
		        </div>
	            <div class="select-lay">
	                <ul>
	                    <?foreach($arItem["VALUES"] as $val => $ar):
	                        $classes = [];
	                        if ($ar["CHECKED"])  $classes[] = 'active';
	                        if ($ar["DISABLED"]) $classes[] = 'disabled';
	                        if ($isColor && $ar["VALUE"] === 'Белый') $classes[] = 'white';
	                    ?>
	                        <li data-control-id="<?=htmlspecialcharsbx($ar["CONTROL_ID"])?>"
	                        	<?if ($isColor):?>data-hint="<?=htmlspecialcharsbx($ar["VALUE"])?>"<?endif?>
	                            <?if ($classes):?>class="<?=implode(' ', $classes)?>"<?endif?>
	                            <?if ($ar["DISABLED"]):?>data-disabled="Y"<?endif?>>
	                            <svg class="icon s" aria-hidden="true"><use href="#icon-tick"></use></svg>
	                            <?if ($isColor):?>
	                                <span class="color-dot" style="background:<?=htmlspecialcharsbx($colorBackground($val, $ar))?>"></span>
	                            <?else:?>
	                            	<span><?=htmlspecialcharsbx($ar["VALUE"])?></span>
	                            <?endif?>
	                            <?if ($arParams["DISPLAY_ELEMENT_COUNT"] !== "Y" && isset($ar["ELEMENT_COUNT"])):?>
	                                <span class="count" data-role="count_<?=htmlspecialcharsbx($ar["CONTROL_ID"])?>"><?=(int)$ar["ELEMENT_COUNT"]?></span>
	                            <?endif?>
		                        <input type="checkbox"
		                               style="display:none"
		                               value="<?=htmlspecialcharsbx($ar["HTML_VALUE"])?>"
		                               name="<?=htmlspecialcharsbx($ar["CONTROL_NAME"])?>"
		                               id="<?=htmlspecialcharsbx($ar["CONTROL_ID"])?>"
		                               data-xml-id="<?=htmlspecialcharsbx($ar['XML_ID'] ?? '')?>"
                                       <?if ($ar["DISABLED"]):?>disabled<?endif?>
		                               <?if ($ar["CHECKED"]):?>checked<?endif?> />
	                        </li>
	                    <?endforeach?>
	                </ul>
	                <div class="buttons flex-column">
	                    <button type="button" class="button long beige sm" data-filter-apply>Применить</button>
	                    <span class="link-slide dashed pointer reset" data-filter-reset><span>Сбросить</span></span>
	                </div>
	            </div>
	        </div>
	   		<?endforeach?>
			<div class="reset-all" data-filter-reset-all hidden><a href="#" class="link-slide dashed underline">Сбросить все</a></div>
	   	</div>
		<button class="mobile-only filters-toggle ui l" type="button" aria-expanded="false" aria-controls="catalog-filter-options">
	   		<svg class="icon s" viewBox="0 0 16 16" fill="none">
				<path d="M2 3H14M2 8H14M2 13H14" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
				<ellipse cx="11.5" cy="8" rx="1.5" ry="2" fill="currentColor"/>
				<ellipse cx="6.5" cy="3" rx="1.5" ry="2" fill="currentColor"/>
				<ellipse cx="5.5" cy="13" rx="1.5" ry="2" fill="currentColor"/>
			</svg>
			<span>Все фильтры</span>
		</button>
	    <?/* ───── 2. Счётчик ───── */?>
	    <div class="count label desktop-only" data-products-count>
	        <?=$totalItems?> <?=declension($totalItems, ['букет', 'букета', 'букетов'])?>
	    </div>

	    <?/* ───── 3. Сортировка ───── */?>
	    <div class="sort ui l">
	        <label class="flex desktop-only">Сортировать по:</label>
	        <div class="item select" data-sort-select data-ajax-sort="Y">
	        	<div class="select-trigger flex">
		            <div class="title"><?=$activeLabel?></div>
		            <svg class="icon s"><use href="#arr-down"></use></svg>
	            </div>
	            <div class="select-lay nowrap right"><ul>
	                <?foreach ($sortOptions as $code => $opt):?>
	                    <li data-value="<?=$code?>"
	                        data-order="<?=$opt['order']?>"
	                        class="<?=($code === $currentSort ? 'active' : '')?>">
	                        <svg class="icon s" aria-hidden="true"><use href="#icon-tick"></use></svg>
	                        <span><?=$opt['label']?></span>
	                    </li>
	                <?endforeach;?>
	            </ul></div>
	        </div>
	    </div>
	</div>

    <?/* ───── 4. HIT-теги ───── */?>
    <div class="mobile-only">
        <div class="reset-all ui l" data-filter-reset-all hidden><a href="#" class="link-slide dashed underline">Сбросить все</a></div>
    </div>
    <div class="block-tags flex space-between">
	    <?if ($hitItem && !empty($hitItem['VALUES'])):?>
        <ul class="tags ui l">
            <?foreach($hitItem['VALUES'] as $val => $ar):
                if ((int)$val === 163) continue; /* Витрина — исключаем */
                if (empty($ar['VALUE'])) continue;
            ?>
                <li class="tag <?=($ar['CHECKED'] ? 'active' : '')?>"
                    data-filter-tag
                    data-control-id="<?=htmlspecialcharsbx($ar['CONTROL_ID'])?>"
                     data-prop-code="hit"
                     data-xml-id="<?=htmlspecialcharsbx($ar['XML_ID'] ?? '')?>">
                    <span><?=htmlspecialcharsbx($ar['VALUE'])?></span>
                    <input type="checkbox"
                           style="display:none"
                           name="<?=htmlspecialcharsbx($ar['CONTROL_NAME'])?>"
                           id="<?=htmlspecialcharsbx($ar['CONTROL_ID'])?>"
                           value="<?=htmlspecialcharsbx($ar['HTML_VALUE'])?>"
                           <?if ($ar['CHECKED']):?>checked<?endif?> />
                </li>
            <?endforeach?>
        </ul>
	    <?endif?>
        <div class="viewtype flex desktop-only">
            <div class="item active" data-view="default">
                <svg class="icon" aria-hidden="true"><use href="#view-grid"></use></svg>
            </div>
            <div class="item" data-view="grid">
                <svg class="icon" aria-hidden="true"><use href="#view-default"></use></svg>
            </div>
        </div>
    </div>

    <?/* ───── 5. Служебные (script.js Аспро ищет их по id) ───── */?>
    <input type="button" id="set_filter" name="set_filter" value="Показать" style="display:none !important" />
    <button type="button" id="del_filter" name="del_filter" style="display:none !important" tabindex="-1"></button>
    <div id="modef" style="display:none">Выбрано <span id="modef_num">0</span></div>
    <div id="modef_mobile" style="display:none">Выбрано <span id="modef_num_mobile">0</span></div>
</form>

<script>
    var smartFilter = new JCSmartFilter(
        <?=CUtil::PhpToJSObject($arResult["FORM_ACTION"])?>,
        '<?=$arParams["VIEW_MODE"]?>',
        <?=CUtil::PhpToJSObject($arResult["JS_FILTER_PARAMS"])?>
    );

    (function() {
        var form = document.querySelector('form.smartfilter');
        if (!form) return;
        var priceSefCode = <?=CUtil::PhpToJSObject(
            ($arParams['FORMULA_ALL_CATALOG'] ?? '') === 'Y' && !empty($priceItem['URL_ID'])
                ? 'price-' . $priceItem['URL_ID']
                : 'price'
        )?>;

        function updateSortHidden(field, order) {
            var s = form.querySelector('input[name="sort"]');
            var o = form.querySelector('input[name="order"]');
            if (s) s.value = field;
            if (o) o.value = order;
        }

        var $resetAll = $(form).find('[data-filter-reset-all]');
        var toggle = form.querySelector('.filters-toggle');
        var options = form.querySelector('.filters');
        var mobile = window.matchMedia('(max-width: 999px)');
        function showFilters(open) {
            if (!open && options.classList.contains('filters-expanded')) {
                syncSelectsFromInputs();
                var slider = $rangeInput.data('ionRangeSlider');
                if (slider) {
                    var from = parseFloat($minField.val()) || priceMin;
                    var to = parseFloat($maxField.val()) || priceMax;
                    slider.update({ from: from, to: to });
                    updatePriceButtonText(from, to);
                }
            }
            toggle.setAttribute('aria-expanded', String(open));
            options.classList.toggle('filters-expanded', open);
            options.querySelectorAll('.select.open').forEach(function (item) {
                item.classList.remove('open');
            });
        }
        toggle.addEventListener('click', function () {
            showFilters(toggle.getAttribute('aria-expanded') !== 'true');
        });
        mobile.addEventListener('change', function () { showFilters(false); });
        form.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && options.classList.contains('filters-expanded')) {
                showFilters(false);
                toggle.focus();
            }
        });

        function catalogBasePath() {
            return window.location.pathname.replace(/\/filter(\/.*)?\/apply\/?$/, '/');
        }

        function syncResetAll() {
            var checked = form.querySelector('input[type="checkbox"][name^="arrFilter_"]:checked');
            var priceChanged = parseFloat($minField.val()) > priceMin || parseFloat($maxField.val()) < priceMax;
            $resetAll.prop('hidden', !checked && !priceChanged);
        }

	    var fmt = function (n) {
	        return Math.round(n).toString().replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1 ') + ' ₽';
	    };

        function updatePriceCircle() {
		    const from = parseFloat($minField.val()) || priceMin;
		    const to   = parseFloat($maxField.val()) || priceMax;

		    var minChanged = from > priceMin;
		    var maxChanged = to   < priceMax;

		    var $circ = $priceSelect.find('.circ');
		    var label = '0';
		    var isActive = false;

		    if (maxChanged) {
		        label = '< ' + fmt(to);
		        isActive = true;
		    } else if (minChanged) {
		        label = '> ' + fmt(from);
		        isActive = true;
		    }

		    $circ.text(label);
		    $circ.closest('.circ-wrap').toggleClass('active', isActive);
		}

		/* Обновить текст кнопки: диапазон или «Применить» */
		function updatePriceButtonText(from, to) {
		    var $btn = $priceSelect.find('[data-price-apply]');
		    var defaultLabel = $btn.attr('data-default-label') || 'Применить';

		    /* Возврат к исходному диапазону = «не выбрано» */
		    if (from <= priceMin && to >= priceMax) {
		        $btn.text(defaultLabel);
		        return;
		    }

		    /* Три варианта, как в PHP */
		    if (from > priceMin && to < priceMax) {
		        $btn.text(fmt(from) + ' - ' + fmt(to));
		    } else if (from > priceMin) {
		        $btn.text('от ' + fmt(from));
		    } else if (to < priceMax) {
		        $btn.text('до ' + fmt(to));
		    } else {
		        $btn.text(defaultLabel);
		    }
		}

        function syncSelectsFromInputs() {
            options.querySelectorAll('[data-filter-select] li[data-control-id]').forEach(function (item) {
                item.classList.toggle('active', item.querySelector('input').checked);
            });
        }

        function buildSefUrl() {
            var sefParts = [];

            /* 1. Обычные фильтры: prop-is-value1-or-value2 */
            form.querySelectorAll('[data-filter-select][data-prop-code]').forEach(function(sel) {
                var propCode = (sel.getAttribute('data-prop-code') || '').toLowerCase();
                if (!propCode || propCode === 'price') return;

                var values = [];
                sel.querySelectorAll('input[type="checkbox"]:checked').forEach(function(input) {
                    var xmlId = (input.getAttribute('data-xml-id') || input.value || '').toLowerCase();
                    if (xmlId && xmlId !== 'y') values.push(xmlId);
                });

                if (values.length) {
                    sefParts.push(propCode + '-is-' + values.join('-or-'));
                }
            });

            /* 1b. HIT-теги — собираем все в один prop-is-val1-or-val2 */
            var hitValues = [];
            form.querySelectorAll('[data-filter-tag]').forEach(function(tag) {
                var input = tag.querySelector('input[type="checkbox"]');
                if (!input || !input.checked) return;
                var xmlId = (tag.getAttribute('data-xml-id') || '').toLowerCase();
                if (xmlId && xmlId !== 'y' && xmlId !== 'showcase') {
                    hitValues.push(xmlId);
                }
            });
            if (hitValues.length) {
                sefParts.push('hit-is-' + hitValues.join('-or-'));
            }

            /* 2. Цена: price-from-X / price-to-Y / price-from-X-to-Y */
            if (typeof priceMin !== 'undefined' && typeof priceMax !== 'undefined') {
                var fromV = parseFloat($minField.val());
                var toV   = parseFloat($maxField.val());
                var fromChanged = fromV && fromV > priceMin;
                var toChanged   = toV   && toV   < priceMax;

                if (fromChanged && toChanged) {
                    sefParts.push(priceSefCode + '-from-' + fromV + '-to-' + toV);
                } else if (fromChanged) {
                    sefParts.push(priceSefCode + '-from-' + fromV);
                } else if (toChanged) {
                    sefParts.push(priceSefCode + '-to-' + toV);
                }
            }

            /* 3. База: pathname без /filter/.../apply/ */
            var baseUrl = catalogBasePath();
            if (!/\/$/.test(baseUrl)) baseUrl += '/';

            /* 4. Собираем SEF */
            var url = sefParts.length
                ? baseUrl + 'filter/' + sefParts.join('/') + '/apply/'
                : baseUrl;

            /* 5. sort / order — только если не дефолт */
            var hiddenSort  = form.querySelector('input[name="sort"]');
            var hiddenOrder = form.querySelector('input[name="order"]');
            var sortVal  = (hiddenSort  && hiddenSort.value)  || 'SHOWS';
            var orderVal = (hiddenOrder && hiddenOrder.value) || 'desc';

            if (sortVal !== 'SHOWS' || orderVal !== <?=CUtil::PhpToJSObject($defaultOrder)?>) {
                url += '?sort=' + encodeURIComponent(sortVal)
                    +  '&order=' + encodeURIComponent(orderVal);
            }

            return url;
        }
        
        var reloadRequest;
        function reload(resetAll) {
            syncResetAll();
            if (reloadRequest) reloadRequest.abort();
            var request = new AbortController();
            reloadRequest = request;
		    var url = new URL(resetAll === true ? catalogBasePath() : window.location.pathname, window.location.origin);

		    /* 1. Все HIDDEN из формы */
		    form.querySelectorAll('input[type="hidden"]').forEach(function(input) {
		        if (!input.name) return;
		        if (input.value !== '') url.searchParams.set(input.name, input.value);
		    });

		    /* 2. Все arrFilter-чекбоксы (checked = в URL, unchecked = удаляем) */
		    form.querySelectorAll('input[type="checkbox"]').forEach(function(input) {
		        if (!input.name || input.name.indexOf('arrFilter_') !== 0) return;
		        url.searchParams.delete(input.name);
		        if (input.checked) url.searchParams.set(input.name, input.value || 'Y');
		    });

		    /* 3. Цена */
		    form.querySelectorAll('input.min-price, input.max-price').forEach(function(input) {
		        if (!input.name) return;
		        url.searchParams.delete(input.name);
		        if (input.value) url.searchParams.set(input.name, input.value);
		    });

		    /* 4. ГАРАНТИЯ: sort, order, sort_ajax всегда в URL */
		    if (!url.searchParams.get('sort')) {
		        var hiddenSort = form.querySelector('input[name="sort"]');
		        url.searchParams.set('sort',
		            (hiddenSort && hiddenSort.value) || 'SHOWS');
		    }
		    if (!url.searchParams.get('order')) {
		        var hiddenOrder = form.querySelector('input[name="order"]');
		        url.searchParams.set('order',
		            (hiddenOrder && hiddenOrder.value) || 'desc');
		    }
		    url.searchParams.set('sort_ajax', 'Y');
		    url.searchParams.set('set_filter', 'Y');

		    var finalUrl = url.toString();
		    var $wrapper = $('#catalog-products');
		    $wrapper.addClass('loading');

		    fetch(finalUrl, { method: 'GET', credentials: 'same-origin', cache: 'no-cache', signal: request.signal })
		    .then(function(r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
		    .then(function(html) {
		        var $tmp = $('<div>').html(html);
		        var $new = $tmp.find('#catalog-products').first();
		        if (!$new.length) { window.location.href = finalUrl; return; }
		        $wrapper.html($new.html());
		        if (window.BX) {
		            var ob = BX.processHTML($new.html());
		            BX.ajax.processScripts(ob.SCRIPT);
		        }
		        var $newCount = $tmp.find('[data-products-count]').first();
		        if ($newCount.length) $(form).find('[data-products-count]').text($newCount.text());
                var stockSelector = '[data-filter-select][data-prop-code="availability"]';
                $(form).find(stockSelector).remove();
                $tmp.find(stockSelector).first().insertBefore($resetAll.first());
		        if (window.history && history.replaceState) {
                    history.replaceState(null, '', buildSefUrl());
                }

		        $wrapper.removeClass('loading');
                if (options.classList.contains('filters-expanded')) {
                    showFilters(false);
                    toggle.focus({preventScroll: true});
                    if (toggle.getBoundingClientRect().top < 0) {
                        toggle.scrollIntoView({block: 'center'});
                    }
                }
		    })
		    .catch(function(err) {
		        if (request.signal.aborted) return;
		        console.warn('Filter AJAX error:', err);
		        $wrapper.removeClass('loading');
		        window.location.href = finalUrl;
		    });
		}

		/* ─── Цена: ion.rangeSlider ─── */
		var $priceSelect = $('[data-price-select]');
		var $rangeInput = $priceSelect.find('.price-range-input');
		var $minField = $priceSelect.find('.min-price');
		var $maxField = $priceSelect.find('.max-price');
		var priceMin = <?= (float)($priceItem['VALUES']['MIN']['VALUE'] ?? 0) ?>;
		var priceMax = <?= (float)($priceItem['VALUES']['MAX']['VALUE'] ?? 0) ?>;
		if ($priceSelect.length && $.fn.ionRangeSlider) {
		    var priceFrom = parseFloat($minField.val()) || priceMin;
		    var priceTo   = parseFloat($maxField.val()) || priceMax;

		    $rangeInput.ionRangeSlider({
		        type: 'double',
		        min: priceMin,
		        max: priceMax,
		        from: priceFrom,
		        to: priceTo,
		        step: 100,
		        skin: 'round',
		        hide_from_to: true,
		        hide_min_max: false,
		        prettify: function (num) {
		            var formatted = num.toString().replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1 ');
		            return formatted + ' ₽';
		        },
		        onFinish: function (data) {
		            updatePriceButtonText(data.from, data.to); 
		        }
		    });

		    /* Кнопка «Применить» */
		    $priceSelect.on('click', '[data-price-apply]', function (e) {
		        e.preventDefault();
                var range = $rangeInput.data('ionRangeSlider').result;
                $minField.val(range.from > priceMin ? range.from : '');
                $maxField.val(range.to < priceMax ? range.to : '');
		        updatePriceCircle();
		        reload();
		        $priceSelect.removeClass('open');
		        if (typeof data !== 'undefined' && data["select_bind"] && typeof eventOpenSelect === 'function') {
		            eventOpenSelect(false);
		        }
		    });

		    /* Кнопка «Сбросить» */
		    $priceSelect.on('click', '[data-price-reset]', function (e) {
		        e.preventDefault();
		        resetPrice();
		        reload();
		        $priceSelect.removeClass('open');
		        if (typeof data !== 'undefined' && data["select_bind"] && typeof eventOpenSelect === 'function') {
		            eventOpenSelect(false);
		        }
		    });
		}

        function resetPrice() {
            var slider = $rangeInput.data('ionRangeSlider');
            if (slider) slider.update({ from: priceMin, to: priceMax });
            $minField.val('');
            $maxField.val('');
            updatePriceCircle();
            updatePriceButtonText(priceMin, priceMax);
        }

        $resetAll.on('click', 'a', function (e) {
            e.preventDefault();
            $(form).find('input[type="checkbox"][name^="arrFilter_"]:checked').prop('checked', false);
            $(form).find('[data-filter-select] li.active, [data-filter-tag].active').removeClass('active');
            $(form).find('[data-filter-select]').each(function () { renderColorCirc($(this)); });
            resetPrice();
            reload(true);
        });
        syncResetAll();

		function renderColorCirc($select) {
		    var $circWrap = $select.find('.circ-wrap');
		    if (!$circWrap.length) return;

		    var isColor = $select.hasClass('filter-color');
		    var $checked = $select.find('li[data-control-id]').filter(function() {
		        var input = document.getElementById($(this).attr('data-control-id'));
		        return input && input.checked;
		    });
		    var count = $checked.length;

		    /* не-цветной — всегда число */
		    if (!isColor) {
		        $circWrap.html('<div class="circ">' + count + '</div>')
		                .toggleClass('active', count > 0);
		        return;
		    }

		    if (count === 0) {
		        $circWrap.html('<div class="circ">0</div>').removeClass('active');
		        return;
		    }

		    /* 1–3 — цветные кружки */
		    if (count <= 3) {
		        var html = '';
		        $checked.each(function() {
		            var swatch = this.querySelector('.color-dot');
		            if (!swatch || !swatch.style.background) return;
		            var dot = document.createElement('span');
		            dot.className = 'circ dot-color' + (this.classList.contains('white') ? ' white' : '');
		            dot.style.background = swatch.style.background;
		            html += dot.outerHTML;
		        });
		        if (html !== '') {
		            $circWrap.html(html).addClass('active');
		            return;
		        }
		    }

		    /* больше 3 (или нет rgb) — число */
		    $circWrap.html('<div class="circ">' + count + '</div>').addClass('active');
		}

        /* .select — применение/сброс */
        function applySelect($select) {
            $select.find('li[data-control-id]').each(function() {
                var $li = $(this);
                var input = document.getElementById($li.attr('data-control-id'));
                if (!input) return;
                input.checked = $li.hasClass('active');
            });
            renderColorCirc($select);
            reload();
        }

        $(document).on('click', '[data-filter-select] li[data-control-id]', function(e) {
            e.preventDefault();
            var $li = $(this);
            if ($li.data('disabled') === 'Y') return;
            $li.toggleClass('active');
        });

        $(document).on('click', '[data-filter-apply]', function(e) {
            e.preventDefault();
            var $select = $(this).closest('.select');
            applySelect($select);
            $select.removeClass('open');
            if (typeof data !== 'undefined' && data["select_bind"] && typeof eventOpenSelect === 'function') {
                eventOpenSelect(false);
            }
        });

        $(document).on('click', '[data-filter-reset]', function(e) {
            e.preventDefault();
            var $select = $(this).closest('.select');
            $select.find('li.active').removeClass('active');
            applySelect($select);
            $select.removeClass('open');
            if (typeof data !== 'undefined' && data["select_bind"] && typeof eventOpenSelect === 'function') {
                eventOpenSelect(false);
            }
        });

        /* HIT-теги — мгновенный AJAX */
        $(document).on('click', '[data-filter-tag]', function(e) {
            e.preventDefault();
            var $tag  = $(this);
            var input = document.getElementById($tag.attr('data-control-id'));
            if (!input) return;
            input.checked = !input.checked;
            $tag.toggleClass('active', input.checked);
            reload();
        });

        /* Сортировка — через общий reload */
        $(document).on('click', '[data-sort-select] li', function(e) {
            e.preventDefault();
            var $li = $(this);
            if ($li.hasClass('active')) return;
            var $select  = $li.closest('[data-sort-select]');
            var sortVal  = $li.data('value');
            var orderVal = $li.data('order') || 'asc';
            $select.find('li').removeClass('active');
            $li.addClass('active');
            $select.find('.title').text($li.find('span').text());
            $select.removeClass('open');
            updateSortHidden(sortVal, orderVal);
            if (typeof data !== 'undefined' && data["select_bind"] && typeof eventOpenSelect === 'function') {
                eventOpenSelect(false);
            }
            reload();
        });

        window.__customFilterReload = reload;
    })();
</script>

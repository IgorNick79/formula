<? if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

/**
 * @var array $arParams
 * @var array $arResult
 * @var SaleOrderAjax $component
 */

$arResult['I_ORDER_PROP'] = ilab_sort_prop(array_merge($arResult['ORDER_PROP']['USER_PROPS_Y'] ?? [], $arResult['ORDER_PROP']['USER_PROPS_N'] ?? []));

function ilab_sort_prop($arr) {
    // iLaB code
    $arRe = array();
    foreach ($arr as $v)
    {
       if( array_key_exists($v['SORT'], $arRe) )
          $arRe[$v['SORT']+1] = $v;
       else
          $arRe[$v['SORT']] = $v;
    }
    ksort($arRe);
    return $arRe;
}

$component = $this->__component;
$component::scaleImages($arResult['JS_DATA'], $arParams['SERVICES_IMAGES_SCALING']);

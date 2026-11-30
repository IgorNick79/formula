<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @global CUser $USER */
/** @global CDatabase $DB */
/** @var CBitrixComponentTemplate $this */
/** @var string $templateName */
/** @var string $templateFile */
/** @var string $templateFolder */
/** @var string $componentPath */
/** @var CBitrixComponent $component */

use Bitrix\Main;
use Bitrix\Main\Localization\Loc;

//$APPLICATION->SetPageProperty('MAIN-CLASS', 'ordering-page');
//$APPLICATION->SetPageProperty('CONTENT-PAGE', 'N');
//$APPLICATION->SetPageProperty('NOT_SHOW_NAV_CHAIN', 'Y');

$context = Main\Application::getInstance()->getContext();
$request = $context->getRequest();

?>
<section class="ordering clearfix">
<?

$this->addExternalJs($templateFolder.'/order_ajax.js');
\Bitrix\Sale\PropertyValueCollection::initJs();
$this->addExternalJs($templateFolder.'/script.js');

if ($request->get('ORDER_ID') <> '')
{
    include(Main\Application::getDocumentRoot().$templateFolder.'/confirm.php');
}
elseif ($arParams['DISABLE_BASKET_REDIRECT'] === 'Y' && $arResult['SHOW_EMPTY_BASKET'])
{
    include(Main\Application::getDocumentRoot().$templateFolder.'/empty.php');
}
else {
?>

<form action="<?=POST_FORM_ACTION_URI?>" method="POST" name="ORDER_FORM" class="bx-soa-wrapper mb-4<?=$themeClass?>" id="bx-soa-order-form" enctype="multipart/form-data">
    <?
    echo bitrix_sessid_post();
    ?>
    <input type="hidden" name="<?=$arParams['ACTION_VARIABLE']?>" value="saveOrderAjax">
    <input type="hidden" name="location_type" value="code">
    <input type="hidden" name="BUYER_STORE" id="BUYER_STORE" value="<?=$arResult['BUYER_STORE']?>">

    <div class="row bx-blue order-custom">
        <div class="col-sm 12 col-lg-8 bx-soa">
            <div class="order-custom__step">
                <div class="order-custom__stepTitle">
					<div><!--<img src="<?/*=$templateFolder*/?>/images/loza.svg">-->
                        <span>1.</span>&nbsp;<span>Адрес доставки123</span>
                    </div><div></div>
                </div>
                <div class="order-custom__stepDetails">
                    <div class="row">
                        <div class="col-sm-4">
                            <div class="input-group order-custom__input required">
                                <input placeholder="Город" name="address" type="text" autocomplete="off" required autocorrect="off" autocapitalize="off" class="suggestions-input">
                                <label>Город</label>
                            </div>
                        </div>
                        <div class="col-sm-8">
                            <div class="input-group order-custom__input required">
                                <input id="address" placeholder="Адрес" name="address" type="text" autocomplete="off" autocorrect="off" autocapitalize="off" class="suggestions-input">
                                <label>Адрес</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="order-custom__step">
                <div class="order-custom__stepTitle">
                    <div><img src="<?=$templateFolder?>/images/loza.svg">
                        <span>2.</span>&nbsp;<span>День доставки</span>
                    </div><div></div>
                </div>
                <div class="order-custom__stepDetails">
                    <div class="row">
                        <div class="col-sm-3">
                            <div class="input-group order-custom__input have-icon order-custom__inputDate required">
                                <input placeholder="kek" name="address" type="text" autocomplete="off" required autocorrect="off" autocapitalize="off" data-date-format="dd.mm.yyyy" class="datepicker suggestions-input">
                                <img class="order-custom__inputIcon" src="<?=$templateFolder?>/images/calendar.svg">
                            </div>
                        </div>
                        <div class="col-sm-9">
                            <div class="order-custom__flexRow">
                                <div class="order-custom__getTime">
                                    <img src="<?=$templateFolder?>/images/time.svg">
                                    <span>Выберите время</span>
                                    <span>:</span>
                                </div>
                                <div class="order-custom__flexRow ">
                                    <label for="deliverytime1" class="order-custom__inputRadio">
                                        <input id="deliverytime1" name="deliverytime" type="radio">
                                        <div class="order-custom__inputRadioFill">
                                            <span>в течение дня</span>
                                            <span>500 руб.</span>
                                        </div>
                                    </label>
                                    <label for="deliverytime2" class="order-custom__inputRadio">
                                        <input id="deliverytime2" name="deliverytime" type="radio">
                                        <div class="order-custom__inputRadioFill">
                                            <span>после 19:00</span>
                                            <span>700 руб.</span>
                                        </div>
                                    </label>
                                    <label for="deliverytime3" class="order-custom__inputRadio">
                                        <input id="deliverytime3" class="getTimeSelectorTrigger" name="deliverytime" type="radio">
                                        <div class="order-custom__inputRadioFill">
                                            <span>точно ко времени</span>
                                            <span>1 000 руб.</span>
                                        </div>
                                    </label>
                                    <div class="order-custom__getTimeSelector" style="display:none">
                                        <div class="input-group order-custom__input">
                                            <select>
                                                <option selected>13</option>
                                                <option>14</option>
                                                <option>15</option>
                                                <option>16</option>
                                                <option>17</option>
                                                <option>18</option>
                                            </select>
                                            <label>Час</label>
                                        </div>
                                        <div class="input-group order-custom__input">
                                            <select>
                                                <option selected>00</option>
                                                <option>10</option>
                                                <option>20</option>
                                                <option>30</option>
                                                <option>40</option>
                                                <option>50</option>
                                            </select>
                                            <label>Минуты</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="order-custom__step">
                <div class="order-custom__stepTitle">
                    <div><img src="<?=$templateFolder?>/images/loza.svg">
                        <span>3.</span>&nbsp;<span>Способы оплаты</span>
                    </div><div></div>
                </div>
                <div class="order-custom__stepDetails">
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="order-custom__flexRow">
                                <label for="payvar1" class="order-custom__inputRadio">
                                    <input id="payvar1" name="payvar" type="radio">
                                    <div class="order-custom__inputRadioFill">
                                <span><svg width="21" height="19" viewBox="0 0 21 19" fill="none" xmlns="http://www.w3.org/2000/svg">
                                  <path d="M19.9958 10.3904L18.4754 1.78043C18.2688 0.610613 17.1474 -0.17335 15.9761 0.0329521L2.93621 2.32895C1.76465 2.53521 0.979585 3.65473 1.18615 4.82454L1.29786 5.45728C0.534883 5.78962 0 6.54977 0 7.43271V15.9605C0 17.1483 0.967818 18.1147 2.15742 18.1147H15.1019C16.2915 18.1147 17.2593 17.1483 17.2593 15.9605V13.0597L18.2457 12.886C18.8132 12.7861 19.3078 12.4715 19.6383 12.0001C19.9689 11.5287 20.0958 10.957 19.9958 10.3904V10.3904ZM18.6744 11.3261C18.5242 11.5404 18.2993 11.6834 18.0414 11.7288L17.2593 11.8665V11.1968V8.53136V7.43267C17.2593 6.2448 16.2915 5.27839 15.1019 5.27839H2.46126L2.34507 4.62048C2.29957 4.3629 2.35731 4.10306 2.50755 3.88876C2.65778 3.67451 2.88262 3.53151 3.14057 3.48607L16.1805 1.19011C16.2379 1.18001 16.2949 1.17515 16.3513 1.17515C16.8179 1.17515 17.2328 1.50997 17.3165 1.98442L18.8369 10.5944C18.8823 10.852 18.8246 11.1119 18.6744 11.3261V11.3261ZM15.1019 16.9397H2.15742C1.61669 16.9397 1.17677 16.5004 1.17677 15.9605V11.7843H16.0826V15.9604C16.0826 16.5004 15.6427 16.9397 15.1019 16.9397ZM2.15742 6.45349H15.1019C15.6427 6.45349 16.0826 6.89277 16.0826 7.43271V7.94386H1.17677V7.43271C1.17677 6.89277 1.61669 6.45349 2.15742 6.45349ZM16.0826 9.11893V10.6093H1.17677V9.11893H16.0826Z"/>
                                  </svg>картой на сайте</span>
                                    </div>
                                </label>
                                <label for="payvar2" class="order-custom__inputRadio">
                                    <input id="payvar2" name="payvar" type="radio">
                                    <div class="order-custom__inputRadioFill">
                                <span><svg width="21" height="19" viewBox="0 0 21 19" fill="none" xmlns="http://www.w3.org/2000/svg">
                                  <path d="M19.9958 10.3904L18.4754 1.78043C18.2688 0.610613 17.1474 -0.17335 15.9761 0.0329521L2.93621 2.32895C1.76465 2.53521 0.979585 3.65473 1.18615 4.82454L1.29786 5.45728C0.534883 5.78962 0 6.54977 0 7.43271V15.9605C0 17.1483 0.967818 18.1147 2.15742 18.1147H15.1019C16.2915 18.1147 17.2593 17.1483 17.2593 15.9605V13.0597L18.2457 12.886C18.8132 12.7861 19.3078 12.4715 19.6383 12.0001C19.9689 11.5287 20.0958 10.957 19.9958 10.3904V10.3904ZM18.6744 11.3261C18.5242 11.5404 18.2993 11.6834 18.0414 11.7288L17.2593 11.8665V11.1968V8.53136V7.43267C17.2593 6.2448 16.2915 5.27839 15.1019 5.27839H2.46126L2.34507 4.62048C2.29957 4.3629 2.35731 4.10306 2.50755 3.88876C2.65778 3.67451 2.88262 3.53151 3.14057 3.48607L16.1805 1.19011C16.2379 1.18001 16.2949 1.17515 16.3513 1.17515C16.8179 1.17515 17.2328 1.50997 17.3165 1.98442L18.8369 10.5944C18.8823 10.852 18.8246 11.1119 18.6744 11.3261V11.3261ZM15.1019 16.9397H2.15742C1.61669 16.9397 1.17677 16.5004 1.17677 15.9605V11.7843H16.0826V15.9604C16.0826 16.5004 15.6427 16.9397 15.1019 16.9397ZM2.15742 6.45349H15.1019C15.6427 6.45349 16.0826 6.89277 16.0826 7.43271V7.94386H1.17677V7.43271C1.17677 6.89277 1.61669 6.45349 2.15742 6.45349ZM16.0826 9.11893V10.6093H1.17677V9.11893H16.0826Z"/>
                                  </svg>картой курьеру</span>
                                    </div>
                                </label>
                                <label for="payvar3" class="order-custom__inputRadio">
                                    <input id="payvar3" name="payvar" type="radio">
                                    <div class="order-custom__inputRadioFill">
                                <span><svg width="22" height="20" viewBox="0 0 22 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                  <path fill-rule="evenodd" clip-rule="evenodd" d="M19.841 7.22188V9.57981C20.5036 9.67489 21.0146 10.2453 21.0146 10.9328V14.0578C21.0146 14.7454 20.5036 15.3157 19.841 15.4108V17.8469C19.841 19.0315 18.8758 19.9953 17.6894 19.9953H3.13704C1.95067 19.9953 0.985474 19.0315 0.985474 17.8469V7.22188C0.985474 6.08223 1.87884 5.14746 3.00294 5.07805L2.72812 4.32903C2.60212 3.98559 2.61781 3.61383 2.77225 3.28219C2.92669 2.95055 3.20127 2.69903 3.54544 2.57395L10.3857 0.087973C10.7302 -0.0372613 11.1028 -0.0206988 11.4349 0.134692C11.7669 0.290043 12.0182 0.565356 12.1423 0.909887L12.629 2.26094H16.3985C17.1535 2.26094 17.7677 2.87426 17.7677 3.62813V5.07543C18.9179 5.11676 19.841 6.06344 19.841 7.22188ZM19.6454 14.2531C19.7533 14.2531 19.841 14.1655 19.841 14.0578V10.9328C19.841 10.8251 19.7533 10.7375 19.6454 10.7375H16.5159C15.5452 10.7375 14.7555 11.5261 14.7555 12.4953C14.7555 13.4646 15.5452 14.2531 16.5159 14.2531H19.6454ZM3.83638 3.77633C3.82358 3.80379 3.80578 3.85969 3.83008 3.9259L4.25112 5.07348H9.74821V3.62817C9.74821 2.8743 10.3624 2.26098 11.1174 2.26098H11.3818L11.038 1.30661C11.0141 1.2402 10.9644 1.20871 10.9369 1.19586C10.9094 1.18301 10.8535 1.16508 10.787 1.18918L3.94685 3.67516C3.8805 3.69926 3.84917 3.74891 3.83638 3.77633ZM16.5941 5.07344V3.62813C16.5941 3.52043 16.5064 3.43282 16.3985 3.43282H11.1174C11.0095 3.43282 10.9218 3.52043 10.9218 3.62813V5.07344H16.5941ZM3.13704 18.8234H17.6894C18.2287 18.8234 18.6674 18.3854 18.6674 17.8469V15.425H16.5159C14.8981 15.425 13.5819 14.1107 13.5819 12.4953C13.5819 10.8799 14.8981 9.56563 16.5159 9.56563H18.6674V7.22188C18.6674 6.6834 18.2287 6.24532 17.6894 6.24532H3.13704C2.59778 6.24532 2.15905 6.6834 2.15905 7.22188V17.8469C2.15905 18.3854 2.59778 18.8234 3.13704 18.8234ZM17.1027 12.4952C17.1027 12.8189 16.8399 13.0812 16.5159 13.0812C16.1918 13.0812 15.9291 12.8189 15.9291 12.4952C15.9291 12.1716 16.1918 11.9093 16.5159 11.9093C16.8399 11.9093 17.1027 12.1716 17.1027 12.4952Z"/>
                                  </svg>наличными курьеру</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="order-custom__step">
                <div class="order-custom__stepTitle">
                    <div><img src="<?=$templateFolder?>/images/loza.svg">
                        <span>4.</span>&nbsp;<span>Контактная информация</span>
                    </div><div></div>
                </div>
                <div class="order-custom__stepDetails">
                    <div class="row">
                        <div class="col-sm-4">
                            <div class="input-group order-custom__input required">
                                <input placeholder="Город" name="address" type="text" autocomplete="off" required autocorrect="off" autocapitalize="off" class="suggestions-input">
                                <label>E-mail</label>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="input-group order-custom__input required">
                                <input id="address" placeholder="Адрес" name="address" type="text" autocomplete="off" autocorrect="off" autocapitalize="off" class="suggestions-input">
                                <label>Телефон</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="order-custom__step">
                <div class="order-custom__stepTitle">
                    <div><img src="<?=$templateFolder?>/images/loza.svg">
                        <span>5.</span>&nbsp;<span>Комментарий к заказу</span>
                    </div><div></div>
                </div>
                <div class="order-custom__stepDetails">
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="input-group order-custom__input required">
                                <textarea placeholder="Описание" name="address"></textarea>
                                <label>Дополнительная информация, если есть</label>
                            </div>

                            <div class="form-group bx-soa-customer-field order-custom__inputCheckbox" data-property-id-row="13"><label for="soa-property-13" class="bx-soa-custom-label"><span class="bx-authform-starrequired">*</span> Соглашаюсь на <a href="#">обработку персональных данных</a></label><div class="soa-property-container"><input type="hidden" name="ORDER_PROP_13" value="N"><input type="checkbox" name="ORDER_PROP_13" value="Y"></div></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-12 col-lg-4">
            <div class="order-custom__cart">

                <div class="order-custom__cartItem">
                    <img class="order-custom__cartLeft" src="<?=$templateFolder?>/images/order/buket1.png">
                    <div class="order-custom__cartRight">
                        <span class="order-custom__cartTitle">Букет из семи розовых тюльпанов «Нежность»</span>
                        <div class="order-custom__cartCountWrap">
                            <span class="order-custom__cartCount">1 шт.</span>
                            <span class="order-custom__cartPrice">3 000 руб.</span>
                        </div>

                    </div>
                </div>
                <div class="order-custom__cartItem">
                    <img class="order-custom__cartLeft" src="<?=$templateFolder?>/images/order/buket2.png">
                    <div class="order-custom__cartRight">
                        <span class="order-custom__cartTitle">Букет из семи розовых тюльпанов «Нежность»</span>
                        <div class="order-custom__cartCountWrap">
                            <span class="order-custom__cartCount">10 шт.</span>
                            <span class="order-custom__cartPrice">2 700 руб.</span>
                        </div>

                    </div>
                </div>
                <hr>
                <div class="order-custom__cartSumm">
                    <div class="order-custom__cartItem">
                        <span>Сумма</span>
                        <span class="order-custom__cartPrice">5 700 руб.</span>
                    </div>
                    <div class="order-custom__cartItem">
                        <span>Доставка</span>
                        <span class="order-custom__cartPrice">500 руб.</span>
                    </div>
                    <div class="order-custom__cartItem order-custom__cartTotal">
                        <span>Итого</span>
                        <span class="order-custom__cartPrice">6 200 руб.</span>
                    </div>
                </div>
                <div class="bx-soa-cart-total-button-container order-custom__cartOrder"><a href="javascript:void(0)" class="btn btn-default btn-lg btn-order-save">Оформить заказ</a></div>
            </div>
        </div>
    </div>
</form>

<form action="<?=POST_FORM_ACTION_URI?>" method="POST" name="ORDER_FORM" class="bx-soa-wrapper mb-4<?=$themeClass?>"<?// id="bx-soa-order-form"?> enctype="multipart/form-data">
    <?
    echo bitrix_sessid_post();
    ?>
    <input type="hidden" name="<?=$arParams['ACTION_VARIABLE']?>" value="saveOrderAjax">
    <input type="hidden" name="location_type" value="code">
    <input type="hidden" name="BUYER_STORE" id="BUYER_STORE" value="<?=$arResult['BUYER_STORE']?>">

    <div id="bx-soa-order">
    <div class="step" id="bx-soa-properties">
        <div class="step-num">1</div>
        <h2 class="step-title">Контактные данные</h2>
        <div class="step__fields">
            <?/*
            <label class="step__fields__item">
                <span class="text-transform-uppercase">Имя*</span>
                <input class="step__input" type="text" placeholder="Введите ФИО">
            </label>
            <label class="step__fields__item">
                <span class="text-transform-uppercase">Номер телефона*</span>
                <input class="step__input form-input--style-normal" type="text" placeholder="+7 (---)-------">
            </label>
            <label class="step__fields__item">
                <span class="text-transform-uppercase">Email*</span>
                <input class="step__input" type="text" placeholder="Введите email">
            </label>
            */?>
        </div>
    </div>

    <div class="step" id="bx-soa-delivery">
        <div class="step-num">2</div>
        <h2 class="step-title">Доставка</h2>
        <div class="step__fields customize-33"></div>
        <div class="step__toggles">

        </div>

        <div class="step__fields2 customize-33">

        </div>
    </div>

    <div class="step customize-29" id="bx-soa-paysystem">
        <div class="step-num">3</div>
        <h2 class="step-title">Оплата</h2>

        <div class="step__toggles customize-26">

        </div>
    </div>

    <div id="bx-soa-total" class="col-sm-3 bx-soa-sidebar">
        <div class="bx-soa-cart-total-ghost"></div>
        <div class="bx-soa-cart-total"></div>
    </div>

    <button class="btn btn-pink btn-confirm">Подтвердить заказ</button>

    <div style="display: none">
        <?
        // we need to have all styles for sale.location.selector.steps, but RestartBuffer() cuts off document head with styles in it
        $APPLICATION->IncludeComponent(
            'bitrix:sale.location.selector.steps',
            '.default',
            array(),
            false
        );
        $APPLICATION->IncludeComponent(
            'bitrix:sale.location.selector.search',
            '.default',
            array(),
            false
        );
        ?>
    </div>
        <?php
        $arParams['MESS_ECONOMY'] = Loc::getMessage('ECONOMY_DEFAULT');
        ?>
    <?
    $signer = new Main\Security\Sign\Signer;
    $signedParams = $signer->sign(base64_encode(serialize($arParams)), 'sale.order.ajax');
    $messages = Loc::loadLanguageFile(__FILE__);
    ?>

    <!--	DUPLICATE MOBILE ORDER SAVE BLOCK	-->
    <div id="bx-soa-total-mobile" style="margin-bottom: 6px;"></div>

    <!--	ORDER SAVE BLOCK	-->
    <div id="bx-soa-orderSave">
        <div class="checkbox">
            <?
            if ($arParams['USER_CONSENT'] === 'Y')
            {
                $APPLICATION->IncludeComponent(
                    'bitrix:main.userconsent.request',
                    '',
                    array(
                        'ID' => $arParams['USER_CONSENT_ID'],
                        'IS_CHECKED' => $arParams['USER_CONSENT_IS_CHECKED'],
                        'IS_LOADED' => $arParams['USER_CONSENT_IS_LOADED'],
                        'AUTO_SAVE' => 'N',
                        'SUBMIT_EVENT_NAME' => 'bx-soa-order-save',
                        'REPLACE' => array(
                            'button_caption' => isset($arParams['~MESS_ORDER']) ? $arParams['~MESS_ORDER'] : $arParams['MESS_ORDER'],
                            'fields' => $arResult['USER_CONSENT_PROPERTY_DATA']
                        )
                    )
                );
            }
            ?>
        </div>
        <a href="javascript:void(0)" style="margin: 10px 0" class="pull-right btn btn-default btn-lg hidden-xs" data-save-button="true">
            <?=$arParams['MESS_ORDER']?>
        </a>
    </div>

    <script>
        BX.message(<?=CUtil::PhpToJSObject($messages)?>);

        BX.Sale.OrderAjaxComponent.init({
            result: <?=CUtil::PhpToJSObject($arResult['JS_DATA'])?>,
            locations: <?=CUtil::PhpToJSObject($arResult['LOCATIONS'])?>,
            params: <?=CUtil::PhpToJSObject($arParams)?>,
            signedParamsString: '<?=CUtil::JSEscape($signedParams)?>',
            siteID: '<?=CUtil::JSEscape($component->getSiteId())?>',
            ajaxUrl: '<?=CUtil::JSEscape($component->getPath().'/ajax.php')?>',
            templateFolder: '<?=CUtil::JSEscape($templateFolder)?>',
            propertyValidation: true,
            showWarnings: true,
            pickUpMap: {
                defaultMapPosition: {
                    lat: 55.76,
                    lon: 37.64,
                    zoom: 7
                },
                secureGeoLocation: false,
                geoLocationMaxTime: 5000,
                minToShowNearestBlock: 3,
                nearestPickUpsToShow: 3
            },
            propertyMap: {
                defaultMapPosition: {
                    lat: 55.76,
                    lon: 37.64,
                    zoom: 7
                }
            },
            orderBlockId: 'bx-soa-order',
            authBlockId: 'bx-soa-auth',
            basketBlockId: 'bx-soa-basket',
            regionBlockId: 'bx-soa-region',
            paySystemBlockId: 'bx-soa-paysystem',
            deliveryBlockId: 'bx-soa-delivery',
            pickUpBlockId: 'bx-soa-pickup',
            propsBlockId: 'bx-soa-properties',
            totalBlockId: 'bx-soa-total'
        });
    </script>
    <script>
        <?
        // spike: for children of cities we place this prompt
        $city = \Bitrix\Sale\Location\TypeTable::getList(array('filter' => array('=CODE' => 'CITY'), 'select' => array('ID')))->fetch();
        ?>
        BX.saleOrderAjax.init(<?=CUtil::PhpToJSObject(array(
            'source' => $component->getPath().'/get.php',
            'cityTypeId' => intval($city['ID']),
            'messages' => array(
                'otherLocation' => '--- '.Loc::getMessage('SOA_OTHER_LOCATION'),
                'moreInfoLocation' => '--- '.Loc::getMessage('SOA_NOT_SELECTED_ALT'), // spike: for children of cities we place this prompt
                'notFoundPrompt' => '<div class="-bx-popup-special-prompt">'.Loc::getMessage('SOA_LOCATION_NOT_FOUND').'.<br />'.Loc::getMessage('SOA_LOCATION_NOT_FOUND_PROMPT', array(
                        '#ANCHOR#' => '<a href="javascript:void(0)" class="-bx-popup-set-mode-add-loc">',
                        '#ANCHOR_END#' => '</a>'
                    )).'</div>'
            )
        ))?>);
    </script>
    </div>
</form>
    <?
}
?>
</section>

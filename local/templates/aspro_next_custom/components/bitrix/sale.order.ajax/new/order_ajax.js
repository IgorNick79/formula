BX.namespace('BX.Sale.OrderAjaxComponent');

(function () {
    'use strict';

    /**
     * Show empty default property value to multiple properties without default values
     */
    if (BX.Sale && BX.Sale.Input && BX.Sale.Input.Utils) {
        BX.Sale.Input.Utils.asMultiple = function (value) {
            if (value === undefined || value === null || value === '') {
                return [];
            } else if (value.constructor === Array) {
                var i = 0, length = value.length, val;

                for (; i < length;) {
                    val = value[i];

                    if (val === undefined || val === null || val === '') {
                        value.splice(i, 1);
                        --length;
                    } else {
                        ++i;
                    }
                }

                return value.length ? value : [''];
            } else {
                return [value];
            }
        };
    }

    BX.Sale.OrderAjaxComponent = {

        initializePrimaryFields: function () {
            this.BXFormPosting = false;
            this.regionBlockNotEmpty = false;
            this.locationsInitialized = false;
            this.locations = {};
            this.cleanLocations = {};
            this.locationsTemplate = '';
            this.pickUpMapFocused = false;
            this.options = {};
            this.activeSectionId = '';
            this.firstLoad = true;
            this.initialized = {};
            this.mapsReady = false;
            this.lastSelectedDelivery = 0;
            this.deliveryLocationInfo = {};
            this.deliveryPagination = {};
            this.deliveryCachedInfo = [];
            this.paySystemPagination = {};
            this.validation = {};
            this.hasErrorSection = {};
            this.pickUpPagination = {};
            this.timeOut = {};
            this.isMobile = BX.browser.IsMobile();
            this.isHttps = window.location.protocol === "https:";
            this.orderSaveAllowed = false;
            this.socServiceHiddenNode = false;
        },

        /**
         * Initialization of sale.order.ajax component js
         */
        init: function (parameters) {
            this.initializePrimaryFields();

            this.result = parameters.result || {};
            this.prepareLocations(parameters.locations);
            this.params = parameters.params || {};
            this.signedParamsString = parameters.signedParamsString || '';
            this.siteId = parameters.siteID || '';
            this.ajaxUrl = parameters.ajaxUrl || '';
            this.templateFolder = parameters.templateFolder || '';
            this.defaultBasketItemLogo = this.templateFolder + "/images/product_logo.png";
            this.defaultStoreLogo = this.templateFolder + "/images/pickup_logo.png";
            this.defaultDeliveryLogo = this.templateFolder + "/images/delivery_logo.png";
            this.defaultPaySystemLogo = this.templateFolder + "/images/pay_system_logo.png";

            this.orderBlockNode = BX(parameters.orderBlockId);
            this.totalBlockNode = BX(parameters.totalBlockId);
            this.mobileTotalBlockNode = BX(parameters.totalBlockId + '-mobile');
            this.savedFilesBlockNode = BX('bx-soa-saved-files');
            this.orderSaveBlockNode = BX('bx-soa-orderSave');
            this.mainErrorsNode = BX('bx-soa-main-notifications');

            this.authBlockNode = BX(parameters.authBlockId);
            this.authHiddenBlockNode = BX(parameters.authBlockId + '-hidden');
            this.basketBlockNode = BX(parameters.basketBlockId);
            this.basketHiddenBlockNode = BX(parameters.basketBlockId + '-hidden');
            this.regionBlockNode = BX(parameters.regionBlockId);
            this.regionHiddenBlockNode = BX(parameters.regionBlockId + '-hidden');
            this.paySystemBlockNode = BX(parameters.paySystemBlockId);
            this.paySystemHiddenBlockNode = BX(parameters.paySystemBlockId + '-hidden');
            this.deliveryBlockNode = BX(parameters.deliveryBlockId);
            this.deliveryHiddenBlockNode = BX(parameters.deliveryBlockId + '-hidden');
            this.pickUpBlockNode = BX(parameters.pickUpBlockId);
            this.pickUpHiddenBlockNode = BX(parameters.pickUpBlockId + '-hidden');
            this.propsBlockNode = BX(parameters.propsBlockId);
            this.propsHiddenBlockNode = BX(parameters.propsBlockId + '-hidden');

            if (this.totalBlockNode)
            {
                this.totalInfoBlockNode = this.totalBlockNode.querySelector('.bx-soa-cart-total');
                this.totalGhostBlockNode = this.totalBlockNode.querySelector('.bx-soa-cart-total-ghost');
            }

            this.initOptions();
            this.editOrder();

            $('.btn-confirm').click($.proxy(this.doSaveAction, this));

            //console.log(this);
        },

        bindEvents: function()
        {
            BX.bind(this.orderSaveBlockNode.querySelector('[data-save-button]'), 'click', BX.proxy(this.clickOrderSaveAction, this));
            BX.bind(window, 'scroll', BX.proxy(this.totalBlockScrollCheck, this));
            BX.bind(window, 'resize', BX.throttle(function(){
                this.totalBlockResizeCheck();
                this.alignBasketColumns();
                this.basketBlockScrollCheck();
                this.mapsReady && this.resizeMapContainers();
            }, 50, this));
            BX.addCustomEvent('onDeliveryExtraServiceValueChange', BX.proxy(this.sendRequest, this));
        },

        switchOrderSaveButtons: function(state)
        {
            var orderSaveNode = this.orderSaveBlockNode,
                totalButton = this.totalBlockNode.querySelector('.bx-soa-cart-total-button-container'),
                mobileButton = this.mobileTotalBlockNode.querySelector('.bx-soa-cart-total-button-container'),
                lastState = this.orderSaveBlockNode.style.display == '';

            if (lastState != state)
            {
                if (state)
                {
                    orderSaveNode.style.opacity = 0;
                    orderSaveNode.style.display = '';
                    if (totalButton)
                    {
                        totalButton.style.opacity = 0;
                        totalButton.style.display = '';
                    }
                    if (mobileButton)
                    {
                        mobileButton.style.opacity = 0;
                        mobileButton.style.display = '';
                    }

                    new BX.easing({
                        duration: 500,
                        start: {opacity: 0},
                        finish: {opacity: 100},
                        transition: BX.easing.transitions.linear,
                        step: function(state){
                            orderSaveNode.style.opacity = state.opacity / 100;
                            if (totalButton)
                                totalButton.style.opacity = state.opacity / 100;
                            if (mobileButton)
                                mobileButton.style.opacity = state.opacity / 100;
                        },
                        complete: function(){
                            orderSaveNode.removeAttribute('style');
                            totalButton && totalButton.removeAttribute('style');
                            mobileButton && mobileButton.removeAttribute('style');
                        }
                    }).animate();
                }
                else
                {
                    orderSaveNode.style.display = 'none';
                    if (totalButton)
                        totalButton.setAttribute('style', 'display: none !important');
                    if (mobileButton)
                        mobileButton.setAttribute('style', 'display: none !important');
                }
            }
        },

        editTotalBlock: function()
        {
            if (!this.totalInfoBlockNode || !this.result.TOTAL)
                return;
console.log(this.result.TOTAL)
            var total = this.result.TOTAL,
                priceHtml, params = {},
                discText, valFormatted, i,
                curDelivery, deliveryError, deliveryValue,
                showOrderButton = this.params.SHOW_TOTAL_ORDER_BUTTON === 'Y';

            BX.cleanNode(this.totalInfoBlockNode);

            if (parseFloat(total.ORDER_PRICE) === 0)
            {
                priceHtml = this.params.MESS_PRICE_FREE;
                params.free = true;
            }
            else
            {
                priceHtml = total.ORDER_PRICE_FORMATED;
            }

            if (this.options.showPriceWithoutDiscount)
            {
                priceHtml += '<br><span class="bx-price-old">' + total.PRICE_WITHOUT_DISCOUNT + '</span>';
            }

            this.totalInfoBlockNode.appendChild(this.createTotalUnit(BX.message('SOA_SUM_SUMMARY'), priceHtml, params));

            if (this.options.showOrderWeight)
            {
                this.totalInfoBlockNode.appendChild(this.createTotalUnit(BX.message('SOA_SUM_WEIGHT_SUM'), total.ORDER_WEIGHT_FORMATED));
            }

            if (this.options.showTaxList)
            {
                for (i = 0; i < total.TAX_LIST.length; i++)
                {
                    valFormatted = total.TAX_LIST[i].VALUE_MONEY_FORMATED || '';
                    this.totalInfoBlockNode.appendChild(
                        this.createTotalUnit(
                            total.TAX_LIST[i].NAME + (!!total.TAX_LIST[i].VALUE_FORMATED ? ' ' + total.TAX_LIST[i].VALUE_FORMATED : '') + ':',
                            valFormatted
                        )
                    );
                }
            }

            params = {};
            //curDelivery = this.getSelectedDelivery();
            deliveryError = curDelivery && curDelivery.CALCULATE_ERRORS && curDelivery.CALCULATE_ERRORS.length;

            if (deliveryError)
            {
                deliveryValue = BX.message('SOA_NOT_CALCULATED');
                params.error = deliveryError;
            }
            else
            {
                if (parseFloat(total.DELIVERY_PRICE) === 0)
                {
                    deliveryValue = this.params.MESS_PRICE_FREE;
                    params.free = true;
                }
                else
                {
                    deliveryValue = total.DELIVERY_PRICE_FORMATED;
                }

                if (
                    curDelivery && typeof curDelivery.DELIVERY_DISCOUNT_PRICE !== 'undefined'
                    && parseFloat(curDelivery.PRICE) > parseFloat(curDelivery.DELIVERY_DISCOUNT_PRICE)
                )
                {
                    deliveryValue += '<br><span class="bx-price-old">' + curDelivery.PRICE_FORMATED + '</span>';
                }
            }

            if (this.result.DELIVERY.length && typeof deliveryValue != 'undefined')
            {
                this.totalInfoBlockNode.appendChild(this.createTotalUnit(BX.message('SOA_SUM_DELIVERY'), deliveryValue, params));
            }

            if (this.options.showDiscountPrice)
            {
                discText = this.params.MESS_ECONOMY;
                if (total.DISCOUNT_PERCENT_FORMATED && parseFloat(total.DISCOUNT_PERCENT_FORMATED) > 0)
                    discText += total.DISCOUNT_PERCENT_FORMATED;

                this.totalInfoBlockNode.appendChild(this.createTotalUnit(discText + ':', total.DISCOUNT_PRICE_FORMATED, {highlighted: true}));
            }

            if (this.options.showPayedFromInnerBudget)
            {
                this.totalInfoBlockNode.appendChild(this.createTotalUnit(BX.message('SOA_SUM_IT'), total.ORDER_TOTAL_PRICE_FORMATED));
                this.totalInfoBlockNode.appendChild(this.createTotalUnit(BX.message('SOA_SUM_PAYED'), total.PAYED_FROM_ACCOUNT_FORMATED));
                this.totalInfoBlockNode.appendChild(this.createTotalUnit(BX.message('SOA_SUM_LEFT_TO_PAY'), total.ORDER_TOTAL_LEFT_TO_PAY_FORMATED, {total: true}));
            }
            else
            {
                this.totalInfoBlockNode.appendChild(this.createTotalUnit(BX.message('SOA_SUM_IT'), total.ORDER_TOTAL_PRICE_FORMATED, {total: true}));
            }

            if (parseFloat(total.PAY_SYSTEM_PRICE) >= 0 && this.result.DELIVERY.length)
            {
                this.totalInfoBlockNode.appendChild(this.createTotalUnit(BX.message('SOA_PAYSYSTEM_PRICE'), '~' + total.PAY_SYSTEM_PRICE_FORMATTED));
            }

            /*if (!this.result.SHOW_AUTH)
            {
                this.totalInfoBlockNode.appendChild(
                    BX.create('DIV', {
                        props: {className: 'bx-soa-cart-total-button-container' + (!showOrderButton ? ' visible-xs' : '')},
                        children: [
                            BX.create('A', {
                                props: {
                                    href: 'javascript:void(0)',
                                    className: 'btn btn-default btn-lg btn-order-save'
                                },
                                html: this.params.MESS_ORDER,
                                events: {
                                    click: BX.proxy(this.clickOrderSaveAction, this)
                                }
                            })

                        ]
                    })
                );
            }*/

           // this.editMobileTotalBlock();
        },

        createTotalUnit: function(name, value, params)
        {
            var totalValue, className = 'bx-soa-cart-total-line';

            name = name || '';
            value = value || '';
            params = params || {};

            if (params.error)
            {
                totalValue = [BX.create('A', {
                    props: {className: 'bx-soa-price-not-calc'},
                    html: value,
                    events: {
                        click: BX.delegate(function(){
                            this.animateScrollTo(this.deliveryBlockNode);
                        }, this)
                    }
                })];
            }
            else if (params.free)
            {
                totalValue = [BX.create('SPAN', {
                    props: {className: 'bx-soa-price-free'},
                    html: value
                })];
            }
            else
            {
                totalValue = [value];
            }

            if (params.total)
            {
                className += ' bx-soa-cart-total-line-total';
            }

            if (params.highlighted)
            {
                className += ' bx-soa-cart-total-line-highlighted';
            }

            return BX.create('DIV', {
                props: {className: className},
                children: [
                    BX.create('SPAN', {props: {className: 'bx-soa-cart-t'}, text: name}),
                    BX.create('SPAN', {
                        props: {
                            className: 'bx-soa-cart-d' + (!!params.total && this.options.totalPriceChanged ? ' bx-soa-changeCostSign' : '')
                        },
                        children: totalValue
                    })
                ]
            });
        },

        editMobileTotalBlock: function()
        {
            if (this.result.SHOW_AUTH)
                BX.removeClass(this.mobileTotalBlockNode, 'visible-xs');
            else
                BX.addClass(this.mobileTotalBlockNode, 'visible-xs');

            BX.cleanNode(this.mobileTotalBlockNode);
            this.mobileTotalBlockNode.appendChild(this.totalInfoBlockNode.cloneNode(true));
            BX.bind(this.mobileTotalBlockNode.querySelector('a.bx-soa-price-not-calc'), 'click', BX.delegate(function(){
                this.animateScrollTo(this.deliveryBlockNode);
            }, this));
            BX.bind(this.mobileTotalBlockNode.querySelector('a.btn-order-save'), 'click', BX.proxy(this.clickOrderSaveAction, this));
        },

        clickOrderSaveAction: function(event)
        {
            if (this.isValidForm())
            {
                this.allowOrderSave();

                if (this.params.USER_CONSENT === 'Y' && BX.UserConsent)
                {
                    BX.onCustomEvent('bx-soa-order-save', []);
                }
                else
                {
                    this.doSaveAction();
                }
            }

            return BX.PreventDefault(event);
        },

        totalBlockScrollCheck: function()
        {
            if (!this.totalInfoBlockNode || !this.totalGhostBlockNode)
                return;

            var scrollTop = BX.GetWindowScrollPos().scrollTop,
                ghostTop = BX.pos(this.totalGhostBlockNode).top,
                ghostBottom = BX.pos(this.orderBlockNode).bottom,
                width;

            if (ghostBottom - this.totalBlockNode.offsetHeight < scrollTop + 20)
                BX.addClass(this.totalInfoBlockNode, 'bx-soa-cart-total-bottom');
            else
                BX.removeClass(this.totalInfoBlockNode, 'bx-soa-cart-total-bottom');

            if (scrollTop > ghostTop && !BX.hasClass(this.totalInfoBlockNode, 'bx-soa-cart-total-fixed'))
            {
                width = this.totalInfoBlockNode.offsetWidth;
                BX.addClass(this.totalInfoBlockNode, 'bx-soa-cart-total-fixed');
                this.totalGhostBlockNode.style.paddingTop = this.totalInfoBlockNode.offsetHeight + 'px';
                this.totalInfoBlockNode.style.width = width + 'px';
            }
            else if (scrollTop < ghostTop && BX.hasClass(this.totalInfoBlockNode, 'bx-soa-cart-total-fixed'))
            {
                BX.removeClass(this.totalInfoBlockNode, 'bx-soa-cart-total-fixed');
                this.totalGhostBlockNode.style.paddingTop = 0;
                this.totalInfoBlockNode.style.width = '';
            }
        },

        totalBlockResizeCheck: function()
        {
            if (!this.totalInfoBlockNode || !this.totalGhostBlockNode)
                return;

            if (BX.hasClass(this.totalInfoBlockNode, 'bx-soa-cart-total-fixed'))
                this.totalInfoBlockNode.style.width = this.totalGhostBlockNode.offsetWidth + 'px';
        },

        totalBlockFixFont: function()
        {
            var totalNode = this.totalInfoBlockNode.querySelector('.bx-soa-cart-total-line.bx-soa-cart-total-line-total'),
                buttonNode, target, objList = [];

            if (totalNode)
            {
                target = BX.lastChild(totalNode);
                objList.push({
                    node: target,
                    maxFontSize: 28,
                    smallestValue: false,
                    scaleBy: target.parentNode
                });
            }

            if (this.params.SHOW_TOTAL_ORDER_BUTTON == 'Y')
            {
                buttonNode = this.totalInfoBlockNode.querySelector('.bx-soa-cart-total-button-container');
                if (buttonNode)
                {
                    target = BX.lastChild(buttonNode);
                    objList.push({
                        node: target,
                        maxFontSize: 18,
                        smallestValue: false
                    });
                }
            }

            if (objList.length)
                BX.FixFontSize.init({objList: objList, onAdaptiveResize: true});
        },

        getSelectedDelivery: function()
        {
            var deliveryCheckbox = this.deliveryBlockNode.querySelector('input[type=checkbox][name=DELIVERY_ID]:checked'),
                currentDelivery = false,
                deliveryId, i;

           /* if (!deliveryCheckbox)
                deliveryCheckbox = this.deliveryHiddenBlockNode.querySelector('input[type=checkbox][name=DELIVERY_ID]:checked');*/

            if (!deliveryCheckbox)
                deliveryCheckbox = this.deliveryHiddenBlockNode.querySelector('input[type=hidden][name=DELIVERY_ID]');

            if (deliveryCheckbox)
            {
                deliveryId = deliveryCheckbox.value;

                for (i in this.result.DELIVERY)
                {
                    if (this.result.DELIVERY[i].ID == deliveryId)
                    {
                        currentDelivery = this.result.DELIVERY[i];
                        break;
                    }
                }
            }

            return currentDelivery;
        },

        initOptions: function () {
            this.initPropsListForLocation();

            this.propertyCollection = new BX.Sale.PropertyCollection(BX.merge({publicMode: true}, this.result.ORDER_PROP));
            this.fadedPropertyCollection = new BX.Sale.PropertyCollection(BX.merge({publicMode: true}, this.result.ORDER_PROP));

            if (this.result.TOTAL) {
                let total = this.result.TOTAL;
                this.options.showPriceWithoutDiscount = parseFloat(total.ORDER_PRICE) < parseFloat(total.PRICE_WITHOUT_DISCOUNT_VALUE);
                this.options.showDiscountPrice = total.DISCOUNT_PRICE && parseFloat(total.DISCOUNT_PRICE) > 0;
            }
        },

        prepareLocations: function (locations) {
            this.locations = {};
            this.cleanLocations = {};

            var temporaryLocations,
                i, k, output;

            if (BX.util.object_keys(locations).length) {
                for (i in locations) {
                    if (!locations.hasOwnProperty(i))
                        continue;

                    this.locationsTemplate = locations[i].template || '';
                    temporaryLocations = [];
                    output = locations[i].output;

                    if (output.clean) {
                        this.cleanLocations[i] = BX.processHTML(output.clean, false);
                        delete output.clean;
                    }

                    for (k in output) {
                        if (output.hasOwnProperty(k)) {
                            temporaryLocations.push({
                                output: BX.processHTML(output[k], false),
                                showAlt: locations[i].showAlt,
                                lastValue: locations[i].lastValue,
                                coordinates: locations[i].coordinates || false
                            });
                        }
                    }

                    this.locations[i] = temporaryLocations;
                }
            }
        },

        initPropsListForLocation: function () {
            if (BX.saleOrderAjax && this.result.ORDER_PROP && this.result.ORDER_PROP.properties) {
                var i, k, curProp, attrObj;

                BX.saleOrderAjax.cleanUp();

                for (i = 0; i < this.result.ORDER_PROP.properties.length; i++) {
                    curProp = this.result.ORDER_PROP.properties[i];

                    if (curProp.TYPE == 'LOCATION' && curProp.MULTIPLE == 'Y' && curProp.IS_LOCATION != 'Y') {
                        for (k = 0; k < this.locations[curProp.ID].length; k++) {
                            BX.saleOrderAjax.addPropertyDesc({
                                id: curProp.ID + '_' + k,
                                attributes: {
                                    id: curProp.ID + '_' + k,
                                    type: curProp.TYPE,
                                    valueSource: curProp.SOURCE == 'DEFAULT' ? 'default' : 'form'
                                }
                            });
                        }
                    } else {
                        attrObj = {
                            id: curProp.ID,
                            type: curProp.TYPE,
                            valueSource: curProp.SOURCE == 'DEFAULT' ? 'default' : 'form'
                        };

                        if (!this.deliveryLocationInfo.city && parseInt(curProp.INPUT_FIELD_LOCATION) > 0) {
                            attrObj.altLocationPropId = parseInt(curProp.INPUT_FIELD_LOCATION);
                            this.deliveryLocationInfo.city = curProp.INPUT_FIELD_LOCATION;
                        }

                        if (!this.deliveryLocationInfo.loc && curProp.IS_LOCATION == 'Y')
                            this.deliveryLocationInfo.loc = curProp.ID;

                        if (!this.deliveryLocationInfo.zip && curProp.IS_ZIP == 'Y') {
                            attrObj.isZip = true;
                            this.deliveryLocationInfo.zip = curProp.ID;
                        }

                        BX.saleOrderAjax.addPropertyDesc({
                            id: curProp.ID,
                            attributes: attrObj
                        });
                    }
                }
            }
        },

        getPropertyRowNode: function (property, propsItemsContainer, className, disabled) {
            var propsItemNode = BX.create('LABEL', {props: {className: className}}),
                textHtml = '',
                propertyType = property.getType() || '',
                propertyDesc = property.getDescription() || '',
                label;

            if (disabled) {
                propsItemNode.innerHTML = '<strong>' + BX.util.htmlspecialchars(property.getName()) + ':</strong> ';
            } else {
                //BX.addClass(propsItemNode, "form-group bx-soa-customer-field");

                textHtml += BX.util.htmlspecialchars(property.getName());
                if (propertyDesc.length && propertyType != 'STRING' && propertyType != 'NUMBER' && propertyType != 'DATE')
                    textHtml += ' <small>(' + BX.util.htmlspecialchars(propertyDesc) + ')</small>';

                if (property.isRequired())
                    textHtml += '*';

                label = BX.create('SPAN', {
                    props: {className: 'text-transform-uppercase'},
                    html: textHtml
                });
                propsItemNode.setAttribute('data-property-id-row', property.getId());
                propsItemNode.appendChild(label);
            }

            switch (propertyType) {
                case 'LOCATION':
                    this.insertLocationProperty(property, propsItemNode, disabled);
                    break;
                case 'DATE':
                    this.insertDateProperty(property, propsItemNode, disabled);
                    break;
                case 'FILE':
                    this.insertFileProperty(property, propsItemNode, disabled);
                    break;
                case 'STRING':
                    this.insertStringProperty(property, propsItemNode, disabled);
                    break;
                case 'ENUM':
                    this.insertEnumProperty(property, propsItemNode, disabled);
                    break;
                case 'Y/N':
                    this.insertYNProperty(property, propsItemNode, disabled);
                    break;
                case 'NUMBER':
                    this.insertNumberProperty(property, propsItemNode, disabled);
            }

            propsItemsContainer.appendChild(propsItemNode);
        },

        insertDateProperty: function(property, propsItemNode, disabled)
        {
            var prop, dateInputs, values, i,
                propContainer, inputText;

            if (disabled)
            {
                prop = this.propsHiddenBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');
                if (prop)
                {
                    values = [];
                    dateInputs = prop.querySelectorAll('input[type=text]');

                    for (i = 0; i < dateInputs.length; i++)
                        if (dateInputs[i].value && dateInputs[i].value.length)
                            values.push(dateInputs[i].value);

                    propsItemNode.innerHTML += this.valuesToString(values);
                }
            }
            else
            {
                propContainer = BX.create('DIV', {props: {className: 'soa-property-container'}});
                property.appendTo(propContainer);
                propsItemNode.appendChild(propContainer);
                inputText = propContainer.querySelectorAll('input[type=text]');

                for (i = 0; i < inputText.length; i++)
                    this.alterDateProperty(property.getSettings(), inputText[i]);

                this.alterProperty(property.getSettings(), propContainer);
                this.bindValidation(property.getId(), propContainer);
            }
        },

        insertFileProperty: function(property, propsItemNode, disabled)
        {
            var prop, fileLinks, values, i, html,
                saved, propContainer;

            if (disabled)
            {
                prop = this.propsHiddenBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');
                if (prop)
                {
                    values = [];
                    fileLinks = prop.querySelectorAll('a');

                    for (i = 0; i < fileLinks.length; i++)
                    {
                        html = fileLinks[i].innerHTML;
                        if (html.length)
                            values.push(html);
                    }

                    propsItemNode.innerHTML += this.valuesToString(values);
                }
            }
            else
            {
                saved = this.savedFilesBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');
                if (saved)
                    propContainer = saved.querySelector('div.soa-property-container');

                if (propContainer)
                    propsItemNode.appendChild(propContainer);
                else
                {
                    propContainer = BX.create('DIV', {props: {className: 'soa-property-container'}});
                    property.appendTo(propContainer);
                    propsItemNode.appendChild(propContainer);
                    this.alterProperty(property.getSettings(), propContainer);
                }
            }
        },

        insertStringProperty: function(property, propsItemNode, disabled)
        {
            var prop, inputs, values, i, propContainer;

            if (disabled)
            {
                prop = this.propsHiddenBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');
                if (prop)
                {
                    values = [];
                    inputs = prop.querySelectorAll('input[type=text]');
                    if (inputs.length == 0)
                        inputs = prop.querySelectorAll('textarea');

                    if (inputs.length)
                    {
                        for (i = 0; i < inputs.length; i++)
                        {
                            if (inputs[i].value.length)
                                values.push(inputs[i].value);
                        }
                    }

                    propsItemNode.innerHTML += this.valuesToString(values);
                }
            }
            else
            {
                propContainer = BX.create('DIV', {props: {className: 'soa-property-container'}});
                property.appendTo(propContainer);
                propsItemNode.appendChild(propContainer);
                this.alterProperty(property.getSettings(), propContainer);
                this.bindValidation(property.getId(), propContainer);
            }
        },

        insertEnumProperty: function(property, propsItemNode, disabled)
        {
            var prop, inputs, values, i, propContainer;

            if (disabled)
            {
                prop = this.propsHiddenBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');
                if (prop)
                {
                    values = [];
                    inputs = prop.querySelectorAll('input[type=radio]');
                    if (inputs.length)
                    {
                        for (i = 0; i < inputs.length; i++)
                        {
                            if (inputs[i].checked)
                                values.push(inputs[i].nextSibling.nodeValue);
                        }
                    }
                    inputs = prop.querySelectorAll('option');
                    if (inputs.length)
                    {
                        for (i = 0; i < inputs.length; i++)
                        {
                            if (inputs[i].selected)
                                values.push(inputs[i].innerHTML);
                        }
                    }

                    propsItemNode.innerHTML += this.valuesToString(values);
                }
            }
            else
            {
                propContainer = BX.create('DIV', {props: {className: 'soa-property-container'}});
                property.appendTo(propContainer);
                propsItemNode.appendChild(propContainer);
                this.bindValidation(property.getId(), propContainer);
            }
        },

        insertYNProperty: function(property, propsItemNode, disabled)
        {
            var prop, inputs, values, i, propContainer;

            if (disabled)
            {
                prop = this.propsHiddenBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');
                if (prop)
                {
                    values = [];
                    inputs = prop.querySelectorAll('input[type=checkbox]');

                    for (i = 0; i < inputs.length; i+=2)
                        values.push(inputs[i].checked ? BX.message('SOA_YES') : BX.message('SOA_NO'));

                    propsItemNode.innerHTML += this.valuesToString(values);
                }
            }
            else
            {
                propContainer = BX.create('DIV', {props: {className: 'soa-property-container'}});
                property.appendTo(propContainer);
                propsItemNode.appendChild(propContainer);
                this.alterProperty(property.getSettings(), propContainer);
                this.bindValidation(property.getId(), propContainer);
            }
        },

        alterDateProperty: function(settings, inputText)
        {
            var parentNode = BX.findParent(inputText, {tagName: 'DIV'}),
                addon;

            BX.addClass(parentNode, 'input-group');
            addon = BX.create('DIV', {
                props: {className: 'input-group-addon'},
                children: [BX.create('I', {props: {className: 'bx-calendar'}})]
            });
            BX.insertAfter(addon, inputText);
            BX.remove(parentNode.querySelector('input[type=button]'));
            BX.bind(addon, 'click', BX.delegate(function(e){
                var target = e.target || e.srcElement,
                    parentNode = BX.findParent(target, {tagName: 'DIV', className: 'input-group'});

                BX.calendar({
                    node: parentNode.querySelector('.input-group-addon'),
                    field: parentNode.querySelector('input[type=text]').name,
                    form: '',
                    bTime: settings.TIME == 'Y',
                    bHideTime: false
                });
            }, this));
        },

        bindValidation: function(id, propContainer)
        {
            if (!this.validation.properties || !this.validation.properties[id])
                return;

            var arProperty = this.validation.properties[id],
                data = this.getValidationData(arProperty, propContainer),
                i, k;

            if (data && data.inputs && data.action)
            {
                for (i = 0; i < data.inputs.length; i++)
                {
                    if (BX.type.isElementNode(data.inputs[i]))
                        BX.bind(data.inputs[i], data.action, BX.delegate(function(){
                            this.isValidProperty(data);
                        }, this));
                    else
                        for (k = 0; k < data.inputs[i].length; k++)
                            BX.bind(data.inputs[i][k], data.action, BX.delegate(function(){
                                this.isValidProperty(data);
                            }, this));
                }
            }
        },

        insertNumberProperty: function(property, propsItemNode, disabled)
        {
            var prop, inputs, values, i, propContainer;

            if (disabled)
            {
                prop = this.propsHiddenBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');
                if (prop)
                {
                    values = [];
                    inputs = prop.querySelectorAll('input[type=text]');

                    for (i = 0; i < inputs.length; i++)
                        if (inputs[i].value.length)
                            values.push(inputs[i].value);

                    propsItemNode.innerHTML += this.valuesToString(values);
                }
            }
            else
            {
                propContainer = BX.create('DIV', {props: {className: 'soa-property-container'}});
                property.appendTo(propContainer);
                propsItemNode.appendChild(propContainer);
                this.alterProperty(property.getSettings(), propContainer);
                this.bindValidation(property.getId(), propContainer);
            }
        },

        insertLocationProperty: function (property, propsItemNode, disabled) {
            var propRow, propNodes, locationString, currentLocation, insertedLoc, propContainer, i, k, values = [];

            if (property.getId() in this.locations) {
                if (disabled) {
                    propRow = this.propsHiddenBlockNode.querySelector('[data-property-id-row="' + property.getId() + '"]');
                    if (propRow) {
                        propNodes = propRow.querySelectorAll('div.bx-soa-loc');
                        for (i = 0; i < propNodes.length; i++) {
                            locationString = this.getLocationString(propNodes[i]);
                            values.push(locationString.length ? BX.util.htmlspecialchars(locationString) : BX.message('SOA_NOT_SELECTED'));
                        }
                    }
                    propsItemNode.innerHTML += values.join('<br>');
                } else {
                    propContainer = BX.create('DIV', {props: {className: 'soa-property-container'}});
                    propRow = this.locations[property.getId()];
                    for (i = 0; i < propRow.length; i++) {
                        currentLocation = propRow[i] ? propRow[i].output : {};
                        insertedLoc = BX.create('DIV', {props: {className: 'bx-soa-loc'}, html: currentLocation.HTML});

                        if (property.isMultiple())
                            insertedLoc.style.marginBottom = this.locationsTemplate == 'search' ? '5px' : '20px';

                        propContainer.appendChild(insertedLoc);

                        for (k in currentLocation.SCRIPT) {
                            if (currentLocation.SCRIPT.hasOwnProperty(k))
                                BX.evalGlobal(currentLocation.SCRIPT[k].JS);
                        }
                    }

                    if (property.isMultiple()) {
                        propContainer.appendChild(
                            BX.create('DIV', {
                                attrs: {'data-prop-id': property.getId()},
                                props: {className: 'btn btn-sm btn-primary'},
                                text: BX.message('ADD_DEFAULT'),
                                events: {
                                    click: BX.proxy(this.addLocationProperty, this)
                                }
                            })
                        );
                    }

                    propsItemNode.appendChild(propContainer);
                }
            }
        },

        addLocationProperty: function (e) {
            var target = e.target || e.srcElement,
                propId = target.getAttribute('data-prop-id'),
                lastProp = BX.previousSibling(target),
                insertedLoc, k, input, index = 0,
                prefix = 'sls-',
                randomStr = BX.util.getRandomString(5);

            if (BX.hasClass(lastProp, 'bx-soa-loc')) {
                if (this.locationsTemplate == 'search') {
                    input = lastProp.querySelector('input[type=text][class=dropdown-field]');
                    if (input)
                        index = parseInt(input.name.substring(input.name.indexOf('[') + 1, input.name.indexOf(']'))) + 1;
                } else {
                    input = lastProp.querySelectorAll('input[type=hidden]');
                    if (input.length) {
                        input = input[input.length - 1];
                        index = parseInt(input.name.substring(input.name.indexOf('[') + 1, input.name.indexOf(']'))) + 1;
                    }
                }
            }

            if (this.cleanLocations[propId]) {
                insertedLoc = BX.create('DIV', {
                    props: {className: 'bx-soa-loc'},
                    style: {marginBottom: this.locationsTemplate == 'search' ? '5px' : '20px'},
                    html: this.cleanLocations[propId].HTML.split('#key#').join(index).replace(/sls-\d{5}/g, prefix + randomStr)
                });
                target.parentNode.insertBefore(insertedLoc, target);

                BX.saleOrderAjax.addPropertyDesc({
                    id: propId + '_' + index,
                    attributes: {
                        id: propId + '_' + index,
                        type: 'LOCATION',
                        valueSource: 'form'
                    }
                });


                for (k in this.cleanLocations[propId].SCRIPT)
                    if (this.cleanLocations[propId].SCRIPT.hasOwnProperty(k))
                        BX.evalGlobal(this.cleanLocations[propId].SCRIPT[k].JS.split('_key__').join('_' + index).replace(/sls-\d{5}/g, prefix + randomStr));

                BX.saleOrderAjax.initDeferredControl();
            }
        },

        insertStringProperty: function (property, propsItemNode, disabled) {
            var prop, inputs, values, i, propContainer;

            if (disabled) {
                prop = this.propsHiddenBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');
                if (prop) {
                    values = [];
                    inputs = prop.querySelectorAll('input[type=text]');
                    if (inputs.length == 0)
                        inputs = prop.querySelectorAll('textarea');

                    if (inputs.length) {
                        for (i = 0; i < inputs.length; i++) {
                            if (inputs[i].value.length)
                                values.push(inputs[i].value);
                        }
                    }

                    propsItemNode.innerHTML += this.valuesToString(values);
                }
            } else {
                property.appendTo(propsItemNode);

                $(propsItemNode).find('input').addClass('step__input');

                let settings = property.getSettings();

                if (settings.IS_PHONE == 'Y') {
                    $(propsItemNode).find('input').attr('placeholder', '+7 (___) ___-__-__');
                } else {
                    $(propsItemNode).find('input').attr('placeholder', 'Введите ' + property.getName());
                }


                /*
                propContainer = BX.create('DIV', {props: {className: 'soa-property-container'}});
                property.appendTo(propContainer);
                propsItemNode.appendChild(propContainer);
                this.alterProperty(property.getSettings(), propContainer);
                this.bindValidation(property.getId(), propContainer);
                 */
            }
        },

        valuesToString: function(values)
        {
            var str = values.join(', ');

            return str.length ? BX.util.htmlspecialchars(str) : BX.message('SOA_NOT_SELECTED');
        },

        alterProperty: function(settings, propContainer)
        {
            var divs = BX.findChildren(propContainer, {tagName: 'DIV'}),
                i, textNode, inputs, del, add,
                fileInputs, accepts, fileTitles;

            if (divs && divs.length)
            {
                for (i = 0; i < divs.length; i++)
                {
                    divs[i].style.margin = '5px 0';
                }
            }

            textNode = propContainer.querySelector('input[type=text]');
            if (!textNode)
                textNode = propContainer.querySelector('textarea');

            if (textNode)
            {
                textNode.id = 'soa-property-' + settings.ID;
                if (settings.IS_ADDRESS == 'Y')
                    textNode.setAttribute('autocomplete', 'address');
                if (settings.IS_EMAIL == 'Y')
                    textNode.setAttribute('autocomplete', 'email');
                if (settings.IS_PAYER == 'Y')
                    textNode.setAttribute('autocomplete', 'name');
                if (settings.IS_PHONE == 'Y')
                    textNode.setAttribute('autocomplete', 'tel');

                if (settings.PATTERN && settings.PATTERN.length)
                {
                    textNode.removeAttribute('pattern');
                }
            }

            inputs = propContainer.querySelectorAll('input[type=text]');
            for (i = 0; i < inputs.length; i++)
            {
                inputs[i].placeholder = settings.DESCRIPTION;
                BX.addClass(inputs[i], 'form-control bx-soa-customer-input bx-ios-fix');
            }

            inputs = propContainer.querySelectorAll('select');
            for (i = 0; i < inputs.length; i++)
                BX.addClass(inputs[i], 'form-control');

            inputs = propContainer.querySelectorAll('textarea');
            for (i = 0; i < inputs.length; i++)
            {
                inputs[i].placeholder = settings.DESCRIPTION;
                BX.addClass(inputs[i], 'form-control bx-ios-fix');
            }

            del = propContainer.querySelectorAll('label');
            for (i = 0; i < del.length; i++)
                BX.remove(del[i]);

            if (settings.TYPE == 'FILE')
            {
                if (settings.ACCEPT && settings.ACCEPT.length)
                {
                    fileInputs = propContainer.querySelectorAll('input[type=file]');
                    accepts = this.getFileAccepts(settings.ACCEPT);
                    for (i = 0; i < fileInputs.length; i++)
                        fileInputs[i].setAttribute('accept', accepts);
                }

                fileTitles = propContainer.querySelectorAll('a');
                for (i = 0; i < fileTitles.length; i++)
                {
                    BX.bind(fileTitles[i], 'click', function(e){
                        var target = e.target || e.srcElement,
                            fileInput = target && target.nextSibling && target.nextSibling.nextSibling;

                        if (fileInput)
                            BX.fireEvent(fileInput, 'change');
                    });
                }
            }

            add = propContainer.querySelectorAll('input[type=button]');
            for (i = 0; i < add.length; i++)
            {
                BX.addClass(add[i], 'btn btn-default btn-sm');

                if (settings.MULTIPLE == 'Y' && i == add.length - 1)
                    continue;

                if (settings.TYPE == 'FILE')
                {
                    BX.prepend(add[i], add[i].parentNode);
                    add[i].style.marginRight = '10px';
                }
            }

            if (add.length)
            {
                add = add[add.length - 1];
                BX.bind(add, 'click', BX.delegate(function(e){
                    var target = e.target || e.srcElement,
                        targetContainer = BX.findParent(target, {tagName: 'div', className: 'soa-property-container'}),
                        del = targetContainer.querySelector('label'),
                        add = targetContainer.querySelectorAll('input[type=button]'),
                        textInputs = targetContainer.querySelectorAll('input[type=text]'),
                        textAreas = targetContainer.querySelectorAll('textarea'),
                        divs = BX.findChildren(targetContainer, {tagName: 'DIV'});

                    var i, fileTitles, fileInputs, accepts;

                    if (divs && divs.length)
                    {
                        for (i = 0; i < divs.length; i++)
                        {
                            divs[i].style.margin = '5px 0';
                        }
                    }

                    this.bindValidation(settings.ID, targetContainer);

                    if (add.length && add[add.length - 2])
                    {
                        BX.prepend(add[add.length - 2], add[add.length - 2].parentNode);
                        add[add.length - 2].style.marginRight = '10px';
                        BX.addClass(add[add.length - 2], 'btn btn-default btn-sm');
                    }

                    del && BX.remove(del);
                    if (textInputs.length)
                    {
                        textInputs[textInputs.length - 1].placeholder = settings.DESCRIPTION;
                        BX.addClass(textInputs[textInputs.length - 1], 'form-control bx-soa-customer-input bx-ios-fix');
                        if (settings.TYPE == 'DATE')
                            this.alterDateProperty(settings, textInputs[textInputs.length - 1]);

                        if (settings.PATTERN && settings.PATTERN.length)
                            textInputs[textInputs.length - 1].removeAttribute('pattern');
                    }

                    if (textAreas.length)
                    {
                        textAreas[textAreas.length - 1].placeholder = settings.DESCRIPTION;
                        BX.addClass(textAreas[textAreas.length - 1], 'form-control bx-ios-fix');
                    }

                    if (settings.TYPE == 'FILE')
                    {
                        if (settings.ACCEPT && settings.ACCEPT.length)
                        {
                            fileInputs = propContainer.querySelectorAll('input[type=file]');
                            accepts = this.getFileAccepts(settings.ACCEPT);
                            for (i = 0; i < fileInputs.length; i++)
                                fileInputs[i].setAttribute('accept', accepts);
                        }

                        fileTitles = targetContainer.querySelectorAll('a');
                        BX.bind(fileTitles[fileTitles.length - 1], 'click', function(e){
                            var target = e.target || e.srcElement,
                                fileInput = target && target.nextSibling && target.nextSibling.nextSibling;

                            if (fileInput)
                                setTimeout(function(){BX.fireEvent(fileInput, 'change');}, 10);
                        });
                    }
                }, this));
            }
        },

        editOrder: function () {
            this.orderSaveBlockNode.style.display = this.result.SHOW_AUTH ? 'none' : '';
            this.mobileTotalBlockNode.style.display = this.result.SHOW_AUTH ? 'none' : '';

            let i, property, html;

            $(this.propsBlockNode).find('.step__fields__item').remove();

            let propsItemsContainer = this.propsBlockNode.querySelector('.step__fields');

            let propsIterator = BX.Sale.OrderAjaxComponent.propertyCollection.getIterator();

            while (property = propsIterator()) {
                if (
                    this.deliveryLocationInfo.loc == property.getId()
                    || this.deliveryLocationInfo.zip == property.getId()
                    || this.deliveryLocationInfo.city == property.getId()
                )
                    continue;

                let settings = property.getSettings();

                if (settings.IS_ADDRESS == 'Y')
                    continue;

                this.getPropertyRowNode(property, propsItemsContainer, 'step__fields__item', false);

                if (settings.IS_PROFILE_NAME == 'Y')
                {
                    this.setInputFilter(propsItemsContainer.querySelector('input[name="ORDER_PROP_'+settings.ID+'"]'), function(value) {
                        return /^[a-z\u0430-\u044f\s]*$/ig.test(value); });
                }

                if (settings.IS_PHONE == 'Y')
                {
                    //this.setInputFilter(propsItemsContainer.querySelector('input[name="ORDER_PROP_'+settings.ID+'"]'), function(value) {
                      //  return /^-?\d*$/.test(value); });
                }
            }

            $(this.deliveryBlockNode).find('.step__toggles .step__toggles__item').remove();

            this.result.DELIVERY = this.getDeliverySortedArray(this.result.DELIVERY);

            for (i = 0; i < this.result.DELIVERY.length; i++) {
                let delivery = this.result.DELIVERY[i];
                // let logo = delivery.LOGOTIP.SRC || this.defaultDeliveryLogo;

                html = $('<label class="step__toggles__item' + (delivery.CHECKED == 'Y' ? ' active' : '') + '">\n' +
                    '                <input type="radio" name="DELIVERY_ID" class="toggle-radio" value="' + delivery.ID + '" ' + (delivery.CHECKED == 'Y' ? ' checked' : '') + '>\n' +
                    '                <span class="step__toggles__item__toggle"></span>\n' +
                    // '                <img class="step__toggles__item__icon" src="' + logo + '" width="47" alt="' + delivery.NAME + '">\n' +
                    '                <span class="text">\n' +
                    '                      <span class="title">' + delivery.NAME + '</span>\n' +
                    '                      <span class="desc">' + delivery.DESCRIPTION + '</span>\n' +
                    '                      <span class="price">' + (delivery.PRICE_FORMATED ? delivery.PRICE_FORMATED : '') + '</span>\n' +
                                           (delivery.ID == '33' ? '<span class="bx-soa-pp-company-desc"></span>\n' : '') +
                    '                 </span>\n' +
                    // (delivery.ID == '33' ? '<div class="bx-soa-pp-company-desc"></div>\n' : '') +
                    '      </label>');

                html.find('input').change($.proxy(this.deliveryChange, this));

                $(this.deliveryBlockNode).find('.step__toggles').append(html);
            }

            /*
            this.getPersonTypeControl(regionNodeCol);

            this.getProfilesControl(regionNodeCol);
             */

            $(this.deliveryBlockNode.querySelector('.step__fields')).html('');
            $(this.deliveryBlockNode.querySelector('.step__fields2')).html('');

            this.getDeliveryLocationInput(this.deliveryBlockNode.querySelector('.step__fields'));

            propsIterator = BX.Sale.OrderAjaxComponent.propertyCollection.getIterator();

            while (property = propsIterator()) {
                if (
                    this.deliveryLocationInfo.loc == property.getId()
                    || this.deliveryLocationInfo.zip == property.getId()
                    || this.deliveryLocationInfo.city == property.getId()
                )
                    continue;

                let settings = property.getSettings();

                if (settings.IS_ADDRESS == 'Y') {
                    this.getPropertyRowNode(property, this.deliveryBlockNode.querySelector('.step__fields2'), 'field-select-label', false);
                }
            }

            $(this.deliveryBlockNode).find('textarea').addClass('ordering-textarea customize-35');


            $(this.paySystemBlockNode).find('.step__toggles label').remove();

            for (i = 0; i < this.result.PAY_SYSTEM.length; i++) {

                let paySystem = this.result.PAY_SYSTEM[i];
                // let logo = paySystem.PSA_LOGOTIP.SRC || this.defaultPaySystemLogo;

                html = $('            <label class="step__toggles__item'+(paySystem.CHECKED == 'Y' ? ' active' : '')+'">\n' +
                    '                <input type="radio" name="PAY_SYSTEM_ID" class="toggle-radio" value="'+paySystem.ID+'"'+(paySystem.CHECKED == 'Y' ? ' checked' : '')+'>\n' +
                    '                <span class="step__toggles__item__toggle"></span>\n' +
                    // '                <img class="step__toggles__item__icon" src="'+logo+'" width="50" alt="'+paySystem.NAME+'">\n' +
                    '                <span class="text">\n' +
                    '                        <span class="title">'+paySystem.NAME+'</span>\n' +
                    '                        <span class="desc">'+paySystem.DESCRIPTION+'</span>\n' +
                    '                    </span>\n' +
                    '            </label>\n');

                html.find('input').change($.proxy(this.paySystemChange, this));

                $(this.paySystemBlockNode).find('.step__toggles').append(html);
            }

            this.editTotalBlock();
        },

        getDeliveryLocationInput: function (node) {
            let currentProperty, locationId, altId, location, k, altProperty,
                labelHtml, currentLocation, insertedLoc,
                labelTextHtml, label, input, altNode;

            for (k in this.result.ORDER_PROP.properties) {
                if (this.result.ORDER_PROP.properties.hasOwnProperty(k)) {
                    currentProperty = this.result.ORDER_PROP.properties[k];
                    if (currentProperty.IS_LOCATION == 'Y') {
                        locationId = currentProperty.ID;
                        altId = parseInt(currentProperty.INPUT_FIELD_LOCATION);
                        break;
                    }
                }
            }

            location = this.locations[locationId];
            if (location && location[0] && location[0].output) {
                currentLocation = location[0].output;

                labelHtml = '            <label class="field-select-label" for="soa-property-' + parseInt(locationId) + '">\n' +
                    '                <span class="text-transform-uppercase еуые">' + BX.util.htmlspecialchars(currentProperty.NAME) + '</span>\n' +
                    currentLocation.HTML +
                    '            </label>\n';

                insertedLoc = BX.create('DIV', {
                    attrs: {'data-property-id-row': locationId},
                    props: {className: 'step__fields__item'},
                    //!!!!!
                    style: {visibility: 'hidden'},
                    html: labelHtml
                });
                node.appendChild(insertedLoc);
                node.appendChild(BX.create('INPUT', {
                    props: {
                        type: 'hidden',
                        name: 'RECENT_DELIVERY_VALUE',
                        value: location[0].lastValue
                    }
                }));

                for (k in currentLocation.SCRIPT)
                    if (currentLocation.SCRIPT.hasOwnProperty(k))
                        BX.evalGlobal(currentLocation.SCRIPT[k].JS);

                if (location && location[0] && location[0].showAlt && altId > 0) {
                    for (k in this.result.ORDER_PROP.properties) {
                        if (parseInt(this.result.ORDER_PROP.properties[k].ID) == altId) {
                            altProperty = this.result.ORDER_PROP.properties[k];
                            break;
                        }
                    }
                }

                this.getZipLocationInput(node);

                if (altProperty) {
                    altNode = BX.create('LABEL', {
                        attrs: {'data-property-id-row': altProperty.ID, for: 'altProperty'},
                        props: {className: "step__fields__item"}
                    });

                    labelTextHtml = BX.util.htmlspecialchars(altProperty.NAME);
                    labelTextHtml += altProperty.REQUIRED == 'Y' ? '*' : '';

                    label = BX.create('SPAN', {
                        props: {className: 'text-transform-uppercase'},
                        html: labelTextHtml
                    });

                    input = BX.create('INPUT', {
                        props: {
                            id: 'altProperty',
                            type: 'text',
                            placeholder: altProperty.DESCRIPTION,
                            autocomplete: 'city',
                            className: 'step__input',
                            name: 'ORDER_PROP_' + altProperty.ID,
                            value: altProperty.VALUE
                        }
                    });

                    altNode.appendChild(label);
                    altNode.appendChild(input);
                    node.appendChild(altNode);

                    //this.bindValidation(altProperty.ID, altNode);
                }

                if (location && location[0]) {
                    /*
                    node.appendChild(
                        BX.create('DIV', {
                            props: {className: 'bx-soa-reference'},
                            html: this.params.MESS_REGION_REFERENCE
                        })
                    );
                     */
                }

            }

        },


        deliveryChange: function () {
            this.sendRequest();
        },

        paySystemChange: function() {
            this.sendRequest();
        },

        getDeliverySortedArray: function (objDelivery) {
            var deliveries = [],
                problemDeliveries = [],
                sortFunc = function (a, b) {
                    var sort = parseInt(a.SORT) - parseInt(b.SORT);
                    if (sort === 0) {
                        return a.OWN_NAME.toLowerCase() > b.OWN_NAME.toLowerCase()
                            ? 1
                            : (a.OWN_NAME.toLowerCase() < b.OWN_NAME.toLowerCase() ? -1 : 0);
                    } else {
                        return sort;
                    }
                },
                k;

            for (k in objDelivery) {
                if (objDelivery.hasOwnProperty(k)) {
                    if (this.params.SHOW_NOT_CALCULATED_DELIVERIES === 'L' && objDelivery[k].CALCULATE_ERRORS) {
                        problemDeliveries.push(objDelivery[k]);
                    } else {
                        deliveries.push(objDelivery[k]);
                    }
                }
            }

            deliveries.sort(sortFunc);
            problemDeliveries.sort(sortFunc);

            return deliveries.concat(problemDeliveries);
        },

        sendRequest: function (action, actionData) {
            var form;

            if (!this.startLoader())
                return;

            this.firstLoad = false;

            action = BX.type.isNotEmptyString(action) ? action : 'refreshOrderAjax';

            var eventArgs = {
                action: action,
                actionData: actionData,
                cancel: false
            };
            BX.Event.EventEmitter.emit('BX.Sale.OrderAjaxComponent:onBeforeSendRequest', eventArgs);
            if (eventArgs.cancel) {
                this.endLoader();
                return;
            }

            if (action === 'saveOrderAjax') {
                form = BX('bx-soa-order-form');
                if (form) {
                    form.querySelector('input[type=hidden][name=sessid]').value = BX.bitrix_sessid();
                }

                BX.ajax.submitAjax(
                    BX('bx-soa-order-form'),
                    {
                        url: this.ajaxUrl,
                        method: 'POST',
                        dataType: 'json',
                        data: {
                            via_ajax: 'Y',
                            action: 'saveOrderAjax',
                            sessid: BX.bitrix_sessid(),
                            SITE_ID: this.siteId,
                            signedParamsString: this.signedParamsString
                        },
                        onsuccess: BX.proxy(this.saveOrderWithJson, this),
                        onfailure: BX.proxy(this.handleNotRedirected, this)
                    }
                );
            } else {
                BX.ajax({
                    method: 'POST',
                    dataType: 'json',
                    url: this.ajaxUrl,
                    data: this.getData(eventArgs.action, eventArgs.actionData),
                    onsuccess: BX.delegate(function (result) {
                        if (result.redirect && result.redirect.length)
                            document.location.href = result.redirect;

                        this.saveFiles();
                        switch (eventArgs.action) {
                            case 'refreshOrderAjax':
                                this.refreshOrder(result);
                                break;
                            case 'confirmSmsCode':
                            case 'showAuthForm':
                                this.firstLoad = true;
                                this.refreshOrder(result);
                                break;
                            case 'enterCoupon':
                                if (result && result.order) {
                                    this.deliveryCachedInfo = [];
                                    this.refreshOrder(result);
                                } else {
                                    this.addCoupon(result);
                                }

                                break;
                            case 'removeCoupon':
                                if (result && result.order) {
                                    this.deliveryCachedInfo = [];
                                    this.refreshOrder(result);
                                } else {
                                    this.removeCoupon(result);
                                }

                                break;
                        }
                        BX.cleanNode(this.savedFilesBlockNode);
                        this.endLoader();
                    }, this),
                    onfailure: BX.delegate(function () {
                        this.endLoader();
                    }, this)
                });
            }
        },

        /**
         * Showing loader image with overlay.
         */
        startLoader: function () {
            if (this.BXFormPosting === true)
                return false;

            this.BXFormPosting = true;

            if (!this.loadingScreen) {
                this.loadingScreen = new BX.PopupWindow('loading_screen', null, {
                    overlay: {backgroundColor: 'white', opacity: 1},
                    events: {
                        onAfterPopupShow: BX.delegate(function () {
                            BX.cleanNode(this.loadingScreen.popupContainer);
                            BX.removeClass(this.loadingScreen.popupContainer, 'popup-window');
                            this.loadingScreen.popupContainer.appendChild(
                                BX.create('IMG', {props: {src: this.templateFolder + '/images/loader.gif'}})
                            );
                            this.loadingScreen.popupContainer.removeAttribute('style');
                            this.loadingScreen.popupContainer.style.display = 'block';
                        }, this)
                    }
                });
                BX.addClass(this.loadingScreen.overlay.element, 'bx-step-opacity');
            }

            this.loadingScreen.overlay.element.style.opacity = '0';
            this.loadingScreen.show();
            this.loadingScreen.overlay.element.style.opacity = '0.6';

            return true;
        },

        /**
         * Hiding loader image with overlay.
         */
        endLoader: function () {
            this.BXFormPosting = false;

            if (this.loadingScreen && this.loadingScreen.isShown()) {
                this.loadingScreen.close();
            }
        },

        getData: function (action, actionData) {
            var data = {
                order: this.getAllFormData(),
                sessid: BX.bitrix_sessid(),
                via_ajax: 'Y',
                SITE_ID: this.siteId,
                signedParamsString: this.signedParamsString
            };

            data[this.params.ACTION_VARIABLE] = action;

            if (action === 'enterCoupon' || action === 'removeCoupon')
                data.coupon = actionData;

            return data;
        },

        getAllFormData: function () {
            var form = BX('bx-soa-order-form'),
                prepared = BX.ajax.prepareForm(form),
                i;

            for (i in prepared.data) {
                if (prepared.data.hasOwnProperty(i) && i == '') {
                    delete prepared.data[i];
                }
            }

            return !!prepared && prepared.data ? prepared.data : {};
        },

        refreshOrder: function (result) {
            if (result.error) {
                this.showError(this.mainErrorsNode, result.error);
                this.animateScrollTo(this.mainErrorsNode, 800, 20);
            } else if (result.order.SHOW_AUTH) {
                var animation;

                if (
                    (result.order.OK_MESSAGE && result.order.OK_MESSAGE.length)
                    || (result.order.SMS_AUTH && result.order.SMS_AUTH.TYPE === 'OK')
                ) {
                    animation = 'bx-step-good';
                } else {
                    animation = 'bx-step-bad';
                }

                this.addAnimationEffect(this.authBlockNode, animation);
                BX.merge(this.result, result.order);
                this.editAuthBlock();
                this.showAuthBlock();
                this.showErrors(result.order.ERROR, false);
                this.animateScrollTo(this.authBlockNode);
            } else {
                this.isPriceChanged(result);

                if (this.activeSectionId !== this.deliveryBlockNode.id)
                    this.deliveryCachedInfo = [];

                this.result = result.order;
                this.prepareLocations(result.locations);
                this.locationsInitialized = false;
                this.maxWaitTimeExpired = false;
                this.pickUpMapFocused = false;
                this.deliveryLocationInfo = {};

                this.initialized = {};
                //this.clearHiddenBlocks();

                this.initOptions();
                this.editOrder();
                //this.mapsReady && this.initMaps();
                BX.saleOrderAjax && BX.saleOrderAjax.initDeferredControl();
            }
            $(function(){
                $(".phone-mask").mask("+7(999) 999-99-99");
                $("input[name=ORDER_PROP_3]").mask("+7(999) 999-99-99");
            });
            return true;
        },

        htmlspecialcharsEx: function (str) {
            return str.replace(/&amp;/g, '&amp;amp;')
                .replace(/&lt;/g, '&amp;lt;').replace(/&gt;/g, '&amp;gt;')
                .replace(/&quot;/g, '&amp;quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        },

        saveFiles: function () {
            if (this.result.ORDER_PROP && this.result.ORDER_PROP.properties) {
                var props = this.result.ORDER_PROP.properties, i, prop;
                for (i = 0; i < props.length; i++) {
                    if (props[i].TYPE == 'FILE') {
                        prop = this.orderBlockNode.querySelector('div[data-property-id-row="' + props[i].ID + '"]');
                        if (prop)
                            this.savedFilesBlockNode.appendChild(prop);
                    }
                }
            }
        },

        isPriceChanged: function (result) {
            var priceBefore = this.result.TOTAL.ORDER_TOTAL_LEFT_TO_PAY === null || this.result.TOTAL.ORDER_TOTAL_LEFT_TO_PAY === ''
                ? this.result.TOTAL.ORDER_TOTAL_PRICE
                : this.result.TOTAL.ORDER_TOTAL_LEFT_TO_PAY,
                priceAfter = result.order.TOTAL.ORDER_TOTAL_LEFT_TO_PAY === null ? result.order.TOTAL.ORDER_TOTAL_PRICE : result.order.TOTAL.ORDER_TOTAL_LEFT_TO_PAY;

            this.options.totalPriceChanged = parseFloat(priceBefore) != parseFloat(priceAfter);
        },

        locationsCompletion: function () {
            var i, locationNode, clearButton, inputStep, inputSearch,
                arProperty, data, section;

            this.locationsInitialized = true;
            this.fixLocationsStyle(this.regionBlockNode, this.regionHiddenBlockNode);
            this.fixLocationsStyle(this.propsBlockNode, this.propsHiddenBlockNode);

            for (i in this.locations) {
                if (!this.locations.hasOwnProperty(i))
                    continue;

                locationNode = this.orderBlockNode.querySelector('div[data-property-id-row="' + i + '"]');
                if (!locationNode)
                    continue;

                clearButton = locationNode.querySelector('div.bx-ui-sls-clear');
                inputStep = locationNode.querySelector('div.bx-ui-slst-pool');
                inputSearch = locationNode.querySelector('input.bx-ui-sls-fake[type=text]');

                locationNode.removeAttribute('style');
                //this.bindValidation(i, locationNode);
                if (clearButton) {
                    BX.bind(clearButton, 'click', function (e) {
                        var target = e.target || e.srcElement,
                            parent = BX.findParent(target, {tagName: 'DIV', className: 'form-group'}),
                            locationInput;

                        if (parent)
                            locationInput = parent.querySelector('input.bx-ui-sls-fake[type=text]');

                        if (locationInput)
                            BX.fireEvent(locationInput, 'keyup');
                    });
                }

                if (!this.firstLoad && this.options.propertyValidation) {
                    if (inputStep) {
                        arProperty = this.validation.properties[i];
                        data = this.getValidationData(arProperty, locationNode);
                        section = BX.findParent(locationNode, {className: 'bx-soa-section'});

                        if (section && section.getAttribute('data-visited') == 'true')
                            this.isValidProperty(data);
                    }

                    if (inputSearch)
                        BX.fireEvent(inputSearch, 'keyup');
                }
            }

            if (this.firstLoad && this.result.IS_AUTHORIZED && typeof this.result.LAST_ORDER_DATA.FAIL === 'undefined') {
                //this.showActualBlock();
            } else if (!this.result.SHOW_AUTH) {
                //this.changeVisibleContent();
            }

            //this.checkNotifications();

            /*
            if (this.activeSectionId !== this.regionBlockNode.id)
                this.editFadeRegionContent(this.regionBlockNode.querySelector('.bx-soa-section-content'));

            if (this.activeSectionId != this.propsBlockNode.id)
                this.editFadePropsContent(this.propsBlockNode.querySelector('.bx-soa-section-content'));

             */
        },

        fixLocationsStyle: function (section, hiddenSection) {
            if (!section || !hiddenSection)
                return;

            var regionActive = this.activeSectionId == section.id ? section : hiddenSection,
                locationSearchInputs, locationStepInputs, i;

            locationSearchInputs = regionActive.querySelectorAll('div.bx-sls div.dropdown-block.bx-ui-sls-input-block');
            locationStepInputs = regionActive.querySelectorAll('div.bx-slst div.dropdown-block.bx-ui-slst-input-block');

            if (locationSearchInputs.length)
                for (i = 0; i < locationSearchInputs.length; i++)
                    BX.addClass(locationSearchInputs[i], 'form-control');

            if (locationStepInputs.length)
                for (i = 0; i < locationStepInputs.length; i++)
                    BX.addClass(locationStepInputs[i], 'form-control');
        },

        getZipLocationInput: function (node) {
            var zipProperty, i, propsItemNode, labelTextHtml, label, input;

            for (i in this.result.ORDER_PROP.properties) {
                if (this.result.ORDER_PROP.properties.hasOwnProperty(i) && this.result.ORDER_PROP.properties[i].IS_ZIP == 'Y') {
                    zipProperty = this.result.ORDER_PROP.properties[i];
                    break;
                }
            }

            if (zipProperty) {
                this.regionBlockNotEmpty = true;

                propsItemNode = BX.create('LABEL', {
                    props: {className: "step__fields__item"},
                    attrs: {'for': 'zipProperty'}
                });
                propsItemNode.setAttribute('data-property-id-row', zipProperty.ID);

                labelTextHtml = BX.util.htmlspecialchars(zipProperty.NAME);
                labelTextHtml += zipProperty.REQUIRED == 'Y' ? '*' : '';

                label = BX.create('SPAN', {
                    props: {className: 'text-transform-uppercase'},
                    html: labelTextHtml
                });

                input = BX.create('INPUT', {
                    props: {
                        id: 'zipProperty',
                        type: 'text',
                        placeholder: zipProperty.DESCRIPTION,
                        autocomplete: 'zip',
                        className: 'step__input',
                        name: 'ORDER_PROP_' + zipProperty.ID,
                        value: zipProperty.VALUE
                    }
                });

                propsItemNode.appendChild(label);
                propsItemNode.appendChild(input);
                node.appendChild(propsItemNode);
                node.appendChild(
                    BX.create('input', {
                        props: {
                            id: 'ZIP_PROPERTY_CHANGED',
                            name: 'ZIP_PROPERTY_CHANGED',
                            type: 'hidden',
                            value: this.result.ZIP_PROPERTY_CHANGED || 'N'
                        }
                    })
                );

                //this.bindValidation(zipProperty.ID, propsItemNode);
            }
        },

        doSaveAction: function(e)
        {
            e.preventDefault();

            this.sendRequest('saveOrderAjax');
        },

        saveOrderWithJson: function(result)
        {
            var redirected = false;

            if (result && result.order)
            {
                result = result.order;

                if (result.REDIRECT_URL)
                {
                    if (this.params.USE_ENHANCED_ECOMMERCE === 'Y')
                    {
                        //this.setAnalyticsDataLayer('purchase', result.ID);
                    }

                    (window.b24order=window.b24order||[]).push({id: result.ID, sum: this.result.TOTAL.ORDER_PRICE});

                    redirected = true;
                    location.href = result.REDIRECT_URL;
                }
                else if (result.SHOW_AUTH)
                {
                    /*this.result.SHOW_AUTH = result.SHOW_AUTH;
                    this.result.AUTH = result.AUTH;
                    this.result.SMS_AUTH = result.SMS_AUTH;

                    this.editAuthBlock();
                    this.showAuthBlock();
                    this.animateScrollTo(this.authBlockNode);
                     */
                }
                else
                {
                    this.showErrors(result.ERROR, true, true);
                }
            }

            if (!redirected)
            {
                this.handleNotRedirected();
            }
        },

        handleNotRedirected: function()
        {
            this.endLoader();
            //this.disallowOrderSave();
        },

        showError: function(node, msg, border)
        {
            if (BX.type.isArray(msg))
                msg = msg.join('<br>');

            //node.appendChild(BX.create('DIV', {html: msg, props: {className: 'alert alert-danger'}}));
            node.insertBefore(BX.create('DIV', {html: msg, props: {className: 'alert alert-danger'}}), node.firstChild);


            /*
            var errorContainer = node.querySelector('.alert.alert-danger'), animate;
            if (errorContainer && msg.length)
            {
                BX.cleanNode(errorContainer);
                errorContainer.appendChild(BX.create('DIV', {html: msg}));

                animate = !this.hasErrorSection[node.id];
                if (animate)
                {
                    errorContainer.style.opacity = 0;
                    errorContainer.style.display = '';
                    new BX.easing({
                        duration: 300,
                        start: {opacity: 0},
                        finish: {opacity: 100},
                        transition: BX.easing.makeEaseOut(BX.easing.transitions.quad),
                        step: function(state){
                            errorContainer.style.opacity = state.opacity / 100;
                        },
                        complete: function(){
                            errorContainer.removeAttribute('style');
                        }
                    }).animate();
                }
                else
                    errorContainer.style.display = '';

                if (!!border)
                    BX.addClass(node, 'bx-step-error');
            }
             */
        },

        showErrors: function(errors, scroll, showAll)
        {
            var k, blockErrors;

            $(this.orderBlockNode).find('div.alert.alert-danger').remove();

            if (!errors || BX.util.object_keys(errors).length < 1)
                return;

            for (k in errors) {
                if (!errors.hasOwnProperty(k))
                    continue;

                blockErrors = errors[k];
                console.log(this.orderBlockNode);
                this.showError(this.orderBlockNode, blockErrors, true);
            }

            !!scroll && this.scrollToError();
        },

        scrollToError: function()
        {
            var errorNode = this.orderBlockNode.querySelector('.alert.alert-danger');

            if (errorNode && errorNode.style.display != 'none')
            {
                this.animateScrollTo(errorNode);
            }
            /*
            var sections = this.orderBlockNode.querySelectorAll('div.bx-soa-section.bx-active'),
                i, errorNode;

            for (i in sections)
            {
                if (sections.hasOwnProperty(i))
                {
                    errorNode = sections[i].querySelector('.alert.alert-danger');
                    if (errorNode && errorNode.style.display != 'none')
                    {
                        this.animateScrollTo(sections[i]);
                        break;
                    }
                }
            }

             */
        },

        /**
         * Animating scroll to certain node
         */
        animateScrollTo: function(node, duration, shiftToTop)
        {
            if (!node)
                return;

            var scrollTop = BX.GetWindowScrollPos().scrollTop,
                orderBlockPos = BX.pos(this.orderBlockNode),
                ghostTop = BX.pos(node).top - (this.isMobile ? 50 : 0);

            if (shiftToTop)
                ghostTop -= parseInt(shiftToTop);

            if (ghostTop + window.innerHeight > orderBlockPos.bottom)
                ghostTop = orderBlockPos.bottom - window.innerHeight + 17;

            new BX.easing({
                duration: duration || 800,
                start: {scroll: scrollTop},
                finish: {scroll: ghostTop},
                transition: BX.easing.makeEaseOut(BX.easing.transitions.quad),
                step: BX.delegate(function(state){
                    window.scrollTo(0, state.scroll);
                }, this)
            }).animate();
        },

        setInputFilter: function (textbox, inputFilter) {
            ["input", "keydown", "keyup", "mousedown", "mouseup", "select", "contextmenu", "drop"].forEach(function(event) {
                textbox.addEventListener(event, function() {
                    if (inputFilter(this.value)) {
                        this.oldValue = this.value;
                        this.oldSelectionStart = this.selectionStart;
                        this.oldSelectionEnd = this.selectionEnd;
                    } else if (this.hasOwnProperty("oldValue")) {
                        this.value = this.oldValue;
                        this.setSelectionRange(this.oldSelectionStart, this.oldSelectionEnd);
                    } else {
                        this.value = "";
                    }
                });
            });
        },

    };
})();
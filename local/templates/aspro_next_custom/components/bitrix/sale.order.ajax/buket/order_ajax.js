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

            this.shopMap = false;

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

            this.basketBlockNode = BX(parameters.basketBlockId);

            this.regionBlockNode = BX(parameters.regionBlockId);

            this.paySystemBlockNode = BX(parameters.paySystemBlockId);

            this.deliveryBlockNode = BX(parameters.deliveryBlockId);

            this.pickUpBlockNode = BX(parameters.pickUpBlockId);

            this.propsBlockNode = BX(parameters.propsBlockId);

            this.commentBlockNode = BX(parameters.commentBlockId);



            if (this.totalBlockNode) {

                this.totalInfoBlockNode = this.totalBlockNode.querySelector('.bx-soa-cart-total');

                this.totalGhostBlockNode = this.totalBlockNode.querySelector('.bx-soa-cart-total-ghost');

            }



            this.options.pickUpMap = parameters.pickUpMap;

            this.options.propertyMap = parameters.propertyMap;



            this.options.totalPriceChanged = false;



            this.yamapsKey = parameters.yamapsKey;



            this.initOptions();

            this.editOrder();

            this.bindEvents();



            this.orderBlockNode.removeAttribute('style');

            //this.basketBlockScrollCheck();



            if (this.params.USE_ENHANCED_ECOMMERCE === 'Y') {

                //this.setAnalyticsDataLayer('checkout');

            }



            if (this.params.USER_CONSENT === 'Y') {

                //this.initUserConsent();

            }



            this.suggestion();



            // console.log(this);

            this.unmaskEmail();

        },



        addressParts: [
            ['apartment', 'Кв./офис', 'кв.', /^(?:квартира|кв\.|офис|оф\.)\s*/i],
            ['intercom', 'Домофон', 'домофон', /^домофон\s*:?\s*/i],
            ['entry', 'Подъезд', 'под.', /^(?:подъезд|под\.)\s*/i],
            ['floor', 'Этаж', 'эт.', /^(?:этаж|эт\.)\s*/i]
        ],

        isCheckoutPickup: function () {
            var delivery = this.deliveryBlockNode.querySelector('[name="DELIVERY_ID"]:checked');
            return delivery && delivery.value === '2';
        },

        getCheckoutPickupStores: function () {
            this.checkoutPickupStores = this.checkoutPickupStores || JSON.parse(BX('checkout-pickup-stores').textContent);
            return this.checkoutPickupStores;
        },

        renderPickupStores: function () {
            var pickup = this.isCheckoutPickup();
            this.regionBlockNode.hidden = Boolean(pickup);
            var address = this.orderBlockNode.querySelector('#soa-property-7');
            if (address)
                address.disabled = Boolean(pickup);
            if (address && address.closest('[data-property-id-row="7"]'))
                address.closest('[data-property-id-row="7"]').hidden = Boolean(pickup);
            BX.cleanNode(this.pickUpBlockNode);
            if (!pickup)
                return;

            var stores = this.getCheckoutPickupStores();
            var options = BX.create('DIV', {props: {className: 'block-item checkout__pickup'}, children: [
                BX.create('DIV', {props: {className: 'heading s'}, text: 'Магазин самовывоза'})
            ]});
            Object.keys(stores).forEach(function (key, index, keys) {
                options.appendChild(BX.create('LABEL', {
                    props: {className: 'radio radio-item flex' + (index === 0 ? ' first' : index === keys.length - 1 ? ' last' : '')},
                    children: [
                        BX.create('INPUT', {
                            props: {type: 'radio', name: 'formula_pickup_store', value: key,
                                checked: key === (this.checkoutPickupStore || 'liteyny')},
                            events: {change: function () { this.checkoutPickupStore = key; }.bind(this)}
                        }),
                        BX.create('SPAN', {props: {className: 'box'}}),
                        BX.create('P', {props: {className: 'body s'}, text: stores[key]})
                    ]
                }));
            }, this);
            this.pickUpBlockNode.appendChild(options);
        },

        mountAddressFields: function () {
            var street = this.orderBlockNode.querySelector('#soa-property-7[name="ORDER_PROP_7"]');
            if (!street || street.type === 'hidden' || this.orderBlockNode.querySelector('.checkout__address-parts'))
                return;

            if (!this.addressDraft) {
                this.addressDraft = {street: street.value, parts: {}};
            }
            street.value = this.addressDraft.street;
            street.placeholder = 'Улица и дом';
            var streetLabel = street.labels[0];
            if (streetLabel) {
                streetLabel.textContent = street.placeholder;
                streetLabel.classList.add('form-label');
            }

            var fields = this.addressParts.map(function (part) {
                return BX.create('DIV', {props: {className: 'inputbox order-custom__input'}, children: [
                    BX.create('INPUT', {
                        props: {id: 'checkout-address-' + part[0], type: 'text', className: 'input body m', value: this.addressDraft.parts[part[0]] || ''},
                        attrs: {placeholder: part[1], 'aria-label': part[1], 'data-address-part': part[0], autocomplete: 'off'}
                    }),
                    BX.create('LABEL', {props: {className: 'form-label'}, attrs: {for: 'checkout-address-' + part[0]}, text: part[1]})
                ]});
            }, this);
            var container = street.closest('.soa-property-container');
            if (container) {
                container.after(BX.create('DIV', {props: {className: 'checkout__address-parts columns'}, children: fields}));
            }
        },

        collectAddress: function () {
            var street = this.orderBlockNode.querySelector('#soa-property-7[name="ORDER_PROP_7"]');
            var fields = this.orderBlockNode.querySelectorAll('[data-address-part]');
            if (!street || !fields.length)
                return null;

            var draft = {street: street.value, parts: {}};
            fields.forEach(function (input) {
                draft.parts[input.dataset.addressPart] = input.value;
            });
            this.addressDraft = draft;
            var segments = draft.street.split(',').map(function (part) {
                return part.trim().replace(/\s+/g, ' ');
            }).filter(Boolean);

            this.addressParts.forEach(function (part) {
                var value = (draft.parts[part[0]] || '').replace(/[,\s]+/g, ' ').trim();
                while (value && part[3].test(value)) {
                    value = value.replace(part[3], '').trim();
                }
                if (!value)
                    return;

                // Suggestions and saved addresses may already contain a labelled segment.
                var index = segments.findIndex(function (segment, i) {
                    return i > 0 && part[3].test(segment);
                });
                var segment = part[2] + ' ' + value;
                if (index < 0)
                    segments.push(segment);
                else
                    segments[index] = segment;
            });

            return segments.join(', ');
        },

        checkoutSuggestionsToken: "7f602b5aa496b2ced9c89bf5d969f6b5caa87e44",

        mountCheckoutRegion: function (locality, locationInput) {
            var wrapper = locationInput && locationInput.closest('.bx-sls');
            if (!wrapper || wrapper.parentNode.classList.contains('checkout-localities'))
                return;
            var row = BX.create('DIV', {props: {className: 'checkout-localities columns'}});
            var region = BX.create('INPUT', {
                props: {id: 'checkout-region', type: 'text', className: 'input body m'},
                attrs: {placeholder: 'Регион', autocomplete: 'off'}
            });
            var route = (locality.title || '').split(',').map(function (part) { return part.trim(); });
            var fallback = route.find(function (part) { return /область|край|республика|округ/i.test(part); });
            if (/^(?:Москва|Санкт-Петербург|Севастополь)$/i.test(route[0]))
                fallback = route[0];
            region.value = this.regionDraft === undefined ? (fallback || route[0] || '') : this.regionDraft;
            wrapper.before(row);
            row.append(BX.create('DIV', {props: {className: 'inputbox order-custom__input'}, children: [
                region, BX.create('LABEL', {props: {className: 'form-label'}, attrs: {for: region.id}, text: 'Регион'})
            ]}), wrapper);
            region.addEventListener('input', function () {
                this.regionDraft = region.value;
                this.regionFilter = '';
            }.bind(this));
            if (typeof jQuery.fn.suggestions === 'function') {
                jQuery(region).suggestions({
                    token: this.checkoutSuggestionsToken, type: 'ADDRESS', bounds: 'region', hint: false,
                    onSelect: function (item) {
                        this.regionDraft = region.value;
                        this.regionFilter = item.data.region_fias_id || '';
                        this.suggestion();
                    }.bind(this)
                });
            }
        },

        suggestion: function () {
            this.mountAddressFields();
            this.renderPickupStores();

            var token = this.checkoutSuggestionsToken;



            var type  = "ADDRESS";

            var address = jQuery("#soa-property-7");
            if (!address.length || typeof address.suggestions !== "function")
                return;



            var city = false;

            if (this.regionBlockNode.querySelector('.bx-ui-sls-fake')) {

                city = jQuery(".bx-ui-sls-fake").attr("title");

                city = (city || jQuery(".city_location").attr("data-name") || "").split(",");

                city = city[0];

            }

            else {

                city = jQuery(".city_location").attr("data-name");

            }

            

            //console.log(city)



            address.suggestions({

                token: token,

                type: type,

                hint: false,

                //bounds: "city",

                constraints: {

                    // ограничиваем поиск Москвой

                    locations: this.regionFilter ? {region_fias_id: this.regionFilter, city: city} : {city: city}

                },

                count: 15,

                onSelect: function (suggestion) {
                    var data = suggestion.data;
                    var street = (data.street_with_type || data.settlement_with_type || '').trim();
                    if (!street || !data.house)
                        return;
                    var house = (data.house_type || 'д').replace(/\.$/, '') + '. ' + data.house;
                    var block = data.block ? (data.block_type || 'корп').replace(/\.$/, '') + '. ' + data.block : '';
                    this.value = [street, house, block].filter(Boolean).join(', ');
                    var apartment = this.closest('#bx-soa-order-form').querySelector('[data-address-part="apartment"]');
                    if (apartment && data.flat)
                        apartment.value = data.flat;
                },

                onInvalidateSelection: function (data) {



                },

                onSelectNothing: function (query) {



                }

            });

           // address.suggestions().fixData();

        },



        /**

         * Send ajax request with order data and executes callback by action

         */

        isCheckoutUpdating: function () {
            return this.BXFormPosting || this.basketSyncPending || this.summaryRefreshFailed || this.bonusPreview ||
                this.orderResultUnknown || this.deliveryTimeUnavailable;
        },

        updateOrderSaveState: function () {
            var block = this.orderSaveBlockNode;
            var offer = this.orderBlockNode.querySelector('[data-checkout-offer]');
            var save = block.querySelector('[data-save-button]');
            var continueWithoutBonus = block.querySelector('[data-bonus-continue]');
            var busy = Boolean(this.BXFormPosting || this.basketSyncPending);
            save.hidden = Boolean(this.bonusPreview);
            save.disabled = Boolean(this.isCheckoutUpdating() || (offer && !offer.checked));
            continueWithoutBonus.hidden = !this.bonusPreview || Boolean(this.orderResultUnknown);
            continueWithoutBonus.disabled = busy;
            block.querySelector('[data-summary-error]').hidden = !this.summaryRefreshFailed || Boolean(this.basketSyncPending);
            block.querySelector('[data-summary-retry]').disabled = this.BXFormPosting;
            this.orderBlockNode.querySelectorAll('[data-coupon-apply], [data-coupon-remove], [data-bonus-toggle]').forEach(function (control) {
                control.disabled = busy || control.dataset.unavailable === 'Y';
            });
        },

        finishOrderRefresh: function (success, complete) {
            this.summaryRefreshFailed = !success;
            if (complete)
                complete(success);
            this.updateOrderSaveState();
        },

        refreshBasketTotals: function (done) {
            this.basketSyncPending = true;
            this.sendRequest('refreshOrderAjax', {
                complete: function (success) {
                    this.basketSyncPending = !success;
                    if (!success) {
                        var retry = BX.create('BUTTON', {
                            props: {type: 'button', className: 'button l'},
                            text: 'Обновить итоги корзины',
                            events: {click: function () {
                                retry.disabled = true;
                                this.refreshBasketTotals(function () { retry.disabled = false; });
                            }.bind(this)}
                        });
                        BX.cleanNode(this.basketBlockNode);
                        this.basketBlockNode.appendChild(retry);
                    }
                    done();
                }.bind(this)
            });
        },

        sendRequest: function (action, actionData) {

            var form;



            action = BX.type.isNotEmptyString(action) ? action : 'refreshOrderAjax';
            if (action === 'saveOrderAjax' && this.isCheckoutUpdating())
                return;

            var refresh = action === 'refreshOrderAjax';
            var couponAction = action === 'enterCoupon' || action === 'removeCoupon';
            var complete = action === 'refreshOrderAjax' && actionData && actionData.complete;
            if (!this.startLoader()) {
                if (complete)
                    complete(false);
                return;
            }



            this.firstLoad = false;



            var eventArgs = {

                action: action,

                actionData: actionData,

                cancel: false

            };

            BX.Event.EventEmitter.emit('BX.Sale.OrderAjaxComponent:onBeforeSendRequest', eventArgs);

            if (eventArgs.cancel) {

                this.endLoader();
                if (complete)
                    complete(false);

                return;

            }



            if (eventArgs.action === 'saveOrderAjax') {
                this.updateDeliveryTime();
                var savedAddress = this.isCheckoutPickup()
                    ? this.getCheckoutPickupStores()[this.checkoutPickupStore || 'liteyny']
                    : this.collectAddress();

                form = BX('bx-soa-order-form');

                if (form) {

                    form.querySelector('input[type=hidden][name=sessid]').value = BX.bitrix_sessid();

                }



                this.markOrderSubmission(true);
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

                            signedParamsString: this.signedParamsString,
                            ...(savedAddress === null ? {} : {ORDER_PROP_7: savedAddress})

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

                    timeout: refresh || couponAction ? 20 : 0,

                    data: this.getData(eventArgs.action, eventArgs.actionData),

                    onsuccess: BX.delegate(function (result) {
                        if (couponAction) {
                            if (result && result.order && !result.error && !result.order.SHOW_AUTH) {
                                this.couponFeedback = '';
                                this.deliveryCachedInfo = [];
                                this.refreshOrder(result);
                                this.endLoader();
                                this.finishOrderRefresh(true);
                            } else if (typeof result === 'string') {
                                // Scalar responses contain no totals or coupon list. Read the session state again.
                                this.couponFeedback = action === 'enterCoupon' ? 'Промокод не найден или срок действия истёк' : '';
                                this.endLoader();
                                this.sendRequest('refreshOrderAjax');
                            } else {
                                this.endLoader();
                                this.couponTransportFailed = true;
                                this.couponFeedback = 'Не удалось изменить промокод. Пересчитайте заказ.';
                                this.renderCheckoutOffers();
                                this.finishOrderRefresh(false);
                            }
                            return;
                        }

                        if (refresh && (!result || (!result.order && !result.error))) {
                            if (result && result.redirect)
                                document.location.href = result.redirect;
                            this.endLoader();
                            this.finishOrderRefresh(false, complete);
                            return;
                        }

                        if (result.redirect && result.redirect.length)

                            document.location.href = result.redirect;



                        this.saveFiles();

                        switch (eventArgs.action) {

                            case 'refreshOrderAjax':

                                if (result && result.order && !result.error && this.couponTransportFailed) {
                                    this.couponTransportFailed = false;
                                    this.couponFeedback = '';
                                }
                                this.refreshOrder(result);

                                break;

                            case 'confirmSmsCode':

                            case 'showAuthForm':

                                this.firstLoad = true;

                                this.refreshOrder(result);

                                break;

                        }

                        BX.cleanNode(this.savedFilesBlockNode);

                        this.endLoader();
                        if (refresh)
                            this.finishOrderRefresh(Boolean(result.order && !result.error && !result.order.SHOW_AUTH), complete);

                    }, this),

                    onfailure: BX.delegate(function () {

                        this.endLoader();
                        if (refresh)
                            this.finishOrderRefresh(false, complete);
                        if (couponAction) {
                            this.couponTransportFailed = true;
                            this.couponFeedback = 'Не удалось изменить промокод. Пересчитайте заказ.';
                            this.renderCheckoutOffers();
                            this.finishOrderRefresh(false);
                        }

                    }, this)

                });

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
            var bonus = this.result.LOGICTIM_BONUS;
            if (bonus && bonus.FORMULA_BONUS_PREVIEW_AVAILABLE === true) {
                data.order['ORDER_PROP_' + bonus.ORDER_PROP_PAYMENT_BONUS_ID] = this.bonusPreview ? bonus.MAX_BONUS : '0';
                if (this.bonusPreview)
                    data.formulaBonusPreview = 'Y';
            }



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



            var address = this.collectAddress();
            if (this.isCheckoutPickup()) {
                delete prepared.data.ORDER_PROP_7;
            } else if (address !== null && prepared.data) {
                prepared.data.ORDER_PROP_7 = address;
            }

            return !!prepared && prepared.data ? prepared.data : {};

        },



        /**

         * Refreshes order via json data from ajax request

         */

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



                this.collectAddress();
                this.collectDeliveryTime();
                this.captureCustomerFields();
                this.result = result.order;

                this.prepareLocations(result.locations);

                this.locationsInitialized = false;

                this.maxWaitTimeExpired = false;

                this.pickUpMapFocused = false;

                this.deliveryLocationInfo = {};



                this.initialized = {};



                this.initOptions();

                this.editOrder();

                this.mapsReady && this.initMaps();

                BX.saleOrderAjax && BX.saleOrderAjax.initDeferredControl();

                this.suggestion();

            }

            this.unmaskEmail();

            return true;

        },



        saveOrderWithJson: function (result) {

            var redirected = false;



            if (result && result.order) {

                result = result.order;



                if (result.REDIRECT_URL) {
                    this.markOrderSubmission(false);

                    if (this.params.USE_ENHANCED_ECOMMERCE === 'Y') {

                        this.setAnalyticsDataLayer('purchase', result.ID);

                    }



                    (window.b24order = window.b24order || []).push({id: result.ID, sum: this.result.TOTAL.ORDER_PRICE});



                    redirected = true;

                    location.href = result.REDIRECT_URL;

                } else if (result.SHOW_AUTH) {
                    this.markOrderSubmission(false);

                    this.result.SHOW_AUTH = result.SHOW_AUTH;

                    this.result.AUTH = result.AUTH;

                    this.result.SMS_AUTH = result.SMS_AUTH;



                    this.editAuthBlock();

                    this.showAuthBlock();

                    this.animateScrollTo(this.authBlockNode);
                    this.endLoader();
                    this.disallowOrderSave();
                    return;

                } else {
                    if (result.ERROR && Object.keys(result.ERROR).length && !result.ID) {
                        this.markOrderSubmission(false);
                        this.showOrderResultError(false, result.ERROR);
                        return;
                    }

                }

            }



            if (!redirected) {

                this.handleNotRedirected();

            }

        },



        handleNotRedirected: function () {
            this.showOrderResultError(true);

        },

        markOrderSubmission: function (pending) {
            try {
                if (pending) sessionStorage.setItem('formula:checkout:pending', '1');
                else sessionStorage.removeItem('formula:checkout:pending');
            } catch (_) {}
        },

        showOrderResultError: function (unknown, errors) {
            this.orderResultUnknown = unknown;
            this.endLoader();
            this.disallowOrderSave();
            var result = BX('checkout-error-result');
            if (!result) return;
            var form = BX('bx-soa-order-form');
            var heading = BX('checkout-page-head');
            var message = result.querySelector('[data-order-result-message]');
            message.textContent = unknown
                ? 'Не удалось подтвердить результат. Заказ мог быть создан. Уточните его статус в личном кабинете или у нас перед повторной попыткой.'
                : 'Не удалось оформить заказ. Проверьте данные и попробуйте ещё раз.';
            result.querySelector('[data-order-result]').dataset.orderResult = unknown ? 'unknown' : 'creation-error';
            var back = result.querySelector('[data-order-result-return]');
            back.hidden = unknown;
            back.onclick = function () {
                result.hidden = true;
                form.hidden = false;
                if (heading)
                    heading.hidden = false;
                if (errors)
                    this.showErrors(errors, true, true);
                else
                    form.scrollIntoView();
            }.bind(this);
            form.hidden = true;
            if (heading)
                heading.hidden = true;
            result.hidden = false;
            result.scrollIntoView();
            result.querySelector('h1').focus({preventScroll: true});
        },



        /**

         * Showing loader image with overlay.

         */

        startLoader: function () {

            if (this.BXFormPosting === true)

                return false;



            this.BXFormPosting = true;
            this.updateOrderSaveState();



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
            this.updateOrderSaveState();



            if (this.loadingScreen && this.loadingScreen.isShown()) {

                this.loadingScreen.close();

            }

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



        /**

         * Animating scroll to certain node

         */

        animateScrollTo: function (node, duration, shiftToTop) {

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

                step: BX.delegate(function (state) {

                    window.scrollTo(0, state.scroll);

                }, this)

            }).animate();

        },



        checkKeyPress: function (event) {

            if (event.keyCode == 13) {

                var target = event.target || event.srcElement,

                    send = target.getAttribute('data-send'),

                    nextAttr, next;



                if (!send) {

                    nextAttr = target.getAttribute('data-next');

                    if (nextAttr) {

                        next = this.orderBlockNode.querySelector('input[name=' + nextAttr + ']');

                        next && next.focus();

                    }



                    return BX.PreventDefault(event);

                }

            }

        },



        getSizeString: function (maxSize, len) {

            var gbDivider = 1024 * 1024 * 1024,

                mbDivider = 1024 * 1024,

                kbDivider = 1024,

                str;



            maxSize = parseInt(maxSize);

            len = parseInt(len);



            if (maxSize > gbDivider)

                str = parseFloat(maxSize / gbDivider).toFixed(len) + ' Gb';

            else if (maxSize > mbDivider)

                str = parseFloat(maxSize / mbDivider).toFixed(len) + ' Mb';

            else if (maxSize > kbDivider)

                str = parseFloat(maxSize / kbDivider).toFixed(len) + ' Kb';

            else

                str = maxSize + ' B';



            return str;

        },



        getFileAccepts: function (accepts) {

            var arr = [],

                arAccepts = accepts.split(','),

                i, currentAccept;



            var mimeTypesMap = {

                json: 'application/json',

                javascript: 'application/javascript',

                'octet-stream': 'application/octet-stream',

                ogg: 'application/ogg',

                pdf: 'application/pdf',

                zip: 'application/zip',

                gzip: 'application/gzip',

                aac: 'audio/aac',

                mp3: 'audio/mpeg',

                gif: 'image/gif',

                jpeg: 'image/jpeg',

                png: 'image/png',

                svg: 'image/svg+xml',

                tiff: 'image/tiff',

                css: 'text/css',

                csv: 'text/csv',

                html: 'text/html',

                plain: 'text/plain',

                php: 'text/php',

                xml: 'text/xml',

                mpeg: 'video/mpeg',

                mp4: 'video/mp4',

                quicktime: 'video/quicktime',

                flv: 'video/x-flv',

                doc: 'application/msword',

                docx: 'application/msword',

                xls: 'application/vnd.ms-excel',

                xlsx: 'application/vnd.ms-excel'

            };



            for (i = 0; i < arAccepts.length; i++) {

                currentAccept = BX.util.trim(arAccepts[i]);

                currentAccept = mimeTypesMap[currentAccept] || currentAccept;

                arr.push(currentAccept);

            }



            return arr.join(',');

        },



        uniqueText: function (text, separator) {

            var phrases, i, output = [];



            text = text || '';

            separator = separator || '<br>';



            phrases = text.split(separator);

            phrases = BX.util.array_unique(phrases);



            for (i = 0; i < phrases.length; i++) {

                if (phrases[i] == '')

                    continue;



                output.push(BX.util.trim(phrases[i]));

            }



            return output.join(separator);

        },



        getImageSources: function (item, key) {

            if (!item || !key || !item[key])

                return false;



            return {

                src_1x: item[key + '_SRC'],

                src_2x: item[key + '_SRC_2X'],

                src_orig: item[key + '_SRC_ORIGINAL']

            };

        },



        getErrorContainer: function (node) {

            if (!node)

                return;



            node.appendChild(

                BX.create('DIV', {props: {className: 'alert alert-danger'}, style: {display: 'none'}})

            );

        },



        showError: function (node, msg, border) {

            if (BX.type.isArray(msg))

                msg = msg.join('<br>');



            var errorContainer = node.querySelector('.alert.alert-danger'), animate;

            if (errorContainer && msg.length) {

                BX.cleanNode(errorContainer);

                errorContainer.appendChild(BX.create('DIV', {html: msg}));



                animate = !this.hasErrorSection[node.id];

                if (animate) {

                    errorContainer.style.opacity = 0;

                    errorContainer.style.display = '';

                    new BX.easing({

                        duration: 300,

                        start: {opacity: 0},

                        finish: {opacity: 100},

                        transition: BX.easing.makeEaseOut(BX.easing.transitions.quad),

                        step: function (state) {

                            errorContainer.style.opacity = state.opacity / 100;

                        },

                        complete: function () {

                            errorContainer.removeAttribute('style');

                        }

                    }).animate();

                } else

                    errorContainer.style.display = '';



                if (!!border)

                    BX.addClass(node, 'bx-step-error');

            }

        },



        showErrors: function (errors, scroll, showAll) {

            var errorNodes = this.orderBlockNode.querySelectorAll('div.alert.alert-danger'),

                section, k, blockErrors;



            for (k = 0; k < errorNodes.length; k++) {

                section = BX.findParent(errorNodes[k], {className: 'bx-soa-section'});

                BX.removeClass(section, 'bx-step-error');

                errorNodes[k].style.display = 'none';

                BX.cleanNode(errorNodes[k]);

            }



            if (!errors || BX.util.object_keys(errors).length < 1)

                return;



            for (k in errors) {

                if (!errors.hasOwnProperty(k))

                    continue;



                blockErrors = errors[k];

                switch (k.toUpperCase()) {

                    case 'MAIN':

                        this.showError(this.mainErrorsNode, blockErrors);

                        this.animateScrollTo(this.mainErrorsNode, 800, 20);

                        scroll = false;

                        break;

                    case 'AUTH':

                        // if (this.authBlockNode.style.display == 'none') {

                        //     this.showError(this.mainErrorsNode, blockErrors, true);

                        //     this.animateScrollTo(this.mainErrorsNode, 800, 20);

                        //     scroll = false;

                        // } else

                        //     this.showError(this.authBlockNode, blockErrors, true);

                        break;

                    case 'REGION':

                        if (showAll || this.regionBlockNode.getAttribute('data-visited') === 'true') {

                            this.showError(this.regionBlockNode, blockErrors, true);

                        }

                        break;

                    case 'DELIVERY':

                        if (showAll || this.deliveryBlockNode.getAttribute('data-visited') === 'true') {

                            this.showError(this.deliveryBlockNode, blockErrors, true);

                        }

                        break;

                    case 'PAY_SYSTEM':

                        if (showAll || this.paySystemBlockNode.getAttribute('data-visited') === 'true') {

                            this.showError(this.paySystemBlockNode, blockErrors, true);

                        }

                        break;

                    case 'PROPERTY':

                        if (showAll || this.propsBlockNode.getAttribute('data-visited') === 'true') {

                            this.showError(this.propsBlockNode, blockErrors, true);

                        }

                        break;

                }

            }



            !!scroll && this.scrollToError();

        },



        showBlockErrors: function (node) {

            var errorNode = node.querySelector('div.alert.alert-danger'),

                hiddenNode, errors;



            if (!errorNode)

                return;



            BX.removeClass(node, 'bx-step-error');

            errorNode.style.display = 'none';

            BX.cleanNode(errorNode);



            switch (node.id) {

                case this.regionBlockNode.id:

                    hiddenNode = this.regionHiddenBlockNode;

                    errors = this.result.ERROR.REGION;

                    break;

                case this.deliveryBlockNode.id:

                    hiddenNode = this.deliveryHiddenBlockNode;

                    errors = this.result.ERROR.DELIVERY;

                    break;

                case this.paySystemBlockNode.id:

                    hiddenNode = this.paySystemHiddenBlockNode;

                    errors = this.result.ERROR.PAY_SYSTEM;

                    break;

                case this.propsBlockNode.id:

                    hiddenNode = this.propsHiddenBlockNode;

                    errors = this.result.ERROR.PROPERTY;

                    break;

            }



            if (errors && BX.util.object_keys(errors).length) {

                this.showError(node, errors, true);

                this.showError(hiddenNode, errors);

            }

        },



        /**

         * Returns status of preloaded data from back-end for certain block

         */

        checkPreload: function (node) {

            var status;



            switch (node.id) {

                case this.regionBlockNode.id:

                    status = this.result.LAST_ORDER_DATA && this.result.LAST_ORDER_DATA.PERSON_TYPE;

                    break;

                case this.paySystemBlockNode.id:

                    status = this.result.LAST_ORDER_DATA && this.result.LAST_ORDER_DATA.PAY_SYSTEM;

                    break;

                case this.deliveryBlockNode.id:

                    status = this.result.LAST_ORDER_DATA && this.result.LAST_ORDER_DATA.DELIVERY;

                    break;

                case this.pickUpBlockNode.id:

                    status = this.result.LAST_ORDER_DATA && this.result.LAST_ORDER_DATA.PICK_UP;

                    break;

                default:

                    status = true;

            }



            return status;

        },



        checkBlockErrors: function (node) {

            var hiddenNode, errorNode, showError, showWarning, errorTooltips, i;



            if (hiddenNode = BX(node.id + '-hidden')) {

                errorNode = hiddenNode.querySelector('div.alert.alert-danger');

                showError = errorNode && errorNode.style.display != 'none';

                showWarning = hiddenNode.querySelector('div.alert.alert-warning.alert-show');



                if (!showError) {

                    errorTooltips = hiddenNode.querySelectorAll('div.tooltip');

                    for (i = 0; i < errorTooltips.length; i++) {

                        if (errorTooltips[i].getAttribute('data-state') == 'opened') {

                            showError = true;

                            break;

                        }

                    }

                }

            }



            if (showError)

                BX.addClass(node, 'bx-step-error');

            else if (showWarning)

                BX.addClass(node, 'bx-step-warning');

            else

                BX.removeClass(node, 'bx-step-error bx-step-warning');



            return !showError;

        },



        scrollToError: function () {

            var sections = this.orderBlockNode.querySelectorAll('div.bx-soa-section.bx-active'),

                i, errorNode;



            for (i in sections) {

                if (sections.hasOwnProperty(i)) {

                    errorNode = sections[i].querySelector('.alert.alert-danger');

                    if (errorNode && errorNode.style.display != 'none') {

                        this.animateScrollTo(sections[i]);

                        break;

                    }

                }

            }

        },



        showWarnings: function () {

            var sections = this.orderBlockNode.querySelectorAll('div.bx-soa-section.bx-active'),

                currentDelivery = this.getSelectedDelivery(),

                k, warningString;



            for (k = 0; k < sections.length; k++) {

                BX.removeClass(sections[k], 'bx-step-warning');



                if (sections[k].getAttribute('data-visited') == 'false')

                    BX.removeClass(sections[k], 'bx-step-completed');

            }



            if (currentDelivery && currentDelivery.CALCULATE_ERRORS) {

                BX.addClass(this.deliveryBlockNode, 'bx-step-warning');



                warningString = '<strong>' + this.params.MESS_DELIVERY_CALC_ERROR_TITLE + '</strong>';

                if (this.params.MESS_DELIVERY_CALC_ERROR_TEXT.length)

                    warningString += '<br><small>' + this.params.MESS_DELIVERY_CALC_ERROR_TEXT + '</small>';



                this.showBlockWarning(this.deliveryBlockNode, warningString);

                this.showBlockWarning(this.deliveryHiddenBlockNode, warningString);



                if (this.activeSectionId != this.deliveryBlockNode.id) {

                    BX.addClass(this.deliveryBlockNode, 'bx-step-completed');

                    BX.bind(this.deliveryBlockNode.querySelector('.alert.alert-warning'), 'click', BX.proxy(this.showByClick, this));

                }

            } else if (BX.hasClass(this.deliveryBlockNode, 'bx-step-warning') && this.activeSectionId != this.deliveryBlockNode.id) {

                BX.removeClass(this.deliveryBlockNode, 'bx-step-warning');

            }



            if (!this.result.WARNING || !this.options.showWarnings)

                return;



            for (k in this.result.WARNING) {

                if (this.result.WARNING.hasOwnProperty(k)) {

                    switch (k.toUpperCase()) {

                        case 'DELIVERY':

                            if (this.deliveryBlockNode.getAttribute('data-visited') === 'true') {

                                this.showBlockWarning(this.deliveryBlockNode, this.result.WARNING[k], true);

                                this.showBlockWarning(this.deliveryHiddenBlockNode, this.result.WARNING[k], true);

                            }



                            break;

                        case 'PAY_SYSTEM':

                            if (this.paySystemBlockNode.getAttribute('data-visited') === 'true') {

                                this.showBlockWarning(this.paySystemBlockNode, this.result.WARNING[k], true);

                                this.showBlockWarning(this.paySystemHiddenBlockNode, this.result.WARNING[k], true);

                            }



                            break;

                    }

                }

            }

        },



        notifyAboutWarnings: function (node) {

            if (!BX.type.isDomNode(node))

                return;



            switch (node.id) {

                case this.deliveryBlockNode.id:

                    this.showBlockWarning(this.deliveryBlockNode, this.result.WARNING.DELIVERY, true);

                    break;

                case this.paySystemBlockNode.id:

                    this.showBlockWarning(this.paySystemBlockNode, this.result.WARNING.PAY_SYSTEM, true);

                    break;

            }

        },



        showBlockWarning: function (node, warnings, hide) {

            var errorNode = node.querySelector('.alert.alert-danger'),

                warnStr = '',

                i, warningNode, existedWarningNodes;



            if (errorNode) {

                if (BX.type.isString(warnings)) {

                    warnStr = warnings;

                } else {

                    for (i in warnings) {

                        if (warnings.hasOwnProperty(i) && warnings[i]) {

                            warnStr += warnings[i] + '<br>';

                        }

                    }

                }



                if (!warnStr) {

                    return;

                }



                existedWarningNodes = node.querySelectorAll('.alert.alert-warning');

                for (i in existedWarningNodes) {

                    if (existedWarningNodes.hasOwnProperty(i) && BX.type.isDomNode(existedWarningNodes[i])) {

                        if (existedWarningNodes[i].innerHTML.indexOf(warnStr) !== -1) {

                            return;

                        }

                    }

                }



                warningNode = BX.create('DIV', {

                    props: {className: 'alert alert-warning' + (!!hide ? ' alert-hide' : ' alert-show')},

                    html: warnStr

                });

                BX.prepend(warningNode, errorNode.parentNode);

                BX.addClass(node, 'bx-step-warning');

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



        locationsCompletion: function () {

            var i, locationNode, clearButton, inputStep, inputSearch,

                arProperty, data, section;



            this.locationsInitialized = true;

            this.fixLocationsStyle(this.regionBlockNode);

            this.fixLocationsStyle(this.propsBlockNode);

            var locality = this.regionBlockNode.querySelector('.bx-ui-sls-fake');
            if (locality) {
                locality.placeholder = 'Город / населённый пункт';
                locality.id = locality.id || 'checkout-locality';
                var locationInput = locality.closest('.bx-ui-sls-input-block');
                if (locationInput && !locationInput.querySelector('.checkout__locality-label'))
                    locationInput.appendChild(BX.create('LABEL', {
                        props: {className: 'checkout__locality-label form-label'},
                        attrs: {for: locality.id},
                        text: locality.placeholder
                    }));
                var clear = locationInput && locationInput.querySelector('.bx-ui-sls-clear');
                if (clear && !clear.firstElementChild)
                    clear.appendChild(this.checkoutSymbol('icon-close'));
                this.mountCheckoutRegion(locality, locationInput);
            }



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

                this.bindValidation(i, locationNode);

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



            this.checkNotifications();



        },



        checkNotifications: function () {



        },



        fixLocationsStyle: function (section) {

            if (!section)

                return;



            var regionActive = section,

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



        initOptions: function () {

            var headers, i, total;



            this.initPropsListForLocation();



            this.propertyCollection = new BX.Sale.PropertyCollection(BX.merge({publicMode: true}, this.result.ORDER_PROP));

            this.fadedPropertyCollection = new BX.Sale.PropertyCollection(BX.merge({publicMode: true}, this.result.ORDER_PROP));



            if (this.options.propertyValidation)

                this.initValidation();



            this.options.showPreviewPicInBasket = false;

            this.options.showDetailPicInBasket = false;

            this.options.showPropsInBasket = false;

            this.options.showPriceNotesInBasket = false;



            if (this.result.GRID && this.result.GRID.HEADERS) {

                headers = this.result.GRID.HEADERS;

                for (i = 0; i < headers.length; i++) {

                    if (headers[i].id === 'PREVIEW_PICTURE')

                        this.options.showPreviewPicInBasket = true;



                    if (headers[i].id === 'DETAIL_PICTURE')

                        this.options.showDetailPicInBasket = true;



                    if (headers[i].id === 'PROPS')

                        this.options.showPropsInBasket = true;



                    if (headers[i].id === 'NOTES')

                        this.options.showPriceNotesInBasket = true;

                }

            }



            if (this.result.TOTAL) {

                total = this.result.TOTAL;

                this.options.showOrderWeight = total.ORDER_WEIGHT && parseFloat(total.ORDER_WEIGHT) > 0;

                this.options.showPriceWithoutDiscount = parseFloat(total.ORDER_PRICE) < parseFloat(total.PRICE_WITHOUT_DISCOUNT_VALUE);

                this.options.showDiscountPrice = total.DISCOUNT_PRICE && parseFloat(total.DISCOUNT_PRICE) > 0;

                this.options.showTaxList = total.TAX_LIST && total.TAX_LIST.length;

                this.options.showPayedFromInnerBudget = total.PAYED_FROM_ACCOUNT_FORMATED && total.PAYED_FROM_ACCOUNT_FORMATED.length;

            }

        },



        editOrder: function () {

            if (!this.orderBlockNode || !this.result)

                return;



            this.editRegionBlock();



            this.editBasketBlock();

            this.editDeliveryBlock();

            this.editPaySystemBlock();

            //this.editPickUpBlock(active);

            this.editPropsBlock();
            this.mountCustomerFields();



            this.editTotalBlock();

            this.totalBlockFixFont();



            this.showErrors(this.result.ERROR, false);

            this.showWarnings();

            this.mountDeliveryTime();



        },



        editRegionBlock: function () {

            var node = this.regionBlockNode,

                regionContent, regionNode, regionNodeCol;



            if (this.initialized.region) {

                BX.remove(BX.lastChild(node));

                node.appendChild(BX.firstChild(this.regionHiddenBlockNode));

            } else {

                regionContent = node.querySelector('.bx-soa-section-content');

                if (!regionContent) {

                    regionContent = this.getNewContainer(node, 1, 'Адрес доставки');

                } else

                    BX.cleanNode(regionContent);



                this.getErrorContainer(regionContent);



                regionNode = BX.create('DIV', {props: {className: 'bx_soa_location'}});

                regionNodeCol = BX.create('DIV', {props: {className: 'col-sm-6'}});



                this.getPersonTypeControl(regionNodeCol);



                this.getProfilesControl(regionNodeCol);



                this.getDeliveryLocationInput(regionNodeCol);



                regionNode.appendChild(regionNodeCol);

                regionContent.appendChild(regionNode);



                let group, propsIterator, property, groupIterator = this.propertyCollection.getGroupIterator();



                while (group = groupIterator()) {

                    propsIterator = group.getIterator();



                    if (group.getName() != 'Данные для доставки')

                        continue;



                    while (property = propsIterator()) {

                        if (

                            this.deliveryLocationInfo.loc == property.getId()

                            || this.deliveryLocationInfo.zip == property.getId()

                            || this.deliveryLocationInfo.city == property.getId()

                        )

                            continue;



                        let settings = property.getSettings();



                        if (settings.CODE == 'DATE' || settings.CODE == 'HOUR' || settings.CODE == 'MINUTE' || settings.CODE == 'TIME_RANGE')

                            continue;



                        this.getPropertyRowNode(property, regionContent, false);

                    }

                }



                //propsNode.appendChild(propsItemsContainer);



            }

        },



        getNewContainer: function (node, num, title) {



            let contentNode = BX.create('DIV',{props:{className: 'bx-soa-section-content row'}});



            node.appendChild(

                BX.create('DIV',{

                    props:{className: 'order-custom__step'},

                    children: [

                        BX.create('DIV',{props:{className: 'order-custom__stepTitle heading s'},children: [

                                    BX.create('DIV',{children: [

                                            /*BX.create('IMG',{props: {src: '/bitrix/templates/aspro_next/images/loza.svg'}}),*/

                                            BX.create('SPAN',{text: num+'.'}),

                                            BX.create('SPAN',{text: title}),

                                        ]}),

                                    BX.create('DIV'),

                            ]}),

                        BX.create('DIV',{props:{className: 'order-custom__stepDetails'},children:[contentNode]}),

                    ]

                })

            );



            return contentNode;



            //return BX.create('DIV', {props: {className: 'bx-soa-section-content' + (!!notFluid ? '' : ' container-fluid')}});

        },



        getPersonTypeControl: function (node) {

            if (!this.result.PERSON_TYPE)

                return;



            this.result.PERSON_TYPE = this.getPersonTypeSortedArray(this.result.PERSON_TYPE);



            var personTypesCount = this.result.PERSON_TYPE.length,

                currentType, oldPersonTypeId, i,

                input, options = [], label, delimiter = false;



            if (personTypesCount > 1) {

                input = BX.create('DIV', {

                    props: {className: 'form-group'},

                    children: [

                        BX.create('LABEL', {

                            props: {className: 'bx-soa-custom-label'},

                            html: this.params.MESS_PERSON_TYPE

                        }),

                        BX.create('BR')

                    ]

                });

                node.appendChild(input);

                node = input;

            }



            if (personTypesCount > 2) {

                for (i in this.result.PERSON_TYPE) {

                    if (this.result.PERSON_TYPE.hasOwnProperty(i)) {

                        currentType = this.result.PERSON_TYPE[i];

                        options.push(BX.create('OPTION', {

                            props: {

                                value: currentType.ID,

                                selected: currentType.CHECKED == 'Y'

                            },

                            text: currentType.NAME

                        }));



                        if (currentType.CHECKED == 'Y')

                            oldPersonTypeId = currentType.ID;

                    }



                }

                node.appendChild(BX.create('SELECT', {

                    props: {name: 'PERSON_TYPE', className: 'form-control'},

                    children: options,

                    events: {change: BX.proxy(this.sendRequest, this)}

                }));



                this.regionBlockNotEmpty = true;

            } else if (personTypesCount == 2) {

                for (i in this.result.PERSON_TYPE) {

                    if (this.result.PERSON_TYPE.hasOwnProperty(i)) {

                        currentType = this.result.PERSON_TYPE[i];

                        label = BX.create('LABEL', {

                            children: [

                                BX.create('INPUT', {

                                    attrs: {checked: currentType.CHECKED == 'Y'},

                                    props: {type: 'radio', name: 'PERSON_TYPE', value: currentType.ID}

                                }),

                                BX.util.htmlspecialchars(currentType.NAME)

                            ],

                            events: {change: BX.proxy(this.sendRequest, this)}

                        });



                        if (delimiter)

                            node.appendChild(BX.create('BR'));



                        node.appendChild(BX.create('DIV', {props: {className: 'radio-inline'}, children: [label]}));

                        delimiter = true;



                        if (currentType.CHECKED == 'Y')

                            oldPersonTypeId = currentType.ID;

                    }

                }



                this.regionBlockNotEmpty = true;

            } else {

                for (i in this.result.PERSON_TYPE)

                    if (this.result.PERSON_TYPE.hasOwnProperty(i))

                        node.appendChild(BX.create('INPUT', {

                            props: {

                                type: 'hidden',

                                name: 'PERSON_TYPE',

                                value: this.result.PERSON_TYPE[i].ID

                            }

                        }));

            }



            if (oldPersonTypeId) {

                node.appendChild(

                    BX.create('INPUT', {

                        props: {

                            type: 'hidden',

                            name: 'PERSON_TYPE_OLD',

                            value: oldPersonTypeId



                        }

                    })

                );

            }

        },



        getProfilesControl: function (node) {

            var profilesLength = BX.util.object_keys(this.result.USER_PROFILES).length,

                i, label, options = [],

                profileChangeInput, input;



            if (profilesLength) {

                if (

                    this.params.ALLOW_USER_PROFILES === 'Y'

                    && (profilesLength > 1 || this.params.ALLOW_NEW_PROFILE === 'Y')

                ) {

                    this.regionBlockNotEmpty = true;



                    label = BX.create('LABEL', {

                        props: {className: 'bx-soa-custom-label'},

                        html: this.params.MESS_SELECT_PROFILE

                    });



                    for (i in this.result.USER_PROFILES) {

                        if (this.result.USER_PROFILES.hasOwnProperty(i)) {

                            options.unshift(

                                BX.create('OPTION', {

                                    props: {

                                        value: this.result.USER_PROFILES[i].ID,

                                        selected: this.result.USER_PROFILES[i].CHECKED === 'Y'

                                    },

                                    html: this.result.USER_PROFILES[i].NAME

                                })

                            );

                        }

                    }



                    if (this.params.ALLOW_NEW_PROFILE === 'Y') {

                        options.unshift(BX.create('OPTION', {

                            props: {value: 0},

                            text: BX.message('SOA_PROP_NEW_PROFILE')

                        }));

                    }



                    profileChangeInput = BX.create('INPUT', {

                        props: {

                            type: 'hidden',

                            value: 'N',

                            id: 'profile_change',

                            name: 'profile_change'

                        }

                    });

                    input = BX.create('SELECT', {

                        props: {className: 'form-control', name: 'PROFILE_ID'},

                        children: options,

                        events: {

                            change: BX.delegate(function () {

                                BX('profile_change').value = 'Y';

                                this.sendRequest();

                            }, this)

                        }

                    });



                    node.appendChild(

                        BX.create('DIV', {

                            props: {className: 'form-group bx-soa-location-input-container'},

                            children: [label, profileChangeInput, input]

                        })

                    );

                } else {

                    for (i in this.result.USER_PROFILES) {

                        if (

                            this.result.USER_PROFILES.hasOwnProperty(i)

                            && this.result.USER_PROFILES[i].CHECKED === 'Y'

                        ) {

                            node.appendChild(

                                BX.create('INPUT', {

                                    props: {

                                        name: 'PROFILE_ID',

                                        type: 'hidden',

                                        value: this.result.USER_PROFILES[i].ID

                                    }

                                })

                            );

                        }

                    }

                }

            }

        },



        getPersonTypeSortedArray: function (objPersonType) {

            var personTypes = [], k;



            for (k in objPersonType) {

                if (objPersonType.hasOwnProperty(k)) {

                    personTypes.push(objPersonType[k]);

                }

            }



            return personTypes.sort(function (a, b) {

                return parseInt(a.SORT) - parseInt(b.SORT)

            });

        },



        getDeliveryLocationInput: function (node) {

            var currentProperty, locationId, altId, location, k, altProperty,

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

                this.regionBlockNotEmpty = true;



                labelHtml = '<label class="bx-soa-custom-label" for="soa-property-' + parseInt(locationId) + '">'

                    + (currentProperty.REQUIRED == 'Y' ? '<span class="bx-authform-starrequired">*</span> ' : '')

                    + BX.util.htmlspecialchars(currentProperty.NAME)

                    + (currentProperty.DESCRIPTION.length ? ' <small>(' + BX.util.htmlspecialchars(currentProperty.DESCRIPTION) + ')</small>' : '')

                    + '</label>';



                currentLocation = location[0].output;

                insertedLoc = BX.create('DIV', {

                    attrs: {'data-property-id-row': locationId},

                    props: {className: 'form-group bx-soa-location-input-container'},

                    style: {visibility: 'hidden'},

                    html: /*labelHtml + */ currentLocation.HTML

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

            }



            if (location && location[0] && location[0].showAlt && altId > 0) {

                for (k in this.result.ORDER_PROP.properties) {

                    if (parseInt(this.result.ORDER_PROP.properties[k].ID) == altId) {

                        altProperty = this.result.ORDER_PROP.properties[k];

                        break;

                    }

                }

            }



            if (altProperty) {

                altNode = BX.create('DIV', {

                    attrs: {'data-property-id-row': altProperty.ID},

                    props: {className: "bx-soa-location-input-container input-group order-custom__input"}

                });



                if (altProperty.REQUIRED == 'Y')

                    BX.addClass(altNode, 'required');



                labelTextHtml = BX.util.htmlspecialchars(altProperty.NAME);



                label = BX.create('LABEL', {

                    attrs: {for: 'altProperty'},

                    props: {className: 'bx-soa-custom-label suggestions-input'},

                    html: labelTextHtml

                });



                input = BX.create('INPUT', {

                    props: {

                        id: 'altProperty',

                        type: 'text',

                        placeholder: altProperty.NAME,

                        autocomplete: 'city',

                        className: 'form-control bx-soa-customer-input bx-ios-fix',

                        name: 'ORDER_PROP_' + altProperty.ID,

                        value: altProperty.VALUE

                    }

                });



                altNode.appendChild(input);

                altNode.appendChild(label);

                node.appendChild(altNode);



                this.bindValidation(altProperty.ID, altNode);

            }



            this.getZipLocationInput(node);



            /*

            if (location && location[0]) {

                node.appendChild(

                    BX.create('DIV', {

                        props: {className: 'bx-soa-reference'},

                        html: this.params.MESS_REGION_REFERENCE

                    })

                );

            }

             */

        },



        getLocationString: function (node) {

            if (!node)

                return '';



            var locationInputNode = node.querySelector('.bx-ui-sls-route'),

                locationString = '',

                locationSteps, i, altLoc;



            if (locationInputNode && locationInputNode.value && locationInputNode.value.length)

                locationString = locationInputNode.value;

            else {

                locationSteps = node.querySelectorAll('.bx-ui-combobox-fake.bx-combobox-fake-as-input');

                for (i = locationSteps.length; i--;) {

                    if (locationSteps[i].innerHTML.indexOf('...') >= 0)

                        continue;



                    if (locationSteps[i].innerHTML.indexOf('---') >= 0) {

                        altLoc = BX('altProperty');

                        if (altLoc && altLoc.value.length)

                            locationString += altLoc.value;



                        continue;

                    }



                    if (locationString.length)

                        locationString += ', ';



                    locationString += locationSteps[i].innerHTML;

                }



                if (locationString.length == 0)

                    locationString = BX.message('SOA_NOT_SPECIFIED');

            }



            return locationString;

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



                propsItemNode = BX.create('DIV', {props: {className: "form-group bx-soa-location-input-container"}});

                propsItemNode.setAttribute('data-property-id-row', zipProperty.ID);



                labelTextHtml = zipProperty.REQUIRED == 'Y' ? '<span class="bx-authform-starrequired">*</span> ' : '';

                labelTextHtml += BX.util.htmlspecialchars(zipProperty.NAME);



                label = BX.create('LABEL', {

                    attrs: {'for': 'zipProperty'},

                    props: {className: 'bx-soa-custom-label'},

                    html: labelTextHtml

                });

                input = BX.create('INPUT', {

                    props: {

                        id: 'zipProperty',

                        type: 'text',

                        placeholder: zipProperty.DESCRIPTION,

                        autocomplete: 'zip',

                        className: 'form-control bx-soa-customer-input bx-ios-fix',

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



                this.bindValidation(zipProperty.ID, propsItemNode);

            }

        },



        createTotalBlockItem: function(name,value,className)

        {

            return BX.create('DIV',{props:{className:'order-custom__cartItem'},children: [

                    BX.create('SPAN',{html: name}),

                    BX.create('SPAN',{props:{className: className}, html: value}),

                ]});

        },



        createSummaryRow: function (label, value, kind, originalValue) {
            var amount = BX.create('DIV', {
                props: {className: kind === 'total' ? 'data price-s' : 'body s'},
                html: value
            });
            if (originalValue) {
                amount = BX.create('DIV', {props: {className: 'flex center checkout__summary-prices'}, children: [
                    BX.create('SPAN', {props: {className: 'body s muted'}, html: originalValue}),
                    amount
                ]});
            }
            return BX.create('DIV', {
                props: {className: 'item flex space-between' + (kind === 'total' ? ' total' : '')},
                attrs: {'data-summary-row': kind},
                children: [
                    BX.create('DIV', {props: {className: 'label strong'}, text: label}),
                    amount
                ]
            });
        },

        renderCheckoutOffers: function () {
            var couponBlock = this.orderBlockNode.querySelector('[data-checkout-coupon]');
            var message = couponBlock.querySelector('[data-coupon-message]');
            var list = couponBlock.querySelector('[data-coupon-list]');
            var disclosure = couponBlock.querySelector('[data-coupon-open]');
            var coupons = this.result.COUPON_LIST || [];
            var input = couponBlock.querySelector('[data-coupon-input]');
            var current = this.couponAttempt && coupons.find(function (coupon) {
                return coupon.COUPON.toLowerCase() === this.couponAttempt.toLowerCase();
            }, this);
            var applied = coupons.filter(function (coupon) { return coupon.JS_STATUS === 'APPLIED'; });
            var messageText = this.couponFeedback || '';
            var pending = messageText === 'Проверяем промокод…' || messageText === 'Удаляем промокод…';
            if (!pending && current && current.JS_STATUS !== 'APPLIED') {
                messageText = current.JS_STATUS === 'ENTERED' ? 'Промокод не применим к текущей корзине'
                    : 'Промокод не найден или срок действия истёк';
            }
            var invalid = Boolean(messageText && !pending);
            couponBlock.toggleAttribute('data-invalid', invalid);
            input.setAttribute('aria-invalid', String(invalid));
            if (applied.length)
                this.couponExpanded = false;
            disclosure.hidden = Boolean(applied.length || this.couponExpanded);
            disclosure.setAttribute('aria-expanded', String(Boolean(this.couponExpanded)));
            couponBlock.querySelector('[data-coupon-entry]').hidden = !this.couponExpanded;
            list.hidden = !applied.length;
            message.textContent = messageText;
            message.hidden = !messageText;
            BX.cleanNode(list);
            var couponDiscount = applied.length === 1 && this.result.TOTAL.FORMULA_COUPON_DISCOUNT_FORMATED;
            applied.forEach(function (coupon) {
                var details = [BX.create('SPAN', {text: 'Промокод ' + coupon.COUPON + ' применён'})];
                if (couponDiscount)
                    details.push(BX.create('SPAN', {props: {className: 'checkout__coupon-amount'}, html: '− ' + couponDiscount}));
                list.appendChild(BX.create('LI', {children: [
                    BX.create('P', {children: details}),
                    BX.create('BUTTON', {
                        attrs: {type: 'button', 'data-coupon-remove': coupon.COUPON, className: 'link-slide underline dashed',
                            'aria-label': 'Убрать промокод ' + coupon.COUPON},
                        text: 'убрать'
                    })
                ]}));
            });
            if (current && current.JS_STATUS === 'APPLIED') {
                input.value = '';
                this.couponAttempt = '';
            }

            var bonus = this.result.LOGICTIM_BONUS;
            var bonusBlock = this.orderBlockNode.querySelector('[data-checkout-bonus]');
            var canApply = bonus && bonus.FORMULA_BONUS_PREVIEW_AVAILABLE === true;
            var toggle = bonusBlock.querySelector('[data-bonus-toggle]');
            bonusBlock.hidden = bonusBlock.hasAttribute('data-preview-disabled') || !canApply;
            if (bonusBlock.hidden)
                this.bonusPreview = false;
            else
                bonusBlock.querySelector('[data-bonus-label]').textContent =
                    'Списать ' + Number(bonus.MAX_BONUS).toLocaleString('ru-RU') + ' баллов';
            toggle.checked = Boolean(this.bonusPreview);
            toggle.dataset.unavailable = canApply ? 'N' : 'Y';
            toggle.disabled = !canApply || Boolean(this.BXFormPosting || this.basketSyncPending);
        },

        editTotalBlock: function () {

            BX.cleanNode(this.totalBlockNode);

            var total = this.result.TOTAL;
            this.totalBlockNode.appendChild(this.createSummaryRow('Товары', total.PRICE_WITHOUT_DISCOUNT || total.ORDER_PRICE_FORMATED, 'products'));
            this.totalBlockNode.appendChild(this.createSummaryRow('Доставка', total.DELIVERY_PRICE_FORMATED, 'delivery'));

            var bonus = this.result.LOGICTIM_BONUS;
            if (this.bonusPreview && !(bonus && Number(bonus.PAY_BONUS) > 0))
                this.bonusPreview = false;
            this.renderCheckoutOffers();
            if (this.bonusPreview && bonus && Number(bonus.PAY_BONUS) > 0) {
                this.totalBlockNode.appendChild(this.createSummaryRow('Списание бонусов', '− ' + bonus.PAY_BONUS_FORMATED, 'bonus'));
            }
            if (total.FORMULA_COUPON_DISCOUNT_FORMATED)
                this.totalBlockNode.appendChild(this.createSummaryRow('Промокод', '− ' + total.FORMULA_COUPON_DISCOUNT_FORMATED, 'coupon'));

            var original = Number(total.FORMULA_ORIGINAL_TOTAL) > Number(total.ORDER_TOTAL_PRICE)
                ? total.FORMULA_ORIGINAL_TOTAL_FORMATED : '';
            this.totalBlockNode.appendChild(this.createSummaryRow('Итого', total.ORDER_TOTAL_PRICE_FORMATED, 'total', original));
        },



        totalBlockFixFont: function () {



        },



        getSelectedDelivery: function () {

            var deliveryCheckbox = this.deliveryBlockNode.querySelector('input[name=DELIVERY_ID]:checked'),

                currentDelivery = false,

                deliveryId, i;



            if (deliveryCheckbox) {

                deliveryId = deliveryCheckbox.value;



                for (i in this.result.DELIVERY) {

                    if (this.result.DELIVERY[i].ID == deliveryId) {

                        currentDelivery = this.result.DELIVERY[i];

                        break;

                    }

                }

            }



            return currentDelivery;

        },



        isPriceChanged: function (result) {

            var priceBefore = this.result.TOTAL.ORDER_TOTAL_LEFT_TO_PAY === null || this.result.TOTAL.ORDER_TOTAL_LEFT_TO_PAY === ''

                    ? this.result.TOTAL.ORDER_TOTAL_PRICE

                    : this.result.TOTAL.ORDER_TOTAL_LEFT_TO_PAY,

                priceAfter = result.order.TOTAL.ORDER_TOTAL_LEFT_TO_PAY === null ? result.order.TOTAL.ORDER_TOTAL_PRICE : result.order.TOTAL.ORDER_TOTAL_LEFT_TO_PAY;



            this.options.totalPriceChanged = parseFloat(priceBefore) != parseFloat(priceAfter);

        },



        bindValidation: function (id, propContainer) {

            if (!this.validation.properties || !this.validation.properties[id])

                return;



            var arProperty = this.validation.properties[id],

                data = this.getValidationData(arProperty, propContainer),

                i, k;



            if (data && data.inputs && data.action) {

                for (i = 0; i < data.inputs.length; i++) {

                    if (BX.type.isElementNode(data.inputs[i]))

                        BX.bind(data.inputs[i], data.action, BX.delegate(function () {

                            this.isValidProperty(data);

                        }, this));

                    else

                        for (k = 0; k < data.inputs[i].length; k++)

                            BX.bind(data.inputs[i][k], data.action, BX.delegate(function () {

                                this.isValidProperty(data);

                            }, this));

                }

            }

        },



        getValidationData: function (arProperty, propContainer) {

            if (!arProperty || !propContainer)

                return;



            var data = {}, inputs;



            switch (arProperty.TYPE) {

                case 'STRING':

                    data.action = 'change';

                    data.func = BX.delegate(function (input, fieldName) {

                        return this.validateString(input, arProperty, fieldName);

                    }, this);



                    inputs = propContainer.querySelectorAll('input[type=text]');

                    if (inputs.length) {

                        data.inputs = inputs;

                        break;

                    }

                    inputs = propContainer.querySelectorAll('textarea');

                    if (inputs.length)

                        data.inputs = inputs;

                    break;

                case 'LOCATION':

                    data.func = BX.delegate(function (input, fieldName) {

                        return this.validateLocation(input, arProperty, fieldName);

                    }, this);



                    inputs = propContainer.querySelectorAll('input.bx-ui-sls-fake[type=text]');

                    if (inputs.length) {

                        data.inputs = inputs;

                        data.action = 'keyup';

                        break;

                    }

                    inputs = propContainer.querySelectorAll('div.bx-ui-slst-pool');

                    if (inputs.length) {

                        data.inputs = inputs;

                    }

                    break;

                case 'Y/N':

                    data.inputs = propContainer.querySelectorAll('input[type=checkbox]');

                    data.action = 'change';

                    data.func = BX.delegate(function (input, fieldName) {

                        return this.validateCheckbox(input, arProperty, fieldName);

                    }, this);

                    break;

                case 'NUMBER':

                    data.inputs = propContainer.querySelectorAll('input[type=text]');

                    data.action = 'blur';

                    data.func = BX.delegate(function (input, fieldName) {

                        return this.validateNumber(input, arProperty, fieldName);

                    }, this);

                    break;

                case 'ENUM':

                    inputs = propContainer.querySelectorAll('input[type=radio]');

                    if (!inputs.length)

                        inputs = propContainer.querySelectorAll('input[type=checkbox]');



                    if (inputs.length) {

                        data.inputs = [inputs];

                        data.action = 'change';

                        data.func = BX.delegate(function (input, fieldName) {

                            return this.validateEnum(input, arProperty, fieldName);

                        }, this);

                        break;

                    }



                    inputs = propContainer.querySelectorAll('option');

                    if (inputs.length) {

                        data.inputs = [inputs];

                        data.action = 'click';

                        data.func = BX.delegate(function (input, fieldName) {

                            return this.validateSelect(input, arProperty, fieldName);

                        }, this);

                    }

                    break;

                case 'FILE':

                    data.inputs = propContainer.querySelectorAll('input[type=file]');

                    data.action = 'change';

                    data.func = BX.delegate(function (input, fieldName) {

                        return this.validateFile(input, arProperty, fieldName);

                    }, this);

                    break;

                case 'DATE':

                    data.inputs = propContainer.querySelectorAll('input[type=text]');

                    data.action = 'change';

                    data.func = BX.delegate(function (input, fieldName) {

                        return this.validateDate(input, arProperty, fieldName);

                    }, this);

                    break;

            }



            return data;

        },



        showErrorTooltip: function (tooltipId, targetNode, text) {

            if (!tooltipId || !targetNode || !text)

                return;



            var tooltip = BX('tooltip-' + tooltipId),

                tooltipInner, quickLocation;



            text = this.uniqueText(text, '<br>');



            if (tooltip) {

                tooltipInner = tooltip.querySelector('div.tooltip-inner');

            } else {

                tooltipInner = BX.create('DIV', {props: {className: 'tooltip-inner'}});

                tooltip = BX.create('DIV', {

                    props: {

                        id: 'tooltip-' + tooltipId,

                        className: 'bx-soa-tooltip bx-soa-tooltip-static bx-soa-tooltip-danger tooltip top'

                    },

                    children: [

                        BX.create('DIV', {props: {className: 'tooltip-arrow'}}),

                        tooltipInner

                    ]

                });



                quickLocation = targetNode.parentNode.querySelector('div.quick-locations');

                if (quickLocation)

                    targetNode = quickLocation;



                BX.insertAfter(tooltip, targetNode);

            }



            tooltipInner.innerHTML = text;



            if (tooltip.getAttribute('data-state') != 'opened') {

                tooltip.setAttribute('data-state', 'opened');

                tooltip.style.opacity = 0;

                tooltip.style.display = 'block';



                new BX.easing({

                    duration: 150,

                    start: {opacity: 0},

                    finish: {opacity: 100},

                    transition: BX.easing.transitions.quad,

                    step: function (state) {

                        tooltip.style.opacity = state.opacity / 100;

                    }

                }).animate();

            }

        },



        closeErrorTooltip: function (tooltipId) {

            var tooltip = BX('tooltip-' + tooltipId);

            if (tooltip) {

                tooltip.setAttribute('data-state', 'closed');



                new BX.easing({

                    duration: 150,

                    start: {opacity: 100},

                    finish: {opacity: 0},

                    transition: BX.easing.transitions.quad,

                    step: function (state) {

                        tooltip.style.opacity = state.opacity / 100;

                    },

                    complete: function () {

                        tooltip.style.display = 'none';

                    }

                }).animate();

            }

        },



        showValidationResult: function (inputs, errors) {

            if (!inputs || !inputs.length || !errors)

                return;



            var input0 = BX.type.isElementNode(inputs[0]) ? inputs[0] : inputs[0][0],

                formGroup = BX.findParent(input0, {tagName: 'DIV', className: 'form-group'}),

                label = formGroup.querySelector('label'),

                tooltipId, inputDiv, i;



            if (label)

                tooltipId = label.getAttribute('for');



            for (i = 0; i < inputs.length; i++) {

                inputDiv = BX.findParent(inputs[i], {tagName: 'DIV', className: 'form-group'});

                if (errors[i] && errors[i].length)

                    BX.addClass(inputDiv, 'has-error');

                else

                    BX.removeClass(inputDiv, 'has-error');

            }



            if (errors.length)

                this.showErrorTooltip(tooltipId, label, errors.join('<br>'));

            else

                this.closeErrorTooltip(tooltipId);

        },



        validateString: function (input, arProperty, fieldName) {

            if (!input || !arProperty)

                return [];



            var value = input.value,

                errors = [],

                name = BX.util.htmlspecialchars(arProperty.NAME),

                field = !!fieldName ? BX.message('SOA_FIELD') + ' "' + name + '"' : BX.message('SOA_FIELD'),

                re;



            if (arProperty.MULTIPLE === 'Y')

                return errors;



            if (arProperty.REQUIRED === 'Y' && value.length === 0)

                errors.push(field + ' ' + BX.message('SOA_REQUIRED'));



            if (value.length) {

                if (arProperty.MINLENGTH && arProperty.MINLENGTH > value.length)

                    errors.push(BX.message('SOA_MIN_LENGTH') + ' "' + name + '" ' + BX.message('SOA_LESS') + ' ' + arProperty.MINLENGTH + ' ' + BX.message('SOA_SYMBOLS'));



                if (arProperty.MAXLENGTH && arProperty.MAXLENGTH < value.length)

                    errors.push(BX.message('SOA_MAX_LENGTH') + ' "' + name + '" ' + BX.message('SOA_MORE') + ' ' + arProperty.MAXLENGTH + ' ' + BX.message('SOA_SYMBOLS'));



                if (arProperty.IS_EMAIL === 'Y') {

                    input.value = value = BX.util.trim(value);

                    if (value.length) {

                        re = /^(([^<>()[\]\.,;:\s@\"]+(\.[^<>()[\]\.,;:\s@\"]+)*)|(\".+\"))@(([^<>()[\]\.,;:\s@\"]+\.)+[^<>()[\]\.,;:\s@\"]{2,})$/i;

                        if (!re.test(value)) {

                            errors.push(BX.message('SOA_INVALID_EMAIL'));

                        }

                    }

                }



                if (value.length > 0 && arProperty.PATTERN && arProperty.PATTERN.length) {

                    re = new RegExp(arProperty.PATTERN);

                    if (!re.test(value))

                        errors.push(field + ' ' + BX.message('SOA_INVALID_PATTERN'));

                }

            }



            return errors;

        },



        validateLocation: function (input, arProperty, fieldName) {

            if (!input || !arProperty)

                return [];



            var parent = BX.findParent(input, {tagName: 'DIV', className: 'form-group'}),

                value = this.getLocationString(parent),

                errors = [],

                field = !!fieldName ? BX.message('SOA_FIELD') + ' "' + BX.util.htmlspecialchars(arProperty.NAME) + '"' : BX.message('SOA_FIELD');



            if (arProperty.MULTIPLE == 'Y' && arProperty.IS_LOCATION !== 'Y')

                return errors;



            if (arProperty.REQUIRED == 'Y' && (value.length == 0 || value == BX.message('SOA_NOT_SPECIFIED')))

                errors.push(field + ' ' + BX.message('SOA_REQUIRED'));



            return errors;

        },



        validateCheckbox: function (input, arProperty, fieldName) {

            if (!input || !arProperty)

                return [];



            var errors = [],

                field = !!fieldName ? BX.message('SOA_FIELD') + ' "' + BX.util.htmlspecialchars(arProperty.NAME) + '"' : BX.message('SOA_FIELD');



            if (arProperty.MULTIPLE == 'Y')

                return errors;



            if (arProperty.REQUIRED == 'Y' && !input.checked)

                errors.push(field + ' ' + BX.message('SOA_REQUIRED'));



            return errors;

        },



        validateNumber: function (input, arProperty, fieldName) {

            if (!input || !arProperty)

                return [];



            var value = input.value,

                errors = [],

                name = BX.util.htmlspecialchars(arProperty.NAME),

                field = !!fieldName ? BX.message('SOA_FIELD') + ' "' + name + '"' : BX.message('SOA_FIELD'),

                num, del;



            if (arProperty.MULTIPLE == 'Y')

                return errors;



            if (arProperty.REQUIRED == 'Y' && value.length == 0)

                errors.push(field + ' ' + BX.message('SOA_REQUIRED'));



            if (value.length) {

                if (!/[0-9]|\./.test(value))

                    errors.push(field + ' ' + BX.message('SOA_NOT_NUMERIC'));



                if (arProperty.MIN && parseFloat(arProperty.MIN) > parseFloat(value))

                    errors.push(BX.message('SOA_MIN_VALUE') + ' "' + name + '" ' + parseFloat(arProperty.MIN));



                if (arProperty.MAX && parseFloat(arProperty.MAX) < parseFloat(value))

                    errors.push(BX.message('SOA_MAX_VALUE') + ' "' + name + '" ' + parseFloat(arProperty.MAX));



                if (arProperty.STEP && parseFloat(arProperty.STEP) > 0) {

                    num = Math.abs(parseFloat(value) - (arProperty.MIN && parseFloat(arProperty.MIN) > 0 ? parseFloat(arProperty.MIN) : 0));

                    del = (num / parseFloat(arProperty.STEP)).toPrecision(12);

                    if (del != parseInt(del))

                        errors.push(field + ' ' + BX.message('SOA_NUM_STEP') + ' ' + arProperty.STEP);

                }

            }



            return errors;

        },



        validateEnum: function (inputs, arProperty, fieldName) {

            if (!inputs || !arProperty)

                return [];



            var values = [], errors = [], i,

                field = !!fieldName ? BX.message('SOA_FIELD') + ' "' + BX.util.htmlspecialchars(arProperty.NAME) + '"' : BX.message('SOA_FIELD');



            if (arProperty.MULTIPLE == 'Y')

                return errors;



            for (i = 0; i < inputs.length; i++)

                if (inputs[i].checked || inputs[i].selected)

                    values.push(i);



            if (arProperty.REQUIRED == 'Y' && values.length == 0)

                errors.push(field + ' ' + BX.message('SOA_REQUIRED'));



            return errors;

        },



        validateSelect: function (inputs, arProperty, fieldName) {

            if (!inputs || !arProperty)

                return [];



            var values = [], errors = [], i,

                field = !!fieldName ? BX.message('SOA_FIELD') + ' "' + BX.util.htmlspecialchars(arProperty.NAME) + '"' : BX.message('SOA_FIELD');



            if (arProperty.MULTIPLE == 'Y')

                return errors;



            for (i = 0; i < inputs.length; i++)

                if (inputs[i].selected)

                    values.push(i);



            if (arProperty.REQUIRED == 'Y' && values.length == 0)

                errors.push(field + ' ' + BX.message('SOA_REQUIRED'));



            return errors;

        },



        validateFile: function (inputs, arProperty, fieldName) {

            if (!inputs || !arProperty)

                return [];



            var errors = [], i,

                files = inputs.files || [],

                field = !!fieldName ? BX.message('SOA_FIELD') + ' "' + BX.util.htmlspecialchars(arProperty.NAME) + '"' : BX.message('SOA_FIELD'),

                defaultValue = inputs.previousSibling.value,

                file, fileName, splittedName, fileExtension;



            if (arProperty.MULTIPLE == 'Y')

                return errors;



            if (

                arProperty.REQUIRED == 'Y' && files.length == 0 && defaultValue == ''

                && (!arProperty.DEFAULT_VALUE || !arProperty.DEFAULT_VALUE.length)

            ) {

                errors.push(field + ' ' + BX.message('SOA_REQUIRED'));

            } else {

                for (i = 0; i < files.length; i++) {

                    file = files[i];

                    fileName = BX.util.htmlspecialchars(file.name);

                    splittedName = file.name.split('.');

                    fileExtension = splittedName.length > 1 ? splittedName[splittedName.length - 1].toLowerCase() : '';



                    if (arProperty.ACCEPT.length > 0 && (fileExtension.length == 0 || arProperty.ACCEPT.indexOf(fileExtension) == '-1'))

                        errors.push(BX.message('SOA_BAD_EXTENSION') + ' "' + fileName + '" (' + BX.util.htmlspecialchars(arProperty.ACCEPT) + ')');



                    if (file.size > parseInt(arProperty.MAXSIZE))

                        errors.push(BX.message('SOA_MAX_SIZE') + ' "' + fileName + '" (' + this.getSizeString(arProperty.MAXSIZE, 1) + ')');

                }

            }



            return errors;

        },



        validateDate: function (input, arProperty, fieldName) {

            if (!input || !arProperty)

                return [];



            var value = input.value,

                errors = [],

                name = BX.util.htmlspecialchars(arProperty.NAME),

                field = !!fieldName ? BX.message('SOA_FIELD') + ' "' + name + '"' : BX.message('SOA_FIELD');



            if (arProperty.MULTIPLE == 'Y')

                return errors;



            if (arProperty.REQUIRED == 'Y' && value.length == 0)

                errors.push(field + ' ' + BX.message('SOA_REQUIRED'));



            return errors;

        },



        editPaySystemBlock: function () {

            var node = this.paySystemBlockNode,

                paySystemContent;



            if (this.initialized.paySystem) {

                BX.remove(BX.lastChild(node));

                node.appendChild(BX.firstChild(this.paySystemHiddenBlockNode));

            } else {

                paySystemContent = node.querySelector('.bx-soa-section-content');

                if (!paySystemContent) {

                    paySystemContent = this.getNewContainer(node, 3, 'Способ оплаты');

                } else

                    BX.cleanNode(paySystemContent);



                this.getErrorContainer(paySystemContent);

                this.editPaySystemItems(paySystemContent);



                //this.editPaySystemInfo(paySystemNode);



                if (this.params.SHOW_COUPONS_PAY_SYSTEM == 'Y')

                    this.editCoupons(paySystemContent);



            }

        },



        editPaySystemItems: function (paySystemNode) {
            var systems = this.result.PAY_SYSTEM || [];
            paySystemNode.appendChild(BX.create('DIV', {props: {className: 'heading s'}, text: 'Способ оплаты'}));
            if (!systems.length) {
                paySystemNode.appendChild(BX.create('P', {props: {className: 'body s'}, text: 'Нет доступных способов оплаты'}));
                return;
            }

            systems.forEach(function (item, index) {
                paySystemNode.appendChild(this.createPaySystemItem(item, index === 0, index === systems.length - 1));
            }, this);
        },

        checkoutPaymentLabel: function (name) {
            if (/^ю[кk]assa$/i.test(name))
                return 'картой';
            if (/^наличными курьеру$/i.test(name))
                return this.isCheckoutPickup() ? 'наличными/картой в магазине' : 'наличными курьеру';
            return name;
        },

        createPaySystemItem: function (item, first, last) {
            var id = 'ID_PAY_SYSTEM_ID_' + item.ID;
            var row = BX.create('DIV', {
                props: {className: 'radio-item flex space-between' + (first ? ' first' : '') + (last ? ' last' : '')},
                children: [BX.create('LABEL', {
                    props: {className: 'radio'},
                    attrs: {'for': id},
                    children: [
                        BX.create('INPUT', {
                            props: {id: id, name: 'PAY_SYSTEM_ID', type: 'radio', value: item.ID, checked: item.CHECKED === 'Y'},
                            events: {change: BX.proxy(this.selectPaySystem, this)}
                        }),
                        BX.create('SPAN', {props: {className: 'box'}}),
                        BX.create('P', {props: {className: 'body s'}, text: this.checkoutPaymentLabel(item.NAME)})
                    ]
                })]
            });
            var logo = this.getImageSources(item, 'PSA_LOGOTIP');
            var src = logo && (logo.src_1x || logo.src_orig);
            if (/^ю[кk]assa$/i.test(item.NAME)) {
                var marks = BX.create('UL', {props: {className: 'payment'}, attrs: {'aria-hidden': 'true'}});
                ['mir', 'yookassa', 'alpha', 'sber', 'yandex'].forEach(function (mark) {
                    var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    var use = document.createElementNS(svg.namespaceURI, 'use');
                    use.setAttribute('href', this.templateFolder.split('/components/')[0] + '/sprites/common.svg#' + mark);
                    svg.appendChild(use);
                    marks.appendChild(BX.create('LI', {children: [svg]}));
                }, this);
                row.appendChild(marks);
            } else if (this.isCheckoutPickup() && /^наличными курьеру$/i.test(item.NAME)) {
                row.appendChild(BX.create('UL', {props: {className: 'payment'}, attrs: {'aria-hidden': 'true'}, children: [
                    BX.create('LI', {children: [this.checkoutSymbol('checkout-cash')]})
                ]}));
            } else if (src) {
                row.appendChild(BX.create('IMG', {
                    props: {className: 'checkout__payment-logo'},
                    attrs: {src: src, alt: ''}
                }));
            }
            return row;
        },

        editPaySystemInfo: function (paySystemNode) {

            if (!this.result.PAY_SYSTEM || (this.result.PAY_SYSTEM.length == 0 && this.result.PAY_FROM_ACCOUNT != 'Y'))

                return;



            var paySystemInfoContainer = BX.create('DIV', {

                    props: {

                        className: (this.result.PAY_SYSTEM.length == 0 ? 'col-sm-12' : 'col-sm-5') + ' bx-soa-pp-desc-container'

                    }

                }),

                innerPs, extPs, delimiter, currentPaySystem,

                logotype, logoNode, subTitle, label, title, price;



            BX.cleanNode(paySystemInfoContainer);



            if (this.result.PAY_FROM_ACCOUNT == 'Y')

                innerPs = this.getInnerPaySystem(paySystemInfoContainer);



            currentPaySystem = this.getSelectedPaySystem();

            if (currentPaySystem) {

                logoNode = BX.create('DIV', {props: {className: 'bx-soa-pp-company-image'}});

                logotype = this.getImageSources(currentPaySystem, 'PSA_LOGOTIP');

                if (logotype && logotype.src_2x) {

                    logoNode.setAttribute('style',

                        'background-image: url("' + logotype.src_1x + '");' +

                        'background-image: -webkit-image-set(url("' + logotype.src_1x + '") 1x, url("' + logotype.src_2x + '") 2x)'

                    );

                } else {

                    logotype = logotype && logotype.src_1x || this.defaultPaySystemLogo;

                    logoNode.setAttribute('style', 'background-image: url("' + logotype + '");');

                }



                if (this.params.SHOW_PAY_SYSTEM_INFO_NAME == 'Y') {

                    subTitle = BX.create('DIV', {

                        props: {className: 'bx-soa-pp-company-subTitle'},

                        text: currentPaySystem.NAME

                    });

                }



                label = BX.create('DIV', {

                    props: {className: 'bx-soa-pp-company-logo'},

                    children: [

                        BX.create('DIV', {

                            props: {className: 'bx-soa-pp-company-graf-container'},

                            children: [logoNode]

                        })

                    ]

                });



                title = BX.create('DIV', {

                    props: {className: 'bx-soa-pp-company-block'},

                    children: [BX.create('DIV', {

                        props: {className: 'bx-soa-pp-company-desc'},

                        html: currentPaySystem.DESCRIPTION

                    })]

                });



                if (currentPaySystem.PRICE && parseFloat(currentPaySystem.PRICE) > 0) {

                    price = BX.create('UL', {

                        props: {className: 'bx-soa-pp-list'},

                        children: [

                            BX.create('LI', {

                                children: [

                                    BX.create('DIV', {

                                        props: {className: 'bx-soa-pp-list-termin'},

                                        html: this.params.MESS_PRICE + ':'

                                    }),

                                    BX.create('DIV', {

                                        props: {className: 'bx-soa-pp-list-description'},

                                        text: '~' + currentPaySystem.PRICE_FORMATTED

                                    })

                                ]

                            })

                        ]

                    });

                }



                extPs = BX.create('DIV', {children: [subTitle, label, title, price]});

            }



            if (innerPs && extPs)

                delimiter = BX.create('HR', {props: {className: 'bxe-light'}});



            paySystemInfoContainer.appendChild(

                BX.create('DIV', {

                    props: {className: 'bx-soa-pp-company'},

                    children: [innerPs, delimiter, extPs]

                })

            );

            paySystemNode.appendChild(paySystemInfoContainer);

        },



        getInnerPaySystem: function () {

            if (!this.result.CURRENT_BUDGET_FORMATED || !this.result.PAY_CURRENT_ACCOUNT || !this.result.INNER_PAY_SYSTEM)

                return;



            var accountOnly = this.params.ONLY_FULL_PAY_FROM_ACCOUNT && (this.params.ONLY_FULL_PAY_FROM_ACCOUNT == 'Y'),

                isSelected = this.result.PAY_CURRENT_ACCOUNT && (this.result.PAY_CURRENT_ACCOUNT == 'Y'),

                paySystem = this.result.INNER_PAY_SYSTEM,

                logotype, logoNode, subTitle, label, title, hiddenInput, htmlString, innerPsDesc;



            if (this.params.SHOW_PAY_SYSTEM_INFO_NAME == 'Y') {

                subTitle = BX.create('DIV', {

                    props: {className: 'bx-soa-pp-company-subTitle'},

                    text: paySystem.NAME

                });

            }



            logoNode = BX.create('DIV', {props: {className: 'bx-soa-pp-company-image'}});

            logotype = this.getImageSources(paySystem, 'LOGOTIP');

            if (logotype && logotype.src_2x) {

                logoNode.setAttribute('style',

                    'background-image: url("' + logotype.src_1x + '");' +

                    'background-image: -webkit-image-set(url("' + logotype.src_1x + '") 1x, url("' + logotype.src_2x + '") 2x)'

                );

            } else {

                logotype = logotype && logotype.src_1x || this.defaultPaySystemLogo;

                logoNode.setAttribute('style', 'background-image: url("' + logotype + '");');

            }



            label = BX.create('DIV', {

                props: {className: 'bx-soa-pp-company-logo'},

                children: [

                    BX.create('DIV', {

                        props: {className: 'bx-soa-pp-company-graf-container'},

                        children: [

                            BX.create('INPUT', {

                                props: {

                                    type: 'checkbox',

                                    className: 'bx-soa-pp-company-checkbox',

                                    name: 'PAY_CURRENT_ACCOUNT',

                                    value: 'Y',

                                    checked: isSelected

                                }

                            }),

                            logoNode

                        ],

                        events: {

                            click: BX.proxy(this.selectPaySystem, this)

                        }

                    })

                ]

            });



            if (paySystem.DESCRIPTION && paySystem.DESCRIPTION.length) {

                title = BX.create('DIV', {

                    props: {className: 'bx-soa-pp-company-block'},

                    children: [BX.create('DIV', {

                        props: {className: 'bx-soa-pp-company-desc'},

                        html: paySystem.DESCRIPTION

                    })]

                });

            }



            hiddenInput = BX.create('INPUT', {

                props: {

                    type: 'hidden',

                    name: 'PAY_CURRENT_ACCOUNT',

                    value: 'N'

                }

            });



            htmlString = this.params.MESS_INNER_PS_BALANCE + ' <b class="wsnw">' + this.result.CURRENT_BUDGET_FORMATED

                + '</b><br>' + (accountOnly ? BX.message('SOA_PAY_ACCOUNT3') : '');

            innerPsDesc = BX.create('DIV', {props: {className: 'bx-soa-pp-company-desc'}, html: htmlString});



            return BX.create('DIV', {

                props: {className: 'bx-soa-pp-inner-ps' + (isSelected ? ' bx-selected' : '')},

                children: [hiddenInput, subTitle, label, title, innerPsDesc]

            });

        },



        editCoupons: function (basketItemsNode) {

            var couponsList = this.getCouponsList(true),

                couponsLabel = this.getCouponsLabel(true),

                couponsBlock = BX.create('DIV', {

                    props: {className: 'bx-soa-coupon-block'},

                    children: [

                        BX.create('DIV', {

                            props: {className: 'bx-soa-coupon-input'},

                            children: [

                                BX.create('INPUT', {

                                    props: {

                                        className: 'form-control bx-ios-fix',

                                        type: 'text'

                                    },

                                    events: {

                                        change: BX.delegate(function (event) {

                                            var newCoupon = BX.getEventTarget(event);

                                            if (newCoupon && newCoupon.value) {

                                                this.sendRequest('enterCoupon', newCoupon.value);

                                                newCoupon.value = '';

                                            }

                                        }, this)

                                    }

                                })

                            ]

                        }),

                        BX.create('SPAN', {props: {className: 'bx-soa-coupon-item'}, children: couponsList})

                    ]

                });



            basketItemsNode.appendChild(

                BX.create('DIV', {

                    props: {className: 'bx-soa-coupon'},

                    children: [

                        couponsLabel,

                        couponsBlock

                    ]

                })

            );

        },



        getCouponsList: function (active) {

            var couponsList = [], i;



            for (i = 0; i < this.result.COUPON_LIST.length; i++) {

                if (active || (!active && this.result.COUPON_LIST[i].JS_STATUS == 'APPLIED')) {

                    couponsList.push(this.getCouponNode({

                        text: this.result.COUPON_LIST[i].COUPON,

                        desc: this.result.COUPON_LIST[i].JS_CHECK_CODE,

                        status: this.result.COUPON_LIST[i].JS_STATUS

                    }, active));

                }

            }



            return couponsList;

        },



        getCouponNode: function (coupon, active) {

            var couponName = BX.util.htmlspecialchars(coupon.text) || '',

                couponDesc = coupon.desc && coupon.desc.length

                    ? coupon.desc.charAt(0).toUpperCase() + coupon.desc.slice(1)

                    : BX.message('SOA_NOT_FOUND'),

                couponStatus = coupon.status || 'BAD',

                couponItem, tooltip;



            switch (couponStatus.toUpperCase()) {

                case 'ENTERED':

                    couponItem = 'used';

                    tooltip = 'warning';

                    break;

                case 'BAD':

                    couponItem = tooltip = 'danger';

                    break;

                default:

                    couponItem = tooltip = 'success';

            }



            return BX.create('STRONG', {

                attrs: {

                    'data-coupon': couponName,

                    className: 'bx-soa-coupon-item-' + couponItem

                },

                children: active ? [

                    couponName || '',

                    BX.create('SPAN', {

                        props: {className: 'bx-soa-coupon-remove'},

                        events: {

                            click: BX.delegate(function (e) {

                                var target = e.target || e.srcElement,

                                    coupon = BX.findParent(target, {tagName: 'STRONG'});



                                if (coupon && coupon.getAttribute('data-coupon')) {

                                    this.sendRequest('removeCoupon', coupon.getAttribute('data-coupon'))

                                }

                            }, this)

                        }

                    }),

                    BX.create('SPAN', {

                        props: {

                            className: 'bx-soa-tooltip bx-soa-tooltip-coupon bx-soa-tooltip-' + tooltip + ' tooltip top'

                        },

                        children: [

                            BX.create('SPAN', {props: {className: 'tooltip-arrow'}}),

                            BX.create('SPAN', {props: {className: 'tooltip-inner'}, text: couponDesc})

                        ]

                    })

                ] : [couponName]

            });

        },



        getCouponsLabel: function (active) {

            return BX.create('DIV', {

                props: {className: 'bx-soa-coupon-label'},

                children: active

                    ? [BX.create('LABEL', {html: this.params.MESS_USE_COUPON + ':'})]

                    : [this.params.MESS_COUPON + ':']

            });

        },



        addCoupon: function (coupon) {

            var couponListNodes = this.orderBlockNode.querySelectorAll('.bx-soa-coupon:not(.bx-soa-coupon-item-fixed) .bx-soa-coupon-item');



            for (var i = 0; i < couponListNodes.length; i++) {

                if (couponListNodes[i].querySelector('[data-coupon="' + BX.util.htmlspecialchars(coupon) + '"]'))

                    break;



                couponListNodes[i].appendChild(this.getCouponNode({text: coupon}, true, 'bx-soa-coupon-item-danger'));

            }

        },



        removeCoupon: function (coupon) {

            var couponNodes = this.orderBlockNode.querySelectorAll('[data-coupon="' + BX.util.htmlspecialchars(coupon) + '"]'),

                i;



            for (i in couponNodes) {

                if (couponNodes.hasOwnProperty(i)) {

                    BX.remove(couponNodes[i]);

                }

            }

        },



        getSelectedPaySystem: function () {

            var paySystemCheckbox = this.paySystemBlockNode.querySelector('input[name=PAY_SYSTEM_ID]:checked'),

                currentPaySystem = null, paySystemId, i;



            if (!paySystemCheckbox)

                paySystemCheckbox = this.paySystemHiddenBlockNode.querySelector('input[name=PAY_SYSTEM_ID]:checked');



            if (!paySystemCheckbox)

                paySystemCheckbox = this.paySystemHiddenBlockNode.querySelector('input[type=hidden][name=PAY_SYSTEM_ID]');



            if (paySystemCheckbox) {

                paySystemId = paySystemCheckbox.value;



                for (i = 0; i < this.result.PAY_SYSTEM.length; i++) {

                    if (this.result.PAY_SYSTEM[i].ID == paySystemId) {

                        currentPaySystem = this.result.PAY_SYSTEM[i];

                        break;

                    }

                }

            }



            return currentPaySystem;

        },



        isSelectedInnerPayment: function () {

            var innerPaySystemCheckbox = this.paySystemBlockNode.querySelector('input[type=checkbox][name=PAY_CURRENT_ACCOUNT]');



            if (!innerPaySystemCheckbox)

                innerPaySystemCheckbox = this.paySystemHiddenBlockNode.querySelector('input[type=checkbox][name=PAY_CURRENT_ACCOUNT]');



            return innerPaySystemCheckbox && innerPaySystemCheckbox.checked;

        },



        selectPaySystem: function (event) {

            if (!this.orderBlockNode || !event)

                return;



            var target = event.target || event.srcElement,

                innerPaySystemSection = this.paySystemBlockNode.querySelector('div.bx-soa-pp-inner-ps'),

                innerPaySystemCheckbox = this.paySystemBlockNode.querySelector('input[type=checkbox][name=PAY_CURRENT_ACCOUNT]'),

                fullPayFromInnerPaySystem = this.result.TOTAL && parseFloat(this.result.TOTAL.ORDER_TOTAL_LEFT_TO_PAY) === 0;



            var innerPsAction = BX.hasClass(target, 'bx-soa-pp-inner-ps') ? target : BX.findParent(target, {className: 'bx-soa-pp-inner-ps'}),

                actionSection = BX.hasClass(target, 'bx-soa-pp-company') ? target : BX.findParent(target, {className: 'bx-soa-pp-company'}),

                actionInput, selectedSection;



            if (innerPsAction) {

                if (target.nodeName == 'INPUT')

                    innerPaySystemCheckbox.checked = !innerPaySystemCheckbox.checked;



                if (innerPaySystemCheckbox.checked) {

                    BX.removeClass(innerPaySystemSection, 'bx-selected');

                    innerPaySystemCheckbox.checked = false;

                } else {

                    BX.addClass(innerPaySystemSection, 'bx-selected');

                    innerPaySystemCheckbox.checked = true;

                }

            } else if (actionSection) {

                if (BX.hasClass(actionSection, 'bx-selected'))

                    return BX.PreventDefault(event);



                if (innerPaySystemCheckbox && innerPaySystemCheckbox.checked && fullPayFromInnerPaySystem) {

                    BX.addClass(actionSection, 'bx-selected');

                    actionInput = actionSection.querySelector('input[type=checkbox]');

                    actionInput.checked = true;

                    BX.removeClass(innerPaySystemSection, 'bx-selected');

                    innerPaySystemCheckbox.checked = false;

                } else {

                    selectedSection = this.paySystemBlockNode.querySelector('.bx-soa-pp-company.bx-selected');

                    BX.addClass(actionSection, 'bx-selected');

                    actionInput = actionSection.querySelector('input[type=checkbox]');

                    actionInput.checked = true;



                    if (selectedSection) {

                        BX.removeClass(selectedSection, 'bx-selected');

                        selectedSection.querySelector('input[type=checkbox]').checked = false;

                    }

                }

            }



            this.sendRequest();

        },



        editDeliveryBlock: function () {

            var node = this.deliveryBlockNode,

                deliveryContent, deliveryNode;



            if (this.initialized.delivery) {

                BX.remove(BX.lastChild(node));

                node.appendChild(BX.firstChild(this.deliveryHiddenBlockNode));

            } else {

                deliveryContent = node.querySelector('.bx-soa-section-content');

                if (!deliveryContent) {

                    deliveryContent = this.getNewContainer(node, 2, 'День доставки');

                } else

                    BX.cleanNode(deliveryContent);



                this.getErrorContainer(deliveryContent);



                let propsIterator = this.propertyCollection.getIterator(), property, settings;



                while (property = propsIterator()) {

                    settings = property.getSettings();



                    if (settings.CODE == 'DATE')

                    {

                        this.getPropertyRowNode(property, deliveryContent);

                    }

                }



                deliveryNode = BX.create('DIV', {props: {className: 'col-sm-9'}});

                this.editDeliveryItems(deliveryNode);



                deliveryContent.appendChild(deliveryNode);


                /*

                this.editDeliveryInfo(deliveryNode);



                if (this.params.SHOW_COUPONS_DELIVERY == 'Y')

                    this.editCoupons(deliveryContent);

                 */

            }

        },



        editDeliveryItems: function (deliveryNode) {

            if (!this.result.DELIVERY || this.result.DELIVERY.length <= 0)

                return;



            var deliveryItemsContainer = BX.create('DIV', {props: {className: 'checkout__delivery flex-column'}}),

                deliveryItemNode, k;



            deliveryItemsContainer.appendChild(BX.create('DIV',{

                props: {className: 'heading s checkout__delivery-title'},
                text: 'Способ доставки'

            }));



            this.result.DELIVERY = this.getDeliverySortedArray(this.result.DELIVERY);



            let deliveryItems = BX.create('DIV',{props:{className:'checkout__delivery-list flex-column'}});



            for (k = 0; k < this.result.DELIVERY.length; k++) {

                deliveryItemNode = this.createDeliveryItem(this.result.DELIVERY[k]);

                deliveryItems.appendChild(deliveryItemNode);

            }

            this.groupDeliveryModes(deliveryItems);


            let propsIterator = this.propertyCollection.getIterator(), property, settings,

                timeNode = BX.create('DIV', {props:{className: 'order-custom__getTimeSelector'}}),

                propNode;



            while (property = propsIterator()) {

                settings = property.getSettings();



                if (settings.CODE == 'HOUR' || settings.CODE == 'MINUTE' || settings.CODE == 'TIME_RANGE')

                {

                    propNode = BX.create('DIV',{props:{className: 'input-group order-custom__input'}});

                    this.insertEnumProperty(property, propNode);



                    propNode.querySelector('.soa-property-container').appendChild(BX.create('LABEL', {

                        text: property.getName()

                    }));



                    timeNode.appendChild(propNode);

                }

            }



            deliveryItems.appendChild(timeNode);







            deliveryItemsContainer.appendChild(deliveryItems);



            deliveryNode.appendChild(deliveryItemsContainer);



            /*****/


        },



        unmaskEmail: function () {

            $('#soa-property-2').inputmask('remove');

        },



        deliveryDateString: function (date) {
            return [String(date.getDate()).padStart(2, '0'), String(date.getMonth() + 1).padStart(2, '0'), date.getFullYear()].join('.');
        },

        isDeliveryTimeAvailable: function (property, value, date, now, delivery) {
            if (!value)
                return false;

            var hour = parseInt(value, 10);
            var today = this.deliveryDateString(now);
            var tomorrow = new Date(now);
            tomorrow.setDate(tomorrow.getDate() + 1);
            var lateHalf = now.getMinutes() >= 30;

            if (property === 'ORDER_PROP_23')
                return hour < 21 && (date !== today || hour >= now.getHours() + (lateHalf ? 2 : 1));

            if (property !== 'ORDER_PROP_15' || delivery !== '44')
                return true;

            if (hour >= 22)
                return false;
            if (date === today)
                return hour >= now.getHours() + (lateHalf ? 3 : 2);
            if (date === this.deliveryDateString(tomorrow))
                return hour >= (now.getHours() >= 20 ? 12 : 9);
            return hour >= 9;
        },

        collectDeliveryTime: function () {
            var date = this.orderBlockNode.querySelector('[name="ORDER_PROP_10"]');
            if (!date)
                return;

            var selected = Object.values(this.result.DELIVERY || {}).find(function (item) {
                return item.CHECKED === 'Y';
            });
            var values = {};
            this.orderBlockNode.querySelectorAll('select[data-buket-time]').forEach(function (select) {
                values[select.name] = select.value;
            });
            this.deliveryTimeDraft = this.deliveryTimeDraft || {};
            this.deliveryTimeDraft[String(selected && selected.ID)] = {date: date.value, values: values};
            this.deliveryDateDraft = date.value;
        },

        updateDeliveryTime: function () {
            var date = this.orderBlockNode.querySelector('[name="ORDER_PROP_10"]');
            if (!date)
                return;
            var now = new Date();
            var today = this.deliveryDateString(now);
            var delivery = this.orderBlockNode.querySelector('[name="DELIVERY_ID"]:checked');
            var deliveryId = delivery ? delivery.value : '';
            var dates = Array.from(this.deliveryBlockNode.querySelectorAll('[data-delivery-date]'));
            var selects = Array.from(this.deliveryBlockNode.querySelectorAll('select[data-buket-time]'));
            var hasTime = function (value) {
                return selects.every(function (select) {
                    return Array.from(select.options).some(function (option) {
                        return this.isDeliveryTimeAvailable(select.name, option.value, value, now, deliveryId);
                    }, this);
                }, this);
            }.bind(this);
            var todayAvailable = hasTime(today);
            dates.forEach(function (button) {
                button.parentNode.hidden = button.dataset.deliveryDate === today && !todayAvailable;
            });
            if (!dates.some(function (button) {
                return !button.parentNode.hidden && button.dataset.deliveryDate === date.value;
            })) {
                var next = dates.find(function (button) {
                    return !button.parentNode.hidden && hasTime(button.dataset.deliveryDate);
                }) || dates.find(function (button) { return !button.parentNode.hidden; });
                date.value = next ? next.dataset.deliveryDate : '';
            }
            var selectedDate = date.value || today;
            var controls = {};
            selects.forEach(function (select) {
                var available = Array.from(select.options).filter(function (option) {
                    option.disabled = !this.isDeliveryTimeAvailable(select.name, option.value, selectedDate, now, deliveryId);
                    return !option.disabled;
                }, this);
                if (!available.some(function (option) { return option.value === select.value; }))
                    select.value = available.length ? available[0].value : '';
                controls[select.name] = {select: select, available: available};
            }, this);
            this.renderDeliveryTimes(controls);
            dates.forEach(function (button) {
                var active = button.dataset.deliveryDate === date.value;
                button.setAttribute('aria-pressed', String(active));
                button.parentNode.classList.toggle('active', active);
            });
        },

        groupDeliveryModes: function (list) {
            var pickup = list.querySelector('input[name="DELIVERY_ID"][value="2"]');
            var couriers = Array.from(list.querySelectorAll('input[name="DELIVERY_ID"]')).filter(function (input) {
                return input !== pickup;
            });
            if (!pickup || !couriers.length)
                return;

            var checked = couriers.find(function (input) { return input.checked; });
            if (checked)
                this.checkoutCourierId = checked.value;
            var lastCourier = couriers.find(function (input) {
                return input.value === this.checkoutCourierId;
            }, this) || couriers[0];
            var tariffs = BX.create('DIV', {
                props: {className: 'checkout__tariffs', hidden: pickup.checked},
                attrs: {'aria-label': 'Тарифы курьерской доставки'}
            });
            couriers.forEach(function (input) { tariffs.appendChild(input.closest('label')); });
            var pickupRow = pickup.closest('label');
            pickupRow.hidden = true;

            var modes = BX.create('DIV', {
                props: {className: 'checkout__delivery-modes flex-column'},
                attrs: {role: 'group', 'aria-label': 'Способ доставки'}
            });
            [[lastCourier, 'курьер', !pickup.checked], [pickup, 'самовывоз', pickup.checked]].forEach(function (option) {
                modes.appendChild(BX.create('LABEL', {
                    props: {className: 'radio radio-item flex' + (option[0] === pickup ? ' last' : ' first')},
                    children: [
                        BX.create('INPUT', {
                            props: {type: 'radio', name: 'checkout_delivery_mode', value: option[0] === pickup ? 'pickup' : 'courier', checked: option[2]},
                            events: {change: function () { option[0].click(); }}
                        }),
                        BX.create('SPAN', {props: {className: 'box'}}),
                        BX.create('P', {props: {className: 'body s'}, text: option[1]})
                    ]
                }));
            });
            list.prepend(modes, tariffs);
        },

        checkoutIcon: function (path, size, filled) {
            var namespace = 'http://www.w3.org/2000/svg';
            var svg = document.createElementNS(namespace, 'svg');
            var shape = document.createElementNS(namespace, 'path');
            svg.setAttribute('viewBox', '0 0 ' + size + ' ' + size);
            svg.setAttribute('aria-hidden', 'true');
            svg.setAttribute('class', 'icon s');
            shape.setAttribute('d', path);
            shape.setAttribute('fill', filled ? 'currentColor' : 'none');
            if (!filled) {
                shape.setAttribute('stroke', 'currentColor');
                shape.setAttribute('stroke-width', '1.5');
                shape.setAttribute('stroke-linecap', 'round');
            }
            svg.appendChild(shape);
            return svg;
        },

        createDeliveryRail: function (list, className) {
            var rail = BX.create('DIV', {props: {className: className + ' scrollable checkout__time-rail'}, children: [list]});
            var update = function () {
                const arrows = rail.querySelectorAll('.checkout__time-arrow');
                arrows[0].hidden = list.scrollLeft <= 1;
                arrows[1].hidden = list.scrollLeft + list.clientWidth >= list.scrollWidth - 1;
            };
            [-1, 1].forEach(function (direction) {
                var button = BX.create('BUTTON', {
                    props: {type: 'button', className: 'scroll-arr checkout__time-arrow'},
                    attrs: {'aria-label': direction < 0 ? 'Прокрутить назад' : 'Прокрутить вперёд'},
                    children: [this.checkoutIcon('M8.21973 3.29102C7.92688 2.99812 7.92685 2.52237 8.21973 2.22949C8.5126 1.93705 8.9875 1.93689 9.28027 2.22949L18.5254 11.4746L18.5762 11.5312C18.8008 11.8063 18.8006 12.2034 18.5762 12.4785L18.5254 12.5352L9.28027 21.7803C8.98743 22.0731 8.51263 22.073 8.21973 21.7803C7.92683 21.4874 7.92683 21.0126 8.21973 20.7197L16.9336 12.0059L8.21973 3.29102Z', 24, true)]
                });
                button.addEventListener('click', function () {
                    list.scrollBy({left: direction * list.clientWidth, behavior: 'smooth'});
                });
                rail.appendChild(button);
            }, this);
            list.addEventListener('scroll', update, {passive: true});
            if (window.ResizeObserver) {
                this.deliveryRailObserver = this.deliveryRailObserver || new ResizeObserver(function (entries) {
                    entries.forEach(function (entry) { entry.target.dispatchEvent(new Event('scroll')); });
                });
                this.deliveryRailObserver.observe(list);
            }
            requestAnimationFrame(update);
            return rail;
        },

        renderDeliveryTimes: function (controls) {
            var list = this.deliveryBlockNode.querySelector('[data-time-list]');
            if (!list)
                return;
            var hours = controls.ORDER_PROP_15;
            var minutes = controls.ORDER_PROP_16;
            var intervals = controls.ORDER_PROP_23;
            if (!hours && !intervals)
                return;
            var choices = [];
            if (hours) {
                hours.available.forEach(function (hour) {
                    (minutes ? minutes.available : [{value: '00'}]).forEach(function (minute) {
                        choices.push({
                            value: hour.value,
                            minute: minute.value,
                            text: hour.textContent.trim().padStart(2, '0') + ':' +
                                (minute.textContent || minute.value).trim().padStart(2, '0')
                        });
                    });
                });
            } else if (intervals) {
                choices = intervals.available.map(function (interval) {
                    return {value: interval.value, text: interval.textContent.replace(/(\d{1,2}):(\d{2})\s*[-–]\s*(\d{1,2}):(\d{2})/, function (_, h1, m1, h2, m2) {
                        return h1.padStart(2, '0') + ':' + m1 + ' – ' + h2.padStart(2, '0') + ':' + m2;
                    })};
                });
            }
            var source = (hours || intervals).select;
            var signature = choices.map(function (choice) { return choice.text; }).join('|');
            var rebuild = list.dataset.timeChoices !== signature;
            if (rebuild) {
                list.dataset.timeChoices = signature;
                BX.cleanNode(list);
                choices.forEach(function (choice) {
                    var button = BX.create('BUTTON', {
                        props: {type: 'button'},
                        attrs: {'data-time-value': choice.value},
                        children: [BX.create('SPAN', {props: {className: 'body s'}, text: choice.text})],
                        events: {click: function () {
                            source.value = choice.value;
                            if (minutes)
                                minutes.select.value = choice.minute;
                            this.updateDeliveryTime();
                        }.bind(this)}
                    });
                    if (minutes)
                        button.dataset.timeMinute = choice.minute;
                    list.appendChild(BX.create('LI', {children: [button]}));
                }, this);
            }
            var rail = list.closest('.checkout__time-rail');
            rail.hidden = !choices.length;
            rail.nextElementSibling.hidden = Boolean(choices.length);
            this.deliveryTimeUnavailable = !choices.length;
            this.updateOrderSaveState();
            var selected;
            list.querySelectorAll('button').forEach(function (button) {
                var active = button.dataset.timeValue === source.value &&
                    (!minutes || button.dataset.timeMinute === minutes.select.value);
                button.setAttribute('aria-pressed', String(active));
                button.parentNode.classList.toggle('active', active);
                if (active)
                    selected = button;
            });
            if (rebuild)
                list.scrollLeft = 0;
            if (rebuild && selected && selected.getBoundingClientRect().right > list.getBoundingClientRect().right)
                list.scrollLeft += selected.getBoundingClientRect().left - list.getBoundingClientRect().left;
            list.dispatchEvent(new Event('scroll'));
        },

        mountDeliveryTime: function () {
            var date = this.orderBlockNode.querySelector('[name="ORDER_PROP_10"]');
            if (this.deliveryBlockNode.querySelector('.date-interval'))
                return;
            this.deliveryTimeUnavailable = false;
            if (!date)
                return;
            if (this.deliveryRailObserver)
                this.deliveryRailObserver.disconnect();
            var delivery = this.orderBlockNode.querySelector('[name="DELIVERY_ID"]:checked');
            var draft = this.deliveryTimeDraft && delivery && this.deliveryTimeDraft[delivery.value];
            var dateList = BX.create('UL');
            var now = new Date();
            date.value = this.deliveryDateDraft || date.value || this.deliveryDateString(now);
            var anchor = new Date(now);
            var selectedParts = date.value.split('.');
            if (selectedParts.length === 3) {
                var selected = new Date(Number(selectedParts[2]), Number(selectedParts[1]) - 1, Number(selectedParts[0]));
                if (selected > now)
                    anchor = selected;
            }
            var addDate = function (day) {
                var value = this.deliveryDateString(day);
                var button = BX.create('BUTTON', {
                    props: {type: 'button'},
                    attrs: {'data-delivery-date': value, 'aria-label': value},
                    children: [
                        BX.create('SPAN', {props: {className: 'editorial l'}, text: String(day.getDate())}),
                        BX.create('SPAN', {props: {className: 'label beige'}, text: day.toLocaleDateString('ru-RU', {weekday: 'short'})})
                    ]
                });
                button.addEventListener('click', function () {
                    date.value = value;
                    this.updateDeliveryTime();
                }.bind(this));
                dateList.appendChild(BX.create('LI', {children: [button]}));
            }.bind(this);
            for (var i = 0; i < 7; i++) {
                var day = new Date(now);
                day.setDate(day.getDate() + i);
                addDate(day);
            }
            if (!dateList.querySelector('[data-delivery-date="' + this.deliveryDateString(anchor) + '"]'))
                addDate(anchor);
            var dateField = date.closest('.order-custom__inputDate');
            var timeOptions = this.deliveryBlockNode.querySelector('.order-custom__getTimeSelector');
            date.type = 'hidden';
            date.classList.remove('datepicker');
            var dateSection = BX.create('DIV', {props: {className: 'checkout__date block-item'}, children: [
                BX.create('DIV', {props: {className: 'heading s'}, text: 'Дата и время доставки'}),
                this.createDeliveryRail(dateList, 'date-interval')
            ]});
            if (timeOptions) {
                var tariffs = this.deliveryBlockNode.querySelector('.checkout__tariffs');
                if (tariffs && delivery && !tariffs.hidden) {
                    tariffs.before(dateSection);
                    delivery.closest('label').after(timeOptions);
                } else {
                    timeOptions.before(dateSection);
                }
            } else {
                (dateField || date).before(dateSection);
            }
            if (dateField)
                dateField.hidden = true;

            var selects = this.deliveryBlockNode.querySelectorAll('select[name="ORDER_PROP_15"], select[name="ORDER_PROP_16"], select[name="ORDER_PROP_23"]');
            selects.forEach(function (select) {
                select.dataset.buketTime = 'true';
                if (draft && draft.date === date.value && Object.prototype.hasOwnProperty.call(draft.values, select.name))
                    select.value = draft.values[select.name];
                select.classList.add('checkout__time-source');
                select.closest('.order-custom__input').hidden = true;
            });
            if (selects.length && timeOptions) {
                var list = BX.create('UL', {
                    props: {className: 'tags'},
                    attrs: {'data-time-list': 'available', 'aria-label': 'Доступное время доставки'}
                });
                timeOptions.append(this.createDeliveryRail(list, 'time-interval'), BX.create('P', {
                    props: {className: 'body s checkout__no-delivery-times', hidden: true},
                    text: 'На эту дату доступного времени нет. Выберите другую дату.'
                }));
            }
            this.updateDeliveryTime();
        },

        editDeliveryInfo: function (deliveryItemsContainer) {

            if (!this.result.DELIVERY)

                return;



            var deliveryInfoContainer = BX.create('DIV', {props: {className: 'col-sm-5 bx-soa-pp-desc-container'}}),

                currentDelivery, logotype, name, logoNode,

                subTitle, label, title, price, period,

                clear, infoList, extraServices, extraServicesNode;



            BX.cleanNode(deliveryInfoContainer);

            currentDelivery = this.getSelectedDelivery();



            logoNode = BX.create('DIV', {props: {className: 'bx-soa-pp-company-image'}});

            logotype = this.getImageSources(currentDelivery, 'LOGOTIP');

            if (logotype && logotype.src_2x) {

                logoNode.setAttribute('style',

                    'background-image: url("' + logotype.src_1x + '");' +

                    'background-image: -webkit-image-set(url("' + logotype.src_1x + '") 1x, url("' + logotype.src_2x + '") 2x)'

                );

            } else {

                logotype = logotype && logotype.src_1x || this.defaultDeliveryLogo;

                logoNode.setAttribute('style', 'background-image: url("' + logotype + '");');

            }



            name = this.params.SHOW_DELIVERY_PARENT_NAMES != 'N' ? currentDelivery.NAME : currentDelivery.OWN_NAME;



            if (this.params.SHOW_DELIVERY_INFO_NAME == 'Y')

                subTitle = BX.create('DIV', {props: {className: 'bx-soa-pp-company-subTitle'}, text: name});



            label = BX.create('DIV', {

                props: {className: 'bx-soa-pp-company-logo'},

                children: [

                    BX.create('DIV', {

                        props: {className: 'bx-soa-pp-company-graf-container'},

                        children: [logoNode]

                    })

                ]

            });

            title = BX.create('DIV', {

                props: {className: 'bx-soa-pp-company-block'},

                children: [

                    BX.create('DIV', {props: {className: 'bx-soa-pp-company-desc'}, html: currentDelivery.DESCRIPTION}),

                    currentDelivery.CALCULATE_DESCRIPTION

                        ? BX.create('DIV', {

                            props: {className: 'bx-soa-pp-company-desc'},

                            html: currentDelivery.CALCULATE_DESCRIPTION

                        })

                        : null

                ]

            });



            if (currentDelivery.PRICE >= 0) {

                price = BX.create('LI', {

                    children: [

                        BX.create('DIV', {

                            props: {className: 'bx-soa-pp-list-termin'},

                            html: this.params.MESS_PRICE + ':'

                        }),

                        BX.create('DIV', {

                            props: {className: 'bx-soa-pp-list-description'},

                            children: this.getDeliveryPriceNodes(currentDelivery)

                        })

                    ]

                });

            }



            if (currentDelivery.PERIOD_TEXT && currentDelivery.PERIOD_TEXT.length) {

                period = BX.create('LI', {

                    children: [

                        BX.create('DIV', {

                            props: {className: 'bx-soa-pp-list-termin'},

                            html: this.params.MESS_PERIOD + ':'

                        }),

                        BX.create('DIV', {

                            props: {className: 'bx-soa-pp-list-description'},

                            html: currentDelivery.PERIOD_TEXT

                        })

                    ]

                });

            }



            clear = BX.create('DIV', {style: {clear: 'both'}});

            infoList = BX.create('UL', {props: {className: 'bx-soa-pp-list'}, children: [price, period]});

            extraServices = this.getDeliveryExtraServices(currentDelivery);



            if (extraServices.length) {

                extraServicesNode = BX.create('DIV', {

                    props: {className: 'bx-soa-pp-company-block'},

                    children: extraServices

                });

            }



            deliveryInfoContainer.appendChild(

                BX.create('DIV', {

                    props: {className: 'bx-soa-pp-company'},

                    children: [subTitle, label, title, clear, extraServicesNode, infoList]

                })

            );

            deliveryNode.appendChild(deliveryInfoContainer);



            if (this.params.DELIVERY_NO_AJAX != 'Y')

                this.deliveryCachedInfo[currentDelivery.ID] = currentDelivery;

        },



        getDeliveryPriceNodes: function (delivery) {

            var priceNodesArray;



            if (typeof delivery.DELIVERY_DISCOUNT_PRICE !== 'undefined'

                && parseFloat(delivery.DELIVERY_DISCOUNT_PRICE) != parseFloat(delivery.PRICE)) {

                if (parseFloat(delivery.DELIVERY_DISCOUNT_PRICE) > parseFloat(delivery.PRICE))

                    priceNodesArray = [delivery.DELIVERY_DISCOUNT_PRICE_FORMATED];

                else

                    priceNodesArray = [

                        delivery.DELIVERY_DISCOUNT_PRICE_FORMATED,

                        BX.create('BR'),

                        BX.create('SPAN', {props: {className: 'bx-price-old'}, html: delivery.PRICE_FORMATED})

                    ];

            } else {

                priceNodesArray = [delivery.PRICE_FORMATED];

            }



            return priceNodesArray;

        },



        getDeliveryExtraServices: function (delivery) {

            var extraServices = [], brake = false,

                i, currentService, serviceNode, serviceName, input;



            for (i in delivery.EXTRA_SERVICES) {

                if (!delivery.EXTRA_SERVICES.hasOwnProperty(i))

                    continue;



                currentService = delivery.EXTRA_SERVICES[i];



                if (!currentService.canUserEditValue)

                    continue;



                if (currentService.editControl.indexOf('this.checked') == -1) {

                    serviceName = BX.create('LABEL', {

                        html: BX.util.htmlspecialchars(currentService.name)

                            + (currentService.price ? ' (' + currentService.priceFormatted + ')' : '')

                    });



                    if (i == 0)

                        brake = true;



                    serviceNode = BX.create('DIV', {

                        props: {className: 'form-group bx-soa-pp-field'},

                        html: currentService.editControl

                            + (currentService.description && currentService.description.length

                                ? '<div class="bx-soa-service-small">' + BX.util.htmlspecialchars(currentService.description) + '</div>'

                                : '')

                    });



                    BX.prepend(serviceName, serviceNode);

                    input = serviceNode.querySelector('input[type=text]');

                    if (!input)

                        input = serviceNode.querySelector('select');



                    if (input)

                        BX.addClass(input, 'form-control');

                } else {

                    serviceNode = BX.create('DIV', {

                        props: {className: 'checkbox'},

                        children: [

                            BX.create('LABEL', {

                                html: currentService.editControl + BX.util.htmlspecialchars(currentService.name)

                                    + (currentService.price ? ' (' + currentService.priceFormatted + ')' : '')

                                    + (currentService.description && currentService.description.length

                                        ? '<div class="bx-soa-service-small">' + BX.util.htmlspecialchars(currentService.description) + '</div>'

                                        : '')

                            })

                        ]

                    });

                }



                extraServices.push(serviceNode);

            }



            brake && extraServices.unshift(BX.create('BR'));



            return extraServices;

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



        createDeliveryItem: function (item) {

            var checked = item.CHECKED == 'Y',

                deliveryId = parseInt(item.ID),

                itemNode;



            itemNode = BX.create('LABEL', {

                props: {className: 'radio radio-item flex space-between'},

                attrs: {'for': 'ID_DELIVERY_ID_' + deliveryId},

                children: [

                    BX.create('INPUT', {

                        props: {

                            id: 'ID_DELIVERY_ID_' + deliveryId,

                            name: 'DELIVERY_ID',

                            type: 'radio',

                            value: deliveryId,

                            checked: checked

                        },

                        events: {

                            change: BX.proxy(this.selectDelivery, this)

                        }

                    }),

                    BX.create('SPAN', {props: {className: 'box'}}),
                    BX.create('DIV', {

                        props: {className: 'checkout__delivery-option flex space-between body s'},

                        children: [

                            BX.create('SPAN', {text: item.NAME}),

                            BX.create('SPAN', {html: item.PRICE_FORMATED}),

                        ]

                    })

                ],

            });



            if (checked)

                BX.addClass(itemNode, 'bx-selected');



            if (checked && this.result.LAST_ORDER_DATA.PICK_UP)

                this.lastSelectedDelivery = deliveryId;



            return itemNode;

        },



        selectDelivery: function (event) {
            if (event.target.checked) {
                this.sendRequest();
            }
        },

        captureCustomerFields: function () {
            var names = ['1', '2', '3', '18', '19', '20', '22'].map(function (id) {
                return 'ORDER_PROP_' + id;
            }).concat('ORDER_DESCRIPTION');
            this.customerDraft = this.customerDraft || {};
            names.forEach(function (name) {
                var input = this.orderBlockNode.querySelector('[name="' + name + '"]:not([type="hidden"])');
                if (input)
                    this.customerDraft[name] = input.type === 'checkbox' ? input.checked : input.value;
            }, this);
            var consent = this.orderBlockNode.querySelector('[data-checkout-consent] input[type="checkbox"]');
            if (consent)
                this.customerDraft[consent.name] = consent.checked;
        },

        mountCustomerFields: function () {
            var props = this.propsBlockNode.querySelector('.bx-soa-customer');
            if (!props || props.querySelector('.checkout__customer'))
                return;
            var groups = [
                ['Контакты', [1, 3, 2, 18, 19, 20]],
                ['Открытка/пожелание', [22]]
            ];
            groups.forEach(function (group) {
                var rows = group[1].map(function (id) {
                    var input = this.orderBlockNode.querySelector('[name="ORDER_PROP_' + id + '"]:not([type="hidden"])');
                    return input && input.closest('[data-property-id-row]');
                }, this).filter(Boolean);
                if (!rows.length)
                    return;
                var section = BX.create('DIV', {props: {className: 'block-item checkout__customer'}, children: [
                    BX.create('DIV', {props: {className: 'heading s'}, text: group[0]})
                ]});
                var wrappers = rows.map(function (row) {
                    return row.parentElement !== props && row.parentElement.matches('.col-sm-4, .col-sm-6, .col-sm-12') ? row.parentElement : row;
                });
                props.appendChild(section);
                rows.forEach(function (row, index) {
                    wrappers[index].classList.add('checkout__customer-field');
                    section.appendChild(wrappers[index]);
                    var input = wrappers[index].querySelector('[name="ORDER_PROP_' + row.dataset.propertyIdRow + '"]:not([type="hidden"])');
                    if (!input)
                        return;
                    var draft = this.customerDraft;
                    if (draft && Object.prototype.hasOwnProperty.call(draft, input.name)) {
                        if (input.type === 'checkbox')
                            input.checked = draft[input.name];
                        else
                            $(input).val(draft[input.name]);
                    }
                    if (input.name === 'ORDER_PROP_20' && !input.inputmask && $.fn.inputmask)
                        $(input).inputmask({mask: '+7 (999) 999-9999'});
                    if (input.type === 'checkbox') {
                        var label = input.labels[0] || row.querySelector('label');
                        if (label) {
                            input.id = input.id || 'soa-property-' + row.dataset.propertyIdRow;
                            label.htmlFor = input.id;
                            label.classList.add('checkbox');
                            var labelText = BX.create('SPAN', {props: {className: 'body s'}});
                            while (label.firstChild)
                                labelText.appendChild(label.firstChild);
                            label.append(input, BX.create('SPAN', {props: {className: 'box'}, attrs: {'aria-hidden': 'true'}}), labelText);
                        }
                    } else {
                        row.classList.add('inputbox');
                        input.classList.add('input', 'body', 'm');
                        if (input.labels[0])
                            input.labels[0].classList.add('form-label');
                    }
                }, this);
            }, this);
            var comment = this.commentBlockNode.querySelector('[name="ORDER_DESCRIPTION"]');
            if (comment && this.customerDraft && Object.prototype.hasOwnProperty.call(this.customerDraft, comment.name))
                comment.value = this.customerDraft[comment.name];

            var wish = props.querySelector('[name="ORDER_PROP_22"]:not([type="hidden"])');
            var postcard = props.querySelector('[name="ORDER_PROP_21"][type="checkbox"]');
            if (wish) {
                wish.placeholder = 'Пожелание на открытке';
                if (wish.labels[0])
                    wish.labels[0].textContent = wish.placeholder;
            }
            if (wish && postcard) {
                var postcardRow = postcard.closest('[data-property-id-row]');
                postcardRow.hidden = true;
                var syncPostcard = function () { postcard.checked = Boolean(wish.value.trim()); };
                wish.addEventListener('input', syncPostcard);
                syncPostcard();
            }

            var sync = function () {
                [[18, [19, 20]]].forEach(function (dependency) {
                    var toggle = props.querySelector('input[type="checkbox"][name="ORDER_PROP_' + dependency[0] + '"]');
                    var enabled = Boolean(toggle && toggle.checked);
                    dependency[1].forEach(function (id) {
                        var row = props.querySelector('[data-property-id-row="' + id + '"]');
                        if (!row)
                            return;
                        row.hidden = !enabled;
                        row.closest('.checkout__customer-field').hidden = !enabled;
                        row.querySelectorAll('input, textarea, select').forEach(function (input) {
                            input.disabled = !enabled;
                        });
                    });
                });
            };
            props.addEventListener('change', function (event) {
                if (event.target.name === 'ORDER_PROP_18')
                    sync();
            });
            sync();
        },

        editPropsBlock: function () {

            var node = this.propsBlockNode,

                propsContent, propsNode, selectedDelivery, showPropMap = false, i, validationErrors;



            if (this.initialized.props) {

                BX.remove(BX.lastChild(node));

                node.appendChild(BX.firstChild(this.propsHiddenBlockNode));

                this.maps && setTimeout(BX.proxy(this.maps.propsMapFocusWaiter, this.maps), 200);

            } else {

                propsContent = node.querySelector('.bx-soa-section-content');

                if (!propsContent) {

                    propsContent = this.getNewContainer(node, 4, 'Контактная информация');

                } else

                    BX.cleanNode(propsContent);



                this.getErrorContainer(propsContent);



                propsNode = BX.create('DIV', {props: {className: 'row'}});

                selectedDelivery = this.getSelectedDelivery();



                if (

                    selectedDelivery && this.params.SHOW_MAP_IN_PROPS === 'Y'

                    && this.params.SHOW_MAP_FOR_DELIVERIES && this.params.SHOW_MAP_FOR_DELIVERIES.length

                ) {

                    for (i = 0; i < this.params.SHOW_MAP_FOR_DELIVERIES.length; i++) {

                        if (parseInt(selectedDelivery.ID) === parseInt(this.params.SHOW_MAP_FOR_DELIVERIES[i])) {

                            showPropMap = true;

                            break;

                        }

                    }

                }



                this.editPropsItems(propsNode);

                showPropMap && this.editPropsMap(propsNode);



                if (this.params.HIDE_ORDER_DESCRIPTION !== 'Y') {

                    this.editPropsComment(propsNode);

                }



                propsContent.appendChild(propsNode);




                if (this.propsBlockNode.getAttribute('data-visited') === 'true') {

                    validationErrors = this.isValidPropertiesBlock(true);

                    if (validationErrors.length)

                        BX.addClass(this.propsBlockNode, 'bx-step-error');

                    else

                        BX.removeClass(this.propsBlockNode, 'bx-step-error');

                }

            }

        },



        editPropsItems: function (propsNode) {

            if (!this.result.ORDER_PROP || !this.propertyCollection)

                return;



            var propsItemsContainer = BX.create('DIV', {props: {className: 'col-sm-12 bx-soa-customer'}}),

                group, property, groupIterator = this.propertyCollection.getGroupIterator(), propsIterator,

                settings;



            if (!propsItemsContainer)

                propsItemsContainer = this.propsBlockNode.querySelector('.col-sm-12.bx-soa-customer');



            while (group = groupIterator()) {

                if (group.getName() == 'Данные для доставки')

                    continue;



                propsIterator = group.getIterator();

                while (property = propsIterator()) {

                    if (

                        this.deliveryLocationInfo.loc == property.getId()

                        || this.deliveryLocationInfo.zip == property.getId()

                        || this.deliveryLocationInfo.city == property.getId()

                    )

                        continue;



                    settings = property.getSettings();



                    if (settings.CODE == 'SOGLASIE')

                        continue;



                    this.getPropertyRowNode(property, propsItemsContainer, false);

                }

            }



            propsNode.appendChild(propsItemsContainer);

        },



        getPropertyRowNode: function (property, propsItemsContainer, disabled) {

            var propsItemNode = BX.create('DIV'),

                textHtml = '',

                propertyType = property.getType() || '',

                propertyDesc = property.getDescription() || '',

                settings = property.getSettings(),

                label;



            if (disabled) {

                propsItemNode.innerHTML = '<strong>' + BX.util.htmlspecialchars(property.getName()) + ':</strong> ';

            } else {



                if (propertyType == 'DATE')

                {

                    BX.addClass(propsItemNode, "col-sm-3");

                } else

                {

                    if (settings.CODE == 'ADDRESS')

                    {

                        BX.addClass(propsItemNode, "col-sm-6");

                    } else

                    {

                        BX.addClass(propsItemNode, "col-sm-4");

                    }

                }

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



            let node = propsItemNode.querySelector('.soa-property-container');



            BX.addClass(node, 'input-group order-custom__input');

            if (propertyType == 'DATE')

            {

                BX.addClass(node, 'have-icon order-custom__inputDate');

            }



            if (property.isRequired())

                BX.addClass(node, 'required');



            if (propertyType == 'DATE')

            {

                label = BX.create('IMG', {props:{className:'order-custom__inputIcon', src: '/bitrix/templates/aspro_next/images/calendar.svg'}});

                node.appendChild(label);

            } else

            {

                label = BX.create('LABEL', {

                    attrs: {'for': 'soa-property-' + property.getId()},

                    html: BX.util.htmlspecialchars(property.getName())

                });

                node.setAttribute('data-property-id-row', property.getId());

                node.appendChild(label);

            }



            node = propsItemNode.querySelector('input[type=text]');

            if (node) {

                if (propertyType == 'DATE')

                {

                    node.setAttribute('placeholder', property.getName());

                    node.setAttribute('autocomplete', 'off');

                    node.setAttribute('autocorrect', 'off');

                    node.setAttribute('autocapitalize', 'off');

                    node.setAttribute('data-date-format', 'dd.mm.yyyy');

                    node.className = 'datepicker suggestions-input';

                } else

                {

                    node.setAttribute('placeholder', property.getName());

                    node.className = 'suggestions-input';

                }

            }



            propsItemsContainer.appendChild(propsItemNode);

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

                                props: {className: 'btn btn-sm btn-default'},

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



        insertDateProperty: function (property, propsItemNode, disabled) {

            var prop, dateInputs, values, i,

                propContainer, inputText;



            if (disabled) {

                prop = this.propsHiddenBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');

                if (prop) {

                    values = [];

                    dateInputs = prop.querySelectorAll('input[type=text]');



                    for (i = 0; i < dateInputs.length; i++)

                        if (dateInputs[i].value && dateInputs[i].value.length)

                            values.push(dateInputs[i].value);



                    propsItemNode.innerHTML += this.valuesToString(values);

                }

            } else {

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



        insertFileProperty: function (property, propsItemNode, disabled) {

            var prop, fileLinks, values, i, html,

                saved, propContainer;



            if (disabled) {

                prop = this.propsHiddenBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');

                if (prop) {

                    values = [];

                    fileLinks = prop.querySelectorAll('a');



                    for (i = 0; i < fileLinks.length; i++) {

                        html = fileLinks[i].innerHTML;

                        if (html.length)

                            values.push(html);

                    }



                    propsItemNode.innerHTML += this.valuesToString(values);

                }

            } else {

                saved = this.savedFilesBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');

                if (saved)

                    propContainer = saved.querySelector('div.soa-property-container');



                if (propContainer)

                    propsItemNode.appendChild(propContainer);

                else {

                    propContainer = BX.create('DIV', {props: {className: 'soa-property-container'}});

                    property.appendTo(propContainer);

                    propsItemNode.appendChild(propContainer);

                    this.alterProperty(property.getSettings(), propContainer);

                }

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

                propContainer = BX.create('DIV', {props: {className: 'soa-property-container'}});

                property.appendTo(propContainer);

                propsItemNode.appendChild(propContainer);

                this.alterProperty(property.getSettings(), propContainer);

                this.bindValidation(property.getId(), propContainer);

            }



            let settings = property.getSettings();



            if (settings.IS_EMAIL == 'Y')

            {

                $(propContainer.querySelector('input')).inputmask({ alias: "email"});

            }



            if (settings.IS_PHONE == 'Y')

            {

                $(propContainer.querySelector('input')).inputmask({ mask: "+7 (999) 999-9999"});

            }



            if (settings.CODE == 'STREET') {

                propContainer.appendChild(

                    BX.create('A', {

                        attrs: {href: '#'},

                        props: {className: 'orderform__place-link'},

                        events: {click: BX.proxy(this.showAddressMap, this)},

                        text: 'Указать адрес на карте'

                    }),

                );

            }

        },



        insertEnumProperty: function (property, propsItemNode, disabled) {

            var prop, inputs, values, i, propContainer;



            if (disabled) {

                prop = this.propsHiddenBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');

                if (prop) {

                    values = [];

                    inputs = prop.querySelectorAll('input[type=radio]');

                    if (inputs.length) {

                        for (i = 0; i < inputs.length; i++) {

                            if (inputs[i].checked)

                                values.push(inputs[i].nextSibling.nodeValue);

                        }

                    }

                    inputs = prop.querySelectorAll('option');

                    if (inputs.length) {

                        for (i = 0; i < inputs.length; i++) {

                            if (inputs[i].selected)

                                values.push(inputs[i].innerHTML);

                        }

                    }



                    propsItemNode.innerHTML += this.valuesToString(values);

                }

            } else {

                propContainer = BX.create('DIV', {props: {className: 'soa-property-container'}});

                property.appendTo(propContainer);



                propsItemNode.appendChild(propContainer);



                this.bindValidation(property.getId(), propContainer);

            }

        },



        showAddressMap: function (event) {

            event.preventDefault();



            let propsIterator = this.propertyCollection.getIterator();

            let property, settings;



            while (property = propsIterator()) {

                if (property.getType() == 'LOCATION') {

                    settings = property.getSettings();



                    BX.ajax({

                        url: '/bitrix/components/bitrix/sale.location.selector.search/get.php',

                        method: 'POST',

                        data: {

                            'version': 2,

                            'select': {'ID': 'ID', 'DISPLAY': 'NAME.NAME'},

                            'filter': {'=CODE': settings.VALUE[0], '=NAME.LANGUAGE_ID': 'ru'},

                            'additionals': ['PATH'],

                        },

                        dataType: 'json',

                        onsuccess: BX.proxy(this.showAddressMapLocationResult, this)

                    });

                }

            }

        },



        showAddressMapLocationResult: function (result) {

            let path = [result.data.ITEMS[0].DISPLAY];



            for (let i = 0; i < result.data.ITEMS[0].PATH.length; i++) {

                let pathId = result.data.ITEMS[0].PATH[i];



                path.push(result.data.ETC.PATH_ITEMS[pathId].DISPLAY);

            }



            path = path.reverse();



            let propsIterator = this.propertyCollection.getIterator();

            let property, settings;



            while (property = propsIterator()) {

                if (property.getType() !== 'LOCATION') {

                    settings = property.getSettings();



                    if (settings.CODE == 'STREET' || settings.CODE == 'HOUSE'/* || settings.CODE == 'FLAT'*/) {

                        let v = property.getValue();



                        if (v.length > 0) {

                            path.push(v);

                        }

                    }

                }

            }



            $.ajax({

                url: 'https://geocode-maps.yandex.ru/1.x/',

                data: {

                    'apikey': this.yamapsKey,

                    'geocode': path.join(', '),

                    'format': 'json',

                },

                dataType: 'json',

                success: BX.proxy(this.ymapsGeoCodeResult, this)

            });

        },



        ymapsGeoCodeResult: function (result) {

            let coord = result.response.GeoObjectCollection.featureMember[0].GeoObject.Point.pos.split(' ');



            coord = coord.reverse();



            console.log(result.response.GeoObjectCollection.featureMember[0].GeoObject);



            if (!this.addressMap) {

                this.addressMap = new ymaps.Map('js-addressmap', {

                    center: coord,

                    zoom: 11

                }, {

                    searchControlProvider: 'yandex#search'

                });



                let _this = this;



                // Создание макета балуна на основе Twitter Bootstrap.

                let MyBalloonLayout = ymaps.templateLayoutFactory.createClass(

                        '<div class="popover top">' +

                        '<a class="close" href="#">&times;</a>' +

                        '<div class="arrow"></div>' +

                        '<div class="popover-inner">' +

                        '$[[options.contentLayout observeSize minWidth=235 maxWidth=235 maxHeight=350]]' +

                        '<button class="btn select-address">Выбрать</button>'+

                        '</div>' +

                        '</div>', {

                            /**

                             * Строит экземпляр макета на основе шаблона и добавляет его в родительский HTML-элемент.

                             * @see https://api.yandex.ru/maps/doc/jsapi/2.1/ref/reference/layout.templateBased.Base.xml#build

                             * @function

                             * @name build

                             */

                            build: function () {

                                this.constructor.superclass.build.call(this);



                                this._$element = $('.popover', this.getParentElement());



                                this.applyElementOffset();



                                this._$element.find('.close')

                                    .on('click', $.proxy(this.onCloseClick, this));



                                this._$element.find('.select-address')

                                    .on('click', $.proxy(_this.selectYMAddress, _this));

                            },



                            /**

                             * Удаляет содержимое макета из DOM.

                             * @see https://api.yandex.ru/maps/doc/jsapi/2.1/ref/reference/layout.templateBased.Base.xml#clear

                             * @function

                             * @name clear

                             */

                            clear: function () {

                                this._$element.find('.close')

                                    .off('click');



                                this.constructor.superclass.clear.call(this);

                            },



                            /**

                             * Метод будет вызван системой шаблонов АПИ при изменении размеров вложенного макета.

                             * @see https://api.yandex.ru/maps/doc/jsapi/2.1/ref/reference/IBalloonLayout.xml#event-userclose

                             * @function

                             * @name onSublayoutSizeChange

                             */

                            onSublayoutSizeChange: function () {

                                MyBalloonLayout.superclass.onSublayoutSizeChange.apply(this, arguments);



                                if (!this._isElement(this._$element)) {

                                    return;

                                }



                                this.applyElementOffset();



                                this.events.fire('shapechange');

                            },



                            /**

                             * Сдвигаем балун, чтобы "хвостик" указывал на точку привязки.

                             * @see https://api.yandex.ru/maps/doc/jsapi/2.1/ref/reference/IBalloonLayout.xml#event-userclose

                             * @function

                             * @name applyElementOffset

                             */

                            applyElementOffset: function () {

                                this._$element.css({

                                    left: -(this._$element[0].offsetWidth / 2),

                                    top: -(this._$element[0].offsetHeight + this._$element.find('.arrow')[0].offsetHeight)

                                });

                            },



                            /**

                             * Закрывает балун при клике на крестик, кидая событие "userclose" на макете.

                             * @see https://api.yandex.ru/maps/doc/jsapi/2.1/ref/reference/IBalloonLayout.xml#event-userclose

                             * @function

                             * @name onCloseClick

                             */

                            onCloseClick: function (e) {

                                e.preventDefault();



                                this.events.fire('userclose');

                            },



                            /**

                             * Используется для автопозиционирования (balloonAutoPan).

                             * @see https://api.yandex.ru/maps/doc/jsapi/2.1/ref/reference/ILayout.xml#getClientBounds

                             * @function

                             * @name getClientBounds

                             * @returns {Number[][]} Координаты левого верхнего и правого нижнего углов шаблона относительно точки привязки.

                             */

                            getShape: function () {

                                if (!this._isElement(this._$element)) {

                                    return MyBalloonLayout.superclass.getShape.call(this);

                                }



                                var position = this._$element.position();



                                return new ymaps.shape.Rectangle(new ymaps.geometry.pixel.Rectangle([

                                    [position.left, position.top], [

                                        position.left + this._$element[0].offsetWidth,

                                        position.top + this._$element[0].offsetHeight + this._$element.find('.arrow')[0].offsetHeight

                                    ]

                                ]));

                            },



                            /**

                             * Проверяем наличие элемента (в ИЕ и Опере его еще может не быть).

                             * @function

                             * @private

                             * @name _isElement

                             * @param {jQuery} [element] Элемент.

                             * @returns {Boolean} Флаг наличия.

                             */

                            _isElement: function (element) {

                                return element && element[0] && element.find('.arrow')[0];

                            }

                        }),



                    // Создание вложенного макета содержимого балуна.

                    MyBalloonContentLayout = ymaps.templateLayoutFactory.createClass(

                        '<h3 class="popover-title">$[properties.balloonHeader]</h3>' +

                        '<div class="popover-content">$[properties.balloonContent]</div>'

                    );



                this.addressPlacemark = new ymaps.Placemark(coord, {

                    balloonHeader: 'Выбор адреса',

                    balloonContent: 'Контент балуна'

                }, {

                    balloonShadow: false,

                    balloonLayout: MyBalloonLayout,

                    balloonContentLayout: MyBalloonContentLayout,

                    balloonPanelMaxMapArea: 0,

                    draggable: true

                });



                this.addressMap.geoObjects.add(this.addressPlacemark);



                this.addressPlacemark.events.add('dragend', BX.proxy(function() {

                    this.getYMAddress();

                }, this));



                this.addressMap.events.add('click', BX.proxy(function(e) {

                    var coords = e.get('coords');



                    this.addressPlacemark.geometry.setCoordinates(coords);



                    this.getYMAddress();

                }, this));



            }



            this.addressMap.setCenter(coord, 16);



            this.addressPlacemark.geometry.setCoordinates(coord);



            $('#modaladdress').addClass('modal--open');



            this.getYMAddress();

        },



        selectYMAddress: function() {

            console.log('address selected');



            let components = this.lastYMGeoObject.metaDataProperty.GeocoderMetaData.Address.Components,

                street = '', house = '';



            for (let i=0; i<components.length; i++)

            {

                console.log(components[i]);



                switch (components[i].kind)

                {

                    case 'street':

                        street = components[i].name;

                        break;

                    case 'house':

                        house = components[i].name;

                        break;

                }

            }



            let propsIterator = this.propertyCollection.getIterator();

            let property, settings;



            while (property = propsIterator()) {

                if (property.getType() !== 'LOCATION') {

                    settings = property.getSettings();



                    if (settings.CODE == 'STREET') {

                        property.setValue(street);

                    }



                    if (settings.CODE == 'HOUSE') {

                        property.setValue(house);

                    }

                }

            }





            $('#modaladdress').removeClass('modal--open');

        },



        getYMAddress: function () {

            let coords = this.addressPlacemark.geometry.getCoordinates();



            this.addressPlacemark.properties.set(

                'balloonContent',

                'Поиск...'

            );



            this.addressPlacemark.balloon.open();



            ymaps.geocode(coords).then(BX.proxy(this.getYMAddressResult, this));

        },



        getYMAddressResult: function(res) {

            var firstGeoObject = res.geoObjects.get(0);



            let prop = firstGeoObject.properties.getAll();



            this.lastYMGeoObject = prop;



            this.addressPlacemark.properties.set(

                'balloonContent',

                prop.balloonContentBody

            );

            console.log(prop);

        },



        showShopMap: function (event) {

            let target = event.target || event.srcElement;



            event.preventDefault();



            let select = target.parentNode.querySelector('select');

            let v = select.value;

            let coord = false;

            let text = select.options[select.selectedIndex].text;



            switch (v) {

                case 'kvant':

                    coord = '[56.01423206874561, 92.85592249999998]';

                    break;

                case 'cym':

                    coord = '[56.01035706873564, 92.86039599999991]';

                    break;

                case 'dom_byta':

                    coord = '[56.01275256871188, 92.87538899999993]';

                    break;

                case 'tc_zeleniy':

                    coord = '[56.034463620742, 92.88429809414137]';

                    break;

                case 'tk_enisey':

                    coord = '[55.976916568739384, 92.85581449999995]';

                    break;

                case 'tc_krasnoyare':

                    coord = '[56.00451906872061, 92.93123699999985]';

                    break;

                case 'tp_mega':

                    coord = '[56.02017491285306, 93.00984645651027]';

                    break;

            }



            if (coord) {

                if (!this.shopMap) {

                    this.shopMap = new ymaps.Map('js-shopmap', {

                        center: [56.05598527595137, 92.94089399999984],

                        zoom: 11

                    });

                }



                coord = JSON.parse(coord);



                this.shopMap.setCenter(coord, 16);



                var myPlacemark = new ymaps.Placemark(coord, {

                        balloonContent: text

                    },

                    {

                        preset: 'islands#icon',

                        iconColor: '#0095b6'

                    });



                this.shopMap.geoObjects.removeAll();



                this.shopMap.geoObjects.add(myPlacemark);

                myPlacemark.balloon.open();



                $('#modalshop').addClass('modal--open');



            }

        },



        insertYNProperty: function (property, propsItemNode, disabled) {

            var prop, inputs, values, i, propContainer;



            if (disabled) {

                prop = this.propsHiddenBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');

                if (prop) {

                    values = [];

                    inputs = prop.querySelectorAll('input[type=checkbox]');



                    for (i = 0; i < inputs.length; i += 2)

                        values.push(inputs[i].checked ? BX.message('SOA_YES') : BX.message('SOA_NO'));



                    propsItemNode.innerHTML += this.valuesToString(values);

                }

            } else {

                propContainer = BX.create('DIV', {props: {className: 'soa-property-container'}});

                property.appendTo(propContainer);

                propsItemNode.appendChild(propContainer);

                this.alterProperty(property.getSettings(), propContainer);

                this.bindValidation(property.getId(), propContainer);

            }

        },



        insertNumberProperty: function (property, propsItemNode, disabled) {

            var prop, inputs, values, i, propContainer;



            if (disabled) {

                prop = this.propsHiddenBlockNode.querySelector('div[data-property-id-row="' + property.getId() + '"]');

                if (prop) {

                    values = [];

                    inputs = prop.querySelectorAll('input[type=text]');



                    for (i = 0; i < inputs.length; i++)

                        if (inputs[i].value.length)

                            values.push(inputs[i].value);



                    propsItemNode.innerHTML += this.valuesToString(values);

                }

            } else {

                propContainer = BX.create('DIV', {props: {className: 'soa-property-container'}});

                property.appendTo(propContainer);

                propsItemNode.appendChild(propContainer);

                this.alterProperty(property.getSettings(), propContainer);

                this.bindValidation(property.getId(), propContainer);

            }

        },



        valuesToString: function (values) {

            var str = values.join(', ');



            return str.length ? BX.util.htmlspecialchars(str) : BX.message('SOA_NOT_SELECTED');

        },



        alterProperty: function (settings, propContainer) {

            var divs = BX.findChildren(propContainer, {tagName: 'DIV'}),

                i, textNode, inputs, del, add,

                fileInputs, accepts, fileTitles;



            if (divs && divs.length) {

                for (i = 0; i < divs.length; i++) {

                    divs[i].style.margin = '5px 0';

                }

            }



            textNode = propContainer.querySelector('input[type=text]');

            if (!textNode)

                textNode = propContainer.querySelector('textarea');



            if (textNode) {

                textNode.id = 'soa-property-' + settings.ID;

                if (settings.IS_ADDRESS == 'Y')

                    textNode.setAttribute('autocomplete', 'address');

                if (settings.IS_EMAIL == 'Y')

                    textNode.setAttribute('autocomplete', 'email');

                if (settings.IS_PAYER == 'Y')

                    textNode.setAttribute('autocomplete', 'name');

                if (settings.IS_PHONE == 'Y')

                    textNode.setAttribute('autocomplete', 'tel');



                if (settings.PATTERN && settings.PATTERN.length) {

                    textNode.removeAttribute('pattern');

                }

            }



            inputs = propContainer.querySelectorAll('input[type=text]');

            for (i = 0; i < inputs.length; i++) {

                inputs[i].placeholder = settings.DESCRIPTION;

                BX.addClass(inputs[i], 'form-control bx-soa-customer-input bx-ios-fix');

            }



            inputs = propContainer.querySelectorAll('select');

            for (i = 0; i < inputs.length; i++)

                BX.addClass(inputs[i], 'form-control');



            inputs = propContainer.querySelectorAll('textarea');

            for (i = 0; i < inputs.length; i++) {

                inputs[i].placeholder = settings.DESCRIPTION;

                BX.addClass(inputs[i], 'form-control bx-ios-fix');

            }



            del = propContainer.querySelectorAll('label');

            for (i = 0; i < del.length; i++)

                BX.remove(del[i]);



            if (settings.TYPE == 'FILE') {

                if (settings.ACCEPT && settings.ACCEPT.length) {

                    fileInputs = propContainer.querySelectorAll('input[type=file]');

                    accepts = this.getFileAccepts(settings.ACCEPT);

                    for (i = 0; i < fileInputs.length; i++)

                        fileInputs[i].setAttribute('accept', accepts);

                }



                fileTitles = propContainer.querySelectorAll('a');

                for (i = 0; i < fileTitles.length; i++) {

                    BX.bind(fileTitles[i], 'click', function (e) {

                        var target = e.target || e.srcElement,

                            fileInput = target && target.nextSibling && target.nextSibling.nextSibling;



                        if (fileInput)

                            BX.fireEvent(fileInput, 'change');

                    });

                }

            }



            add = propContainer.querySelectorAll('input[type=button]');

            for (i = 0; i < add.length; i++) {

                BX.addClass(add[i], 'btn btn-default btn-sm');



                if (settings.MULTIPLE == 'Y' && i == add.length - 1)

                    continue;



                if (settings.TYPE == 'FILE') {

                    BX.prepend(add[i], add[i].parentNode);

                    add[i].style.marginRight = '10px';

                }

            }



            if (add.length) {

                add = add[add.length - 1];

                BX.bind(add, 'click', BX.delegate(function (e) {

                    var target = e.target || e.srcElement,

                        targetContainer = BX.findParent(target, {tagName: 'div', className: 'soa-property-container'}),

                        del = targetContainer.querySelector('label'),

                        add = targetContainer.querySelectorAll('input[type=button]'),

                        textInputs = targetContainer.querySelectorAll('input[type=text]'),

                        textAreas = targetContainer.querySelectorAll('textarea'),

                        divs = BX.findChildren(targetContainer, {tagName: 'DIV'});



                    var i, fileTitles, fileInputs, accepts;



                    if (divs && divs.length) {

                        for (i = 0; i < divs.length; i++) {

                            divs[i].style.margin = '5px 0';

                        }

                    }



                    this.bindValidation(settings.ID, targetContainer);



                    if (add.length && add[add.length - 2]) {

                        BX.prepend(add[add.length - 2], add[add.length - 2].parentNode);

                        add[add.length - 2].style.marginRight = '10px';

                        BX.addClass(add[add.length - 2], 'btn btn-default btn-sm');

                    }



                    del && BX.remove(del);

                    if (textInputs.length) {

                        textInputs[textInputs.length - 1].placeholder = settings.DESCRIPTION;

                        BX.addClass(textInputs[textInputs.length - 1], 'form-control bx-soa-customer-input bx-ios-fix');

                        if (settings.TYPE == 'DATE')

                            this.alterDateProperty(settings, textInputs[textInputs.length - 1]);



                        if (settings.PATTERN && settings.PATTERN.length)

                            textInputs[textInputs.length - 1].removeAttribute('pattern');

                    }



                    if (textAreas.length) {

                        textAreas[textAreas.length - 1].placeholder = settings.DESCRIPTION;

                        BX.addClass(textAreas[textAreas.length - 1], 'form-control bx-ios-fix');

                    }



                    if (settings.TYPE == 'FILE') {

                        if (settings.ACCEPT && settings.ACCEPT.length) {

                            fileInputs = propContainer.querySelectorAll('input[type=file]');

                            accepts = this.getFileAccepts(settings.ACCEPT);

                            for (i = 0; i < fileInputs.length; i++)

                                fileInputs[i].setAttribute('accept', accepts);

                        }



                        fileTitles = targetContainer.querySelectorAll('a');

                        BX.bind(fileTitles[fileTitles.length - 1], 'click', function (e) {

                            var target = e.target || e.srcElement,

                                fileInput = target && target.nextSibling && target.nextSibling.nextSibling;



                            if (fileInput)

                                setTimeout(function () {

                                    BX.fireEvent(fileInput, 'change');

                                }, 10);

                        });

                    }

                }, this));

            }

        },



        alterDateProperty: function (settings, inputText) {

            var parentNode = BX.findParent(inputText, {tagName: 'DIV'});



            BX.remove(parentNode.querySelector('input[type=button]'));



            return;



            var parentNode = BX.findParent(inputText, {tagName: 'DIV'}),

                addon;



            BX.addClass(parentNode, 'input-group');

            addon = BX.create('DIV', {

                props: {className: 'input-group-addon'},

                children: [BX.create('I', {props: {className: 'bx-calendar'}})]

            });

            BX.insertAfter(addon, inputText);

            BX.remove(parentNode.querySelector('input[type=button]'));

            BX.bind(addon, 'click', BX.delegate(function (e) {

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



        isValidForm: function () {

            if (!this.options.propertyValidation)

                return true;



            var regionErrors = this.isValidRegionBlock(),

                propsErrors = this.isValidPropertiesBlock(),

                navigated = false, tooltips, i;



            if (regionErrors.length) {

                navigated = true;

                this.animateScrollTo(this.regionBlockNode, 800, 50);

            }



            if (propsErrors.length && !navigated) {

                if (this.activeSectionId == this.propsBlockNode.id) {

                    tooltips = this.propsBlockNode.querySelectorAll('div.tooltip');

                    for (i = 0; i < tooltips.length; i++) {

                        if (tooltips[i].getAttribute('data-state') == 'opened') {

                            this.animateScrollTo(BX.findParent(tooltips[i], {className: 'form-group bx-soa-customer-field'}), 800, 50);

                            break;

                        }

                    }

                } else

                    this.animateScrollTo(this.propsBlockNode, 800, 50);

            }



            if (regionErrors.length) {

                this.showError(this.regionBlockNode, regionErrors);

                BX.addClass(this.regionBlockNode, 'bx-step-error');

            }



            if (propsErrors.length) {

                if (this.activeSectionId !== this.propsBlockNode.id)

                    this.showError(this.propsBlockNode, propsErrors);



                BX.addClass(this.propsBlockNode, 'bx-step-error');

            }



            return !(regionErrors.length + propsErrors.length);

        },



        isValidRegionBlock: function () {

            if (!this.options.propertyValidation)

                return [];



            var regionProps = this.orderBlockNode.querySelectorAll('.bx-soa-location-input-container[data-property-id-row]'),

                regionErrors = [],

                id, arProperty, data, i;



            for (i = 0; i < regionProps.length; i++) {

                id = regionProps[i].getAttribute('data-property-id-row');

                arProperty = this.validation.properties[id];

                data = this.getValidationData(arProperty, regionProps[i]);



                regionErrors = regionErrors.concat(this.isValidProperty(data, true));

            }



            return regionErrors;

        },



        isValidPropertiesBlock: function (excludeLocation) {

            if (!this.options.propertyValidation)

                return [];



            var props = this.orderBlockNode.querySelectorAll('.bx-soa-customer-field[data-property-id-row]'),

                propsErrors = [],

                id, propContainer, arProperty, data, i;



            for (i = 0; i < props.length; i++) {

                id = props[i].getAttribute('data-property-id-row');



                if (props[i].closest('[hidden]') || (!!excludeLocation && this.locations[id]))

                    continue;



                propContainer = props[i].querySelector('.soa-property-container');

                if (propContainer) {

                    arProperty = this.validation.properties[id];

                    data = this.getValidationData(arProperty, propContainer);

                    propsErrors = propsErrors.concat(this.isValidProperty(data, true));

                }

            }



            return propsErrors;

        },



        isValidProperty: function (data, fieldName) {

            var propErrors = [], inputErrors, i;



            if (!data || !data.inputs)

                return propErrors;



            for (i = 0; i < data.inputs.length; i++) {

                inputErrors = data.func(data.inputs[i], !!fieldName);

                if (inputErrors.length)

                    propErrors[i] = inputErrors.join('<br>');

            }



            this.showValidationResult(data.inputs, propErrors);



            return propErrors;

        },



        editPropsComment: function (propsNode) {

            var propsCommentContainer, label, input, div;
            var consent = this.orderBlockNode.querySelector('[data-checkout-consent]');
            if (consent)
                BX.cleanNode(consent);



            propsNode = this.commentBlockNode.querySelector('.bx-soa-section-content');

            if (!propsNode) {

                propsNode = this.getNewContainer(this.commentBlockNode, 5, 'Комментарий к заказу');

            } else

                BX.cleanNode(propsNode);





            propsCommentContainer = BX.create('DIV', {props: {className: 'col-sm-12'}});

            label = BX.create('LABEL', {

                attrs: {for: 'orderDescription'},
                props: {className: 'form-label'},

                text: 'Комментарий'

            });

            input = BX.create('INPUT', {

                props: {

                    type: 'text', className: 'input body m', value: this.result.ORDER_DESCRIPTION || '',
                    id: 'orderDescription',

                    name: 'ORDER_DESCRIPTION'

                },

                attrs: {

                    placeholder: 'Комментарий, например, предварительно позвоните по телефону'

                }

            });

            div = BX.create('DIV', {

                props: {className: 'input-group order-custom__input'},

                children: [input, label]

            });



            propsCommentContainer.appendChild(div);



            let propsIterator = this.propertyCollection.getIterator(), property, settings;



            while (property = propsIterator()) {

                settings = property.getSettings();



                if (settings.CODE == 'SOGLASIE')

                {

                    div = BX.create('DIV', {

                        props: {className: 'form-group bx-soa-customer-field order-custom__inputCheckbox'},

                        attrs: {'data-property-id-row': property.getId()},

                        children: [

                            BX.create('LABEL', {

                                props: {'for': 'soa-property-'+property.getId(), className: 'bx-soa-custom-label'},

                                children: [

                                    BX.create('span', {props: {className: 'bx-authform-starrequired'}, text: '*'}),

                                    document.createTextNode(' Соглашаюсь на '),

                                    BX.create('A', {props: {href: '/politika_konfidencialnosti/'}, attrs:{target: '_blank'}, text: 'обработку персональных данных'})

                                ]

                            })

                        ]

                    });



                    this.insertEnumProperty(property, div);

                    var checkbox = div.querySelector('input[type=checkbox]');
                    var consentLabel = div.querySelector('label');
                    if (checkbox && consentLabel) {
                        checkbox.id = 'soa-property-' + property.getId();
                        checkbox.required = settings.REQUIRED === 'Y';
                        if (this.customerDraft && Object.prototype.hasOwnProperty.call(this.customerDraft, checkbox.name))
                            checkbox.checked = this.customerDraft[checkbox.name];
                        consentLabel.htmlFor = checkbox.id;
                        consentLabel.classList.add('checkbox');
                        // Bitrix reads the last value. Keep the fallback N before the checkbox Y.
                        checkbox.closest('.soa-property-container').appendChild(consentLabel);
                        consentLabel.replaceChildren(checkbox, BX.create('SPAN', {props: {className: 'box top'}}),
                            BX.create('SPAN', {props: {className: 'body xs'}, children: [
                                document.createTextNode('Даю согласие на '),
                                BX.create('A', {props: {href: '/politika_konfidencialnosti/', className: 'und', target: '_blank', rel: 'noopener'}, text: 'обработку персональных данных'}),
                                document.createTextNode(' в соответствии с Политикой конфиденциальности')
                            ]}));
                    }
                    (consent || propsCommentContainer).appendChild(div);

                }

            }



            propsNode.appendChild(propsCommentContainer);

        },



        /**

         * Binds main events for scrolling/resizing

         */

        bindEvents: function () {
            try {
                if (sessionStorage.getItem('formula:checkout:pending') === '1')
                    this.showOrderResultError(true);
            } catch (_) {}

            var offers = this.orderBlockNode.querySelector('[data-checkout-coupon]');
            var input = offers.querySelector('[data-coupon-input]');
            offers.querySelector('[data-coupon-open]').addEventListener('click', function () {
                this.couponExpanded = true;
                this.renderCheckoutOffers();
                input.focus();
            }.bind(this));
            input.addEventListener('input', function () {
                if (this.BXFormPosting)
                    return;
                this.couponAttempt = '';
                this.couponFeedback = '';
                this.renderCheckoutOffers();
            }.bind(this));
            var apply = function () {
                if (this.BXFormPosting || this.basketSyncPending)
                    return;
                var code = input.value.trim();
                if (!code || (this.result.COUPON_LIST || []).some(function (coupon) {
                    return coupon.JS_STATUS === 'APPLIED' && coupon.COUPON.toLowerCase() === code.toLowerCase();
                })) {
                    this.couponFeedback = code ? 'Этот промокод уже введён.' : 'Введите промокод.';
                    this.renderCheckoutOffers();
                    return;
                }
                this.couponAttempt = code;
                this.couponFeedback = 'Проверяем промокод…';
                this.renderCheckoutOffers();
                this.sendRequest('enterCoupon', code);
            }.bind(this);
            offers.querySelector('[data-coupon-apply]').addEventListener('click', apply);
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    apply();
                }
            });
            offers.addEventListener('click', function (event) {
                var remove = event.target.closest('[data-coupon-remove]');
                if (!remove || this.BXFormPosting || this.basketSyncPending)
                    return;
                this.couponAttempt = '';
                this.couponFeedback = 'Удаляем промокод…';
                this.renderCheckoutOffers();
                this.sendRequest('removeCoupon', remove.dataset.couponRemove);
            }.bind(this));
            var updateBonusPreview = function (enabled) {
                this.bonusPreview = enabled;
                this.sendRequest('refreshOrderAjax');
            }.bind(this);
            this.orderBlockNode.querySelector('[data-bonus-toggle]').addEventListener('change', function (event) {
                updateBonusPreview(event.target.checked);
            });
            this.orderSaveBlockNode.querySelector('[data-bonus-continue]').addEventListener('click', function () {
                updateBonusPreview(false);
            });
            BX.bind(this.orderBlockNode.querySelector('[data-checkout-offer]'), 'change', BX.proxy(this.updateOrderSaveState, this));
            this.updateOrderSaveState();

            BX.bind(this.orderSaveBlockNode.querySelector('[data-save-button]'), 'click', BX.proxy(this.clickOrderSaveAction, this));

            BX.bind(this.orderSaveBlockNode.querySelector('[data-summary-retry]'), 'click', function () {
                this.sendRequest();
            }.bind(this));
            BX.bind(BX('bx-soa-order-form'), 'submit', BX.proxy(this.clickOrderSaveAction, this));

            BX.bind(window, 'scroll', BX.proxy(this.totalBlockScrollCheck, this));

            BX.bind(window, 'resize', BX.throttle(function () {

                //this.totalBlockResizeCheck();

                //this.alignBasketColumns();

                //this.basketBlockScrollCheck();

                this.mapsReady && this.resizeMapContainers();

            }, 50, this));

            BX.addCustomEvent('onDeliveryExtraServiceValueChange', BX.proxy(this.sendRequest, this));

        },



        /**

         * Order saving action with validation. Doesn't send request while have errors

         */

        clickOrderSaveAction: function (event) {
            if (this.isCheckoutUpdating())
                return BX.PreventDefault(event);

            var offer = this.orderBlockNode.querySelector('[data-checkout-offer]');
            if (offer && !offer.reportValidity())
                return BX.PreventDefault(event);

            var consent = this.orderBlockNode.querySelector('[data-checkout-consent] input[type="checkbox"][required]');
            if (consent && !consent.reportValidity())
                return BX.PreventDefault(event);

            this.updateDeliveryTime();

            console.log('click');

            if (this.isValidForm()) {

                this.allowOrderSave();



                if (this.params.USER_CONSENT === 'Y' && BX.UserConsent) {

                    BX.onCustomEvent('bx-soa-order-save', []);

                } else {

                    this.doSaveAction();

                }

            }



            return BX.PreventDefault(event);

        },



        doSaveAction: function () {

            if (this.isOrderSaveAllowed()) {

                //this.reachGoal('order');

                this.sendRequest('saveOrderAjax');

            }

        },



        isOrderSaveAllowed: function () {

            return this.orderSaveAllowed === true;

        },



        allowOrderSave: function () {

            this.orderSaveAllowed = true;

        },



        disallowOrderSave: function () {

            this.orderSaveAllowed = false;

        },



        removeItemsBySelector: function(node, selector)

        {

            let i, items;



            items = node.querySelectorAll(selector);



            for (i=0;i<items.length;i++)

            {

                items[i].remove();

            }

        },



        editBasketBlock: function () {
            BX.cleanNode(this.basketBlockNode);
            Object.keys(this.result.GRID.ROWS).forEach(function (key) {
                this.createBasketItem(this.basketBlockNode, this.result.GRID.ROWS[key]);
            }, this);
        },

        createBasketItem: function (basketItemsNode, item) {
            var data = item.data;
            var image = data.PREVIEW_PICTURE_SRC || data.DETAIL_PICTURE_SRC;
            var href = '';
            if (data.DETAIL_PAGE_URL) {
                try {
                    var productUrl = new URL(BX.util.htmlspecialcharsback(data.DETAIL_PAGE_URL), window.location.origin);
                    if (productUrl.origin === window.location.origin && productUrl.pathname.startsWith('/catalog/'))
                        href = productUrl.pathname + productUrl.search + productUrl.hash;
                } catch (_) {}
            }
            var children = [];
            if (image) {
                var thumbnail = BX.create('IMG', {attrs: {src: image, alt: ''}});
                children.push(BX.create('DIV', {props: {className: 'im round-clip cover ar'}, children: [
                    href ? BX.create('A', {attrs: {href: href, 'aria-label': data.NAME}, children: [thumbnail]}) : thumbnail
                ]}));
            }
            var title = BX.create('DIV', {props: {className: 'heading s'}});
            title.append(href ? BX.create('A', {attrs: {href: href}, text: data.NAME}) : document.createTextNode(data.NAME));
            children.push(BX.create('DIV', {props: {className: 'flex-grow'}, children: [
                BX.create('DIV', {props: {className: 'title flex'}, children: [title]}),
                BX.create('DIV', {props: {className: 'action flex center space-between body s'}, children: [
                    BX.create('DIV', {props: {className: 'quantity flex center'}, children: [
                        this.createBasketQuantityButton('dec', Number(data.QUANTITY) <= 1 ? 'Удалить из корзины' : 'Уменьшить количество'),
                        BX.create('SPAN', {props: {className: 'body s'}, attrs: {'data-basket-qty': 'true'}, text: String(data.QUANTITY)}),
                        this.createBasketQuantityButton('inc', 'Увеличить количество')
                    ]}),
                    BX.create('SPAN', {html: data.SUM_BASE_FORMATED || data.SUM})
                ]})
            ]}));
            basketItemsNode.appendChild(BX.create('DIV', {props: {className: 'item'}, attrs: {'data-basket-item': item.id, 'data-current-quantity': data.QUANTITY}, children: children}));
        },

        checkoutSymbol: function (id) {
            var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            var use = document.createElementNS(svg.namespaceURI, 'use');
            svg.setAttribute('class', 'icon s');
            svg.setAttribute('aria-hidden', 'true');
            use.setAttribute('href', '#' + id);
            svg.appendChild(use);
            return svg;
        },

        createBasketQuantityButton: function (direction, label) {
            var attrs = {'aria-label': label};
            attrs['data-qty-' + direction] = 'true';
            return BX.create('BUTTON', {
                props: {type: 'button', className: 'qty-btn ' + (direction === 'inc' ? 'qty-plus' : label === 'Удалить из корзины' ? 'qty-remove' : 'qty-minus')},
                attrs: attrs,
                children: [this.checkoutSymbol(direction === 'inc' ? 'icon-plus' : label === 'Удалить из корзины' ? 'checkout-trash' : 'checkout-minus')]
            });
        },

    };

})();

define([
    'uiComponent',
    'Magento_Checkout/js/model/payment/renderer-list'
], function (Component, rendererList) {
    'use strict';

    rendererList.push({
        type: 'solusoft_wompi',
        component: 'Solusoft_Wompi/js/view/payment/method-renderer/wompi_method'
    });

    return Component.extend({});
});

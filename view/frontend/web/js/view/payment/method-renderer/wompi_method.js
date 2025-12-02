define([
    'Magento_Checkout/js/view/payment/default',
    'jquery',
    'mage/url',
    'ko',
    'Magento_Checkout/js/action/place-order',
    'Magento_Checkout/js/action/redirect-on-success',
    'mage/validation'
]   , function (Component, $, urlBuilder, ko, placeOrderAction, redirectOnSuccessAction) {
    'use strict';

    return Component.extend({
        carNumber: ko.observable(""),
        inputCvc: ko.observable(""),
        selectMonth: ko.observable(""),
        selectYear: ko.observable(""),
        carHolder: ko.observable(""),
        selectType: ko.observable(""),
        typeDoc: ko.observable(""),
        inputDoc: ko.observable(""),
        selectInstallments: ko.observable(""),
        defaults: {
            template: 'Solusoft_Wompi/payment/wompi_method'
        },

        getCode: function () {
            return 'solusoft_wompi';
        },

        aceptance: function() {
            var uriBase = urlBuilder.build("solusoft_wompi/ajax/acceptance/");
            $.ajax({
                url: uriBase,
                async: true,
                type: 'POST',
                success: (response) => {
                    if (response) {
                        var acceptance_token = response.data.presigned_acceptance.acceptance_token;
                        var presigned_personal_data_auth = response.data.presigned_personal_data_auth.acceptance_token;
                        var acceptance_pdf = response.data.presigned_acceptance.permalink;
                        var data_pdf = response.data.presigned_personal_data_auth.permalink;
                        var $html = '<div><input name="chkuserule" id="chkuserule" data-validate=\'{"required": true}\' type="checkbox" value="'+acceptance_token+'" /> <a target="_blank" href="'+acceptance_pdf+'">* REGLAMENTO DE USO PARA LOS PAGADORES WOMPI</a></div>';
                        $html = $html + '<div><input name="chkselfdata" id="chkselfdata" data-validate=\'{"required": true}\' type="checkbox" value="'+presigned_personal_data_auth+'" /> <a target="_blank" href="'+data_pdf+'">* AUTORIZACIÓN PARA TRATAMIENTO DE DATOS PERSONALES</a></div>';
                        $(".solusoft_wompi_acceptance").html($html);
                    }
                },
                error: () => {
                    
                }
            });
            const currentDate = new Date();
            const year = currentDate.getFullYear();
            var maxYear = year + 10;
            var options = "";
            options = options + '<option value="">Año</option>';
            for (let index = year; index < maxYear; index++) {
                const year2digits = index % 100; 
                options = options + '<option value="'+year2digits+'">'+index+'</option>';
            }
            $("#card_year").html(options);

            options = "";
            options = options + '<option value="">Mes</option>';
            for (let index = 1; index <= 12; index++) {
                options = options + '<option value="'+index+'">'+index+'</option>';
            }
            $("#card_month").html(options);

            options = "";
            for (let index = 1; index <= 12; index++) {
                options = options + '<option value="'+index+'">'+index+'</option>';
            }
            $("#installments").html(options);
        },

        inputCard: function() {
            const self = this;
            var card = self.carNumber();
            $("#card-logo").removeClass();
            if (card!="") {
                var brand = self.validateCard(card);
                switch (brand) {
                    case "visa":
                    $("#card-logo").addClass('logo-visa');
                    break;
                    case "mastercard":
                    $("#card-logo").addClass('logo-master');
                    break;
                    case "discover":
                    $("#card-logo").addClass('logo-discover');
                    break;
                    case "amex":
                    $("#card-logo").addClass('logo-amex');
                    break;
                    case "diners":
                    $("#card-logo").addClass('logo-diners');
                    break;
                    default:
                    $("#card-logo").addClass('logo-generic');
                    break;
                }
            }
        },

        validateCard: function(num) {
            num = num.replace(/\D/g, "");
            const reglas = [
                { name: "visa", regex: /^4/ },
                { name: "mastercard", regex: /^5[1-5]/ },
                { name: "amex", regex: /^3[47]/ },
                { name: "discover", regex: /^6/ },
                { name: "diners", regex: /^3(?:0[0-5]|[68])/ }
            ];

            for (const r of reglas) {
                if (r.regex.test(num)) return r.name;
            }
            return "";
        },

        placeOrder: function () {
            var self = this;
            var token = $("#chkuserule").val();
            var tokenAuth = $("#chkselfdata").val();
            let data = {
                method: this.getCode(),
                additional_data: {
                    card_number: self.carNumber(),
                    cvc: self.inputCvc(),
                    month: self.selectMonth(),
                    year: self.selectYear(),
                    cardHolder: self.carHolder(),
                    token: token,
                    tokenAuth: tokenAuth,
                    selectType: self.selectType(),
                    typeDoc: self.typeDoc(),
                    document: self.inputDoc(),
                    installments: self.selectInstallments()
                }
            };
            var form = $("#frmwompi");
            form.validation();
            if (!form.validation('isValid')) {
                return false;
            }
            $.when(
                placeOrderAction(data, this.messageContainer)
            ).done(function () {
                self.afterPlaceOrder();
                redirectOnSuccessAction.execute();
            }).always(function () {
                self.isPlaceOrderActionAllowed(true);
            });
        },

        getData: function () {
            var self = this;
            return {
                'method': self.getCode(),
                'additional_data': {
                    'card_number': self.carNumber()
                }
            };
        },


    });
});
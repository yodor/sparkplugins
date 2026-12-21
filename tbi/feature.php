<?php
/**
 * tbi bank Fusion Pay - the 'Buy on installments' button of the product page: the installment schemes of the store's
 * tbi account for the product's price (Fusion Pay GetCalculations: the period, the monthly installment, the total,
 * the APR). Its account (the reseller code and key) in Settings > Plugins > tbi bank. The application at the checkout
 * (RegisterApplication - an encrypted request) is a payment method - with the checkout payment methods (Stripe).
 */
return new Feature(
    id: "tbi",
    title: "tbi bank",
    layer: "store",
    version: "2.0",
    description: "The 'Buy on installments' button of tbi bank Fusion Pay on the product page - the installment schemes of the product",
    settings: "TBIConfigForm",
);

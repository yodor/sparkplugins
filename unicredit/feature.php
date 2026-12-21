<?php
/**
 * UniCredit Consumer Financing - the 'Buy on credit' button of the product page: the installments of the product and
 * an online application to the bank (UniCreditProductFormResponder). Its account in Settings > Plugins > UniCredit;
 * the client certificate and key of the production requests are files of the site (config/plugins/unicredit/).
 */
return new Feature(
    id: "unicredit",
    title: "UniCredit",
    layer: "store",
    version: "1.0",
    description: "The 'Buy on credit' button of UniCredit Consumer Financing on the product page",
    settings: "UniCreditConfigForm",
);

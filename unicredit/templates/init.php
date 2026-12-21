<?php
//
// The unicredit plugin, every request: its button on the product page (ProductButtons of the store)
//
include_once("store/utils/ProductButtons.php");
include_once("unicredit/UniCreditPaymentButton.php");

ProductButtons::Register("unicredit", UniCreditPaymentButton::class, 100);

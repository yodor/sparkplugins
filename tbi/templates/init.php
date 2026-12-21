<?php
//
// The tbi plugin, every request: its button on the product page (ProductButtons of the store)
//
include_once("store/utils/ProductButtons.php");
include_once("tbi/TBIFusionButton.php");

ProductButtons::Register("tbi", TBIFusionButton::class, 110);

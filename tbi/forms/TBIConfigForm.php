<?php
include_once("forms/InputForm.php");
include_once("input/DataInputFactory.php");
include_once("tbi/TBIFusionPay.php");

/**
 * Settings > Plugins > tbi bank (ConfigBean section plugin_tbi): the Fusion Pay account of the store (the reseller
 * code and key the tbi merchant enabler gives), the address of the API, the product categories of the bank's
 * promotions. The button shows when the code and the key are set and a scheme fits the price.
 */
class TBIConfigForm extends InputForm
{
    public function __construct()
    {
        parent::__construct();

        $account = new InputGroup("account", "Account");
        $account->setDescription("The Fusion Pay account of the store - the reseller code (4 characters) and key from tbi bank. The schemes are read once a day.");
        $this->addGroup($account);
        $this->addInput(DataInputFactory::Create(InputType::TEXT, "reseller_code", "Reseller code", 0), $account);
        $this->addInput(DataInputFactory::Create(InputType::TEXT, "reseller_key", "Reseller key", 0), $account);

        $field = DataInputFactory::Create(InputType::TEXT, "api_url", "GetCalculations address", 0);
        $field->setValue(TBIFusionPay::DEFAULT_API);
        $this->addInput($field, $account);

        $field = DataInputFactory::Create(InputType::TEXT, "category_id", "tbi category of the products (optional - the promotions of the bank)", 0);
        $this->addInput($field, $account);
    }
}

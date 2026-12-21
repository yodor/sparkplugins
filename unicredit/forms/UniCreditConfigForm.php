<?php
include_once("forms/InputForm.php");
include_once("input/DataInputFactory.php");

/**
 * Settings > Plugins > UniCredit (ConfigBean section plugin_unicredit): the account of the online applications and
 * where the client certificate and key are. The button shows when the user, the password and the KOP are set.
 */
class UniCreditConfigForm extends InputForm
{
    public function __construct()
    {
        parent::__construct();

        $account = new InputGroup("account", "Account");
        $account->setDescription("The account UniCredit Consumer Financing gives the store - the button shows when all three are set.");
        $this->addGroup($account);
        $this->addInput(DataInputFactory::Create(InputType::TEXT, "otp_user", "OTP user", 0), $account);
        $this->addInput(DataInputFactory::Create(InputType::TEXT, "otp_pass", "OTP password", 0), $account);
        $this->addInput(DataInputFactory::Create(InputType::TEXT, "kop", "KOP (the store's code)", 0), $account);

        $files = new InputGroup("files", "Certificate");
        $files->setDescription("The client certificate and its key (PEM) of the production requests - files on the server, not in git. Empty: config/plugins/unicredit/cert.pem and key.pem of the site.");
        $this->addGroup($files);
        $this->addInput(DataInputFactory::Create(InputType::TEXT, "cert_file", "Certificate file", 0), $files);
        $this->addInput(DataInputFactory::Create(InputType::TEXT, "key_file", "Key file", 0), $files);

        $test = DataInputFactory::Create(InputType::CHECKBOX, "test", "The test environment of the bank (no certificate needed)", 0);
        $this->addInput($test, $files);
    }
}

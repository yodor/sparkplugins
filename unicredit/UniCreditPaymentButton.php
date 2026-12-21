<?php
include_once("store/utils/CreditPaymentButton.php");
include_once("unicredit/UniCreditProductFormResponder.php");
include_once("pages/SparkPage.php");
include_once("components/InlineScript.php");

class UniCreditDialogScript extends InlineScript implements IPageComponent
{
    protected function finalize() : void
    {
        $code = <<<JS
//made on first use - the page scripts (JSONFormDialog) load deferred, after this inline script
let uniDialog = null;

function showUniCreditDialog()
{
    if (!uniDialog) uniDialog = new JSONFormDialog();
    uniDialog.setResponder("UniCreditProductFormResponder");
    uniDialog.setTitle("Kупи на кредит");
    uniDialog.processSubmitResult = processSubmit;
    uniDialog.processRenderResult = processRender;
    uniDialog.buttons.querySelector("[action='confirm']").innerText = "Продължи";
    uniDialog.show();

}

function calculateMonthly()
{
    let req = new JSONRequest();
    req.setResponder(uniDialog.getJSONRequest().getResponder());
    //console.log("Submitting form");
    req.setFunction("calculateMonthly");

    let installmentCount = uniDialog.element.querySelector("SELECT[name='installmentCount']").value;

    let initialPayment = uniDialog.element.querySelector("INPUT[name='initialPayment']").value;

    req.setParameter("installmentCount", installmentCount);
    req.setParameter("initialPayment", initialPayment);

    req.onSuccess = function(result) {
        let response = result.response;
        if (response.contents) {
            uniDialog.element.querySelector(".notice").innerHTML = response.contents;
            loadResponseValues(response);
        }
        else {
            showAlert(response.message);
        }
    };
    uniDialog.element.querySelector(".notice").innerHTML = uniDialog.loader;

    req.start();
}

function loadResponseValues(result)
{
    const form = uniDialog.element.querySelector("FORM");

    form.monthlyPayment.value = result.monthlyPayment;
    form.installmentCount.value = result.installmentCount;
    form.initialPayment.value = result.initialPayment;
}

function processRender(result) {
    let response = result.response;
    uniDialog.loadContent(response.contents);
}

/**
* 
* @param result {JSONRequestResult}
* @param form_name {string}
*/
function processSubmit(result, form_name) {
    let response = result.response;

    if (response.redirect) {

        let form = document.createElement("form");
        form.setAttribute("id", "redirectForm");
        form.setAttribute("method", "post");
        form.setAttribute("action", response.redirect);

        // Create an input element for Full Name
        let data = document.createElement("input");
        data.setAttribute("type", "hidden");
        data.setAttribute("name", "suosId");
        data.setAttribute("value", response.suosId);

        form.appendChild(data);

        document.body.appendChild(form);
        form.submit();

    }
    else if (response.contents) {
        uniDialog.loadContent(response.contents);
        showAlert(response.message);
    }
    else {
        uniDialog.remove();
        showAlert(response.message);
    }
}
JS;
        $this->setCode($code);
        parent::finalize();
    }
}
/**
 * The UniCredit button of the product page (the unicredit plugin - ProductButtons): 'Купи на кредит' opens the dialog
 * of UniCreditProductFormResponder (the installments, the client's name and phone - an online application of
 * UniCredit Consumer Financing). Shown when its account is set (Settings > Plugins > UniCredit) and the price is in
 * the range the bank finances.
 */
class UniCreditPaymentButton extends CreditPaymentButton
{

    protected $handler;

    public function __construct(SellableItem $item)
    {
        parent::__construct($item);

        try {
            $this->handler = new UniCreditProductFormResponder($item);
            $this->enabled = true;
            new UniCreditDialogScript();
            //the look of the button and its dialog (public/css of the plugin)
            SparkPage::Instance()?->head()->addCSS(Plugins::URL("unicredit") . "/css/unicredit.css");
        }
        catch (Exception $e) {
            $this->enabled = false;
            $this->handler = null;
            Debug::ErrorLog("Unable to initialize UniCredit payment module: ".$e->getMessage());
        }

        //template



    }

    public function renderButton()
    {
        echo "<a class='button' onClick='javascript:showUniCreditDialog()'>";
        echo "<span class='icon'></span>";
        echo "<span class='label'>" . tr("Buy on credit") . "</span>";
        echo "</a>";

    } //renderButton
}
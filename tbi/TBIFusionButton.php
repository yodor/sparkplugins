<?php
include_once("store/utils/CreditPaymentButton.php");
include_once("tbi/TBIFusionPay.php");
include_once("pages/SparkPage.php");

/**
 * The tbi bank button of the product page (the tbi plugin - ProductButtons): 'Buy on installments' with the lowest
 * monthly installment, opening a dialog of the schemes for the product's price (TBIFusionPay - GetCalculations):
 * the period, the monthly installment, the total, the APR. Shown when the account is set and a scheme fits the price.
 */
class TBIFusionButton extends CreditPaymentButton
{
    /**
     * @var array<int, array> the schemes for the price
     */
    protected array $schemes = array();

    public function __construct(SellableItem $item)
    {
        parent::__construct($item);
        $fusion = new TBIFusionPay();
        if (!$fusion->isConfigured()) return;
        $this->schemes = $fusion->schemes($item->getPriceInfo()->getSellPrice());
        $this->enabled = (count($this->schemes) > 0);
        if ($this->enabled) {
            SparkPage::Instance()?->head()->addCSS(Plugins::URL("tbi") . "/css/tbi.css");
        }
    }

    public function renderButton()
    {
        $e = fn(string $text) : string => Spark::AttributeValue($text);
        $price = fn(float $value) : string => $e(formatPrice($value));
        $lowest = min(array_column($this->schemes, "monthly"));
        $id = "tbiSchemes" . $this->sellable->getProductID();

        echo "<button type='button' class='button tbi' onclick=\"document.getElementById('$id').showModal()\">";
        echo "<span class='label'>" . $e(tr("Buy on installments")) . "</span>";
        echo "<span class='from'>" . $e(tr("from")) . " " . $price($lowest) . " " . $e(tr("a month")) . "</span>";
        echo "</button>";

        echo "<dialog id='$id' class='TBISchemes' aria-labelledby='{$id}Title'>";
        echo "<h2 id='{$id}Title'>" . $e(tr("Installments with tbi bank")) . "</h2>";
        echo "<table><thead><tr><th>" . $e(tr("Months")) . "</th><th>" . $e(tr("Monthly")) . "</th><th>" . $e(tr("Total")) . "</th><th>" . $e(tr("APR")) . "</th></tr></thead><tbody>";
        foreach ($this->schemes as $scheme) {
            echo "<tr><td>" . (int)$scheme["period"] . "</td><td>" . $price((float)$scheme["monthly"]) . "</td><td>" . $price((float)$scheme["total"]) . "</td>"
                . "<td>" . $e(rtrim(rtrim(sprintf("%.2f", (float)($scheme["apr"] ?? 0)), "0"), ".")) . "%</td></tr>";
        }
        echo "</tbody></table>";
        echo "<p class='note'>" . $e(tr("An example for the price of the product - the bank approves the application and its terms.")) . "</p>";
        echo "<form method='dialog'><button class='ColorButton'>" . $e(tr("Close")) . "</button></form>";
        echo "</dialog>";
    }
}

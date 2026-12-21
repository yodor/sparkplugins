<?php
include_once("features/Plugins.php");

/**
 * The Fusion Pay API of tbi bank - GetCalculations: the installment schemes of the store's account (the reseller
 * code and key of Settings > Plugins > tbi bank), POSTed from the server (never from the browser - the key stays on
 * the server). The answer is kept a day in the cache folder (tbi/schemes-<hash>.json), as tbi recommends; a failed
 * request keeps the last good answer.
 *
 * A scheme: id, name, bank_product, period (months), installment_factor, total_due_factor, nir, apr, amount_min,
 * amount_max, category_id. For a price P: the monthly installment P x installment_factor, the total P x
 * total_due_factor.
 */
class TBIFusionPay
{
    //the address of GetCalculations in the Fusion Pay API documentation (Settings: 'GetCalculations address')
    const string DEFAULT_API = "https://beta.tbibank.support/api/GetCalculations";

    //a day
    const int CACHE_SECONDS = 86400;

    protected string $code = "";
    protected string $key = "";
    protected string $api = "";
    protected int $category = 0;

    public function __construct()
    {
        $config = Plugins::Config("tbi");
        $this->code = trim((string)$config->get("reseller_code"));
        $this->key = trim((string)$config->get("reseller_key"));
        $this->api = trim((string)$config->get("api_url"));
        if ($this->api === "") $this->api = TBIFusionPay::DEFAULT_API;
        $this->category = (int)$config->get("category_id", 0);
    }

    /**
     * The account is set
     */
    public function isConfigured() : bool
    {
        return $this->code !== "" && $this->key !== "";
    }

    /**
     * The schemes for the price '$price' (its range, the category of the store when the scheme has one), by period:
     * each with 'monthly' and 'total' for the price
     * @return array<int, array>
     */
    public function schemes(float $price) : array
    {
        $result = array();
        foreach ($this->allSchemes() as $scheme) {
            if (!is_array($scheme)) continue;
            $min = (float)($scheme["amount_min"] ?? 0);
            $max = (float)($scheme["amount_max"] ?? 0);
            if ($min > 0 && $price < $min) continue;
            if ($max > 0 && $price > $max) continue;
            $category = (int)($scheme["category_id"] ?? 0);
            if ($category > 0 && $this->category > 0 && $category !== $this->category) continue;
            $scheme["monthly"] = round($price * (float)($scheme["installment_factor"] ?? 0), 2);
            $scheme["total"] = round($price * (float)($scheme["total_due_factor"] ?? 0), 2);
            if ((int)($scheme["period"] ?? 0) < 1 || $scheme["monthly"] <= 0) continue;
            $result[] = $scheme;
        }
        usort($result, fn(array $a, array $b) => (int)$a["period"] <=> (int)$b["period"]);
        return $result;
    }

    /**
     * Every scheme of the account - from the cache of the day, else from the API
     * @return array<int, array>
     */
    public function allSchemes() : array
    {
        if (!$this->isConfigured()) return array();
        $file = $this->cacheFile();
        $cached = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        if (is_array($cached) && (time() - (int)@filemtime($file)) < TBIFusionPay::CACHE_SECONDS) return $cached;
        try {
            $schemes = $this->request();
            if (!is_dir(dirname($file))) @mkdir(dirname($file), 0755, true);
            @file_put_contents($file, json_encode($schemes), LOCK_EX);
            return $schemes;
        }
        catch (Exception $e) {
            Debug::ErrorLog("tbi Fusion Pay GetCalculations: " . $e->getMessage());
            //the last good answer, tried again in an hour
            if (is_array($cached)) {
                @touch($file, time() - TBIFusionPay::CACHE_SECONDS + 3600);
                return $cached;
            }
            return array();
        }
    }

    protected function cacheFile() : string
    {
        return Spark::Get(Config::CACHE_PATH) . "/tbi/schemes-" . Spark::Hash($this->code . "|" . $this->api . "|" . $this->category) . ".json";
    }

    /**
     * GetCalculations - POST reseller_code, reseller_key (and category_id), the schemes as an array
     * @throws Exception no answer, an error code (203 empty request, 204 invalid request, 205 access denied)
     */
    protected function request() : array
    {
        $fields = array("reseller_code" => $this->code, "reseller_key" => $this->key);
        if ($this->category > 0) $fields["category_id"] = $this->category;
        $curl = curl_init($this->api);
        if ($curl === false) throw new Exception("cURL initialization failed");
        curl_setopt_array($curl, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($fields),
            CURLOPT_HTTPHEADER => array("Content-Type: application/json", "Accept: application/json"),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
        ));
        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        if ($body === false) throw new Exception("no answer: " . $error);
        if ($status >= 400) throw new Exception("HTTP $status");
        $data = json_decode((string)$body, true);
        if (!is_array($data)) throw new Exception("not JSON");
        //an error answer: {"error": ..., "code": 203|204|205}
        if (isset($data["error"]) && !array_is_list($data)) throw new Exception("error " . ($data["code"] ?? "") . ": " . (is_string($data["error"]) ? $data["error"] : json_encode($data["error"])));
        return array_values(array_filter($data, "is_array"));
    }
}

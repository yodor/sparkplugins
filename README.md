# sparkplugins

Plugins for [sparkbox](https://github.com/yodor/sparkbox) and [sparkstore](https://github.com/yodor/sparkstore) sites -
parts that live outside the framework: a payment button, a connection to a service. Each folder is one plugin; a site
switches on only the ones it uses. The plugins here are also the samples for writing new ones.

| Plugin | Layer | What it does |
|---|---|---|
| `unicredit` | store | UniCredit Consumer Financing - the "Buy on credit" button of the product page and its online application |
| `tbi` | store | tbi bank Fusion Pay - the "Buy on installments" button with the monthly installment and a dialog of the schemes (GetCalculations) |

## Using plugins on a site

1. Clone this repository next to sparkbox (the default place - `Config::PLUGINS_PATH` sets another):

   ```
   /var/www/sparkbox
   /var/www/sparkstore
   /var/www/sparkplugins
   ```

2. Name the plugins in the site's manifest (`config/manifest.php`):

   ```php
   "plugins" => array("unicredit", "tbi"),
   ```

3. Run the deploy tool (`php tools/deploy.php --update --write --folder=<site>`; add `--plugins-path=<folder>` when
   sparkplugins is somewhere else). It writes the lines of `config/include.php`, after the layers and features:

   ```php
   include_once("features/Plugins.php");
   Plugins::Enable("unicredit", "tbi");
   ```

   and links each plugin's `public/` folder into the site as `plugins/<id>`.

4. Fill in the plugin's settings in the admin: **Settings > Plugins > Settings**. They are kept in the site's
   configuration (ConfigBean section `plugin_<id>`).

New database columns or tables of a plugin are made on the first request, like those of the layers.

## Writing a plugin

A plugin is a feature (see sparkbox `lib/features/Feature.php`) kept in its own folder:

```
myplugin/
  feature.php                  the Feature: id, title, layer, version, description, settings
  MyPluginButton.php           its classes - included as "myplugin/MyPluginButton.php"
  forms/MyPluginConfigForm.php the settings form (optional)
  templates/init.php           runs on every request - registers the plugin in the layers' registries
  templates/modules/...        module pages, admin pages and their help, like a layer (optional)
  lang/bg.php                  its texts in other languages: English text => translation
  mails/                       its mail templates (optional)
  public/css, public/js, public/images
                               its public files - served as plugins/<id>/... (Plugins::URL("<id>"))
```

### feature.php

```php
<?php
return new Feature(
    id: "myplugin",                 // the folder name
    title: "My plugin",             // shown in Settings > Plugins (translated)
    layer: "store",                 // "core" or "store" - the layer it needs
    version: "1.0",
    description: "What it adds to the site",
    settings: "MyPluginConfigForm", // a form class in forms/, or "" for none
);
```

### Settings

The settings form is an ordinary `InputForm`; Settings > Plugins opens it in a ConfigEditor. The plugin reads its
values with `Plugins::Config("myplugin")`:

```php
$config = Plugins::Config("myplugin");
$key = (string)$config->get("api_key");
```

Secrets that are files (certificates, keys) are not settings: keep them in the site, under
`config/plugins/<id>/` (not in git) - see `unicredit/UniCreditProductFormResponder.php`.

### Registering - templates/init.php

`templates/init.php` runs once per request, after those of the layers. A plugin adds itself to the registry of the part
it extends. A product page button (the store's `ProductButtons`):

```php
<?php
include_once("store/utils/ProductButtons.php");
include_once("myplugin/MyPluginButton.php");

ProductButtons::Register("myplugin", MyPluginButton::class, 120); // position - smaller first
```

The button is a `CreditPaymentButton`: its constructor gets the product (`SellableItem`) and sets `$this->enabled`
when its account is set and the product can be bought this way; `renderButton()` writes its HTML. It adds its CSS:

```php
SparkPage::Instance()?->head()->addCSS(Plugins::URL("myplugin") . "/css/myplugin.css");
```

Put the CSS in the layer it adjusts (`@layer store { ... }`), so a site's own CSS still wins.

Inline scripts run before the page scripts (they load deferred): create objects like `JSONFormDialog` on first use,
inside the function, not at the top of the script.

### The samples

- **tbi** - the small one: a settings form, a service client with a daily cache of the answers
  (`TBIFusionPay` - `CACHE_PATH/tbi/`), a button with a native `<dialog>`.
- **unicredit** - a bigger one: a JSON form responder (the dialog of the application), client certificates, images.

## Notes

- **tbi**: the public Fusion Pay documentation covers GetCalculations (the schemes). The address of the API is a setting
  (default `https://beta.tbibank.support/api/GetCalculations`); ask tbi bank for the production address with the
  reseller code and key. Sending the application to the bank (RegisterApplication) needs the encryption tbi bank gives
  its merchants - it is planned as a payment method of the checkout.
- **unicredit**: the test environment needs no certificate; production needs `cert.pem` and `key.pem` in
  `config/plugins/unicredit/` (or the paths set in its settings). The button shows for prices from 150 to 50000.

# === PAYDUNYA Woocommerce Payment Gateway ===
Contributors: PAYDUNYA
Tags: woocommerce, payment gateway, mobile wallet, payment, mobilemoney, mobile money, orange, senegal, orange money, card payment, card, bank, benin, cote d'ivoire, mtn, wari, free money, wizall money, wizall, visa, master card
Requires at least: 5.8
Requires PHP: 7.4
Tested up to: 6.9
Stable tag: 1.2.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

PAYDUNYA Woocommerce Payment Gateway allows you to accept payment on your Woocommerce store, PAYDUNYA supports Mobile Wallets Method Payment and Bank Cards Payment.



## == Description ==

This is a PAYDUNYA gateway for Woocommerce.


To signup for PAYDUNYA visit our website by clicking [here](https://paydunya.com/signup)

PAYDUNYA Woocommerce Payment Gateway allows you to accept payment on your Woocommerce store, PAYDUNYA Payments supports Mobile Wallets Method Payment.

With this PAYDUNYA Woocommerce Payment Gateway plugin, you will be able to accept the following payment methods in your shop:

- __Mobile Wallet__

= Note =

This plugin is meant to be used by merchants in Senegal.

## = Plugin Features =

-   __Accept payment__ via Mobile Money.
- 	__Seamless integration__ into the WooCommerce checkout page.
- 	__Add BCEAO XOF__ currency symbol. To select it go to go to __WooCommerce > Settings__ from the left hand menu, then click __General__ from the top tab. From __Currency__ select BCEAO XOF, then click on __Save Changes__ for your changes to be effected.
- 	__Send SMS notification__ to customer on successful payment. This feature has to be enabled and configured before it will work, you will need a SMS API.


= Suggestions / Feature Request =

If you have suggestions or a new feature request, feel free to get in touch with us via email paydunya@paydunya.com



# == Installation ==

= Automatic Installation =
- 	Login to your WordPress Admin area
- 	Go to "Plugins > Add New" from the left hand menu
- 	In the search box type "Woocommerce PAYDUNYA Payment Plugin"
-	From the search result you will see "Woocommerce PAYDUNYA Payment Plugin" click on "Install Now" to install the plugin
-	A popup window will ask you to confirm your wish to install the Plugin.

- Click "Proceed" to continue the installation. The resulting installation screen will list the installation as successful or note any problems during the install.
- If successful, click "Activate Plugin" to activate it.
- 	Open the settings page for WooCommerce and click the "Payment Gateways," tab.
- 	Click on the sub tab for "PAYDUNYA".
-	Configure your "PAYDUNYA" settings. See below for details.

## = Manual Installation =
1. 	Download the plugin zip file
2. 	Login to your WordPress Admin. Click on "Plugins > Add New" from the left hand menu.
3.  Click on the "Upload" option, then click "Choose File" to select the zip file from your computer. Once selected, press "OK" and press the "Install Now" button.
4.  Activate the plugin.
5. 	Open the settings page for WooCommerce and click the "Payment Gateways," tab.
6. 	Click on the sub tab for "PAYDUNYA".
7.	Configure your "PAYDUNYA" settings. See below for details.



## = Configure the plugin =
To configure the plugin, go to __WooCommerce > Settings__ from the left hand menu, then click "Payment Gateways" from the top tab. You should see __"PAYDUNYA"__ as an option at the top of the screen. Click on it to configure the payment gateway.

__*You can select the radio button next to the PAYDUNYA from the list of payment gateways available to make it the default gateway.*__

- __Enable/Disable__ - check the box to enable Interswitch Webpay Payment Gateway.
- __Title__ - allows you to determine what your customers will see this payment option as on the checkout page.
- __Description__ - controls the message that appears under the payment fields on the checkout page. Here you can list the types of cards you accept.
- __Master Key__  - enter your Master Key given to you by PAYDUNYA
- __Live Private Key__  - enter your Live API Private Key given to you by PAYDUNYA
- __Live Token__  - enter your Live API Token given to you by PAYDUNYA
- __Test Private Key__  - enter your Test API Private Key given to you by PAYDUNYA
- __Test Token__  - enter your Test API Token  given to you by PAYDUNYA
- __Sandbox__  - Tick this to enable sandbox mode, remember to untick this if you are ready to accepting live payment on your site.
- Click on __Save Changes__ for the changes you made to be effected.





# == Frequently Asked Questions ==

## = What Do I Need To Use The Plugin =

1.	You need to have Woocommerce plugin installed and activated on your WordPress site.
2.	You need to signup on PAYDUNYA to get Master Key, Private Key and Token(https://paydunya.com/signup)



## == Changelog ==

## = 1.2.0 =
-   Security: an order is only marked as paid after the invoice is confirmed with the PAYDUNYA API and matches the order (same invoice token, same order id, same amount).
-   Security: an invoice token can no longer be reused to pay another order.
-   Security: the IPN is refused when the master key is empty, compared with hash_equals and always re-confirmed with the API.
-   Security: TLS certificates are verified again (WordPress HTTP API instead of cURL with peer verification disabled).
-   Security: the "token" query parameter is no longer processed on every page; the customer returns to a dedicated endpoint protected by the order key.
-   Security: API keys are masked in the settings page.
-   Fix: SMS placeholders {NUMBER} and {MESSAGE}, SMS sent to the order billing phone.
-   Fix: block checkout settings and icon, XOF currency accepted, HPOS compatibility, prefixed function names.
-   Change: paid orders follow the WooCommerce default status (processing or completed) instead of being forced to completed.

## = 2.0.0 =
-   Second release

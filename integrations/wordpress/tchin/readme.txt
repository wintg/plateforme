=== Tchin ===
Contributors: wintg
Tags: mobile money, payment, woocommerce, crypto, africa
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
WC requires at least: 7.6
WC tested up to: 11.2
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept Mobile Money (Togo, Benin, Burkina Faso), crypto and Tchin account payments: a payment button for your pages and WooCommerce checkout.

== Description ==

Tchin is one plugin for WordPress and WooCommerce. Your customers pay:

* with **Mobile Money**: Yas and Moov in Togo, MTN, Moov and Celtiis Cash in Benin, Orange Money and Moov in Burkina Faso;
* with **crypto**: USDT (TRC-20), TRX, BNB, SOL and GRAM, from anywhere in the world;
* with their **Tchin account**, in two seconds, with no fees.

The payment always opens in the **Tchin payment sheet**, on top of your site: the customer is never sent elsewhere. A payment only counts once Tchin confirms it (signed webhook, or status read back from Tchin), never on the browser's word alone.

A validated payment is **final**: Tchin does not issue refunds. The sheet tells the customer before they pay.

The plugin interface is in French, the language of its users in West Africa.

= On any WordPress site =

* The **Paiement Tchin** (Tchin payment) block in the editor, or the shortcode `[tchin montant="5000" titre="Membership 2026"]`: a payment button on any page (a membership fee, a ticket, a donation).
* A fixed amount, or a free amount between two limits: `[tchin libre="oui" min="500" max="100000" titre="Donate"]`.
* The amount and the title are signed by your site: nobody can change them in the page.
* Received payments are listed in the **Tchin › Paiements** menu.
* For developers: the `tchin_paiement_recu` action runs once for each received payment.

= With WooCommerce =

* Tchin at the classic checkout and at the block checkout; High-Performance Order Storage (HPOS) compatible.
* Vendor withdrawals with **Dokan** or **WCFM Marketplace**: when you approve a request, the vendor receives a Tchin link and chooses where to receive the money (Mobile Money or crypto).

= Everywhere =

* A test mode, with no real money, using the same keys.
* The fees of your Tchin application (the setting on tchin.tech applies).
* The payment sheet in your colours: buttons, accent, panel, and the Tchin logo in orange, black, your accent colour, or hidden.
* A settings page in the Tchin design, with a live preview of the sheet.
* A check every 5 minutes of pending payments, in case a webhook does not arrive.

= Security =

* The secret key is stored **encrypted** in your database (with the keys from wp-config.php) and is never displayed again.
* Every webhook is verified: HMAC-SHA256 signature with your secret key, sent less than 10 minutes ago.
* The payment is read back from Tchin before it counts: the amount and the mode must match.
* A payment only counts once, even if the webhook and the customer arrive at the same time.
* A vendor withdrawal is only sent once, and only after the marketplace's own checks (balance, minimum).

== External services ==

This plugin connects to **Tchin** (https://tchin.tech), the payment service it adds to your site. Without it, it cannot accept any payment.

* **Tchin API** (https://tchin.tech/api/v1): when a payment is created, your site's server sends the amount, a description (the order number or the button title, and the site name), the return address and the webhook address. Nothing about the customer: they enter their own number or choose their crypto in the Tchin sheet. The server then reads the payment status. For a vendor withdrawal: the amount, the vendor's e-mail address and the request reference. Your API keys are sent with each call. The plugin only calls the API once you have entered your keys.
* **Payment kit** (https://tchin.tech/js/tchin-pay.js): loaded on the page where the customer pays; it opens the Tchin payment sheet.

Terms of use and privacy policy: https://tchin.tech/legal

== Installation ==

1. Plugins › Add New › Upload Plugin, choose `tchin.zip`, then Activate (or search for "Tchin" in Plugins › Add New).
2. **Tchin** menu: paste your public key and your secret key (tchin.tech, API page › your application › Voir les clés), keep the **Test** mode, choose your colours, save, then "Tester la connexion".
3. On a WordPress site: add the "Paiement Tchin" block to a page. With WooCommerce: the store currency must be the **CFA franc (XOF)**, and "Proposer Tchin à la caisse" checked.
4. Make one test payment, then switch the mode to **Réel** (live).

Full guide (in French): https://doc.wintg.group/tchin/woocommerce/

== Frequently Asked Questions ==

= Do I need WooCommerce? =

No. Without WooCommerce, Tchin adds the payment block and shortcode. With WooCommerce, it also adds Tchin to the checkout.

= Where does the money go? =

To your Tchin account: the balance of the country where the customer paid with Mobile Money, or the balance of the crypto used. You withdraw it from your Tchin dashboard.

= Do I need to set up the webhook? =

No. Its address is sent with each payment. It must use HTTPS and be reachable from the Internet. On a local site, the page and the check every 5 minutes still update payments.

= My store is in euros or dollars =

Tchin accepts payments in CFA francs (XOF): at the checkout, Tchin is only offered if the store currency is XOF.

= What about refunds? =

Tchin does not issue refunds: a validated payment is final, and money sent to a wrong number cannot be recovered. The Tchin sheet reminds the customer before they pay, and the vendor before they receive.

= Vendor withdrawals =

With Dokan or WCFM Marketplace, enable "Payer les retraits des vendeurs avec Tchin" in the settings. The vendor chooses Tchin as a withdrawal method, with nothing to fill in. When you approve their request, Tchin sends them a link to their account e-mail, and they also find it in their dashboard. The money leaves your Tchin balance, with Tchin's fees deducted from the amount.

== Screenshots ==

1. The Tchin menu: site status, connection, appearance with a live preview.
2. A Tchin payment button on a page (the "Paiement Tchin" block, free amount).
3. Tchin at the WooCommerce checkout.
4. The Tchin payment sheet in a store's colours.

== Changelog ==

= 1.1.1 =
* Database queries use identifier placeholders (%i); translations load at init; English readme for WordPress.org.

= 1.1.0 =
* One plugin for WordPress and WooCommerce: the "Paiement Tchin" block and the [tchin] shortcode, with their payments in the Tchin menu.
* The Tchin menu: a dedicated page with the Réglages, Paiements and Retraits des vendeurs tabs.
* Replaces "Tchin pour WooCommerce" 1.0: its settings are kept, and it is deactivated automatically.

= 1.0.0 =
* First version: payments in the Tchin sheet, classic and block checkout, sheet appearance, vendor withdrawals (Dokan, WCFM), signed webhook, catch-up check, encrypted secret key.

=== Enterlumix Connect ===
Contributors: enterlumix
Tags: woocommerce, ecommerce, inventory, orders, integration
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect your WooCommerce store to Enterlumix using a read-only REST API key.

== Description ==

Enterlumix Connect connects a WooCommerce store to an Enterlumix merchant workspace.

An Enterlumix account and an active WooCommerce installation are required.

The plugin creates a read-only WooCommerce REST API key after a store administrator explicitly submits a connect code.

Enterlumix can then retrieve products and orders using the WooCommerce REST API.

== External services ==

This plugin relies on Enterlumix, an external ecommerce and business management service operated by Enterlumix.

Service website:
https://enterlumix.com/

Connection endpoint:
https://platform.enterlumix.com/api/channels/woocommerce/pair

When a store administrator submits a connect code and authorizes the connection, the plugin sends the following information to Enterlumix over HTTPS:

* The Enterlumix connect code.
* The WooCommerce store URL.
* A newly generated read-only WooCommerce REST API consumer key.
* The corresponding consumer secret.

This information is sent to identify the merchant workspace, verify the WooCommerce connection and authorize product and order synchronization.

After connecting, Enterlumix uses the REST API credentials to retrieve WooCommerce product and order data. Order data can include customer names, phone numbers, billing addresses, order items, order notes and payment status.

The plugin does not send connection information on activation. The connection request is initiated by the store administrator.

Synchronization is performed by the Enterlumix service according to the merchant's synchronization settings.

Disconnecting the plugin removes its locally tracked REST API key. Merchants should also disconnect the WooCommerce channel in their Enterlumix workspace.

Terms of Service:
https://enterlumix.com/platform/legal/terms

Privacy Policy:
https://enterlumix.com/platform/legal/privacy

== Installation ==

1. Install and activate WooCommerce.
2. Install and activate Enterlumix Connect.
3. Sign in to your Enterlumix merchant workspace.
4. Open Sales Channels and select WooCommerce.
5. Generate a connect code.
6. Open WooCommerce > Enterlumix Connect in WordPress.
7. Enter the code and authorize the connection.

== Frequently Asked Questions ==

= Does the plugin require an Enterlumix account? =

Yes. An Enterlumix merchant workspace is required.

= Does the plugin modify WooCommerce products or orders? =

No. The plugin creates a read-only WooCommerce REST API key.

= Does the plugin require HTTPS? =

Yes. A public HTTPS WooCommerce store is required.

= How do I disconnect my store? =

Open WooCommerce > Enterlumix Connect and select Disconnect. Also disconnect the WooCommerce channel in your Enterlumix workspace.

== Changelog ==

= 1.0.1 =
* Document the external Enterlumix service and transmitted data.
* Add Terms of Service and Privacy Policy links.
* Add explicit connection and data-sharing disclosures.
* Improve REST API key cleanup and reconnection handling.
* Require HTTPS and validate connection responses.

= 1.0.0 =
* Initial release.

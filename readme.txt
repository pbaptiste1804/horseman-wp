=== Horseman ===
Contributors: gatorgeeks
Tags: ecommerce, checkout, subscriptions, paystack, payments
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Product, cart and checkout blocks for your store, powered by Horseman. 0% platform fees, payouts straight to your own processor account.

== Description ==

Horseman is a commerce engine that runs as a service. This plugin connects your WordPress site to your Horseman store and adds three blocks: Product, Cart and Checkout.

* Payments go straight to your own Stripe, PayPal or Paystack account. Horseman never holds your money and takes no percentage of your sales.
* Subscriptions live in your own payment processor account, so your subscribers keep paying you even if you stop using Horseman.
* The plugin is small. It loads its script only on pages that show a Horseman block, and it adds no database queries to other pages.
* Products appear as normal WordPress pages, so your theme, sitemaps and SEO plugin see them.
* Checkout text in English, French, Spanish, German and Haitian Creole.

The same checkout also works on sites built without WordPress. See https://horsemn.com.

== External services ==

This plugin connects to the Horseman service, run by GatorGeeks, to show products and take orders. Nothing is sent until you add your store keys under Horseman in your dashboard.

* Horseman API (https://api.horsemn.com): when a visitor views a page with a Horseman block, their browser requests the product, cart or checkout data using your store's publishable key. When a shopper adds to cart or checks out, the items they chose and the page address are sent. When you press "Test connection", your site sends your store ID and secret key to check them.
* Horseman product sync: Horseman sends product names, short descriptions and web addresses to this site's sync address so product pages stay up to date. These requests are signed and refused unless the signature matches the secret you saved.
* Horseman hosted checkout (https://pay.horsemn.com): shoppers are sent there to pay. They enter payment details on that page or with your payment processor, never on this site.
* Payment processors you connect in Horseman (for example Stripe, PayPal or Paystack) receive the shopper's payment details during checkout under their own terms.

Horseman terms of service: https://horsemn.com/terms
Horseman privacy policy: https://horsemn.com/privacy

== Installation ==

1. Install and activate the plugin.
2. Go to Horseman in your dashboard and add your store ID, publishable key, secret key and sync signing secret from your Horseman dashboard.
3. Press "Test connection".
4. Add the Horseman Product, Cart or Checkout block to any page.

== Frequently Asked Questions ==

= Do I need a Horseman account? =

Yes. The blocks show products and take orders from your Horseman store. A free plan is available.

= Where is my data? =

Orders, customers and products live in your Horseman store. You can download all of it at any time from your Horseman dashboard.

= Can I change how the blocks look? =

Yes. Set the --horseman-accent, --horseman-text, --horseman-line and --horseman-radius custom properties in your theme, or style parts such as horseman-product::part(button).

== Source code ==

All JavaScript and CSS in this plugin ship unminified, with no build step.

== Changelog ==

= 0.1.0 =
* First version: connection settings, Product, Cart and Checkout blocks, signed product sync.

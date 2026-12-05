=== Horseman ===
Contributors: gatorgeeks
Tags: ecommerce, checkout, product, cart, stripe
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 0.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Product, cart, checkout and shop blocks for your store, powered by Horseman. Payments go straight to your own Stripe account.

== Description ==

Horseman is a commerce engine that runs as a service. This plugin connects your WordPress site to your Horseman store and adds four blocks: Product, Cart, Checkout and Shop.

* Payments go straight to your own Stripe account. Horseman never holds your money.
* The plugin is small. It loads its script only on pages that show a Horseman block.
* Products appear as normal WordPress pages, so your theme, sitemaps and SEO plugin see them. Product pages are complete without JavaScript.
* Prices and stock are checked live, and every cart and checkout is priced again on Horseman, so a shopper never pays an out-of-date price.
* Store text in English, French, Spanish, German and Haitian Creole.

The same store also works on sites built without WordPress. See https://horsemn.com.

== External services ==

This plugin connects your site to the Horseman service, run by GatorGeeks, to show products and take orders. Nothing is sent anywhere until you save your store keys under Horseman in your dashboard.

**Horseman API (https://api.horsemn.com)**

* When a visitor opens a page with a Horseman block, their browser asks the Horseman API for the product's price and stock, using your store's publishable key.
* When a shopper adds something to the cart, their browser sends the product, the option they chose and the quantity. A cart number is kept in the browser's local storage so the cart is still there when they come back.
* When a shopper checks out, their browser sends the cart and the address of the page to return to after paying.
* When you press "Test connection" on the settings screen, your site sends your store ID and secret key to the Horseman API to check them, along with the plugin's version.
* When you press "Send to Horseman" under Get help on the settings screen, your site sends your message, the email address you entered, your site's address, its WordPress, PHP, theme and plugin versions, and the last connection test error, so Horseman support can answer. These two buttons are the only requests your server makes on its own.
* As with any web request, the Horseman API also receives the visitor's IP address and browser type.

**Horseman product sync (to your site)**

* When you change a product in Horseman, Horseman sends its name, summary, prices, options and stock to this site's sync address so the product page stays up to date. Each request is signed with your sync signing secret and refused if the signature does not match or was already used.

**Stripe (https://checkout.stripe.com)**

* At checkout the shopper is sent to Stripe's checkout page for your own Stripe account. Stripe collects their payment details, email and billing address. Card details never pass through this site or through Horseman.

Horseman terms of service: https://horsemn.com/terms/
Horseman privacy policy: https://horsemn.com/privacy/
Stripe terms of service: https://stripe.com/legal
Stripe privacy policy: https://stripe.com/privacy

== Installation ==

1. Install and activate the plugin.
2. Go to Horseman in your dashboard and add your store ID, publishable key, secret key and sync signing secret from your Horseman dashboard (https://app.horsemn.com).
3. Press "Test connection".
4. Add the Horseman Product, Cart, Checkout or Shop block to any page, or open a synced product page.
5. Under Settings > Privacy, add the suggested Horseman text to your privacy policy.

== Frequently Asked Questions ==

= Do I need a Horseman account? =

Yes. The blocks show products and take orders from your Horseman store. During the pilot, accounts are by invitation: write to pilot@horsemn.com.

= Which payment processors work? =

Stripe today. Payments go to your own Stripe account, which you connect in Horseman.

= How do I get help? =

Open Horseman in your dashboard and use Get help at the bottom of the page, or write to support@horsemn.com. A person answers, usually within one business day. Live status: https://app.horsemn.com/status

= Where is my data? =

Products and orders live in your Horseman store, and you can see them in your Horseman dashboard. For a copy of your data, or to delete a shopper's data, write to support@horsemn.com.

= Does the plugin store shoppers' personal data in WordPress? =

No. Orders and customer details stay in Horseman and Stripe. The only thing kept on the shopper's device is a cart number in local storage, which is needed for the cart to work.

= Can I change how the blocks look? =

Yes. Set the --horseman-accent, --horseman-text, --horseman-line and --horseman-radius custom properties in your theme, or style parts such as horseman-product::part(box).

== Source code ==

All JavaScript and CSS in this plugin ship unminified, with no build step. Source: https://github.com/pbaptiste1804/horseman-wp

== Changelog ==

= 0.2.2 =
* Get help: send a message to Horseman support from the settings screen. Your site's details and any connection error are attached for you, and a failed Test connection fills in the message.

= 0.2.1 =
* Security: product sync reads only the signed request body and refuses a signed request it has already received.
* Accessibility: options that cannot be bought with the other choices are announced to screen readers, not only crossed out.
* Accessibility: Buy now and Add to cart stay reachable by keyboard before options are chosen, and say what is missing when pressed.
* Accessibility: edges of option pills, the quantity box, Add to cart, shop filters and page links meet 3:1 contrast; the photo strip has a name.
* Privacy: suggested text for the site's privacy policy (Settings > Privacy > Policy Guide).
* The readme and settings screen now name Stripe only, which is what Horseman supports today.

= 0.2.0 =
* Product pages rendered on the server, with a photo stage, option pills, live prices, quantity, Buy now and Add to cart.
* Shop block: a product grid with collection filters.
* Products list in wp-admin shown as cards.
* Sync keeps each product's gallery and per-option photos.

= 0.1.0 =
* First version: connection settings, Product, Cart and Checkout blocks, signed product sync.

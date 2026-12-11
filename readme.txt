=== Horseman ===
Contributors: gatorgeeks
Tags: ecommerce, checkout, multi-currency, paystack, stripe
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sell in over 135 currencies at prices you set, with subscriptions. Paid straight to your own Stripe, Paystack, Flutterwave, PayPal or Square.

== Description ==

Horseman is a commerce engine that runs as a service. This plugin connects your WordPress site to your Horseman store and adds five blocks: Product, Cart, Checkout, Shop and Currency.

* Payments go straight to your own Stripe, Paystack, Flutterwave, PayPal or Square account. Horseman never holds your money and takes 0% of your sales.
* Subscriptions with Stripe, Paystack, Flutterwave, PayPal or Square. Stripe subscriptions live in your own Stripe account. With the others, subscriptions renew on the buyer's saved card, or by an emailed pay link for mobile money and transfers. Prices show how often they charge, such as "$15.00 / month".
* Sell in over 135 currencies through Stripe, plus naira, cedi, shilling, rand and CFA franc through Paystack, at prices you set. Shoppers pick their currency with the Currency block or on the product page.
* Each payment account takes only the currencies it supports, and shoppers see the ways to pay that fit their currency.
* The plugin is small. It loads its script only on pages that show a Horseman block.
* Products appear as normal WordPress pages, so your theme, sitemaps and SEO plugin see them. Product pages are complete without JavaScript.
* Prices and stock are checked live, and every cart and checkout is priced again on Horseman, so a shopper never pays an out-of-date price.
* Store text in English, French, Spanish, German and Haitian Creole.

The same store also works on sites built without WordPress. See https://horsemn.com.

== External services ==

This plugin connects your site to the Horseman service, run by GatorGeeks, to show products and take orders. Nothing is sent anywhere until you save your store keys under Horseman in your dashboard.

**Horseman API (https://api.horsemn.com)**

* When a visitor opens a page with a Horseman block, their browser asks the Horseman API for the product's price and stock, using your store's publishable key.
* When a shopper adds something to the cart or changes a quantity in it, their browser sends the product, the option they chose, the quantity and the currency they picked. A cart number and the chosen currency are kept in the browser's local storage so the cart is still there when they come back.
* When a shopper checks out, their browser sends the cart, the site's language and the address of the page to return to after paying. For a subscription paid through Paystack, Flutterwave, PayPal or Square, Horseman emails the shopper before each renewal, in that language.
* When you press "Test connection" on the settings screen, your site sends your store ID and secret key to the Horseman API to check them, along with the plugin's version.
* When you press "Check my products" or "Import" on the Import from WooCommerce screen, your site sends your WooCommerce products to the Horseman API: names, descriptions, prices, SKUs, stock, categories and photo addresses, with your store ID and secret key. No customer or order data is sent.
* When you press "Send to Horseman" under Get help on the settings screen, your site sends your message, the email address you entered, your site's address, its WordPress, PHP, WooCommerce, theme and plugin versions, the last connection test error and the last import report, so Horseman support can answer. These buttons are the only requests your server makes on its own.
* As with any web request, the Horseman API also receives the visitor's IP address and browser type.

**Support access (to your site, only if you create a code)**

* Off unless an administrator of your site creates a support access code on the Horseman settings screen, or ticks the box in the Get help form. Horseman cannot create a code. While a code is valid (7 days, or until you press Cancel access), a request that carries it can read from this site: its WordPress, PHP, WooCommerce and plugin versions, the names and versions of active plugins, whether your store keys are saved (never the keys), your WooCommerce products as the import reads them, and the last import report. It cannot read customers, orders or passwords, cannot log in and cannot change anything. If you tick the box in the Get help form, the code and this site's address for it are sent to Horseman with your message.

**Horseman product sync (to your site)**

* When you change a product in Horseman, Horseman sends its name, summary, prices, options and stock to this site's sync address so the product page stays up to date. Each request is signed with your sync signing secret and refused if the signature does not match or was already used.

**Product videos: YouTube, Vimeo and Cloudflare Stream**

* Only when you add a video link to a product in Horseman. The product page shows a still picture for the video, loaded from YouTube (https://i.ytimg.com) or Cloudflare Stream (https://videodelivery.net or your own cloudflarestream.com address) when that slide comes into view. The video player itself is loaded from YouTube (https://www.youtube-nocookie.com), Vimeo (https://player.vimeo.com) or Cloudflare Stream only after the shopper taps Play; from then on that service receives the shopper's IP address and browser type and may set cookies. Terms and privacy: YouTube (https://www.youtube.com/t/terms, https://policies.google.com/privacy), Vimeo (https://vimeo.com/terms, https://vimeo.com/privacy), Cloudflare (https://www.cloudflare.com/terms/, https://www.cloudflare.com/privacypolicy/).

**Payment processors: Stripe, Paystack, Flutterwave, PayPal and Square**

* At checkout the shopper is sent to the checkout page of your own Stripe (https://checkout.stripe.com), Paystack (https://checkout.paystack.com), Flutterwave (https://checkout.flutterwave.com), PayPal (https://www.paypal.com) or Square (https://square.link) account. When more than one of your accounts takes the shopper's currency, they first choose on Horseman's pay page (https://api.horsemn.com/pay/), which asks for their email for the receipt. The processor collects their payment details, email and billing address. Card details never pass through this site or through Horseman.

Horseman terms of service: https://horsemn.com/terms/
Horseman privacy policy: https://horsemn.com/privacy/
Stripe terms of service: https://stripe.com/legal
Stripe privacy policy: https://stripe.com/privacy
Paystack terms of service: https://paystack.com/terms
Paystack privacy policy: https://paystack.com/privacy/merchant
Flutterwave terms of service: https://flutterwave.com/us/terms
Flutterwave privacy policy: https://flutterwave.com/us/privacy-policy
PayPal terms of service: https://www.paypal.com/legalhub/home
PayPal privacy policy: https://www.paypal.com/myaccount/privacy/privacyhub
Square terms of service: https://squareup.com/us/en/legal/general/ua
Square privacy policy: https://squareup.com/us/en/legal/general/privacy

== Installation ==

1. Install and activate the plugin.
2. Go to Horseman in your dashboard and add your store ID, publishable key, secret key and sync signing secret from your Horseman dashboard (https://app.horsemn.com).
3. Press "Test connection".
4. To sell in more than one currency, list the currencies under Horseman > Connect, main currency first, and give your products a price in each one in Horseman.
5. Add the Horseman Product, Cart, Checkout, Shop or Currency block to any page, or open a synced product page.
6. Under Settings > Privacy, add the suggested Horseman text to your privacy policy.

== Frequently Asked Questions ==

= Do I need a Horseman account? =

Yes. The blocks show products and take orders from your Horseman store. Create one at https://app.horsemn.com in about two minutes.

= What does Horseman cost? =

The Free plan is $0 with 1 store and 50 orders a month. Paid plans add stores and unlimited orders: see https://horsemn.com/#pricing. Horseman takes 0% of your sales on every plan. Your payment processor charges its own fees, paid to them directly. Pilot stores pay nothing until launch.

= Which payment processors work? =

Stripe, Paystack, Flutterwave, PayPal and Square. Payments go to your own accounts, which you connect in Horseman. Each account takes only the currencies it supports.

= Which currencies can I sell in? =

Any currency one of your payment accounts takes: over 135 through Stripe, plus African currencies through Paystack and Flutterwave. You set the price in each currency yourself, so nothing is converted at checkout.

= How do I get help? =

Open Horseman in your dashboard and use Get help at the bottom of the page, or write to support@horsemn.com. A person answers, usually within one business day. Live status: https://app.horsemn.com/status

= Where is my data? =

Products and orders live in your Horseman store, and you can see them in your Horseman dashboard. For a copy of your data, or to delete a shopper's data, write to support@horsemn.com.

= Does the plugin store shoppers' personal data in WordPress? =

No. Orders and customer details stay in Horseman and your payment processor. The only thing kept on the shopper's device is a cart number in local storage, which is needed for the cart to work.

= Can I change how the blocks look? =

Yes. Set the --horseman-accent, --horseman-text, --horseman-line and --horseman-radius custom properties in your theme, or style parts such as horseman-product::part(box).

== Source code ==

All JavaScript and CSS in this plugin ship unminified, with no build step. Source: https://github.com/pbaptiste1804/horseman-wp

== Changelog ==

= 0.5.0 =
* Shipping: when items in the cart ship, the cart says shipping is added at checkout, or shows the shipping price once the cart knows where it goes. The buyer gives their address on Horseman's pay page and picks a rate. Set up zones and rates on the Shipping page of your Horseman dashboard.
* Import from WooCommerce brings each product's weight (in your WooCommerce weight unit) and whether it ships: virtual and downloadable products do not.

= 0.4.9 =
* Discount codes: the cart has a Discount code box. Codes and automatic discounts you set up in Horseman show in the cart with the amount taken off, and the processor charges the discounted total. Add the no-coupon attribute to the cart element to hide the box.

= 0.4.8 =
* Import from WooCommerce now explains itself: after a check or an import you see, product by product, what needs a look (no price, no photo, a choice spelled two ways, a variation set to "Any") and why anything was left out, with what to do about it. Connection problems are explained in plain words.
* Support access: you can create an access code that lets Horseman support read this site's import details for 7 days. Only an administrator of your site can create it, it is read only, it is not a login, and you can cancel it at any moment.
* The help form attaches the last import report and your WooCommerce version.

= 0.4.7 =
* Import from WooCommerce: published products only, with a box to tick for drafts and private products. Variations whose option value is spelled differently from the product's (such as "Kinky Curly" and "Kinky curly") now come over instead of being left out.

= 0.4.6 =
* Import from WooCommerce: a new screen under Horseman copies your WooCommerce products, variations, prices, stock and photos into your Horseman store. You see what will be imported before anything is saved, WooCommerce is never changed, and running it again updates instead of duplicating.
* Product videos: YouTube, Vimeo and Cloudflare Stream links added in Horseman show as slides in the product gallery. The player loads only when a shopper taps it. The drop-in product element gets a Play video button; add the no-video attribute to hide it.
* Tested with WordPress 7.2.

= 0.4.5 =
* The drop-in product element shows the product's main photo, loaded at the size it is drawn at, in WebP where the browser reads it. Add the no-photo attribute to hide it.

= 0.4.4 =
* Cart: shoppers can change an item's quantity right in the cart. Setting it to 0 removes the item.

= 0.4.3 =
* Square named beside Stripe, Paystack, Flutterwave and PayPal in the readme, settings screen and privacy policy text, with Square's privacy policy link.
* Readme: subscriptions through PayPal and Square, how to sign up, and what Horseman costs.

= 0.4.2 =
* Prices in currencies without cents, such as the CFA franc (XAF, XOF) and the yen, show the right amount: 15,000 XAF, not 150.

= 0.4.1 =
* Checkout sends the site's language, so Horseman's pay page and renewal emails speak French, Spanish, German, Haitian Creole or English to match.

= 0.4.0 =
* Subscriptions: product, shop and cart prices show how often a subscription charges, such as "$15.00 / month" or "$40.00 every 3 months", in the shopper's language.
* Flutterwave named beside Stripe, Paystack and PayPal in the readme, settings screen and privacy policy text.

= 0.3.0 =
* Currencies: list the currencies buyers can choose under Horseman > Connect, main currency first. Product pages show a currency picker, and a new Currency block puts one anywhere, such as your header.
* Prices, carts and checkout follow the shopper's currency. Items without a price in that currency say so. Switching currency moves the cart with it.
* Shop cards show prices in the chosen currency.
* After a bank transfer or mobile money payment that is still on its way, the product page tells the shopper so.
* The readme and settings screen name Paystack and PayPal beside Stripe.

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

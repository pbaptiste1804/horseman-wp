# Horseman for WordPress

The WordPress plugin for [Horseman](https://horsemn.com), the headless commerce engine.

It adds five blocks (Product, Cart, Checkout, Shop, Currency) and a settings screen that connects a WordPress site to a Horseman store. Payments go straight to the merchant's own Stripe, Paystack, Flutterwave, PayPal or Square account, in over 135 currencies, including subscriptions, at prices the merchant sets.

The store itself (products, orders, subscriptions, payments) runs in Horseman's hosted service. This plugin is a thin wrapper: it shows the store's web components on your pages and keeps product pages in sync.

## Install

Copy this folder into `wp-content/plugins/horseman/` and activate it. Then open **Horseman** in wp-admin and paste your store keys from app.horsemn.com.

Requires WordPress 6.5+ and PHP 8.1+.

## What's inside

- `horseman.php`: plugin bootstrap
- `includes/`: connection, settings, blocks, product pages, signed sync endpoint
- `blocks/`: block.json and render files for Product, Cart, Checkout, Shop and Currency
- `assets/js/horseman-embed.js`: the storefront web components (no build step)
- `readme.txt`: the WordPress.org readme, including the External services section

## License

GPL-2.0-or-later. See `LICENSE`.

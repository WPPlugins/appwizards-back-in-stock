=== Appwizards Back in Stock Alerts for WooCommerce ===
Contributors: appwizards
Tags: woocommerce, back in stock, waitlist, out of stock, stock notification
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn "Out of stock" into sales. Customers leave their email on sold-out products and variations and are emailed automatically when stock returns.

== Description ==

Appwizards Back in Stock Alerts, from [Plugin Wizards](https://pluginwizards.com), adds a "Notify me" form to out-of-stock products: a waitlist for every sold-out product and variation. When the product, or the exact variation the customer wanted, is back in stock, everyone waiting gets an email with a link to buy it.

* Signup form on out-of-stock simple products and on out-of-stock variations, shown only when that variation is selected.
* Works on classic themes, block themes and the [bisn_back_in_stock_form] shortcode. On simple products the form also works with JavaScript turned off; the variation form needs JavaScript.
* Emails sent automatically in the background when stock returns, in batches, using WooCommerce's Action Scheduler.
* The email is a regular WooCommerce email: edit its subject, heading and extra text under WooCommerce > Settings > Emails, and it uses your email template and colours.
* One-click unsubscribe link in every email.
* Optional consent checkbox for GDPR.
* Spam protection with a honeypot field and rate limiting.
* Stock Alerts screen with every signup, filters, search, bulk delete and a "Most wanted" list of products.
* No limit on products, signups or emails.

**Pro version**

[The Pro version](https://pluginwizards.com/plugins/back-in-stock-notifications/) adds:

* Optional "12 people are waiting for this" counter above the form on simple products, as social proof.
* An email to the shop owner on every signup.
* Export of all signups to CSV.
* A "Send now" button in the "Most wanted" list, to email everyone still waiting for a product that is back in stock.

Everything listed above the Pro version is free, for as many products and signups as your store has.

WooCommerce is a trademark of WooCommerce, Inc. This plugin is made by Plugin Wizards and is not affiliated with or endorsed by WooCommerce.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/` or install it from the Plugins screen.
2. Activate it. WooCommerce 9.0 or newer must be active.
3. Adjust wording under WooCommerce > Settings > Stock Alerts, and the email under WooCommerce > Settings > Emails > Back in stock.

== Frequently Asked Questions ==

= When are emails sent? =

As soon as a product's stock status changes to "In stock", whether you edit the product, import stock or receive a refund that restocks it. Sending runs in the background, 50 emails per batch.

= Does it work for variations? =

Yes. Customers subscribe to the exact variation, and only that variation coming back in stock triggers their email.

= Is the email sent more than once? =

No. Each signup is emailed once and then marked as emailed.

= What about products on backorder? =

Products that can be backordered are still purchasable, so the form is not shown.

= Do customers need an account? =

No. Guests sign up with an email address. A logged-in customer's email is filled in for them and the signup is linked to their account.

= Can customers see their waitlist in My Account? =

No. Each email has a one-click unsubscribe link, and you can see and remove any signup under WooCommerce > Stock Alerts.

= Does it send SMS, or sync with Mailchimp or Klaviyo? =

No. It sends email through WooCommerce.
Exporting the list to CSV, for a newsletter tool, is part of the Pro version.

= Does it use reCAPTCHA? =

No. Spam is stopped with a hidden honeypot field and a limit of ten signups per IP address every ten minutes, so customers never have to solve a puzzle.

= How long are signups kept? =

Until you delete them. Sent signups stay in the list with the date they were emailed, and you can bulk delete from the Stock Alerts screen.

= What if the product never comes back? =

Nothing is sent: back in stock emails only go out for a product that is in stock.
The people waiting stay listed on the Stock Alerts screen, where you can see and search them.

== External services ==

The signup form, the list of signups and the emails all stay on your own site: emails are sent by your store through WooCommerce, and no customer data is sent to us or to anyone else.

This plugin includes the Freemius SDK. Nothing is sent to Freemius unless you choose "Allow & Continue" on the screen shown after activation. "Skip" keeps the plugin fully working and sends nothing.

If you allow it, Freemius receives, as that screen lists before you choose:

* Your WordPress user's first and last name and email address.
* The site's address and title, its WordPress and PHP versions and its language.
* This plugin's version, and whether it is active or was uninstalled.
* The names, versions and active state of the site's plugins and themes.

We use this to see which versions are in use and to send security notices. Freemius also handles the licence if you buy the Pro version. No signup or customer data goes to Freemius.

Freemius: [terms of service](https://freemius.com/terms/) and [privacy policy](https://freemius.com/privacy/).

== Screenshots ==

1. Signup form on an out-of-stock product.
2. Back in stock email.
3. Stock Alerts screen with the most wanted products.

== Changelog ==

= 1.1.0 =
* First release on WordPress.org.

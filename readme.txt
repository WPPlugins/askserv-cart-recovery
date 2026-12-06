=== ASKSERV Cart Recovery ===
Contributors: askserv
Tags: abandoned cart, woocommerce, cart recovery, whatsapp, coupon
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Win back abandoned WooCommerce carts with reminder emails, a personal coupon, WhatsApp and SMS, and see the money that came back.

== Description ==

ASKSERV Cart Recovery saves the cart as soon as a customer enters an email or phone number at checkout. If the order is not finished, the customer gets up to three reminders, and the second one carries a single-use coupon that is applied automatically from the link.

**What it does**

* Works with the classic checkout and the checkout block, for guests and logged-in customers.
* Three reminder emails: 15 minutes, 6 hours and 24 hours after the customer's last activity. Each one can be switched on or off, and its subject and text edited.
* A personal coupon (percentage or fixed amount) tied to the customer's email, single use, with an expiry you choose.
* The link in every reminder restores the cart with the same products, quantities and options, fills in the email and name, and applies the coupon.
* WhatsApp reminders through your own WhatsApp Business account on Meta, with any of the three messages you pick, sent only to customers who tick the WhatsApp checkbox. The plugin files the message template with Meta for review in one click.
* SMS reminders through your own Twilio account.
* Smart stops: no reminder after the customer orders, while an order is waiting for payment, when the customer already bought the products, after they stop reminders, or when they unsubscribed in MailPoet or Mailster.
* A report with saved carts, reminders, clicks, recovered orders and recovered revenue, plus the full list of carts.
* Right-to-left ready, translation ready, and connected to the WordPress personal data export and erase tools.
* Old carts and unused expired coupons are cleaned up every day.

== External services ==

This plugin connects to outside services only when you switch them on and enter your own account details.

**Meta WhatsApp Cloud API** (graph.facebook.com) sends the WhatsApp reminder. When WhatsApp is on, the plugin sends the customer's phone number, first name, the first product name and a link token for each reminder, and sends the message template when you file it for review. [Meta terms](https://www.facebook.com/legal/terms), [WhatsApp Business terms](https://www.whatsapp.com/legal/business-terms), [Meta privacy policy](https://www.facebook.com/privacy/policy).

**Twilio** (api.twilio.com) sends SMS reminders. When SMS is on, the plugin sends the customer's phone number and the reminder text with its links. [Twilio terms](https://www.twilio.com/en-us/legal/tos), [Twilio privacy notice](https://www.twilio.com/en-us/legal/privacy).

No other data leaves your site.

== Installation ==

1. Install and activate WooCommerce.
2. Upload the plugin and activate it, or install it from Plugins > Add New.
3. Open WooCommerce > Cart Recovery > Settings, review the texts and coupon, and send yourself a test email.
4. Optional: add your WhatsApp or Twilio details and send the WhatsApp template for review.

== Frequently Asked Questions ==

= When is a cart saved? =

When a valid email appears at checkout (typed, or already filled in for logged-in customers), or a phone number together with the WhatsApp/SMS checkbox.

= Will customers get reminders while they are paying? =

No. Any activity at checkout moves the reminder later, and an order waiting for payment holds the reminders for an hour after its last change.

= How do reminders get sent on time on a quiet site? =

The plugin uses WooCommerce's scheduled actions. For best timing, ask your host to run WP-Cron from a server cron job every 5 minutes.

= Does it work with multi-currency stores? =

Yes. Each cart keeps the currency the customer saw, and reminders show the total in that currency. WooCommerce Multilingual (WPML) is supported out of the box; other currency switchers can use the askserv_cr_cart_currency filter.

== Screenshots ==

1. Results: revenue recovered, recovery rate, revenue per day and the message that brought each order back.
2. Messages: the three reminders, edited with a live preview that changes as you type.
3. Carts: every saved cart, and a side panel with everything that happened to it.
4. WhatsApp: step-by-step setup with your Meta account and a preview on the customer's phone.
5. Coupon: a personal, single-use coupon that is applied from the link.
6. Consent and privacy: how customers are told at checkout, with a live checkout preview.
7. Status and tools: health checks and one-click tests.

== Changelog ==

= 1.0.5 =
* A small review link at the bottom of the plugin screens, and a one-time review card on the Results tab after the first recovered order (or after two weeks). Maybe later hides it for two weeks; I already did hides it for good.

= 1.0.4 =
* Reminder links now open a short confirmation page; the cart is restored only after the customer presses Restore my cart.
* A restored cart no longer replaces an email address the visitor already entered.

= 1.0.3 =
* WhatsApp reminders can go out with any of the three messages, not only the first.
* Stopping reminders from a message link now asks for a one-click confirmation.
* Translations now come from translate.wordpress.org.

= 1.0.2 =
* Multi-currency stores: carts are saved in the currency the customer saw, with built-in support for WooCommerce Multilingual (WPML) and a filter for other currency switchers.

= 1.0.1 =
* All ASKSERV plugins now share one ASKSERV menu in the dashboard.
* New developer hooks: send through another mail service, extra email headers, actions before and after each reminder, and the page the reminder link opens.
* Bundled translations now follow a language switch, so a reminder can be sent in the customer's language.

= 1.0.0 =
* First release.

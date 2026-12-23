=== WooCommerce Subscription Date Based Downloads ===
Contributors: feedmymedia
Donate link: https://www.lsdev.biz/product/
Tags: LSX theme, woocommerce, product
Requires at least: 5.3
Tested up to: 5.5
Requires PHP: 7.2
Stable tag: 1.1.3
License: GPLv3

Ideal for selling digital subscriptions that run on a monthly billing cycle. Downloadable files are permanently available for the months when your subscriber's account was active. 

== Description ==
Ideal for selling digital subscriptions that run on a monthly billing cycle. Downloadable files are permanently available for the months when your subscriber's account was active. 

The extension modifies the downloads page and bypasses the subscription status. Instead it checks in which months your subscriber's account was active or suspended, they won't have access to the files added for months that their account was suspended, but they will continue to have access to files added for months when their account was active. 

Subscribers can go back and pay the pending renewal orders at any time to gain access to files they missed. You can set the month that a file is associated with via a calendar and change them whenever you want. Perfect for magazine type subscriptions services, or any subscription site that releases content monthly.

= Support =
We offer premium support for this plugin. Premium support that can be purchased via [lsdev.biz](https://www.lsdev.biz/).

== Installation ==
After you have downloaded the Plugin from Github:

- Log in to your WordPress website (www.yourwebsiteurl.com/wp-admin)
- Navigate to "Plugins", and select "Add New"
- Upload the .zip file you downloaded and click install now
- When the installation is complete, Activate your plugin.

== Frequently Asked Questions ==
= Where can I find plugin documentation and user guides? =
For help setting up and configuring the Team plugin please refer to our [user guide](https://www.lsdev.biz/documentation/)
= Where can I get support or talk to other users =
If you get stuck, you can ask for help in the [LSX Team plugin forum](https://wordpress.org/support/plugin/).
For help with premium add-ons from LightSpeed, use [our contact page](https://www.lsdev.biz/contact-us/)
= Where can I report bugs or contribute to the project? =
Bugs can be reported either in our support forum or preferably on the [LSX Team GitHub repository](https://github.com/lightspeeddevelopment/lsx/issues).
= The LSX Team plugin is awesome! Can I contribute? =
Yes you can! Join in on our [GitHub repository](https://github.com/lightspeeddevelopment/lsx-team) :)

== Screenshots ==

1. The Settings 

== Changelog ==

= 1.1.3 =
* Fix: Dates of variations were not saved with "Save changes" on the Variations tab since 1.1.2.
* Fix: With a subscription without an end date, a file released today was only shown from tomorrow.
* Fix: Two files whose product and file name looked alike could be taken for the same file.

= 1.1.2 =
* Fix: Downloads of products without date filtering were hidden on the Downloads page of the account. They are shown again.
* Fix: A subscription without an end date stopped the Downloads page with an error on PHP 8.3 and later. It now counts as running until today, or until a year after its start when that is later.
* Fix: Dates of one subscription were also used for the next one in the same request, such as a batch of emails.
* Fix: Without a signed-in customer, the subscriptions of other customers were used.
* Fix: Files of variations were compared with the dates of the parent product.
* Fix: A file without an entry in the list of dates is treated as a file without a date.
* Fix: Do not fail when a product of a subscription no longer exists.
* Security: Check the nonce when product dates are saved. WooCommerce already checked it.
* Dev: Remove debug output from the product editor and add tests.

= 1.1.1 =
* Security: Updated composer/installers to 2.4.0 (GHSA-cq4x-wmwc-7frq).
* CI: Modernized the GitHub Actions workflows.

= 1.1.0 =
* Fix: Future-dated files are no longer visible to subscribers before the file's release date.
* Fix: Files assigned to a billing period that predates a subscriber's sign-up date are no longer shown to that subscriber. Access is now granted only when the file's release date falls within the subscriber's active subscription period.

= 1.0.0 =
* Initial Release

== Upgrade Notice ==

Upgrade Notice

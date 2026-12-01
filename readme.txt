=== LSX Tour Operator Search ===
Contributors: feedmymedia
Donate link: https://donate.lsdev.biz/
Tags: tour operator, search, filters, query loop, blocks
Requires at least: 6.5
Tested up to: 5.6
Requires PHP: 8.0
Stable tag: 2.0.0
License: GPLv3 or later 
License URI: https://www.gnu.org/licenses/gpl-3.0.en.html

Welcome to the [Tour Operator Search extension](https://tour-operator.lsdev.biz/extensions/search/).

If you haven't yet had the chance to [install and configure the Tour Operator Plugin](https://tour-operator.lsdev.biz), you should do that before proceeding here! 

Tour Operator Search adds filter blocks to the Query Loop block, so visitors can narrow tours, accommodation and destinations without a page reload. It filters with WP_Query, so no search index (FacetWP or SearchWP) is needed.

Blocks (add them inside a Query Loop):

* Taxonomy Filter - a taxonomy (e.g. Safari Style, Type of Traveller, Time of Year, Budget) as a dropdown, checkboxes (multi-select) or radio buttons (single select), with result counts.
* Field Filter - a registered custom field, such as the Tour Operator Country, with the same displays.
* Results Count - "30 trips found", with your own singular, plural and no-results text.
* Sort - an order-by dropdown (name, duration, price, date).
* Search Pagination - page links that change page without reloading.

The "Tour search with filters" pattern puts them together.

The FacetWP and SearchWP integration is deprecated since 2.0.0. It still loads when either plugin is active, and will be removed in 4.0.0.

== Works with the LSX Theme == 

The [Tour Operator Plugin](https://tour-operator.lsdev.biz/) and [Extensions](https://tour-operator.lsdev.biz/extensions/) are designed to work seamlessly with the LSX theme. 

We are always updating our software to add functionality, and maintain latest security protocols. 

== Gutenberg Compatible Plugin == 

Have you updated to the new WordPress Gutenberg editor? We've got you covered! The Tour Operator Search Plugin has been optimized for the Gutenberg update. 

Check out our [Tour Operator dedicated website](https://tour-operator.lsdev.biz/) to check out all our available extensions and features.

== It's free, and always will be. == 
We’re firm believers in open source - that’s why this extension is free, and that won't change. 

We are constantly maintaining and updating our extension so you have the latest and greatest abilities on your LSX Theme powered site. 

== Tour Operator Search Documentation == 

Anything you need to double check, or simply need a walkthrough for setting up the extension? Visit the [Tour Operator Search documentation](https://tour-operator.lsdev.biz/documentation/extension/search/).

== Tour Operator Search Help & Support == 

We offer premium support for this plugin. Premium support that can be purchased [via our website](https://www.lsdev.biz/services/support/).

If you are experiencing issues with the Tour Operator Search Plugin & have experience with Github, please log any bug issues you are having on the [Tour Operator Search Github Issues](https://github.com/lightspeeddevelopment/to-search/issues/) page.

== Contributing to the Tour Operator Search Plugin == 

If you're a developer who's spotted a bug issue and have a fix, or simply have the functionality you think would extend our core theme, we are always happy to accept your contribution! 

Visit the [Tour Operator Search Plugin on Github](https://github.com/lightspeeddevelopment/to-search/) and submit a Pull Request with your updates.

== Screenshots ==

1. The Settings Panel for Tour Operator Search
2. Tour Operator Search Edit Page
3. Tour Operator Search Widget Frontend

== Changelog ==

= 2.0.0 =
* New: Taxonomy Filter, Field Filter, Results Count, Sort and Search Pagination blocks for the Query Loop, filtering with WP_Query and navigating with the Interactivity API.
* New: "Tour search with filters" block pattern.
* Deprecated: the FacetWP and SearchWP integration, now loaded only when either plugin is active. It will be removed in 4.0.0.
* Changed: requires WordPress 6.5 and PHP 8.0.

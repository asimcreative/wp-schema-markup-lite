=== WP Schema Markup Lite ===
Contributors: asimcreative
Tags: schema, json-ld, structured data, local business, faq
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

JSON-LD schema markup: Organization or LocalBusiness with Pakistani address fields, WebSite search, Article, breadcrumbs, FAQ block and Product.

== Description ==

WP Schema Markup Lite adds valid JSON-LD structured data to every page as one connected graph, so search engines understand who runs the site, what each page is and how it fits into the site. No page builder, no external requests, no upsells.

= Features =

* **Organization or LocalBusiness**: 24 types including Store, Restaurant, ProfessionalService, MedicalClinic and Hotel, with logo, telephone, email and social profiles.
* **Pakistani address fields**: city picker grouped by province, automatic province, five-digit postal code check, country PK by default. Works for any other country too.
* **Local business details**: map coordinates, opening hours written naturally ("Mon-Fri 09:00-18:00", "Sat 10am-4pm", "Daily 24h"), price range, currencies (PKR by default) and payment methods such as JazzCash and Easypaisa.
* **WebSite with SearchAction** for the sitelinks search box.
* **Article / BlogPosting** with headline, ISO 8601 dates, author, image, word count, category and tags.
* **BreadcrumbList** for posts, pages, products, archives and search results.
* **FAQ (Schema) block**: an accessible accordion that also adds FAQPage markup. No build step.
* **WooCommerce Product**: price in the store currency, availability, SKU, brand, images and ratings. Optionally replaces WooCommerce's own Product markup. HPOS compatible.
* **Safe output**: content cannot break out of the script element.
* **Per-post switch** to turn the markup off on a single page.
* **Homepage preview** on the settings screen with links to Google's Rich Results Test.

= For developers =

Filters: `wpsml_settings`, `wpsml_enabled`, `wpsml_context`, `wpsml_breadcrumb_trail`, `wpsml_search_url`, `wpsml_node_{key}`, `wpsml_product_data`, `wpsml_graph`. See the README on GitHub for examples.

= Privacy =

No external requests, no tracking, no cookies.

== Installation ==

1. Upload the `wp-schema-markup-lite` folder to `/wp-content/plugins/`, or install the zip via Plugins > Add New > Upload Plugin.
2. Activate the plugin. Basic markup starts right away using your site title and logo.
3. Go to Settings > Schema Markup, choose your organization type and fill in your details.
4. Add the FAQ (Schema) block wherever you answer common questions.

== Frequently Asked Questions ==

= Is WP Schema Markup Lite free? =

Yes. It is free, open-source software licensed GPL-2.0-or-later.

= Will this give me rich results? =

Valid markup makes a page eligible; Google decides what to show. Since 2023 Google shows FAQ rich results mainly for well-known government and health sites, but FAQPage markup is still valid and other search engines and AI assistants read it.

= Can I use it with Yoast SEO or Rank Math? =

Yes, but use only one schema output. Both print their own schema graph, so turn off their schema or this plugin, or remove one of the graphs with that plugin's filters. Breadcrumbs use their primary category setting when it is there.

= What about the Product markup WooCommerce already prints? =

With "Replace WooCommerce markup" on (the default), WooCommerce's own Product JSON-LD is removed and this plugin's connected Product node is printed instead. Turn it off to keep WooCommerce's.

= What if my city is not in the list? =

Choose "Other" and type it. The province is not filled in automatically then, so pick it from the province list.

= How do I turn the markup off on one page? =

Tick "No JSON-LD on this page" in the "Schema markup" box on the edit screen.

= Does it slow my site down? =

No. One small script element is built from data WordPress already loaded. There are no front-end scripts or external requests, and the only stylesheet is a few lines of CSS for the FAQ block.

= Does it work on multisite? =

Yes. Settings are per site and uninstalling removes them from every site.

== Changelog ==

= 1.0.2 =
* Security: FAQ answers and product details on password-protected posts and products are no longer printed in the JSON-LD before the password is entered.
* Fixed: the sale end date of a product uses the store's time zone.
* Fixed: opening hours written with an en dash or em dash are understood.

= 1.0.1 =
* The bin/validate-jsonld.php developer tool now checks that it runs from the command line before it loads or prints anything.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.2 =
Keeps password-protected FAQ answers and product details out of the JSON-LD.

= 1.0.0 =
Initial release.

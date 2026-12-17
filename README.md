# WP Schema Markup Lite: JSON-LD schema markup plugin for WordPress, local businesses and WooCommerce

WP Schema Markup Lite is a free, open-source WordPress plugin for site owners and local businesses that adds JSON-LD structured data as one connected `@graph`: Organization or LocalBusiness (with Pakistani address fields), WebSite with a sitelinks search box, Article / BlogPosting, BreadcrumbList, an FAQ block and WooCommerce Product. No page builder, no external requests, no upsells. Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

```bash
cd wp-content/plugins && git clone https://github.com/asimcreative/wp-schema-markup-lite.git
```

[![CI](https://github.com/asimcreative/wp-schema-markup-lite/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/wp-schema-markup-lite/actions/workflows/ci.yml) [![License: GPL v2 or later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE) [![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/) [![WordPress 6.6+](https://img.shields.io/badge/WordPress-6.6%2B-21759b.svg)](https://wordpress.org/) [![WooCommerce HPOS compatible](https://img.shields.io/badge/WooCommerce-HPOS%20compatible-7f54b3.svg)](https://woocommerce.com/) [![Coding standard: WPCS](https://img.shields.io/badge/code%20style-WPCS-green.svg)](phpcs.xml.dist)

![The Settings, Schema Markup screen in WordPress showing the homepage JSON-LD preview for a Karachi restaurant, with links to the Rich Results Test and Schema Markup Validator](docs/screenshot.png)

Full SEO suites add schema as one feature among hundreds. If all you want is correct, valid structured data so Google understands your business, your posts and your products, this plugin does that and nothing else. It is built with local businesses in Pakistan in mind (provinces, cities, five-digit postal codes, PKR, JazzCash / Easypaisa), but works for any country.

## Features

- **One connected graph.** Every node has a stable `@id` (`https://example.com/#organization`, `.../post/#article`) and nodes reference each other: the article's `publisher` is your organization, its `mainEntityOfPage` is the WebPage, the WebPage points to its BreadcrumbList.
- **Organization or LocalBusiness.** 24 types: Organization, Corporation, NGO, OnlineStore, Store, Restaurant, CafeOrCoffeeShop, ProfessionalService, MedicalClinic, Dentist, Hotel and more. Name, legal name, logo, telephone, email and social profiles (`sameAs`).
- **Pakistani address fields.** City picker with 36 cities grouped by province, a free text field for any other town, province / territory select (Punjab, Sindh, Khyber Pakhtunkhwa, Balochistan, Islamabad Capital Territory, Gilgit-Baltistan, Azad Jammu and Kashmir) filled in automatically from the city, postal codes validated as five digits, `addressCountry` `PK` by default.
- **Local business details.** Latitude / longitude, opening hours written the way people write them (`Mon-Fri 09:00-18:00`, `Sat 10am-4pm`, `Daily 24h`, split shifts, after-midnight closing), price range, currencies accepted (PKR by default) and payment methods.
- **WebSite with SearchAction** pointing at the WordPress search, filterable for custom search pages.
- **Article / BlogPosting / NewsArticle / TechArticle** on the post types you choose: headline cut to Google's 110 characters, ISO 8601 dates with your time zone, author as a Person, featured image, word count (works for Urdu too), category and tags.
- **BreadcrumbList** for posts (with nested categories and the primary category from Yoast SEO or Rank Math if set), pages (with parents), WooCommerce products (shop page and product category), custom post types, taxonomy, author and search archives.
- **FAQ block** (`wpsml/faq`) registered from `block.json` with no build step. Shows an accessible `<details>` / `<summary>` accordion and adds a FAQPage node with the same questions. Answers keep only the HTML tags Google allows.
- **WooCommerce Product** with `Offer` (simple) or `AggregateOffer` (variable price ranges), price in the store currency (PKR stays PKR), stock status as a schema.org availability URL, SKU, GTIN, brand (WooCommerce Brands or any attribute), images, sale end date and `AggregateRating` from reviews. Optionally removes WooCommerce's own Product markup so there is only one Product per page. Declares HPOS compatibility.
- **Safe output.** `<`, `>` and `&` inside the JSON are written as Unicode escapes, so a title containing `</script>` cannot break the page. One `<script type="application/ld+json">` per page.
- **Per-post off switch** in a "Schema markup" box on the edit screen, for pages where the theme or another plugin already prints schema.
- **Live preview** of your homepage JSON-LD on the settings screen, with quick warnings and links to Google's Rich Results Test and the Schema Markup Validator.
- **Developer friendly.** Filters for the settings, context, each node and the whole graph. The schema builders are plain PHP and covered by more than 100 PHPUnit tests that validate the output.

## Requirements

- WordPress 6.6 or later (tested up to 7.2)
- PHP 7.4 or later (8.x supported)
- WooCommerce is optional. Single sites and multisite (settings are per site).

## Installation

1. Download the latest release zip from the [GitHub repository](https://github.com/asimcreative/wp-schema-markup-lite), or clone it into `wp-content/plugins/wp-schema-markup-lite`.
2. Upload it via **Plugins → Add New → Upload Plugin** and activate **WP Schema Markup Lite**. Organization, WebSite, WebPage, Article and BreadcrumbList markup starts right away, using your site title and logo.
3. Open **Settings → Schema Markup**, choose your organization type and fill in the details. Check the preview at the bottom of the page.
4. Add the **FAQ (Schema)** block to any page or post that has questions and answers.
5. Test a few URLs with the [Rich Results Test](https://search.google.com/test/rich-results).

```bash
cd wp-content/plugins
git clone https://github.com/asimcreative/wp-schema-markup-lite.git
```

If you also run an SEO plugin that prints schema (Yoast SEO, Rank Math, All in One SEO), turn its schema output off, or use only one of the two. Two graphs that describe the same page differently confuse search engines.

## Example output

A blog post on a Karachi restaurant's site (shortened; see [tests/fixtures/restaurant-post.json](tests/fixtures/restaurant-post.json) for the full graph):

```json
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Restaurant",
      "@id": "https://example.com/#organization",
      "name": "Example Biryani House",
      "url": "https://example.com/",
      "telephone": "+92 300 0000000",
      "address": {
        "@type": "PostalAddress",
        "streetAddress": "Shop 4, Tariq Road",
        "addressLocality": "Karachi",
        "addressRegion": "Sindh",
        "postalCode": "75400",
        "addressCountry": "PK"
      },
      "geo": { "@type": "GeoCoordinates", "latitude": 24.8728, "longitude": 67.0598 },
      "openingHoursSpecification": [
        {
          "@type": "OpeningHoursSpecification",
          "dayOfWeek": ["Friday", "Saturday", "Sunday"],
          "opens": "12:00",
          "closes": "01:00"
        }
      ],
      "priceRange": "PKR 500 - 2000",
      "currenciesAccepted": "PKR",
      "paymentAccepted": "Cash, Card, JazzCash, Easypaisa"
    },
    {
      "@type": "WebSite",
      "@id": "https://example.com/#website",
      "url": "https://example.com/",
      "name": "Example Biryani House",
      "publisher": { "@id": "https://example.com/#organization" },
      "potentialAction": [
        {
          "@type": "SearchAction",
          "target": { "@type": "EntryPoint", "urlTemplate": "https://example.com/?s={search_term_string}" },
          "query-input": "required name=search_term_string"
        }
      ]
    },
    {
      "@type": "BlogPosting",
      "@id": "https://example.com/best-biryani-in-karachi/#article",
      "headline": "Where to find the best biryani in Karachi",
      "datePublished": "2026-12-01T10:00:00+05:00",
      "dateModified": "2026-12-10T18:30:00+05:00",
      "author": { "@id": "https://example.com/#/schema/person/1" },
      "publisher": { "@id": "https://example.com/#organization" },
      "mainEntityOfPage": { "@id": "https://example.com/best-biryani-in-karachi/#webpage" },
      "wordCount": 820
    }
  ]
}
```

The WebPage, BreadcrumbList, Person and FAQPage nodes follow in the same graph.

## Settings reference

Settings are stored in the `wpsml_settings` option (array) and edited under **Settings → Schema Markup** (requires `manage_options`).

| Setting | Key | Values | Default |
| --- | --- | --- | --- |
| Type | `org_type` | `Organization`, `Corporation`, `EducationalOrganization`, `NGO`, `OnlineStore`, `LocalBusiness`, `Store`, `Restaurant`, `CafeOrCoffeeShop`, `Bakery`, `ProfessionalService`, `LegalService`, `AccountingService`, `RealEstateAgent`, `TravelAgency`, `MedicalClinic`, `Dentist`, `BeautySalon`, `HealthAndBeautyBusiness`, `AutoRepair`, `HomeAndConstructionBusiness`, `LodgingBusiness`, `Hotel`, `SportsActivityLocation` | `Organization` |
| Name, legal name | `name`, `legal_name` | text | site title, empty |
| Description | `description` | text, max 1000 chars | empty |
| Logo | `logo_id` | image attachment ID; falls back to the custom logo, then the site icon | `0` |
| Telephone, email | `telephone`, `email` | phone characters only; valid email | empty |
| Social profiles | `same_as` | list of http(s) URLs, max 20 | empty |
| Street, city, other city | `street`, `city`, `city_other` | text; `city` is a listed city or `other` | empty |
| Province / region | `region` | `PK-PB`, `PK-SD`, `PK-KP`, `PK-BA`, `PK-IS`, `PK-GB`, `PK-JK` (free text outside Pakistan) | from the city |
| Postal code | `postal_code` | five digits in Pakistan | empty |
| Country | `country` | ISO 3166-1 alpha-2 | `PK` |
| Latitude, longitude | `latitude`, `longitude` | decimal degrees, both or neither | empty |
| Opening hours | `opening_hours` | one rule per line, see above | empty |
| Price range | `price_range` | text | empty |
| Currencies accepted | `currencies_accepted` | ISO 4217 codes | `PKR` |
| Payment methods | `payment_accepted` | text | empty |
| WebSite, search box | `website`, `search_action` | bool | `true` |
| Article | `article` | bool | `true` |
| Article type | `article_type` | `BlogPosting`, `Article`, `NewsArticle`, `TechArticle` | `BlogPosting` |
| Article post types | `article_post_types` | post type slugs | `['post']` |
| Breadcrumbs, home label | `breadcrumbs`, `breadcrumb_home` | bool, text | `true`, "Home" |
| FAQ | `faq` | bool | `true` |
| Product, replace WooCommerce markup | `product`, `product_replace_wc` | bool | `true` |
| Brand taxonomy or attribute | `product_brand` | e.g. `pa_brand` | WooCommerce Brands |

Local business properties (`geo`, opening hours, price range, currencies, payment methods) are only added for LocalBusiness types. The address is added for every type.

## Hooks

| Hook | Type | Arguments | Use it to |
| --- | --- | --- | --- |
| `wpsml_settings` | filter | `array $settings` | Set the business details from code. The result is sanitized again. |
| `wpsml_enabled` | filter | `bool $enabled, array $settings` | Turn the output off for some requests. |
| `wpsml_context` | filter | `array $context, array $settings` | Change page data, the breadcrumb trail, article, FAQ pairs or product before nodes are built. |
| `wpsml_breadcrumb_trail` | filter | `array $trail, array $context` | Change the crumbs (`name`, `url`). |
| `wpsml_search_url` | filter | `string $template` | Point the SearchAction at a custom search page. Must contain `{search_term_string}`. |
| `wpsml_node_{$key}` | filter | `array $node, array $context` | Change or remove one node: `organization`, `website`, `webpage`, `breadcrumb`, `article`, `person`, `faq`, `product`. Return `false` to remove it; references to it are removed too. |
| `wpsml_product_data` | filter | `array $data, WC_Product $product` | Change product data (brand, GTIN, condition) before the Product node is built. |
| `wpsml_graph` | filter | `array $document, array $context` | Change the complete document right before it is printed. |

```php
// Add an alternate name and a founding date to the organization.
add_filter( 'wpsml_node_organization', function ( $node ) {
	$node['alternateName'] = 'EBH';
	$node['foundingDate']  = '2015';
	return $node;
} );

// No breadcrumbs on landing pages.
add_filter( 'wpsml_node_breadcrumb', function ( $node ) {
	return is_page_template( 'landing.php' ) ? false : $node;
} );

// Products sold second hand.
add_filter( 'wpsml_product_data', function ( $data ) {
	$data['condition'] = 'UsedCondition';
	return $data;
} );
```

## Validating the output

The plugin's tests decode every graph they build and check it against the required properties from Google's structured data documentation (Article needs a headline, `datePublished` and an author; Product needs offers, a review or a rating; BreadcrumbList positions run 1..n; FAQ questions need an accepted answer; a LocalBusiness needs an address; every reference must point to a node in the graph).

The same checks are available from the command line for any saved page or JSON file:

```bash
php bin/validate-jsonld.php tests/fixtures/restaurant-post.html
# OK    #1 (Restaurant, WebSite, WebPage, BreadcrumbList, BlogPosting, Person, FAQPage)

curl -s https://example.com/ | php bin/validate-jsonld.php -
```

## FAQ

### Is WP Schema Markup Lite free?

Yes. It is free, open-source software licensed GPL-2.0-or-later.

### Will this give me rich results?

Valid markup makes a page eligible; Google decides what to show. Since 2023 Google shows FAQ rich results mainly for well-known government and health sites, but FAQPage markup is still valid and other search engines and AI assistants read it.

### Can I use it with Yoast SEO or Rank Math?

Yes, but use only one schema output. Both print their own schema graph, so turn off their schema or this plugin, or remove one of the graphs with that plugin's filters. Breadcrumbs use their primary category setting when it is there.

### What about the Product markup WooCommerce already prints?

With "Replace WooCommerce markup" on (the default), WooCommerce's own Product JSON-LD is removed and this plugin's connected Product node is printed instead. Turn it off to keep WooCommerce's.

### What if my city is not in the list?

Choose "Other" and type it. The province is not filled in automatically then, so pick it from the province list.

### How do I turn the markup off on one page?

Tick "No JSON-LD on this page" in the "Schema markup" box on the edit screen.

### Does it slow my site down?

No. One small script element is built from data WordPress already loaded. There are no front-end scripts or external requests, and the only stylesheet is a few lines of CSS for the FAQ block.

### Does it work on multisite?

Yes. Settings are per site and uninstalling removes them from every site.

## Development

```bash
composer install
composer test       # PHPUnit: builders, validator, FAQ block rendering, CLI and uninstall
composer phpcs      # WordPress coding standards
composer validate-jsonld -- tests/fixtures/restaurant-post.html
```

`src/Schema/*` and `src/Settings.php` do not call WordPress functions and are tested with plain PHPUnit. `Context` reads WordPress (conditionals, posts, terms) and turns it into plain arrays; `Output` passes them to `Schema\Graph` and prints the result. The FAQ block editor script uses the global `wp.*` packages, so there is no build step.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

---

Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

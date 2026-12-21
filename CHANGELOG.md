# Changelog

All notable changes to this project are documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project follows [Semantic Versioning](https://semver.org/).

## 1.0.2 - 2026-12-21

### Security

- Password-protected posts and products: the questions and answers of FAQ blocks, and a product's description, price and images, were printed in the JSON-LD before the visitor entered the password. They are now left out until the password is entered; the page title and breadcrumbs stay, as WordPress shows those anyway.

### Fixed

- WooCommerce products: `priceValidUntil` was the sale end date in UTC, which is a day late for stores west of Greenwich (a sale that ends on 31 January in New York was marked valid until 1 February) and a day early for sales that end at midnight in Pakistan. It now uses the store's time zone.
- Opening hours written with an en dash, em dash or minus sign between days (`Mon–Fri 09:00–17:00`, `Monday – Friday 9 am – 5 pm`) were not understood and were removed when the settings were saved; only the hours accepted an en dash. Those dashes are now read as `-` in both days and hours.

## 1.0.1 - 2026-12-16

### Security

- `bin/validate-jsonld.php` checked for the command line only after loading the validator. The check is now the first statement, so a web request to the file (for example on a site that cloned the repository into `wp-content/plugins`) stops before anything is loaded or printed. Release zips never contained `bin/`.

### Added

- Tests that the CLI check is the first statement and that the script prints nothing under `php-cgi`.

## 1.0.0 - 2026-12-16

### Added

- One JSON-LD `@graph` per page with stable `@id` references between nodes.
- Organization and 19 LocalBusiness types with logo, telephone, email and `sameAs` profiles.
- PostalAddress with Pakistani provinces and territories, 36 cities, automatic province, five-digit postal code validation and `PK` as the default country.
- Geo coordinates, opening hours parsed from plain lines, price range, currencies accepted (PKR by default) and payment methods for local businesses.
- WebSite with a SearchAction, and WebPage / CollectionPage / SearchResultsPage / ProfilePage / ItemPage nodes.
- Article, BlogPosting, NewsArticle and TechArticle with author Person, ISO 8601 dates, image, word count, section and keywords.
- BreadcrumbList for posts, pages, products, custom post types, archives and search, honouring primary categories set in Yoast SEO or Rank Math.
- FAQ (Schema) block from `block.json` with no build step, rendered as `<details>` / `<summary>`, feeding a FAQPage node.
- WooCommerce Product with Offer or AggregateOffer, store currency, availability, SKU, GTIN, brand, images, sale end date and AggregateRating; optional removal of WooCommerce's own Product markup; HPOS compatibility declared.
- Script-safe JSON encoding (`<`, `>` and `&` escaped).
- Per-post switch to turn the markup off.
- Settings screen with city and province pickers, validation notices and a homepage JSON-LD preview.
- Filters: `wpsml_settings`, `wpsml_enabled`, `wpsml_context`, `wpsml_breadcrumb_trail`, `wpsml_search_url`, `wpsml_node_{key}`, `wpsml_product_data`, `wpsml_graph`.
- `bin/validate-jsonld.php` to check JSON-LD in saved pages or JSON files.
- Uninstall cleanup for single sites and multisite.
- PHPUnit tests that validate every node type against rich results requirements.

[1.0.2]: https://github.com/asimcreative/wp-schema-markup-lite/releases/tag/v1.0.2
[1.0.1]: https://github.com/asimcreative/wp-schema-markup-lite/releases/tag/v1.0.1
[1.0.0]: https://github.com/asimcreative/wp-schema-markup-lite/releases/tag/v1.0.0

=== Kafash Editorial Enhancer ===
Contributors: mkafash61
Donate link: https://marketingplus.ir/
Tags: gutenberg, toc, faq, schema, woocommerce
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight WordPress editorial toolkit with TOC, FAQ, responsive tables, related articles, quote styles, and WooCommerce product boxes.

== Description ==

Kafash Editorial Enhancer is a lightweight editorial toolkit for WordPress and WooCommerce. Configure display options per post or page in the Kafash Editorial Enhancer panel.

Features:
* Per-article enhancements (via metabox):
  * H2 color
  * Quote / Pullquote styling (Gutenberg)
  * Table styling + responsive wrapper
  * FAQ (display) + optional JSON-LD schema output
  * TOC (table of contents) with automatic anchors
* Product box shortcode:
  * [kafee_product id="123"] or [kafee_product sku="ABC-123"]
  * CSS scoped to .ae-product-box
  * Inline SVG icons (no external icon fonts)
* Related posts (manual + optional auto mode):
  * Select posts/pages manually, drag & reorder
  * Insert automatically by position OR place [kafee_related] manually

Notes:
* Product boxes require WooCommerce. Native prices follow the store’s existing pricing and tax-display settings.
* TOC and HTML table processing use the PHP DOM extension. Other features remain available when DOM is absent.
* FAQ presentation and optional FAQPage JSON-LD are independent. Google Search no longer displays FAQ rich results.

Plugin homepage: https://marketingplus.ir/

Use Kafash Enhancer in the WordPress admin to manage module availability, new-article defaults, shortcodes and diagnostics. Existing articles retain their saved settings.

== Installation ==

1. Upload the plugin folder to /wp-content/plugins/ or install via the Plugins screen.
2. Activate the plugin.
3. Open **Kafash Enhancer** from the admin menu to review modules and set optional defaults.
4. Open an article and use **Kafash Editorial Enhancer** in the editor. In the block editor, the document sidebar also offers **Open Kafash Editorial Enhancer** when the shortcut is available.

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =
Only the product box shortcode needs WooCommerce. Other features work without it.

= Can I place TOC / Related posts manually? =
Yes. Use `[kafee_toc]`, `[kafee_related]`, or `[kafee_faq]` for manual placement.

= Can another plugin manage FAQ schema? =
Yes. When a supported SEO provider exposes FAQPage in the page head, the plugin skips its own schema. For other integrations, disable this plugin’s FAQ schema option for the article. Developers can also use the `kafash_ee_output_faq_schema` filter.

== Screenshots ==

1. Kafash workspace and module overview in Persian (RTL).
2. Site-wide module availability and controls.
3. Editorial enhancement panel in the block editor (RTL).
4. Default FAQ appearance, color controls and schema setting.
5. Default related-post layout and display settings.
6. Default WooCommerce product box styling options.
7. Independent admin and frontend typography settings with live previews.
8. Centralized defaults for new articles.

== Changelog ==

= 1.4.0 =
* Added the Kafash editorial workspace, site-wide modules, new-article defaults, shortcode library, and diagnostics.
* Redesigned Article Enhancements with keyboard-accessible tabs and improved FAQ, related-post and product workflows.
* Updated Persian translations and added localized status and preview controls.
* Added independent admin and frontend typography preferences, including locally bundled Vazirmatn (SIL OFL 1.1).
* Refined admin buttons, responsive settings and labeled local color controls.


= 1.3.0 =
* Restore editor color pickers, FAQ controls, live article/product search, and product shortcode generation.
* Read legacy metadata without writing to the database. Keep explicit empty settings on save.
* Prevent duplicate automatic FAQ/TOC/related output and preserve merged table layouts on narrow screens.
* Restrict product and article lookup to public content and resolve WooCommerce variation SKUs.
* Add Persian translations and load product/related styles when the corresponding component renders.


= 1.2.29 =
* Plugin Check: avoid direct access to superglobals when resolving the current post ID in admin (addresses nonce verification warnings).

= 1.2.26 =
* Fix: adjust the editor toggle banner to avoid overlapping WordPress Screen Options/Help panels (non-sticky, layout-friendly).

= 1.2.25 =
* Fix: ensure the per-article "Enable enhancements" toggle is always visible in Gutenberg (sticky top bar) and saves reliably via REST.
* Fix: ship missing admin asset files referenced by the plugin (admin.js/admin.css).

= 1.2.24 =
* Admin UX: move the per-post "Enable enhancements" toggle to the top of the editor screen (with meta box fallback).
* Plugin headers: update Plugin URI to a public, working URL.

= 1.2.23 =
* Prefix hardening: migrate legacy ae_* meta keys and shortcodes to uniquely prefixed kafee_* identifiers for WordPress.org compliance.

= 1.2.22 =
* Readme: document availability of a Pro version.

= 1.2.21 =
* Admin product picker: use WooCommerce data-store search helpers (avoid slow-query flags for meta_key/meta_value in plugin checks).

= 1.2.20 =
* WordPress.org submission prep: i18n folder, readme cleanup, and plugin-check compatibility.

== Upgrade Notice ==

= 1.4.0 =
Adds the Kafash workspace and refreshed article controls. Existing article settings and shortcodes are preserved. Review module availability in Kafash Enhancer after upgrading.

= 1.3.0 =
Restores editor controls and preserves saved settings and legacy shortcode support. Back up the site before updating.


= 1.2.29 =
Fixes Plugin Check warnings related to superglobal access in the admin.

= 1.2.26 =
Improves the editor toggle banner layout so it does not overlap WordPress admin panels.

= 1.2.24 =
Moves the per-post activation toggle to the top of the editor screen.

= 1.2.23 =
Prefix hardening update.

= 1.2.22 =
Readme update.

= 1.2.21 =
Improves admin product search implementation for better compatibility with WordPress.org plugin checks.

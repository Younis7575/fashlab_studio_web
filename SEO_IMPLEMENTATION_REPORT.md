# Fashlab Studio — SEO Implementation Report

Date: 4 December 2026. Companion to `SEO_AUDIT_REPORT.md`.

Labels: **Implemented** (in code) · **Tested** (checked on the local test server) · **Deployed** (live) · **Recommended** · **Waiting for external access/authorization**.

## 1. Problems fixed

| Problem | What changed | Implemented | Tested | Deployed |
|---|---|---|---|---|
| Size chart / fabric / care / "unworn" text on gift products | `product.php` works out the department from the product's category (`tc_category_department`) and hides apparel-only blocks for gifts and accessories | ✔ | ✔ gift page: 0 size-guide/fabric blocks; lawn suit: both still shown | ✖ |
| Fabric & Size filters on gift categories | `category.php` shows those filter groups only for clothing categories | ✔ | ✔ | ✖ |
| 404 pagination links | `category.php` passes the slug into `pagination_links()` | ✔ | ✔ `category.php?slug=flower-bouquets&page=2` → 200 | ✖ |
| 404 footer links (`stitched`, `unstitched`) | `includes/enterprise.php` skips footer menu links that fail `tc_nav_link_live()` | ✔ | ✔ 0 links to them in the re-crawl | ✖ |
| Duplicate product meta descriptions | Description begins with the product name and price | ✔ | ✔ 0 duplicate descriptions across 236 local URLs | ✖ |
| Long titles | Product title shortening and a header rule that drops the brand suffix over 65 characters | ✔ | ✔ 165 → 12 titles over 65 | ✖ |
| `/index.php` duplicate | Homepage canonical `/`; schema URLs use `/` | ✔ | ✔ | ✖ |
| Collections and journal missing from sitemap | `sitemap.php` adds collections with products and published journal articles | ✔ | ✔ valid XML, 197 URLs locally | ✖ |
| Indexable private pages | `noindex` on `wishlist.php`, `my-orders.php`, and `journal.php` while empty | ✔ | ✔ | ✖ |
| Thin homepage | `tc_render_home_about()`: brand intro, live category links, why-shop points | ✔ | ✔ screenshot checked | ✖ |
| No FAQs | `tc_store_faqs()` + `tc_render_faqs()` on homepage and every category, with FAQPage JSON-LD | ✔ | ✔ 36 FAQPage blocks found | ✖ |
| Offer without shipping/returns | `shippingDetails` + `hasMerchantReturnPolicy` + `category` (+ `material` for clothing) | ✔ | ✔ on all 149 products | ✖ |
| No Merchant Center feed | `merchant-feed.php`, served at `/merchant-feed.xml` | ✔ | ✔ valid XML, 149 items | ✖ |
| Journal empty / dead links in articles | Seed links remapped; new `scripts/seed-journal-gifts.php` (4 gift guides + "Gift Guides" category) | ✔ | ✔ 11 articles render, Article schema present | ✖ (needs seed run on live DB) |
| Journal titles repeated the brand | `journal-article.php` adds the brand only once | ✔ | ✔ | ✖ |
| Favicon / globe in Google | `favicon.ico` + 48/96/192 px icons | ✔ | ✔ | ✔ (earlier today) |
| Checkout `$tax` warning | Null-safe display check only | ✔ | ✔ checkout renders, total correct | ✖ |

## 2. Files modified

- `product.php` — department-aware template, meta title/description, Offer shipping/returns, `category`/`material`
- `category.php` — pagination slug, gift filters hidden, FAQ block
- `index.php` — canonical `/`, shorter title, brand block and FAQ
- `includes/storefront-header.php` — title-length rule (favicon tags earlier today)
- `includes/enterprise.php` — footer dead-link filter
- `includes/bootstrap.php` — loads `seo-content.php`
- `sitemap.php` — collections and journal
- `journal.php` — noindex when empty; gift-focused title and description
- `journal-article.php` — title de-duplication; fixed "New Arrivals" link
- `wishlist.php`, `my-orders.php` — noindex
- `checkout.php` — `$tax` guard
- `collection.php`, `.htaccess` — schema root URL; `/merchant-feed.xml` route
- `scripts/seed-journal.php` — links remapped to real categories
- `css/fashlab.css` — styles for the brand block and FAQ
- `.github/workflows/deploy.yml` — report `.md` files are not uploaded to the live site

## 3. New files

- `includes/seo-content.php` — FAQ and homepage content helpers (facts from settings only)
- `merchant-feed.php` — Google Merchant Center feed
- `scripts/seed-journal-gifts.php` — 4 gift-guide articles
- The 8 SEO documents in the project root

## 4. Tests performed (local test server, copy of live catalogue, no customer data)

- Full crawl of the sitemap plus internal links: 236 URLs, 235 × 200. The one 404 (a journal "New Arrivals" button) was then fixed and re-checked.
- 0 duplicate titles, 0 duplicate descriptions, exactly one H1 on every page.
- Sitemap and merchant feed parsed as valid XML.
- Gift product vs clothing product output compared, as described above.
- Add to cart → checkout: item, delivery fee and total correct; COD and JazzCash options present. **No order was placed.**
- Key pages return 200: cart, checkout, search, contact, about, track order, collections, journal.
- Project test suite `node --test tests/*.test.js`: **6/6 pass**.
- **Not run:** Google Rich Results Test, PageSpeed Insights, mobile device testing. These need the changes to be live.

## 5. Remaining issues / recommended

- Add `width`/`height` to product card images (CLS clean-up).
- LiteSpeed page cache for anonymous visitors to reduce the 0.8–1.4 s TTFB (needs testing with cart sessions).
- Product descriptions for some older items are generic. Have them rewritten with real details by someone who knows the products.
- Google Business Profile, reviews and backlinks (see the other documents).

## 6. Waiting for authorization / external access

1. **Deploy** — the code is committed locally, not pushed (the brief says no production deploy without authorization).
2. **Run on the live DB after deploy:** `php scripts/seed-journal.php` and `php scripts/seed-journal-gifts.php` (they only add rows).
3. **Search Console:** resubmit the sitemap and run the Rich Results Test (see `GOOGLE_SEARCH_CONSOLE_SETUP.md`).
4. **Merchant Center:** create an account and add the feed `https://fashlabstudio.com/merchant-feed.xml`. This needs the owner to accept Google's terms.
5. **Google Analytics 4:** no GA4 tag exists. It needs a Measurement ID from the owner.

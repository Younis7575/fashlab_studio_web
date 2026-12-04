# Fashlab Studio — SEO Audit Report

**Site:** https://fashlabstudio.com · **Audit date:** 4 December 2026
**Method:** a script crawled all 180 URLs in the live sitemap plus 31 internal links found on those pages (211 URLs). For each page it recorded the status code, title, meta description, canonical, robots, H1s, images, JSON-LD types and word count. Templates and data were then checked in the code and the live database. Every issue below was verified on the live site. None is assumed.

Status key: **Fixed** = changed in code and tested locally · **Fixed (data)** = needs the seed script on the live DB · **Recommended** = needs owner action or external access.

## Summary

| Area | Result before fixes |
|---|---|
| HTTP status | 206 × 200, 5 × 404 (all internal links) |
| H1 | exactly one H1 on every page ✔ |
| Canonical | present and self-referencing on every sitemap page ✔ |
| Meta description | present on every page ✔, but many duplicates |
| HTTPS / www | www → non-www 301 ✔, HTTPS ✔ |
| robots.txt | valid, sitemap listed, admin/cart/checkout blocked ✔ |
| Compression / caching | Brotli on HTML ✔, CSS cached 7 days ✔ |
| Schema | Product/Offer/ProductGroup/BreadcrumbList/CollectionPage/OnlineStore ✔ |

## Issues found

| # | Issue | Affected URL(s) | Severity | Solution | Status |
|---|---|---|---|---|---|
| 1 | **Clothing content on gift products.** Every product, including bouquets, cakes and gift boxes, had a "Women Apparel" size chart, a "Fabric & Care" tab with washing instructions, "unworn items" return wording and review hints about "fabric and fit". | all 149 `product.php` pages (≈100 non-clothing) | High | The template now works out the product's department (women / gifts / accessories) from its real category. Gifts and accessories get no size chart, fabric tab, care line or fabric wording. | Fixed |
| 2 | **Fabric & Size filters on gift categories** (e.g. Flower Bouquets showed Fabric and Size). | 18 gift/accessory `category.php` pages | Medium | These filters only show on clothing categories now. | Fixed |
| 3 | **Broken pagination links.** Category pagination dropped the `slug` parameter, so `category.php?page=2` → 404. | `category.php?page=1/2/3` (linked from every multi-page category) | High | The category slug is now included in the pagination links. | Fixed |
| 4 | **Footer links to deleted categories** `stitched` and `unstitched` → 404 (they come from the admin footer menu). | footer of every page | Medium | Footer menu links are checked with the existing live-link check. Dead links are hidden; the admin menu itself is untouched. | Fixed |
| 5 | **Duplicate meta descriptions.** The product template produced the same text for similar products (e.g. 10 caps shared one, 8 lawn suits shared one). | 7 groups, 30+ product pages | High | The description now starts with the product's own name and price, then its real short description. Result: 0 duplicates in the re-crawl. | Fixed |
| 6 | **Titles too long.** 165 of 206 titles were over 65 characters ("— Category in Pakistan \| Fashlab Studio"). | most product/category pages | Medium | Product titles shorten step by step, and the brand suffix is dropped when the title is already specific. Over-65 titles fell from 165 to 12. | Fixed |
| 7 | **Homepage duplicate.** `/` and `/index.php` both indexable with self canonicals. Schema used `/index.php` as the site URL. | `/`, `/index.php` | Medium | Homepage canonical is now `https://fashlabstudio.com/`, and all schema `url`s point to the root. | Fixed |
| 8 | **Collections missing from the sitemap** (7 live collection pages, reachable only through links). | `collection.php?slug=*` | Medium | Sitemap now lists every collection with at least one live product. | Fixed |
| 9 | **Private pages indexable.** `wishlist.php` and `my-orders.php` had no noindex. | 2 URLs | Low | `noindex, follow` added. | Fixed |
| 10 | **Journal (blog) empty.** `journal.php` was live with 0 articles (thin page). 7 fashion articles existed only in a seed script, and their links pointed at categories that no longer exist. | `/journal.php` | High (content gap) | Seed links remapped to real categories. 4 new gift-guide articles written. Journal is noindexed while empty and added to the sitemap once it has posts. | Fixed (data) |
| 11 | **Homepage had no explanatory content**: no brand introduction, "why shop with us" or FAQs. | `/` | Medium | Added a brand block that links to every live category, plus an FAQ built from real store settings. | Fixed |
| 12 | **No FAQs on category pages.** | 24 categories | Medium | Department-specific FAQ (COD, delivery fee, delivery time, exchange, personalisation) from real settings, with matching FAQPage JSON-LD. | Fixed |
| 13 | **Offer schema had no shipping or return info**, which Google recommends for merchant listings. | 149 products | Medium | Added `shippingDetails` (PKR fee, free threshold, 3–5 day transit, PK) and `hasMerchantReturnPolicy` (7 days) from settings. Added `category` and `material` (clothing only). | Fixed |
| 14 | **No Google Merchant Center feed.** | — | Medium | New `/merchant-feed.xml`, generated live from the database. | Fixed |
| 15 | **Favicon** — `/favicon.ico` 404, no ≥48 px icon (Google showed a globe). | site-wide | Medium | Root `favicon.ico` + 48/96/192 px icons. | Fixed (deployed earlier today) |
| 16 | **Checkout PHP warning** `Undefined variable $tax` (pre-existing, visible only in development). | `/checkout.php` | Low | Guarded the display line; order calculation untouched. | Fixed |
| 17 | Images: 1,237 `<img>` with `alt=""`. | product cards | — | Checked: these are the **decorative hover duplicates** of a card's main image, which has real alt text. Empty alt is correct here. | No change needed |
| 18 | Images without width/height (3,220). | site-wide | Low | Cards use CSS aspect-ratio boxes, so there is no layout shift from these. Adding explicit dimensions is a later clean-up. | Recommended |
| 19 | Server response time (TTFB) 0.8–1.4 s (see measurements). | all PHP pages | Medium | HTML is `no-store`; LiteSpeed page cache could cut TTFB. It needs care with cart/session pages. | Recommended |
| 20 | Price shown as "₹" in some Google results. | product snippets | Info | Site sends `priceCurrency: PKR` correctly. Google formats currency by the searcher's locale. | No site change possible |
| 21 | `/*?page=` is disallowed in robots.txt. | paginated listings | Low | Products on deeper pages are still discovered through the sitemap, so this is acceptable. | No change |
| 22 | No Google Business Profile; few reviews and backlinks. | off-site | High (local) | See BACKLINK_STRATEGY.md and the roadmap. | Recommended |

## Live performance baseline (before these changes)

Measured with `curl` from this Mac, average of 3 requests, Brotli enabled:

| Page | TTFB | Total | Size (compressed) |
|---|---|---|---|
| `/` | 0.96 s | 1.44 s | 51 KB |
| `/shop.php` | 0.81 s | 1.06 s | 14 KB |
| `/category.php?slug=flower-bouquets` | 0.93 s | 1.06 s | 11 KB |
| `/product.php?slug=desi-chips-savoury-bouquet` | 1.40 s | 1.97 s | 14 KB |

Core Web Vitals (LCP/INP/CLS) were **not** measured. They need PageSpeed Insights or Search Console field data, which this audit did not run.

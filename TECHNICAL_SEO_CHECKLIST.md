# Technical SEO Checklist — fashlabstudio.com

✔ = verified · 🛠 = fixed in this round (deploy pending unless noted) · ☐ = open

## Crawl & index
- ✔ HTTPS everywhere; `www` → non-www 301 (`.htaccess`)
- ✔ robots.txt: blocks admin, api, config, includes, scripts, cart, checkout, my-orders, `?sort=`, `?page=`; allows everything else; lists the sitemap; blocks GPTBot (owner's choice, so it can be reviewed)
- 🛠 XML sitemap at `/sitemap.xml` (dynamic, from DB): home, info pages, all active categories, collections with products, active products (with image entries), published journal articles. Excludes admin, cart, checkout, search and account pages.
- ✔ Sitemap submitted in Google Search Console (status "Success", 170 pages, 3 Dec 2026) and Bing Webmaster Tools (submitted 4 Dec 2026)
- 🛠 Canonicals: self-referencing; homepage → `/`; filtered/sorted/search listings canonicalise to the base listing; search results `noindex`
- 🛠 `noindex` on wishlist, my-orders and the journal while empty
- 🛠 No internal 404s (pagination and footer fixed)
- ✔ Custom 404/403/500 pages
- ☐ Request re-indexing of key pages after deploy

## Metadata
- 🛠 Unique title and description on every indexable page (0 duplicates in the crawl)
- 🛠 Titles ≤ 65 characters where possible (12 remain slightly over; all are specific, not truncated)
- ✔ Open Graph and Twitter tags, og:image on every page
- ✔ One H1 per page

## Structured data
- ✔ OnlineStore (Organization subtype) + WebSite/SearchAction on every page
- ✔ BreadcrumbList on product, category, collection and journal pages
- 🛠 Product + Offer with PKR price, availability, shipping details, return policy, category; ProductGroup for real variants
- ✔ No fabricated ratings or reviews (AggregateRating appears only with genuine reviews)
- 🛠 FAQPage on homepage and categories (content visible on the page)
- ✔ Article on journal posts
- ☐ Validate with the Rich Results Test after deploy

## Images
- ✔ Real alt text on main product images; decorative hover images use `alt=""`
- ✔ WebP thumbnails at 480/900/1600 with `srcset`; hero image `fetchpriority="high"`; lazy loading below the fold
- ✔ Image entries in the sitemap
- 🛠 Favicon `/favicon.ico` + 48/96/192 px (deployed)
- ☐ Explicit `width`/`height` on card images

## Performance
- ✔ Brotli compression, 7-day cache on static assets, three.js loaded only on desktop after page load
- ☐ TTFB 0.8–1.4 s: try LiteSpeed page cache for logged-out visitors
- ☐ Measure Core Web Vitals in Search Console once there is enough traffic for field data

## Feeds & integrations
- 🛠 Google Merchant Center feed `/merchant-feed.xml`
- ✔ Google Search Console (domain property) · ✔ Bing Webmaster Tools
- ☐ Google Analytics 4 (needs a Measurement ID)
- ☐ Google Business Profile

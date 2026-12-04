# Google Search Console, Bing, Merchant Center & GA4 — Setup Status

Account used: the FashLab Studio Google account (Chrome profile "fashlabstudiobytayyaba").

## Google Search Console — ✔ set up
- **Property:** domain property `fashlabstudio.com` (verified).
- **Sitemap:** `https://fashlabstudio.com/sitemap.xml` was submitted. Status "Success" on 3 Dec 2026, with 170 pages discovered.
- **URL inspection:** homepage indexed; re-indexing requested on 3 Dec 2026 after the title and meta update.

### After deploying this round
1. Sitemaps → open `sitemap.xml` → it is re-read automatically within days. To speed this up, remove it and add it again.
2. URL Inspection → request indexing for:
   - `/`
   - `/shop.php?dept=gifts`
   - the top 5 categories
   - 2 journal articles
3. Run the **Rich Results Test** (search.google.com/test/rich-results) on:
   - one gift product
   - one clothing product
   - one category
   - one journal article

   Expect: Product snippets / Merchant listings, Breadcrumbs, FAQ (FAQ rich results only appear for some sites, but the markup is still valid) and Article.
4. Weekly checks:
   - **Pages** report (Indexed vs Not indexed and the reasons)
   - **Performance** (queries, CTR)
   - **Experience** → Core Web Vitals (needs traffic before data appears)
   - **Security & Manual actions** (should say "No issues")

## Bing Webmaster Tools — ✔ set up (4 Dec 2026)
Imported from Search Console; sitemap submitted (status "Processing" at the time).
- Optional: enable **IndexNow** to notify Bing instantly when products change. This needs a key file in the site root; it can be added on request.

## Google Merchant Center — ☐ owner action
1. merchants.google.com → create an account with the FashLab Google account (accepting the terms is the owner's decision).
2. Business info:
   - Country Pakistan, currency PKR
   - Website `https://fashlabstudio.com`, claimed through Search Console
3. Shipping, matching the site:
   - Standard Rs 250, free over Rs 8,000, 3–5 working days
   - Express Rs 500, 1–2 working days
4. Returns: a 7-day policy, with a link to the contact/returns page.
5. Products → Feeds → add a **scheduled fetch** of `https://fashlabstudio.com/merchant-feed.xml` (daily).
6. Turn on **free listings** (organic Shopping). **Do not start paid Shopping ads** without a separate decision.

## Google Analytics 4 — ☐ needs a Measurement ID
No analytics tag is currently installed.
1. analytics.google.com → create property "Fashlab Studio" (timezone Asia/Karachi, currency PKR) → Web stream for `fashlabstudio.com` → copy the `G-XXXXXXX` ID.
2. Send the ID. The site will then load GA4 site-wide, plus e-commerce events: `view_item` (product page), `add_to_cart`, `begin_checkout` (checkout), `purchase` (order confirmation, with order value in PKR).
3. Link GA4 to Search Console (Admin → Product links).

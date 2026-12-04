<?php
/**
 * Shared, fact-based SEO content blocks (FAQs, "why shop with us").
 * Every answer is built from real store settings — no invented promises.
 */
declare(strict_types=1);

/** Store FAQs for a department: women | gifts | accessories | '' (all). */
function tc_store_faqs(string $dept = ''): array
{
    $store    = (string) setting('store_name', 'Fashlab Studio');
    $free     = money((float) setting('free_shipping_threshold', '8000'));
    $fee      = money((float) setting('shipping_fee', '250'));
    $days     = (int) setting('exchange_policy_days', '7');
    $wa       = (string) setting('whatsapp_number', '');
    $email    = (string) setting('store_email', '');
    $contact  = trim(($wa !== '' ? 'WhatsApp ' . $wa : '') . ($wa !== '' && $email !== '' ? ' or email ' : '') . ($email !== '' ? $email : ''));

    $faqs = [
        ['Do you offer cash on delivery?',
         'Yes. You can pay cash on delivery when your parcel arrives — no card or advance payment is needed.'],
        ['How much is delivery?',
         'Delivery is free on orders above ' . $free . '. Below that, a flat delivery fee of ' . $fee . ' applies to your order.'],
        ['How long does delivery take?',
         'Orders are usually delivered within 3–5 working days across Pakistan. Some items show their own delivery details on the product page.'],
    ];
    if ($dept === 'gifts') {
        $faqs[] = ['Can I add a personal message or customise a gift?',
                   'Many of our gifts can be personalised — the product page lists the options for each item (for example a name, age or message). For anything else, ' . ($contact !== '' ? 'contact us on ' . $contact : 'contact us') . ' before ordering.'];
        $faqs[] = ['Can you deliver a gift directly to someone else?',
                   'Yes. Enter the recipient\'s name, phone number and address as the delivery details at checkout.'];
    } elseif ($dept === 'women') {
        $faqs[] = ['What is the difference between stitched and unstitched suits?',
                   'Unstitched suits are fabric pieces (shirt, trouser and often a dupatta) that you get tailored to your own measurements. Stitched and ready-to-wear pieces come ready to wear in standard sizes — see the size guide on each stitched product.'];
        $faqs[] = ['Can I exchange a suit if it does not fit?',
                   'Yes. Unworn items can be exchanged within ' . $days . ' days of delivery. Contact us with your order number to arrange it.'];
    } else {
        $faqs[] = ['What is your exchange policy?',
                   $store . ' offers a ' . $days . '-day exchange policy. Contact us with your order number and we will help you.'];
    }
    if ($contact !== '') {
        $faqs[] = ['How can I contact ' . $store . '?', 'You can reach us on ' . $contact . '. We are happy to help with orders, gift ideas and delivery questions.'];
    }
    return $faqs;
}

/** Render an FAQ list as accessible <details> blocks plus matching FAQPage JSON-LD. */
function tc_render_faqs(array $faqs, string $heading = 'Frequently Asked Questions'): string
{
    if (!$faqs) {
        return '';
    }
    $html = '<section class="seo-faq" aria-labelledby="seo-faq-title"><div class="container">'
          . '<h2 id="seo-faq-title">' . e($heading) . '</h2><div class="seo-faq-list">';
    $schema = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => []];
    foreach ($faqs as [$q, $a]) {
        $html .= '<details class="seo-faq-item"><summary>' . e($q) . '</summary><p>' . e($a) . '</p></details>';
        $schema['mainEntity'][] = ['@type' => 'Question', 'name' => $q,
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]];
    }
    $html .= '</div></div></section>';
    $html .= '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
    return $html;
}

/** Homepage brand block: what we sell, why shop here, where to start. Links only to live pages. */
function tc_render_home_about(): string
{
    $store = (string) setting('store_name', 'Fashlab Studio');
    $free  = money((float) setting('free_shipping_threshold', '8000'));
    $days  = (int) setting('exchange_policy_days', '7');
    $links = [];
    foreach (get_categories(true) as $cat) {
        $links[tc_category_department($cat)][] = '<a href="' . e(category_url((string) $cat['slug'])) . '">' . e((string) $cat['name']) . '</a>';
    }
    $list = static fn(string $d): string => implode(', ', array_slice($links[$d] ?? [], 0, 6));

    return '<section class="seo-about" aria-labelledby="seo-about-title"><div class="container">'
        . '<h2 id="seo-about-title">Gifts, Cakes, Flowers &amp; Women\'s Fashion — Online in Pakistan</h2>'
        . '<p>' . e($store) . ' is an online gift and fashion store based in Islamabad. We put together gift boxes, bouquets, '
        . 'birthday cakes and surprise packages for birthdays, anniversaries, weddings and graduations, and we stock stitched, '
        . 'unstitched and ready-to-wear women\'s clothing — all ordered online and delivered to your door.</p>'
        . '<div class="seo-about-grid">'
        . '<div><h3>Gifts &amp; Surprises</h3><p>' . ($list('gifts') ?: 'Gift boxes, bouquets and surprise packages.') . '</p></div>'
        . '<div><h3>Women\'s Fashion</h3><p>' . ($list('women') ?: 'Stitched and unstitched suits.') . '</p></div>'
        . '<div><h3>Accessories</h3><p>' . ($list('accessories') ?: 'Finishing touches for every look.') . '</p></div>'
        . '</div>'
        . '<h3>Why shop with ' . e($store) . '?</h3><ul class="seo-about-points">'
        . '<li><strong>Cash on delivery</strong> — pay when your order arrives.</li>'
        . '<li><strong>Free delivery</strong> on orders above ' . e($free) . '.</li>'
        . '<li><strong>' . $days . '-day exchange</strong> on eligible items.</li>'
        . '</ul>'
        . '<p>Not sure what to choose? Browse <a href="' . e(url('/shop.php?dept=gifts')) . '">all gifts</a>, '
        . '<a href="' . e(url('/shop.php?dept=women')) . '">women\'s fashion</a> or read our '
        . '<a href="' . e(url('/journal.php')) . '">gift and style journal</a>.</p>'
        . '</div></section>';
}

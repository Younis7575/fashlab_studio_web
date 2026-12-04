<?php
declare(strict_types=1);
/**
 * Gift-guide articles for the Fashlab Journal.
 * Adds a "Gift Guides" journal category if missing, then publishes the articles below.
 * Idempotent: existing slugs are skipped. Cover image = a real product photo from the
 * category each article is about (nothing invented).
 *
 * Run: php scripts/seed-journal-gifts.php
 */
require __DIR__ . '/../includes/bootstrap.php';

if (!tc_table_exists('journal_posts') || !tc_table_exists('journal_categories')) {
    fwrite(STDERR, "journal tables missing.\n");
    exit(1);
}
$db    = db();
$store = setting('store_name');

$catId = $db->query("SELECT id FROM journal_categories WHERE slug = 'gift-guides'")->fetchColumn();
if (!$catId) {
    $db->prepare("INSERT INTO journal_categories (name, slug, status, sort_order) VALUES ('Gift Guides', 'gift-guides', 1, 0)")->execute();
    $catId = (int) $db->lastInsertId();
}

/** Primary image of the newest live product in a category (real catalogue photo). */
$coverFor = static function (string $catSlug) use ($db): ?string {
    $st = $db->prepare(
        'SELECT pi.image FROM products p
         JOIN product_categories pc ON pc.product_id = p.id
         JOIN categories c ON c.id = pc.category_id
         JOIN product_images pi ON pi.product_id = p.id
         WHERE c.slug = ? AND p.status = 1
         ORDER BY p.id DESC, pi.is_primary DESC, pi.sort_order ASC LIMIT 1'
    );
    $st->execute([$catSlug]);
    $img = $st->fetchColumn();
    return $img ? (string) $img : null;
};

$articles = [
    [
        'slug' => 'birthday-gift-ideas-for-her-pakistan',
        'cover' => 'birthday-gifts',
        'title' => 'Birthday Gift Ideas for Her in Pakistan: 9 Thoughtful Choices',
        'meta_title' => 'Birthday Gift Ideas for Her in Pakistan | Fashlab Studio',
        'meta_description' => 'Nine thoughtful birthday gift ideas for her — from fresh bouquets and chocolate boxes to cakes, gajray and surprise room decor — with tips on choosing the right one.',
        'excerpt' => 'Stuck on what to give her this year? Start with who she is, not the price tag. Here are nine birthday gifts that feel personal — and how to choose between them.',
        'content' => <<<'HTML'
<p>The best birthday gift is the one that shows you were paying attention. Before you look at a single product, answer two questions: <strong>what does she love</strong>, and <strong>how will she receive it</strong> — at home, at the office, or at a party where everyone will see it? The answers narrow the list very quickly.</p>

<h2>1. A fresh flower bouquet</h2>
<p>Flowers are still the most-loved birthday gift for a reason: they arrive as a moment. Choose colours she actually wears — soft pinks and whites for a gentle personality, deep reds for romance, bright mixed colours for someone fun. Browse our <a href="category.php?slug=flower-bouquets">flower bouquets</a>.</p>

<h2>2. Flowers and chocolates together</h2>
<p>If you cannot decide between flowers and something sweet, a <a href="category.php?slug=flower-gift-boxes">flower gift box</a> does both. A box also travels better than a loose bouquet, which matters if the gift is going to an office or another city.</p>

<h2>3. A chocolate box she can share</h2>
<p>For friends, sisters and colleagues, a well-presented <a href="category.php?slug=chocolate-boxes">chocolate box</a> hits the right note — generous without being too personal.</p>

<h2>4. A birthday cake with her name on it</h2>
<p>A cake turns a gift into a celebration. Pick a design that matches her style — minimal and elegant, or playful with toppers — and add her name or age. Order a day or two ahead so it can be prepared fresh.</p>

<h2>5. A surprise room decoration</h2>
<p>For a milestone birthday or a partner, a decorated room with balloons, fairy lights and rose petals creates the kind of memory people photograph and keep. Our <a href="category.php?slug=surprise-packages">surprise packages</a> include set-up options.</p>

<h2>6. A gift basket with a little of everything</h2>
<p><a href="category.php?slug=gift-baskets">Gift baskets</a> work well when you want the gift to look abundant — snacks, sweets, small keepsakes and accessories in one arrangement.</p>

<h2>7. Snack or chocolate bouquets</h2>
<p>For a younger sister, a college friend or anyone who would rather eat the flowers, a <a href="category.php?slug=snacks-bouquets">snack bouquet</a> or <a href="category.php?slug=chocolate-bouquets">chocolate bouquet</a> is fun, colourful and very shareable.</p>

<h2>8. Handmade gajray</h2>
<p>If her birthday falls around a wedding, Eid or mehndi, <a href="category.php?slug=gajray">gajray</a> are a pretty, practical gift she will actually wear.</p>

<h2>9. Something she can wear</h2>
<p>A suit is a personal gift, so it works best for close family. Unstitched fabric is the safer choice when you are unsure of her size — she can have it tailored exactly the way she likes. See <a href="category.php?slug=unstitched-3-piece">unstitched 3-piece suits</a>.</p>

<h2>Quick tips before you order</h2>
<ul>
    <li><strong>Add a message.</strong> A few honest lines are often remembered longer than the gift itself.</li>
    <li><strong>Check the delivery details</strong> on the product page, especially for cakes and fresh flowers.</li>
    <li><strong>Sending it to her directly?</strong> Use her name, phone number and address as the delivery details at checkout.</li>
</ul>
<p>Still undecided? Browse everything in <a href="shop.php?dept=gifts">Gifts &amp; Surprises</a>.</p>
HTML,
    ],
    [
        'slug' => 'anniversary-gift-ideas-for-couples',
        'cover' => 'couple-gifts',
        'title' => 'Anniversary Gift Ideas for Couples: What to Give, Year by Year',
        'meta_title' => 'Anniversary Gift Ideas for Couples in Pakistan | Fashlab Studio',
        'meta_description' => 'Anniversary gift ideas for your partner or for a couple you love — personalised frames, couple gifts, flowers, surprise decor and how to make the day feel personal.',
        'excerpt' => 'An anniversary gift should say “I remember”. Here is how to choose one for your partner — or for a couple you love — without falling back on the obvious.',
        'content' => <<<'HTML'
<p>Anniversary gifts are less about the object and more about the memory it brings back. The most successful ones point to something the two of you share: a date, a photo, a place, a joke only you understand.</p>

<h2>For your partner</h2>
<h3>A personalised photo frame</h3>
<p>A <a href="category.php?slug=couple-frames">couple frame</a> with your names or a meaningful date turns a favourite photo into a keepsake that stays on the shelf for years.</p>

<h3>Flowers with a note</h3>
<p>Roses are the classic for a reason, but the note is what makes them yours. Mention a specific moment from the year — not just “happy anniversary”. Explore <a href="category.php?slug=flower-bouquets">bouquets</a> and <a href="category.php?slug=flower-gift-boxes">flower boxes</a>.</p>

<h3>A surprise at home</h3>
<p>Coming home to a decorated room — candles, petals, balloons — is a gift of effort and planning, which is exactly what makes it feel special. See our <a href="category.php?slug=surprise-packages">surprise packages</a>.</p>

<h2>For a couple you love</h2>
<p>When the gift is for parents, siblings or friends, choose something both people can enjoy. <a href="category.php?slug=couple-gifts">Couple gifts</a>, a shared <a href="category.php?slug=chocolate-boxes">chocolate box</a> or a <a href="category.php?slug=luxury-gift-boxes">luxury gift box</a> all work well, because nobody is left out.</p>

<h2>Ideas by milestone</h2>
<ul>
    <li><strong>First anniversary:</strong> keep it personal — a frame with your wedding photo, or flowers with a handwritten note.</li>
    <li><strong>Fifth anniversary:</strong> make it an occasion — a surprise decoration or a gift box that feels generous.</li>
    <li><strong>Parents' 25th or more:</strong> something the whole family can be part of — a cake, a decorated room and a framed family photo.</li>
</ul>

<h2>Make it feel personal</h2>
<ul>
    <li>Use the date or your names wherever the product allows personalisation.</li>
    <li>Plan the delivery time so the gift arrives on the day, not after it.</li>
    <li>Pair one small gift with one big gesture rather than three medium ones.</li>
</ul>
<p>Find more ideas in <a href="shop.php?dept=gifts">Gifts &amp; Surprises</a>.</p>
HTML,
    ],
    [
        'slug' => 'flower-bouquet-guide-choosing-the-right-flowers',
        'cover' => 'flower-bouquets',
        'title' => 'Flower Bouquet Guide: Choosing the Right Flowers for Every Occasion',
        'meta_title' => 'How to Choose a Flower Bouquet for Any Occasion | Fashlab Studio',
        'meta_description' => 'A simple guide to choosing a flower bouquet — what colours and flowers suit birthdays, anniversaries, graduations and apologies, plus how to keep fresh flowers lasting longer.',
        'excerpt' => 'Colour, flower type and presentation all change what a bouquet says. A short guide to getting it right — and making the flowers last.',
        'content' => <<<'HTML'
<p>Flowers carry meaning, and the same bouquet can feel romantic, cheerful or formal depending on the colours and the way it is wrapped. Here is a practical way to choose.</p>

<h2>Start with the occasion</h2>
<ul>
    <li><strong>Birthday:</strong> bright, mixed colours feel celebratory. Add a small box of chocolates for a fuller gift.</li>
    <li><strong>Anniversary or romance:</strong> red and deep pink roses remain the clearest message.</li>
    <li><strong>Graduation or congratulations:</strong> sunny yellows and whites, ideally with a keepsake element such as a box.</li>
    <li><strong>Thank you or get well soon:</strong> soft pastels — peach, blush, white — feel warm without being too personal.</li>
</ul>

<h2>Bouquet or flower box?</h2>
<p>A hand-tied <a href="category.php?slug=flower-bouquets">bouquet</a> looks generous and is perfect when you are handing it over in person. A <a href="category.php?slug=flower-gift-boxes">flower gift box</a> holds its shape better in transit, needs no vase, and often includes chocolates — a better choice for office deliveries.</p>

<h2>Not a flowers person?</h2>
<p>Some people love the look of a bouquet but would rather enjoy something else. Try a <a href="category.php?slug=chocolate-bouquets">chocolate bouquet</a>, a <a href="category.php?slug=snacks-bouquets">snack bouquet</a> or a <a href="category.php?slug=money-bouquets">money bouquet</a> for weddings and Eid.</p>

<h2>How to make fresh flowers last longer</h2>
<ol>
    <li>Trim 2–3 cm from each stem at an angle as soon as the flowers arrive.</li>
    <li>Use a clean vase with fresh, cool water and change it every day or two.</li>
    <li>Remove any leaves that sit below the waterline.</li>
    <li>Keep the bouquet away from direct sun, heaters and fruit bowls.</li>
</ol>
<p>Ready to choose? See all <a href="category.php?slug=flower-bouquets">flower bouquets</a>.</p>
HTML,
    ],
    [
        'slug' => 'wedding-and-nikkah-gift-ideas',
        'cover' => 'nikkah-pens',
        'title' => 'Wedding & Nikkah Gift Ideas for the Bride, Groom and Couple',
        'meta_title' => 'Wedding & Nikkah Gift Ideas in Pakistan | Fashlab Studio',
        'meta_description' => 'Wedding and nikkah gift ideas — decorated nikkah pens, gajray, money bouquets, couple frames and gift boxes — and what suits the bride, the groom or the couple.',
        'excerpt' => 'From the nikkah ceremony to the walima, here are gifts that feel right for each moment — for the bride, the groom and the new couple.',
        'content' => <<<'HTML'
<p>A Pakistani wedding is a series of moments — mehndi, nikkah, baraat and walima — and each one suits a different kind of gift. Matching the gift to the moment is the easiest way to make it feel considered.</p>

<h2>For the nikkah ceremony</h2>
<p>A decorated <a href="category.php?slug=nikkah-pens">nikkah pen</a> is used to sign the nikkah nama and kept as a keepsake afterwards. It is a small gift with a lot of meaning, and it photographs beautifully.</p>

<h2>For the mehndi</h2>
<p><a href="category.php?slug=gajray">Gajray</a> for the bride and her friends add colour and fragrance to the night. They also make a lovely gift for the bridesmaids.</p>

<h2>For the couple</h2>
<ul>
    <li><strong><a href="category.php?slug=couple-frames">Personalised couple frames</a></strong> with their names or wedding date.</li>
    <li><strong><a href="category.php?slug=couple-gifts">Couple gifts</a></strong> that both of them can enjoy.</li>
    <li><strong><a href="category.php?slug=luxury-gift-boxes">Luxury gift boxes</a></strong> for close family, where presentation matters.</li>
</ul>

<h2>The classic: a money bouquet</h2>
<p>Giving salami is a tradition, and a <a href="category.php?slug=money-bouquets">money bouquet</a> turns it into a display the couple will remember and photograph.</p>

<h2>For the bride's wardrobe</h2>
<p>For close family, a suit for the wedding events is practical and personal. Unstitched fabric is the safest choice — she can have it tailored to her own design. Browse <a href="category.php?slug=unstitched-3-piece">unstitched 3-piece suits</a> or <a href="category.php?slug=ready-to-wear">ready-to-wear</a>.</p>

<h2>Timing tips</h2>
<ul>
    <li>Order personalised items early — names and dates take time to prepare.</li>
    <li>Send gifts to the home before the event rather than to the venue, where they can get lost.</li>
</ul>
<p>Explore more in <a href="shop.php?dept=gifts">Gifts &amp; Surprises</a>.</p>
HTML,
    ],
];

$inserted = 0;
$skipped  = 0;
foreach ($articles as $a) {
    $st = $db->prepare('SELECT 1 FROM journal_posts WHERE slug = ? LIMIT 1');
    $st->execute([$a['slug']]);
    if ($st->fetch()) {
        $skipped++;
        continue;
    }
    $db->prepare(
        "INSERT INTO journal_posts (category_id, title, slug, excerpt, content, image, author, status, published_at, meta_title, meta_description)
         VALUES (?,?,?,?,?,?,?,'published',NOW(),?,?)"
    )->execute([$catId, $a['title'], $a['slug'], $a['excerpt'], $a['content'], $coverFor($a['cover']), $store, $a['meta_title'], $a['meta_description']]);
    $inserted++;
}
echo "Gift journal seed: {$inserted} inserted, {$skipped} already present.\n";

<?php
/* Live XML sitemap (served at /sitemap.xml): home, listings, every category and active product. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');
$base = 'https://fashlabstudio.com';
$urls = [
    ['/', 'daily', '1.0', null],
    ['/shop.php', 'daily', '0.9', null],
    ['/collections.php', 'weekly', '0.7', null],
    ['/about.php', 'monthly', '0.4', null],
    ['/contact.php', 'monthly', '0.4', null],
    ['/track-order.php', 'monthly', '0.3', null],
    ['/privacy-policy.php', 'yearly', '0.2', null],
];
foreach (db()->query("SELECT slug FROM categories WHERE status = 1 ORDER BY id")->fetchAll(PDO::FETCH_COLUMN) as $slug) {
    $urls[] = ['/category.php?slug=' . rawurlencode((string) $slug), 'daily', '0.8', null];
}
// Collections with at least one live product
if (function_exists('tc_collections')) {
    foreach (tc_collections() as $col) {
        if ((int) ($col['product_count'] ?? 0) > 0) {
            $urls[] = ['/collection.php?slug=' . rawurlencode((string) $col['slug']), 'weekly', '0.7', null];
        }
    }
}
// Published journal articles (and the journal index once it has any)
if (tc_table_exists('journal_posts')) {
    $posts = db()->query("SELECT slug, title, updated_at, published_at FROM journal_posts
                          WHERE status = 'published' AND (published_at IS NULL OR published_at <= NOW())
                          ORDER BY id DESC")->fetchAll();
    if ($posts) {
        $urls[] = ['/journal.php', 'weekly', '0.6', null];
    }
    foreach ($posts as $post) {
        $urls[] = ['/journal-article.php?slug=' . rawurlencode((string) $post['slug']), 'monthly', '0.6',
                   ['updated_at' => $post['updated_at'] ?: $post['published_at'], 'name' => $post['title']]];
    }
}
$imgStmt = db()->prepare('SELECT image FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC LIMIT 3');
foreach (db()->query("SELECT id, slug, name, updated_at FROM products WHERE status = 1 ORDER BY id DESC")->fetchAll() as $p) {
    $imgStmt->execute([(int) $p['id']]);
    $urls[] = ['/product.php?slug=' . rawurlencode((string) $p['slug']), 'weekly', '0.7', $p, $imgStmt->fetchAll(PDO::FETCH_COLUMN)];
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
foreach ($urls as $u) {
    echo "  <url>\n    <loc>" . htmlspecialchars($base . $u[0], ENT_XML1) . "</loc>\n";
    if (!empty($u[3]['updated_at'])) echo '    <lastmod>' . date('Y-m-d', strtotime((string) $u[3]['updated_at'])) . "</lastmod>\n";
    echo "    <changefreq>{$u[1]}</changefreq>\n    <priority>{$u[2]}</priority>\n";
    foreach ($u[4] ?? [] as $img) {
        echo "    <image:image><image:loc>" . htmlspecialchars($base . '/' . ltrim((string) $img, '/'), ENT_XML1)
           . "</image:loc><image:title>" . htmlspecialchars((string) $u[3]['name'], ENT_XML1) . "</image:title></image:image>\n";
    }
    echo "  </url>\n";
}
echo "</urlset>\n";

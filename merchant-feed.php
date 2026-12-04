<?php
/**
 * Google Merchant Center product feed (RSS 2.0 + g: namespace), built live from the catalogue.
 * Served at /merchant-feed.xml. Prices, stock and images come straight from the products table,
 * so the feed always matches what the product page shows.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');
header('X-Robots-Tag: noindex');

$x = static fn($v): string => htmlspecialchars(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $v))), ENT_XML1 | ENT_QUOTES, 'UTF-8');
$origin = 'https://fashlabstudio.com';
$abs = static function (string $u) use ($origin): string {
    if ($u === '') return '';
    return preg_match('#^https?://#i', $u) ? $u : $origin . '/' . ltrim($u, '/');
};

$brand      = (string) setting('brand_name', setting('store_name', 'Fashlab Studio'));
$shipFee    = (float) setting('shipping_fee', '250');
$freeOver   = (float) setting('free_shipping_threshold', '8000');

$products = db()->query("SELECT * FROM products WHERE status = 1 ORDER BY id")->fetchAll();
$imgStmt  = db()->prepare('SELECT image FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 10');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel>' . "\n";
echo '<title>' . $x(setting('store_name')) . '</title><link>' . $origin . '/</link>'
   . '<description>' . $x(setting('store_name') . ' product feed') . '</description>' . "\n";

foreach ($products as $p) {
    $imgStmt->execute([(int) $p['id']]);
    $imgs = array_values(array_filter(array_map(static fn($i) => $abs(image_url((string) $i)), $imgStmt->fetchAll(PDO::FETCH_COLUMN))));
    if (!$imgs) {
        continue; // Google rejects items without an image
    }
    $cats    = get_product_categories((int) $p['id']);
    $dept    = $cats && function_exists('tc_category_department') ? tc_category_department($cats[0]) : 'women';
    $price   = (float) $p['price'];
    $sale    = product_has_sale($p) ? (float) $p['sale_price'] : 0.0;
    $current = $sale > 0 ? $sale : $price;
    $desc    = (string) ($p['description'] ?: $p['short_description'] ?: $p['name']);

    echo "<item>\n";
    echo '  <g:id>' . $x($p['sku'] !== '' ? $p['sku'] : 'FLS-' . $p['id']) . "</g:id>\n";
    echo '  <g:title>' . $x(mb_substr((string) $p['name'], 0, 150)) . "</g:title>\n";
    echo '  <g:description>' . $x(mb_substr($desc, 0, 5000)) . "</g:description>\n";
    echo '  <g:link>' . $x($abs(product_url((string) $p['slug']))) . "</g:link>\n";
    echo '  <g:image_link>' . $x($imgs[0]) . "</g:image_link>\n";
    foreach (array_slice($imgs, 1) as $extra) {
        echo '  <g:additional_image_link>' . $x($extra) . "</g:additional_image_link>\n";
    }
    echo '  <g:availability>' . ((int) $p['stock_quantity'] > 0 ? 'in_stock' : 'out_of_stock') . "</g:availability>\n";
    echo '  <g:price>' . number_format($price, 2, '.', '') . " PKR</g:price>\n";
    if ($sale > 0 && $sale < $price) {
        echo '  <g:sale_price>' . number_format($sale, 2, '.', '') . " PKR</g:sale_price>\n";
    }
    echo '  <g:brand>' . $x($brand) . "</g:brand>\n";
    echo "  <g:condition>new</g:condition>\n";
    echo "  <g:identifier_exists>no</g:identifier_exists>\n";
    if ($cats) {
        echo '  <g:product_type>' . $x(($dept === 'women' ? "Women's Fashion" : ($dept === 'gifts' ? 'Gifts' : 'Accessories')) . ' > ' . $cats[0]['name']) . "</g:product_type>\n";
    }
    if ($dept === 'women') {
        echo "  <g:gender>female</g:gender>\n  <g:age_group>adult</g:age_group>\n";
        if (!empty($p['color'])) echo '  <g:color>' . $x(mb_substr((string) $p['color'], 0, 100)) . "</g:color>\n";
    }
    echo "  <g:shipping><g:country>PK</g:country><g:service>Standard</g:service><g:price>"
       . number_format($current >= $freeOver ? 0 : $shipFee, 2, '.', '') . " PKR</g:price></g:shipping>\n";
    echo "</item>\n";
}
echo "</channel></rss>\n";

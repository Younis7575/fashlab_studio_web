<?php
/**
 * General helper functions used across the storefront and admin panel.
 */

declare(strict_types=1);

/** Escape output for safe HTML. Use for EVERY value rendered into markup. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Format a number as store currency, e.g. Rs. 12,500. */
function money(float|int|string $amount): string
{
    $symbol = (string) setting('currency_symbol', 'Rs.');
    return $symbol . ' ' . number_format((float) $amount);
}

function format_price(float|int|string $amount): string
{
    return number_format((float) $amount, 2);
}

/** Turn "Black Embroidered 3 Piece Suit" into "black-embroidered-3-piece-suit". */
function slugify(string $text): string
{
    $text = mb_strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'item-' . substr(bin2hex(random_bytes(3)), 0, 6);
}

/** Root-relative URL (respects BASE_URL when installed in a sub-folder). */
function url(string $path = ''): string
{
    return BASE_URL . $path;
}

/**
 * The production host matches mod_rewrite patterns but refuses to apply the
 * substitution, so /product/{slug} permalinks 404 there while the equivalent
 * query-string URL always resolves. Define PRETTY_URLS as true in config.php
 * on any host that does honour the rewrites.
 */
function pretty_urls(): bool
{
    return defined('PRETTY_URLS') && PRETTY_URLS;
}

function product_url(string $slug): string
{
    $slug = rawurlencode($slug);
    return pretty_urls()
        ? url('/product/' . $slug)
        : url('/product.php?slug=' . $slug);
}

function category_url(string $slug): string
{
    $slug = rawurlencode($slug);
    return pretty_urls()
        ? url('/category/' . $slug)
        : url('/category.php?slug=' . $slug);
}

function collection_url(string $slug): string
{
    $slug = rawurlencode($slug);
    return pretty_urls()
        ? url('/collection/' . $slug)
        : url('/collection.php?slug=' . $slug);
}

/**
 * Digits-only WhatsApp number for wa.me links.
 * Accepts whatever the admin typed -- "+92 334 232 2324", "0334-2322324" --
 * and normalises it, treating a leading 0 as a Pakistani local number.
 */
/** scheme://host for the current request, or '' when it cannot be determined. */
function site_origin(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host === '') {
        return '';
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . $host;
}

/**
 * Absolute URL for an app path. Open Graph and canonical links are ignored by
 * crawlers when relative, so anything that leaves the page goes through here.
 * Takes an app-relative path -- BASE_URL is applied, so do not pass REQUEST_URI
 * (which already carries it); use abs_current() for that.
 */
function abs_url(string $path = ''): string
{
    $origin = site_origin();
    return $origin === '' ? url($path) : $origin . url($path);
}

/** Absolute URL of the request as received, query string included. */
function abs_current(): string
{
    $origin = site_origin();
    $uri    = $_SERVER['REQUEST_URI'] ?? '/';
    return $origin === '' ? $uri : $origin . $uri;
}

function whatsapp_number(): string
{
    $raw = preg_replace('/\D+/', '', setting('whatsapp_number', '923342322324')) ?? '';
    if ($raw === '') {
        return '';
    }
    if (str_starts_with($raw, '0')) {
        $raw = '92' . ltrim($raw, '0');
    }
    return $raw;
}

/** Full wa.me URL, with an optional pre-filled message. Empty when unset. */
function whatsapp_url(string $message = ''): string
{
    $number = whatsapp_number();
    if ($number === '') {
        return '';
    }
    $url = 'https://wa.me/' . $number;
    if ($message !== '') {
        $url .= '?text=' . rawurlencode($message);
    }
    return $url;
}

function asset_url(string $path): string
{
    $clean = '/' . ltrim($path, '/');

    /* Cache-bust static assets with their mtime: CSS/JS are served with a
       7-day expiry, so without a version query returning visitors would keep
       running stale code after every deploy. */
    static $versions = [];
    if (!isset($versions[$clean])) {
        $file = __DIR__ . '/..' . $clean;
        /* Content hash, not mtime: deploys rewrite every file's mtime, which
           would force all visitors (and the CDN) to re-download unchanged files. */
        $versions[$clean] = is_file($file) ? substr(md5_file($file), 0, 10) : '';
    }

    return url($clean) . ($versions[$clean] !== '' ? '?v=' . $versions[$clean] : '');
}

/**
 * Resolve a stored image path (DB value) into a browser-ready URL.
 *
 * Stored paths are root-relative (e.g. "images/products/x.jpg" or
 * "uploads/products/x.jpg") and must ALWAYS go through this helper so they
 * resolve correctly on pretty-URL pages (/product/..., /category/...) and in
 * the /admin/ folder. Empty values fall back to a branded placeholder.
 */
function image_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return asset_url('images/placeholder.svg');
    }
    // External URLs (http/https/protocol-relative) pass through untouched.
    if (preg_match('#^(https?:)?//#i', $path)) {
        return $path;
    }
    return url('/' . ltrim($path, '/'));
}

/** Safe redirect. */
function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

/** Flash messages stored in the session, shown once. */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_get(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function flash_render(): string
{
    $html = '';
    foreach (flash_get() as $f) {
        $html .= '<div class="flash flash-' . e($f['type']) . '">'
               . '<span>' . e($f['message']) . '</span>'
               . '<button type="button" class="flash-close" aria-label="Dismiss">&times;</button></div>';
    }
    return $html;
}

function client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $first = trim((string) ($parts[0] ?? ''));
        if (filter_var($first, FILTER_VALIDATE_IP)) {
            $ip = $first;
        }
    }
    return $ip;
}

function format_date(?string $datetime, string $format = 'M j, Y'): string
{
    if (!$datetime) return '—';
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : '—';
}

function format_datetime(?string $datetime): string
{
    return format_date($datetime, 'M j, Y g:i A');
}

function time_ago(?string $datetime): string
{
    if (!$datetime) return '';
    $ts = strtotime($datetime);
    if (!$ts) return '';
    $diff = time() - $ts;
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hr ago';
    if ($diff < 86400 * 30) return floor($diff / 86400) . ' day' . (floor($diff / 86400) > 1 ? 's' : '') . ' ago';
    return format_date($datetime);
}

/** Generate a pagination bar. Returns '' when only one page exists. */
function pagination_links(int $page, int $pages, string $queryString): string
{
    if ($pages <= 1) return '';

    $build = static function (int $p) use ($queryString): string {
        $qs = $queryString !== '' ? $queryString . '&page=' . $p : 'page=' . $p;
        return '?' . $qs;
    };

    $html = '<nav class="pagination" aria-label="Pagination">';

    if ($page > 1) {
        $html .= '<a class="page-link" href="' . e($build($page - 1)) . '" aria-label="Previous page">&laquo;</a>';
    }

    $start = max(1, $page - 2);
    $end   = min($pages, $page + 2);
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $page ? ' active' : '';
        $html .= '<a class="page-link' . $active . '" href="' . e($build($i)) . '">' . $i . '</a>';
    }

    if ($page < $pages) {
        $html .= '<a class="page-link" href="' . e($build($page + 1)) . '" aria-label="Next page">&raquo;</a>';
    }

    $html .= '</nav>';
    return $html;
}

/** ISO currency amount from a decimal string. */
function decimal(float|int|string $value): string
{
    return number_format((float) $value, 2, '.', '');
}

/** Badge color class for an order status. */
function order_status_color(string $status): string
{
    return match ($status) {
        'pending'    => 'gold',
        'confirmed'  => 'blue',
        'processing' => 'blue',
        'shipped'    => 'purple',
        'delivered'  => 'green',
        'cancelled'  => 'red',
        default      => 'gray',
    };
}

/** Badge color class for a payment status. */
function payment_status_color(string $status): string
{
    return match ($status) {
        'paid'       => 'green',
        'pending'    => 'gold',
        'unpaid'     => 'red',
        'refunded'   => 'purple',
        default      => 'gray',
    };
}

/** Badge color class for a payment method (used by the confirmation page). */
function payment_method_color(string $method): string
{
    return match (strtolower(trim((string) $method))) {
        'cod'      => 'blue',
        'card'     => 'green',
        'bank'     => 'gold',
        'paypal'   => 'purple',
        default    => 'gray',
    };
}

/** True when the request is an AJAX/fetch request. */
function is_ajax(): bool
{
    return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
        || (($_SERVER['HTTP_ACCEPT'] ?? '') !== '' && str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'));
}
/* ---------------------------------------------------------------------------
   Thumbnails: small WebP copies for cards/lists (originals stay untouched).
   uploads/thumbs/{width}/{md5(path)}.webp — made on upload and by
   scripts/make-thumbs.php; if one is missing the original is used.
--------------------------------------------------------------------------- */
const TC_THUMB_WIDTHS = [480, 900, 1600];

function tc_thumb_rel(string $path, int $w): string
{
    return 'uploads/thumbs/' . $w . '/' . md5(ltrim($path, '/')) . '.webp';
}

function thumb_url(?string $path, int $w = 480): string
{
    $path = trim((string) $path);
    if ($path === '' || preg_match('#^(https?:)?//#i', $path)) {
        return image_url($path);
    }
    $rel = tc_thumb_rel($path, $w);
    return is_file(__DIR__ . '/../' . $rel) ? url('/' . $rel) : image_url($path);
}

/** Create the thumbnail(s) for one stored image path. Returns how many were written. */
function tc_make_thumbs(string $path, bool $force = false): int
{
    $src = __DIR__ . '/../' . ltrim($path, '/');
    if (!is_file($src) || !function_exists('imagewebp')) return 0;
    $info = @getimagesize($src);
    if (!$info) return 0;
    [$sw, $sh] = $info;
    $made = 0;
    $img = null;
    foreach (TC_THUMB_WIDTHS as $w) {
        $dest = __DIR__ . '/../' . tc_thumb_rel($path, $w);
        if (!$force && is_file($dest)) continue;
        if ($img === null) {
            $img = match ($info['mime'] ?? '') {
                'image/jpeg' => @imagecreatefromjpeg($src),
                'image/png'  => @imagecreatefrompng($src),
                'image/webp' => @imagecreatefromwebp($src),
                default      => false,
            };
            if (!$img) return $made;
        }
        $tw = min($w, $sw);
        $th = (int) round($sh * $tw / $sw);
        $t = imagecreatetruecolor($tw, $th);
        imagealphablending($t, false);
        imagesavealpha($t, true);
        imagecopyresampled($t, $img, 0, 0, 0, 0, $tw, $th, $sw, $sh);
        @mkdir(dirname($dest), 0755, true);
        if (imagewebp($t, $dest, 74)) $made++;
        imagedestroy($t);
    }
    if ($img) imagedestroy($img);
    return $made;
}


/** Best-guess swatch colour for a colour name (falls back to the brand wine). */
function tc_swatch_hex(string $name): string
{
    static $map = [
        'black' => '#1a1a1a', 'white' => '#f4f4f4', 'ivory' => '#f6f0e1', 'cream' => '#f3e9d2',
        'kraft brown' => '#b08155', 'brown' => '#8a5a3b', 'beige' => '#d9c3a5', 'gold' => '#d4af37', 'silver' => '#c0c0c0',
        'blush pink' => '#e8a0b2', 'pink' => '#f2a7bd', 'baby pink' => '#f6c6d3', 'hot pink' => '#e0457b',
        'lilac' => '#b8a0d6', 'purple' => '#7b4fa0', 'lavender' => '#c7b8e6',
        'maroon' => '#801c30', 'red' => '#c8202f', 'wine' => '#6e1430', 'burgundy' => '#7a1f33',
        'sky blue' => '#96bee0', 'blue' => '#2f5fae', 'navy' => '#1f2f57', 'royal blue' => '#2a4fbf',
        'green' => '#3f7d4a', 'mint' => '#a8dcc0', 'sage' => '#a3b18a', 'emerald' => '#1f7a55', 'pistachio' => '#b5cf8f',
        'yellow' => '#f2cf3c', 'mustard' => '#d0a32a', 'orange' => '#ea7a2a', 'peach' => '#f6b99a', 'grey' => '#9a9a9a', 'gray' => '#9a9a9a',
    ];
    $k = strtolower(trim($name));
    if (isset($map[$k])) return $map[$k];
    foreach ($map as $n => $hex) { if (str_contains($k, $n)) return $hex; }
    return '#882038';
}

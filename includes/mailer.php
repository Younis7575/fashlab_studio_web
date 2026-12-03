<?php
/**
 * Transactional email (order confirmations). Uses the host's PHP mail()
 * (Hostinger delivers it for the domain), sent from no-reply@ with
 * replies going to the official info@ address.
 */

declare(strict_types=1);

function tc_mail_from(): string   { return setting('mail_from', 'no-reply@fashlabstudio.com'); }
function tc_official_email(): string { return setting('store_email', 'info@fashlabstudio.com'); }

/** Send one HTML email. Never throws; returns whether the host accepted it. */
function tc_send_mail(string $to, string $subject, string $html): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !function_exists('mail')) {
        return false;
    }
    $store = setting('store_name', 'Fashlab Studio');
    $from  = tc_mail_from();
    $headers = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'From: =?UTF-8?B?' . base64_encode($store) . '?= <' . $from . '>',
        'Reply-To: ' . tc_official_email(),
        'X-Mailer: FashlabStudio',
    ]);
    try {
        // base64 keeps every line under the 998-char SMTP limit (long HTML lines get mail dropped).
        $subj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        return @mail($to, $subj, chunk_split(base64_encode($html), 76, "\r\n"), $headers, '-f' . $from);
    } catch (Throwable $e) {
        error_log('[mailer] ' . $e->getMessage());
        return false;
    }
}

/** Absolute https URL for a stored product image (emails need full URLs). */
function tc_mail_image(?string $path): string
{
    $u = image_url((string) $path);
    if ($u === '') return '';
    return preg_match('#^https?://#i', $u) ? $u : 'https://fashlabstudio.com/' . ltrim($u, '/');
}

/** Customer order confirmation (+ a copy to the store). Safe to call for any order. */
function tc_send_order_confirmation(string $orderNumber): void
{
    $order = order_by_number($orderNumber);
    if (!$order) return;

    $stmt = db()->prepare(
        'SELECT oi.product_name, oi.variant_label, oi.quantity, oi.price, oi.subtotal,
                (SELECT pi.image FROM product_images pi WHERE pi.product_id = oi.product_id
                  ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS image
           FROM order_items oi WHERE oi.order_id = ? ORDER BY oi.id'
    );
    $stmt->execute([(int) $order['id']]);
    $items = $stmt->fetchAll();

    $html = tc_order_email_html($order, $items);
    tc_send_mail((string) $order['customer_email'], 'Order confirmed ✓ ' . $order['order_number'] . ' | Fashlab Studio', $html);
    tc_send_mail(tc_official_email(), 'New order ' . $order['order_number'] . ' — ' . money((float) $order['total']), $html);
}

/** Email-client-safe HTML (tables + inline styles; works in Gmail, Outlook, Apple Mail). */
function tc_order_email_html(array $order, array $items): string
{
    $e    = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $site = 'https://fashlabstudio.com';
    $wine = '#6e1430'; $gold = '#c9a45c'; $ink = '#1c1a19'; $muted = '#7a716b'; $line = '#eee6dc';
    $font = "font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;";
    $serif = "font-family:Georgia,'Times New Roman',serif;";
    $isJazz = (string) $order['payment_method'] === 'jazzcash';
    $first = trim(explode(' ', (string) $order['customer_name'])[0] ?? '');
    try {
        $dt = new DateTime((string) ($order['created_at'] ?? 'now'), new DateTimeZone(date_default_timezone_get()));
        $date = $dt->setTimezone(new DateTimeZone('Asia/Karachi'))->format('d M Y, g:i A');
    } catch (Throwable $e) { $date = date('d M Y'); }

    $rows = '';
    foreach ($items as $it) {
        $img = tc_mail_image($it['image'] ?? '');
        $thumb = $img !== ''
            ? '<img src="' . $e($img) . '" width="72" height="88" alt="" style="display:block;width:72px;height:88px;object-fit:cover;border-radius:10px;border:0;background:#f3ede6">'
            : '<div style="width:72px;height:88px;border-radius:10px;background:#f3ede6"></div>';
        $rows .= '<tr>'
            . '<td width="84" valign="top" style="padding:14px 0;border-bottom:1px solid ' . $line . '">' . $thumb . '</td>'
            . '<td valign="top" style="padding:14px 12px 14px 0;border-bottom:1px solid ' . $line . ';' . $font . '">'
            . '<div style="font-size:15px;font-weight:bold;color:' . $ink . ';line-height:1.35">' . $e($it['product_name']) . '</div>'
            . ($it['variant_label'] ? '<div style="font-size:12px;color:' . $muted . ';margin-top:4px">' . $e($it['variant_label']) . '</div>' : '')
            . '<div style="font-size:12px;color:' . $muted . ';margin-top:6px">Qty ' . (int) $it['quantity'] . ' &nbsp;·&nbsp; ' . $e(money((float) $it['price'])) . ' each</div></td>'
            . '<td valign="top" align="right" style="padding:14px 0;border-bottom:1px solid ' . $line . ';' . $font . 'font-size:15px;font-weight:bold;color:' . $ink . ';white-space:nowrap">'
            . $e(money((float) $it['subtotal'])) . '</td></tr>';
    }

    $sum = static function (string $label, string $value, string $style = '') use ($font, $muted) {
        return '<tr><td style="padding:5px 0;' . $font . 'font-size:14px;color:' . $muted . ';' . $style . '">' . $label . '</td>'
             . '<td align="right" style="padding:5px 0;' . $font . 'font-size:14px;color:' . $muted . ';' . $style . '">' . $value . '</td></tr>';
    };
    $totals = $sum('Subtotal', $e(money((float) ($order['subtotal'] ?? 0))))
        . $sum('Delivery', (float) $order['shipping_fee'] > 0 ? $e(money((float) $order['shipping_fee'])) : 'FREE')
        . ((float) $order['discount'] > 0 ? $sum('Discount', '−' . $e(money((float) $order['discount'])), 'color:#2f7a51') : '')
        . '<tr><td style="padding:14px 0 0;border-top:2px solid ' . $ink . ';' . $font . 'font-size:16px;font-weight:bold;color:' . $ink . '">Total</td>'
        . '<td align="right" style="padding:14px 0 0;border-top:2px solid ' . $ink . ';' . $serif . 'font-size:24px;font-weight:bold;color:' . $wine . '">' . $e(money((float) $order['total'])) . '</td></tr>';

    $step = static function (string $n, string $label, bool $on) use ($font, $wine, $gold) {
        $bg = $on ? $wine : '#e9e1d7'; $fg = $on ? '#fff' : '#9a8f86';
        return '<td align="center" width="25%" style="' . $font . '">'
            . '<div style="width:30px;height:30px;line-height:30px;border-radius:15px;background:' . $bg . ';color:' . $fg . ';font-size:13px;font-weight:bold;margin:0 auto">' . $n . '</div>'
            . '<div style="font-size:11px;color:' . ($on ? $wine : '#9a8f86') . ';margin-top:6px;font-weight:' . ($on ? 'bold' : 'normal') . '">' . $label . '</div></td>';
    };

    $payNote = $isJazz
        ? '<b>JazzCash</b><br><span style="color:' . $muted . '">We are verifying your payment. You will hear from us shortly.</span>'
        : '<b>Cash on Delivery</b><br><span style="color:' . $muted . '">Please keep ' . $e(money((float) $order['total'])) . ' ready at delivery.</span>';

    $box = static function (string $title, string $body) use ($font, $muted, $ink) {
        return '<div style="font-size:11px;letter-spacing:2px;color:' . $muted . ';text-transform:uppercase;margin-bottom:8px;' . $font . '">' . $title . '</div>'
             . '<div style="font-size:14px;line-height:1.6;color:' . $ink . ';' . $font . '">' . $body . '</div>';
    };

    return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="color-scheme" content="light"><title>Order confirmed</title></head>'
        . '<body style="margin:0;padding:0;background:#f4efe8">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0">Thank you ' . $e($first) . '! Your order ' . $e($order['order_number']) . ' is confirmed.</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4efe8"><tr><td align="center" style="padding:28px 12px">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px">'

        // brand bar
        . '<tr><td align="center" style="padding:0 0 18px;' . $serif . 'font-size:26px;letter-spacing:6px;color:' . $wine . '">FASHLAB<span style="color:' . $gold . '"> STUDIO</span>'
        . '<div style="' . $font . 'font-size:10px;letter-spacing:4px;color:' . $muted . ';margin-top:4px">GIFTS · FASHION · CUSTOM</div></td></tr>'

        // card
        . '<tr><td style="background:#ffffff;border-radius:18px;overflow:hidden;box-shadow:0 6px 24px rgba(60,30,20,.08)">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">'

        // hero
        . '<tr><td align="center" style="background:' . $wine . ';background-image:linear-gradient(135deg,#7d1838,#4f0d22);padding:38px 28px 34px">'
        . '<div style="width:56px;height:56px;line-height:56px;border-radius:28px;background:' . $gold . ';color:#fff;font-size:28px;margin:0 auto 14px;' . $font . '">&#10003;</div>'
        . '<div style="' . $serif . 'font-size:28px;color:#fff;line-height:1.25">Thank you, ' . $e($first ?: 'there') . '!</div>'
        . '<div style="' . $font . 'font-size:15px;color:#f1dfe4;margin-top:8px">Your order has been placed successfully.</div>'
        . '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:22px auto 0"><tr><td style="border:1px solid rgba(233,201,122,.6);border-radius:30px;padding:9px 20px;' . $font . 'font-size:13px;color:#e9c97a;letter-spacing:1px">'
        . 'ORDER&nbsp; <b style="color:#fff">' . $e($order['order_number']) . '</b> &nbsp;·&nbsp; ' . $e($date) . '</td></tr></table>'
        . '</td></tr>'

        // progress
        . '<tr><td style="padding:26px 22px 8px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
        . $step('1', 'Placed', true) . $step('2', 'Confirmed', false) . $step('3', 'Shipped', false) . $step('4', 'Delivered', false)
        . '</tr></table></td></tr>'
        . '<tr><td style="padding:10px 32px 0;' . $font . 'font-size:14px;line-height:1.6;color:' . $muted . ';text-align:center">'
        . 'Our team will call you on <b style="color:' . $ink . '">' . $e($order['customer_phone']) . '</b> to confirm, then your gift will be carefully packed and dispatched.</td></tr>'

        // items
        . '<tr><td style="padding:26px 32px 0"><div style="' . $font . 'font-size:11px;letter-spacing:2px;color:' . $muted . ';text-transform:uppercase">Order summary</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $rows . '</table>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:12px">' . $totals . '</table></td></tr>'

        // details
        . '<tr><td style="padding:28px 32px 0"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#faf6f1;border-radius:14px"><tr>'
        . '<td valign="top" width="50%" style="padding:18px 20px">' . $box('Delivery to', '<b>' . $e($order['customer_name']) . '</b><br>' . $e($order['shipping_address']) . '<br>' . $e($order['city'])) . '</td>'
        . '<td valign="top" width="50%" style="padding:18px 20px;border-left:1px solid ' . $line . '">' . $box('Payment', $payNote) . '</td>'
        . '</tr></table></td></tr>'

        // cta
        . '<tr><td align="center" style="padding:30px 32px 10px">'
        . '<a href="' . $site . '/track-order.php" style="display:inline-block;background:' . $wine . ';color:#fff;text-decoration:none;' . $font . 'font-size:15px;font-weight:bold;padding:15px 34px;border-radius:30px">Track your order &rarr;</a>'
        . '<div style="margin-top:14px;' . $font . 'font-size:13px"><a href="' . $site . '/shop.php" style="color:' . $wine . ';text-decoration:underline">Continue shopping</a></div></td></tr>'

        // help
        . '<tr><td style="padding:24px 32px 32px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid ' . $line . '"><tr>'
        . '<td style="padding-top:20px;' . $font . 'font-size:13px;line-height:1.6;color:' . $muted . ';text-align:center">'
        . 'Need help? Just reply to this email or write to <a href="mailto:' . $e(tc_official_email()) . '" style="color:' . $wine . '">' . $e(tc_official_email()) . '</a>'
        . '</td></tr></table></td></tr>'
        . '</table></td></tr>'

        // footer
        . '<tr><td align="center" style="padding:24px 12px 0;' . $font . 'font-size:12px;line-height:1.7;color:' . $muted . '">'
        . '<a href="https://www.facebook.com/profile.php?id=61596886535964" style="color:' . $wine . ';text-decoration:none">Facebook</a> &nbsp;·&nbsp; '
        . '<a href="https://www.linkedin.com/company/fashlabstudio" style="color:' . $wine . ';text-decoration:none">LinkedIn</a> &nbsp;·&nbsp; '
        . '<a href="' . $site . '" style="color:' . $wine . ';text-decoration:none">fashlabstudio.com</a><br>'
        . '🚚 Delivery across Pakistan &nbsp;·&nbsp; Cash on Delivery &amp; JazzCash<br>'
        . '<span style="color:#a89d94">© ' . date('Y') . ' Fashlab Studio, Islamabad. You received this because you placed an order with us.</span></td></tr>'
        . '</table></td></tr></table></body></html>';
}

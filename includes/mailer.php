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
        'From: ' . mb_encode_mimeheader($store) . ' <' . $from . '>',
        'Reply-To: ' . tc_official_email(),
        'X-Mailer: FashlabStudio',
    ]);
    try {
        return @mail($to, mb_encode_mimeheader($subject), $html, $headers, '-f' . $from);
    } catch (Throwable $e) {
        error_log('[mailer] ' . $e->getMessage());
        return false;
    }
}

/** Customer order confirmation (+ a copy to the store). Safe to call for any order. */
function tc_send_order_confirmation(string $orderNumber): void
{
    $order = order_by_number($orderNumber);
    if (!$order) return;

    $stmt = db()->prepare('SELECT product_name, variant_label, quantity, price, subtotal FROM order_items WHERE order_id = ? ORDER BY id');
    $stmt->execute([(int) $order['id']]);
    $items = $stmt->fetchAll();

    $esc  = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $site = 'https://fashlabstudio.com';
    $pay  = (string) $order['payment_method'] === 'jazzcash'
        ? 'JazzCash (confirmed after we verify your payment)'
        : 'Cash on Delivery';

    $rows = '';
    foreach ($items as $it) {
        $rows .= '<tr><td style="padding:10px 0;border-bottom:1px solid #eee">' . $esc($it['product_name'])
            . ($it['variant_label'] ? '<br><span style="color:#888;font-size:12px">' . $esc($it['variant_label']) . '</span>' : '')
            . ' × ' . (int) $it['quantity'] . '</td><td style="padding:10px 0;border-bottom:1px solid #eee;text-align:right">'
            . $esc(money((float) $it['subtotal'])) . '</td></tr>';
    }

    $html = '<!doctype html><html><body style="margin:0;background:#f8f5f1;font-family:Arial,Helvetica,sans-serif;color:#1c1a19">'
        . '<table width="100%" cellpadding="0" cellspacing="0" style="background:#f8f5f1;padding:24px 0"><tr><td align="center">'
        . '<table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fff;border-radius:14px;overflow:hidden">'
        . '<tr><td style="background:#6e1430;padding:22px 28px;color:#fff"><div style="font-size:12px;letter-spacing:3px;color:#e9c97a">FASHLAB STUDIO</div>'
        . '<div style="font-size:22px;font-weight:bold;margin-top:6px">Thank you for your order!</div></td></tr>'
        . '<tr><td style="padding:24px 28px">'
        . '<p style="margin:0 0 14px">Hi ' . $esc($order['customer_name']) . ', we have received your order and will contact you shortly to confirm delivery.</p>'
        . '<p style="margin:0 0 18px;font-size:15px"><b>Order number:</b> ' . $esc($order['order_number']) . '</p>'
        . '<table width="100%" cellpadding="0" cellspacing="0" style="font-size:14px">' . $rows
        . '<tr><td style="padding:8px 0;color:#666">Delivery</td><td style="padding:8px 0;text-align:right;color:#666">' . $esc(money((float) $order['shipping_fee'])) . '</td></tr>'
        . ((float) $order['discount'] > 0 ? '<tr><td style="padding:4px 0;color:#2f7a51">Discount</td><td style="text-align:right;color:#2f7a51">−' . $esc(money((float) $order['discount'])) . '</td></tr>' : '')
        . '<tr><td style="padding:12px 0;font-size:16px"><b>Total</b></td><td style="padding:12px 0;text-align:right;font-size:16px;color:#6e1430"><b>' . $esc(money((float) $order['total'])) . '</b></td></tr></table>'
        . '<p style="margin:16px 0 4px"><b>Payment:</b> ' . $esc($pay) . '</p>'
        . '<p style="margin:0 0 4px"><b>Deliver to:</b> ' . $esc($order['shipping_address']) . ', ' . $esc($order['city']) . '</p>'
        . '<p style="margin:0 0 22px"><b>Phone:</b> ' . $esc($order['customer_phone']) . '</p>'
        . '<a href="' . $site . '/track-order.php" style="display:inline-block;background:#6e1430;color:#fff;text-decoration:none;padding:12px 22px;border-radius:24px">Track your order</a>'
        . '<p style="margin:24px 0 0;font-size:13px;color:#777">Questions? Reply to this email or write to ' . $esc(tc_official_email()) . '.</p>'
        . '</td></tr><tr><td style="background:#f3ede6;padding:14px 28px;font-size:12px;color:#777;text-align:center">'
        . 'Fashlab Studio · <a href="' . $site . '" style="color:#6e1430">fashlabstudio.com</a> · Cash on Delivery & JazzCash across Pakistan</td></tr>'
        . '</table></td></tr></table></body></html>';

    tc_send_mail((string) $order['customer_email'], 'Order confirmed — ' . $order['order_number'] . ' | Fashlab Studio', $html);
    tc_send_mail(tc_official_email(), 'New order ' . $order['order_number'] . ' — ' . money((float) $order['total']), $html);
}

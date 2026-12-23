<?php
/**
 * Order Confirmation Mailer
 * Call sendOrderConfirmationEmail() after a successful order is created.
 */

require_once __DIR__ . '/mailer_config.php';
use PHPMailer\PHPMailer\Exception;

/**
 * Send an order confirmation email to the customer.
 *
 * @param string $toEmail       Customer email address
 * @param string $toName        Customer full name
 * @param int    $orderId       The newly created order ID
 * @param float  $orderTotal    Total amount in KES
 * @param array  $orderItems    Decoded array of order items
 * @param string $address       Delivery address
 * @param string $paymentMethod e.g. "Cash on Delivery" or "Paystack"
 * @return bool  true on success, false on failure
 */
function sendOrderConfirmationEmail(
    string $toEmail,
    string $toName,
    int    $orderId,
    float  $orderTotal,
    array  $orderItems,
    string $address,
    string $paymentMethod
): bool {
    if (empty($toEmail)) {
        error_log('[OrderMailer] No customer email — skipping confirmation email.');
        return false;
    }

    // ── Build items table rows ────────────────────────────────────────
    $itemRows = '';
    foreach ($orderItems as $item) {
        $name     = htmlspecialchars($item['product_name'] ?? $item['name'] ?? 'Product');
        $qty      = intval($item['quantity'] ?? 1);
        $price    = number_format(floatval($item['price'] ?? 0), 2);
        $size     = htmlspecialchars($item['size'] ?? '');
        $color    = htmlspecialchars($item['color'] ?? '');
        $subtotal = number_format(floatval($item['price'] ?? 0) * $qty, 2);

        $meta = [];
        if ($size)  $meta[] = "Size: $size";
        if ($color) $meta[] = "Color: $color";
        $metaStr = $meta ? '<br><small style="color:#888;">' . implode(' | ', $meta) . '</small>' : '';

        $itemRows .= "
        <tr>
            <td style='padding:10px 8px;border-bottom:1px solid #222;'>$name$metaStr</td>
            <td style='padding:10px 8px;border-bottom:1px solid #222;text-align:center;'>$qty</td>
            <td style='padding:10px 8px;border-bottom:1px solid #222;text-align:right;'>Ksh $price</td>
            <td style='padding:10px 8px;border-bottom:1px solid #222;text-align:right;'>Ksh $subtotal</td>
        </tr>";
    }

    $addressFormatted = nl2br(htmlspecialchars($address));
    $totalFormatted   = number_format($orderTotal, 2);
    $nameEsc          = htmlspecialchars($toName);
    $paymentEsc       = htmlspecialchars($paymentMethod);

    // ── HTML Email Body ───────────────────────────────────────────────
    $htmlBody = "
    <div style='font-family:Arial,sans-serif;max-width:620px;margin:0 auto;background:#000;color:#f4f4f4;padding:0;border-radius:10px;overflow:hidden;'>
        <div style='background:#111;padding:28px 30px;text-align:center;border-bottom:2px solid #00d2ff;'>
            <h1 style='color:#00d2ff;font-size:2rem;margin:0;letter-spacing:4px;'>ROYALS</h1>
            <p style='color:#888;font-size:0.85rem;margin:6px 0 0;'>Premium Footwear</p>
        </div>
        <div style='padding:30px;'>
            <h2 style='color:#fff;font-size:1.2rem;margin-top:0;'>Order Confirmation &#9989;</h2>
            <p style='color:#ccc;'>Hi <strong>$nameEsc</strong>, thank you for your order! We have received it and will process it shortly.</p>
            <table style='width:100%;margin:20px 0;font-size:0.9rem;'>
                <tr>
                    <td style='color:#888;padding:4px 0;'>Order ID</td>
                    <td style='color:#00d2ff;font-weight:bold;text-align:right;'>#$orderId</td>
                </tr>
                <tr>
                    <td style='color:#888;padding:4px 0;'>Payment Method</td>
                    <td style='color:#fff;text-align:right;'>$paymentEsc</td>
                </tr>
                <tr>
                    <td style='color:#888;padding:4px 0;'>Delivery Address</td>
                    <td style='color:#fff;text-align:right;'>$addressFormatted</td>
                </tr>
            </table>
            <table style='width:100%;border-collapse:collapse;font-size:0.88rem;margin-bottom:20px;'>
                <thead>
                    <tr style='background:#1a1a1a;'>
                        <th style='padding:10px 8px;text-align:left;color:#00d2ff;'>Product</th>
                        <th style='padding:10px 8px;text-align:center;color:#00d2ff;'>Qty</th>
                        <th style='padding:10px 8px;text-align:right;color:#00d2ff;'>Price</th>
                        <th style='padding:10px 8px;text-align:right;color:#00d2ff;'>Subtotal</th>
                    </tr>
                </thead>
                <tbody>$itemRows</tbody>
                <tfoot>
                    <tr>
                        <td colspan='3' style='padding:12px 8px;text-align:right;color:#888;font-weight:bold;'>Total</td>
                        <td style='padding:12px 8px;text-align:right;color:#00d2ff;font-size:1.1rem;font-weight:bold;'>Ksh $totalFormatted</td>
                    </tr>
                </tfoot>
            </table>
            <p style='color:#aaa;font-size:0.88rem;'>Questions? Reply to this email or reach us at <a href='mailto:info@royals.co.ke' style='color:#00d2ff;'>info@royals.co.ke</a>.</p>
        </div>
        <div style='background:#111;padding:16px 30px;text-align:center;border-top:1px solid #222;'>
            <p style='color:#555;font-size:0.78rem;margin:0;'>
                Royals Co. &nbsp;|&nbsp; <a href='https://royals.co.ke' style='color:#00d2ff;'>royals.co.ke</a>
            </p>
        </div>
    </div>";

    // ── Plain-text fallback ───────────────────────────────────────────
    $plainText = "ROYALS - Order Confirmation\n\n"
               . "Hi $toName,\n\n"
               . "Thank you for your order!\n\n"
               . "Order ID    : #$orderId\n"
               . "Payment     : $paymentMethod\n"
               . "Total       : Ksh $totalFormatted\n"
               . "Deliver to  : $address\n\n"
               . "Questions? Email us at info@royals.co.ke\n\n"
               . "royals.co.ke";

    // ── Send ──────────────────────────────────────────────────────────
    try {
        $mail = createMailer();
        $mail->addAddress($toEmail, $toName);
        $mail->Subject = "Order Confirmed #$orderId - Royals";
        $mail->Body    = $htmlBody;
        $mail->AltBody = $plainText;
        $mail->send();
        error_log("[OrderMailer] Confirmation email sent to $toEmail for order #$orderId");
        return true;
    } catch (Exception $e) {
        error_log("[OrderMailer] Failed to send confirmation to $toEmail: " . $mail->ErrorInfo);
        return false;
    }
}

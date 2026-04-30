<?php

function tc_send_order_confirmation_email($toEmail, $customerName, $orderId, $orderSummaryText, $totalText, $addressText)
{
    $toEmail = trim((string)$toEmail);
    if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $cfg = require __DIR__ . '/email_config.php';
    $fromEmail = isset($cfg['from_email']) ? (string)$cfg['from_email'] : 'no-reply@trimurti.local';
    $fromName = isset($cfg['from_name']) ? (string)$cfg['from_name'] : 'Trimurti Construction';
    $replyTo = isset($cfg['reply_to']) ? (string)$cfg['reply_to'] : $fromEmail;

    $subject = "Order Confirmed - {$orderId}";

    $safeName = htmlspecialchars((string)$customerName, ENT_QUOTES, 'UTF-8');
    $safeOrderId = htmlspecialchars((string)$orderId, ENT_QUOTES, 'UTF-8');
    $safeSummary = htmlspecialchars((string)$orderSummaryText, ENT_QUOTES, 'UTF-8');
    $safeTotal = htmlspecialchars((string)$totalText, ENT_QUOTES, 'UTF-8');
    $safeAddress = htmlspecialchars((string)$addressText, ENT_QUOTES, 'UTF-8');

    $html = "
      <div style=\"font-family: Arial, sans-serif; background:#f6f7fb; padding:24px;\">
        <div style=\"max-width:640px; margin:0 auto; background:#ffffff; border:1px solid #e5e7eb; border-radius:12px; overflow:hidden;\">
          <div style=\"padding:18px 22px; background:#111827; color:#fff;\">
            <div style=\"font-size:18px; font-weight:700; letter-spacing:1px;\">TRIMURTI CONSTRUCTION</div>
            <div style=\"font-size:12px; opacity:0.85; margin-top:4px;\">Your order has been confirmed</div>
          </div>
          <div style=\"padding:22px;\">
            <p style=\"margin:0 0 12px; color:#111827;\">Hi <strong>{$safeName}</strong>,</p>
            <p style=\"margin:0 0 16px; color:#374151;\">Thank you for your order. We have received it and started processing.</p>
            <div style=\"padding:14px 16px; background:#f9fafb; border:1px solid #e5e7eb; border-radius:10px;\">
              <div style=\"color:#111827; font-weight:700;\">Order ID: {$safeOrderId}</div>
              <div style=\"margin-top:10px; color:#374151;\"><strong>Items:</strong><br>{$safeSummary}</div>
              <div style=\"margin-top:10px; color:#374151;\"><strong>Total:</strong> {$safeTotal}</div>
              <div style=\"margin-top:10px; color:#374151;\"><strong>Delivery Address:</strong><br>{$safeAddress}</div>
            </div>
            <p style=\"margin:16px 0 0; color:#6b7280; font-size:12px;\">If you have questions, reply to this email.</p>
          </div>
        </div>
      </div>
    ";

    $headers = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-type: text/html; charset=utf-8';
    $headers[] = 'From: ' . sprintf('"%s" <%s>', addslashes($fromName), $fromEmail);
    $headers[] = 'Reply-To: ' . $replyTo;

    return mail($toEmail, $subject, $html, implode("\r\n", $headers));
}


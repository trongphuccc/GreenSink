<?php
/**
 * Trang mô phỏng cổng thanh toán (độc lập theme). Biến: $data từ PaymentMockController::render().
 * Ghi rõ "mô phỏng" để không bị nhầm là cổng thật.
 */
defined('ABSPATH') || exit;

/** @var array{order:\WC_Order,brand:string,txn:string,amount:int,pending:bool,action:string,signature:callable} $data */
$order   = $data['order'];
$buttons = [
    'success'   => ['Thanh toán thành công', 'gs-pm-btn gs-pm-btn--ok'],
    'failed'    => ['Thanh toán thất bại', 'gs-pm-btn'],
    'cancelled' => ['Hủy giao dịch', 'gs-pm-btn gs-pm-btn--ghost'],
];
?><!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html($data['brand']); ?> (mô phỏng) – Đơn #<?php echo esc_html($order->get_order_number()); ?></title>
<style>
  :root { --stone:#0D100F; --porcelain:#F6F5F0; --mist:#ECEAE4; --moss:#1F4E46; --soft:#5C615E; --line:rgb(13 16 15 / .12); --danger:#A23B2A; }
  * { box-sizing: border-box; }
  body { margin:0; min-height:100vh; display:grid; place-items:center; background:var(--mist); color:var(--stone);
         font: 16px/1.6 "Be Vietnam Pro", system-ui, -apple-system, "Segoe UI", sans-serif; padding:24px; }
  main { width:min(30rem,100%); background:var(--porcelain); border:1px solid var(--line); padding:32px; }
  .gs-pm-flag { display:inline-block; font-size:.75rem; letter-spacing:.08em; text-transform:uppercase; color:#8A5A00; border:1px solid currentColor; padding:2px 8px; margin:0 0 16px; }
  h1 { font-size:1.5rem; line-height:1.2; margin:0 0 4px; letter-spacing:-.02em; }
  .gs-pm-title { display:flex; align-items:center; gap:12px; }
  p.sub { margin:0 0 24px; color:var(--soft); }
  dl { margin:0 0 24px; border-top:1px solid var(--line); }
  dl div { display:flex; justify-content:space-between; gap:16px; padding:12px 0; border-bottom:1px solid var(--line); }
  dt { color:var(--soft); } dd { margin:0; font-weight:600; font-variant-numeric:tabular-nums; text-align:right; word-break:break-all; }
  dd.amount { font-size:1.375rem; color:var(--moss); }
  form { margin:0 0 10px; }
  .gs-pm-btn { width:100%; min-height:48px; border-radius:999px; border:1px solid var(--stone); background:transparent; color:var(--stone);
               font:inherit; font-weight:600; cursor:pointer; transition:transform .15s cubic-bezier(.23,1,.32,1), background-color .15s; }
  .gs-pm-btn:active { transform:scale(.97); }
  .gs-pm-btn--ok { background:var(--moss); border-color:var(--moss); color:#fff; }
  .gs-pm-btn--ghost { border-color:transparent; color:var(--danger); }
  .gs-pm-btn:focus-visible { outline:2px solid var(--moss); outline-offset:2px; }
  .note { font-size:.875rem; color:var(--soft); margin:16px 0 0; }
  .done { padding:16px; background:var(--mist); margin:0 0 16px; }
</style>
</head>
<body>
<main>
  <p class="gs-pm-flag">Môi trường mô phỏng · không trừ tiền thật</p>
  <h1 class="gs-pm-title"><?php echo \GreenSink\Booking\Gateways\Icons::img($order->get_payment_method(), 32); // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape trong Icons::img ?><span><?php echo esc_html($data['brand']); ?></span></h1>
  <p class="sub">Đơn vị nhận tiền: GreenSink (demo)</p>
  <dl>
    <div><dt>Mã đơn hàng</dt><dd>#<?php echo esc_html($order->get_order_number()); ?></dd></div>
    <div><dt>Mã giao dịch</dt><dd><?php echo esc_html($data['txn']); ?></dd></div>
    <div><dt>Số tiền</dt><dd class="amount"><?php echo esc_html(number_format($data['amount'], 0, ',', '.')); ?> ₫</dd></div>
  </dl>
  <?php if ($data['pending']) : ?>
    <?php foreach ($buttons as $result => [$label, $class]) : ?>
      <form method="post" action="<?php echo esc_url($data['action']); ?>">
        <input type="hidden" name="result" value="<?php echo esc_attr($result); ?>">
        <input type="hidden" name="txn" value="<?php echo esc_attr($data['txn']); ?>">
        <input type="hidden" name="amount" value="<?php echo esc_attr((string) $data['amount']); ?>">
        <input type="hidden" name="sig" value="<?php echo esc_attr(($data['signature'])($result)); ?>">
        <button type="submit" class="<?php echo esc_attr($class); ?>"><?php echo esc_html($label); ?></button>
      </form>
    <?php endforeach; ?>
    <p class="note">Kết quả được gửi về cửa hàng kèm chữ ký HMAC-SHA256; cửa hàng chỉ ghi nhận khi chữ ký, mã giao dịch và số tiền khớp với đơn.</p>
  <?php else : ?>
    <p class="done">Giao dịch của đơn này đã được xử lý (trạng thái: <?php echo esc_html(wc_get_order_status_name($order->get_status())); ?>).</p>
    <a class="gs-pm-btn gs-pm-btn--ok" style="display:grid;place-items:center;text-decoration:none" href="<?php echo esc_url($order->is_paid() ? $order->get_checkout_order_received_url() : wc_get_cart_url()); ?>">Quay lại cửa hàng</a>
  <?php endif; ?>
</main>
</body>
</html>

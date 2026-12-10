<?php
/** GreenSink › Tổng quan (E-09). Biến: $k từ DashboardService::kpis(). */
defined('ABSPATH') || exit;

use GreenSink\Booking\Models\Appointment;

$appts = admin_url('admin.php?page=gs-appointments');
$today = current_time('Y-m-d');
$cards = [
    ['Lịch hôm nay', $k['today'], add_query_arg(['date_from' => $today, 'date_to' => $today], $appts), 'ok'],
    ['Lịch chờ xác nhận', $k['pending'], add_query_arg('status', 'pending', $appts), $k['pending'] ? 'warn' : 'ok'],
    ['Đơn chờ đối soát chuyển khoản', $k['bacs'], current_user_can('edit_shop_orders') ? admin_url('admin.php?page=wc-orders&status=wc-on-hold') : '#', $k['bacs'] ? 'warn' : 'ok'],
    ['Sản phẩm sắp hết hàng (≤ 3)', $k['lowStock'], '#gs-low', $k['lowStock'] ? 'warn' : 'ok'],
];
?>
<div class="wrap">
  <h1>Tổng quan vận hành</h1>
  <p class="description">Số liệu đọc trực tiếp từ cơ sở dữ liệu lúc <?php echo esc_html(current_time('H:i d/m/Y')); ?>.</p>
  <div class="gs-kpis">
    <?php foreach ($cards as [$label, $n, $url, $tone]) : ?>
      <a class="gs-kpi gs-kpi--<?php echo esc_attr($tone); ?>" href="<?php echo esc_url($url); ?>">
        <?php echo esc_html($label); ?><span class="gs-kpi__n"><?php echo esc_html((string) $n); ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="gs-two">
    <div class="gs-panel">
      <h2>Lịch chờ xác nhận sắp tới</h2>
      <?php if (!$k['upcoming']) : ?>
        <p>Không có lịch nào đang chờ xác nhận.</p>
      <?php else : ?>
        <table class="widefat striped">
          <thead><tr><th>Mã</th><th>Ngày giờ</th><th>Loại</th><th>Khách</th></tr></thead>
          <tbody>
          <?php foreach ($k['upcoming'] as $a) : ?>
            <tr>
              <td><a href="<?php echo esc_url(add_query_arg('id', $a['id'], $appts)); ?>"><?php echo esc_html($a['booking_code']); ?></a></td>
              <td><?php echo esc_html(mysql2date('d/m', $a['appt_date']) . ' ' . substr($a['slot_start'], 0, 5)); ?></td>
              <td><?php echo esc_html(Appointment::TYPES[$a['appt_type']] ?? $a['appt_type']); ?></td>
              <td><?php echo esc_html($a['customer_name']); ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="gs-panel" id="gs-low">
      <h2>Sản phẩm sắp hết hàng</h2>
      <?php if (!$k['lowItems']) : ?>
        <p>Không có sản phẩm nào còn từ 3 trở xuống.</p>
      <?php else : ?>
        <table class="widefat striped">
          <thead><tr><th>Sản phẩm / biến thể</th><th>SKU</th><th style="text-align:right">Tồn</th></tr></thead>
          <tbody>
          <?php foreach ($k['lowItems'] as $p) : ?>
            <tr>
              <td><?php if ($p['edit']) : ?><a href="<?php echo esc_url($p['edit']); ?>"><?php echo esc_html($p['name']); ?></a><?php else : echo esc_html($p['name']); endif; ?></td>
              <td><code><?php echo esc_html($p['sku']); ?></code></td>
              <td style="text-align:right;font-variant-numeric:tabular-nums;<?php echo $p['qty'] === 0 ? 'color:#A23B2A' : 'color:#8A5A00'; ?>"><?php echo esc_html($p['qty'] === 0 ? 'Hết' : (string) $p['qty']); ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="gs-panel">
      <h2>Đơn chờ đối soát chuyển khoản</h2>
      <?php if (!$k['bacsOrders']) : ?>
        <p>Không có đơn chuyển khoản nào đang chờ.</p>
      <?php else : ?>
        <table class="widefat striped">
          <thead><tr><th>Đơn</th><th>Ngày</th><th style="text-align:right">Số tiền</th></tr></thead>
          <tbody>
          <?php foreach ($k['bacsOrders'] as $o) : ?>
            <tr>
              <td><a href="<?php echo esc_url($o['edit']); ?>">#<?php echo esc_html($o['number']); ?></a></td>
              <td><?php echo esc_html((string) $o['date']); ?></td>
              <td style="text-align:right"><?php echo wp_kses_post(wc_price($o['total'])); ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <?php if (isset($k['fallback'])) : ?>
      <div class="gs-panel">
        <h2>Câu hỏi chatbot chưa trả lời được <span class="count">(<?php echo esc_html((string) $k['fallback']); ?> trong 7 ngày)</span></h2>
        <?php if (!$k['fallbackItems']) : ?>
          <p>Chưa có câu hỏi nào rơi vào nhánh dự phòng.</p>
        <?php else : ?>
          <ul>
            <?php foreach ($k['fallbackItems'] as $c) : ?>
              <li><?php echo esc_html($c['message']); ?> <span class="description">(<?php echo esc_html(mysql2date('d/m H:i', $c['created_at'])); ?>)</span></li>
            <?php endforeach; ?>
          </ul>
          <p><a href="<?php echo esc_url(admin_url('admin.php?page=gs-chat-logs&intent=fallback')); ?>">Xem nhật ký chatbot</a> · <a href="<?php echo esc_url(admin_url('admin.php?page=gs-settings')); ?>">Bổ sung nội dung FAQ</a></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

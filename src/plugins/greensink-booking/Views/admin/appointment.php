<?php
/** GreenSink › Lịch hẹn – chi tiết 1 lịch. Biến: $a, $logs, $staff. */
defined('ABSPATH') || exit;

use GreenSink\Booking\Models\Appointment;
use GreenSink\Booking\Services\AppointmentService;

$names = wp_list_pluck($staff, 'display_name', 'ID');
$next  = AppointmentService::TRANSITIONS[$a['status']] ?? [];
$post  = admin_url('admin-post.php');
$err   = isset($_GET['gs_err']) ? sanitize_text_field(rawurldecode(wp_unslash($_GET['gs_err']))) : '';
$ok    = sanitize_key($_GET['gs_ok'] ?? '');
$label = ['confirmed' => 'Xác nhận', 'completed' => 'Hoàn thành', 'no_show' => 'Khách vắng', 'cancelled' => 'Hủy lịch'];
$acts  = ['created' => 'Tạo lịch', 'status_changed' => 'Đổi trạng thái', 'assigned' => 'Phân công'];
$product = $a['product_id'] ? wc_get_product((int) $a['product_id']) : null;
?>
<div class="wrap">
  <h1>Lịch hẹn <?php echo esc_html($a['booking_code']); ?></h1>
  <p><a href="<?php echo esc_url(admin_url('admin.php?page=gs-appointments')); ?>">← Danh sách lịch hẹn</a></p>
  <?php if ($ok) : ?><div class="notice notice-success"><p>Đã cập nhật.</p></div><?php endif; ?>
  <?php if ($err) : ?><div class="notice notice-error"><p><?php echo esc_html($err); ?></p></div><?php endif; ?>

  <div class="gs-two">
    <div class="gs-panel">
      <h2>Thông tin</h2>
      <table class="form-table" role="presentation">
        <tr><th>Trạng thái</th><td><span class="gs-status gs-status--<?php echo esc_attr($a['status']); ?>"><?php echo esc_html(Appointment::STATUSES[$a['status']] ?? $a['status']); ?></span>
          <?php if ($a['cancel_reason']) : ?><br><span class="description">Lý do: <?php echo esc_html($a['cancel_reason']); ?></span><?php endif; ?></td></tr>
        <tr><th>Loại</th><td><?php echo esc_html(Appointment::TYPES[$a['appt_type']] ?? $a['appt_type']); ?></td></tr>
        <tr><th>Thời gian</th><td><?php echo esc_html(mysql2date('l, d/m/Y', $a['appt_date']) . ' · ' . substr($a['slot_start'], 0, 5)); ?>
          <?php echo $a['seat_no'] ? esc_html(' · chỗ ' . $a['seat_no'] . '/2') : ''; ?></td></tr>
        <tr><th>Khách hàng</th><td><?php echo esc_html($a['customer_name']); ?></td></tr>
        <tr><th>Điện thoại</th><td><a href="tel:<?php echo esc_attr($a['customer_phone']); ?>"><?php echo esc_html($a['customer_phone']); ?></a></td></tr>
        <?php if ($a['customer_email']) : ?><tr><th>Email</th><td><?php echo esc_html($a['customer_email']); ?></td></tr><?php endif; ?>
        <?php if ($a['appt_type'] === 'home_survey') : ?><tr><th>Địa chỉ khảo sát</th><td><?php echo esc_html($a['address'] . ', ' . $a['district']); ?></td></tr><?php endif; ?>
        <?php if ($product) : ?><tr><th>Sản phẩm quan tâm</th><td><a href="<?php echo esc_url(get_edit_post_link($product->get_id(), 'raw')); ?>"><?php echo esc_html($product->get_name()); ?></a></td></tr><?php endif; ?>
        <?php if ($a['note']) : ?><tr><th>Ghi chú</th><td><?php echo nl2br(esc_html($a['note'])); ?></td></tr><?php endif; ?>
        <tr><th>Đồng ý DLCN</th><td><?php echo esc_html($a['consent_at'] ? mysql2date('d/m/Y H:i', $a['consent_at']) : '—'); ?></td></tr>
        <tr><th>Nguồn</th><td><?php echo esc_html($a['source']); ?></td></tr>
      </table>
    </div>

    <div class="gs-panel">
      <h2>Phân công</h2>
      <form method="post" action="<?php echo esc_url($post); ?>">
        <?php wp_nonce_field('gs_appt_' . $a['id']); ?>
        <input type="hidden" name="action" value="gs_appt_action"><input type="hidden" name="op" value="assign"><input type="hidden" name="id" value="<?php echo esc_attr($a['id']); ?>">
        <label class="screen-reader-text" for="gs-staff">Nhân viên</label>
        <select id="gs-staff" name="staff">
          <?php foreach ($names as $sid => $sn) : ?><option value="<?php echo esc_attr((string) $sid); ?>" <?php selected((int) $a['assigned_staff_id'], (int) $sid); ?>><?php echo esc_html($sn); ?></option><?php endforeach; ?>
        </select>
        <button class="button">Lưu phân công</button>
      </form>

      <h2>Đổi trạng thái</h2>
      <?php if (!$next) : ?>
        <p>Lịch đã ở trạng thái cuối, không đổi tiếp được.</p>
      <?php endif; ?>
      <?php foreach ($next as $to) : ?>
        <form method="post" action="<?php echo esc_url($post); ?>" style="margin:0 0 10px">
          <?php wp_nonce_field('gs_appt_' . $a['id']); ?>
          <input type="hidden" name="action" value="gs_appt_action"><input type="hidden" name="op" value="status"><input type="hidden" name="id" value="<?php echo esc_attr($a['id']); ?>"><input type="hidden" name="to" value="<?php echo esc_attr($to); ?>">
          <?php if ($to === 'cancelled') : ?>
            <label for="gs-reason">Lý do hủy (bắt buộc)</label><br>
            <input id="gs-reason" type="text" name="reason" required maxlength="255" class="regular-text">
            <button class="button button-link-delete">Hủy lịch và trả chỗ</button>
          <?php else : ?>
            <button class="button <?php echo $to === 'confirmed' || $to === 'completed' ? 'button-primary' : ''; ?>"><?php echo esc_html($label[$to] ?? $to); ?></button>
          <?php endif; ?>
        </form>
      <?php endforeach; ?>

      <h2>Nhật ký</h2>
      <table class="widefat striped">
        <thead><tr><th>Lúc</th><th>Thao tác</th><th>Chi tiết</th><th>Người thực hiện</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $l) : $actor = $l['actor_user_id'] ? get_userdata((int) $l['actor_user_id']) : null; ?>
          <tr>
            <td><?php echo esc_html(mysql2date('d/m H:i', $l['created_at'])); ?></td>
            <td><?php echo esc_html($acts[$l['action']] ?? $l['action']); ?></td>
            <td><?php
              $d = [];
              if ($l['from_status'] || $l['to_status']) { $d[] = (Appointment::STATUSES[$l['from_status']] ?? '·') . ' → ' . (Appointment::STATUSES[$l['to_status']] ?? '·'); }
              if ($l['assigned_to']) { $d[] = 'giao cho ' . ($names[$l['assigned_to']] ?? '#' . $l['assigned_to']); }
              if ($l['reason']) { $d[] = 'lý do: ' . $l['reason']; }
              echo esc_html(implode(' · ', $d));
            ?></td>
            <td><?php echo esc_html($actor ? $actor->display_name : 'Khách / hệ thống'); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

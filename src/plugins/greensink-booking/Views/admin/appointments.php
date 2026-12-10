<?php
/** GreenSink › Lịch hẹn – danh sách. Biến: $rows, $f, $total, $page, $pages, $staff. */
defined('ABSPATH') || exit;

use GreenSink\Booking\Models\Appointment;

$base   = admin_url('admin.php?page=gs-appointments');
$names  = wp_list_pluck($staff, 'display_name', 'ID');
$export = wp_nonce_url(add_query_arg(array_filter($f) + ['action' => 'gs_appt_export'], admin_url('admin-post.php')), 'gs_appt_export');
?>
<div class="wrap">
  <h1 class="wp-heading-inline">Lịch hẹn</h1>
  <a class="page-title-action" href="<?php echo esc_url($export); ?>">Xuất CSV (UTF-8 BOM)</a>
  <hr class="wp-header-end">

  <form method="get" class="gs-filters">
    <input type="hidden" name="page" value="gs-appointments">
    <label>Từ ngày <input type="date" name="date_from" value="<?php echo esc_attr($f['date_from']); ?>"></label>
    <label>Đến ngày <input type="date" name="date_to" value="<?php echo esc_attr($f['date_to']); ?>"></label>
    <label>Loại
      <select name="type"><option value="">Tất cả</option>
        <?php foreach (Appointment::TYPES as $k => $v) : ?><option value="<?php echo esc_attr($k); ?>" <?php selected($f['type'], $k); ?>><?php echo esc_html($v); ?></option><?php endforeach; ?>
      </select>
    </label>
    <label>Trạng thái
      <select name="status"><option value="">Tất cả</option>
        <?php foreach (Appointment::STATUSES as $k => $v) : ?><option value="<?php echo esc_attr($k); ?>" <?php selected($f['status'], $k); ?>><?php echo esc_html($v); ?></option><?php endforeach; ?>
      </select>
    </label>
    <label>Nhân viên
      <select name="staff"><option value="">Tất cả</option>
        <?php foreach ($names as $sid => $sn) : ?><option value="<?php echo esc_attr((string) $sid); ?>" <?php selected($f['staff'], (int) $sid); ?>><?php echo esc_html($sn); ?></option><?php endforeach; ?>
      </select>
    </label>
    <label>Mã / SĐT / tên <input type="search" name="q" value="<?php echo esc_attr($f['q']); ?>"></label>
    <button class="button">Lọc</button>
    <a class="button-link" href="<?php echo esc_url($base); ?>">Xóa lọc</a>
  </form>

  <p class="description"><?php echo esc_html(sprintf('%d lịch hẹn', $total)); ?></p>
  <table class="widefat striped">
    <thead><tr><th>Mã</th><th>Ngày</th><th>Giờ</th><th>Loại</th><th>Khách</th><th>SĐT</th><th>Trạng thái</th><th>Nhân viên</th></tr></thead>
    <tbody>
    <?php if (!$rows) : ?>
      <tr><td colspan="8">Không có lịch hẹn nào khớp bộ lọc.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $r) : ?>
      <tr>
        <td><strong><a href="<?php echo esc_url(add_query_arg('id', $r['id'], $base)); ?>"><?php echo esc_html($r['booking_code']); ?></a></strong></td>
        <td><?php echo esc_html(mysql2date('d/m/Y', $r['appt_date'])); ?></td>
        <td><?php echo esc_html(substr($r['slot_start'], 0, 5)); ?></td>
        <td><?php echo esc_html(Appointment::TYPES[$r['appt_type']] ?? $r['appt_type']); ?><?php echo $r['district'] ? ' · ' . esc_html($r['district']) : ''; ?></td>
        <td><?php echo esc_html($r['customer_name']); ?></td>
        <td><?php echo esc_html($r['customer_phone']); ?></td>
        <td><span class="gs-status gs-status--<?php echo esc_attr($r['status']); ?>"><?php echo esc_html(Appointment::STATUSES[$r['status']] ?? $r['status']); ?></span></td>
        <td><?php echo esc_html($names[$r['assigned_staff_id']] ?? '—'); ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($pages > 1) : ?>
    <div class="tablenav"><div class="tablenav-pages">
      <?php echo wp_kses_post(paginate_links(['base' => add_query_arg('paged', '%#%'), 'format' => '', 'current' => $page, 'total' => $pages])); ?>
    </div></div>
  <?php endif; ?>
</div>

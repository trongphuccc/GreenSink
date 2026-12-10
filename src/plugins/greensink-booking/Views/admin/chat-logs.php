<?php
/** GreenSink › Nhật ký Chatbot. Biến: $days, $intent, $stats, $total, $max, $recent. */
defined('ABSPATH') || exit;

$base = admin_url('admin.php?page=gs-chat-logs');
?>
<div class="wrap">
  <h1>Nhật ký Chatbot</h1>
  <p class="description">Số điện thoại và email trong câu hỏi đã được che trước khi lưu; địa chỉ IP chỉ lưu dạng băm. Bản ghi tự xóa sau 90 ngày.</p>

  <p>
    <?php foreach ([7, 30, 90] as $d) : ?>
      <a class="button <?php echo $d === $days ? 'button-primary' : ''; ?>" href="<?php echo esc_url(add_query_arg(['days' => $d, 'intent' => $intent ?: null], $base)); ?>"><?php echo esc_html($d . ' ngày'); ?></a>
    <?php endforeach; ?>
  </p>

  <div class="gs-two">
    <div class="gs-panel">
      <h2>Ý định trong <?php echo esc_html($days); ?> ngày <span class="count">(<?php echo esc_html((string) $total); ?> lượt)</span></h2>
      <?php if (!$stats) : ?>
        <p>Chưa có hội thoại nào.</p>
      <?php else : ?>
        <table class="widefat striped">
          <thead><tr><th>Ý định</th><th>Lượt</th><th>Độ tin cậy TB</th></tr></thead>
          <tbody>
          <?php foreach ($stats as $s) : ?>
            <tr>
              <td><a href="<?php echo esc_url(add_query_arg(['days' => $days, 'intent' => $s['intent']], $base)); ?>"><code><?php echo esc_html($s['intent']); ?></code></a></td>
              <td><span class="gs-bar" style="width:<?php echo esc_attr((string) round(120 * $s['n'] / max(1, $max))); ?>px"></span><?php echo esc_html($s['n']); ?></td>
              <td><?php echo esc_html(number_format_i18n((float) $s['avg_conf'], 2)); ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="gs-panel">
      <h2>Câu hỏi gần đây<?php echo $intent ? ' · ' . esc_html($intent) : ''; ?></h2>
      <?php if ($intent) : ?><p><a href="<?php echo esc_url(add_query_arg('days', $days, $base)); ?>">Bỏ lọc ý định</a></p><?php endif; ?>
      <table class="widefat striped">
        <thead><tr><th>Lúc</th><th>Câu hỏi</th><th>Ý định</th><th>Tin cậy</th></tr></thead>
        <tbody>
        <?php if (!$recent) : ?><tr><td colspan="4">Chưa có dữ liệu.</td></tr><?php endif; ?>
        <?php foreach ($recent as $r) : ?>
          <tr>
            <td><?php echo esc_html(mysql2date('d/m H:i', $r['created_at'])); ?></td>
            <td><?php echo esc_html($r['message']); ?></td>
            <td><code><?php echo esc_html($r['intent']); ?></code></td>
            <td><?php echo esc_html(number_format_i18n((float) $r['confidence'], 2)); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

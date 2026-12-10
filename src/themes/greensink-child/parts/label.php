<?php
/**
 * Nhãn schema dùng chung 4 chương + đầu trang danh mục:
 * (Trên trang chủ: đủ 5 cột kèm Tên nhóm; trên đầu trang danh mục: ẩn ô "Nhóm" vì H1 đã hiển thị, giữ 4 cột cân đối).
 */
defined('ABSPATH') || exit;
use GreenSink\Theme\Home;

$c    = $args['c'];
$link = $args['link'] ?? true;
?>
<dl class="gs-label gs-reveal">
	<?php if ($link) : ?>
		<div><dt>Nhóm</dt><dd><?php echo esc_html($c['name']); ?></dd></div>
	<?php endif; ?>
	<div><dt>Giá</dt><dd class="gs-num">Từ <?php echo esc_html(number_format_i18n($c['min'])); ?> ₫</dd></div>
	<?php if ($c['dims']) : ?>
		<div><dt>Mẫu tiêu biểu</dt><dd class="gs-num"><?php echo esc_html(Home::mm($c['dims'])); ?></dd></div>
	<?php endif; ?>
	<div><dt>Hoàn thiện</dt><dd class="gs-swatches">
		<?php foreach ($c['finishes'] as $f) : ?>
			<i class="gs-dot" style="--c:<?php echo esc_attr(Home::FINISH_SWATCH[$f]); ?>" title="<?php echo esc_attr(Home::FINISH_LABELS[$f]); ?>"></i><span class="screen-reader-text"><?php echo esc_html(Home::FINISH_LABELS[$f]); ?></span>
		<?php endforeach; ?>
	</dd></div>
	<div><dt>Còn hàng</dt><dd class="gs-num"><?php echo esc_html($c['count']); ?> mẫu đang có</dd></div>
</dl>
<?php if ($link) : ?>
	<a class="gs-link gs-reveal" href="<?php echo esc_url($c['url']); ?>">Xem mẫu <?php echo esc_html(mb_strtolower($c['name'])); ?>
		<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
<?php endif; ?>

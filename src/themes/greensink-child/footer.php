<?php
/** Footer: chỉ mục nhóm, 6 chính sách (YC-17), showroom, nhà tài trợ Ông Nguyễn Minh Khang. */
defined('ABSPATH') || exit;
use GreenSink\Theme\Home;
use GreenSink\Theme\Setup;

$gsShow = Setup::showroom();
$gsLink = static fn (string $path, string $label): string => sprintf('<li><a href="%s">%s</a></li>', esc_url(home_url($path)), esc_html($label));

if (!is_front_page()) : ?>
	</div><!-- .col-full -->
</div><!-- #content -->
<?php endif; ?>
<footer class="gs-scope gs-footer" role="contentinfo">
	<div class="gs-footer__inner">
		<div class="gs-footer__top">
			<p class="gs-footer__claim">Thiết bị vệ sinh chính hãng, xem tận tay tại showroom TP. Hồ Chí Minh.</p>
			<div class="gs-footer__contact">
				<p class="gs-status<?php echo $gsShow['status']['open'] ? ' is-open' : ''; ?>"><?php echo esc_html($gsShow['status']['label']); ?></p>
				<a class="gs-footer__tel gs-num" href="tel:<?php echo esc_attr($gsShow['tel']); ?>"><?php echo esc_html($gsShow['hotline']); ?></a>
				<a class="gs-btn" href="<?php echo esc_url(home_url('/dat-lich/')); ?>">Đặt lịch tư vấn</a>
			</div>
		</div>

		<div class="gs-footer__grid">
			<nav aria-labelledby="gs-f-sp">
				<h2 id="gs-f-sp">Sản phẩm</h2>
				<ul>
					<?php foreach (Home::ORDER as $slug) :
						$t = get_term_by('slug', $slug, 'product_cat');
						if ($t) printf('<li><a href="%s">%s</a></li>', esc_url(get_term_link($t)), esc_html($t->name));
					endforeach; ?>
					<?php echo $gsLink('/du-toan/', 'Dự toán trọn bộ'); ?>
					<li><a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">So sánh tối đa 3 mẫu</a></li>
				</ul>
			</nav>
			<nav aria-labelledby="gs-f-dv">
				<h2 id="gs-f-dv">Dịch vụ &amp; hỗ trợ</h2>
				<ul>
					<?php echo $gsLink('/dat-lich/', 'Đặt lịch tư vấn, khảo sát'); ?>
					<?php echo $gsLink('/tra-cuu/', 'Tra cứu lịch hẹn, đơn hàng'); ?>
					<li><a href="<?php echo esc_url(home_url('/#showroom')); ?>">Showroom</a></li>
					<?php echo $gsLink('/gioi-thieu/', 'Giới thiệu'); ?>
				</ul>
			</nav>
			<nav aria-labelledby="gs-f-cs" class="gs-footer__policies">
				<h2 id="gs-f-cs">Chính sách</h2>
				<ul>
					<?php foreach (Setup::POLICIES as $slug => $label) echo $gsLink("/$slug/", $label); ?>
				</ul>
			</nav>
			<div class="gs-footer__org">
				<h2>Doanh nghiệp</h2>
				<p>Công ty TNHH GreenSink</p>
				<address><?php echo esc_html($gsShow['address']); ?><br><?php echo esc_html($gsShow['hours']); ?></address>
				<p class="gs-footer__sponsor">Tài trợ và phê duyệt dự án<strong>Ông Nguyễn Minh Khang</strong><span>Giám đốc Công ty TNHH GreenSink</span></p>
			</div>
		</div>

		<div class="gs-footer__base">
			<a class="gs-footer__mark" href="<?php echo esc_url(home_url('/')); ?>" aria-label="GreenSink, về trang chủ">
				<svg viewBox="0 0 1000 190" aria-hidden="true" focusable="false">
					<g transform="translate(15, 10) scale(4.4)">
						<path d="M29.5 12.2 A13.5 13.5 0 1 0 32.5 21.2 H19.5" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
						<circle cx="19.5" cy="21.2" r="3.4" fill="#8CC7B8"/>
						<path d="M32.5 21.2 V28.5 C32.5 31.8 29.8 34.5 26.5 34.5" fill="none" stroke="#8CC7B8" stroke-width="3.2" stroke-linecap="round"/>
					</g>
					<text x="205" y="145" font-family="Be Vietnam Pro, system-ui, sans-serif" font-weight="600" font-size="168" letter-spacing="-6" fill="currentColor">
						<tspan fill="#8CC7B8">green</tspan><tspan fill="currentColor">sink</tspan>
					</text>
				</svg>
			</a>
			<div class="gs-footer__legal">
				<p>© <?php echo esc_html(wp_date('Y')); ?> Công ty TNHH GreenSink. Website demo do Nhóm 9, UEH thực hiện.</p>
				<p>Giá, tồn kho, địa chỉ và hotline trên trang là số liệu giả lập.</p>
			</div>
		</div>
	</div>
</footer>
</div><!-- #page -->
<button type="button" class="gs-chat-launch" data-chat-open aria-haspopup="dialog" aria-controls="gs-chat" aria-expanded="false" aria-label="Mở trợ lý GreenSink">
	<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/></svg>
	<span>Hỏi GreenSink</span>
</button>
<?php wp_footer(); ?>
</body>
</html>

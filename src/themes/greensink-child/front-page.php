<?php
/**
 * Trang chủ: nền trắng đồng nhất + Sân khấu 3D bằng ẢNH THẬT (CSS 3D, không WebGL lúc vào trang).
 * Hero → 4 chương Bồn cầu · Lavabo · Sen vòi · Phụ kiện → Peak "Trọn bộ" (showroom thật + sổ dự toán) → Showroom.
 * HTML đọc được không cần JS; motion/home.ts chỉ thêm chuyển động transform/opacity (docs/03 §3.1).
 */
defined('ABSPATH') || exit;
use GreenSink\Theme\Home;
use GreenSink\Theme\Setup;

get_header();
$ch    = Home::chapters();
$front = get_queried_object_id();
$h1    = get_post_meta($front, '_gs_hero_title', true) ?: 'Phòng tắm của bạn, dựng từng món trước khi mua.';
$sub   = get_post_meta($front, '_gs_hero_sub', true) ?: 'Xoay xem từng món chính hãng ở kích thước thật, rồi hẹn xem mẫu tại showroom TP.HCM.';
$copy  = [
    ['Liền khối, ít khe, lau một lần là sạch.', 'Thân sứ đúc một khối, xả xoáy hai chế độ, nắp đóng êm; kích thước mm thật để đối chiếu với lỗ thoát sàn.'],
    ['Đo trước, đặt sau.', 'Mỗi mẫu có kích thước mm thật để bạn đối chiếu với mặt đá và tủ đang có.'],
    ['Từ củ sen đến bát sen.', 'Thanh trượt, củ sen ổn nhiệt và bát sen 120 lỗ phun cùng một lớp hoàn thiện.'],
    ['Món nhỏ, cùng một ngôn ngữ.', 'Thanh vắt khăn, lô giấy, móc áo và kệ xà phòng lắp gọn vào một mảng tường.'],
];
/*
 * Bố cục từng sân khấu: 1 ảnh thật duy nhất của đúng mẫu tiêu biểu (GS-BC101 · GS-LV110 · GS-SV100);
 * riêng Phụ kiện giữ nhiều món vì mẫu tiêu biểu chính là bộ 5 món (GS-PK100).
 * Đợt 7: tinh chỉnh vị trí lavabo & sen-voi mới (GS-SV100 đủ củ ổn nhiệt) để nằm cân đối, thẻ nổi không đè sản phẩm.
 */
$scenes = [
    'bon-cau'  => ['bon-cau-hero', ['x' => 26, 'b' => 11, 'w' => 48, 'z' => 40], []],
    'lavabo'   => ['lavabo-a', ['x' => 20, 'b' => 24, 'w' => 60, 'z' => 40], []],
    'sen-voi'  => ['sen-voi-a', ['x' => 37, 'b' => 11, 'w' => 25, 'z' => 25], []],
    'phu-kien' => ['phu-kien-a', ['x' => 14, 'b' => 30, 'w' => 68, 'z' => 30], [
        ['phu-kien-giay', ['x' => 58, 'b' => 58, 'w' => 28, 'z' => -120]],
        ['phu-kien-ring', ['x' => 8, 'b' => 52, 'w' => 22, 'z' => 90]],
        ['phu-kien-moc', ['x' => 38, 'b' => 5, 'w' => 18, 'z' => 60]],
    ]],
];
// Điểm chốt trên ảnh showroom (Peak): vị trí % trên khung ảnh + ảnh thật của mẫu tiêu biểu từng nhóm.
$pins = [
    'bon-cau'  => ['bon-cau-hero', 40, 58],
    'lavabo'   => ['lavabo-a', 14, 40],
    'sen-voi'  => ['sen-voi-a', 66, 18],
    'phu-kien' => ['phu-kien-bo', 84, 56],
];
$style = static fn (array $l): string => sprintf('--x:%d%%;--b:%d%%;--w:%d%%;--z:%dpx', $l['x'], $l['b'], $l['w'], $l['z']);
$total = array_sum(array_column($ch, 'price'));
$arrow = '<svg class="gs-btn__ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$cube  = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3 4 7.5v9L12 21l8-4.5v-9L12 3Z"/><path d="M4 7.5 12 12l8-4.5M12 12v9"/></svg>';
$show  = Setup::showroom();
$next  = Setup::nextShowroomDay();
$hero  = $ch[0] ?? null;
?>
<main id="main" class="gs-scope gs-home">
	<section class="gs-hero" aria-labelledby="gs-ch-0">
		<div class="gs-hero__copy">
			<p class="gs-eyebrow gs-reveal">Showroom thiết bị vệ sinh · TP. Hồ Chí Minh</p>
			<h1 id="gs-ch-0" class="gs-display gs-reveal"><?php echo esc_html($h1); ?></h1>
			<p class="gs-lede gs-reveal"><?php echo esc_html($sub); ?></p>
			<form class="gs-hero-search gs-reveal" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
				<label for="gs-hero-q">Bạn đang tìm gì?</label>
				<div>
					<input id="gs-hero-q" type="search" name="s" placeholder="Ví dụ: bon cau, lavabo..." autocomplete="off">
					<input type="hidden" name="post_type" value="product">
					<button type="submit" class="gs-btn">Tìm</button>
				</div>
			</form>
			<a class="gs-btn gs-btn--ghost gs-reveal" href="<?php echo esc_url(home_url('/dat-lich/')); ?>">Đặt lịch tư vấn</a>
		</div>
		<figure class="gs-scene gs-scene--hero" data-tilt>
			<div class="gs-scene__rig">
				<div class="gs-scene__wall" aria-hidden="true"></div>
				<div class="gs-scene__floor" aria-hidden="true"></div>
				<?php echo Home::stageImg('bon-cau-hero', 'gs-scene__obj', $hero ? 'Bồn cầu: ' . $hero['ref']['name'] : 'Bồn cầu một khối', true); ?>
				<?php if ($hero && $hero['dims']) : ?>
					<p class="gs-tag gs-tag--dim" style="--tx:55%;--ty:19%;--z:150px"><small>Kích thước thật</small><span class="gs-num"><?php echo esc_html(Home::mm($hero['dims'])); ?></span></p>
				<?php endif; ?>
				<p class="gs-tag gs-tag--flush" style="--tx:2%;--ty:46%;--z:110px"><small>Công nghệ xả</small><span>Xả xoáy êm</span></p>
				<p class="gs-tag gs-tag--surface" style="--tx:63%;--ty:72%;--z:190px"><small>Bề mặt</small><span>Men chống bám</span></p>
			</div>
			<?php if ($hero && $hero['ref']['glb']) : ?>
				<button type="button" class="gs-btn gs-btn--float" data-view3d="0" data-title="<?php echo esc_attr($hero['ref']['name']); ?>"><?php echo $cube; ?>Xem 3D 360°</button>
			<?php endif; ?>
		</figure>
	</section>

	<div class="gs-chapters">
		<?php foreach ($ch as $i => $c) :
			[$main, $mainAt, $subs] = $scenes[$c['slug']] ?? [$c['slug'] . '-a', ['x' => 20, 'b' => 14, 'w' => 60, 'z' => 30], []];
			$tagTopX = $c['slug'] === 'sen-voi' ? 3 : ($i % 2 ? 3 : 58);
			$tagTopY = $c['slug'] === 'sen-voi' ? 14 : ($i % 2 ? 6 : 16);
			$tagBotX = $c['slug'] === 'lavabo' ? 66 : ($i % 2 ? 62 : 4);
			$tagBotY = $c['slug'] === 'lavabo' ? 81 : 74;
			?>
			<section id="<?php echo esc_attr($c['slug']); ?>" class="gs-ch gs-ch--<?php echo $i; ?><?php echo $i % 2 ? ' is-flip' : ''; ?>" aria-labelledby="gs-ch-h<?php echo $i; ?>">
				<div class="gs-ch__panel">
					<p class="gs-eyebrow gs-reveal"><?php echo esc_html(sprintf('%02d · %s', $i + 1, $c['name'])); ?></p>
					<h2 id="gs-ch-h<?php echo $i; ?>" class="gs-h2 gs-reveal"><?php echo esc_html($copy[$i][0] ?? $c['name']); ?></h2>
					<p class="gs-lede gs-reveal"><?php echo esc_html($copy[$i][1] ?? ''); ?></p>
					<?php get_template_part('parts/label', null, ['c' => $c]); ?>
				</div>
				<figure class="gs-scene" data-scene data-dir="<?php echo $i % 2 ? -1 : 1; ?>">
					<div class="gs-scene__rig">
						<div class="gs-scene__wall" aria-hidden="true"></div>
						<div class="gs-scene__floor" aria-hidden="true" style="--x:<?php echo (int) $mainAt['x']; ?>%;--w:<?php echo (int) $mainAt['w']; ?>%;--b:<?php echo (int) $mainAt['b']; ?>%"></div>
						<?php foreach ($subs as [$img, $at]) : ?>
							<div class="gs-scene__layer gs-scene__sub" style="<?php echo esc_attr($style($at)); ?>"><?php echo Home::stageImg($img, 'gs-scene__img'); ?></div>
						<?php endforeach; ?>
						<div class="gs-scene__layer gs-scene__main" style="<?php echo esc_attr($style($mainAt)); ?>"><?php echo Home::stageImg($main, 'gs-scene__img', $c['name'] . ': ' . $c['ref']['name']); ?></div>
						<?php if ($c['dims']) : ?>
							<p class="gs-tag" style="--tx:<?php echo $tagTopX; ?>%;--ty:<?php echo $tagTopY; ?>%;--z:150px"><small>Mẫu tiêu biểu</small><span class="gs-num"><?php echo esc_html(Home::mm($c['dims'])); ?></span></p>
						<?php endif; ?>
						<p class="gs-tag" style="--tx:<?php echo $tagBotX; ?>%;--ty:<?php echo $tagBotY; ?>%;--z:120px"><small>Hoàn thiện</small><span><?php echo esc_html(Home::FINISH_LABELS[$c['finish']] ?? ''); ?></span></p>
					</div>
					<?php if ($c['ref']['glb']) : ?>
					<button type="button" class="gs-btn gs-btn--float" data-view3d="<?php echo $i; ?>" data-title="<?php echo esc_attr($c['ref']['name']); ?>"><?php echo $cube; ?>Xem 3D 360°</button>
					<?php endif; ?>
				</figure>
			</section>
		<?php endforeach; ?>
	</div>

	<section id="tron-bo" class="gs-peak" aria-labelledby="gs-peak-h">
		<div class="gs-peak__pin">
			<figure class="gs-room" data-room>
				<div class="gs-room__rig">
					<img class="gs-room__photo" src="<?php echo esc_url(Home::stage('showroom-1280')[0]); ?>" srcset="<?php echo esc_url(Home::stage('showroom-760')[0]); ?> 760w, <?php echo esc_url(Home::stage('showroom-1280')[0]); ?> 1280w" sizes="(max-width: 767px) 100vw, 58vw" width="1280" height="800" alt="Không gian phòng tắm tại showroom GreenSink" loading="lazy" decoding="async">
					<?php foreach ($ch as $i => $c) :
						if (!$c['featured'] || !isset($pins[$c['slug']])) continue;
						[$img, $px, $py] = $pins[$c['slug']];
						?>
						<a class="gs-pin" data-pin="<?php echo $i; ?>" href="<?php echo esc_url($c['featured']->get_permalink()); ?>" style="--px:<?php echo $px; ?>%;--py:<?php echo $py; ?>%">
							<span class="gs-pin__card"><?php echo Home::stageImg($img, 'gs-pin__img'); ?></span>
							<span class="gs-pin__txt"><small><?php echo esc_html($c['name']); ?></small><span class="gs-num"><?php echo esc_html(number_format_i18n($c['price'])); ?> ₫</span></span>
						</a>
					<?php endforeach; ?>
				</div>
			</figure>
			<div class="gs-peak__panel">
				<p class="gs-eyebrow gs-reveal">Trọn bộ</p>
				<h2 id="gs-peak-h" class="gs-h2 gs-reveal">Bốn món, một góc phòng tắm, một con số.</h2>
				<p class="gs-lede gs-reveal">Mỗi dòng là mẫu tiêu biểu đang bán, giá lấy trực tiếp từ cửa hàng.</p>
				<ol class="gs-ledger" aria-label="Sổ dự toán trọn bộ">
					<?php foreach ($ch as $i => $c) : if (!$c['featured']) continue; ?>
						<li data-price="<?php echo esc_attr($c['price']); ?>" data-pin="<?php echo $i; ?>">
							<span class="gs-ledger__cat"><?php echo esc_html($c['name']); ?></span>
							<a class="gs-ledger__name" href="<?php echo esc_url($c['featured']->get_permalink()); ?>"><?php echo esc_html($c['featured']->get_name()); ?></a>
							<span class="gs-ledger__fin"><?php echo esc_html(Home::FINISH_LABELS[$c['finish']] ?? ''); ?></span>
							<span class="gs-ledger__price gs-num"><?php echo esc_html(number_format_i18n($c['price'])); ?> ₫</span>
						</li>
					<?php endforeach; ?>
					<li class="gs-ledger__total"><span>Tạm tính</span><strong class="gs-num" data-total><?php echo esc_html(number_format_i18n($total)); ?> ₫</strong></li>
				</ol>
				<div class="gs-cta">
					<div class="gs-actions">
						<a class="gs-btn gs-btn--lg" href="<?php echo esc_url(add_query_arg('type', 'home_survey', home_url('/dat-lich/'))); ?>">Đặt lịch khảo sát tại nhà<?php echo $arrow; ?></a>
						<a class="gs-btn gs-btn--lg gs-btn--ghost" href="<?php echo esc_url(home_url('/du-toan/')); ?>">Mở Dự toán chi tiết</a>
					</div>
					<ul class="gs-trust">
						<li>Khảo sát 120 phút, 4 ca mỗi ngày từ Thứ Hai đến Thứ Bảy</li>
						<li>Dự toán tính lại theo giá niêm yết hiện hành</li>
						<li>Đặt hàng không cần tạo tài khoản</li>
					</ul>
				</div>
			</div>
		</div>
	</section>

	<section class="gs-showroom" id="showroom" aria-labelledby="gs-sr-h">
		<div class="gs-wrap gs-showroom__grid">
			<div class="gs-showroom__intro">
				<p class="gs-eyebrow">Showroom TP. Hồ Chí Minh</p>
				<h2 id="gs-sr-h" class="gs-h2">Chạm tay vào men trước khi quyết định.</h2>
				<p class="gs-status<?php echo $show['status']['open'] ? ' is-open' : ''; ?>"><?php echo esc_html($show['status']['label']); ?></p>
				<dl class="gs-facts">
					<div><dt>Địa chỉ</dt><dd><?php echo esc_html($show['address']); ?></dd></div>
					<div><dt>Giờ mở cửa</dt><dd><?php echo esc_html($show['hours']); ?></dd></div>
					<div><dt>Hotline</dt><dd><a class="gs-num" href="tel:<?php echo esc_attr($show['tel']); ?>"><?php echo esc_html($show['hotline']); ?></a></dd></div>
				</dl>
			</div>
			<div class="gs-quickbook" aria-labelledby="gs-qb-h">
				<?php if ($next) :
					$d    = new DateTimeImmutable($next['date'], wp_timezone());
					$wd   = ['', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy', 'Chủ nhật'][(int) $d->format('N')];
					$when = [0 => 'Hôm nay', 1 => 'Ngày mai'][$next['offset']] ?? $wd;
					$book = add_query_arg(['type' => 'showroom', 'date' => $next['date']], home_url('/dat-lich/'));
					?>
					<p class="gs-quickbook__head"><span id="gs-qb-h">Còn chỗ tư vấn gần nhất</span><strong><?php echo esc_html("$when, " . $d->format('j/n')); ?></strong></p>
					<ul class="gs-slots">
						<?php foreach ($next['slots'] as $s) :
							$label = $s['left'] ? "Còn {$s['left']}/{$s['capacity']}" : ($s['lock'] === 'full' ? 'Hết chỗ' : 'Đã qua');
							?>
							<li>
								<?php if ($s['left']) : ?>
									<a class="gs-slot-link gs-num" href="<?php echo esc_url($book); ?>" aria-label="<?php echo esc_attr("Đặt lịch {$s['time']}, $when, $label chỗ"); ?>"><?php echo esc_html($s['time']); ?><small><?php echo esc_html($label); ?></small></a>
								<?php else : ?>
									<span class="gs-slot-link is-off gs-num"><?php echo esc_html($s['time']); ?><small><?php echo esc_html($label); ?></small></span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="gs-quickbook__head"><span id="gs-qb-h">Khung giờ tư vấn tại showroom</span></p>
					<ul class="gs-slots">
						<?php foreach (Setup::SLOTS as $t) : ?><li><span class="gs-slot-link gs-num"><?php echo esc_html($t); ?></span></li><?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<div class="gs-actions">
					<a class="gs-btn" href="<?php echo esc_url($next ? $book : home_url('/dat-lich/')); ?>">Đặt lịch tư vấn<?php echo $arrow; ?></a>
					<a class="gs-btn gs-btn--ghost" href="<?php echo esc_url(add_query_arg('type', 'home_survey', home_url('/dat-lich/'))); ?>">Khảo sát tại nhà</a>
				</div>
				<p class="gs-muted gs-small">Mỗi khung tối đa 2 khách để tư vấn viên đi cùng bạn suốt buổi. Chủ nhật nghỉ.</p>
			</div>
		</div>
	</section>
</main>
<?php
get_footer();

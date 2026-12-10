<?php
/** Product Studio 3D 360°: poster (LCP) + lightbox phóng to ảnh nhẹ → canvas lazy; chỉ hiện swatch khi có > 1 hoàn thiện. */
defined('ABSPATH') || exit;
use GreenSink\Theme\Home;

['cfg' => $cfg, 'dims' => $dims, 'fins' => $fins, 'defFin' => $defFin, 'title' => $title, 'img' => $img, 'model' => $model] = $args;
$has3d    = (bool) $model;
$multiFin = count($fins) > 1;
$fullSrc  = $img ? wp_get_attachment_image_url($img, 'full') : '';
?>
<figure class="gs-scope gs-studio<?php echo $has3d ? '' : ' no-model'; ?>" data-cfg="<?php echo esc_attr(wp_json_encode($cfg)); ?>">
	<?php if ($has3d) : ?>
		<div class="gs-studio__modes" role="tablist" aria-label="Chế độ xem sản phẩm">
			<button type="button" role="tab" data-mode="photo" aria-selected="true" aria-controls="gs-studio-view">Ảnh sản phẩm</button>
			<button type="button" role="tab" data-mode="3d" aria-selected="false" aria-controls="gs-studio-view" tabindex="-1">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
				Mô hình 3D 360°
			</button>
		</div>
	<?php endif; ?>
	<div class="gs-studio__view" id="gs-studio-view" role="tabpanel">
		<?php
		if ($img) {
			echo wp_get_attachment_image($img, 'large', false, ['class' => 'gs-studio__poster', 'fetchpriority' => 'high', 'loading' => 'eager', 'alt' => $title]);
		} else {
			echo wc_placeholder_img('large', ['class' => 'gs-studio__poster']);
		}
		?>
		<?php if ($fullSrc) : ?>
			<button type="button" class="gs-studio__zoom" data-zoom="<?php echo esc_url($fullSrc); ?>" aria-label="<?php echo esc_attr("Phóng to ảnh $title"); ?>">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M11 8v6M8 11h6"/></svg>
				<span>Phóng to</span>
			</button>
		<?php endif; ?>
		<?php if ($has3d) : ?>
			<div class="gs-studio__canvas" tabindex="0" aria-label="<?php echo esc_attr("Mô hình 3D của $title. Kéo để xoay, phím mũi tên trái phải xoay 15 độ."); ?>"></div>
			<p class="gs-studio__loading" role="status">Đang dựng mô hình 3D…</p>
			<p class="gs-studio__note">Mô hình 3D đại diện theo chủng loại · Kích thước mô phỏng đúng thông số kỹ thuật (mm).</p>
		<?php endif; ?>
		<?php if ($dims) :
			[$L, $W, $H] = $dims;
			$s  = 200 / max($H, $W, $L);
			$fw = $W * $s; $sw = $L * $s; $h = $H * $s;
			$x1 = 60; $x2 = $x1 + $fw + 90; $y = 250 - $h;
			?>
			<svg class="gs-studio__fallback" viewBox="0 0 <?php echo (int) ($x2 + $sw + 60); ?> 300" role="img" aria-label="<?php echo esc_attr('Bản vẽ hai hình chiếu, ' . Home::mm($dims)); ?>">
				<g fill="none" stroke="#0D100F" stroke-width="1.5">
					<rect x="<?php echo $x1; ?>" y="<?php echo $y; ?>" width="<?php echo $fw; ?>" height="<?php echo $h; ?>" rx="8"/>
					<rect x="<?php echo $x2; ?>" y="<?php echo $y; ?>" width="<?php echo $sw; ?>" height="<?php echo $h; ?>" rx="8"/>
				</g>
				<g stroke="#1F4E46" stroke-width="1">
					<path d="M<?php echo $x1; ?> 270H<?php echo $x1 + $fw; ?>M<?php echo $x2; ?> 270H<?php echo $x2 + $sw; ?>M<?php echo $x1 - 22; ?> <?php echo $y; ?>V250"/>
				</g>
				<g font-family="Be Vietnam Pro" font-size="13" fill="#1F4E46" text-anchor="middle">
					<text x="<?php echo $x1 + $fw / 2; ?>" y="290"><?php echo esc_html(number_format_i18n($W)); ?> mm</text>
					<text x="<?php echo $x2 + $sw / 2; ?>" y="290"><?php echo esc_html(number_format_i18n($L)); ?> mm</text>
					<text x="<?php echo $x1 - 30; ?>" y="<?php echo $y - 10; ?>"><?php echo esc_html(number_format_i18n($H)); ?> mm</text>
				</g>
				<g font-family="Be Vietnam Pro" font-size="12" fill="#5C615E" text-anchor="middle">
					<text x="<?php echo $x1 + $fw / 2; ?>" y="<?php echo $y - 14; ?>">Chính diện</text>
					<text x="<?php echo $x2 + $sw / 2; ?>" y="<?php echo $y - 14; ?>">Cạnh bên</text>
				</g>
			</svg>
		<?php endif; ?>
	</div>
	<?php if ($has3d || $multiFin) : ?>
		<div class="gs-studio__bar">
			<?php if ($has3d) : ?>
				<div class="gs-studio__cam">
					<div class="gs-seg" role="group" aria-label="Góc nhìn nhanh">
						<button type="button" data-preset="front" aria-pressed="false">Chính diện</button>
						<button type="button" data-preset="q34" aria-pressed="true">3/4</button>
						<button type="button" data-preset="top" aria-pressed="false">Từ trên</button>
					</div>
					<?php if ($dims) : ?>
						<button type="button" class="gs-chip" data-dims aria-pressed="false">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21.3 15.3a2.4 2.4 0 0 1 0 3.4l-2.6 2.6a2.4 2.4 0 0 1-3.4 0L2.7 8.7a2.41 2.41 0 0 1 0-3.4l2.6-2.6a2.41 2.41 0 0 1 3.4 0Z"/><path d="m14.5 12.5 2-2M11.5 9.5l2-2M8.5 6.5l2-2M17.5 15.5l2-2"/></svg>
							Kích thước mm
						</button>
					<?php endif; ?>
					<?php if (str_starts_with($model, 'bon-cau')) : ?>
						<div class="gs-seg" role="group" aria-label="Nắp bồn cầu">
							<button type="button" data-lid="0" aria-pressed="true">Đóng nắp</button>
							<button type="button" data-lid="1" aria-pressed="false">Mở nắp</button>
							<button type="button" data-lid="2" aria-pressed="false">Mở bệ</button>
						</div>
					<?php endif; ?>
					<button type="button" class="gs-chip" data-bg aria-pressed="false">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 0 0 18Z" fill="currentColor"/></svg>
						Nền tối
					</button>
				</div>
			<?php endif; ?>
			<?php if ($multiFin) : ?>
				<div class="gs-swatch-wrap">
					<span class="gs-swatch-label">Hoàn thiện: <strong data-finish-label><?php echo esc_html(Home::FINISH_LABELS[$defFin] ?? ''); ?></strong></span>
					<div class="gs-swatch-row" role="group" aria-label="Hoàn thiện">
						<?php foreach ($fins as $f) : ?>
							<button type="button" class="gs-swatch" data-finish="<?php echo esc_attr($f); ?>" data-finish-name="<?php echo esc_attr(Home::FINISH_LABELS[$f]); ?>" aria-pressed="false" style="--c:<?php echo esc_attr(Home::FINISH_SWATCH[$f]); ?>">
								<span class="screen-reader-text"><?php echo esc_html(Home::FINISH_LABELS[$f]); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</figure>

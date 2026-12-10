<?php

namespace GreenSink\Theme;

defined('ABSPATH') || exit;

/** Studio 3D 360° trên trang chi tiết + nhãn kích thước/hoàn thiện/tồn kho/huy hiệu 3D trên lưới sản phẩm. */
final class Product
{
    public static function init(): void
    {
        remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20);
        add_action('woocommerce_before_single_product_summary', [self::class, 'studio'], 20);
        add_action('woocommerce_single_product_summary', [self::class, 'specs'], 25);
        add_action('woocommerce_after_add_to_cart_form', [self::class, 'bookingCta']);
        add_action('woocommerce_after_shop_loop_item_title', [self::class, 'cardMeta'], 6);
        add_action('woocommerce_after_shop_loop_item_title', [self::class, 'cardStock'], 8);
        // Huy hiệu 3D đặt sau nút (cuối <li>) để không đứng trước tên SP trong textContent (an toàn TC-04), hiển thị góc trên trái bằng CSS.
        add_action('woocommerce_after_shop_loop_item', [self::class, 'badge3d'], 25);
        add_action('woocommerce_archive_description', [self::class, 'categoryLabel'], 20);
        add_filter('woocommerce_product_get_image', [self::class, 'eagerFirst'], 10, 1);
        add_filter('woocommerce_get_availability_class', [self::class, 'lowStockClass'], 10, 2);
    }

    /** [Dài, Rộng, Cao] mm hoặc null. */
    public static function dims(\WC_Product $p): ?array
    {
        $d = [(float) $p->get_length(), (float) $p->get_width(), (float) $p->get_height()];
        return min($d) > 0 ? $d : null;
    }

    /** @return list<string> slug hoàn thiện có thật (biến thể còn bán hoặc thuộc tính SP đơn). */
    public static function finishes(\WC_Product $p): array
    {
        $slugs = wc_get_product_terms($p->get_id(), 'pa_hoan-thien', ['fields' => 'slugs']);
        return array_values(array_intersect(array_keys(Home::FINISH_LABELS), $slugs));
    }

    public static function defaultFinish(\WC_Product $p): string
    {
        $def = $p->get_default_attributes()['pa_hoan-thien'] ?? '';
        return $def ?: (self::finishes($p)[0] ?? 'trang-chrome');
    }

    public static function finishPrice(\WC_Product $p, string $finish): float
    {
        if ($p->is_type('variable')) {
            foreach ($p->get_children() as $vid) {
                $v = wc_get_product($vid);
                if ($v && ($v->get_attributes()['pa_hoan-thien'] ?? '') === $finish) {
                    return (float) $v->get_price();
                }
            }
            return (float) $p->get_variation_price('min');
        }
        return (float) $p->get_price();
    }

    public static function studio(): void
    {
        global $product;
        if (!$product instanceof \WC_Product) {
            return;
        }
        $glb    = Home::glb((string) get_post_meta($product->get_id(), '_gs_model', true));
        // Không có .glb thật → '' : parts/studio ẩn tab 3D + điều khiển 3D, chỉ còn ảnh thật kèm lightbox.
        $model  = $glb ? (string) get_post_meta($product->get_id(), '_gs_model', true) : '';
        $dims   = self::dims($product);
        $fins   = self::finishes($product);
        $defFin = self::defaultFinish($product);
        $title  = $product->get_name();
        $img    = $product->get_image_id();
        $cfg    = [
            'model'    => $model,
            'glb'      => $glb,
            'finish'   => $defFin,
            'finishes' => $fins,
            'dims'     => $dims,
            'title'    => $title,
        ];
        get_template_part('parts/studio', null, compact('cfg', 'dims', 'fins', 'defFin', 'title', 'img', 'model'));
    }

    public static function specs(): void
    {
        global $product;
        $dims = $product instanceof \WC_Product ? self::dims($product) : null;
        if (!$dims) {
            return;
        }
        printf(
            '<p class="gs-specs"><span>Kích thước</span> <strong class="gs-num">%s</strong> <span class="gs-muted">(Dài × Rộng × Cao)</span></p>',
            esc_html(Home::mm($dims))
        );
    }

    /** Cụm CTA phụ dưới nút Thêm vào giỏ: hẹn xem mẫu (kèm mã SP) + dòng tin cậy dẫn tới chính sách thật (YC-07..10, YC-17). */
    public static function bookingCta(): void
    {
        global $product;
        $book = add_query_arg(array_filter(['type' => 'showroom', 'product_id' => $product instanceof \WC_Product ? $product->get_id() : 0]), home_url('/dat-lich/'));
        $st   = Setup::openStatus();
        ?>
		<div class="gs-buybox">
			<a class="gs-btn gs-btn--ghost gs-book-cta" href="<?php echo esc_url($book); ?>">Đặt lịch xem mẫu tại showroom</a>
			<p class="gs-status<?php echo $st['open'] ? ' is-open' : ''; ?>"><?php echo esc_html('Showroom TP.HCM · ' . $st['label']); ?></p>
			<ul class="gs-trust gs-trust--links">
				<li><a href="<?php echo esc_url(home_url('/chinh-sach-giao-hang/')); ?>">Giao hàng và lắp đặt tận nơi</a></li>
				<li><a href="<?php echo esc_url(home_url('/chinh-sach-doi-tra/')); ?>">Chính sách đổi trả</a> · <a href="<?php echo esc_url(home_url('/chinh-sach-bao-hanh/')); ?>">Bảo hành</a></li>
				<li><a href="<?php echo esc_url(home_url('/chinh-sach-thanh-toan/')); ?>">Thanh toán VNPAY, MoMo, chuyển khoản hoặc COD</a></li>
			</ul>
		</div>
		<?php
    }

    public static function cardMeta(): void
    {
        global $product;
        if (!$product instanceof \WC_Product) {
            return;
        }
        $dims = self::dims($product);
        echo '<span class="gs-card-meta">';
        if ($dims) {
            echo '<span class="gs-num">' . esc_html(Home::mm($dims)) . '</span>';
        }
        foreach (self::finishes($product) as $f) {
            printf('<i class="gs-dot" style="--c:%s" title="%s"></i>', esc_attr(Home::FINISH_SWATCH[$f]), esc_attr(Home::FINISH_LABELS[$f]));
        }
        echo '</span>';
    }

    /** Chấm trạng thái tồn kho trên lưới PHP (đồng bộ 1-1 với ProductTile của React Filter). */
    public static function cardStock(): void
    {
        global $product;
        if (!$product instanceof \WC_Product) {
            return;
        }
        $qty = $product->managing_stock() ? (int) $product->get_stock_quantity() : null;
        if ($product->is_type('variable')) {
            $qty = 0;
            foreach ($product->get_children() as $vid) {
                $v = wc_get_product($vid);
                if ($v && $v->is_in_stock()) {
                    $qty += max(0, (int) $v->get_stock_quantity());
                }
            }
        }
        if (!$product->is_in_stock() || $qty === 0) {
            echo '<span class="gs-stock gs-stock--out">Hết hàng</span>';
        } elseif ($qty !== null && $qty <= 3) {
            printf('<span class="gs-stock gs-stock--low">Còn %d sản phẩm</span>', (int) $qty);
        } else {
            echo '<span class="gs-stock gs-stock--in">Còn hàng</span>';
        }
    }

    /** Huy hiệu 3D 360° tinh tế trên thẻ sản phẩm có mô hình .glb thật (9 SKU chuẩn). */
    public static function badge3d(): void
    {
        global $product;
        if (!$product instanceof \WC_Product) {
            return;
        }
        $model = (string) get_post_meta($product->get_id(), '_gs_model', true);
        if (!$model || !Home::glb($model)) {
            return;
        }
        echo '<span class="gs-badge-3d" aria-label="Có mô hình 3D 360 độ"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3 4 7.5v9L12 21l8-4.5v-9L12 3Z"/><path d="M4 7.5 12 12l8-4.5M12 12v9"/></svg>3D 360°</span>';
    }

    /** Nhãn schema đầu trang danh mục: Từ {giá} · Mẫu tiêu biểu · Hoàn thiện · {n} mẫu đang có. */
    public static function categoryLabel(): void
    {
        if (!is_product_category()) {
            return;
        }
        $slug = get_queried_object()->slug ?? '';
        foreach (Home::chapters() as $c) {
            if ($c['slug'] === $slug) {
                get_template_part('parts/label', null, ['c' => $c, 'link' => false]);
            }
        }
    }

    /** Thêm class gs-low khi còn hàng nhưng tồn ≤ 3 (chấm cam #8A5A00 thay vì moss). */
    public static function lowStockClass(string $class, \WC_Product $p): string
    {
        $qty = $p->managing_stock() ? (int) $p->get_stock_quantity() : null;
        return ($qty !== null && $qty > 0 && $qty <= 3 && $p->is_in_stock()) ? $class . ' gs-low' : $class;
    }

    /** PC-02: 2 ảnh SP đầu lưới danh mục/cửa hàng gắn fetchpriority="high" + loading="eager" để LCP ≤ 2,5 s. */
    public static function eagerFirst(string $html): string
    {
        static $n = 0;
        $n++;
        if ($n <= 2) {
            $html = preg_replace('/\bloading="[^"]*"/', 'loading="eager"', $html) ?? $html;
            if (!str_contains($html, 'loading=')) {
                $html = str_replace('<img ', '<img loading="eager" ', $html);
            }
            if (!str_contains($html, 'fetchpriority=')) {
                $html = str_replace('<img ', '<img fetchpriority="high" ', $html);
            }
            return $html;
        }
        if ($n <= 4) {
            return str_replace('loading="lazy"', 'loading="eager"', $html);
        }
        return $html;
    }
}

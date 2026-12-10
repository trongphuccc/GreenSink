<?php

namespace GreenSink\Theme;

use GreenSink\Booking\Services\CatalogService;

defined('ABSPATH') || exit;

/**
 * Điểm gắn island: bộ lọc cửa hàng có phương án GET không JS, nút so sánh, container 3 trang nghiệp vụ.
 * Đợt 7: lưới PHP giữ nguyên cho lần tải đầu (gắn lớp gs-flt__grid + eager/fetchpriority ảnh đầu) để đạt LCP ≤ 2,5 s & CLS = 0.
 */
final class Shop
{
    private const ISLAND_PAGES = ['dat-lich' => 'booking', 'tra-cuu' => 'lookup', 'du-toan' => 'estimator'];

    /** Chuỗi Woo mới chưa có trong gói tiếng Việt + tiêu đề khung tổng giỏ hàng. */
    private const VI = [
        'Cart totals'                                                                      => 'Tóm tắt đơn hàng',
        'Confirm your email address to check for past orders and link them to your account.' => 'Xác nhận email để xem các đơn đã đặt trước đây và gắn chúng vào tài khoản của bạn.',
        'Confirm email address'                                                            => 'Xác nhận email',
    ];

    public static function init(): void
    {
        add_action('wp', [self::class, 'hooks']);
        add_action('woocommerce_product_query', [self::class, 'query']);
        add_filter('the_content', [self::class, 'islandPage'], 20);
        add_filter('woocommerce_shipping_package_name', static fn (string $n): string => str_replace('Shipment', 'Giao hàng', $n));
        add_filter('gettext_woocommerce', static fn (string $t, string $text): string => self::VI[$text] ?? $t, 10, 2);
        add_action('woocommerce_before_quantity_input_field', static fn () => is_cart() && print('<button type="button" class="gs-qty-btn" data-qty="-1" aria-label="Giảm số lượng">−</button>'));
        add_action('woocommerce_after_quantity_input_field', static fn () => is_cart() && print('<button type="button" class="gs-qty-btn" data-qty="1" aria-label="Tăng số lượng">+</button>'));
    }

    public static function hooks(): void
    {
        // Bỏ sắp xếp & đếm kết quả trên cùng của Storefront (Filter đã hiển thị gọn) → tránh nhảy layout khi Filter hydrate.
        remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 10);
        remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
        remove_action('woocommerce_before_shop_loop', 'storefront_woocommerce_pagination', 30);
        remove_action('woocommerce_after_shop_loop', 'woocommerce_catalog_ordering', 10);
        remove_action('woocommerce_after_shop_loop', 'woocommerce_result_count', 20);
        add_action('woocommerce_before_shop_loop', [self::class, 'filter'], 5);
        add_action('woocommerce_no_products_found', [self::class, 'filter'], 5);
        add_action('woocommerce_after_shop_loop_item', static fn () => print('<div class="gs-tile__actions">'), 9);
        add_action('woocommerce_after_shop_loop_item', [self::class, 'compareButton'], 15);
        add_action('woocommerce_after_shop_loop_item', static fn () => print('</div>'), 16);
        add_action('woocommerce_after_add_to_cart_form', [self::class, 'compareButton'], 20);
        // Gắn lớp gs-flt__grid lên <ul> của PHP ở trang cửa hàng/danh mục để dùng chung lưới CSS và khớp E2E mà không cần fetch lặp lúc vào trang.
        add_filter('woocommerce_product_loop_start', [self::class, 'loopStart']);
    }

    public static function loopStart(string $html): string
    {
        if (is_shop() || is_product_category() || is_product_taxonomy()) {
            return preg_replace('/class="products\b/', 'class="products gs-flt__grid', $html, 1) ?? $html;
        }
        return $html;
    }

    /** Phương án không JS: các tham số GET của form lọc được áp vào truy vấn chính của Woo. */
    public static function query(\WP_Query $q): void
    {
        $brands = isset($_GET['thuong-hieu']) ? (array) wp_unslash($_GET['thuong-hieu']) : []; // phpcs:ignore WordPress.Security.NonceVerification -- bộ lọc chỉ đọc
        $brands = array_filter(array_map('sanitize_title', count($brands) === 1 ? explode(',', (string) reset($brands)) : $brands));
        $tax    = (array) $q->get('tax_query');
        if ($brands) {
            $tax[] = ['taxonomy' => 'pa_thuong-hieu', 'field' => 'slug', 'terms' => $brands];
        }
        if (!empty($_GET['con-hang'])) { // phpcs:ignore WordPress.Security.NonceVerification
            $tax[] = ['taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => ['outofstock'], 'operator' => 'NOT IN'];
        }
        $q->set('tax_query', $tax);
        if (($_GET['orderby'] ?? '') === 'name') { // phpcs:ignore WordPress.Security.NonceVerification
            $q->set('orderby', 'title');
            $q->set('order', 'ASC');
        }
    }

    /** Trạng thái lọc hiện tại đọc từ URL (dùng chung cho form GET và island). */
    public static function args(): array
    {
        $in = wp_unslash($_GET); // phpcs:ignore WordPress.Security.NonceVerification
        if (is_product_category()) {
            $in['product_cat'] = get_queried_object()->slug ?? '';
        }
        $in['paged'] = max(1, (int) get_query_var('paged'));
        return class_exists(CatalogService::class) ? CatalogService::filterArgs($in) : [];
    }

    public static function filter(): void
    {
        global $wp_query;
        static $done = false;
        if ($done || !class_exists(CatalogService::class) || !(is_shop() || is_product_category() || is_product_taxonomy())) {
            return;
        }
        $done    = true;
        $a       = self::args();
        $facets  = CatalogService::facets();
        $initial = [
            'total' => (int) ($wp_query->found_posts ?? 0),
            'page'  => max(1, (int) $a['paged']),
            'pages' => max(1, (int) ($wp_query->max_num_pages ?? 1)),
        ];
        $props  = [
            'args'    => $a,
            'facets'  => $facets,
            'base'    => wc_get_page_permalink('shop'),
            'catPage' => is_product_category() ? (get_queried_object()->slug ?? '') : '',
            'initial' => $initial,
        ];
        $orders = ['menu_order' => 'Mặc định', 'price' => 'Giá thấp đến cao', 'price-desc' => 'Giá cao đến thấp', 'date' => 'Mới nhất', 'name' => 'Tên A–Z'];
        ?>
		<div class="gs-scope gs-filter" data-island="filter" data-props="<?php echo esc_attr(wp_json_encode($props)); ?>">
			<form class="gs-filter__form" method="get" action="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">
				<label>Nhóm
					<select name="product_cat"><option value="">Tất cả</option>
						<?php foreach ($facets['categories'] as $c) : ?><option value="<?php echo esc_attr($c['slug']); ?>" <?php selected($a['product_cat'], $c['slug']); ?>><?php echo esc_html($c['name']); ?></option><?php endforeach; ?>
					</select>
				</label>
				<fieldset><legend>Thương hiệu</legend>
					<?php foreach ($facets['brands'] as $b) : ?>
						<label class="gs-check"><input type="checkbox" name="thuong-hieu[]" value="<?php echo esc_attr($b['slug']); ?>" <?php checked(in_array($b['slug'], $a['thuong-hieu'], true)); ?>> <?php echo esc_html($b['name']); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<label>Giá từ (₫) <input type="number" name="min_price" min="0" step="100000" value="<?php echo esc_attr((string) $a['min_price']); ?>"></label>
				<label>đến (₫) <input type="number" name="max_price" min="0" step="100000" value="<?php echo esc_attr((string) $a['max_price']); ?>"></label>
				<label class="gs-check"><input type="checkbox" name="con-hang" value="1" <?php checked($a['con-hang']); ?>> Chỉ hàng còn</label>
				<label>Sắp xếp
					<select name="orderby"><?php foreach ($orders as $k => $v) : ?><option value="<?php echo esc_attr($k); ?>" <?php selected($a['orderby'], $k); ?>><?php echo esc_html($v); ?></option><?php endforeach; ?></select>
				</label>
				<button type="submit" class="gs-btn gs-btn--sm">Lọc</button>
			</form>
		</div>
		<?php
    }

    public static function compareButton(): void
    {
        global $product;
        if ($product instanceof \WC_Product) {
            printf(
                '<button type="button" class="gs-compare-btn" data-compare="%d" aria-pressed="false">So sánh</button>',
                (int) $product->get_id()
            );
        }
    }

    /** 3 trang nghiệp vụ: nội dung trang + container island + phương án không JS. */
    public static function islandPage(string $content): string
    {
        if (!is_page() || !in_the_loop() || !is_main_query()) {
            return $content;
        }
        $slug   = get_post_field('post_name', get_the_ID());
        $island = self::ISLAND_PAGES[$slug] ?? null;
        if (!$island) {
            return $content;
        }
        $show  = Setup::showroom();
        $props = [
            'policy'  => home_url('/chinh-sach-bao-ve-du-lieu-ca-nhan/'),
            'hotline' => $show['hotline'],
            'address' => $show['address'],
            'hours'   => $show['hours'],
        ];
        $fallback = sprintf('<noscript><p>Chức năng này cần JavaScript. Vui lòng bật JavaScript hoặc gọi hotline %s.</p></noscript>', esc_html($show['hotline']));
        return $content . sprintf(
            '<div class="gs-scope gs-island gs-island--%1$s" data-island="%1$s" data-props="%2$s"><p class="gs-island__loading" aria-live="polite">Đang tải…</p></div>%3$s',
            esc_attr($island), esc_attr(wp_json_encode($props)), $fallback
        );
    }
}

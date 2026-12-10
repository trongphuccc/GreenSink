<?php

namespace GreenSink\Booking\Services;

defined('ABSPATH') || exit;

/**
 * Dữ liệu sản phẩm cho các island (Live Search, Filter, Compare, Estimate, Chatbot).
 * Mọi giá/tồn lấy trực tiếp từ WooCommerce tại thời điểm gọi – không cache, không nhân bản.
 */
final class CatalogService
{
    public const CATEGORIES = ['bon-cau' => 'Bồn cầu', 'lavabo' => 'Lavabo', 'sen-voi' => 'Sen vòi', 'phu-kien' => 'Phụ kiện'];
    public const SWATCH     = ['trang-chrome' => '#FAF9F6', 'xam-da' => '#8E8F8A', 'den-nham' => '#1A1C1B', 'chrome' => '#C9CBCC'];
    /** GIẢ ĐỊNH: chất liệu theo nhóm sản phẩm (dùng cho bảng so sánh). */
    public const MATERIAL   = ['bon-cau' => 'Sứ vệ sinh tráng men', 'lavabo' => 'Sứ vệ sinh tráng men', 'sen-voi' => 'Đồng thau mạ chrome', 'phu-kien' => 'Inox 304 mạ chrome'];
    public const ORDERBY    = ['menu_order', 'price', 'price-desc', 'date', 'name'];

    public static function vnd(float $v): string
    {
        return number_format($v, 0, ',', '.') . ' ₫';
    }

    public static function stock(\WC_Product $p): array
    {
        $qty = $p->managing_stock() ? (int) $p->get_stock_quantity() : null;
        if ($p->is_type('variable')) {
            $qty = 0;
            foreach ($p->get_children() as $vid) {
                $v = wc_get_product($vid);
                if ($v && $v->is_in_stock()) {
                    $qty += max(0, (int) $v->get_stock_quantity());
                }
            }
        }
        if (!$p->is_in_stock() || $qty === 0) {
            return ['status' => 'out', 'qty' => 0, 'label' => 'Hết hàng'];
        }
        if ($qty !== null && $qty <= 3) {
            return ['status' => 'low', 'qty' => $qty, 'label' => "Còn $qty sản phẩm"];
        }
        return ['status' => 'in', 'qty' => $qty, 'label' => 'Còn hàng'];
    }

    public static function dims(\WC_Product $p): ?array
    {
        $d = [(float) $p->get_length(), (float) $p->get_width(), (float) $p->get_height()];
        return array_filter($d) ? array_map('intval', $d) : null;
    }

    public static function category(\WC_Product $p): ?array
    {
        foreach (wp_get_post_terms($p->get_id(), 'product_cat') as $t) {
            if (isset(self::CATEGORIES[$t->slug])) {
                return ['slug' => $t->slug, 'name' => $t->name];
            }
        }
        return null;
    }

    public static function brand(\WC_Product $p): string
    {
        $names = wp_get_post_terms($p->get_id(), 'pa_thuong-hieu', ['fields' => 'names']);
        return is_wp_error($names) || !$names ? '' : (string) $names[0];
    }

    /** Biến thể hoàn thiện kèm giá/tồn thật; SP đơn trả 1 phần tử theo thuộc tính hoàn thiện. */
    public static function finishes(\WC_Product $p): array
    {
        $out = [];
        if ($p->is_type('variable')) {
            foreach ($p->get_children() as $vid) {
                $v    = wc_get_product($vid);
                $slug = $v ? (string) ($v->get_attributes()['pa_hoan-thien'] ?? '') : '';
                if (!$v || $slug === '' || !$v->is_purchasable()) {
                    continue;
                }
                $term  = get_term_by('slug', $slug, 'pa_hoan-thien');
                $out[] = [
                    'slug' => $slug, 'name' => $term ? $term->name : $slug, 'swatch' => self::SWATCH[$slug] ?? '#ccc',
                    'price' => (float) $v->get_price(), 'in_stock' => $v->is_in_stock(), 'variation_id' => $v->get_id(),
                ];
            }
            return $out;
        }
        foreach (wp_get_post_terms($p->get_id(), 'pa_hoan-thien') as $t) {
            $out[] = ['slug' => $t->slug, 'name' => $t->name, 'swatch' => self::SWATCH[$t->slug] ?? '#ccc', 'price' => (float) $p->get_price(), 'in_stock' => $p->is_in_stock(), 'variation_id' => 0];
        }
        return $out;
    }

    /** Thẻ sản phẩm (JSON) dùng chung cho mọi island. */
    public static function card(\WC_Product $p): array
    {
        $img  = (int) $p->get_image_id();
        $src  = $img ? wp_get_attachment_image_src($img, 'woocommerce_thumbnail') : null;
        $min  = (float) ($p->is_type('variable') ? $p->get_variation_price('min') : $p->get_price());
        $max  = (float) ($p->is_type('variable') ? $p->get_variation_price('max') : $p->get_price());
        $cat  = self::category($p);
        $m    = (string) get_post_meta($p->get_id(), '_gs_model', true);
        return [
            'id'       => $p->get_id(),
            'name'     => $p->get_name(),
            'sku'      => $p->get_sku(),
            'url'      => $p->get_permalink(),
            'type'     => $p->get_type(),
            'image'    => $src ? ['src' => $src[0], 'w' => $src[1], 'h' => $src[2], 'srcset' => (string) wp_get_attachment_image_srcset($img, 'woocommerce_thumbnail')] : null,
            'price'    => $min,
            'priceMax' => $max,
            'priceLabel' => $min === $max ? self::vnd($min) : self::vnd($min) . ' – ' . self::vnd($max),
            'stock'    => self::stock($p),
            'brand'    => self::brand($p),
            'category' => $cat,
            'material' => $cat ? (self::MATERIAL[$cat['slug']] ?? '') : '',
            'dims'     => self::dims($p),
            'weight'   => (float) $p->get_weight(),
            'finishes' => self::finishes($p),
            'canAdd'   => $p->is_type('simple') && $p->is_purchasable() && $p->is_in_stock(),
            'model'    => $m,
            'has3d'    => $m !== '',
        ];
    }

    /** Live Search (E-01): khớp mọi từ trên _gs_norm; không có kết quả thì thử dạng đồng nghĩa ("toilet" → "bon cau"). */
    public static function search(string $q, int $limit = 6): array
    {
        $norm = VietnameseNormalizer::normalize($q);
        if (mb_strlen($norm) < 2) {
            return [];
        }
        $ids = self::idsMatching($norm);
        if (!$ids) {
            $canon = VietnameseNormalizer::canonical($norm);
            $ids   = $canon !== $norm ? self::idsMatching($canon) : [];
        }
        $cards = array_map(static fn ($id) => self::card(wc_get_product($id)), $ids);
        // Ưu tiên còn hàng, giữ thứ tự liên quan.
        usort($cards, static fn ($a, $b) => ($a['stock']['status'] === 'out') <=> ($b['stock']['status'] === 'out'));
        return array_slice($cards, 0, $limit);
    }

    /** @return int[] */
    public static function idsMatching(string $norm, array $extraTax = []): array
    {
        $meta = ['relation' => 'AND'];
        foreach (array_slice(array_unique(explode(' ', $norm)), 0, 6) as $tok) {
            if ($tok !== '') {
                $meta[] = ['key' => '_gs_norm', 'value' => $tok, 'compare' => 'LIKE'];
            }
        }
        $q = new \WP_Query([
            'post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 24,
            'no_found_rows' => true, 'meta_query' => $meta, 'tax_query' => array_merge([self::visibleTax()], $extraTax), // phpcs:ignore WordPress.DB.SlowDBQuery
            'orderby' => 'menu_order title', 'order' => 'ASC',
        ]);
        return array_map('intval', $q->posts);
    }

    private static function visibleTax(): array
    {
        return ['taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => ['exclude-from-catalog'], 'operator' => 'NOT IN'];
    }

    /** Chuẩn hóa tham số lọc (dùng chung REST + form GET không JS). */
    public static function filterArgs(array $in): array
    {
        $brands = $in['thuong-hieu'] ?? [];
        $brands = is_array($brands) ? $brands : explode(',', (string) $brands);
        $brands = array_values(array_filter(array_map('sanitize_title', $brands), static fn ($b) => isset(\GreenSink\Booking\Database\Seeder::BRANDS[$b]) || term_exists($b, 'pa_thuong-hieu')));
        $cat    = sanitize_title($in['product_cat'] ?? '');
        $order  = sanitize_key($in['orderby'] ?? 'menu_order');
        return [
            'product_cat' => isset(self::CATEGORIES[$cat]) ? $cat : '',
            'thuong-hieu' => $brands,
            'min_price'   => isset($in['min_price']) && $in['min_price'] !== '' ? max(0, (int) $in['min_price']) : null,
            'max_price'   => isset($in['max_price']) && $in['max_price'] !== '' ? max(0, (int) $in['max_price']) : null,
            'con-hang'    => !empty($in['con-hang']),
            'orderby'     => in_array($order, self::ORDERBY, true) ? $order : 'menu_order',
            'paged'       => max(1, (int) ($in['paged'] ?? 1)),
            'per_page'    => min(48, max(1, (int) ($in['per_page'] ?? 12))),
        ];
    }

    /**
     * AJAX Filter (E-03). Lọc giá/tồn/sắp xếp trên bảng wc_product_meta_lookup của Woo.
     * ponytail: lọc + sắp xếp trong PHP sau khi lấy ID theo danh mục/thương hiệu – đủ nhanh cho vài trăm SP; chuyển sang JOIN SQL nếu catalog > 2.000 SP.
     */
    public static function filter(array $in): array
    {
        global $wpdb;
        $a   = self::filterArgs($in);
        $tax = [self::visibleTax()];
        if ($a['product_cat']) {
            $tax[] = ['taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => [$a['product_cat']]];
        }
        if ($a['thuong-hieu']) {
            $tax[] = ['taxonomy' => 'pa_thuong-hieu', 'field' => 'slug', 'terms' => $a['thuong-hieu']];
        }
        $ids = (new \WP_Query([
            'post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 500, 'no_found_rows' => true,
            'tax_query' => $tax, 'orderby' => 'menu_order title', 'order' => 'ASC', // phpcs:ignore WordPress.DB.SlowDBQuery
        ]))->posts;
        $rows = [];
        if ($ids) {
            $place = implode(',', array_fill(0, count($ids), '%d'));
            $res   = $wpdb->get_results($wpdb->prepare("SELECT product_id, min_price, max_price, stock_status, total_sales FROM {$wpdb->prefix}wc_product_meta_lookup WHERE product_id IN ($place)", ...$ids), ARRAY_A);
            foreach ($res as $r) {
                $rows[(int) $r['product_id']] = $r;
            }
        }
        $list = [];
        foreach ($ids as $pos => $id) {
            $r = $rows[$id] ?? ['min_price' => 0, 'max_price' => 0, 'stock_status' => 'instock'];
            if ($a['min_price'] !== null && (float) $r['max_price'] < $a['min_price']) { continue; }
            if ($a['max_price'] !== null && (float) $r['min_price'] > $a['max_price']) { continue; }
            if ($a['con-hang'] && $r['stock_status'] !== 'instock') { continue; }
            $list[] = ['id' => (int) $id, 'pos' => $pos, 'min' => (float) $r['min_price'], 'max' => (float) $r['max_price'], 'date' => get_post_time('U', true, $id), 'name' => get_the_title($id)];
        }
        usort($list, static fn ($x, $y) => match ($a['orderby']) {
            'price' => [$x['min'], $x['pos']] <=> [$y['min'], $y['pos']],
            'price-desc' => [$y['max'], $x['pos']] <=> [$x['max'], $y['pos']],
            'date' => $y['date'] <=> $x['date'],
            'name' => strcoll((string) $x['name'], (string) $y['name']),
            default => $x['pos'] <=> $y['pos'],
        });
        $total = count($list);
        $pages = max(1, (int) ceil($total / $a['per_page']));
        $page  = min($a['paged'], $pages);
        $slice = array_slice($list, ($page - 1) * $a['per_page'], $a['per_page']);
        return [
            'items' => array_map(static fn ($r) => self::card(wc_get_product($r['id'])), $slice),
            'total' => $total, 'page' => $page, 'pages' => $pages, 'args' => $a,
        ];
    }

    /** Dữ liệu cho form lọc: thương hiệu + khoảng giá thật của catalog. */
    public static function facets(): array
    {
        global $wpdb;
        $brands = get_terms(['taxonomy' => 'pa_thuong-hieu', 'hide_empty' => true]);
        $range  = $wpdb->get_row("SELECT MIN(min_price) AS lo, MAX(max_price) AS hi FROM {$wpdb->prefix}wc_product_meta_lookup", ARRAY_A);
        return [
            'categories' => array_map(static fn ($s, $n) => ['slug' => $s, 'name' => $n], array_keys(self::CATEGORIES), self::CATEGORIES),
            'brands'     => is_wp_error($brands) ? [] : array_map(static fn ($t) => ['slug' => $t->slug, 'name' => $t->name], $brands),
            'price'      => ['min' => (int) ($range['lo'] ?? 0), 'max' => (int) ($range['hi'] ?? 0)],
            'quick'      => [[0, 3000000, 'Dưới 3 triệu'], [3000000, 8000000, '3 đến 8 triệu'], [8000000, 15000000, '8 đến 15 triệu'], [15000000, null, 'Trên 15 triệu']],
        ];
    }

    /** So sánh tối đa 3 SP (E-04). */
    public static function compare(array $ids): array
    {
        $ids = array_slice(array_values(array_unique(array_filter(array_map('absint', $ids)))), 0, 3);
        $out = [];
        foreach ($ids as $id) {
            $p = wc_get_product($id);
            if ($p && $p->is_visible() && in_array($p->get_type(), ['simple', 'variable'], true)) {
                $out[] = self::card($p);
            }
        }
        return $out;
    }

    /**
     * Dự toán trọn bộ (E-05): tính tổng PHÍA MÁY CHỦ từ giá Woo thật.
     * @param array<array{product_id:int,finish?:string}> $items
     */
    public static function estimate(array $items): array
    {
        $lines = [];
        $total = 0.0;
        $seen  = [];
        foreach (array_slice($items, 0, 4) as $it) {
            $p = wc_get_product(absint($it['product_id'] ?? 0));
            if (!$p || !in_array($p->get_type(), ['simple', 'variable'], true) || !$p->is_visible()) {
                continue;
            }
            $cat = self::category($p);
            if (!$cat || isset($seen[$cat['slug']])) {
                continue; // 1 món mỗi nhóm
            }
            $seen[$cat['slug']] = true;
            $finish = sanitize_title($it['finish'] ?? '');
            $line   = ['category' => $cat, 'product_id' => $p->get_id(), 'variation_id' => 0, 'name' => $p->get_name(), 'sku' => $p->get_sku(), 'finish' => null, 'url' => $p->get_permalink()];
            if ($p->is_type('variable')) {
                $opts   = self::finishes($p);
                $chosen = null;
                foreach ($opts as $o) {
                    if ($o['slug'] === $finish) { $chosen = $o; }
                }
                $chosen ??= $opts[0] ?? null;
                if (!$chosen) {
                    continue;
                }
                $v                    = wc_get_product($chosen['variation_id']);
                $line['variation_id'] = $chosen['variation_id'];
                $line['finish']       = $chosen['name'];
                $line['sku']          = $v ? $v->get_sku() : $line['sku'];
                $line['price']        = (float) ($v ? $v->get_price() : 0);
                $line['in_stock']     = $v && $v->is_in_stock();
            } else {
                $f                = self::finishes($p);
                $line['finish']   = $f[0]['name'] ?? null;
                $line['price']    = (float) $p->get_price();
                $line['in_stock'] = $p->is_in_stock();
            }
            $line['priceLabel'] = self::vnd($line['price']);
            $total += $line['price'];
            $lines[] = $line;
        }
        $note = $lines ? 'Bộ dự toán: ' . implode('; ', array_map(static fn ($l) => $l['sku'] . ($l['finish'] ? ' (' . $l['finish'] . ')' : ''), $lines)) . '. Tạm tính ' . self::vnd($total) . '.' : '';
        return ['lines' => $lines, 'total' => $total, 'totalLabel' => self::vnd($total), 'allInStock' => !in_array(false, array_column($lines, 'in_stock'), true), 'note' => $note];
    }
}

<?php

namespace GreenSink\Theme;

defined('ABSPATH') || exit;

/** Dữ liệu 4 chương trang chủ lấy thật từ WooCommerce (danh mục + term meta _gs_model / _gs_featured_product). */
final class Home
{
    public const ORDER = ['bon-cau', 'lavabo', 'sen-voi', 'phu-kien'];

    public const FINISH_LABELS = ['trang-chrome' => 'Trắng chrome', 'xam-da' => 'Xám đá', 'den-nham' => 'Đen nhám', 'chrome' => 'Chrome'];
    public const FINISH_SWATCH = ['trang-chrome' => '#FAF9F6', 'xam-da' => '#8E8F8A', 'den-nham' => '#1A1C1B', 'chrome' => '#C9CBCC'];

    /** Đợt 6: mã `_gs_model` dùng chung một mô hình thật (các mã còn lại: tên tệp = mã). */
    public const GLB_ALIAS = ['bon-cau-hai-khoi' => 'bon-cau', 'lavabo-tron' => 'lavabo'];

    private static ?array $cache = null;

    /**
     * URL mô hình thật assets/models/<tệp>.glb (CC0, nguồn ở assets/models/CREDITS.md) hoặc '' nếu mã chưa có tệp
     * → khi đó ẩn tab "Mô hình 3D 360°" / nút "Xem 3D", không dựng mô hình thủ tục thay thế.
     */
    public static function glb(string $model): string
    {
        $f = self::GLB_ALIAS[$model] ?? $model;
        if (!preg_match('/^[a-z0-9-]+$/', $f)) {
            return '';
        }
        $path = get_stylesheet_directory() . "/assets/models/$f.glb";
        return is_file($path) ? Assets::url("models/$f.glb") . '?v=' . filemtime($path) : '';
    }

    /** @return list<array> */
    public static function chapters(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $out = [];
        foreach (self::ORDER as $slug) {
            $term = get_term_by('slug', $slug, 'product_cat');
            if (!$term) {
                continue;
            }
            $products = wc_get_products(['category' => [$slug], 'status' => 'publish', 'limit' => -1]);
            $prices   = [];
            $inStock  = 0;
            $finishes = [];
            foreach ($products as $p) {
                $prices[] = (float) ($p->is_type('variable') ? $p->get_variation_price('min') : $p->get_price());
                if ($p->is_in_stock()) {
                    $inStock++;
                }
                foreach (wc_get_product_terms($p->get_id(), 'pa_hoan-thien', ['fields' => 'slugs']) as $f) {
                    $finishes[$f] = true;
                }
            }
            $featured = wc_get_product((int) get_term_meta($term->term_id, '_gs_featured_product', true));
            $dims     = $featured ? Product::dims($featured) : null;
            $finish   = $featured ? Product::defaultFinish($featured) : 'trang-chrome';
            // Đợt 5.1: nút "Xem 3D" của chương dựng đúng hình khối của mẫu tiêu biểu (ảnh ↔ 3D khớp 1-1).
            $model    = ($featured ? get_post_meta($featured->get_id(), '_gs_model', true) : '') ?: get_term_meta($term->term_id, '_gs_model', true) ?: $slug;

            $out[] = [
                'slug'     => $slug,
                'name'     => $term->name,
                'url'      => get_term_link($term),
                'min'      => $prices ? min($prices) : 0,
                'count'    => $inStock,
                'finishes' => array_values(array_intersect(array_keys(self::FINISH_LABELS), array_keys($finishes))),
                'featured' => $featured,
                'price'    => $featured ? Product::finishPrice($featured, $finish) : 0,
                'finish'   => $finish,
                'dims'     => $dims,
                'ref'      => [
                    'model'  => $model,
                    'glb'    => self::glb($model),
                    'finish' => $finish,
                    'dims'   => $dims,
                    'name'   => $featured ? $featured->get_name() : $term->name,
                ],
            ];
        }
        return self::$cache = $out;
    }

    public static function mm(?array $d): string
    {
        return $d ? implode(' × ', array_map(static fn ($v) => number_format_i18n($v), $d)) . ' mm' : '';
    }

    /**
     * Ảnh thật tách nền của Sân khấu 3D trang chủ (scripts/make-stage-real.py → assets/stage-real/).
     * @return array{0:string,1:int,2:int} [url, rộng, cao] – rộng/cao in vào <img> để giữ CLS = 0.
     */
    public static function stage(string $name): array
    {
        static $memo = [];
        if (!isset($memo[$name])) {
            $size        = @getimagesize(get_stylesheet_directory() . "/assets/stage-real/$name.webp") ?: [800, 800];
            $memo[$name] = [Assets::url("stage-real/$name.webp"), (int) $size[0], (int) $size[1]];
        }
        return $memo[$name];
    }

    /** <img> ảnh sân khấu: kích thước thật, lazy trừ ảnh Hero (phần tử LCP). */
    public static function stageImg(string $name, string $class, string $alt = '', bool $lcp = false): string
    {
        [$src, $w, $h] = self::stage($name);
        return sprintf(
            '<img class="%s" src="%s" width="%d" height="%d" alt="%s" decoding="async"%s>',
            esc_attr($class), esc_url($src), $w, $h, esc_attr($alt), $lcp ? ' fetchpriority="high"' : ' loading="lazy"'
        );
    }
}

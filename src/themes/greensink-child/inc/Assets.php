<?php

namespace GreenSink\Theme;

defined('ABSPATH') || exit;

/** Đọc manifest.json do Vite sinh và enqueue CSS + ES module (kèm modulepreload cho chunk dùng chung). */
final class Assets
{
    private static ?array $manifest = null;

    public static function init(): void
    {
        add_action('wp_enqueue_scripts', [self::class, 'enqueue'], 9999);
        // Ảnh SP đã thay bằng Studio (ảnh + 3D) → tắt gallery Woo: bỏ zoom/flexslider/photoswipe (JS + CSS).
        add_action('after_setup_theme', static function (): void {
            foreach (['wc-product-gallery-zoom', 'wc-product-gallery-lightbox', 'wc-product-gallery-slider'] as $f) {
                remove_theme_support($f);
            }
        }, 20);
        add_action('wp_head', [self::class, 'preloads'], 2);
        add_action('template_redirect', [self::class, 'compress'], 0);
        add_filter('style_loader_tag', [self::class, 'asyncIcons'], 10, 2);
    }

    /** PC-02: nén gzip HTML trang khách bằng zlib của PHP (XAMPP mặc định tắt mod_deflate). */
    public static function compress(): void
    {
        if (!headers_sent() && extension_loaded('zlib') && !ini_get('zlib.output_compression') && !in_array('ob_gzhandler', ob_list_handlers(), true)) {
            ob_start('ob_gzhandler');
        }
    }

    /** Font icon của Storefront (80 KB) chỉ trang trí → tải không chặn render. */
    public static function asyncIcons(string $tag, string $handle): string
    {
        if ($handle !== 'storefront-icons' || is_admin()) {
            return $tag;
        }
        return str_replace("media='all'", "media='print' onload=\"this.media='all'\"", $tag) . '<noscript>' . $tag . '</noscript>';
    }

    public static function manifest(): array
    {
        if (self::$manifest === null) {
            $file           = get_stylesheet_directory() . '/assets/dist/manifest.json';
            self::$manifest = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        }
        return self::$manifest;
    }

    public static function url(string $path = ''): string
    {
        return get_stylesheet_directory_uri() . '/assets/' . ltrim($path, '/');
    }

    public static function enqueue(): void
    {
        // Font Google của Storefront → bỏ (0 CDN ngoài); font tự host in ở Boot::fonts().
        wp_dequeue_style('storefront-fonts');
        if (is_front_page()) {
            wp_dequeue_style('wp-block-library');
            wp_dequeue_style('wc-blocks-style');
            wp_dequeue_style('storefront-gutenberg-blocks');
        }

        // jQuery không chặn render: jQuery + mọi script phụ thuộc nó (kể cả script defer Woo đặt ở <head>) xuống footer,
        // bỏ jquery-migrate. Script defer vẫn chạy sau khi parse như cũ; inline wc_print_js in sau footer scripts.
        $scripts = wp_scripts();
        if (isset($scripts->registered['jquery'])) {
            $scripts->registered['jquery']->deps = array_values(array_diff($scripts->registered['jquery']->deps, ['jquery-migrate']));
        }
        $memo  = [];
        $needs = static function (string $h) use (&$needs, &$memo, $scripts): bool {
            if (isset($memo[$h])) {
                return $memo[$h];
            }
            $memo[$h] = false; // chặn vòng lặp phụ thuộc
            foreach ($scripts->registered[$h]->deps ?? [] as $d) {
                if ($d === 'jquery' || $d === 'jquery-core' || $needs($d)) {
                    return $memo[$h] = true;
                }
            }
            return false;
        };
        foreach (array_keys($scripts->registered) as $h) {
            if (in_array($h, ['jquery', 'jquery-core'], true) || $needs($h)) {
                $scripts->add_data($h, 'group', 1);
            }
        }
        // Trang SP / danh mục / cửa hàng không có nội dung block → bỏ CSS block (≈ 60 KB chặn render).
        if (function_exists('is_woocommerce') && is_woocommerce()) {
            wp_dequeue_style('wp-block-library');
            wp_dequeue_style('wc-blocks-style');
            wp_dequeue_style('storefront-gutenberg-blocks');
        }

        $entry = self::manifest()['src/main.ts'] ?? null;
        if (!$entry) {
            return;
        }
        foreach ($entry['css'] ?? [] as $i => $css) {
            wp_enqueue_style('gs-app' . ($i ? "-$i" : ''), self::url('dist/' . $css), ['storefront-style', 'storefront-woocommerce-style'], null);
        }
        wp_enqueue_script_module('gs-main', self::url('dist/' . $entry['file']), [], null);
    }

    public static function preloads(): void
    {
        $m = self::manifest();
        foreach ($m['src/main.ts']['imports'] ?? [] as $key) {
            if (!empty($m[$key]['file'])) {
                printf('<link rel="modulepreload" href="%s">' . "\n", esc_url(self::url('dist/' . $m[$key]['file'])));
            }
        }
    }
}

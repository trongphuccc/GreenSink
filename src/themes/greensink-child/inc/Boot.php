<?php

namespace GreenSink\Theme;

defined('ABSPATH') || exit;

/**
 * gs-boot: script cổ điển nhỏ trong <head> mang dữ liệu GS_BOOT (wp_localize_script không gắn được vào ES module),
 * chạy trước module chính. Kèm @font-face tự host + preload font cho phần tử LCP.
 */
final class Boot
{
    public static function init(): void
    {
        add_action('wp_enqueue_scripts', [self::class, 'enqueue'], 5);
        add_action('wp_head', [self::class, 'fonts'], 1);
    }

    public static function enqueue(): void
    {
        $ver = (string) filemtime(get_stylesheet_directory() . '/assets/boot.js');
        wp_enqueue_script('gs-boot', Assets::url('boot.js'), [], $ver, ['in_footer' => false]);

        $data = [
            'page' => is_front_page() ? 'home' : (function_exists('is_product') && is_product() ? 'product' : 'other'),
            'i18n' => ['view3d' => 'Xem 3D', 'close' => 'Đóng'],
            // Đợt 2 – island: REST greensink/v1 + Store API của Woo (nonce gắn theo phiên người dùng hiện tại).
            'rest'        => esc_url_raw(rest_url('greensink/v1/')),
            'store'       => esc_url_raw(rest_url('wc/store/v1/')),
            'nonce'       => wp_create_nonce('wp_rest'),
            'publicNonce' => wp_create_nonce('gs_public'),
            'storeNonce'  => wp_create_nonce('wc_store_api'),
            'urls'        => [
                'home'     => home_url('/'),
                'cart'     => function_exists('wc_get_cart_url') ? wc_get_cart_url() : '',
                'checkout' => function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : '',
                'shop'     => function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : '',
                'booking'  => home_url('/dat-lich/'),
                'lookup'   => home_url('/tra-cuu/'),
                'policy'   => home_url('/chinh-sach-bao-ve-du-lieu-ca-nhan/'),
            ],
        ];
        if (is_front_page()) {
            $data['home'] = ['chapters' => array_map(static fn ($c) => $c['ref'], Home::chapters())];
        }
        wp_localize_script('gs-boot', 'GS_BOOT', $data);
    }

    public static function fonts(): void
    {
        $dir   = Assets::url('fonts/');
        $faces = '';
        $vi    = 'U+0102-0103,U+0110-0111,U+0128-0129,U+0168-0169,U+01A0-01A1,U+01AF-01B0,U+0300-0301,U+0303-0304,U+0308-0309,U+0323,U+0329,U+1EA0-1EF9,U+20AB';
        $latin = 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD';
        foreach ([400, 500, 600] as $w) {
            foreach (['vietnamese' => $vi, 'latin' => $latin] as $subset => $range) {
                $faces .= sprintf(
                    "@font-face{font-family:'Be Vietnam Pro';font-style:normal;font-weight:%d;font-display:swap;src:url(%sbe-vietnam-pro-%s-%d-normal.woff2) format('woff2');unicode-range:%s}",
                    $w, esc_url($dir), $subset, $w, $range
                );
            }
        }
        foreach (['latin-600', 'vietnamese-600', 'latin-400'] as $f) {
            printf('<link rel="preload" href="%sbe-vietnam-pro-%s-normal.woff2" as="font" type="font/woff2" crossorigin>' . "\n", esc_url($dir), esc_attr($f));
        }
        echo '<style id="gs-fonts">' . $faces . "</style>\n"; // phpcs:ignore -- nội dung tĩnh, URL đã escape
    }
}

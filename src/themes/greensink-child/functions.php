<?php
/** GreenSink Child – nạp các lớp giao diện (namespace GreenSink\Theme). */
defined('ABSPATH') || exit;

foreach (['Assets', 'Boot', 'Setup', 'Home', 'Product', 'Shop'] as $gsClass) {
    require_once __DIR__ . "/inc/{$gsClass}.php";
}

GreenSink\Theme\Assets::init();
GreenSink\Theme\Boot::init();
GreenSink\Theme\Setup::init();
GreenSink\Theme\Shop::init();
add_action('wp', [GreenSink\Theme\Product::class, 'init']);

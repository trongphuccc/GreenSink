<?php
/** Xuất danh sách SP + 4 chương cho scripts/render-posters.mjs (JSON ra stdout). */
if (PHP_SAPI !== 'cli') { exit(1); }
$env = require __DIR__ . '/setup.env.php';
$_SERVER['HTTP_HOST'] = 'localhost'; $_SERVER['REQUEST_URI'] = '/greensink/';
require $env['wp_path'] . '/wp-load.php';
$products = [];
foreach (wc_get_products(['limit' => -1, 'status' => 'publish']) as $p) {
    $model = get_post_meta($p->get_id(), '_gs_model', true);
    if (!$model) continue;
    $products[] = [
        'sku' => $p->get_sku(), 'model' => $model,
        'finish' => GreenSink\Theme\Product::defaultFinish($p),
    ];
}
$chapters = array_map(static fn ($c) => $c['ref'], GreenSink\Theme\Home::chapters());
echo json_encode(['products' => $products, 'chapters' => $chapters], JSON_UNESCAPED_UNICODE);

<?php
/**
 * GreenSink – cài đặt sạch WordPress + WooCommerce + Storefront trên XAMPP (không cần WP-CLI).
 * Chạy: C:\xampp\php\php.exe scripts\setup.php [--config] [--install] [--htaccess]
 * Tài khoản/biến cài đặt đọc từ scripts/setup.env.php (không commit mật khẩu thật ra ngoài nhóm).
 */
if (PHP_SAPI !== 'cli') { exit(1); }

$env  = require __DIR__ . '/setup.env.php';
$root = $env['wp_path'];
$args = array_slice($argv, 1);

if (in_array('--config', $args, true)) {
    $salts = '';
    foreach (['AUTH_KEY','SECURE_AUTH_KEY','LOGGED_IN_KEY','NONCE_KEY','AUTH_SALT','SECURE_AUTH_SALT','LOGGED_IN_SALT','NONCE_SALT'] as $k) {
        $salts .= sprintf("define( '%s', '%s' );\n", $k, bin2hex(random_bytes(32)));
    }
    $cfg = <<<PHP
<?php
// GreenSink – sinh bởi scripts/setup.php
define( 'DB_NAME', '{$env['db_name']}' );
define( 'DB_USER', '{$env['db_user']}' );
define( 'DB_PASSWORD', '{$env['db_pass']}' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', 'utf8mb4_unicode_ci' );

{$salts}
\$table_prefix = 'wp_';

define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
@ini_set( 'display_errors', '0' );

// Tắt cập nhật nền để debug.log luôn 0 byte (QA Đợt 1). KHÔNG bật OPcache trên máy này.
define( 'AUTOMATIC_UPDATER_DISABLED', true );
define( 'WP_AUTO_UPDATE_CORE', false );
define( 'DISALLOW_FILE_EDIT', true );
define( 'WP_POST_REVISIONS', 5 );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
require_once ABSPATH . 'wp-settings.php';

PHP;
    file_put_contents($root . '/wp-config.php', $cfg);
    echo "wp-config.php written\n";
}

if (in_array('--install', $args, true)) {
    define('WP_INSTALLING', true);
    $_SERVER['HTTP_HOST']   = 'localhost';
    $_SERVER['REQUEST_URI'] = '/greensink/';
    require $root . '/wp-load.php';
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    add_filter('pre_wp_mail', '__return_true');

    if (!is_blog_installed()) {
        wp_install($env['site_title'], $env['admin_user'], $env['admin_email'], false, '', wp_slash($env['admin_pass']), 'vi');
    }
    $url = 'http://localhost/greensink';
    update_option('siteurl', $url);
    update_option('home', $url);
    update_option('WPLANG', 'vi');
    update_option('timezone_string', 'Asia/Ho_Chi_Minh');
    update_option('date_format', 'd/m/Y');
    update_option('time_format', 'H:i');
    update_option('start_of_week', 1);
    update_option('permalink_structure', '/%postname%/');
    update_option('blogdescription', 'Thiết bị vệ sinh chính hãng – showroom TP.HCM');
    update_option('auto_update_core_major', 'disabled');
    update_option('auto_update_plugins', []);
    update_option('auto_update_themes', []);
    update_option('default_comment_status', 'closed');

    switch_theme('storefront');
    echo "installed: ", get_bloginfo('version'), "\n";
}

// Permalink /%postname%/ cần .htaccess (cũng dùng riêng sau khi nạp database/greensink.sql).
if (in_array('--install', $args, true) || in_array('--htaccess', $args, true)) {
    file_put_contents($root . '/.htaccess', "# BEGIN WordPress\n<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]\nRewriteBase /greensink/\nRewriteRule ^index\\.php$ - [L]\nRewriteCond %{REQUEST_FILENAME} !-f\nRewriteCond %{REQUEST_FILENAME} !-d\nRewriteRule . /greensink/index.php [L]\n</IfModule>\n# END WordPress\n");
    echo ".htaccess written\n";
}

if (in_array('--woo', $args, true)) {
    $_SERVER['HTTP_HOST']   = 'localhost';
    $_SERVER['REQUEST_URI'] = '/greensink/';
    require_once $root . '/wp-load.php';
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    wp_set_current_user(1);

    $opts = [
        'woocommerce_currency' => 'VND', 'woocommerce_currency_pos' => 'right_space',
        'woocommerce_price_thousand_sep' => '.', 'woocommerce_price_decimal_sep' => ',', 'woocommerce_price_num_decimals' => '0',
        'woocommerce_dimension_unit' => 'mm', 'woocommerce_weight_unit' => 'kg',
        'woocommerce_default_country' => 'VN', 'woocommerce_specific_allowed_countries' => ['VN'],
        'woocommerce_allowed_countries' => 'specific', 'woocommerce_ship_to_countries' => '',
        'woocommerce_store_address' => 'Showroom GreenSink', 'woocommerce_store_city' => 'TP. Hồ Chí Minh',
        'woocommerce_enable_guest_checkout' => 'yes', 'woocommerce_enable_checkout_login_reminder' => 'yes',
        'woocommerce_enable_signup_and_login_from_checkout' => 'yes', 'woocommerce_manage_stock' => 'yes',
        'woocommerce_hold_stock_minutes' => '60', 'woocommerce_notify_low_stock_amount' => '3', 'woocommerce_notify_no_stock_amount' => '0',
        'woocommerce_calc_taxes' => 'no', 'woocommerce_prices_include_tax' => 'yes',
        'woocommerce_custom_orders_table_enabled' => 'yes', 'woocommerce_custom_orders_table_data_sync_enabled' => 'no',
        'woocommerce_feature_custom_order_tables_enabled' => 'yes',
        'woocommerce_coming_soon' => 'no', 'woocommerce_store_pages_only' => 'no',
        'woocommerce_allow_tracking' => 'no', 'woocommerce_show_marketplace_suggestions' => 'no',
        'woocommerce_task_list_hidden' => 'yes', 'woocommerce_extended_task_list_hidden' => 'yes',
        'woocommerce_onboarding_profile' => ['skipped' => true], 'woocommerce_task_list_reminder_bar_hidden' => 'yes',
        'woocommerce_bacs_settings' => ['enabled' => 'yes', 'title' => 'Chuyển khoản ngân hàng',
            'description' => 'Chuyển khoản theo thông tin bên dưới, ghi mã đơn hàng ở nội dung. Đơn được xử lý sau khi GreenSink đối soát.',
            'instructions' => 'Nhân viên GreenSink sẽ đối soát và xác nhận đơn trong giờ làm việc.'],
        'woocommerce_bacs_accounts' => [['account_name' => 'CONG TY TNHH GREENSINK (DEMO)', 'account_number' => 'DEMO-0000000000',
            'bank_name' => 'Ngân hàng demo', 'sort_code' => '', 'iban' => '', 'bic' => '']],
        'woocommerce_cod_settings' => ['enabled' => 'yes', 'title' => 'Thanh toán khi nhận hàng (COD)',
            'description' => 'Thanh toán tiền mặt khi nhận và kiểm tra hàng.', 'instructions' => 'Vui lòng chuẩn bị tiền mặt khi nhận hàng.',
            'enable_for_methods' => [], 'enable_for_virtual' => 'yes'],
    ];
    if (!is_plugin_active('woocommerce/woocommerce.php')) {
        $r = activate_plugin('woocommerce/woocommerce.php');
        if (is_wp_error($r)) { fwrite(STDERR, $r->get_error_message() . "\n"); exit(1); }
        WC_Install::install();
    }
    foreach ($opts as $k => $v) { update_option($k, $v); }

    // Đường dẫn tiếng Việt: /san-pham/, /danh-muc/, /cua-hang/, /gio-hang/, /thanh-toan/, /tai-khoan/.
    update_option('woocommerce_permalinks', ['product_base' => 'san-pham', 'category_base' => 'danh-muc', 'tag_base' => 'the-san-pham', 'attribute_base' => '', 'use_verbose_page_rules' => false]);
    foreach (['shop' => ['cua-hang', 'Cửa hàng'], 'cart' => ['gio-hang', 'Giỏ hàng'], 'checkout' => ['thanh-toan', 'Thanh toán'], 'myaccount' => ['tai-khoan', 'Tài khoản']] as $p => [$slug, $title]) {
        $id = wc_get_page_id($p);
        if ($id > 0) { wp_update_post(['ID' => $id, 'post_name' => $slug, 'post_title' => $title]); }
    }
    // Trang Woo: giỏ hàng & thanh toán dùng shortcode cổ điển (gateway sandbox tự viết hiển thị ổn định).
    foreach (['cart' => '[woocommerce_cart]', 'checkout' => '[woocommerce_checkout]', 'myaccount' => '[woocommerce_my_account]'] as $p => $sc) {
        $id = wc_get_page_id($p);
        if ($id > 0) { wp_update_post(['ID' => $id, 'post_content' => '<!-- wp:shortcode -->' . $sc . '<!-- /wp:shortcode -->']); }
    }
    // Shipping zone TP.HCM đơn giản: miễn phí giao trong nội thành (demo).
    if (!WC_Shipping_Zones::get_zones()) {
        $z = new WC_Shipping_Zone();
        $z->set_zone_name('Việt Nam');
        $z->add_location('VN', 'country');
        $z->save();
        $z->add_shipping_method('free_shipping');
    }
    flush_rewrite_rules(false);
    echo "woo: ", WC()->version, " hpos=", get_option('woocommerce_custom_orders_table_enabled'), "\n";
}

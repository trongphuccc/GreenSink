<?php

namespace GreenSink\Booking\Services;

defined('ABSPATH') || exit;

/**
 * YC-16: vai trò `nhanvien_banhang` – KHÔNG có `manage_woocommerce` (CLAUDE.md).
 * Chỉ: Sản phẩm (sửa/đăng, không xóa, không quản lý danh mục), Đơn hàng HPOS (xem/sửa), Lịch hẹn, Tổng quan.
 */
final class Roles
{
    public const ROLE    = 'nhanvien_banhang';
    public const VERSION = '2';

    public const STAFF_CAPS = [
        'read', 'upload_files', 'view_admin_dashboard',
        // Sản phẩm
        'edit_products', 'edit_published_products', 'publish_products', 'edit_others_products', 'read_private_products', 'assign_product_terms',
        // Đơn hàng (HPOS dùng cùng bộ cap shop_order)
        'edit_shop_orders', 'edit_others_shop_orders', 'edit_published_shop_orders', 'read_private_shop_orders',
        // Riêng GreenSink
        'gs_manage_appointments', 'gs_view_dashboard',
    ];

    public const ADMIN_CAPS = ['gs_manage_appointments', 'gs_view_dashboard', 'gs_view_chat_logs', 'gs_manage_settings'];

    public static function install(): void
    {
        remove_role(self::ROLE);
        add_role(self::ROLE, 'Nhân viên bán hàng', array_fill_keys(self::STAFF_CAPS, true));
        $admin = get_role('administrator');
        foreach (self::ADMIN_CAPS as $cap) {
            $admin?->add_cap($cap);
        }
        update_option('gs_roles_version', self::VERSION);
    }

    public static function init(): void
    {
        if (get_option('gs_roles_version') !== self::VERSION) {
            self::install();
        }
        add_action('admin_menu', [self::class, 'trimMenus'], 999);
        add_action('admin_init', [self::class, 'blockWooScreens']);
        // WP chặn trang không có trong menu bằng wp_die(403) trước admin_init → chuyển hướng êm ở đây.
        add_action('admin_page_access_denied', [self::class, 'blockWooScreens']);
        foreach (['admin_enqueue_scripts', 'admin_print_scripts', 'admin_print_footer_scripts'] as $hook) {
            add_action($hook, [self::class, 'dropWcAdminScripts'], $hook === 'admin_enqueue_scripts' ? 9999 : 1);
        }
        add_filter('woocommerce_prevent_admin_access', [self::class, 'allowStaffAdmin']);
        add_filter('login_redirect', [self::class, 'loginRedirect'], 10, 3);
    }

    /**
     * Ứng dụng wc-admin (React) gọi /wc-admin/* và /wc-analytics/* vốn cần manage_woocommerce → 403 trên console.
     * Gọi rất sớm (từ file plugin chính) vì Woo đọc filter khi nạp lõi admin.
     */
    public static function disableWcAdminForStaff(bool $disabled): bool
    {
        // Woo có thể hỏi filter trước khi WP xác định người dùng → tự xác định (pluggable đã nạp từ trước plugins_loaded).
        if ($disabled || !function_exists('wp_get_current_user') || !is_admin()) {
            return $disabled;
        }
        $user = wp_get_current_user();
        return $user->exists() && !$user->has_cap('manage_woocommerce');
    }

    public static function isStaff(): bool
    {
        return current_user_can('gs_manage_appointments') && !current_user_can('manage_woocommerce');
    }

    public static function allowStaffAdmin(bool $prevent): bool
    {
        return self::isStaff() ? false : $prevent;
    }

    public static function loginRedirect(string $to, string $requested, $user): string
    {
        // Form wp-login luôn gửi redirect_to = admin_url() → coi như "không chỉ định" (nếu không WP đẩy về profile.php vì thiếu edit_posts).
        $default = !$requested || untrailingslashit($requested) === untrailingslashit(admin_url());
        if ($user instanceof \WP_User && in_array(self::ROLE, $user->roles, true) && $default) {
            return admin_url('admin.php?page=greensink');
        }
        return $to;
    }

    /** Gỡ menu/thông báo cần quyền mà nhân viên không có (tránh link dẫn tới 403). */
    public static function trimMenus(): void
    {
        if (!self::isStaff()) {
            return;
        }
        foreach (['tools.php', 'edit-comments.php', 'edit.php', 'woocommerce-marketing', 'wc-admin&path=/analytics/overview'] as $slug) {
            remove_menu_page($slug);
        }
        foreach (['wc-admin', 'wc-reports', 'wc-status', 'wc-addons', 'wc-settings', 'wc-admin&path=/customers', 'coupons-moved'] as $sub) {
            remove_submenu_page('woocommerce', $sub);
        }
        remove_submenu_page('edit.php?post_type=product', 'product_attributes');
        remove_submenu_page('edit.php?post_type=product', 'product-reviews');
        remove_submenu_page('index.php', 'update-core.php');
    }

    /**
     * Thanh wc-admin nhúng (embed) + khảo sát CES của Woo đọc /wc-admin/options – cần manage_woocommerce → 403 trên console.
     * Nhân viên không dùng 2 thành phần này nên gỡ khỏi hàng đợi; màn hình Sản phẩm / Đơn hàng HPOS vẫn chạy bằng PHP.
     */
    public static function dropWcAdminScripts(): void
    {
        if (!self::isStaff()) {
            return;
        }
        foreach (['wc-admin-app', 'wc-customer-effort-score', 'wc-admin-command-palette', 'wc-admin-wcsettings-deprecation'] as $h) {
            wp_dequeue_script($h);
            wp_dequeue_style($h);
        }
    }

    /** Trang Woo chỉ dành cho quản trị: chuyển hướng êm thay vì màn hình lỗi. */
    public static function blockWooScreens(): void
    {
        if (!self::isStaff() || wp_doing_ajax()) {
            return;
        }
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
        if (in_array($page, ['wc-admin', 'wc-reports', 'wc-settings', 'wc-status', 'wc-addons'], true)) {
            wp_safe_redirect(admin_url('admin.php?page=greensink'));
            exit;
        }
    }
}

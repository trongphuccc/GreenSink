<?php

namespace GreenSink\Booking\Controllers\Front;

use GreenSink\Booking\Gateways\AbstractMockGateway;

defined('ABSPATH') || exit;

/**
 * Trang mô phỏng cổng thanh toán cục bộ + callback.
 * GET  /?gs-pay={order_id}&key={order_key}  → hiển thị mã đơn, số tiền, mã GD và 3 nút.
 * POST cùng URL (do "cổng" gửi về)            → kiểm chữ ký HMAC + order_key + mã GD + số tiền + đơn còn `pending`.
 */
final class PaymentMockController
{
    public const GATEWAYS = ['gs_vnpay', 'gs_momo'];

    public static function init(): void
    {
        add_action('template_redirect', [self::class, 'route'], 1);
    }

    public static function url(\WC_Order $order): string
    {
        return add_query_arg(['gs-pay' => $order->get_id(), 'key' => $order->get_order_key()], home_url('/'));
    }

    public static function route(): void
    {
        if (!isset($_GET['gs-pay'])) { // phpcs:ignore WordPress.Security.NonceVerification -- xác thực bằng order_key + chữ ký HMAC
            return;
        }
        nocache_headers();
        $order = wc_get_order(absint($_GET['gs-pay'])); // phpcs:ignore WordPress.Security.NonceVerification
        $key   = isset($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
        if (!$order || !hash_equals($order->get_order_key(), $key) || !in_array($order->get_payment_method(), self::GATEWAYS, true)) {
            wp_die('Liên kết thanh toán không hợp lệ.', 'GreenSink', ['response' => 403]);
        }
        if ('POST' === ($_SERVER['REQUEST_METHOD'] ?? '')) {
            self::callback($order);
        }
        self::render($order);
    }

    private static function render(\WC_Order $order): void
    {
        $gateway = WC()->payment_gateways()->payment_gateways()[$order->get_payment_method()] ?? null;
        $txn     = (string) $order->get_meta('_gs_mock_txn');
        $amount  = AbstractMockGateway::amount($order);
        $data    = [
            'order'     => $order,
            'brand'     => $gateway instanceof AbstractMockGateway ? $gateway->brandLabel() : 'Cổng thanh toán',
            'txn'       => $txn,
            'amount'    => $amount,
            'pending'   => $order->has_status('pending'),
            'action'    => self::url($order),
            'signature' => fn (string $result) => AbstractMockGateway::sign($order->get_id(), $amount, $result, $txn),
        ];
        status_header(200);
        require dirname(__DIR__, 3) . '/Views/front/payment-mock.php';
        exit;
    }

    private static function callback(\WC_Order $order): void
    {
        // phpcs:disable WordPress.Security.NonceVerification -- "cổng" ký HMAC thay cho nonce
        $result = isset($_POST['result']) ? sanitize_key(wp_unslash($_POST['result'])) : '';
        $txn    = isset($_POST['txn']) ? sanitize_text_field(wp_unslash($_POST['txn'])) : '';
        $amount = isset($_POST['amount']) ? absint($_POST['amount']) : -1;
        $sig    = isset($_POST['sig']) ? sanitize_text_field(wp_unslash($_POST['sig'])) : '';
        // phpcs:enable

        $valid = AbstractMockGateway::verify($order->get_id(), $amount, $result, $txn, $sig)
            && hash_equals((string) $order->get_meta('_gs_mock_txn'), $txn)
            && $amount === AbstractMockGateway::amount($order);
        if (!$valid) {
            $order->add_order_note('Từ chối callback cổng mô phỏng: chữ ký, mã GD hoặc số tiền không khớp.');
            wp_die('Chữ ký giao dịch không hợp lệ.', 'GreenSink', ['response' => 400]);
        }
        // Chống gọi lặp: chỉ xử lý khi đơn còn chờ thanh toán.
        if (!$order->has_status('pending')) {
            wc_add_notice('Giao dịch này đã được xử lý trước đó.', 'notice');
            wp_safe_redirect($order->is_paid() ? $order->get_checkout_order_received_url() : wc_get_cart_url());
            exit;
        }

        switch ($result) {
            case 'success':
                $order->add_order_note(sprintf('Cổng mô phỏng báo THÀNH CÔNG. Mã GD %s, số tiền %s.', $txn, wc_price($amount)));
                $order->payment_complete($txn); // → Đang xử lý, trừ tồn kho đúng 1 lần
                wp_safe_redirect($order->get_checkout_order_received_url());
                exit;
            case 'failed':
                $order->update_status('failed', sprintf('Cổng mô phỏng báo THẤT BẠI. Mã GD %s.', $txn));
                wc_add_notice('Thanh toán chưa thành công. Bạn có thể thanh toán lại đơn hàng.', 'error');
                wp_safe_redirect($order->get_checkout_payment_url());
                exit;
            default: // cancelled
                $order->update_status('cancelled', sprintf('Khách HỦY giao dịch tại cổng mô phỏng. Mã GD %s. Đơn không được ghi nhận thanh toán.', $txn));
                wc_add_notice('Bạn đã hủy giao dịch. Giỏ hàng vẫn được giữ nguyên.', 'notice');
                wp_safe_redirect(wc_get_cart_url());
                exit;
        }
    }
}

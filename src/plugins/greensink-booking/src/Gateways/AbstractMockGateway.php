<?php

namespace GreenSink\Booking\Gateways;

use GreenSink\Booking\Controllers\Front\PaymentMockController;

defined('ABSPATH') || exit;

/**
 * Cổng thanh toán SANDBOX MÔ PHỎNG CỤC BỘ (YC-07, YC-08): không gọi máy chủ VNPAY/MoMo thật, không cần API key.
 * Luồng: process_payment() để đơn ở `pending` (chưa trừ tồn) → chuyển sang trang mô phỏng → callback ký HMAC-SHA256.
 */
abstract class AbstractMockGateway extends \WC_Payment_Gateway
{
    public const RESULTS = ['success', 'failed', 'cancelled'];

    /** Tiền tố mã giao dịch giả lập, ví dụ VNP / MOMO. */
    abstract protected function txnPrefix(): string;

    abstract public function brandLabel(): string;

    public function __construct()
    {
        $this->has_fields = false;
        $this->supports   = ['products'];
        $this->init_form_fields();
        $this->init_settings();
        $this->title       = $this->get_option('title');
        $this->description = $this->get_option('description');
        $this->enabled     = $this->get_option('enabled');
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
    }

    public function init_form_fields(): void
    {
        $this->form_fields = [
            'enabled'     => ['title' => 'Bật/Tắt', 'type' => 'checkbox', 'label' => 'Bật ' . $this->method_title, 'default' => 'yes'],
            'title'       => ['title' => 'Tiêu đề', 'type' => 'text', 'default' => $this->method_title],
            'description' => ['title' => 'Mô tả', 'type' => 'textarea', 'default' => 'Bản demo: chuyển tới trang mô phỏng cổng thanh toán cục bộ, không trừ tiền thật.'],
        ];
    }

    public function process_payment($order_id): array
    {
        $order = wc_get_order($order_id);
        if (!$order) {
            wc_add_notice('Không tìm thấy đơn hàng.', 'error');
            return ['result' => 'failure'];
        }
        // Mã GD giả lập mới cho mỗi lần chuyển sang cổng (thanh toán lại sau khi thất bại → mã mới).
        $txn = $this->txnPrefix() . current_time('ymdHis') . wp_rand(1000, 9999);
        $order->update_meta_data('_gs_mock_txn', $txn);
        $order->update_status('pending', sprintf('Chuyển tới %s (mã GD giả lập %s).', $this->method_title, $txn));
        $order->save();
        // Giỏ chỉ được xóa khi về trang "Đã nhận đơn" (Woo tự làm) → khách hủy vẫn giữ giỏ.
        return ['result' => 'success', 'redirect' => PaymentMockController::url($order)];
    }

    /** Số tiền nguyên VND dùng trong chữ ký (Woo lưu chuỗi thập phân). */
    public static function amount(\WC_Order $order): int
    {
        return (int) round((float) $order->get_total());
    }

    /** Chữ ký HMAC-SHA256 của chuỗi `order_id|amount|result|txn` với wp_salt('auth'). */
    public static function sign(int $orderId, int $amount, string $result, string $txn): string
    {
        return hash_hmac('sha256', implode('|', [$orderId, $amount, $result, $txn]), wp_salt('auth'));
    }

    public static function verify(int $orderId, int $amount, string $result, string $txn, string $signature): bool
    {
        return in_array($result, self::RESULTS, true)
            && hash_equals(self::sign($orderId, $amount, $result, $txn), $signature);
    }
}

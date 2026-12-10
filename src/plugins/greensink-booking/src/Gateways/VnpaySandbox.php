<?php

namespace GreenSink\Booking\Gateways;

defined('ABSPATH') || exit;

final class VnpaySandbox extends AbstractMockGateway
{
    public function __construct()
    {
        $this->id                 = 'gs_vnpay';
        $this->method_title       = 'VNPAY Sandbox (mô phỏng)';
        $this->method_description = 'Cổng VNPAY mô phỏng cục bộ cho bản demo: trang giả lập 3 kết quả, callback ký HMAC-SHA256.';
        parent::__construct();
    }

    protected function txnPrefix(): string
    {
        return 'VNP';
    }

    public function brandLabel(): string
    {
        return 'VNPAY Sandbox';
    }
}

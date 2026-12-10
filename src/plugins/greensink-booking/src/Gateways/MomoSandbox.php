<?php

namespace GreenSink\Booking\Gateways;

defined('ABSPATH') || exit;

final class MomoSandbox extends AbstractMockGateway
{
    public function __construct()
    {
        $this->id                 = 'gs_momo';
        $this->method_title       = 'Ví MoMo Sandbox (mô phỏng)';
        $this->method_description = 'Ví MoMo mô phỏng cục bộ cho bản demo: trang giả lập 3 kết quả, callback ký HMAC-SHA256.';
        parent::__construct();
    }

    protected function txnPrefix(): string
    {
        return 'MOMO';
    }

    public function brandLabel(): string
    {
        return 'MoMo Sandbox';
    }
}

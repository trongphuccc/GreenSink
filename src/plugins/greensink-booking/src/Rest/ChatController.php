<?php

namespace GreenSink\Booking\Rest;

use GreenSink\Booking\Services\ChatbotService;
use GreenSink\Booking\Services\RateLimiter;

defined('ABSPATH') || exit;

/** E-08 Chatbot cục bộ: POST /chat {message, session} – rate limit 30 tin/10 phút. */
final class ChatController
{
    public static function chat(\WP_REST_Request $req): \WP_REST_Response|\WP_Error
    {
        $in      = (array) $req->get_json_params();
        $message = trim((string) ($in['message'] ?? ''));
        $session = strtolower((string) ($in['session'] ?? ''));
        if ($message === '' || mb_strlen($message) > 500) {
            return RestRouter::error('gs_invalid', 'Tin nhắn từ 1 đến 500 ký tự.');
        }
        if (!preg_match('/^[a-f0-9]{32}$/', $session)) {
            $session = bin2hex(random_bytes(16));
        }
        if (!RateLimiter::hit('chat')) {
            return RestRouter::error('gs_rate', 'Bạn gửi hơi nhanh, vui lòng thử lại sau ít phút.', 429);
        }
        return new \WP_REST_Response(ChatbotService::reply($message, $session, get_current_user_id() ?: null) + ['session' => $session]);
    }
}

<?php

namespace GreenSink\Booking\Controllers\Admin;

use GreenSink\Booking\Models\ChatLog;

defined('ABSPATH') || exit;

/** GreenSink › Nhật ký Chatbot (chỉ quản trị viên): thống kê ý định + câu hỏi gần đây. */
final class ChatLogsController
{
    public static function render(): void
    {
        if (!current_user_can('gs_view_chat_logs')) {
            wp_die('Bạn không có quyền xem trang này.', 403);
        }
        $days   = (int) ($_GET['days'] ?? 30);
        $days   = in_array($days, [7, 30, 90], true) ? $days : 30;
        $intent = sanitize_key($_GET['intent'] ?? '');
        $stats  = ChatLog::intentStats($days);
        $total  = array_sum(array_column($stats, 'n'));
        $max    = $stats ? max(array_column($stats, 'n')) : 1;
        $recent = ChatLog::recent(60, $intent);
        require dirname(__DIR__, 3) . '/Views/admin/chat-logs.php';
    }
}

<?php

namespace GreenSink\Booking\Controllers\Admin;

use GreenSink\Booking\Models\Appointment;
use GreenSink\Booking\Models\AppointmentLog;
use GreenSink\Booking\Services\AppointmentService;

defined('ABSPATH') || exit;

/** GreenSink › Lịch hẹn: lọc, phân công, đổi trạng thái, nhật ký, xuất CSV. */
final class AppointmentsController
{
    private const CAP = 'gs_manage_appointments';
    private const PER_PAGE = 30;

    public static function render(): void
    {
        if (!current_user_can(self::CAP)) {
            wp_die('Bạn không có quyền xem trang này.', 403);
        }
        $id = absint($_GET['id'] ?? 0);
        if ($id && ($a = Appointment::find($id))) {
            $logs  = AppointmentLog::forAppointment($id);
            $staff = AppointmentService::staff();
            require dirname(__DIR__, 3) . '/Views/admin/appointment.php';
            return;
        }
        $f     = self::filters();
        $page  = max(1, absint($_GET['paged'] ?? 1));
        $rows  = Appointment::search($f, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $total = Appointment::count($f);
        $pages = (int) ceil($total / self::PER_PAGE);
        $staff = AppointmentService::staff();
        require dirname(__DIR__, 3) . '/Views/admin/appointments.php';
    }

    /** Bộ lọc đọc từ GET, đã làm sạch (Model chỉ nhận giá trị nằm trong danh sách hợp lệ). */
    public static function filters(): array
    {
        $date = static fn ($k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET[$k] ?? '')) ? $_GET[$k] : '';
        return [
            'date_from' => $date('date_from'),
            'date_to'   => $date('date_to'),
            'type'      => sanitize_key($_GET['type'] ?? ''),
            'status'    => sanitize_key($_GET['status'] ?? ''),
            'staff'     => absint($_GET['staff'] ?? 0),
            'q'         => sanitize_text_field(wp_unslash($_GET['q'] ?? '')),
        ];
    }

    /** admin-post: đổi trạng thái hoặc phân công. */
    public static function handle(): void
    {
        $id = absint($_POST['id'] ?? 0);
        if (!current_user_can(self::CAP)) {
            wp_die('Bạn không có quyền thực hiện thao tác này.', 403);
        }
        check_admin_referer('gs_appt_' . $id);
        $op  = sanitize_key($_POST['op'] ?? '');
        $res = match ($op) {
            'status' => AppointmentService::changeStatus($id, sanitize_key($_POST['to'] ?? ''), wp_unslash($_POST['reason'] ?? ''), get_current_user_id()),
            'assign' => AppointmentService::assign($id, absint($_POST['staff'] ?? 0), get_current_user_id()),
            default  => 'Thao tác không hợp lệ.',
        };
        $args = ['page' => 'gs-appointments', 'id' => $id];
        $args += $res === true ? ['gs_ok' => $op] : ['gs_err' => rawurlencode($res)];
        wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
        exit;
    }

    /** admin-post: CSV UTF-8 có BOM để Excel đọc đúng tiếng Việt; áp cùng bộ lọc màn hình danh sách. */
    public static function export(): void
    {
        if (!current_user_can(self::CAP)) {
            wp_die('Bạn không có quyền thực hiện thao tác này.', 403);
        }
        check_admin_referer('gs_appt_export');
        $rows  = Appointment::search(self::filters(), 5000);
        $names = wp_list_pluck(AppointmentService::staff(), 'display_name', 'ID');
        nocache_headers();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="greensink-lich-hen-' . current_time('Ymd-His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Mã lịch', 'Loại', 'Ngày', 'Giờ', 'Trạng thái', 'Họ tên', 'SĐT', 'Email', 'Quận', 'Địa chỉ', 'Nhân viên', 'Ghi chú', 'Lý do hủy', 'Nguồn', 'Tạo lúc']);
        foreach ($rows as $r) {
            fputcsv($out, array_map([self::class, 'cell'], [
                $r['booking_code'], Appointment::TYPES[$r['appt_type']] ?? $r['appt_type'], mysql2date('d/m/Y', $r['appt_date']), substr($r['slot_start'], 0, 5),
                Appointment::STATUSES[$r['status']] ?? $r['status'], $r['customer_name'], $r['customer_phone'], $r['customer_email'], $r['district'], $r['address'],
                $names[$r['assigned_staff_id']] ?? '', $r['note'], $r['cancel_reason'], $r['source'], $r['created_at'],
            ]));
        }
        fclose($out);
        exit;
    }

    /** Chặn CSV injection: ô bắt đầu bằng = + - @ bị Excel hiểu là công thức. */
    private static function cell($v): string
    {
        $v = (string) $v;
        return $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $v : $v;
    }
}

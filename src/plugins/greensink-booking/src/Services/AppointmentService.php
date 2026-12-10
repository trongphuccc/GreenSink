<?php

namespace GreenSink\Booking\Services;

use GreenSink\Booking\Models\Appointment;
use GreenSink\Booking\Models\AppointmentLog;

defined('ABSPATH') || exit;

/** Nghiệp vụ lịch hẹn: kiểm tra dữ liệu, tạo lịch, máy trạng thái, phân công (WF-02). */
final class AppointmentService
{
    /** GIẢ ĐỊNH: khu vực phục vụ khảo sát tại nhà (TP. Hồ Chí Minh). */
    public const DISTRICTS = [
        'Quận 1', 'Quận 3', 'Quận 4', 'Quận 5', 'Quận 6', 'Quận 7', 'Quận 8', 'Quận 10', 'Quận 11', 'Quận 12',
        'Quận Bình Thạnh', 'Quận Gò Vấp', 'Quận Phú Nhuận', 'Quận Tân Bình', 'Quận Tân Phú', 'Quận Bình Tân', 'TP. Thủ Đức',
    ];

    /** Chuyển trạng thái hợp lệ: pending → confirmed → completed; pending|confirmed → cancelled; confirmed → no_show. */
    public const TRANSITIONS = [
        'pending'   => ['confirmed', 'cancelled'],
        'confirmed' => ['completed', 'cancelled', 'no_show'],
    ];

    public static function normalizePhone(string $raw): ?string
    {
        $p = preg_replace('/[\s.\-()]/', '', $raw);
        $p = preg_replace('/^(\+?84)/', '0', (string) $p);
        return preg_match('/^0\d{9}$/', (string) $p) ? $p : null;
    }

    /**
     * Tạo lịch từ dữ liệu khách (đã qua nonce/honeypot/rate limit ở REST).
     * @return array{ok:bool,errors?:array<string,string>,code?:string,id?:int,reason?:string}
     */
    public static function create(array $in, string $source = 'web', ?\DateTimeImmutable $now = null): array
    {
        $errors = [];
        $type   = sanitize_key($in['type'] ?? '');
        $date   = sanitize_text_field($in['date'] ?? '');
        $slot   = sanitize_text_field($in['slot'] ?? '');
        $name   = trim(sanitize_text_field($in['name'] ?? ''));
        $phone  = self::normalizePhone(sanitize_text_field($in['phone'] ?? ''));
        $email  = sanitize_email($in['email'] ?? '');
        $addr   = trim(sanitize_text_field($in['address'] ?? ''));
        $dist   = sanitize_text_field($in['district'] ?? '');
        $note   = trim(sanitize_textarea_field($in['note'] ?? ''));
        $pid    = absint($in['product_id'] ?? 0);

        if (!isset(Appointment::TYPES[$type])) { $errors['type'] = 'Chọn loại lịch hẹn.'; }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) { $errors['name'] = 'Họ tên từ 2 đến 120 ký tự.'; }
        if (!$phone) { $errors['phone'] = 'Số điện thoại gồm 10 số, bắt đầu bằng 0.'; }
        if (($in['email'] ?? '') !== '' && !is_email($email)) { $errors['email'] = 'Email chưa đúng định dạng.'; }
        if ($type === 'home_survey') {
            if (mb_strlen($addr) < 6) { $errors['address'] = 'Nhập địa chỉ khảo sát (số nhà, đường, phường).'; }
            if (!in_array($dist, self::DISTRICTS, true)) { $errors['district'] = 'Chọn quận trong khu vực phục vụ TP.HCM.'; }
        }
        if (mb_strlen($note) > 1000) { $errors['note'] = 'Ghi chú tối đa 1000 ký tự.'; }
        if ($pid && (!($p = wc_get_product($pid)) || !in_array($p->get_type(), ['simple', 'variable'], true))) { $pid = 0; }
        if (!ConsentService::given($in['consent'] ?? null)) { $errors['consent'] = 'Cần đồng ý xử lý dữ liệu cá nhân để đặt lịch.'; }
        if (!$date || !$slot) { $errors['slot'] = 'Chọn ngày và khung giờ.'; }
        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }

        $row = [
            'appt_type' => $type, 'appt_date' => $date, 'slot_start' => $slot,
            'customer_name' => $name, 'customer_phone' => $phone,
            'consent_at' => current_time('mysql'), 'source' => in_array($source, ['web', 'chatbot', 'admin'], true) ? $source : 'web',
        ];
        if ($email) { $row['customer_email'] = $email; }
        if ($type === 'home_survey') { $row['address'] = mb_substr($addr, 0, 255); $row['district'] = $dist; }
        if ($note !== '') { $row['note'] = $note; }
        if ($pid) { $row['product_id'] = $pid; }
        if ($uid = get_current_user_id()) { $row['customer_user_id'] = $uid; }

        $res = SlotService::reserve($row, $now);
        if (is_string($res)) {
            return ['ok' => false, 'reason' => $res, 'errors' => ['slot' => SlotService::REASONS[$res] ?? 'Không giữ được chỗ.']];
        }
        if ($email) {
            self::mailConfirmation($email, $res['code'], $row);
        }
        return ['ok' => true, 'id' => $res['id'], 'code' => $res['code']];
    }

    private static function mailConfirmation(string $to, string $code, array $row): void
    {
        $body = sprintf(
            "Chào %s,\n\nGreenSink đã nhận lịch %s ngày %s lúc %s. Mã tra cứu: %s.\nNhân viên sẽ gọi xác nhận trong giờ làm việc.\n\nTra cứu: %s",
            $row['customer_name'], mb_strtolower(Appointment::TYPES[$row['appt_type']]),
            mysql2date('d/m/Y', $row['appt_date']), substr($row['slot_start'], 0, 5), $code, home_url('/tra-cuu/')
        );
        wp_mail($to, 'GreenSink – Xác nhận đặt lịch ' . $code, $body);
    }

    /** @return true|string lỗi */
    public static function changeStatus(int $id, string $to, string $reason = '', ?int $actor = null): bool|string
    {
        $a = Appointment::find($id);
        if (!$a) {
            return 'Không tìm thấy lịch hẹn.';
        }
        $from = $a['status'];
        if (!in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            return sprintf('Không thể chuyển từ "%s" sang "%s".', Appointment::STATUSES[$from] ?? $from, Appointment::STATUSES[$to] ?? $to);
        }
        $reason = mb_substr(trim(sanitize_text_field($reason)), 0, 255);
        if ($to === 'cancelled' && $reason === '') {
            return 'Hủy lịch bắt buộc nhập lý do.';
        }
        $data = ['status' => $to];
        if ($to === 'cancelled') {
            $data['cancel_reason'] = $reason;
        }
        Appointment::update($id, $data);
        if ($to === 'cancelled') {
            Appointment::releaseSeat($id); // trả chỗ ngay
        }
        AppointmentLog::add($id, 'status_changed', $from, $to, null, $reason ?: null, $actor);
        return true;
    }

    /** @return true|string lỗi */
    public static function assign(int $id, int $staffId, ?int $actor = null): bool|string
    {
        $a = Appointment::find($id);
        if (!$a) {
            return 'Không tìm thấy lịch hẹn.';
        }
        $user = get_userdata($staffId);
        if (!$user || !user_can($user, 'gs_manage_appointments')) {
            return 'Nhân viên không hợp lệ.';
        }
        Appointment::update($id, ['assigned_staff_id' => $staffId]);
        AppointmentLog::add($id, 'assigned', null, null, $staffId, null, $actor);
        return true;
    }

    /** Nhân viên có thể nhận phân công. */
    public static function staff(): array
    {
        return get_users(['role__in' => ['nhanvien_banhang', 'administrator'], 'orderby' => 'display_name', 'fields' => ['ID', 'display_name']]);
    }
}

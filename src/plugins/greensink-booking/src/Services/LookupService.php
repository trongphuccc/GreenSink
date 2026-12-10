<?php

namespace GreenSink\Booking\Services;

use GreenSink\Booking\Models\Appointment;
use GreenSink\Booking\Models\AppointmentLog;

defined('ABSPATH') || exit;

/**
 * Tra cứu phía khách (E-07): yêu cầu mã + SĐT khớp. Chỉ trả trạng thái và thông tin tối thiểu,
 * TUYỆT ĐỐI không trả địa chỉ, email hay ghi chú nội bộ.
 */
final class LookupService
{
    public static function appointment(string $code, string $phone): ?array
    {
        $phone = AppointmentService::normalizePhone($phone);
        $code  = strtoupper(trim($code));
        if (!$phone || !preg_match('/^GS-LH-\d{6}-[A-Z2-9]{4}$/', $code)) {
            return null;
        }
        $a = Appointment::findByCodePhone($code, $phone);
        if (!$a) {
            return null;
        }
        $steps = [];
        foreach (AppointmentLog::forAppointment((int) $a['id']) as $log) {
            if ($log['to_status']) {
                $steps[] = ['status' => $log['to_status'], 'label' => Appointment::STATUSES[$log['to_status']] ?? $log['to_status'], 'at' => mysql2date('d/m/Y H:i', $log['created_at'])];
            }
        }
        $product = $a['product_id'] ? wc_get_product((int) $a['product_id']) : null;
        return [
            'kind'     => 'appointment',
            'code'     => $a['booking_code'],
            'type'     => Appointment::TYPES[$a['appt_type']] ?? $a['appt_type'],
            'date'     => mysql2date('d/m/Y', $a['appt_date']),
            'slot'     => substr($a['slot_start'], 0, 5),
            'status'   => $a['status'],
            'label'    => Appointment::STATUSES[$a['status']] ?? $a['status'],
            'name'     => self::maskName($a['customer_name']),
            'product'  => $product ? $product->get_name() : null,
            'steps'    => $steps,
            'flow'     => $a['status'] === 'cancelled' ? ['pending', 'cancelled'] : ($a['status'] === 'no_show' ? ['pending', 'confirmed', 'no_show'] : ['pending', 'confirmed', 'completed']),
            'labels'   => Appointment::STATUSES,
        ];
    }

    public static function order(string $number, string $phone): ?array
    {
        $phone = AppointmentService::normalizePhone($phone);
        $id    = absint(ltrim(trim($number), '#'));
        if (!$phone || !$id) {
            return null;
        }
        $order = wc_get_order($id);
        if (!$order instanceof \WC_Order || AppointmentService::normalizePhone((string) $order->get_billing_phone()) !== $phone) {
            return null;
        }
        $flow = match (true) {
            $order->has_status(['cancelled', 'failed', 'refunded']) => ['pending', $order->get_status()],
            $order->has_status('on-hold') => ['on-hold', 'processing', 'completed'],
            default => ['pending', 'processing', 'completed'],
        };
        return [
            'kind'    => 'order',
            'code'    => '#' . $order->get_order_number(),
            'date'    => $order->get_date_created()?->date_i18n('d/m/Y H:i'),
            'status'  => $order->get_status(),
            'label'   => wc_get_order_status_name($order->get_status()),
            'total'   => html_entity_decode(wp_strip_all_tags(wc_price($order->get_total())), ENT_QUOTES, 'UTF-8'),
            'payment' => $order->get_payment_method_title(),
            'items'   => array_values(array_map(static fn ($it) => ['name' => $it->get_name(), 'qty' => $it->get_quantity()], $order->get_items())),
            'name'    => self::maskName($order->get_formatted_billing_full_name()),
            'flow'    => $flow,
            'labels'  => array_map(static fn ($s) => wc_get_order_status_name($s), array_combine($flow, $flow)),
        ];
    }

    /** "Nguyễn Văn An" → "Nguyễn V. A." (đủ để khách nhận ra, không lộ đầy đủ). */
    public static function maskName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        if (count($parts) <= 1) {
            return $name;
        }
        $first = array_shift($parts);
        return $first . ' ' . implode(' ', array_map(static fn ($p) => mb_substr($p, 0, 1) . '.', $parts));
    }
}

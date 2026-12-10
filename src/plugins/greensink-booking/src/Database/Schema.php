<?php

namespace GreenSink\Booking\Database;

defined('ABSPATH') || exit;

/** 3 bảng nghiệp vụ theo docs/02_DATABASE_AND_WORKFLOWS.md (dbDelta: 2 dấu cách sau PRIMARY KEY, không FOREIGN KEY). */
final class Schema
{
    public const VERSION = '1.0.0';

    public static function install(): void
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $p = $wpdb->prefix;
        $c = $wpdb->get_charset_collate();

        dbDelta("CREATE TABLE {$p}gs_appointments (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  booking_code varchar(20) NOT NULL,
  appt_type varchar(20) NOT NULL,
  appt_date date NOT NULL,
  slot_start time NOT NULL,
  seat_no tinyint(3) unsigned DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  customer_name varchar(120) NOT NULL,
  customer_phone varchar(15) NOT NULL,
  customer_email varchar(100) DEFAULT NULL,
  address varchar(255) DEFAULT NULL,
  district varchar(60) DEFAULT NULL,
  note text DEFAULT NULL,
  product_id bigint(20) unsigned DEFAULT NULL,
  order_id bigint(20) unsigned DEFAULT NULL,
  customer_user_id bigint(20) unsigned DEFAULT NULL,
  assigned_staff_id bigint(20) unsigned DEFAULT NULL,
  consent_at datetime NOT NULL,
  cancel_reason varchar(255) DEFAULT NULL,
  source varchar(20) NOT NULL DEFAULT 'web',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY booking_code (booking_code),
  UNIQUE KEY slot_seat (appt_type,appt_date,slot_start,seat_no),
  KEY status_date (status,appt_date),
  KEY staff (assigned_staff_id),
  KEY phone (customer_phone)
) {$c};
CREATE TABLE {$p}gs_appointment_logs (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  appointment_id bigint(20) unsigned NOT NULL,
  action varchar(30) NOT NULL,
  from_status varchar(20) DEFAULT NULL,
  to_status varchar(20) DEFAULT NULL,
  assigned_to bigint(20) unsigned DEFAULT NULL,
  reason varchar(255) DEFAULT NULL,
  actor_user_id bigint(20) unsigned DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY appointment (appointment_id)
) {$c};
CREATE TABLE {$p}gs_chat_logs (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  session_id char(32) NOT NULL,
  user_id bigint(20) unsigned DEFAULT NULL,
  message varchar(500) NOT NULL,
  message_norm varchar(500) NOT NULL,
  intent varchar(40) NOT NULL,
  confidence decimal(4,3) NOT NULL DEFAULT 0.000,
  entities longtext DEFAULT NULL,
  product_ids varchar(255) DEFAULT NULL,
  response_type varchar(20) NOT NULL,
  ip_hash char(64) NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY session (session_id),
  KEY intent_created (intent,created_at)
) {$c};");

        // dbDelta không hiểu CHECK → thêm riêng một lần (MariaDB 10.4 hỗ trợ CHECK + JSON_VALID).
        $table = "{$p}gs_chat_logs";
        $has   = $wpdb->get_var($wpdb->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = %s AND CONSTRAINT_NAME = %s',
            $table,
            'chk_entities_json'
        ));
        if (!$has) {
            $wpdb->query("ALTER TABLE `{$table}` ADD CONSTRAINT chk_entities_json CHECK (entities IS NULL OR JSON_VALID(entities))");
        }

        update_option('gs_db_version', self::VERSION, false);
    }
}

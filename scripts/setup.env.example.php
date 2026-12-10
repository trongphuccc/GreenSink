<?php
// Thông số cài đặt demo cục bộ (XAMPP). Sao chép tệp này thành setup.env.php rồi điền mật khẩu (setup.env.php KHÔNG đưa lên Git).
return [
    'wp_path'     => 'C:/xampp/htdocs/greensink',
    'db_name'     => 'greensink_db',
    'db_user'     => 'root',
    'db_pass'     => '',
    'site_title'  => 'GreenSink',
    'admin_user'  => 'admin',
    'admin_pass'  => 'DOI_MAT_KHAU_O_DAY',
    // Tài khoản demo vai trò Nhân viên bán hàng (Đợt 2, YC-16) – không có manage_woocommerce.
    'staff_user'  => 'nvbanhang',
    'staff_pass'  => 'DOI_MAT_KHAU_O_DAY',
    'staff_email' => 'nvbanhang@greensink.local',
    'admin_email' => 'admin@greensink.local',
];

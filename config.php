<?php
// Cấu hình chung. Có thể ghi đè bằng biến môi trường (dùng cho Docker) hoặc config.local.php (không đưa lên git).
$cfg = [
    'db_host'      => getenv('DB_HOST') ?: 'localhost',
    'db_name'      => getenv('DB_NAME') ?: 'project_equipment_management',
    'db_user'      => getenv('DB_USER') ?: 'ai_readonly',      // user CHỈ-ĐỌC, chỉ thấy 3 view báo cáo
    'db_pass'      => getenv('DB_PASS') ?: 'ai_readonly_pw',
    'gemini_key'   => getenv('GEMINI_API_KEY') ?: '',
    'gemini_model' => getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite',
    'max_rows'     => 200,   // số dòng tối đa mỗi truy vấn
    'max_steps'    => 5,     // số lần AI được gọi công cụ cho 1 câu hỏi
];
if (is_file(__DIR__ . '/config.local.php')) {
    $cfg = array_replace($cfg, require __DIR__ . '/config.local.php');
}
return $cfg;

<?php
// ---- Lớp bảo vệ 1: chỉ cho phép 1 câu SELECT ----
function validate_sql(string $sql): ?string {
    $s = rtrim(trim($sql), "; \t\r\n");
    if ($s === '') return 'SQL rỗng';
    if (!preg_match('/^\s*(select|with)\b/i', $s)) return 'Chỉ cho phép SELECT';
    if (strpos($s, ';') !== false) return 'Chỉ cho phép 1 câu lệnh';
    if (preg_match('/(--|#|\/\*)/', $s)) return 'Không cho phép comment trong SQL';
    if (preg_match('/\b(insert|update|delete|drop|alter|create|truncate|replace|grant|revoke|call|load_file|outfile|dumpfile|sleep|benchmark|handler|lock|set)\b/i', $s)) return 'Từ khóa không được phép';
    if (preg_match('/\b(information_schema|mysql|performance_schema)\b/i', $s)) return 'Không được truy cập schema hệ thống';
    return null;
}


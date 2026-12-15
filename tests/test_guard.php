<?php
// Kiểm thử bộ lọc SQL (lớp bảo vệ 1). Chạy: php tests/test_guard.php
require __DIR__ . '/../lib_guard.php';
$ok = ["SELECT COUNT(*) FROM v_repair_report", "select line_name, count(*) n from v_repair_report where call_month='2026-11' group by 1 order by n desc limit 3",
       "WITH t AS (SELECT 1 a) SELECT * FROM t", "SELECT call_time FROM v_repair_report;"];
$bad = ["DROP TABLE equipment", "DELETE FROM repair_requests", "SELECT 1; DELETE FROM equipment", "UPDATE equipment SET status='Using'",
        "SELECT * FROM information_schema.tables", "SELECT 1 -- comment", "SELECT SLEEP(10)", "INSERT INTO equipment VALUES (1)", "SELECT 1 INTO OUTFILE 'x'"];
$fail = 0;
foreach ($ok as $q)  if (validate_sql($q) !== null) { echo "FAIL (phải cho phép): $q\n"; $fail++; }
foreach ($bad as $q) if (validate_sql($q) === null) { echo "FAIL (phải chặn): $q\n"; $fail++; }
echo $fail ? "$fail test lỗi\n" : "Tất cả " . (count($ok) + count($bad)) . " test đạt\n";
exit($fail ? 1 : 0);

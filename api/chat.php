<?php
// POST JSON {question, history?, variant?} -> {answer, queries, sources, usage, latency_ms}
header('Content-Type: application/json; charset=utf-8');
$cfg = require __DIR__ . '/../config.php';
require __DIR__ . '/../lib_rag.php';
require __DIR__ . '/../lib_guard.php';
$t0 = microtime(true);

function out($arr, $code = 200) { http_response_code($code); echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['error' => 'POST only'], 405);
if (($cfg['gemini_key'] ?? '') === '') out(['error' => 'Chưa cấu hình gemini_key. Xem README (config.local.php hoặc biến môi trường GEMINI_API_KEY).'], 500);

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$question = trim((string)($in['question'] ?? ''));
if ($question === '' || mb_strlen($question) > 1000) out(['error' => 'Câu hỏi trống hoặc quá dài.'], 400);
// variant dùng cho thí nghiệm: full | no_rules (bỏ phần quy ước nghiệp vụ) | full_dq (full + quy tắc xử lý dữ liệu lỗi)
$variant = in_array($in['variant'] ?? 'full', ['full', 'no_rules', 'full_dq'], true) ? ($in['variant'] ?? 'full') : 'full';

// ---- Lớp bảo vệ 2: user DB chỉ-đọc, chỉ thấy 3 view; giới hạn 15 giây, 200 dòng ----
function run_query(string $sql, array $cfg): array {
    $err = validate_sql($sql);
    if ($err) return ['error' => $err];
    try {
        $pdo = new PDO("mysql:host={$cfg['db_host']};dbname={$cfg['db_name']};charset=utf8mb4", $cfg['db_user'], $cfg['db_pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
        $pdo->exec('SET SESSION max_statement_time = 15');
        $st = $pdo->query(rtrim(trim($sql), "; \t\r\n"));
        $rows = []; $truncated = false;
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            if (count($rows) >= $cfg['max_rows']) { $truncated = true; break; }
            $rows[] = $r;
        }
        return ['rows' => $rows, 'truncated' => $truncated];
    } catch (Throwable $e) {
        return ['error' => $e->getMessage()];
    }
}

$today = date('Y-m-d');
$schema = <<<TXT
Bạn là trợ lý phân tích dữ liệu bảo trì thiết bị (xưởng may) cho cấp quản lý. Hôm nay là {$today}.
Bạn có 2 công cụ:
 - run_sql: truy vấn số liệu (MariaDB, chỉ SELECT) trên 3 view bên dưới.
 - search_docs: tìm trong tài liệu quy trình/SOP nội bộ (nhập kho, cấp phát vật tư, hướng dẫn thợ máy). Dùng cho câu hỏi "quy trình/hướng dẫn/làm thế nào"; khi trả lời phải ghi rõ nguồn dạng [tên tài liệu].
Chỉ dùng số liệu lấy từ công cụ, không bịa. Nếu không có dữ liệu/tài liệu phù hợp thì nói rõ. Trả lời bằng tiếng Việt, ngắn gọn, có con số cụ thể.

Có 3 view (chỉ được dùng các view này):

v_repair_report — mỗi dòng là 1 phiếu gọi sửa máy (từ 2025-09-29 đến nay):
  request_id, call_time (giờ line gọi thợ), call_date, call_month ('YYYY-MM'), call_hour,
  equipment_id, equipment_code (mã máy), equipment_name (loại máy: Máy 1 kim, Vắt sổ...), model, factory,
  line_name (chuyền, vd 'Line 05'), technician_name (thợ máy xử lý), error_type (loại lỗi chuẩn, có thể NULL ở dữ liệu cũ),
  work_stage (công đoạn), error_description (mô tả lỗi tự do), repair_description, priority,
  request_status (Pending|Accepted|InProgress|Completed|Cancelled), accept_time (thợ nhận), completed_time,
  response_time_minutes (phút chờ thợ tới = nhận - gọi), repair_time_minutes (phút sửa = xong - nhận),
  total_downtime_minutes (phút máy dừng = xong - gọi; NULL nếu chưa xong).
v_equipment — danh mục máy: equipment_id, equipment_code, equipment_name, model, equipment_status (Using|Maintenance|Broken|Stopped), factory, line_name, purchase_date, supplier.
v_maintenance — lịch sử bảo dưỡng định kỳ: maintenance_id, equipment_id, equipment_code, equipment_name, line_name, maintenance_date, next_maintenance_date, maintenance_days_interval, description, technician_name.
TXT;
$rules = <<<TXT

Quy ước nghiệp vụ:
- "Downtime" = total_downtime_minutes; "thời gian phản hồi" = response_time_minutes; "thời gian sửa" = repair_time_minutes.
- "Máy lỗi nhiều" = đếm số phiếu theo equipment_code (kèm equipment_name, line_name); "line lỗi nhiều" = đếm phiếu theo line_name.
- Mặc định bỏ phiếu request_status='Cancelled'. Khi tính trung bình/tổng downtime chỉ lấy dòng total_downtime_minutes IS NOT NULL.
- "tháng này/tuần này/hôm nay" tính theo ngày hôm nay ở trên (dùng ngày cụ thể hoặc CURDATE()).
- Với câu xếp hạng, dùng ORDER BY ... DESC LIMIT 10 (trừ khi hỏi khác). Luôn có LIMIT hợp lý.
- Nếu SQL lỗi, sửa lại và thử lại. Nếu câu hỏi không liên quan dữ liệu thiết bị/quy trình, lịch sự từ chối.
Định dạng: markdown ngắn gọn; có thể dùng danh sách hoặc bảng; đơn vị phút, nếu >60 phút thì đổi kèm giờ.
TXT;
$dq = <<<TXT

Lưu ý chất lượng dữ liệu (đã phát hiện khi phân tích lỗi):
- Một số phiếu/máy có equipment_code rỗng ('') -> không phải một máy thật. Khi xếp hạng theo máy, luôn loại: equipment_code <> ''.
- Một số máy có purchase_date = '0000-00-00' (không hợp lệ). Khi hỏi về ngày mua, loại: purchase_date > '1900-01-01'.
- Khi đã loại các dòng này, nói ngắn gọn trong câu trả lời (ví dụ: "đã loại N phiếu không có mã máy").
TXT;
$system = $schema . ($variant === 'no_rules' ? '' : $rules) . ($variant === 'full_dq' ? $dq : '');

$decl = [['functionDeclarations' => [
    ['name' => 'run_sql',
     'description' => 'Chạy 1 câu SELECT (MariaDB) trên v_repair_report, v_equipment, v_maintenance. Tối đa ' . $cfg['max_rows'] . ' dòng.',
     'parameters' => ['type' => 'OBJECT', 'properties' => ['sql' => ['type' => 'STRING', 'description' => 'Câu SELECT đơn, không dấu ;']], 'required' => ['sql']]],
    ['name' => 'search_docs',
     'description' => 'Tìm đoạn liên quan trong tài liệu quy trình/SOP nội bộ. Trả về tối đa 3 đoạn kèm tên tài liệu.',
     'parameters' => ['type' => 'OBJECT', 'properties' => ['query' => ['type' => 'STRING', 'description' => 'Từ khóa/câu hỏi cần tìm']], 'required' => ['query']]],
]]];

$contents = [];
$hist = [];
foreach (array_slice((array)($in['history'] ?? []), -6) as $h) {
    if (in_array($h['role'] ?? '', ['user', 'assistant'], true) && is_string($h['content'] ?? null) && $h['content'] !== '') {
        $hist[] = ['role' => $h['role'], 'content' => mb_substr($h['content'], 0, 3000)];
    }
}
while ($hist && $hist[0]['role'] !== 'user') array_shift($hist);
$clean = [];
foreach ($hist as $m) { if ($clean && end($clean)['role'] === $m['role']) array_pop($clean); $clean[] = $m; }
if ($clean && end($clean)['role'] === 'user') array_pop($clean);
foreach ($clean as $m) $contents[] = ['role' => $m['role'] === 'assistant' ? 'model' : 'user', 'parts' => [['text' => $m['content']]]];
$contents[] = ['role' => 'user', 'parts' => [['text' => $question]]];

$usage = ['prompt_tokens' => 0, 'output_tokens' => 0, 'api_calls' => 0];
function call_gemini(array $cfg, string $system, array $decl, array $contents, array &$usage): array {
    $payload = ['systemInstruction' => ['parts' => [['text' => $system]]], 'contents' => $contents, 'tools' => $decl, 'generationConfig' => ['temperature' => 0.2]];
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($cfg['gemini_model']) . ':generateContent';
    for ($try = 0; $try < 3; $try++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90,
            CURLOPT_HTTPHEADER => ['content-type: application/json', 'x-goog-api-key: ' . $cfg['gemini_key']],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)]);
        $body = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); $cerr = curl_error($ch); curl_close($ch);
        if ($body === false) out(['error' => 'Không gọi được Gemini: ' . $cerr], 502);
        $j = json_decode($body, true);
        if (($code === 429 || $code === 503) && $try < 2) { sleep(4 * ($try + 1)); continue; } // chạm giới hạn miễn phí -> thử lại
        if ($code >= 400 || !is_array($j)) out(['error' => 'Gemini lỗi ' . $code . ': ' . ($j['error']['message'] ?? substr($body, 0, 300))], 502);
        $usage['api_calls']++;
        $usage['prompt_tokens'] += $j['usageMetadata']['promptTokenCount'] ?? 0;
        $usage['output_tokens'] += ($j['usageMetadata']['candidatesTokenCount'] ?? 0) + ($j['usageMetadata']['thoughtsTokenCount'] ?? 0);
        return $j;
    }
    return [];
}

$queries = []; $sources = []; $answer = '';
for ($step = 0; $step <= $cfg['max_steps']; $step++) {
    $resp = call_gemini($cfg, $system, $decl, $contents, $usage);
    $cand = $resp['candidates'][0] ?? null;
    if (!$cand || empty($cand['content']['parts'])) { $answer = 'Gemini không trả về nội dung. Bạn thử diễn đạt lại câu hỏi.'; break; }
    $contents[] = $cand['content']; // giữ nguyên (kể cả thoughtSignature)
    $responses = [];
    foreach ($cand['content']['parts'] as $part) {
        if (isset($part['text']) && empty($part['thought'])) $answer = $part['text'];
        if (!isset($part['functionCall'])) continue;
        $fn = $part['functionCall']['name']; $args = $part['functionCall']['args'] ?? [];
        if ($fn === 'run_sql') {
            $sql = (string)($args['sql'] ?? '');
            $r = run_query($sql, $cfg);
            $queries[] = ['sql' => $sql] + $r;
            $responses[] = ['functionResponse' => ['name' => 'run_sql', 'response' => isset($r['error']) ? ['error' => $r['error']] : $r]];
        } elseif ($fn === 'search_docs') {
            $res = rag_search((string)($args['query'] ?? ''), __DIR__ . '/../docs/sop');
            foreach ($res as $x) $sources[] = $x;
            $responses[] = ['functionResponse' => ['name' => 'search_docs', 'response' => ['results' => $res]]];
        }
    }
    if (!$responses) break;
    if ($step >= $cfg['max_steps']) { $answer = 'Mình chưa lấy được kết quả sau nhiều lần thử. Bạn thử hỏi cụ thể hơn nhé.'; break; }
    $contents[] = ['role' => 'user', 'parts' => $responses];
}
out(['answer' => $answer, 'queries' => $queries, 'sources' => $sources, 'usage' => $usage, 'variant' => $variant,
     'latency_ms' => (int)round((microtime(true) - $t0) * 1000)]);

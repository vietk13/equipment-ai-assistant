<?php
// RAG tối giản: cắt tài liệu SOP thành đoạn, xếp hạng bằng BM25 (không cần API embedding).

function vn_ascii(string $s): string {
    static $map = null;
    if ($map === null) {
        $from = 'àáạảãâầấậẩẫăằắặẳẵèéẹẻẽêềếệểễìíịỉĩòóọỏõôồốộổỗơờớợởỡùúụủũưừứựửữỳýỵỷỹđ';
        $to   = 'aaaaaaaaaaaaaaaaaeeeeeeeeeeeiiiiiooooooooooooooooouuuuuuuuuuuyyyyyd';
        $map = [];
        $f = preg_split('//u', $from, -1, PREG_SPLIT_NO_EMPTY); $t = str_split($to);
        foreach ($f as $i => $ch) { $map[$ch] = $t[$i]; $map[mb_strtoupper($ch)] = strtoupper($t[$i]); }
    }
    return strtr($s, $map);
}
function rag_tokens(string $s): array {
    $s = strtolower(vn_ascii(mb_strtolower($s)));
    preg_match_all('/[a-z0-9]{2,}/', $s, $m);
    return $m[0];
}
function rag_chunks(string $dir): array {
    $chunks = [];
    foreach (glob($dir . '/*.md') as $f) {
        $name = basename($f, '.md');
        $buf = ''; $heading = '';
        foreach (preg_split('/\R/u', file_get_contents($f)) as $line) {
            if (preg_match('/^(#+\s+|\d+\.\s+[^\|]{3,80}$)/u', $line)) $heading = trim($line, "# \t");
            if ($line === '') continue;
            $buf .= ($buf ? "\n" : '') . $line;
            if (mb_strlen($buf) >= 500) { $chunks[] = ['source' => $name, 'heading' => $heading, 'text' => $buf]; $buf = ''; }
        }
        if (trim($buf) !== '') $chunks[] = ['source' => $name, 'heading' => $heading, 'text' => $buf];
    }
    return $chunks;
}
function rag_search(string $query, string $dir, int $k = 3): array {
    $chunks = rag_chunks($dir);
    if (!$chunks) return [];
    $docs = []; $df = []; $totalLen = 0;
    foreach ($chunks as $i => $c) {
        $toks = rag_tokens($c['heading'] . ' ' . $c['text']);
        $docs[$i] = array_count_values($toks);
        $totalLen += count($toks);
        foreach (array_keys($docs[$i]) as $t) $df[$t] = ($df[$t] ?? 0) + 1;
    }
    $N = count($chunks); $avg = max(1, $totalLen / $N);
    $q = array_unique(rag_tokens($query));
    $scores = [];
    foreach ($docs as $i => $tf) {
        $len = array_sum($tf); $s = 0;
        foreach ($q as $t) {
            if (!isset($tf[$t])) continue;
            $idf = log(1 + ($N - $df[$t] + 0.5) / ($df[$t] + 0.5));
            $s += $idf * ($tf[$t] * 2.2) / ($tf[$t] + 1.2 * (0.25 + 0.75 * $len / $avg));
        }
        if ($s > 0) $scores[$i] = $s;
    }
    arsort($scores);
    $out = [];
    foreach (array_slice(array_keys($scores), 0, $k) as $i) {
        $out[] = ['source' => $chunks[$i]['source'], 'section' => $chunks[$i]['heading'], 'text' => $chunks[$i]['text'], 'score' => round($scores[$i], 2)];
    }
    return $out;
}

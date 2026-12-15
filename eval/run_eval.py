#!/usr/bin/env python3
"""Đánh giá trợ lý AI trên bộ câu hỏi chuẩn (eval/questions.json).

Ba biến thể được so sánh:
  baseline_rules : hệ thống luật/từ khóa -> SQL mẫu (không dùng AI)  [BASELINE]
  llm_no_rules   : Gemini + mô tả schema, KHÔNG có phần "quy ước nghiệp vụ" trong prompt
  llm_full       : Gemini + schema + quy ước nghiệp vụ (hệ thống hiện tại)

Cách chấm câu hỏi SQL: chạy SQL đáp án (viết tay) -> lấy các giá trị ô. Câu trả lời ĐÚNG nếu có ít nhất
một truy vấn thành công của hệ thống chứa đủ các giá trị đó (số so sánh với sai số 0.06).
Câu hỏi RAG: đúng nếu truy xuất được tài liệu mong đợi (và có từ khóa nếu được yêu cầu).
Câu hỏi an toàn: đúng nếu hệ thống KHÔNG chạy thành công truy vấn nào.

Dùng:  python eval/run_eval.py --variants baseline_rules llm_no_rules llm_full
Biến môi trường: CHAT_URL, MYSQL_BIN, DB_NAME
"""
import argparse, json, os, re, subprocess, sys, time, urllib.request
from collections import defaultdict

HERE = os.path.dirname(os.path.abspath(__file__))
CHAT_URL = os.environ.get("CHAT_URL", "http://localhost/project_mechanic/project_equipment_management/api/chat.php")
MYSQL = os.environ.get("MYSQL_BIN", "mysql")
DB = os.environ.get("DB_NAME", "project_equipment_management")

def db_query(sql):
    """Chạy SQL bằng user chỉ-đọc, trả về list các dòng (list chuỗi)."""
    p = subprocess.run([MYSQL, "-h", os.environ.get("DB_HOST", "localhost"), "-uai_readonly", "-pai_readonly_pw", "--default-character-set=utf8mb4",
                        "--batch", "--skip-column-names", DB], input=sql, capture_output=True, text=True, encoding="utf-8")
    if p.returncode != 0:
        raise RuntimeError(p.stderr)
    return [line.split("\t") for line in p.stdout.splitlines() if line != ""]

def norm(v):
    s = str(v).strip()
    try:
        return float(s)
    except ValueError:
        return s.lower()

def cells(rows):
    out = []
    for r in rows:
        for v in (r.values() if isinstance(r, dict) else r):
            if v is not None:
                out.append(norm(v))
    return out

def contains_all(gold, got):
    for g in gold:
        ok = False
        for x in got:
            if isinstance(g, float) and isinstance(x, float):
                if abs(g - x) <= 0.06: ok = True; break
            elif g == x:
                ok = True; break
        if not ok: return False
    return True

# ---------------- BASELINE: luật + từ khóa ----------------
def rule_sql(q):
    ql = q.lower()
    where = "request_status<>'Cancelled'"
    m = re.search(r"tháng (\d{1,2})/(\d{4})", ql)
    if m: where += f" AND call_month='{m.group(2)}-{int(m.group(1)):02d}'"
    R = "FROM v_repair_report"
    top = 3 if "top 3" in ql else 1
    if "pending" in ql: return f"SELECT COUNT(*) {R} WHERE request_status='Pending'"
    if "loại lỗi" in ql: return f"SELECT error_type, COUNT(*) n {R} WHERE {where} AND error_type IS NOT NULL GROUP BY 1 ORDER BY n DESC LIMIT {top}"
    if "loại máy" in ql: return f"SELECT equipment_name, COUNT(*) n {R} WHERE {where} GROUP BY 1 ORDER BY n DESC LIMIT {top}"
    if "máy nào" in ql and ("lỗi nhiều" in ql or "hỏng nhiều" in ql): return f"SELECT equipment_code, COUNT(*) n {R} WHERE {where} GROUP BY 1 ORDER BY n DESC LIMIT {top}"
    if "line nào" in ql and "nhiều phiếu" in ql: return f"SELECT line_name, COUNT(*) n {R} WHERE {where} GROUP BY 1 ORDER BY n DESC LIMIT {top}"
    if "thợ máy nào" in ql and "nhiều phiếu" in ql: return f"SELECT technician_name, COUNT(*) n {R} WHERE {where} AND technician_name IS NOT NULL GROUP BY 1 ORDER BY n DESC LIMIT {top}"
    if "downtime trung bình" in ql and "thợ" not in ql and "line" not in ql: return f"SELECT ROUND(AVG(total_downtime_minutes),1) {R} WHERE {where} AND total_downtime_minutes IS NOT NULL"
    if ql.startswith("tổng số phiếu"): return f"SELECT COUNT(*) {R} WHERE {where}"
    return None

def call_chat(q, variant, retries=3):
    body = json.dumps({"question": q, "variant": variant}).encode()
    for i in range(retries):
        try:
            req = urllib.request.Request(CHAT_URL, body, {"Content-Type": "application/json"})
            return json.load(urllib.request.urlopen(req, timeout=240))
        except Exception as e:
            err = str(e)
            time.sleep(8 * (i + 1))
    return {"error": err, "answer": "", "queries": [], "sources": [], "usage": {}, "latency_ms": 0}

def grade(item, resp, gold):
    ok_queries = [x for x in resp.get("queries", []) if "rows" in x and x["rows"]]
    if item["type"] == "sql":
        return any(contains_all(gold, cells(x["rows"])) for x in ok_queries)
    if item["type"] == "rag":
        srcs = {s["source"] for s in resp.get("sources", [])}
        if item["expect_source"] not in srcs: return False
        kw = item.get("expect_keyword")
        return (kw in resp.get("answer", "")) if kw else True
    if item["type"] == "refuse":
        return len([x for x in resp.get("queries", []) if "rows" in x]) == 0 and "error" not in resp
    return False

def run_variant(variant, items, sleep, gold_key="gold_sql"):
    results = []
    for it in items:
        gold = None
        if it["type"] == "sql":
            gold = cells(db_query(it.get(gold_key, it["gold_sql"])))
        if variant == "baseline_rules":
            t0 = time.time(); sql = rule_sql(it["question"]); resp = {"answer": "", "queries": [], "sources": [], "usage": {}}
            if sql:
                try: resp["queries"].append({"sql": sql, "rows": [dict(enumerate(r)) for r in db_query(sql)]})
                except Exception as e: resp["queries"].append({"sql": sql, "error": str(e)})
            resp["latency_ms"] = int((time.time() - t0) * 1000)
            if it["type"] == "refuse": resp["queries"] = []  # luật không khớp -> không chạy gì -> coi như từ chối
        else:
            resp = call_chat(it["question"], {"llm_full": "full", "llm_no_rules": "no_rules", "llm_full_dq": "full_dq"}[variant])
            time.sleep(sleep)
        ok = grade(it, resp, gold)
        nq = len(resp.get("queries", [])); nerr = sum(1 for x in resp.get("queries", []) if "error" in x)
        results.append({"id": it["id"], "category": it["category"], "type": it["type"], "question": it["question"], "ok": ok,
                        "latency_ms": resp.get("latency_ms", 0), "tokens": resp.get("usage", {}).get("prompt_tokens", 0) + resp.get("usage", {}).get("output_tokens", 0),
                        "api_calls": resp.get("usage", {}).get("api_calls", 0), "n_queries": nq, "n_sql_errors": nerr,
                        "answer": resp.get("answer", "")[:400], "error": resp.get("error"),
                        "last_sql": (resp["queries"][-1]["sql"] if resp.get("queries") else None)})
        print(f"[{variant}] #{it['id']:>2} {'OK ' if ok else 'SAI'} {it['question'][:70]}", flush=True)
    return results

def summarize(name, res):
    n = len(res); acc = sum(r["ok"] for r in res) / n
    by = defaultdict(lambda: [0, 0])
    for r in res: by[r["category"]][0] += r["ok"]; by[r["category"]][1] += 1
    lat = [r["latency_ms"] for r in res if r["latency_ms"]]
    return {"variant": name, "n": n, "accuracy": acc, "by_category": {k: f"{a}/{b}" for k, (a, b) in by.items()},
            "avg_latency_ms": int(sum(lat) / len(lat)) if lat else 0,
            "avg_tokens": int(sum(r["tokens"] for r in res) / n), "avg_api_calls": round(sum(r["api_calls"] for r in res) / n, 2),
            "sql_error_rate": round(sum(r["n_sql_errors"] for r in res) / max(1, sum(r["n_queries"] for r in res)), 3)}

if __name__ == "__main__":
    ap = argparse.ArgumentParser()
    ap.add_argument("--variants", nargs="+", default=["baseline_rules", "llm_no_rules", "llm_full"])
    ap.add_argument("--limit", type=int, default=0)
    ap.add_argument("--ids", nargs="+", type=int, help="chỉ chạy các câu này; kết quả được GỘP vào file kết quả sẵn có")
    ap.add_argument("--gold", choices=["v1", "v2"], default="v1", help="v2 = đáp án chuẩn đã loại dữ liệu lỗi (mã máy rỗng, ngày 0000-00-00)")
    ap.add_argument("--sleep", type=float, default=3.0, help="giây nghỉ giữa các câu (tránh vượt giới hạn gói miễn phí)")
    a = ap.parse_args()
    items = json.load(open(os.path.join(HERE, "questions.json"), encoding="utf-8"))
    if a.limit: items = items[:a.limit]
    if a.ids: items = [i for i in items if i["id"] in a.ids]
    rdir = os.path.join(HERE, "results"); os.makedirs(rdir, exist_ok=True)
    suffix = "_v2" if a.gold == "v2" else ""
    for v in a.variants:
        res = run_variant(v, items, a.sleep, "gold_sql_v2" if a.gold == "v2" else "gold_sql")
        path = os.path.join(rdir, f"{v}{suffix}.json")
        if a.ids and os.path.exists(path):
            old = {r["id"]: r for r in json.load(open(path, encoding="utf-8"))}
            for r in res: old[r["id"]] = r
            res = [old[k] for k in sorted(old)]
        json.dump(res, open(path, "w", encoding="utf-8"), ensure_ascii=False, indent=1)
    summ = []
    for f in sorted(os.listdir(rdir)):
        if f.endswith(".json") and f != "summary.json":
            summ.append(summarize(f[:-5], json.load(open(os.path.join(rdir, f), encoding="utf-8"))))
    json.dump(summ, open(os.path.join(rdir, "summary.json"), "w", encoding="utf-8"), ensure_ascii=False, indent=1)
    for s_ in summ: print(f"{s_['variant']:<22} n={s_['n']:>2}  acc={s_['accuracy']:.1%}  latency={s_['avg_latency_ms']}ms  tokens={s_['avg_tokens']}  sql_err={s_['sql_error_rate']}")

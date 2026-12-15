# Trợ lý AI báo cáo thiết bị (Equipment AI Assistant)

Capstone Project – AI Engineer. Cấp quản lý xưởng may hỏi bằng tiếng Việt
("Line nào lỗi nhiều nhất tháng này?", "Quy trình nhập kho vật tư gồm những bước nào?")
và nhận câu trả lời dựa trên **dữ liệu sửa chữa thật** (25.908 phiếu) cùng **tài liệu SOP nội bộ**.

**Mảng kỹ thuật kết hợp:** LLM Agent (function calling, text-to-SQL) + RAG (BM25 trên tài liệu SOP) + đánh giá và giải thích được (luôn hiện SQL và nguồn tài liệu).

---

## 👩‍🏫 Dành cho thầy: cách xem bài

Bài **không nộp video**; thay vào đó thầy có thể tự xem kết quả theo 3 mức, từ nhanh đến sâu.

### Mức 1 – Chỉ đọc, không cần cài gì (khoảng 10 phút)

| Thứ tự | Xem gì | Để thấy gì |
|---|---|---|
| 1 | [docs/REPORT.md](docs/REPORT.md) | Tài liệu đủ 8 mục của đề (bài toán, dữ liệu, kiến trúc, đánh giá, phân tích lỗi, cải tiến, Responsible AI, triển khai) |
| 2 | **[Slide tóm tắt (mở trực tiếp)](https://vietk13.github.io/equipment-ai-assistant/docs/slides.html)** | 12 slide; bấm ← → hoặc click để chuyển. (File nguồn: [docs/slides.html](docs/slides.html)) |
| 3 | [docs/DEMO_TRANSCRIPT.md](docs/DEMO_TRANSCRIPT.md) | **Bản ghi demo thật** 6 câu hỏi: câu trả lời, SQL AI đã chạy, nguồn tài liệu, latency/token (có cả 2 câu thử an toàn) |
| 4 | [Ảnh giao diện – hỏi số liệu](docs/demo/demo_sql.jpg) · [Ảnh giao diện – hỏi quy trình SOP](docs/demo/demo_rag.jpg) | Giao diện chat thật chạy trên dữ liệu thật |
| 5 | [eval/results/](eval/results) và [eval/questions.json](eval/questions.json) | 38 câu hỏi chuẩn và kết quả từng biến thể (baseline 26,3% so với AI 97,4%) |

![Demo hỏi số liệu](docs/demo/demo_sql.jpg)
![Demo hỏi quy trình SOP (RAG)](docs/demo/demo_rag.jpg)

### Mức 2 – Tự chạy đánh giá, **không cần API key** (khoảng 5 phút)

Cần: Python 3, MariaDB/MySQL (hoặc XAMPP), PHP 8. Từ thư mục gốc repo:

```bash
mysql -uroot < data/sample_data.sql     # nạp dữ liệu mẫu (~10MB)
mysql -uroot < db/ai_views.sql          # tạo 3 view báo cáo + user chỉ-đọc ai_readonly
php tests/test_guard.php                # kiểm thử bộ lọc SQL (13 ca, mong đợi: "Tất cả 13 test đạt")
python eval/run_eval.py --variants baseline_rules   # chạy baseline, mong đợi ~28,9% (11/38)
```
Nếu `mysql` không nằm trong PATH, đặt biến môi trường `MYSQL_BIN` trỏ tới `mysql.exe` (ví dụ `C:\xampp\mysql\bin\mysql.exe`).
Lưu ý: số baseline v1 là 28,9%; các số trong REPORT.md dùng đáp án chuẩn v2 (mục 4 của báo cáo giải thích vì sao).

### Mức 3 – Tự chạy chat với AI (cần khóa Gemini miễn phí)

1. Lấy khóa miễn phí tại https://aistudio.google.com/apikey
2. **Docker (khuyên dùng):**
   ```bash
   cp .env.example .env        # điền GEMINI_API_KEY vào file .env
   docker compose up --build
   ```
   Mở http://localhost:8080 . *(Cấu hình Docker chưa được tác giả chạy thử vì máy không có Docker; nếu lỗi, dùng cách XAMPP bên dưới.)*

   **XAMPP (Windows), cách tác giả đã chạy thật:**
   chép thư mục này vào `C:\xampp\htdocs\`, bật Apache và MySQL, nạp dữ liệu như Mức 2, sao chép
   `config.local.example.php` → `config.local.php` và dán khóa Gemini vào, rồi mở http://localhost/equipment-ai-assistant/ (đổi tên thư mục theo nơi bạn đặt).
3. Hỏi thử các câu trong [docs/DEMO_TRANSCRIPT.md](docs/DEMO_TRANSCRIPT.md) và bấm "Xem truy vấn & dữ liệu gốc" để đối chiếu số liệu.
4. Chạy lại toàn bộ đánh giá bằng AI (đặt `CHAT_URL` trỏ tới API đang chạy; mặc định là bản Docker):
   ```bash
   CHAT_URL=http://localhost:8080/api/chat.php python eval/run_eval.py --variants baseline_rules llm_no_rules llm_full
   ```
   (PowerShell: `$env:CHAT_URL="http://localhost/equipment-ai-assistant/api/chat.php"` rồi chạy lệnh `python ...`)

> **Lưu ý gói miễn phí:** Gemini miễn phí giới hạn khoảng **15 lượt/phút**. Khi chạm giới hạn, giao diện báo lỗi 429; chờ một phút rồi hỏi lại. Script đánh giá đã tự nghỉ giữa các câu (`--sleep`) và mất khoảng 15–25 phút cho 38 câu. Model mặc định là `gemini-3.5-flash-lite`; đổi qua biến `GEMINI_MODEL` hoặc `gemini_model` trong `config.php` nếu model không còn khả dụng.
> Câu trả lời của AI có thể khác vài chữ giữa các lần chạy; số liệu luôn lấy từ database.

---

## Kiến trúc

```mermaid
flowchart LR
  U[Quản lý] --> W[index.php - giao diện chat]
  W --> A[api/chat.php]
  A -->|prompt + 2 công cụ| G[Gemini API]
  G -->|run_sql| F[Bộ lọc SQL - chỉ SELECT]
  F --> D[(MariaDB - user ai_readonly - 3 view)]
  G -->|search_docs| R[BM25 trên docs/sop]
  D --> G
  R --> G
  G --> A --> W
```

## Cấu trúc thư mục

| Đường dẫn | Vai trò |
|---|---|
| `index.php` | Giao diện chat (hiện SQL, dữ liệu gốc, nguồn tài liệu, latency, token) |
| `api/chat.php` | Điều phối: gọi Gemini, chạy công cụ `run_sql` / `search_docs` |
| `lib_guard.php`, `lib_rag.php` | Bộ lọc SQL; truy xuất BM25 |
| `db/ai_views.sql` | 3 view báo cáo + user chỉ-đọc `ai_readonly` |
| `data/sample_data.sql` | Dữ liệu mẫu (đã bỏ mật khẩu/email/tài khoản người dùng) |
| `docs/` | REPORT.md (8 mục), slides.html, DEMO_TRANSCRIPT.md, ảnh demo, `sop/` (tài liệu cho RAG) |
| `eval/` | Bộ 38 câu hỏi chuẩn, baseline, script chấm, kết quả |
| `tests/`, `.github/workflows/ci.yml`, `Dockerfile`, `docker-compose.yml` | Kiểm thử, CI, đóng gói |

## An toàn

Chỉ SELECT một câu · user DB chỉ-đọc và chỉ thấy 3 view (không có bảng mật khẩu) · tối đa 200 dòng, 15 giây/truy vấn ·
khóa API nằm ngoài git (`config.local.php`, `.env`). Đổi mật khẩu `ai_readonly` khi triển khai thật.

## Hạn chế đã biết

Bộ câu hỏi chỉ 38 câu do một người viết, mỗi biến thể chạy một lần (chênh 1–2 câu có thể là nhiễu); Docker/CI chưa được thử trên máy tác giả;
trang chat chưa có đăng nhập; số phiếu thô chưa chuẩn hóa theo số máy của line. Chi tiết ở [docs/REPORT.md](docs/REPORT.md).

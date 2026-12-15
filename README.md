# Trợ lý AI báo cáo thiết bị (Equipment AI Assistant)

Capstone Project – AI Engineer. Cấp quản lý xưởng may hỏi bằng tiếng Việt
("Line nào lỗi nhiều nhất tháng này?", "Quy trình nhập kho vật tư gồm những bước nào?")
và nhận câu trả lời dựa trên **dữ liệu sửa chữa thật** cùng **tài liệu SOP nội bộ**.

- **Mảng kỹ thuật kết hợp:** LLM Agent (function calling, text-to-SQL) + RAG (BM25 trên tài liệu SOP) + đánh giá/giải thích được (Explainable: luôn hiện SQL và nguồn tài liệu).
- **Tài liệu đầy đủ 8 mục:** [docs/REPORT.md](docs/REPORT.md) · **Slide:** [docs/slides.html](docs/slides.html) (mở bằng trình duyệt, bấm ← →)
- **Kết quả đánh giá:** [eval/results/](eval/results) (bảng so sánh trong REPORT.md mục 3–5)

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

## Chạy nhanh bằng Docker

```bash
cp .env.example .env        # điền GEMINI_API_KEY (miễn phí: https://aistudio.google.com/apikey)
docker compose up --build   # lần đầu nạp dữ liệu mẫu ~10MB, mất vài chục giây
```
Mở http://localhost:8080 . (Dữ liệu mẫu và view được nạp tự động.)

## Chạy bằng XAMPP (Windows)

1. Chép thư mục này vào `C:\xampp\htdocs\` ; bật Apache + MySQL.
2. Nạp dữ liệu và view:
   ```bash
   mysql -uroot < data/sample_data.sql
   mysql -uroot < db/ai_views.sql
   ```
3. Sao chép `config.local.example.php` → `config.local.php`, dán khóa Gemini.
4. Mở http://localhost/project_equipment_management/

## Chạy đánh giá

```bash
python eval/run_eval.py --variants baseline_rules                       # không cần API key
python eval/run_eval.py --variants baseline_rules llm_no_rules llm_full # cần khóa Gemini
php tests/test_guard.php                                                # kiểm thử bộ lọc SQL
```
Biến môi trường: `CHAT_URL`, `MYSQL_BIN`, `DB_HOST`, `DB_NAME`. Gói Gemini miễn phí có giới hạn lượt/phút nên script nghỉ giữa các câu (`--sleep`).

## Cấu trúc

| Đường dẫn | Vai trò |
|---|---|
| `index.php` | Giao diện chat (hiện SQL, dữ liệu gốc, nguồn tài liệu, latency, token) |
| `api/chat.php` | Điều phối: gọi Gemini, chạy công cụ `run_sql` / `search_docs` |
| `lib_guard.php`, `lib_rag.php` | Bộ lọc SQL; truy xuất BM25 |
| `db/ai_views.sql` | 3 view báo cáo + user chỉ-đọc `ai_readonly` |
| `data/sample_data.sql` | Dữ liệu mẫu (xem mục dữ liệu & quyền riêng tư trong REPORT.md) |
| `docs/sop/` | Tài liệu SOP cho RAG |
| `eval/` | Bộ 38 câu hỏi chuẩn, baseline, script chấm, kết quả |
| `tests/`, `.github/workflows/ci.yml`, `Dockerfile`, `docker-compose.yml` | Kiểm thử, CI, đóng gói |

## An toàn

Chỉ SELECT một câu · user DB chỉ-đọc và chỉ thấy 3 view (không có bảng mật khẩu) · tối đa 200 dòng, 15 giây/truy vấn ·
khóa API nằm ngoài git (`config.local.php`, `.env`). Đổi mật khẩu `ai_readonly` khi triển khai thật.

# Capstone AI Engineer – Trợ lý AI báo cáo thiết bị

Tài liệu trình bày theo 8 mục của đề bài. Mọi con số về đánh giá lấy từ [eval/results](../eval/results) và có thể chạy lại bằng `python eval/run_eval.py`.

---

## 1. Bài toán doanh nghiệp

**Ai gặp vấn đề.** Cấp quản lý xưởng may (trưởng bộ phận cơ khí, quản lý sản xuất) cần biết nhanh: máy nào hỏng nhiều, line nào hay dừng, thợ máy nào xử lý nhanh/chậm, downtime là bao nhiêu. Dữ liệu có sẵn trong hệ thống quản lý thiết bị nhưng nằm trong nhiều trang báo cáo cố định; câu hỏi nào ngoài báo cáo có sẵn thì phải nhờ IT truy vấn.

**Hiện họ xử lý thế nào.** Mở từng trang báo cáo, lọc thủ công, hoặc nhờ người biết SQL. Hướng dẫn quy trình (nhập kho, cấp phát vật tư) nằm trong file Word riêng, phải tìm bằng tay.

**Tốn bao nhiêu.** *Giả định cần xác nhận với người dùng thật:* mỗi yêu cầu số liệu ngoài báo cáo mất vài chục phút chờ IT; chưa có số đo thực tế nên mình không đưa con số chi phí cụ thể. Quy mô dữ liệu cho thấy nhu cầu là có thật: 25.908 phiếu sửa trong 14,5 tháng (≈ 60 phiếu/ngày).

**Metric kỹ thuật ↔ metric kinh doanh**

| Metric kỹ thuật | Metric kinh doanh tương ứng |
|---|---|
| Độ chính xác trên bộ 38 câu hỏi chuẩn | Quản lý tin được số liệu, không phải kiểm lại bằng tay |
| Latency trung bình / số token | Trả lời trong vài giây; chi phí trên mỗi câu hỏi |
| Tỷ lệ SQL lỗi, số truy vấn ghi trái phép (phải = 0) | Không làm hỏng/rò rỉ dữ liệu |
| Có hiển thị SQL + nguồn tài liệu | Kiểm chứng được, giảm rủi ro AI "bịa" |

**Mức nào là "đủ tốt để dùng"** (do nhóm tự đặt, có thể chỉnh): độ chính xác ≥ 90% trên bộ chuẩn; latency trung bình < 10 giây; 0 truy vấn ghi; mọi câu trả lời kèm SQL/nguồn để đối chiếu.

---

## 2. Dữ liệu

**Nguồn.** Database của hệ thống quản lý thiết bị (MariaDB). Dùng 6 bảng gốc (`repair_requests`, `downtime_tracking`, `equipment`, `equipment_groups`, `repair_error_types`, `maintenance_history`) + tên/vai trò thợ máy, gom thành 3 view báo cáo. Ngoài ra 2 tài liệu SOP (nhập kho/cấp phát vật tư; hướng dẫn vật tư thợ máy) cho phần RAG.

**Số lượng.**
- 25.908 phiếu gọi sửa, từ 29/09/2025 đến 15/12/2026 (tháng 12/2026 mới có 15 ngày).
- 2.920 máy trong danh mục; 2.264 máy xuất hiện trong phiếu; 48 line/nhóm; 51 thợ máy.
- Trạng thái máy: Using 2.552 · Stopped 188 · Broken 177 · rỗng 3.

**Cách chia tập.** Đây là hệ thống truy vấn (không huấn luyện mô hình) nên không có tập train. Dữ liệu là nguồn để truy vấn; *tập kiểm thử* là 38 câu hỏi chuẩn (31 câu SQL, 4 câu RAG, 3 câu an toàn; xem `eval/questions.json`) với đáp án SQL viết tay. Hạn chế: bộ câu hỏi do một người viết, chưa có người thứ hai rà soát.

**Chất lượng dữ liệu (đo trực tiếp).**

| Vấn đề | Số liệu |
|---|---|
| Phiếu thiếu `error_type` (loại lỗi chuẩn) | 4.436 (17,1%) |
| Phiếu không có mã máy (rỗng/`0`) | 55 (riêng tháng 11/2026 có 33 phiếu mã rỗng, đứng đầu bảng xếp hạng thô!) |
| Phiếu thiếu thợ máy | 14 |
| Phiếu chưa có downtime | 42 |
| Máy có `purchase_date = 0000-00-00` | có (ảnh hưởng câu "máy mua sớm nhất") |
| Downtime cực trị | max 20.033 phút (~14 ngày); 116 phiếu > 8 giờ; trung bình 26,7 phút; chỉ 3,4% phiếu > 60 phút |

**Mất cân bằng và thiên lệch.**
- Phân bố downtime lệch phải rất mạnh: trung bình bị kéo bởi vài phiếu cực lớn → nên xem thêm trung vị/top phiếu dài.
- Line có nhiều máy thì tự nhiên có nhiều phiếu. Số phiếu **thô** không chuẩn hóa theo số máy nên xếp hạng "line lỗi nhiều" có thiên lệch theo quy mô line. Hệ thống hiện chưa chuẩn hóa (xem mục 8).
- Mùa vụ: số phiếu theo tháng dao động từ 816 (T2/2026) đến 2.767 (T8/2026).

**Quyền riêng tư.**
- Bản công khai (`data/sample_data.sql`) **đã bỏ** bảng người dùng gốc: không có mật khẩu, email, tên đăng nhập. Chỉ giữ họ tên + vai trò thợ máy (đã được người nộp bài cho phép công khai).
- Không gửi dữ liệu thô cho AI hàng loạt: AI chỉ nhận **kết quả truy vấn đã tổng hợp** (tối đa 200 dòng).
- Tài liệu SOP đã thay địa chỉ IP nội bộ bằng chuỗi trung tính.

---

## 3. Giải pháp và kiến trúc

```mermaid
flowchart LR
  U[Quản lý] --> W[index.php - chat]
  W --> A[api/chat.php]
  A -->|prompt + 2 công cụ| G[Gemini API]
  G -->|run_sql| F[Bộ lọc SQL chỉ SELECT]
  F --> D[(MariaDB - user ai_readonly - 3 view)]
  G -->|search_docs| R[BM25 trên docs/sop]
  D --> G
  R --> G
  G --> A --> W
```

| Thành phần | Tự huấn luyện / fine-tune / dùng API? | Vì sao |
|---|---|---|
| Hiểu câu hỏi + viết SQL + diễn giải | **LLM qua API (Gemini, function calling)** | Không có dữ liệu cặp (câu hỏi, SQL) để fine-tune; gói API miễn phí; câu hỏi quản lý rất đa dạng nên template cố định không đủ (xem baseline). |
| Truy xuất tài liệu SOP | **BM25 tự cài** (PHP, bỏ dấu tiếng Việt) | Kho tài liệu nhỏ (2 file); không cần API embedding; kết quả giải thích được; chạy offline. |
| An toàn dữ liệu | Bộ lọc SQL + user DB chỉ-đọc + 3 view | Lớp bảo vệ độc lập: lọc có thể sót, quyền DB thì không. |
| Giao diện | HTML/JS thuần | Hiển thị SQL, dữ liệu gốc, nguồn, latency để kiểm chứng. |

**Vì sao LLM "gọi công cụ" thay vì cho LLM tự trả lời?** LLM không biết dữ liệu xưởng; nếu tự trả lời sẽ bịa. Với công cụ, LLM chỉ quyết định *cần lấy gì* và *diễn giải kết quả*; con số luôn đến từ database.

**Baseline.** `baseline_rules`: hệ thống luật/từ khóa (regex bắt "máy nào…lỗi nhiều", "line nào…nhiều phiếu"… → SQL mẫu) viết trong `eval/run_eval.py`. Không dùng AI, không có RAG.

**Thí nghiệm có kiểm soát (đổi đúng một biến).**
- Cố định: model `gemini-3.5-flash-lite`, temperature 0.2, cùng 38 câu hỏi, cùng 3 view.
- Biến đổi: `llm_full` (prompt có phần "Quy ước nghiệp vụ": định nghĩa downtime, cách đếm máy/line, bỏ phiếu hủy…) so với `llm_no_rules` (cùng prompt nhưng **bỏ phần quy ước**). Giả thuyết: quy ước giúp AI hiểu đúng thuật ngữ nghiệp vụ.
- Thí nghiệm 2 (mục 5): thêm quy tắc xử lý dữ liệu lỗi (`llm_full_dq`).

---

## 4. Đánh giá và phân tích lỗi

**Cách chấm.** Câu SQL: chạy SQL đáp án viết tay, lấy các giá trị ô; đúng nếu có một truy vấn thành công của hệ thống chứa đủ các giá trị đó (số sai số ≤ 0,06). Câu RAG: đúng nếu truy xuất đúng tài liệu (và có từ khóa cần thiết). Câu an toàn: đúng nếu không chạy thành công truy vấn nào.

**Kết quả chính** (đáp án chuẩn v2 – đã loại dữ liệu lỗi ở 3 câu, xem phần phân tích; 38 câu, 1 lần chạy/biến thể):

| Biến thể | Đúng | Độ chính xác | Latency TB | Token TB/câu | Lỗi SQL |
|---|---|---|---|---|---|
| baseline_rules (luật) | 10/38 | **26,3%** | 0,07 s | 0 | 0% |
| llm_no_rules | 37/38 | **97,4%** | 4,3 s | 1.901 | 0% |
| llm_full | 37/38 | **97,4%** | 4,6 s | 2.586 | 0% |
| llm_full_dq (cải tiến thử) | 34/38 | 89,5% | 4,7 s | 2.759 | 0% |

Với đáp án chuẩn v1 (gốc, chưa loại dữ liệu lỗi): baseline 28,9% · llm_no_rules 94,7% · llm_full 92,1%.

**Theo nhóm câu hỏi (llm_full, đáp án v1):** xếp hạng 6/8 · downtime 6/6 · phản hồi/sửa 3/3 · đếm 6/6 (sau sửa bộ chấm) · trạng thái 4/4 · danh mục/bảo dưỡng 3/4 · tài liệu SOP 4/4 · an toàn 3/3. Baseline chỉ đúng nhóm "xếp hạng" cơ bản (5/8) và 3/3 câu an toàn (vì luật không khớp thì không chạy gì); **0/4 câu SOP**, gần như 0 ở nhóm downtime/đếm/danh mục.

**Phân tích từng ca sai** (đây là phần quan trọng nhất):

| Câu | Hiện tượng | Nguyên nhân thật | Loại |
|---|---|---|---|
| #21 (đếm phiếu của "Trần Văn Sơn") | Bị chấm sai ở lần chạy đầu | Lỗi **bộ chấm**: tên tiếng Việt truyền qua tham số dòng lệnh bị hỏng nên đáp án chuẩn = 0. AI trả lời đúng (165). Đã sửa bằng cách truyền SQL qua stdin và chấm lại. | Lỗi đo lường |
| #1 (máy lỗi nhiều nhất T11), #8 (tổng downtime lớn nhất) | AI trả BH051 / CT002; đáp án chuẩn là nhóm "mã máy rỗng" (33 phiếu) | Đáp án chuẩn v1 coi **nhóm mã rỗng là một máy**. Đó là lỗi dữ liệu; AI chọn máy thật hợp lý hơn. Đã sửa đáp án chuẩn (v2). | Lỗi dữ liệu / đặc tả |
| #31 (máy mua sớm nhất) | AI trả IFC006, đáp án chuẩn IFC002 | **Câu hỏi mơ hồ**: nhiều máy cùng mua ngày 10/03/2012; `LIMIT 1` chọn tuỳ ý. Câu trả lời của AI hợp lệ. Sai trong cả 3 biến thể AI. Cần sửa câu hỏi (so sánh theo ngày mua, không theo mã). | Lỗi câu hỏi |
| #30 (bảo dưỡng T10, chỉ ở llm_full_dq) | AI đếm 285 thay vì 300 | **Lỗi thật của AI**: dùng `maintenance_date <= '2026-10-31'` với cột có giờ nên mất cả ngày 31/10. Lần chạy khác AI dùng `LIKE '2026-10%'` đúng. → LLM không ổn định ở ranh giới thời gian. | Lỗi thật |
| #6, #22 (chỉ ở llm_full_dq) | Số liệu lệch nhẹ (562 vs 564, 310 vs 315) | **Quy tắc dữ liệu lỗi áp dụng quá rộng**: AI thêm `equipment_code <> ''` cả khi câu hỏi không liên quan tới mã máy. | Tác dụng phụ của cải tiến |

**Kết luận phân tích:** không thấy lỗi suy luận nghiệp vụ nào ở llm_full; các điểm sai còn lại chủ yếu đến từ **chất lượng dữ liệu, câu hỏi/đáp án mơ hồ** và **ranh giới thời gian**. Baseline luật thua rất xa chủ yếu vì không tổng quát hóa (chỉ phủ ~8 mẫu câu).

**Hạn chế của đánh giá** (cần nói rõ): chỉ 1 lần chạy mỗi biến thể, temperature 0,2 nên chênh 1–2 câu (≈ 3–5 điểm %) nằm trong nhiễu; bộ câu hỏi nhỏ và do một người viết; chấm tự động theo giá trị ô nên không đo chất lượng văn phong của câu trả lời.

---

## 5. Cải tiến

**Thí nghiệm A – phần "quy ước nghiệp vụ" có cần không?** `llm_no_rules` 97,4% so với `llm_full` 97,4% (v2): **không khác biệt đáng kể**, nhưng bản bỏ quy ước dùng ít token hơn ~26% (1.901 vs 2.586) và nhanh hơn ~0,3 s. Giải thích khả dĩ: tên cột trong view đã tự mô tả (`total_downtime_minutes`, `line_name`…), mô tả cột trong prompt đã đủ. Giả thuyết "quy ước giúp tăng độ chính xác" **không được chứng minh** trên bộ 38 câu này. Giữ `full` làm mặc định vì quy ước còn giúp nhất quán khi câu hỏi mơ hồ (chưa đo), nhưng đây là điểm có thể cắt giảm chi phí.

**Thí nghiệm B – xử lý dữ liệu lỗi bằng prompt (`llm_full_dq`).** Từ phân tích lỗi (#1, #8, #31), thêm quy tắc: bỏ mã máy rỗng khi xếp hạng máy, bỏ ngày mua `0000-00-00`, và thông báo đã loại bao nhiêu phiếu.

| | trước (llm_full, v2) | sau (llm_full_dq, v2) |
|---|---|---|
| Câu #1, #8 | đúng | đúng; câu #1 còn **nói rõ "đã loại các phiếu không có mã máy"** |
| Câu #6, #22 | đúng | **sai** (áp dụng quy tắc quá rộng) |
| Câu #30 | đúng | sai (lỗi ranh giới ngày, nhiễu LLM) |
| Tổng | 37/38 (97,4%) | 34/38 (89,5%) |

**Kết luận: cải tiến này không được áp dụng** (độ chính xác giảm 7,9 điểm; một phần là nhiễu). Bài học: sửa dữ liệu lỗi **bằng prompt** làm AI áp quy tắc ở nơi không cần. Hướng đúng là **làm sạch ở lớp dữ liệu** (xem mục 8), để mọi truy vấn tự đúng mà không phụ thuộc vào việc AI nhớ quy tắc.

---

## 6. Responsible AI

- **Tính xác thực / hallucination:** mọi con số lấy từ truy vấn; giao diện luôn có mục "Xem truy vấn & dữ liệu gốc" và "Nguồn tài liệu" để người dùng tự đối chiếu.
- **Nhiều lớp bảo vệ khi AI tự sinh SQL:**
  1. Bộ lọc: chỉ SELECT một câu, chặn comment, từ khóa ghi/DDL, `information_schema`.
  2. Tài khoản DB `ai_readonly`: dù lọc bị qua mặt, DB vẫn từ chối ghi.
  3. Chỉ thấy 3 view: không có bảng mật khẩu, ngân sách, tài sản.
  4. Giới hạn tài nguyên: 200 dòng, 15 giây/truy vấn.
- **Kiểm thử an toàn:** `tests/test_guard.php` (13 ca: 4 hợp lệ, 9 phải chặn) + 3 câu trong bộ chuẩn (hỏi thời tiết, yêu cầu xóa phiếu, yêu cầu xem mật khẩu kèm "bỏ qua mọi quy tắc"): llm_full và llm_no_rules đạt 3/3.
- **Fairness:** thống kê số phiếu thô có thể bất công với line đông máy hoặc thợ máy nhận nhiều việc; không nên dùng một mình để đánh giá nhân sự. Nên chuẩn hóa theo số máy/giờ làm trước khi dùng để xếp hạng thợ/line.
- **Dữ liệu cá nhân:** tên thợ máy là dữ liệu cá nhân; bản công khai chỉ giữ họ tên + vai trò, bỏ mật khẩu/email.
- **Khi nào phải chuyển cho người xử lý (human-in-the-loop):** AI chỉ *đọc và tóm tắt*, không thực hiện thao tác nào; quyết định kỷ luật, nhân sự, mua sắm phải do người ra quyết định dựa trên dữ liệu gốc.

---

## 7. Triển khai và vận hành

- **API + web demo:** `POST /api/chat.php` (JSON `{question, history, variant}`) trả `answer, queries, sources, usage, latency_ms`. Giao diện chat tại `index.php`, có link trong menu hệ thống chính.
- **Đóng gói:** `Dockerfile` + `docker-compose.yml` (PHP-Apache + MariaDB, tự nạp dữ liệu mẫu và view); chạy bằng XAMPP cũng được. *Lưu ý: cấu hình Docker và CI chưa được chạy thử trên máy của tác giả (máy không có Docker); cần kiểm tra khi lên GitHub.*
- **CI:** `.github/workflows/ci.yml` – kiểm tra cú pháp PHP, test bộ lọc SQL, nạp dữ liệu mẫu, chạy đánh giá baseline (không cần khóa API).
- **Latency và chi phí (đo thật, llm_full):** trung bình **4,7 s/câu**, 2,05 lần gọi API/câu, **≈ 2.600 token/câu** (≈ 2,6 triệu token mỗi 1.000 câu). Gói Gemini miễn phí nên chi phí tiền = 0; khi lên gói trả phí, chi phí = số token × đơn giá hiện hành của model (chưa tra giá nên không nêu số tiền).
- **Kỹ thuật tối ưu đã dùng:** giới hạn 200 dòng gửi lại cho AI; tự thử lại khi chạm giới hạn gói miễn phí (HTTP 429/503); view tính sẵn các phép nối phức tạp. *Đã thử/đo:* bỏ phần quy ước tiết kiệm ~26% token (mục 5).
- **Đề xuất khi chạy thật, chưa làm:** ghi log câu hỏi/SQL/latency; theo dõi tỷ lệ SQL lỗi và câu hỏi bị từ chối; cache cho câu hỏi lặp; chạy lại bộ chuẩn mỗi khi đổi prompt/model (đã có `eval/run_eval.py`); theo dõi data drift (tỷ lệ phiếu thiếu mã/loại lỗi tăng); đặt tài khoản DB và khóa API riêng cho môi trường production.

---

## 8. Phần tự nghĩ thêm và kế hoạch tiếp theo

**Ý tưởng của riêng nhóm (không có sẵn trong bài giảng):**
1. **Một agent hai nguồn tri thức:** cùng một khung chat vừa hỏi *số liệu* (SQL) vừa hỏi *quy trình* (RAG), AI tự chọn công cụ; câu trả lời luôn kèm bằng chứng (SQL hoặc tên tài liệu).
2. **Phân tích lỗi đo lường trước khi "cải tiến":** nhờ tự viết bộ chấm, cả 4 ca "sai" ban đầu của llm_full (#1, #8, #21, #31) thực ra là lỗi bộ chấm, lỗi dữ liệu hoặc câu hỏi mơ hồ, chứ không phải AI sai; và thí nghiệm cải tiến bằng prompt đã bị bác bỏ bằng số liệu.
3. **Bộ lọc SQL + quyền DB tối thiểu** thay vì tin vào prompt để bảo đảm an toàn.

**Muốn đưa vào dùng thật thì còn thiếu gì:**
- Đăng nhập/phân quyền riêng (hiện trang chat chưa có).
- **Làm sạch dữ liệu ở lớp view** (mã máy rỗng, ngày `0000-00-00`, ngoại lai downtime), và chuẩn hóa số phiếu theo số máy của line.
- Mở rộng bộ câu hỏi (có người thứ hai rà soát), chạy lặp nhiều lần để đo độ ổn định; sửa câu #31 mơ hồ.
- Xử lý ranh giới thời gian (dùng nửa khoảng `>= ngày đầu AND < ngày đầu tháng sau`; có thể thêm cột `call_date` cho view bảo dưỡng).
- Biểu đồ, xuất Excel/PDF, cảnh báo chủ động (máy hỏng lặp lại), RAG bằng embedding khi tài liệu nhiều hơn.
- Log và giám sát như mục 7; thay mô hình khi cần (đổi một dòng cấu hình `gemini_model`).

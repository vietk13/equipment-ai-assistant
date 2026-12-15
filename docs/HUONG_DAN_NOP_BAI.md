# Hướng dẫn đẩy lên GitHub và nộp bài

## A. Kiểm tra trước khi đẩy (2 phút)

Mở PowerShell tại thư mục dự án:

```powershell
cd C:\xampp\htdocs\project_mechanic\project_equipment_management
```

1. File `config.local.php` chứa khóa Gemini **đã bị `.gitignore` chặn** nên sẽ không lên GitHub. Kiểm tra lại sau khi `git add` ở bước B.
2. Khóa API từng xuất hiện trong ảnh chụp/chat → **nên xóa khóa cũ** ở https://aistudio.google.com/apikey và tạo khóa mới cho bản chạy thật.
3. Thư mục này chỉ gồm dự án AI. **Không** đẩy cả `project_mechanic` (đó là hệ thống công ty, chứa file SQL 60MB, mật khẩu...).

## B. Tạo repo và đẩy code

1. Vào https://github.com/new → đặt tên `equipment-ai-assistant` → chọn **Public** → **không** tick "Add a README" → bấm *Create repository*.
2. Chạy lần lượt trong PowerShell (thay `TEN_CUA_BAN` bằng tên tài khoản GitHub):

```powershell
git init
git add .
git status
```

Xem danh sách `git status`: **không được có** `config.local.php` hay `.env`. Nếu ổn:

```powershell
git commit -m "Capstone: Equipment AI Assistant"
git branch -M main
git remote add origin https://github.com/TEN_CUA_BAN/equipment-ai-assistant.git
git push -u origin main
```

Lần đầu Git sẽ mở cửa sổ trình duyệt để đăng nhập GitHub, cứ đăng nhập và cho phép.

3. Tải lại trang repo trên GitHub, kiểm tra:
   - Có `README.md` hiển thị sơ đồ kiến trúc.
   - Có `docs/REPORT.md`, `docs/slides.html`, thư mục `eval/results`.
   - Không có `config.local.php`.
   - Tab **Actions** hiện CI chạy (dấu ✓ xanh). Nếu đỏ, mở xem lỗi.

## C. (Tùy chọn) Cho slide hiển thị online

Repo → *Settings* → *Pages* → Source: `Deploy from a branch`, Branch: `main`, thư mục `/ (root)` → Save.
Sau ~1 phút, slide ở `https://TEN_CUA_BAN.github.io/equipment-ai-assistant/docs/slides.html`.

## D. Nộp trên Google Classroom

1. Mở bài "CAPSTONE PROJECT CUỐI KHÓA — AI ENGINEER".
2. Ở khung *Bài tập của bạn* → **Thêm hoặc tạo** → **Đường liên kết** → dán link repo GitHub (và link slide nếu có).
3. Bấm **Đánh dấu là đã hoàn thành**.
4. Đề gốc có yêu cầu video 8–12 phút; nếu giảng viên đã miễn thì bỏ qua, nếu chưa chắc hãy hỏi lại.

## E. Nếu bị hỏi khi bảo vệ, bạn cần nắm

- Vì sao dùng LLM gọi công cụ thay vì tự viết SQL cố định? (xem REPORT mục 3)
- Baseline là gì và kém hơn bao nhiêu? (REPORT mục 3, 4)
- Thí nghiệm có kiểm soát: đổi đúng một yếu tố (prompt có/không có quy ước nghiệp vụ). (REPORT mục 3, 5)
- Các lỗi còn lại và vì sao. (REPORT mục 4)
- Bảo mật: 4 lớp bảo vệ, vì sao user chỉ-đọc quan trọng hơn bộ lọc. (REPORT mục 6)

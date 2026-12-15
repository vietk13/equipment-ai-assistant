# SOP Nhap Cap Vat Tu

QUY TRÌNH THAO TÁC CHUẨN (SOP)
NHẬP KHO VÀ CẤP PHÁT VẬT TƯ TRÊN HỆ THỐNG
Mã tài liệu | SOP-VT-01 | Phiên bản | 1.0
Ngày hiệu lực | 28/10/2026 | Bộ phận áp dụng | Kho vật tư / Mechanic
Hệ thống | <địa-chỉ-hệ-thống-nội-bộ> | Người soạn | Viet – IT
1. Mục đích
Hướng dẫn thống nhất cách ghi nhận vật tư nhập kho và cấp phát vật tư cho người sử dụng trên hệ thống quản lý vật tư, đảm bảo số tồn kho chính xác, gắn đúng Budget và truy được người nhận.
2. Phạm vi
Áp dụng cho nghiệp vụ Nhập kho (theo hóa đơn/PO) và Xuất kho – cấp phát vật tư tại trang “Nhập / Xuất kho vật tư”.
Chưa bao gồm phần theo dõi (tracking) vật tư sau khi cấp; phần này sẽ được bổ sung ở phiên bản sau.
3. Trách nhiệm
Vai trò | Trách nhiệm
Thủ kho vật tư | Kiểm đếm hàng thực tế, nhập liệu Nhập kho / Xuất kho đúng và đủ thông tin, lưu chứng từ.
Người nhận vật tư | Xuất trình thẻ nhân viên (barcode) khi nhận, nêu rõ lý do và máy sử dụng.
Trưởng bộ phận / Admin | Kiểm tra báo cáo nhập xuất định kỳ, duyệt và thực hiện hoàn tác khi có sai sót.
4. Tóm tắt quy trình
Bước | NHẬP KHO | CẤP PHÁT (XUẤT KHO)
1 | Nhận hàng + hóa đơn, kiểm đếm thực tế | Người nhận đến kho, xuất trình thẻ NV
2 | Mở trang Nhập / Xuất kho
3 | Điền form Nhập kho (khung xanh) | Điền form Xuất kho (khung đỏ)
4 | Bấm “Nhập kho” | Kiểm tra tồn, bấm “Xuất kho”, giao hàng
5 | Kiểm tra lại trên Báo cáo nhập xuất chi tiết
5. Truy cập chức năng Nhập / Xuất kho
Đăng nhập hệ thống bằng tài khoản được cấp. Tại Trang chủ vật tư:
Bước 1: Chọn menu Vật tư ở thanh bên trái, hoặc
Bước 2: Bấm ô Nhập / Xuất kho trên trang chủ.
Hình 1 – Trang chủ vật tư
Hoặc đi theo menu: Vật tư › Kho vận › Nhập / Xuất kho. Trang gồm 2 khung: Nhập kho (xanh, bên trái) và Xuất kho (đỏ, bên phải).
Hình 2 – Trang Nhập / Xuất kho vật tư
6. Quy trình NHẬP KHO
6.1 Chuẩn bị
Nhận hàng kèm hóa đơn/phiếu giao hàng và PO; kiểm đếm số lượng, đối chiếu mã hàng với chứng từ.
Nếu vật tư chưa có trong danh mục: báo Admin tạo mới tại Vật tư › Quản lý danh mục › Danh mục vật tư trước khi nhập.
6.2 Điền form Nhập kho
Hình 3 – Form Nhập kho (các bước 1 → 9)
Bước | Trường | Cách nhập
1 | Vật tư * | Bấm vào ô, gõ mã (K…) hoặc tên để tìm, chọn đúng dòng. Số trong ngoặc là tồn hiện tại (Hình 4).
2 | Xưởng nhập vào * | Chọn nơi nhận hàng: Nhà máy / Xưởng 1 / Xưởng 2.
3 | Budget (No.Doc) * | Chọn DIV_Code trước, sau đó chọn No.Doc tương ứng; Name cost tự hiển thị (Hình 5).
4 | Description (theo PO) * | Ghi nội dung đúng như trên PO.
5 | Số lượng * / Ngày nhập * | Số lượng thực nhận sau kiểm đếm. Ngày nhập mặc định hôm nay, sửa nếu cần.
6 | Số hóa đơn * / Ngày hóa đơn * | Theo hóa đơn của nhà cung cấp.
7 | Nguồn hàng / Đơn giá * | Trong nước: nhập Đơn giá VND. Ngoài nước: nhập Đơn giá USD, hệ thống tự quy đổi VND theo tỷ giá (Hình 6). Dấu . hoặc , đều dùng được làm dấu thập phân.
8 | Ghi chú | Tên nhà cung cấp, thông tin bổ sung (nếu có).
9 | Nhập kho | Kiểm tra lại toàn bộ thông tin rồi bấm nút “Nhập kho”.
Lưu ý: Các trường có dấu * là bắt buộc. Không nhập trước khi hàng về và đã kiểm đếm. Mỗi lần nhập chỉ một mã vật tư; hóa đơn nhiều mã thì nhập lần lượt từng mã với cùng số hóa đơn.
6.3 Chi tiết một số bước
Chọn vật tư (bước 1): (a) gõ mã hoặc tên vào ô tìm kiếm; (b) chọn dòng đúng – kiểm tra mã, tên và số tồn.
Hình 4 – Tìm và chọn vật tư
Chọn Budget (bước 3): (a) chọn DIV_Code của bộ phận; (b) chọn No.Doc – danh sách hiển thị mã Budget và giá trị ngân sách.
Hình 5 – Chọn DIV_Code và No.Doc
Hàng nhập khẩu (bước 7): (a) chọn “Ngoài nước”; (b) nhập Đơn giá USD; (c) Đơn giá VND tự tính = USD × tỷ giá đang áp dụng.
Hình 6 – Nhập giá USD cho hàng ngoài nước
7. Quy trình CẤP PHÁT (XUẤT KHO)
7.1 Chuẩn bị
Người nhận đến kho, xuất trình thẻ nhân viên và nêu nhu cầu (vật tư, số lượng, máy sử dụng).
Thủ kho kiểm tra tồn kho (hiển thị ngay khi chọn vật tư) trước khi cấp.
7.2 Điền form Xuất kho
Hình 7 – Form Xuất kho (các bước 1 → 8)
Bước | Trường | Cách nhập
1 | Vật tư * | Tìm theo mã/tên như khi nhập kho; kiểm tra số tồn đủ để cấp.
2 | Xuất từ xưởng * | Chọn kho đang giữ hàng: Nhà máy / Xưởng 1 / Xưởng 2.
3 | Số lượng * / Ngày xuất * | Số lượng thực cấp; ngày xuất mặc định hôm nay.
4 | Mã số thẻ / Barcode người nhận * | Quét barcode thẻ NV (hoặc bấm biểu tượng camera để quét), hoặc gõ mã NV rồi bấm “Tra cứu”. Họ tên và Khu vực làm việc tự hiển thị – kiểm tra đúng người nhận.
5 | Lý do nhận | Ví dụ: thay kim gãy, thay linh kiện hỏng…
6 | ID máy | Chọn máy sẽ sử dụng vật tư; gõ mã máy / mã tài sản để tìm (Hình 8).
7 | Ghi chú | Thông tin bổ sung (nếu có).
8 | Xuất kho | Kiểm tra lại rồi bấm “Xuất kho”, sau đó giao vật tư cho người nhận.
Hình 8 – Chọn ID máy, có ô tìm kiếm và danh sách theo khu vực
Lưu ý: Chỉ cấp cho đúng người có thẻ đã tra cứu được. Không cấp vượt số tồn. Nên ghi đủ Lý do nhận và ID máy để phục vụ thống kê tiêu hao theo máy.
8. Kiểm tra sau giao dịch
Sau mỗi ca hoặc cuối ngày, vào Vật tư › Kho vận › Báo cáo nhập xuất chi tiết để đối chiếu:
Bước 1: Chọn khoảng thời gian Từ ngày – Đến ngày.
Bước 2: Chọn Loại giao dịch (Nhập / Xuất) nếu cần lọc.
Bước 3: Gõ mã hoặc tên hàng cần tìm.
Bước 4: Bấm “Lọc” và kiểm tra số lượng, hóa đơn, người nhận, tồn sau giao dịch.
Bước 5: Bấm “Xuất Excel” khi cần lưu hoặc gửi báo cáo.
Hình 9 – Báo cáo nhập xuất chi tiết
Các giao dịch mới cũng hiển thị trong bảng “Giao dịch Nhập/Xuất gần đây” ở Trang chủ vật tư.
9. Xử lý sai sót
Nhập/xuất sai (sai mã, sai số lượng, sai người nhận): KHÔNG tạo thêm giao dịch ngược để bù. Báo ngay cho Trưởng bộ phận / Admin để hoàn tác giao dịch sai, sau đó nhập lại cho đúng.
Lịch sử các lần hoàn tác được lưu tại Vật tư › Kho vận › Lịch sử hoàn tác.
Không tìm thấy vật tư trong danh sách: báo Admin bổ sung danh mục. Không tra cứu được thẻ NV: báo IT/HR kiểm tra dữ liệu nhân viên.
10. Hồ sơ lưu
Hóa đơn, phiếu giao hàng, PO của các lần nhập kho – lưu theo số hóa đơn.
Báo cáo nhập xuất chi tiết xuất Excel định kỳ (theo tháng).
Người soạn | Người kiểm tra | Người phê duyệt
Viet – IT
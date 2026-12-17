<?php
// make_content_p4.php - Chuong 4 (Kiem thu), Chuong 5 (Ket luan), Tai lieu tham khao
$data = [
    'chuong4' => [
        'title' => 'CHƯƠNG 4: KẾT QUẢ THỰC HIỆN VÀ KIỂM THỬ',
        'sections' => [
            [
                'title' => '4.1. Kết quả giao diện website',
                'paragraphs' => [
                    'Sau quá trình phân tích, thiết kế và lập trình hoàn thiện, hệ thống website đặt sân bóng đá trực tuyến BongDa16h đã được triển khai chạy thử nghiệm thành công 100% trên môi trường máy chủ cục bộ XAMPP, đáp ứng toàn diện các tiêu chí kỹ thuật và nghiệp vụ đề ra.',
                    'Về mặt giao diện người dùng (Front-end): Website sở hữu thiết kế thể thao tràn đầy năng lượng, bố cục khoa học, màu sắc hài hòa và tốc độ tải trang cực nhanh. Các thành phần giao diện đáp ứng chuẩn Responsive Design, co giãn linh hoạt và hiển thị tối ưu trên cả màn hình máy tính bàn, máy tính xách tay và thiết bị di động thông minh.',
                    'Về mặt quản trị tập trung (Admin Dashboard): Hệ thống cung cấp cho người quản trị cái nhìn toàn diện về hoạt động của các cụm sân bóng thông qua các thẻ chỉ số KPI trực quan, biểu đồ doanh thu theo tháng và các module quản lý chuyên sâu từ sân bóng, hình ảnh, đơn đặt đến khách hàng.'
                ]
            ],
            [
                'title' => '4.2. Hình ảnh minh họa các chức năng quan trọng',
                'paragraphs' => [
                    'Các hình ảnh chụp màn hình thực tế từ hệ thống đã được phân bổ chi tiết tại Chương 3 theo từng phân hệ chức năng tương ứng, bao gồm: Giao diện Trang chủ (Hình 3.1), Đăng nhập và Đăng ký (Hình 3.2, Hình 3.3), Danh mục sân và Bộ lọc (Hình 3.4), Chi tiết sân và Google Maps (Hình 3.5, Hình 3.6), Đặt sân 5 người và 7 người (Hình 3.7, Hình 3.8), Kiểm tra slot và Dịch vụ (Hình 3.9), Chi tiết đơn và Lịch sử đặt (Hình 3.10, Hình 3.11), Tài khoản cá nhân (Hình 3.12), Tìm đối bóng (Hình 3.13, Hình 3.14), Danh sách cụm sân (Hình 3.15), cùng toàn bộ 10 màn hình quản trị Admin Portal (Hình 3.16 đến Hình 3.25).',
                    'Tất cả các hình ảnh đều được trích xuất trực tiếp từ các phiên làm việc thực tế trên trình duyệt Google Chrome kết nối tới máy chủ Apache cục bộ, minh chứng cho tính hoàn thiện và khả năng hoạt động ổn định của hệ thống.'
                ]
            ],
            [
                'title' => '4.3. Kiểm thử các chức năng chính',
                'paragraphs' => [
                    'Để đảm bảo chất lượng phần mềm, độ tin cậy và khả năng xử lý các tình huống ngoại lệ trước khi đưa vào vận hành thực tế, đề tài đã tiến hành kiểm thử toàn diện hệ thống theo Phương pháp kiểm thử hộp đen (Black-box Testing).',
                    'Kiểm thử hộp đen tập trung vào việc đánh giá tính đúng đắn của các chức năng phần mềm dựa trên dữ liệu đầu vào và kết quả đầu ra thực tế, hoàn toàn không can thiệp sâu vào cấu trúc mã nguồn nội bộ. Các bộ dữ liệu thử nghiệm được thiết kế bao gồm: dữ liệu hợp lệ (Happy Cases), dữ liệu biên và các tình huống cố tình nhập sai thông tin hoặc trùng lặp dữ liệu (Edge & Negative Cases) để kiểm tra cơ chế phòng vệ của hệ thống.'
                ]
            ],
            [
                'title' => '4.4. Bảng kết quả kiểm thử hệ thống',
                'paragraphs' => [
                    'Dưới đây là bảng tổng hợp kết quả thực thi 18 ca kiểm thử (Test Cases) thực tế trên toàn bộ các phân hệ của website BongDa16h:'
                ],
                'test_cases' => [
                    [
                        'stt' => 1,
                        'id' => 'TC01',
                        'feature' => 'Đăng ký tài khoản',
                        'precondition' => 'Chưa đăng nhập, đang ở trang dang-ky.php',
                        'input' => 'Họ tên: "Nguyễn Văn A", SĐT: "0912345678", Mật khẩu: "123456"',
                        'expected' => 'Hệ thống báo đăng ký thành công, mã hóa BCrypt lưu vào bảng nguoi_dung, chuyển sang trang đăng nhập',
                        'actual' => 'Hiển thị SweetAlert thông báo thành công, tài khoản lưu vào CSDL, chuyển hướng đúng',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 2,
                        'id' => 'TC02',
                        'feature' => 'Đăng ký trùng số điện thoại',
                        'precondition' => 'Số điện thoại "0912345678" đã tồn tại trong CSDL',
                        'input' => 'Họ tên: "Trần Văn B", SĐT: "0912345678", Mật khẩu: "123456"',
                        'expected' => 'Hệ thống từ chối đăng ký, hiển thị cảnh báo "Số điện thoại đã được đăng ký trên hệ thống"',
                        'actual' => 'Hệ thống chặn lại, hiển thị thông báo lỗi màu đỏ, không tạo bản ghi mới',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 3,
                        'id' => 'TC03',
                        'feature' => 'Đăng nhập sai mật khẩu',
                        'precondition' => 'Tài khoản "0912345678" tồn tại trong hệ thống',
                        'input' => 'SĐT: "0912345678", Mật khẩu: "sai_mat_khau"',
                        'expected' => 'password_verify() trả về FALSE, hệ thống báo "Số điện thoại hoặc mật khẩu không chính xác"',
                        'actual' => 'Hiển thị thông báo lỗi chính xác, không khởi tạo phiên đăng nhập',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 4,
                        'id' => 'TC04',
                        'feature' => 'Đăng nhập thành công',
                        'precondition' => 'Tài khoản "0912345678" tồn tại, mật khẩu đúng',
                        'input' => 'SĐT: "0912345678", Mật khẩu: "123456"',
                        'expected' => 'Đăng nhập thành công, lưu Session (user_id, ho_ten, vai_tro_id), hiển thị avatar trên Header',
                        'actual' => 'Đăng nhập mượt mà, Session được thiết lập, thanh Header chuyển sang trạng thái đã đăng nhập',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 5,
                        'id' => 'TC05',
                        'feature' => 'Tìm kiếm và lọc sân bóng',
                        'precondition' => 'Đang ở trang danh mục san-bong.php',
                        'input' => 'Chọn Cụm sân: "KT3", Loại sân: "Sân 7 người", Từ khóa: "Sân 1"',
                        'expected' => 'Hệ thống thực thi truy vấn SQL với WHERE điều kiện, hiển thị duy nhất "Sân 1 (sân 7)"',
                        'actual' => 'Danh sách trả về chính xác Sân 1 cụm KT3 với đầy đủ giá thuê và ảnh đại diện',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 6,
                        'id' => 'TC06',
                        'feature' => 'Xem chi tiết sân & Google Maps',
                        'precondition' => 'Người dùng chọn xem Sân ID 1',
                        'input' => 'Nhấn nút "Xem chi tiết" trên thẻ sân',
                        'expected' => 'Trang chi-tiet-san.php hiển thị đầy đủ thư viện ảnh, giá 350.000 đ/h và iframe Google Maps',
                        'actual' => 'Tất cả thông tin và bản đồ vệ tinh tương tác hiển thị hoàn hảo',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 7,
                        'id' => 'TC07',
                        'feature' => 'Đặt sân 5 người hợp lệ',
                        'precondition' => 'Đã đăng nhập, chọn Sân 3 (sân 5), khung giờ chưa có người đặt',
                        'input' => 'Ngày: 01/12/2026, Giờ: 17:30 - 19:00 (1.5 giờ)',
                        'expected' => 'Tiền sân tính: 1.5h x 250.000 = 375.000 đ, tạo đơn mới ở trạng thái cho_xac_nhan',
                        'actual' => 'Tạo đơn thành công, tổng tiền sân 375.000 đ được lưu chính xác vào bảng dat_san',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 8,
                        'id' => 'TC08',
                        'feature' => 'Đặt sân 7 người hợp lệ',
                        'precondition' => 'Đã đăng nhập, chọn Sân 1 (sân 7), khung giờ chưa có người đặt',
                        'input' => 'Ngày: 01/12/2026, Giờ: 19:30 - 21:00 (1.5 giờ)',
                        'expected' => 'Tiền sân tính: 1.5h x 350.000 = 525.000 đ, tạo đơn mới ở trạng thái cho_xac_nhan',
                        'actual' => 'Tạo đơn thành công, tổng tiền sân 525.000 đ chính xác theo đơn giá sân 7',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 9,
                        'id' => 'TC09',
                        'feature' => 'Chống xung đột khung giờ (Trùng giờ)',
                        'precondition' => 'Sân 1 đã có đơn từ 19:30 đến 21:00 ngày 01/12/2026',
                        'input' => 'Khách thứ hai chọn Sân 1, Ngày 01/12/2026, Giờ: 20:00 - 21:30',
                        'expected' => 'AJAX trả về xung đột, hiển thị cảnh báo đỏ "Khung giờ đã có người đặt!", khóa nút đặt sân',
                        'actual' => 'Hệ thống báo trùng lịch tức thời, vô hiệu hóa nút gửi đơn, ngăn chặn 100% trùng giờ',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 10,
                        'id' => 'TC10',
                        'feature' => 'Chọn dịch vụ tiện ích đi kèm',
                        'precondition' => 'Đang ở bước chọn dịch vụ trên trang đặt sân',
                        'input' => 'Chọn 10 chai Nước suối (10.000 đ/chai) + 2 bộ Áo pitch (50.000 đ/bộ)',
                        'expected' => 'Tiền dịch vụ: 100.000 + 100.000 = 200.000 đ; Tổng đơn = Tiền sân + 200.000 đ',
                        'actual' => 'JavaScript cập nhật tổng tiền tức thời; sau khi đặt, lưu 2 dòng vào chi_tiet_dich_vu',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 11,
                        'id' => 'TC11',
                        'feature' => 'Xem lịch sử đặt sân cá nhân',
                        'precondition' => 'Khách hàng đã đăng nhập tài khoản có đơn đặt',
                        'input' => 'Truy cập trang lich-su-dat-san.php',
                        'expected' => 'Hiển thị danh sách tất cả các đơn đặt sân của tài khoản kèm mã đơn, ngày giờ và trạng thái',
                        'actual' => 'Hiển thị bảng lịch sử đầy đủ, rõ ràng với các huy hiệu trạng thái màu sắc trực quan',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 12,
                        'id' => 'TC12',
                        'feature' => 'Khách hàng hủy đơn đặt sân',
                        'precondition' => 'Đơn đặt sân đang ở trạng thái cho_xac_nhan',
                        'input' => 'Bấm nút "Hủy đơn" trên dòng đơn hàng',
                        'expected' => 'Hệ thống cập nhật trạng thái đơn thành da_huy, giải phóng khung giờ cho khách khác',
                        'actual' => 'Đơn chuyển sang trạng thái "Đã hủy", khung giờ được giải phóng tức thì trên hệ thống',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 13,
                        'id' => 'TC13',
                        'feature' => 'Đăng tin tìm đối bóng giao lưu',
                        'precondition' => 'Đã đăng nhập, mở modal trên trang tim-doi-bong.php',
                        'input' => 'Tên đội: "FC Sư Phạm Kỹ Thuật", Loại: Sân 7, Ngày: 02/12, Trình độ: "Phong trào"',
                        'expected' => 'Lưu bài đăng vào bảng tim_doi_bong, hiển thị thẻ tìm đối mới trên trang',
                        'actual' => 'Bài đăng xuất hiện ngay trên đầu trang với nút gọi điện và kết nối Zalo hoạt động chuẩn',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 14,
                        'id' => 'TC14',
                        'feature' => 'Phân quyền bảo mật Admin Portal',
                        'precondition' => 'Chưa đăng nhập hoặc đăng nhập bằng tài khoản Khách hàng thông thường',
                        'input' => 'Cố tình truy cập trực tiếp URL http://localhost/bongda16h/admin/index.php',
                        'expected' => 'auth_check.php chặn lại, chuyển hướng về trang đăng nhập với thông báo lỗi quyền',
                        'actual' => 'Bị chặn ngay lập tức, chuyển hướng về /pages/dang-nhap.php, ngăn chặn xâm nhập',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 15,
                        'id' => 'TC15',
                        'feature' => 'Admin thêm mới sân bóng',
                        'precondition' => 'Đăng nhập quyền Admin, truy cập admin/san-bong.php',
                        'input' => 'Tên sân: "Sân 4 (sân 5)", Cụm: KT3, Loại: Sân 5, Giá: 250.000 đ, tải lên file ảnh',
                        'expected' => 'Upload ảnh vào uploads/san_bong, thêm bản ghi vào bảng san_bong, hiển thị trên danh sách',
                        'actual' => 'Sân mới được tạo thành công, ảnh đại diện lưu đúng thư mục và hiển thị ra Front-end',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 16,
                        'id' => 'TC16',
                        'feature' => 'Admin duyệt đơn đặt sân',
                        'precondition' => 'Đang có đơn đặt sân ở trạng thái cho_xac_nhan',
                        'input' => 'Admin bấm nút "Xác nhận đơn" trong trang chi tiết đơn',
                        'expected' => 'Cập nhật trường trang_thai trong dat_san thành da_xac_nhan',
                        'actual' => 'Trạng thái chuyển sang "Đã xác nhận", giao diện phía khách hàng tự động đổi màu nhãn',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 17,
                        'id' => 'TC17',
                        'feature' => 'Admin cập nhật đơn giá dịch vụ',
                        'precondition' => 'Truy cập trang admin/dich-vu.php',
                        'input' => 'Sửa đơn giá "Nước suối" từ 10.000 đ thành 12.000 đ/chai',
                        'expected' => 'Cập nhật don_gia trong bảng dich_vu; form đặt sân Front-end áp dụng giá mới 12.000 đ',
                        'actual' => 'Giá được lưu vào CSDL, form đặt sân lập tức tính toán theo mức giá 12.000 đ mới',
                        'result' => 'Đạt'
                    ],
                    [
                        'stt' => 18,
                        'id' => 'TC18',
                        'feature' => 'Thống kê doanh thu trên Dashboard',
                        'precondition' => 'Hệ thống đã có nhiều đơn đặt sân hoàn thành với các hóa đơn thanh toán',
                        'input' => 'Admin truy cập Bảng điều khiển trung tâm admin/index.php',
                        'expected' => 'Thẻ KPI tổng hợp chính xác tổng tiền từ bảng thanh_toan và phân bổ doanh thu theo tháng',
                        'actual' => 'Số liệu thống kê khớp 100% với dữ liệu giao dịch trong CSDL, biểu đồ hiển thị trực quan',
                        'result' => 'Đạt'
                    ]
                ]
            ],
            [
                'title' => '4.5. Đánh giá ưu điểm và hạn chế',
                'paragraphs' => [
                    'Ưu điểm của hệ thống:',
                    '• Tính ứng dụng thực tiễn cao: Giải quyết trọn vẹn bài toán nhức nhối trong việc đặt và quản lý sân bóng đá phong trào, thay thế hoàn toàn phương pháp ghi chép thủ công dễ sai sót.',
                    '• Giải thuật chống trùng lịch thông minh: Cơ chế kiểm tra khung giờ tức thời qua AJAX hoạt động chuẩn xác, ngăn ngừa tuyệt đối nguy cơ hai đội bóng bị chồng lịch trên cùng một sân.',
                    '• Tích hợp tiện ích toàn diện: Không chỉ hỗ trợ đặt sân mà còn cung cấp thư viện ảnh thực tế, bản đồ định vị Google Maps, bảng chọn dịch vụ đi kèm và tính năng kết nối tìm đối bóng giao lưu.',
                    '• Phân hệ quản trị mạnh mẽ: Dashboard trực quan, thống kê doanh thu minh bạch và quản lý danh mục sân bãi linh hoạt giúp chủ sân tiết kiệm tối đa thời gian vận hành.',
                    '• Nền tảng bảo mật vững chắc: Mã hóa mật khẩu chuẩn BCrypt, truy vấn dữ liệu an toàn qua PDO Prepared Statements và kiểm soát phân quyền chặt chẽ.',
                    'Hạn chế còn tồn tại:',
                    '• Khâu thanh toán trực tuyến: Hiện tại hệ thống sinh mã VietQR để khách hàng quét mã chuyển khoản và Admin đối soát thủ công, chưa kết nối trực tiếp cổng thanh toán tự động qua Webhook IPN ngân hàng.',
                    '• Kênh thông báo tự động: Chưa tích hợp dịch vụ gửi tin nhắn SMS Brandname hoặc tin nhắn Zalo ZNS tự động thông báo kết quả duyệt đơn đến số điện thoại khách hàng do vướng thủ tục đăng ký pháp nhân viễn thông.'
                ]
            ]
        ]
    ],

    'chuong5' => [
        'title' => 'CHƯƠNG 5: KẾT LUẬN VÀ HƯỚNG PHÁT TRIỂN',
        'sections' => [
            [
                'title' => '5.1. Những kết quả đạt được',
                'paragraphs' => [
                    'Sau thời gian nghiêm túc nghiên cứu, phân tích và triển khai thực nghiệm, đề tài "Xây dựng website đặt sân bóng đá trực tuyến" (BongDa16h) đã hoàn thành xuất sắc các mục tiêu đã đề ra trong phiếu giao đồ án:',
                    '• Về mặt học thuật và phương pháp luận: Đã vận dụng nhuần nhuyễn quy trình phân tích và thiết kế hệ thống thông tin, xây dựng thành công bộ sơ đồ UML chuẩn mực (Use Case tổng quát, Use Case phân rã, kiến trúc 3 tầng, quy trình nghiệp vụ đặt sân) và mô hình dữ liệu quan hệ ERD chuẩn hóa 3NF.',
                    '• Về mặt sản phẩm phần mềm thực tế: Xây dựng thành công hệ thống website hoàn chỉnh với đầy đủ hai phân hệ độc lập: Phân hệ khách hàng Front-end (tra cứu sân, xem Google Maps, đặt sân 5/7 người, chọn dịch vụ, chống trùng lịch AJAX, lịch sử đặt sân, sàn tìm đối) và Phân hệ quản trị Backend (Dashboard KPI, thống kê doanh thu, quản lý sân, cụm sân, loại sân, thư viện ảnh, duyệt đơn, dịch vụ và khách hàng).',
                    '• Về mặt kiểm thử chất lượng: Toàn bộ 18 kịch bản kiểm thử hộp đen (Black-box Test Cases) đều đạt kết quả mong muốn, chứng minh tính ổn định, độ tin cậy và khả năng ứng dụng thực tiễn của sản phẩm.'
                ]
            ],
            [
                'title' => '5.2. Những hạn chế còn tồn tại',
                'paragraphs' => [
                    'Bên cạnh những kết quả tích cực đã đạt được, hệ thống vẫn còn một số điểm hạn chế do giới hạn về nguồn lực và thời gian nghiên cứu:',
                    '• Hệ thống chưa triển khai cơ chế tự động khớp lệnh thanh toán qua Webhook IPN của các cổng trung gian thanh toán (như VNPay, MoMo, ZaloPay) mà vẫn phụ thuộc vào việc Admin xác nhận tiền cọc qua hóa đơn VietQR.',
                    '• Chưa có ứng dụng di động bản địa (Native Mobile App) để hỗ trợ nhận thông báo đẩy (Push Notification) tức thời khi có đơn đặt mới.'
                ]
            ],
            [
                'title' => '5.3. Hướng phát triển trong tương lai',
                'paragraphs' => [
                    'Để nâng cao hơn nữa giá trị thực tiễn và mở rộng khả năng thương mại hóa sản phẩm, định hướng phát triển tiếp theo của hệ thống bao gồm:',
                    '• Tích hợp cổng thanh toán trực tuyến tự động: Kết nối API cổng thanh toán VNPay hoặc MoMo Payment Gateway với Webhook tự động cập nhật trạng thái đơn hàng ngay khi khách chuyển khoản thành công.',
                    '• Tích hợp tổng đài tin nhắn tự động: Đăng ký dịch vụ SMS Brandname hoặc Zalo ZNS để tự động gửi tin nhắn xác nhận lịch thi đấu kèm định vị sân tới số điện thoại khách hàng.',
                    '• Phát triển ứng dụng di động (Mobile App): Sử dụng framework Flutter hoặc React Native để xây dựng ứng dụng chạy trên iOS và Android, cho phép khách hàng đặt sân và nhận thông báo nhắc lịch thi đấu thông minh.',
                    '• Ứng dụng trí tuệ nhân tạo (AI): Xây dựng thuật toán gợi ý đối thủ ghép trận tự động dựa trên vị trí địa lý, độ tuổi và lịch sử trình độ thi đấu của các đội bóng.'
                ]
            ]
        ]
    ],

    'tai_lieu_tham_khao' => [
        '1. Đỗ Trung Tuấn (2018), Giáo trình Cơ sở dữ liệu, Nhà xuất bản Đại học Quốc gia Hà Nội.',
        '2. Nguyễn Văn Ba (2019), Phát triển ứng dụng Web với PHP và MySQL, Nhà xuất bản Bách Khoa Hà Nội.',
        '3. Robin Nixon (2021), Learning PHP, MySQL & JavaScript: With jQuery, CSS & HTML5 (6th Edition), O\'Reilly Media.',
        '4. Jon Duckett (2014), HTML and CSS: Design and Build Websites, John Wiley & Sons, Inc.',
        '5. David Sklar, Adam Trachtenberg (2019), PHP Cookbook: Solutions and Examples for PHP Programmers, O\'Reilly Media.',
        '6. Tài liệu hướng dẫn chính thức ngôn ngữ PHP, The PHP Group, truy cập tại: https://www.php.net/docs.php',
        '7. Tài liệu kỹ thuật hệ quản trị cơ sở dữ liệu MySQL, Oracle Corporation, truy cập tại: https://dev.mysql.com/doc/',
        '8. Tài liệu hướng dẫn giao diện người dùng Bootstrap 5, Bootstrap Team, truy cập tại: https://getbootstrap.com/docs/5.3/',
        '9. Tài liệu tích hợp Google Maps Embed API, Google Developers, truy cập tại: https://developers.google.com/maps/documentation/embed',
        '10. Chuẩn kỹ thuật mã VietQR chuyển khoản liên ngân hàng 24/7, Công ty Cổ phần Thanh toán Quốc gia Việt Nam (NAPAS).'
    ]
];

file_put_contents(__DIR__ . '/content_p4_ch4_ch5.json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo "Successfully created content_p4_ch4_ch5.json (" . strlen(json_encode($data)) . " bytes)\n";

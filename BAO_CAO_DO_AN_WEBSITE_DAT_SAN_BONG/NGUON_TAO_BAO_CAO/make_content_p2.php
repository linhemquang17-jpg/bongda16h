<?php
// make_content_p2.php - Chuong 2: Phan tich va thiet ke he thong
$data = [
    'title' => 'CHƯƠNG 2: PHÂN TÍCH VÀ THIẾT KẾ HỆ THỐNG',
    'sections' => [
        [
            'title' => '2.1. Phân tích yêu cầu chức năng và phi chức năng',
            'paragraphs' => [
                'Để xây dựng hệ thống website đặt sân bóng đá hoạt động trơn tru, hiệu quả và đáp ứng đúng kỳ vọng thực tế, việc phân tích chi tiết các yêu cầu nghiệp vụ là bước đi tiên quyết.',
                'Yêu cầu chức năng (Functional Requirements):',
                '• Phân hệ Khách hàng (Front-end): Cho phép đăng ký tài khoản, đăng nhập an toàn; xem danh sách và chi tiết các cụm sân, sân bóng đá 5 người và 7 người; lọc sân theo khu vực, mức giá, loại sân; tra cứu bản đồ chỉ đường Google Maps; chọn ngày và giờ thi đấu; hệ thống tự động kiểm tra slot trống qua AJAX ngăn trùng lịch; chọn dịch vụ tiện ích đi kèm (nước uống, áo tập, bóng, trọng tài); xác nhận đơn đặt sân; xem lịch sử đặt sân cá nhân và trạng thái phê duyệt; đăng tin tìm đối thủ đá bóng giao lưu quanh khu vực sân; cập nhật thông tin cá nhân và đổi mật khẩu.',
                '• Phân hệ Quản trị viên (Admin Portal): Bảng điều khiển trung tâm (Dashboard) với các chỉ số KPI trực quan (tổng doanh thu, tổng đơn, tổng sân, khách hàng); biểu đồ doanh thu theo tháng; quản lý danh mục sân bóng (thêm, sửa, xóa, gắn cờ hoạt động/bảo trì, cập nhật giá thuê theo giờ, tọa độ GPS); quản lý thư viện hình ảnh thực tế từng sân; quản lý cụm sân và phân loại sân (5, 7, 11 người); tiếp nhận, kiểm tra và duyệt trạng thái đơn đặt sân (Chờ xác nhận, Đã xác nhận, Đã hoàn thành, Đã hủy); quản lý dịch vụ và đơn giá; quản lý lịch sử thanh toán và đối soát giao dịch; quản lý tài khoản người dùng; kiểm duyệt tin tìm đối bóng giao lưu.',
                'Yêu cầu phi chức năng (Non-Functional Requirements):',
                '• Hiệu năng và Tốc độ xử lý: Thời gian tải trang trung bình dưới 1.5 giây; thời gian kiểm tra xung đột khung giờ qua AJAX tức thời (<300ms).',
                '• Tính bảo mật: Mật khẩu mã hóa một chiều bằng hàm password_hash (thuật toán BCrypt); 100% truy vấn CSDL qua PDO Prepared Statements chống SQL Injection; kiểm tra CSRF token và Session chặt chẽ; phân quyền nghiêm ngặt giữa khách hàng và quản trị viên.',
                '• Tính khả dụng và Tương thích: Giao diện chuẩn Responsive Design co giãn mượt mà trên mọi thiết bị (máy tính để bàn, laptop, máy tính bảng và điện thoại thông minh).',
                '• Tính toàn vẹn dữ liệu: Thiết kế CSDL quan hệ chuẩn hóa 3NF, ràng buộc toàn vẹn khóa ngoại (Foreign Keys ON DELETE / ON UPDATE RESTRICT/CASCADE) đảm bảo không phát sinh dữ liệu rác hay xung đột đơn hàng.'
            ]
        ],
        [
            'title' => '2.2. Các tác nhân sử dụng hệ thống',
            'paragraphs' => [
                'Hệ thống BongDa16h xác định 3 nhóm tác nhân chính (Actors) tương tác với hệ thống:',
                '• Khách vãng lai (Guest): Người dùng chưa đăng nhập, có quyền truy cập Trang chủ, tra cứu danh mục cụm sân, xem chi tiết sân bóng, tham khảo bảng giá, xem bản đồ vị trí sân và xem danh sách các bài đăng tìm đối bóng giao lưu.',
                '• Thành viên / Khách hàng (Member / Customer): Người dùng đã đăng ký và đăng nhập vào hệ thống. Sở hữu toàn bộ quyền của Khách vãng lai, đồng thời có quyền thực hiện đặt sân, chọn dịch vụ tiện ích, xem lịch sử các đơn đặt sân cá nhân, hủy đơn chờ duyệt, đăng tin tìm đối bóng giao lưu và chỉnh sửa hồ sơ tài khoản.',
                '• Quản trị viên (Admin): Người quản lý toàn bộ hệ sinh thái sân bóng. Có quyền đăng nhập vào trung tâm quản trị Admin Portal, xem thống kê doanh thu, quản lý danh mục sân bóng, cụm sân, loại sân, thư viện ảnh, duyệt đơn đặt sân, quản lý dịch vụ, theo dõi thanh toán, phân quyền người dùng và kiểm duyệt nội dung tin tìm đối.'
            ]
        ],
        [
            'title' => '2.3. Biểu đồ Use Case hệ thống',
            'paragraphs' => [
                'Để trực quan hóa các chức năng và mối liên hệ giữa các tác nhân với hệ thống, đồ án xây dựng các biểu đồ Use Case từ tổng quát đến phân rã chi tiết.'
            ],
            'diagrams' => [
                [
                    'file' => 'so_do_usecase_tong_quat.png',
                    'caption' => 'Hình 2.1: Biểu đồ Use Case tổng quát toàn hệ thống BongDa16h',
                    'desc' => 'Biểu đồ mô tả sự tương tác của 3 tác nhân chính: Khách vãng lai, Thành viên và Quản trị viên với các phân hệ chức năng tương ứng.'
                ],
                [
                    'file' => 'so_do_usecase_dat_san.png',
                    'caption' => 'Hình 2.2: Biểu đồ Use Case phân rã chức năng Đặt sân bóng',
                    'desc' => 'Biểu đồ chi tiết luồng Use Case Đặt sân bao gồm: Chọn sân -> Chọn ngày giờ -> Hệ thống kiểm tra trùng lịch (include) -> Chọn dịch vụ tiện ích (extend) -> Xác nhận đơn đặt.'
                ],
                [
                    'file' => 'so_do_usecase_tim_doi.png',
                    'caption' => 'Hình 2.3: Biểu đồ Use Case phân rã chức năng Tìm đối giao lưu',
                    'desc' => 'Biểu đồ chi tiết các thao tác tìm đối bóng: Xem danh sách đối -> Lọc theo khu vực/trình độ -> Kết nối qua điện thoại/Zalo -> Đăng tin tìm đối mới.'
                ],
                [
                    'file' => 'so_do_usecase_admin.png',
                    'caption' => 'Hình 2.4: Biểu đồ Use Case phân rã phân hệ Quản trị Admin',
                    'desc' => 'Biểu đồ chi tiết các quyền quản trị tối cao của Admin: Thống kê doanh thu, Quản lý sân, Duyệt đơn đặt sân, Quản lý dịch vụ, Khách hàng và Kiểm duyệt tin.'
                ]
            ]
        ],
        [
            'title' => '2.4. Đặc tả các chức năng chính',
            'paragraphs' => [
                'Dưới đây là bảng đặc tả chi tiết cho 3 ca sử dụng quan trọng nhất trong hệ thống:'
            ],
            'use_cases' => [
                [
                    'name' => 'Use Case: Đặt sân bóng đá trực tuyến',
                    'actor' => 'Thành viên (Khách hàng đã đăng nhập)',
                    'precondition' => 'Người dùng đã đăng nhập tài khoản thành công và đang xem trang chi tiết một sân bóng.',
                    'postcondition' => 'Đơn đặt sân mới được khởi tạo trong CSDL ở trạng thái "Chờ xác nhận" và khung giờ được đánh dấu giữ chỗ.',
                    'steps' => [
                        '1. Người dùng chọn ngày muốn đá và khung giờ bắt đầu, kết thúc.',
                        '2. Hệ thống gửi request AJAX ngầm kiểm tra xem khung giờ đó đã có ai đặt trên sân này chưa.',
                        '3. Nếu khung giờ đã kín, hệ thống báo lỗi đỏ và yêu cầu chọn giờ khác. Nếu còn trống, hệ thống cho phép tiếp tục.',
                        '4. Người dùng tích chọn các dịch vụ tiện ích cần thuê (nước suối, áo tập, bóng thi đấu...).',
                        '5. Hệ thống tự động tính tổng tiền tức thời và hiển thị tóm tắt đơn.',
                        '6. Người dùng chọn phương thức thanh toán và nhấn "Xác nhận đặt sân".',
                        '7. Hệ thống lưu đơn vào bảng dat_san và chi tiết dịch vụ vào chi_tiet_dich_vu, sau đó chuyển hướng sang trang chi tiết đơn.'
                    ]
                ],
                [
                    'name' => 'Use Case: Tìm kiếm và lọc sân bóng',
                    'actor' => 'Khách vãng lai, Thành viên',
                    'precondition' => 'Người dùng truy cập vào trang danh mục sân bóng (pages/san-bong.php).',
                    'postcondition' => 'Danh sách các sân bóng phù hợp với tiêu chí lọc được hiển thị trên màn hình.',
                    'steps' => [
                        '1. Người dùng nhập từ khóa tìm kiếm (tên sân, địa chỉ) hoặc chọn các bộ lọc (Cụm sân, Loại sân 5/7 người, Khoảng giá thuê).',
                        '2. Người dùng nhấn nút "Tìm kiếm" hoặc tương tác với bộ lọc.',
                        '3. Hệ thống tiếp nhận các tham số qua phương thức GET, xây dựng câu truy vấn SQL động với mệnh đề WHERE tương ứng.',
                        '4. Hệ thống truy vấn CSDL và trả về danh sách các sân bóng kèm ảnh đại diện, giá thuê, địa chỉ và nút đặt sân.',
                        '5. Nếu không tìm thấy sân thỏa mãn, hệ thống hiển thị thông báo thân thiện "Không tìm thấy sân bóng phù hợp".'
                    ]
                ],
                [
                    'name' => 'Use Case: Quản trị viên duyệt đơn đặt sân',
                    'actor' => 'Quản trị viên (Admin)',
                    'precondition' => 'Admin đã đăng nhập vào Admin Portal và truy cập mục Quản lý đơn đặt sân.',
                    'postcondition' => 'Trạng thái đơn hàng được cập nhật, hệ thống ghi nhận lịch thi đấu chính thức.',
                    'steps' => [
                        '1. Admin xem danh sách các đơn đặt sân đang ở trạng thái "Chờ xác nhận".',
                        '2. Admin nhấn "Xem chi tiết" để kiểm tra thông tin khách, khung giờ đá, dịch vụ gọi thêm và thông tin thanh toán tiền cọc.',
                        '3. Admin nhấn nút "Xác nhận đơn" (chuyển sang trạng thái "Đã xác nhận").',
                        '4. Hệ thống cập nhật trường trang_thai trong bảng dat_san thành "da_xac_nhan".',
                        '5. Trạng thái mới được phản ánh ngay trên trang Lịch sử đặt sân của khách hàng.'
                    ]
                ]
            ]
        ],
        [
            'title' => '2.5. Thiết kế cơ sở dữ liệu',
            'paragraphs' => [
                'Cơ sở dữ liệu của hệ thống BongDa16h được thiết kế chuẩn mực trên hệ quản trị MySQL / MariaDB, bao gồm 11 bảng dữ liệu quan hệ được chuẩn hóa ở dạng chuẩn 3NF (Third Normal Form) nhằm loại bỏ triệt để tình trạng dư thừa dữ liệu và đảm bảo tính toàn vẹn thông tin.',
                'Dưới đây là cấu trúc chi tiết của toàn bộ 11 bảng trong CSDL thực tế:'
            ],
            'tables' => [
                [
                    'name' => 'vai_tro',
                    'meaning' => 'Bảng phân quyền vai trò người dùng trong hệ thống (Admin, Nhân viên, Khách hàng)',
                    'columns' => [
                        ['col' => 'id', 'type' => 'INT(11) AUTO_INCREMENT', 'key' => 'PK', 'null' => 'NO', 'desc' => 'Mã định danh vai trò duy nhất'],
                        ['col' => 'ten_vai_tro', 'type' => 'VARCHAR(50)', 'key' => '', 'null' => 'NO', 'desc' => 'Tên vai trò (admin, nhan_vien, khach_hang)'],
                        ['col' => 'mo_ta', 'type' => 'VARCHAR(255)', 'key' => '', 'null' => 'YES', 'desc' => 'Mô tả quyền hạn của vai trò']
                    ]
                ],
                [
                    'name' => 'nguoi_dung',
                    'meaning' => 'Bảng lưu trữ thông tin tài khoản người dùng và quản trị viên',
                    'columns' => [
                        ['col' => 'id', 'type' => 'INT(11) AUTO_INCREMENT', 'key' => 'PK', 'null' => 'NO', 'desc' => 'Mã định danh người dùng duy nhất'],
                        ['col' => 'vai_tro_id', 'type' => 'INT(11)', 'key' => 'FK', 'null' => 'NO', 'desc' => 'Khóa ngoại tham chiếu vai_tro(id)'],
                        ['col' => 'ho_ten', 'type' => 'VARCHAR(100)', 'key' => '', 'null' => 'NO', 'desc' => 'Họ và tên người dùng'],
                        ['col' => 'so_dien_thoai', 'type' => 'VARCHAR(15)', 'key' => 'UNIQUE', 'null' => 'NO', 'desc' => 'Số điện thoại đăng nhập, không trùng lặp'],
                        ['col' => 'email', 'type' => 'VARCHAR(100)', 'key' => 'UNIQUE', 'null' => 'YES', 'desc' => 'Địa chỉ email'],
                        ['col' => 'mat_khau', 'type' => 'VARCHAR(255)', 'key' => '', 'null' => 'NO', 'desc' => 'Mật khẩu băm mã hóa một chiều BCrypt'],
                        ['col' => 'dia_chi', 'type' => 'VARCHAR(255)', 'key' => '', 'null' => 'YES', 'desc' => 'Địa chỉ cư trú'],
                        ['col' => 'anh_dai_dien', 'type' => 'VARCHAR(255)', 'key' => '', 'null' => 'YES', 'desc' => 'Đường dẫn ảnh đại diện avatar'],
                        ['col' => 'trang_thai', 'type' => 'TINYINT(1)', 'key' => '', 'null' => 'NO', 'desc' => 'Trạng thái hoạt động (1: Hoạt động, 0: Khóa)'],
                        ['col' => 'ngay_tao', 'type' => 'DATETIME', 'key' => '', 'null' => 'NO', 'desc' => 'Thời điểm đăng ký tài khoản']
                    ]
                ],
                [
                    'name' => 'loai_san',
                    'meaning' => 'Bảng phân loại quy mô kích thước sân bóng (Sân 5 người, Sân 7 người, Sân 11 người)',
                    'columns' => [
                        ['col' => 'id', 'type' => 'INT(11) AUTO_INCREMENT', 'key' => 'PK', 'null' => 'NO', 'desc' => 'Mã định danh loại sân duy nhất'],
                        ['col' => 'ten_loai', 'type' => 'VARCHAR(50)', 'key' => '', 'null' => 'NO', 'desc' => 'Tên loại sân (Sân 5 người, Sân 7 người...)'],
                        ['col' => 'so_nguoi_toi_da', 'type' => 'INT(11)', 'key' => '', 'null' => 'NO', 'desc' => 'Số cầu thủ quy định mỗi đội thi đấu'],
                        ['col' => 'mo_ta', 'type' => 'TEXT', 'key' => '', 'null' => 'YES', 'desc' => 'Mô tả kích thước chuẩn và quy cách sân'],
                        ['col' => 'gia_co_ban', 'type' => 'DECIMAL(10,2)', 'key' => '', 'null' => 'NO', 'desc' => 'Mức giá thuê sàn tham chiếu']
                    ]
                ],
                [
                    'name' => 'cum_san',
                    'meaning' => 'Bảng lưu trữ thông tin các tổ hợp cụm sân thể thao trên địa bàn',
                    'columns' => [
                        ['col' => 'id', 'type' => 'INT(11) AUTO_INCREMENT', 'key' => 'PK', 'null' => 'NO', 'desc' => 'Mã định danh cụm sân duy nhất'],
                        ['col' => 'ten_cum_san', 'type' => 'VARCHAR(150)', 'key' => '', 'null' => 'NO', 'desc' => 'Tên tổ hợp cụm sân thể thao'],
                        ['col' => 'dia_chi', 'type' => 'VARCHAR(255)', 'key' => '', 'null' => 'NO', 'desc' => 'Địa chỉ cụ thể của cụm sân'],
                        ['col' => 'so_dien_thoai', 'type' => 'VARCHAR(20)', 'key' => '', 'null' => 'YES', 'desc' => 'Hotline liên hệ của cụm sân'],
                        ['col' => 'gio_mo_cua', 'type' => 'TIME', 'key' => '', 'null' => 'NO', 'desc' => 'Giờ bắt đầu đón khách (ví dụ 06:00)'],
                        ['col' => 'gio_dong_cua', 'type' => 'TIME', 'key' => '', 'null' => 'NO', 'desc' => 'Giờ kết thúc hoạt động (ví dụ 23:00)'],
                        ['col' => 'toa_do_lat', 'type' => 'DECIMAL(10,7)', 'key' => '', 'null' => 'YES', 'desc' => 'Vĩ độ địa lý GPS'],
                        ['col' => 'toa_do_lng', 'type' => 'DECIMAL(10,7)', 'key' => '', 'null' => 'YES', 'desc' => 'Kinh độ địa lý GPS'],
                        ['col' => 'ban_do_iframe', 'type' => 'TEXT', 'key' => '', 'null' => 'YES', 'desc' => 'Mã nhúng iframe Google Maps vệ tinh']
                    ]
                ],
                [
                    'name' => 'san_bong',
                    'meaning' => 'Bảng lưu trữ thông tin chi tiết từng sân bóng cỏ nhân tạo cụ thể',
                    'columns' => [
                        ['col' => 'id', 'type' => 'INT(11) AUTO_INCREMENT', 'key' => 'PK', 'null' => 'NO', 'desc' => 'Mã định danh sân bóng duy nhất'],
                        ['col' => 'cum_san_id', 'type' => 'INT(11)', 'key' => 'FK', 'null' => 'NO', 'desc' => 'Khóa ngoại tham chiếu cum_san(id)'],
                        ['col' => 'loai_san_id', 'type' => 'INT(11)', 'key' => 'FK', 'null' => 'NO', 'desc' => 'Khóa ngoại tham chiếu loai_san(id)'],
                        ['col' => 'ten_san', 'type' => 'VARCHAR(100)', 'key' => '', 'null' => 'NO', 'desc' => 'Tên sân bóng (ví dụ: Sân 1 (sân 7))'],
                        ['col' => 'gia_thue_gio', 'type' => 'DECIMAL(10,2)', 'key' => '', 'null' => 'NO', 'desc' => 'Đơn giá thuê sân 1 giờ (VNĐ/h)'],
                        ['col' => 'hinh_anh', 'type' => 'VARCHAR(255)', 'key' => '', 'null' => 'YES', 'desc' => 'Đường dẫn ảnh đại diện chính của sân'],
                        ['col' => 'mo_ta', 'type' => 'TEXT', 'key' => '', 'null' => 'YES', 'desc' => 'Mô tả chi tiết mặt cỏ nhân tạo, dàn đèn'],
                        ['col' => 'trang_thai', 'type' => 'ENUM', 'key' => '', 'null' => 'NO', 'desc' => 'Trạng thái (hoat_dong, bao_tri, ngung_hoat_dong)']
                    ]
                ],
                [
                    'name' => 'hinh_anh_san',
                    'meaning' => 'Bảng lưu trữ bộ sưu tập nhiều ảnh thực tế cho từng sân bóng',
                    'columns' => [
                        ['col' => 'id', 'type' => 'INT(11) AUTO_INCREMENT', 'key' => 'PK', 'null' => 'NO', 'desc' => 'Mã định danh ảnh duy nhất'],
                        ['col' => 'san_bong_id', 'type' => 'INT(11)', 'key' => 'FK', 'null' => 'NO', 'desc' => 'Khóa ngoại tham chiếu san_bong(id)'],
                        ['col' => 'duong_dan_anh', 'type' => 'VARCHAR(255)', 'key' => '', 'null' => 'NO', 'desc' => 'Đường dẫn file ảnh trong uploads/san_bong'],
                        ['col' => 'la_anh_chinh', 'type' => 'TINYINT(1)', 'key' => '', 'null' => 'NO', 'desc' => 'Cờ đánh dấu ảnh đại diện chính (1: Có, 0: Không)']
                    ]
                ],
                [
                    'name' => 'dich_vu',
                    'meaning' => 'Bảng danh mục các dịch vụ tiện ích phục vụ thi đấu (nước uống, áo, trọng tài)',
                    'columns' => [
                        ['col' => 'id', 'type' => 'INT(11) AUTO_INCREMENT', 'key' => 'PK', 'null' => 'NO', 'desc' => 'Mã định danh dịch vụ duy nhất'],
                        ['col' => 'ten_dich_vu', 'type' => 'VARCHAR(100)', 'key' => '', 'null' => 'NO', 'desc' => 'Tên dịch vụ (Nước suối, Redbull, Áo pitch...)'],
                        ['col' => 'don_gia', 'type' => 'DECIMAL(10,2)', 'key' => '', 'null' => 'NO', 'desc' => 'Đơn giá dịch vụ tiện ích'],
                        ['col' => 'don_vi_tinh', 'type' => 'VARCHAR(20)', 'key' => '', 'null' => 'NO', 'desc' => 'Đơn vị tính (chai, lon, bộ, trận)'],
                        ['col' => 'trang_thai', 'type' => 'TINYINT(1)', 'key' => '', 'null' => 'NO', 'desc' => 'Trạng thái cung cấp (1: Đang bán, 0: Ngừng)']
                    ]
                ],
                [
                    'name' => 'dat_san',
                    'meaning' => 'Bảng cốt lõi lưu trữ toàn bộ các đơn đặt sân bóng và lịch thi đấu',
                    'columns' => [
                        ['col' => 'id', 'type' => 'INT(11) AUTO_INCREMENT', 'key' => 'PK', 'null' => 'NO', 'desc' => 'Mã định danh đơn đặt sân duy nhất'],
                        ['col' => 'nguoi_dung_id', 'type' => 'INT(11)', 'key' => 'FK', 'null' => 'NO', 'desc' => 'Khóa ngoại tham chiếu nguoi_dung(id)'],
                        ['col' => 'san_bong_id', 'type' => 'INT(11)', 'key' => 'FK', 'null' => 'NO', 'desc' => 'Khóa ngoại tham chiếu san_bong(id)'],
                        ['col' => 'ngay_dat_san', 'type' => 'DATE', 'key' => '', 'null' => 'NO', 'desc' => 'Ngày khách hàng sẽ đến thi đấu'],
                        ['col' => 'gio_bat_dau', 'type' => 'TIME', 'key' => '', 'null' => 'NO', 'desc' => 'Khung giờ bắt đầu trận đấu'],
                        ['col' => 'gio_ket_thuc', 'type' => 'TIME', 'key' => '', 'null' => 'NO', 'desc' => 'Khung giờ kết thúc trận đấu'],
                        ['col' => 'tong_tien_san', 'type' => 'DECIMAL(10,2)', 'key' => '', 'null' => 'NO', 'desc' => 'Tiền thuê sân bóng theo số giờ thi đấu'],
                        ['col' => 'tong_tien_dich_vu', 'type' => 'DECIMAL(10,2)', 'key' => '', 'null' => 'NO', 'desc' => 'Tổng tiền các dịch vụ đi kèm'],
                        ['col' => 'tong_tien', 'type' => 'DECIMAL(10,2)', 'key' => '', 'null' => 'NO', 'desc' => 'Tổng tiền toàn bộ đơn hàng (Sân + Dịch vụ)'],
                        ['col' => 'trang_thai', 'type' => 'ENUM', 'key' => '', 'null' => 'NO', 'desc' => 'Trạng thái (cho_xac_nhan, da_xac_nhan, hoan_thanh, da_huy)'],
                        ['col' => 'ghi_chu', 'type' => 'TEXT', 'key' => '', 'null' => 'YES', 'desc' => 'Ghi chú thêm của khách khi đặt sân'],
                        ['col' => 'ngay_tao', 'type' => 'DATETIME', 'key' => '', 'null' => 'NO', 'desc' => 'Thời điểm đơn hàng được khởi tạo']
                    ]
                ],
                [
                    'name' => 'chi_tiet_dich_vu',
                    'meaning' => 'Bảng liên kết lưu trữ chi tiết dịch vụ và số lượng gọi kèm của từng đơn đặt sân',
                    'columns' => [
                        ['col' => 'id', 'type' => 'INT(11) AUTO_INCREMENT', 'key' => 'PK', 'null' => 'NO', 'desc' => 'Mã định danh duy nhất'],
                        ['col' => 'dat_san_id', 'type' => 'INT(11)', 'key' => 'FK', 'null' => 'NO', 'desc' => 'Khóa ngoại tham chiếu dat_san(id)'],
                        ['col' => 'dich_vu_id', 'type' => 'INT(11)', 'key' => 'FK', 'null' => 'NO', 'desc' => 'Khóa ngoại tham chiếu dich_vu(id)'],
                        ['col' => 'so_luong', 'type' => 'INT(11)', 'key' => '', 'null' => 'NO', 'desc' => 'Số lượng tiện ích đã gọi'],
                        ['col' => 'don_gia', 'type' => 'DECIMAL(10,2)', 'key' => '', 'null' => 'NO', 'desc' => 'Đơn giá thời điểm đặt dịch vụ'],
                        ['col' => 'thanh_tien', 'type' => 'DECIMAL(10,2)', 'key' => '', 'null' => 'NO', 'desc' => 'Thành tiền (Số lượng x Đơn giá)']
                    ]
                ],
                [
                    'name' => 'thanh_toan',
                    'meaning' => 'Bảng lưu trữ thông tin giao dịch thanh toán và đối soát hóa đơn',
                    'columns' => [
                        ['col' => 'id', 'type' => 'INT(11) AUTO_INCREMENT', 'key' => 'PK', 'null' => 'NO', 'desc' => 'Mã giao dịch duy nhất'],
                        ['col' => 'dat_san_id', 'type' => 'INT(11)', 'key' => 'FK', 'null' => 'NO', 'desc' => 'Khóa ngoại tham chiếu dat_san(id)'],
                        ['col' => 'phuong_thuc', 'type' => 'ENUM', 'key' => '', 'null' => 'NO', 'desc' => 'Phương thức (tien_mat, chuyen_khoan, momo, vnpay)'],
                        ['col' => 'so_tien', 'type' => 'DECIMAL(10,2)', 'key' => '', 'null' => 'NO', 'desc' => 'Số tiền thực tế đã giao dịch'],
                        ['col' => 'ma_giao_dich', 'type' => 'VARCHAR(100)', 'key' => '', 'null' => 'YES', 'desc' => 'Mã tham chiếu ngân hàng VietQR/Momo'],
                        ['col' => 'trang_thai', 'type' => 'ENUM', 'key' => '', 'null' => 'NO', 'desc' => 'Trạng thái (chua_thanh_toan, da_coc, da_thanh_toan)'],
                        ['col' => 'ngay_thanh_toan', 'type' => 'DATETIME', 'key' => '', 'null' => 'YES', 'desc' => 'Thời điểm giao dịch thành công']
                    ]
                ],
                [
                    'name' => 'tim_doi_bong',
                    'meaning' => 'Bảng lưu trữ bài đăng tìm đối thủ bóng đá giao lưu thể thao xung quanh sân',
                    'columns' => [
                        ['col' => 'id', 'type' => 'INT(11) AUTO_INCREMENT', 'key' => 'PK', 'null' => 'NO', 'desc' => 'Mã định danh tin tìm đối duy nhất'],
                        ['col' => 'nguoi_dung_id', 'type' => 'INT(11)', 'key' => 'FK', 'null' => 'NO', 'desc' => 'Khóa ngoại tham chiếu nguoi_dung(id)'],
                        ['col' => 'ten_doi', 'type' => 'VARCHAR(100)', 'key' => '', 'null' => 'NO', 'desc' => 'Tên câu lạc bộ / Đội bóng tìm đối'],
                        ['col' => 'loai_san_id', 'type' => 'INT(11)', 'key' => 'FK', 'null' => 'NO', 'desc' => 'Khóa ngoại tham chiếu loai_san(id) (sân 5 hay sân 7)'],
                        ['col' => 'khu_vuc', 'type' => 'VARCHAR(150)', 'key' => '', 'null' => 'NO', 'desc' => 'Khu vực muốn đá (Quanh sân KT3, Hưng Dũng...)'],
                        ['col' => 'ngay_da', 'type' => 'DATE', 'key' => '', 'null' => 'NO', 'desc' => 'Ngày dự kiến thi đấu'],
                        ['col' => 'gio_da', 'type' => 'TIME', 'key' => '', 'null' => 'NO', 'desc' => 'Giờ dự kiến lăn bóng'],
                        ['col' => 'trinh_do', 'type' => 'ENUM', 'key' => '', 'null' => 'NO', 'desc' => 'Trình độ (giao_luu, phong_trao, trung_binh, kha)'],
                        ['col' => 'so_dien_thoai', 'type' => 'VARCHAR(20)', 'key' => '', 'null' => 'NO', 'desc' => 'Số điện thoại liên hệ cáp kèo'],
                        ['col' => 'ghi_chu', 'type' => 'TEXT', 'key' => '', 'null' => 'YES', 'desc' => 'Kèo giao lưu (tiền sân 5-5, chia nước giải khát...)'],
                        ['col' => 'trang_thai', 'type' => 'ENUM', 'key' => '', 'null' => 'NO', 'desc' => 'Trạng thái tin (dang_tim, da_co_doi, het_han)']
                    ]
                ]
            ]
        ],
        [
            'title' => '2.6. Mối quan hệ giữa các bảng trong cơ sở dữ liệu (Sơ đồ ERD)',
            'paragraphs' => [
                'Các bảng trong CSDL BongDa16h được liên kết chặt chẽ thông qua hệ thống khóa chính (PK) và khóa ngoại (FK):',
                '• Bảng vai_tro liên kết 1-N với nguoi_dung: Một vai trò áp dụng cho nhiều tài khoản người dùng.',
                '• Bảng cum_san liên kết 1-N với san_bong: Một cụm sân quản lý nhiều sân bóng cụ thể.',
                '• Bảng loai_san liên kết 1-N với san_bong: Một loại quy cách sân áp dụng cho nhiều sân bóng thực tế.',
                '• Bảng san_bong liên kết 1-N với hinh_anh_san: Một sân bóng sở hữu nhiều hình ảnh minh họa chi tiết.',
                '• Bảng nguoi_dung và san_bong cùng liên kết 1-N tới bảng trung tâm dat_san: Một người dùng có thể tạo nhiều đơn đặt; một sân bóng tiếp nhận nhiều đơn đặt theo các khung giờ khác nhau.',
                '• Bảng dat_san liên kết 1-N với chi_tiet_dich_vu: Một đơn đặt có thể gọi kèm nhiều dịch vụ giải khát tiện ích; mỗi dòng dịch vụ tham chiếu tới bảng dich_vu.',
                '• Bảng dat_san liên kết 1-1 với thanh_toan: Mỗi đơn đặt sân gắn liền với một bản ghi hóa đơn và trạng thái thanh toán.',
                '• Bảng nguoi_dung và loai_san liên kết 1-N tới tim_doi_bong: Phục vụ tính năng đăng tin kết nối tìm đối giao lưu thể thao.'
            ],
            'diagrams' => [
                [
                    'file' => 'so_do_erd_database.png',
                    'caption' => 'Hình 2.5: Sơ đồ mối quan hệ thực thể (ERD) cơ sở dữ liệu hệ thống BongDa16h',
                    'desc' => 'Sơ đồ ERD trực quan hóa 11 bảng dữ liệu, khóa chính, khóa ngoại và các mối quan hệ 1-N, 1-1 trong hệ thống.'
                ]
            ]
        ],
        [
            'title' => '2.7. Sơ đồ hoạt động và sơ đồ tuần tự quan trọng',
            'paragraphs' => [
                'Để hoàn thiện thiết kế kiến trúc và giải thuật nghiệp vụ cốt lõi, hệ thống xây dựng Sơ đồ kiến trúc 3 tầng và Sơ đồ quy trình nghiệp vụ đặt sân chống trùng lịch:',
                'Kiến trúc hệ thống 3 tầng (3-Tier Architecture):',
                '• Tầng giao diện người dùng (Presentation Layer): Trình duyệt người dùng gửi yêu cầu HTTP/HTTPS, hiển thị giao diện HTML5/CSS3/Bootstrap 5 và thực thi JavaScript AJAX phía Client.',
                '• Tầng nghiệp vụ xử lý (Business Logic Layer): Máy chủ Web Server Apache tiếp nhận request, PHP Router điều hướng, xử lý các nghiệp vụ (xác thực Session, kiểm tra slot trống, tính tổng tiền, mã hóa BCrypt).',
                '• Tầng truy cập dữ liệu (Data Access Layer): Lớp PDO tương tác an toàn với máy chủ MySQL Database Server thông qua SQL Prepared Statements.',
                'Giải thuật ngăn chặn xung đột khung giờ thi đấu (Slot Conflict Prevention):',
                'Khi người dùng chọn ngày D, giờ bắt đầu T_start và giờ kết thúc T_end cho sân S, hệ thống kích hoạt truy vấn kiểm tra sự trùng lặp thời gian trong CSDL:',
                'SELECT COUNT(*) FROM dat_san WHERE san_bong_id = :san_id AND ngay_dat_san = :ngay AND trang_thai != "da_huy" AND ((gio_bat_dau < :t_end) AND (gio_ket_thuc > :t_start))',
                'Nếu COUNT(*) > 0 nghĩa là đã tồn tại ít nhất một đơn đặt hợp lệ giao thoa với khung giờ khách đang chọn. Hệ thống lập tức trả về tín hiệu Conflict, khóa nút xác nhận và hiển thị cảnh báo đỏ trên giao diện người dùng. Ngược lại, nếu COUNT(*) = 0, khung giờ hoàn toàn hợp lệ và an toàn để tiến hành đặt sân.'
            ],
            'diagrams' => [
                [
                    'file' => 'so_do_kien_truc_he_thong.png',
                    'caption' => 'Hình 2.6: Sơ đồ kiến trúc hệ thống 3 tầng (3-Tier Architecture)',
                    'desc' => 'Mô hình 3 tầng: Client Presentation -> Apache/PHP Business Logic -> MySQL Data Access.'
                ],
                [
                    'file' => 'so_do_quy_trinh_dat_san.png',
                    'caption' => 'Hình 2.7: Sơ đồ quy trình nghiệp vụ đặt sân và kiểm tra xung đột khung giờ',
                    'desc' => 'Sơ đồ luồng hoạt động từ khâu chọn sân, kiểm tra slot qua AJAX đến xác nhận đơn và lưu trữ CSDL.'
                ]
            ]
        ]
    ]
];

file_put_contents(__DIR__ . '/content_p2_ch2.json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo "Successfully created content_p2_ch2.json (" . strlen(json_encode($data)) . " bytes)\n";

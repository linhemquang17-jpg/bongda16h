<?php
// make_content_p3.php - Chuong 3: Xay dung va trien khai website
$data = [
    'title' => 'CHƯƠNG 3: XÂY DỰNG VÀ TRIỂN KHAI WEBSITE',
    'sections' => [
        [
            'title' => '3.1. Giới thiệu môi trường phát triển',
            'paragraphs' => [
                'Hệ thống website BongDa16h được phát triển và kiểm thử thực tế trên nền tảng máy chủ phát triển cục bộ (Local Development Server) với các thông số cấu hình chuẩn mực:',
                '• Hệ điều hành máy chủ phát triển: Microsoft Windows 11 Pro 64-bit.',
                '• Gói giải pháp phần mềm máy chủ: XAMPP Control Panel phiên bản 3.3.0.',
                '• Máy chủ Web (Web Server): Apache HTTP Server 2.4.58 (Win64) lắng nghe cổng tiêu chuẩn 80.',
                '• Ngôn ngữ kịch bản Backend: PHP phiên bản 8.2.12 với các extension cốt lõi được kích hoạt: pdo_mysql, mbstring, openssl, gd, curl, json.',
                '• Hệ quản trị cơ sở dữ liệu: MariaDB / MySQL 10.4.32 lắng nghe cổng 3306 với cấu hình bảng mã utf8mb4_unicode_ci.',
                '• Môi trường tích hợp phát triển (IDE): Visual Studio Code kết hợp các công cụ hỗ trợ lập trình PHP Intelephense, Git Lens, HTML CSS Support.',
                '• Trình duyệt kiểm thử giao diện: Google Chrome phiên bản mới nhất, Microsoft Edge kết hợp công cụ DevTools kiểm tra tính tương thích Responsive.'
            ]
        ],
        [
            'title' => '3.2. Công nghệ và ngôn ngữ lập trình',
            'paragraphs' => [
                'Hệ thống BongDa16h áp dụng mô hình tổ chức mã nguồn rõ ràng, phân tách mạch lạc giữa tầng cấu hình, tầng xử lý nghiệp vụ và tầng giao diện:',
                '• Cấu trúc thư mục hệ thống:',
                '  - /config: Chứa file database.php thực hiện kết nối cơ sở dữ liệu bằng đối tượng PDO an toàn.',
                '  - /includes: Chứa các thành phần giao diện dùng chung (header.php, footer.php, navbar.php, auth_check.php, functions.php).',
                '  - /pages: Chứa các trang giao diện chức năng dành cho khách hàng (san-bong.php, chi-tiet-san.php, dat-san.php, cum-san.php, tim-doi-bong.php, lich-su-dat-san.php, tai-khoan.php).',
                '  - /actions: Chứa các script tiếp nhận và xử lý dữ liệu biểu mẫu (process_login.php, process_register.php, process_dat_san.php, process_tim_doi.php, ajax_check_slot.php).',
                '  - /admin: Toàn bộ phân hệ quản trị tập trung (index.php, san-bong.php, don-dat-san.php, dich-vu.php, nguoi-dung.php, thanh-toan.php, tim-doi.php, hinh-anh.php).',
                '  - /assets: Tài nguyên tĩnh gồm stylesheet CSS, script JavaScript, hình ảnh giao diện, biểu tượng FontAwesome.',
                '  - /uploads: Thư mục lưu trữ hình ảnh tải lên của sân bóng, hình ảnh đại diện và bài đăng tìm đối.',
                '• Kỹ thuật kết nối an toàn với PDO: Sử dụng chuỗi DSN kết nối với các thiết lập ATTR_ERRMODE => ERRMODE_EXCEPTION và ATTR_DEFAULT_FETCH_MODE => FETCH_ASSOC. Tuyệt đối không nối chuỗi dữ liệu đầu vào vào câu lệnh SQL mà truyền qua các tham số liên kết bindParam()/execute() để ngăn chặn triệt để nguy cơ tấn công SQL Injection.'
            ]
        ],
        [
            'title' => '3.3. Xây dựng giao diện người dùng',
            'paragraphs' => [
                'Giao diện Front-end của BongDa16h được thiết kế theo phong cách hiện đại, đậm chất thể thao với gam màu chủ đạo xanh lá cây (màu mặt cỏ sân bóng) kết hợp màu trắng và xám tinh tế. Thanh điều hướng Header luôn ghim cố định ở đầu trang giúp người dùng dễ dàng chuyển đổi qua lại giữa các chuyên mục.',
                'Trang chủ (index.php) được trang bị banner lớn (Hero Banner) với khẩu hiệu mạnh mẽ, thanh tìm kiếm nhanh tích hợp trực tiếp trên banner cho phép khách chọn nhanh Cụm sân, Loại sân và bấm "Tìm sân ngay". Phía dưới là danh mục các sân bóng đá nổi bật, giới thiệu tổ hợp cụm sân và quy trình 4 bước đặt sân trực quan.'
            ],
            'images' => [
                [
                    'file' => '01_trang_chu.png',
                    'caption' => 'Hình 3.1: Giao diện Trang chủ website BongDa16h với Hero Banner và khối tìm kiếm nhanh',
                    'desc' => 'Trang chủ hiển thị thanh menu chính, banner thể thao cuốn hút, khối tìm kiếm sân nhanh và danh sách các sân bóng nổi bật.'
                ]
            ]
        ],
        [
            'title' => '3.4. Chức năng đăng ký, đăng nhập và bảo mật tài khoản',
            'paragraphs' => [
                'Website cung cấp hệ thống xác thực người dùng an toàn, tiện lợi và chặt chẽ:',
                '• Đăng ký tài khoản (pages/dang-ky.php): Khách hàng điền thông tin Họ tên, Số điện thoại, Email, Mật khẩu và Xác nhận mật khẩu. Hệ thống kiểm tra tính hợp lệ của định dạng số điện thoại (10 chữ số), kiểm tra sự trùng lặp số điện thoại trong bảng nguoi_dung. Mật khẩu được mã hóa an toàn bằng hàm password_hash(PASSWORD_BCRYPT) trước khi ghi vào CSDL.',
                '• Đăng nhập (pages/dang-nhap.php): Hỗ trợ khách hàng đăng nhập linh hoạt bằng Số điện thoại hoặc Email kết hợp Mật khẩu. Hệ thống truy vấn tài khoản, sử dụng hàm password_verify() để so khớp mật khẩu đã băm. Khi đăng nhập thành công, hệ thống khởi tạo Session lưu trữ định danh, họ tên và vai trò người dùng, tự động điều hướng sang trang trước đó hoặc trang chủ.'
            ],
            'images' => [
                [
                    'file' => '02_dang_nhap.png',
                    'caption' => 'Hình 3.2: Giao diện Đăng nhập hệ thống (hỗ trợ Số điện thoại hoặc Email)',
                    'desc' => 'Form đăng nhập gọn gàng, có thông báo lỗi khi nhập sai thông tin và liên kết chuyển hướng sang đăng ký.'
                ],
                [
                    'file' => '03_dang_ky.png',
                    'caption' => 'Hình 3.3: Giao diện Đăng ký tài khoản thành viên mới',
                    'desc' => 'Form đăng ký với đầy đủ các trường thông tin xác thực, có kiểm tra mật khẩu trùng khớp phía Client.'
                ]
            ]
        ],
        [
            'title' => '3.5. Chức năng xem danh sách sân bóng và bộ lọc đa tiêu chí',
            'paragraphs' => [
                'Trang danh mục sân bóng (pages/san-bong.php) hiển thị toàn bộ hệ sinh thái sân bóng của các cụm sân trong hệ thống dưới dạng thẻ (Card) trực quan. Mỗi thẻ hiển thị ảnh đại diện sắc nét, tên sân, loại sân (5 người / 7 người), địa chỉ cụm sân, mức giá thuê 1 giờ và nút "Đặt sân ngay" kèm nút "Xem chi tiết".',
                'Hệ thống cung cấp bộ lọc thông minh đa tiêu chí: Lọc theo Cụm sân (ví dụ Cụm sân KT3, Cụm sân Hưng Dũng...), Lọc theo Loại sân (Sân 5 người, Sân 7 người, Sân 11 người), Lọc theo Mức giá thuê và Tìm kiếm theo từ khóa. Khách hàng có thể dễ dàng thu hẹp phạm vi tìm kiếm chỉ trong tích tắc.'
            ],
            'images' => [
                [
                    'file' => '04_danh_sach_san_bong.png',
                    'caption' => 'Hình 3.4: Giao diện Danh mục sân bóng với bộ lọc đa tiêu chí',
                    'desc' => 'Danh sách các sân bóng được sắp xếp khoa học kèm bộ lọc theo cụm sân, kích thước sân và khoảng giá thuê.'
                ]
            ]
        ],
        [
            'title' => '3.6. Chức năng xem thông tin, thư viện ảnh, giá thuê và bản đồ Google Maps',
            'paragraphs' => [
                'Trang chi tiết sân bóng (pages/chi-tiet-san.php) cung cấp cái nhìn toàn diện về sân trước khi khách quyết định đặt sân:',
                '• Thư viện ảnh chụp thực tế: Người dùng có thể bấm xem các góc ảnh chụp mặt cỏ, khung thành và dàn đèn chiếu sáng được tải lên từ bảng hinh_anh_san.',
                '• Thông tin thông số kỹ thuật: Quy cách loại sân (5 người hay 7 người), tình trạng mặt cỏ nhân tạo, đơn giá thuê mỗi giờ, chính sách đặt cọc và hủy sân.',
                '• Khung nhúng bản đồ vệ tinh Google Maps: Tích hợp iframe Google Maps tương tác thực tế, cho phép người dùng phóng to, thu nhỏ và bấm nút "Chỉ đường" để ứng dụng Google Maps trên điện thoại dẫn đường trực tiếp tới vị trí sân.'
            ],
            'images' => [
                [
                    'file' => '05_chi_tiet_san_bong.png',
                    'caption' => 'Hình 3.5: Giao diện Xem chi tiết sân bóng, thư viện ảnh và thông tin cơ sở vật chất',
                    'desc' => 'Chi tiết một sân bóng cỏ nhân tạo với thư viện ảnh, giá niêm yết theo giờ và nút đặt sân trực tuyến.'
                ],
                [
                    'file' => '06_thong_tin_gia_dia_chi_map.png',
                    'caption' => 'Hình 3.6: Tích hợp khung bản đồ vệ tinh Google Maps tương tác và địa chỉ cụm sân',
                    'desc' => 'Bản đồ Google Maps định vị chính xác vị trí cụm sân giúp khách hàng dễ dàng tra cứu đường đi.'
                ]
            ]
        ],
        [
            'title' => '3.7. Chức năng đặt sân bóng đá 5 người và sân bóng 7 người',
            'paragraphs' => [
                'Hệ thống BongDa16h hỗ trợ chuyên biệt hai loại sân bóng mini phổ biến nhất hiện nay là Sân 5 người và Sân 7 người:',
                '• Đặt sân bóng đá 5 người (ví dụ Sân ID 3 - Sân 3 cụm KT3 Nguyễn Viết Xuân): Thích hợp cho các trận đấu bóng đá phủi quy mô nhỏ từ 10 đến 14 người, mức giá thuê 250.000 đ/h.',
                '• Đặt sân bóng đá 7 người (ví dụ Sân ID 1 - Sân 1 cụm KT3 Nguyễn Viết Xuân): Thích hợp cho các giải đấu phong trào, đội hình 14 đến 20 cầu thủ với diện tích mặt sân rộng hơn, mức giá thuê 350.000 đ/h.',
                'Giao diện đặt sân (pages/dat-san.php) tự động tải thông tin loại sân, đơn giá chuẩn tương ứng và thiết lập công thức tính tiền sân tự động dựa vào khoảng thời gian đá.'
            ],
            'images' => [
                [
                    'file' => '07_dat_san_5_nguoi.png',
                    'caption' => 'Hình 3.7: Giao diện Đặt sân bóng đá 5 người (giá niêm yết 250.000 đ/h)',
                    'desc' => 'Form đặt sân chuyên dụng cho sân mini 5 người với thông tin sân và bảng chọn thời gian.'
                ],
                [
                    'file' => '08_dat_san_7_nguoi.png',
                    'caption' => 'Hình 3.8: Giao diện Đặt sân bóng đá 7 người (giá niêm yết 350.000 đ/h)',
                    'desc' => 'Form đặt sân tiêu chuẩn 7 người với các tùy chọn dịch vụ đi kèm và tính toán chi phí linh hoạt.'
                ]
            ]
        ],
        [
            'title' => '3.8. Chức năng chọn ngày giờ, kiểm tra xung đột khung giờ và dịch vụ đi kèm',
            'paragraphs' => [
                'Đây là chức năng quan trọng và phức tạp nhất trong hệ thống, đảm bảo 100% không xảy ra tình trạng chồng lịch giữa các đội:',
                '• Chọn ngày thi đấu và khung giờ: Khách hàng chọn ngày (chặn không cho chọn ngày trong quá khứ) và chọn giờ bắt đầu, giờ kết thúc (bước nhảy tối thiểu 30 hoặc 60 phút).',
                '• Kiểm tra slot trống tức thời bằng AJAX: Mỗi khi khách thay đổi giờ, JavaScript gửi yêu cầu ngầm tới actions/ajax_check_slot.php. Script kiểm tra bảng dat_san xem có đơn nào trùng thời gian trên cùng sân này hay không. Nếu trùng, giao diện hiển thị cảnh báo đỏ và khóa nút đặt sân. Nếu còn trống, giao diện hiển thị thông báo xanh "Khung giờ khả dụng!".',
                '• Tích chọn dịch vụ tiện ích đi kèm: Danh sách các dịch vụ (Nước khoáng, Nước tăng lực, Áo bít tập, Bóng thi đấu, Trọng tài) hiển thị kèm giá và ô nhập số lượng. Khi người dùng tăng giảm số lượng, JavaScript tự động tính lại tổng tiền đơn hàng ngay trên màn hình.'
            ],
            'images' => [
                [
                    'file' => '09_chon_ngay_gio_dat_san.png',
                    'caption' => 'Hình 3.9: Kiểm tra xung đột thời gian bằng AJAX và danh mục dịch vụ tiện ích đi kèm',
                    'desc' => 'Khung kiểm tra slot trống theo thời gian thực và bảng chọn số lượng dịch vụ giải khát tiện ích.'
                ]
            ]
        ],
        [
            'title' => '3.9. Chức năng xác nhận đơn và quản lý lịch sử đặt sân',
            'paragraphs' => [
                'Sau khi khách hàng nhấn "Xác nhận đặt sân", hệ thống xử lý lưu trữ toàn bộ thông tin đơn hàng vào bảng dat_san, chi_tiet_dich_vu và thanh_toan:',
                '• Chi tiết đơn đặt sân (pages/chi-tiet-don.php): Hiển thị mã đơn, ngày tạo, thông tin sân, khung giờ đá, chi tiết các dịch vụ đã gọi, tổng tiền phải thanh toán và mã QR ngân hàng VietQR sinh tự động theo đơn để khách chuyển khoản cọc.',
                '• Lịch sử đặt sân (pages/lich-su-dat-san.php): Khách hàng có thể theo dõi toàn bộ danh sách các đơn đặt sân trong quá khứ và hiện tại kèm các nhãn trạng thái: Chờ xác nhận (màu vàng), Đã xác nhận (màu xanh dương), Đã hoàn thành (màu xanh lá) và Đã hủy (màu đỏ). Đối với các đơn đang ở trạng thái Chờ xác nhận, khách hàng có quyền bấm "Hủy đơn" nếu thay đổi kế hoạch.'
            ],
            'images' => [
                [
                    'file' => '10_xac_nhan_don_dat_san.png',
                    'caption' => 'Hình 3.10: Trang Xác nhận và Chi tiết đơn đặt sân kèm mã QR chuyển khoản VietQR',
                    'desc' => 'Thông tin chi tiết hóa đơn đặt sân với mã QR ngân hàng NAPAS 24/7 giúp khách thanh toán tiện lợi.'
                ],
                [
                    'file' => '11_lich_su_dat_san.png',
                    'caption' => 'Hình 3.11: Giao diện Lịch sử đặt sân của tài khoản khách hàng',
                    'desc' => 'Danh sách các đơn đặt sân của khách hàng với nhãn trạng thái trực quan và tùy chọn hủy đơn hợp lệ.'
                ]
            ]
        ],
        [
            'title' => '3.10. Chức năng quản lý thông tin tài khoản cá nhân',
            'paragraphs' => [
                'Trang thông tin tài khoản (pages/tai-khoan.php) cho phép thành viên chủ động quản lý hồ sơ cá nhân:',
                '• Cập nhật thông tin liên hệ: Thay đổi họ tên, địa chỉ, số điện thoại và địa chỉ email.',
                '• Đổi mật khẩu an toàn: Yêu cầu người dùng nhập mật khẩu hiện tại, mật khẩu mới và xác nhận mật khẩu mới. Hệ thống kiểm tra mật khẩu cũ trước khi băm mật khẩu mới bằng BCrypt và lưu vào CSDL, đảm bảo an toàn tuyệt đối ngay cả khi tài khoản bị rò rỉ trên trình duyệt.'
            ],
            'images' => [
                [
                    'file' => '12_quan_ly_tai_khoan.png',
                    'caption' => 'Hình 3.12: Giao diện Quản lý thông tin tài khoản cá nhân và Đổi mật khẩu',
                    'desc' => 'Khu vực quản lý thông tin liên hệ, xem vai trò tài khoản và chức năng đổi mật khẩu bảo mật.'
                ]
            ]
        ],
        [
            'title' => '3.11. Chức năng tìm đối bóng giao lưu thể thao và đăng tin kết nối',
            'paragraphs' => [
                'Đây là tính năng giá trị gia tăng độc đáo của hệ thống BongDa16h, xây dựng cầu nối văn hóa thể thao lành mạnh:',
                '• Sàn tìm đối bóng (pages/tim-doi-bong.php): Hiển thị các bài đăng của các đội bóng đang cần tìm đối thủ giao lưu. Cho phép lọc theo Loại sân (5 hay 7 người), Khu vực thi đấu (quanh cụm sân nào) và Trình độ chuyên môn (Giao lưu, Phong trào, Trung bình, Khá). Khách hàng có thể bấm 1 chạm để gọi điện trực tiếp hoặc kết nối Zalo với đội trưởng đối tác.',
                '• Đăng tin tìm đối mới (form modal trên trang): Thành viên có thể đăng tin mới gồm Tên đội, Loại sân, Khu vực mong muốn, Ngày và Giờ dự kiến đá, Trình độ và Số điện thoại liên hệ cáp kèo.'
            ],
            'images' => [
                [
                    'file' => '13_tim_doi_bong.png',
                    'caption' => 'Hình 3.13: Sàn giao lưu kết nối tìm đối bóng đá phong trào',
                    'desc' => 'Danh sách các bài đăng tìm đối với nút gọi điện và chat Zalo kết nối trực tiếp.'
                ],
                [
                    'file' => '14_dang_tin_tim_doi.png',
                    'caption' => 'Hình 3.14: Biểu mẫu Đăng tin tìm đối bóng giao lưu thể thao',
                    'desc' => 'Form đăng tin tìm đối với các trường chọn loại sân, trình độ, khu vực và ghi chú kèo giao lưu.'
                ]
            ]
        ],
        [
            'title' => '3.12. Chức năng tra cứu danh sách cụm sân thể thao',
            'paragraphs' => [
                'Trang danh mục cụm sân (pages/cum-san.php) tổng hợp thông tin về các tổ hợp thể thao lớn trong khu vực. Người dùng có thể xem địa chỉ cụ thể, số điện thoại hotline, khung giờ mở cửa đón khách (từ sáng sớm đến đêm muộn) và số lượng sân bóng trực thuộc cụm sân đó, giúp các đội bóng có cái nhìn tổng quan khi lên kế hoạch thi đấu định kỳ.'
            ],
            'images' => [
                [
                    'file' => '15_danh_sach_cum_san.png',
                    'caption' => 'Hình 3.15: Giao diện Danh sách các tổ hợp cụm sân thể thao trên địa bàn',
                    'desc' => 'Tổng hợp các cụm sân bóng đá cỏ nhân tạo kèm hotline và giờ hoạt động chi tiết.'
                ]
            ]
        ],
        [
            'title' => '3.13. Phân hệ Quản trị Admin',
            'paragraphs' => [
                'Phân hệ Quản trị Admin (Admin Portal) là trung tâm đầu não vận hành toàn bộ hệ sinh thái BongDa16h, chỉ dành riêng cho tài khoản có vai_tro_id = 1 (Admin). Phân hệ bao gồm đầy đủ các màn hình nghiệp vụ sau:',
                '• Bảng điều khiển Dashboard & Thống kê doanh thu (admin/index.php): Hiển thị tức thời 5 thẻ KPI quan trọng (Tổng doanh thu toàn hệ thống, Tổng đơn đặt sân, Tổng số sân đang hoạt động, Tổng số khách hàng đăng ký, Số đơn chờ xử lý). Cung cấp biểu đồ cột tổng hợp doanh thu theo từng tháng trong năm và bảng danh sách các đơn đặt mới nhất cần phê duyệt.',
                '• Quản lý danh mục sân bóng (admin/san-bong.php): Hiển thị danh sách sân bóng kèm cụm sân, loại sân, giá thuê và trạng thái hoạt động. Cho phép thêm mới sân bóng, sửa thông tin, đặt cờ hoạt động/bảo trì và xóa sân bóng.',
                '• Quản lý thư viện hình ảnh sân (admin/hinh-anh.php): Tải lên nhiều hình ảnh chất lượng cao cho từng sân bóng vào thư mục uploads/san_bong, chỉ định ảnh nào là ảnh đại diện chính (la_anh_chinh = 1).',
                '• Quản lý đơn đặt sân (admin/don-dat-san.php & chi-tiet-don.php): Cho phép Admin lọc đơn theo trạng thái (Chờ xác nhận, Đã xác nhận, Hoàn thành, Đã hủy). Admin có thể bấm xem chi tiết đơn, kiểm tra dịch vụ gọi kèm và nhấn duyệt đơn sang trạng thái Đã xác nhận khi khách đã cọc.',
                '• Quản lý khách hàng (admin/nguoi-dung.php): Xem danh sách thành viên, số điện thoại, ngày đăng ký và trạng thái tài khoản. Hỗ trợ khóa hoặc mở khóa tài khoản vi phạm.',
                '• Quản lý dịch vụ tiện ích (admin/dich-vu.php): Thêm mới, cập nhật giá niêm yết các dịch vụ giải khát, áo tập, trọng tài.',
                '• Quản lý thanh toán (admin/thanh-toan.php): Theo dõi các giao dịch thanh toán tiền mặt, chuyển khoản ngân hàng và cập nhật trạng thái thanh toán đủ.'
            ],
            'images' => [
                [
                    'file' => '16_admin_dashboard.png',
                    'caption' => 'Hình 3.16: Bảng điều khiển trung tâm Admin Dashboard với các chỉ số KPI hoạt động',
                    'desc' => 'Dashboard hiển thị tổng doanh thu, đơn hàng, sân bóng, khách hàng và danh sách đơn mới nhất.'
                ],
                [
                    'file' => '25_admin_thong_ke_doanh_thu.png',
                    'caption' => 'Hình 3.17: Báo cáo thống kê tổng hợp doanh thu theo tháng trên hệ thống',
                    'desc' => 'Bảng tổng hợp doanh thu tháng chi tiết giúp chủ sân nắm bắt hiệu quả kinh doanh định kỳ.'
                ],
                [
                    'file' => '17_admin_quan_ly_san.png',
                    'caption' => 'Hình 3.18: Giao diện Quản lý danh sách sân bóng dành cho Quản trị viên',
                    'desc' => 'Danh sách các sân bóng kèm trạng thái hoạt động, giá thuê và các nút tác vụ sửa, xóa.'
                ],
                [
                    'file' => '18_admin_them_sua_san.png',
                    'caption' => 'Hình 3.19: Biểu mẫu Thêm mới và Chỉnh sửa thông tin sân bóng',
                    'desc' => 'Form quản trị cho phép cập nhật tên sân, cụm sân, loại sân, giá theo giờ và tải lên ảnh đại diện.'
                ],
                [
                    'file' => '19_admin_quan_ly_hinh_anh.png',
                    'caption' => 'Hình 3.20: Giao diện Quản lý thư viện hình ảnh thực tế của từng sân bóng',
                    'desc' => 'Admin tải lên nhiều ảnh chụp mặt cỏ, khung thành và đánh dấu ảnh chính cho từng sân.'
                ],
                [
                    'file' => '20_admin_quan_ly_don_dat.png',
                    'caption' => 'Hình 3.21: Giao diện Quản lý danh sách đơn đặt sân và bộ lọc trạng thái',
                    'desc' => 'Quản lý toàn bộ các đơn đặt sân với các bộ lọc đơn chờ duyệt, đã duyệt, đã hủy.'
                ],
                [
                    'file' => '21_admin_chi_tiet_don.png',
                    'caption' => 'Hình 3.22: Giao diện Chi tiết đơn đặt sân và phê duyệt trạng thái phục vụ',
                    'desc' => 'Admin kiểm tra chi tiết giờ đá, danh mục dịch vụ đi kèm và thực hiện duyệt đơn.'
                ],
                [
                    'file' => '22_admin_quan_ly_khach_hang.png',
                    'caption' => 'Hình 3.23: Giao diện Quản lý danh sách người dùng và khách hàng',
                    'desc' => 'Danh sách tài khoản thành viên trong hệ thống với thông tin liên hệ và trạng thái.'
                ],
                [
                    'file' => '23_admin_quan_ly_dich_vu.png',
                    'caption' => 'Hình 3.24: Giao diện Quản lý danh mục dịch vụ tiện ích và đơn giá',
                    'desc' => 'Admin cấu hình giá các loại nước ngọt, áo bít tập, bóng thi đấu và tiền trọng tài.'
                ],
                [
                    'file' => '24_admin_quan_ly_thanh_toan.png',
                    'caption' => 'Hình 3.25: Giao diện Quản lý hóa đơn thanh toán và đối soát giao dịch',
                    'desc' => 'Tra cứu lịch sử các giao dịch thanh toán tiền mặt và chuyển khoản ngân hàng VietQR.'
                ]
            ]
        ]
    ]
];

file_put_contents(__DIR__ . '/content_p3_ch3.json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo "Successfully created content_p3_ch3.json (" . strlen(json_encode($data)) . " bytes)\n";

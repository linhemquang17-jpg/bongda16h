<?php
// make_content_p1.php - Updated with real student info from user
$data = [
    'university' => 'TRƯỜNG ĐẠI HỌC CÔNG NGHỆ KỸ THUẬT VINH',
    'faculty' => 'KHOA CÔNG NGHỆ THÔNG TIN',
    'subject' => 'ĐỒ ÁN PHÁT TRIỂN ỨNG DỤNG WEB',
    'title' => 'XÂY DỰNG WEBSITE ĐẶT SÂN BÓNG ĐÁ TRỰC TUYẾN (BONGDA16H)',
    'student_name' => 'Lê Quang Linh',
    'student_id' => '1905240845',
    'student_class' => 'DHCTTCk19A2',
    'lecturer' => 'ThS. Nguyễn Phương Thủy',
    'dean' => 'TS. Hồ Ngọc Vinh',
    'academic_year' => '2026 – 2027',
    'date_start' => '10/08/2026',
    'date_end' => '16/11/2026',
    'location' => 'Nghệ An - 2026',

    'phieu_giao' => [
        'tasks' => [
            'Khảo sát thực tế bài toán; Thiết kế cơ sở dữ liệu MySQL gồm 11 bảng chuẩn hóa 3NF; Thiết lập lược đồ quan hệ thực thể (ERD).',
            'Thiết kế giao diện Front-end User: Trang chủ, danh sách sân, chi tiết sân, tích hợp bản đồ Google Maps tương tác và trang cụm sân.',
            'Xây dựng các chức năng đặt sân, Ajax kiểm tra slot tức thời, tính giá tự động, thanh toán chuyển khoản VietQR, phân hệ tìm đối đá bóng xung quanh sân & Admin portal.',
            'Kiểm thử toàn diện hệ thống (Black-box Testing); Chụp ảnh giao diện thực tế; Soạn thảo báo cáo đồ án hoàn chỉnh theo mẫu chuẩn của Trường.'
        ],
        'schedule' => [
            ['stt' => 1, 'time' => '11/08/2026', 'content' => 'Khảo sát thực tế bài toán; Thiết kế CSDL MySQL gồm 11 bảng chuẩn hóa 3NF; Thiết lập lược đồ ERD', 'result' => 'Hoàn thành CSDL & ERD'],
            ['stt' => 2, 'time' => '11/09/2026', 'content' => 'Thiết kế giao diện Front-end User: Trang chủ, danh sách sân, chi tiết sân, tích hợp bản đồ Google Maps', 'result' => 'Hoàn thành Front-end User'],
            ['stt' => 3, 'time' => '25/10/2026', 'content' => 'Xây dựng chức năng đặt sân, Ajax check slot, tính giá tức thời, thanh toán VietQR, tìm đối bóng & Admin portal', 'result' => 'Hoàn thành các chức năng cốt lõi'],
            ['stt' => 4, 'time' => '15/11/2026', 'content' => 'Kiểm thử toàn diện hệ thống; Chụp ảnh giao diện thực tế; Soạn thảo báo cáo đồ án hoàn chỉnh theo mẫu chuẩn', 'result' => 'Hoàn thành báo cáo & nghiệm thu']
        ]
    ],

    'loi_noi_dau' => [
        'Trong kỷ nguyên bùng nổ của cuộc cách mạng công nghiệp lần thứ tư và xu hướng chuyển đổi số mạnh mẽ trên toàn cầu, công nghệ thông tin đã thâm nhập sâu rộng vào mọi mặt của đời sống kinh tế – xã hội. Từ các lĩnh vực truyền thống như thương mại điện tử, giáo dục, tài chính – ngân hàng cho đến ngành thể thao, giải trí và rèn luyện sức khỏe, việc áp dụng công nghệ số không chỉ giúp tối ưu hóa hiệu suất vận hành mà còn mang lại những trải nghiệm vô cùng tiện lợi cho người sử dụng.',
        'Tại Việt Nam, bóng đá luôn giữ vị thế là môn thể thao vua được đông đảo người dân yêu thích và tham gia tập luyện thường xuyên. Phong trào bóng đá phong trào, bóng đá phủi sân cỏ nhân tạo (đặc biệt là các loại sân mini 5 người, 7 người) tại các khu đô thị lớn, các thành phố đang phát triển như Thành phố Vinh (Nghệ An) ngày càng phát triển sôi nổi. Sau những giờ học tập và làm việc căng thẳng, nhu cầu thuê sân cỏ nhân tạo để rèn luyện thể lực, gắn kết bạn bè và giao lưu giữa các cơ quan, đoàn thể, câu lạc bộ thanh niên là vô cùng to lớn.',
        'Tuy nhiên, khảo sát thực tế tại các cụm sân bóng đá hiện nay cho thấy quy trình quản lý và đặt sân bóng phần lớn vẫn diễn ra theo phương thức thủ công truyền thống: Khách hàng muốn thuê sân phải gọi điện thoại trực tiếp đến từng chủ sân, nhắn tin hỏi giờ còn trống hoặc thậm chí phải di chuyển đến tận nơi để ghi sổ tay và đặt cọc. Phương pháp này bộc lộ rất nhiều bất cập: Khách hàng không có cái nhìn tổng quan về bảng giá, giờ mở/đóng cửa hay hình ảnh chất lượng mặt cỏ của sân; thường xuyên xảy ra tình trạng trùng giờ (double-booking) do người quản lý ghi chép nhầm lẫn; quy trình thanh toán tiền cọc phức tạp, tốn thời gian; và đặc biệt là khi các đội bóng bị thiếu người, thiếu đối thủ thi đấu giao lưu ngang trình độ thì rất khó để kết nối, tìm kiếm đối tác đá bóng xung quanh khu vực.',
        'Xuất phát từ thực tiễn cấp thiết trên, em đã quyết định lựa chọn đề tài: "XÂY DỰNG WEBSITE ĐẶT SÂN BÓNG ĐÁ TRỰC TUYẾN" (với tên gọi hệ thống BongDa16h) làm đồ án môn học Phát triển ứng dụng Web. Mục tiêu cốt lõi của đồ án là ứng dụng các kiến thức chuyên sâu đã tích lũy trong chương trình đào tạo ngành Công nghệ Thông tin về thiết kế cơ sở dữ liệu quan hệ chuẩn hóa, lập trình Backend với PHP kết nối PDO bảo mật, xây dựng giao diện người dùng Responsive với HTML5/CSS3/JavaScript, tích hợp Google Maps API và cổng thanh toán mã QR ngân hàng VietQR nhằm xây dựng một hệ thống website hoàn chỉnh, vận hành thực tế, giải quyết triệt để các bất cập trong quản lý và đặt sân bóng đá hiện nay.',
        'Để hoàn thành đồ án này, em xin bày tỏ lòng biết ơn sâu sắc đến Ban Giám hiệu Trường Đại học Công nghệ Kỹ thuật Vinh (Trường Đại học Sư phạm Kỹ thuật Vinh), Ban Chủ nhiệm Khoa Công nghệ Thông tin đã tạo mọi điều kiện thuận lợi nhất về môi trường học tập, cơ sở vật chất và tài liệu nghiên cứu. Đặc biệt, em xin gửi lời cảm ơn chân thành và sâu sắc nhất tới cô giáo hướng dẫn ThS. Nguyễn Phương Thủy – người đã tận tình chỉ bảo, truyền đạt những kinh nghiệm chuyên môn quý báu, định hướng giải pháp kỹ thuật và luôn khích lệ em trong suốt quá trình hoàn thiện đồ án.'
    ],

    'phan_mo_dau' => [
        'ly_do' => 'Thể dục thể thao nói chung và bóng đá phong trào nói riêng đang là hoạt động rèn luyện sức khỏe phổ biến hàng đầu tại các thành phố lớn. Cùng với sự bùng nổ của các tổ hợp sân cỏ nhân tạo, nhu cầu thuê sân tập luyện và thi đấu giao lưu tăng cao đột biến, đặc biệt vào các khung giờ cao điểm (từ 17h00 đến 21h30 các ngày trong tuần và trọn vẹn hai ngày cuối tuần). Tuy nhiên, rào cản lớn nhất hiện nay là việc thiếu một cổng thông tin trực tuyến tập trung, đáng tin cậy giúp kết nối giữa các cụm sân và cộng đồng cầu thủ phong trào. Do đó, việc xây dựng website đặt sân bóng đá trực tuyến là một đòi hỏi cấp bách và mang tính thực tiễn vô cùng to lớn.',
        'muc_tieu' => [
            'Đối với Khách hàng: Cung cấp giao diện hiện đại, hỗ trợ tra cứu đầy đủ danh mục sân theo loại sân (5 người, 7 người), khu vực và mức giá; xem vị trí bản đồ Google Maps; kiểm tra slot trống thời gian thực qua Ajax và đặt sân kèm dịch vụ tiện ích trực tuyến nhanh chóng; hỗ trợ sàn kết nối tìm đối thủ bóng đá xung quanh sân.',
            'Đối với Ban Quản trị: Xây dựng trung tâm điều hành trực quan (Dashboard); tự động hóa tiếp nhận và duyệt đơn đặt sân, ngăn chặn tuyệt đối lỗi trùng lặp lịch thi đấu; quản lý linh hoạt giá thuê theo giờ và các dịch vụ đi kèm; thống kê doanh thu đa chiều theo thời gian thực.',
            'Về mặt Khoa học & Đào tạo: Vận dụng toàn diện kiến thức môn học Phát triển ứng dụng Web và ngành Công nghệ Thông tin để xây dựng một sản phẩm phần mềm hoàn chỉnh, tuân thủ đúng quy trình phân tích thiết kế, lập trình bảo mật và kiểm thử hộp đen.'
        ],
        'doi_tuong_pham_vi' => [
            'Đối tượng nghiên cứu: Quy trình nghiệp vụ quản lý, vận hành và đặt sân tại các cụm sân bóng đá cỏ nhân tạo; công nghệ lập trình Web gồm PHP 8.2, MySQL InnoDB, Apache, HTML5, CSS3, JavaScript Vanilla, Bootstrap 5, Google Maps API và VietQR.',
            'Phạm vi nghiên cứu: Áp dụng cho các tổ hợp sân bóng đá mini 5 người và 7 người trên địa bàn đô thị (thực nghiệm tại Thành phố Vinh, Nghệ An).'
        ],
        'phuong_phap' => [
            'Phương pháp khảo sát thực tế: Tiếp cận các cụm sân bóng phong trào trên địa bàn Thành phố Vinh để thu thập yêu cầu thực tế và quy trình nghiệp vụ.',
            'Phương pháp phân tích thiết kế hệ thống: Sử dụng ngôn ngữ mô hình hóa UML (Use Case, Activity, 3-Tier Architecture) và thiết kế CSDL quan hệ chuẩn hóa 3NF.',
            'Phương pháp xây dựng phần mềm: Lập trình module hóa với PHP PDO Prepared Statements, AJAX thời gian thực và kiểm thử hộp đen (Black-box Testing).'
        ],
        'cau_truc' => 'Báo cáo đồ án được kết cấu thành 5 chương nội dung chính cùng Lời nói đầu, Phần mở đầu, Kết luận và Tài liệu tham khảo: Chương 1 tổng quan đề tài và khảo sát hệ thống; Chương 2 phân tích và thiết kế hệ thống; Chương 3 xây dựng và triển khai website; Chương 4 kết quả thực hiện và kiểm thử với 18 ca kiểm thử thực tế; Chương 5 kết luận và hướng phát triển tương lai.'
    ],

    'chuong1' => [
        'title' => 'CHƯƠNG 1: TỔNG QUAN ĐỀ TÀI',
        'sections' => [
            [
                'title' => '1.1. Giới thiệu đề tài website đặt sân bóng đá',
                'paragraphs' => [
                    'Đề tài "Xây dựng website đặt sân bóng đá trực tuyến" (hệ thống BongDa16h) được phát triển nhằm mục đích hình thành một kênh cầu nối thương mại điện tử chuyên biệt trong lĩnh vực thể thao. Website đóng vai trò là sàn giao dịch thông tin trực tuyến, nơi các cụm sân thể thao cỏ nhân tạo công khai minh bạch toàn bộ dữ liệu về cơ sở vật chất, bảng giá thuê theo từng khung giờ trong ngày, các dịch vụ tiện ích đi kèm (nước ngọt, áo bít tập, bóng thi đấu, trọng tài) và lịch sân trống khả dụng.',
                    'Đồng thời, đây là công cụ đắc lực giúp khách hàng dễ dàng tìm kiếm sân bóng gần nhất, chọn giờ thi đấu phù hợp và hoàn tất việc giữ sân chỉ trong vòng vài cú click chuột mà không cần phải gọi điện thoại hay đến tận nơi. Hệ thống cũng cung cấp tiện ích kết nối cộng đồng đá bóng thông qua tính năng tìm đối giao lưu thể thao xung quanh sân.'
                ]
            ],
            [
                'title' => '1.2. Khảo sát thực trạng đặt sân bóng đá',
                'paragraphs' => [
                    'Qua khảo sát thực tế tại các cụm sân bóng đá cỏ nhân tạo trên địa bàn Thành phố Vinh và các đô thị lân cận, nhận thấy phong trào bóng đá diễn ra hết sức sôi nổi. Mỗi cụm sân thường sở hữu từ 3 đến 8 sân bóng mini (gồm sân 5 người và sân ghép 7 người). Vào các khung giờ vàng từ 17h00 - 19h00 và 19h00 - 21h00 các ngày trong tuần, công suất khai thác luôn đạt mức 100%.',
                    'Tuy nhiên, khâu quản lý tại đại đa số các cụm sân hiện vẫn áp dụng phương thức thủ công: nhân viên lễ tân trực điện thoại hotline, ghi chép tên khách và giờ đá vào cuốn sổ tay hoặc file Excel nội bộ. Khách hàng muốn đặt sân phải gọi điện dò hỏi, nếu sân đã kín chỗ thì lại tiếp tục gọi sang các sân khác rất mất thời gian. Khi khách đến sân, việc kiểm tra ai đã đặt trước chỉ dựa vào ghi chú của nhân viên trực ca, rất dễ nảy sinh bất đồng khi có sự thay ca hoặc ghi nhầm.'
                ]
            ],
            [
                'title' => '1.3. Những khó khăn của phương pháp đặt sân truyền thống',
                'paragraphs' => [
                    'Phương pháp đặt sân và quản lý truyền thống bộc lộ rất nhiều bất cập và hạn chế nghiêm trọng:',
                    '• Nguy cơ trùng lặp khung giờ thi đấu (Chồng lịch): Khi nhiều khách cùng liên hệ qua nhiều kênh khác nhau (gọi điện, nhắn tin Facebook/Zalo, đến trực tiếp), nhân viên rất dễ ghi trùng hai đội vào cùng một sân trong một khung giờ.',
                    '• Lãng phí thời gian và chi phí liên lạc: Cầu thủ phải mất từ 15 đến 30 phút gọi điện qua lại nhiều sân bóng khác nhau mới có thể chốt được một khung giờ thi đấu còn trống.',
                    '• Thiếu tính minh bạch về giá cả và thông tin: Khách hàng không nắm rõ bảng giá thuê sân biến động giữa giờ thường (ban ngày) và giờ cao điểm (buổi tối có bật dàn đèn cao áp), cũng như không biết trước chất lượng mặt cỏ hay vị trí chính xác của sân.',
                    '• Khó khăn trong quản lý doanh thu và thất thoát tài chính: Sổ sách ghi chép bằng giấy rất dễ bị rách, ướt, thất lạc hoặc sai lệch số liệu khi nhân viên tính nhẩm tổng tiền giờ cộng tiền nước giải khát, gây khó khăn cho chủ đầu tư khi kiểm toán doanh thu cuối tháng.',
                    '• Khó khăn trong việc tìm kiếm đối thủ thi đấu: Các đội bóng phong trào khi đã đặt được sân nhưng thiếu người đá cùng hoặc muốn tìm đối tác có trình độ tương đương để giao lưu phải đăng bài rời rạc trên các hội nhóm mạng xã hội, hiệu quả kết nối rất thấp.'
                ]
            ],
            [
                'title' => '1.4. Mục tiêu và yêu cầu của hệ thống',
                'paragraphs' => [
                    'Hệ thống BongDa16h được thiết kế nhằm giải quyết triệt để các hạn chế nêu trên, đáp ứng các mục tiêu và yêu cầu khắt khe sau:',
                    '• Mục tiêu quản lý: Tin học hóa và tự động hóa 100% quy trình tiếp nhận, lưu trữ và xử lý đơn đặt sân; cung cấp bảng điều khiển trung tâm (Dashboard) giúp chủ sân theo dõi tức thời doanh thu, số lượng đơn đặt và công suất sử dụng sân.',
                    '• Mục tiêu người dùng: Cho phép người dùng truy cập mọi lúc, mọi nơi trên máy tính và điện thoại thông minh; tra cứu thông tin sân trực quan kèm bản đồ chỉ đường Google Maps; hỗ trợ đặt sân nhanh chóng và kiểm tra xung đột thời gian tự động.',
                    '• Yêu cầu về độ chính xác và tính toàn vẹn: Hệ thống phải có cơ chế khóa khung giờ thông minh bằng AJAX, tuyệt đối không cho phép 2 đơn hàng trùng sân và trùng thời gian được chấp thuận trên hệ thống.',
                    '• Yêu cầu về bảo mật: Mật khẩu người dùng phải được băm mã hóa một chiều chuẩn BCrypt; các truy vấn CSDL phải dùng cơ chế Prepared Statements để loại bỏ 100% lỗ hổng bảo mật SQL Injection.'
                ]
            ],
            [
                'title' => '1.5. Công nghệ sử dụng',
                'paragraphs' => [
                    'Để xây dựng hệ thống website đảm bảo tính ổn định, tốc độ phản hồi nhanh và khả năng tương thích cao, đề tài đã lựa chọn và ứng dụng các công nghệ tiêu chuẩn sau:',
                    '• Backend: Ngôn ngữ lập trình PHP 8.2 kết hợp thư viện PDO (PHP Data Objects) cho phép tương tác cơ sở dữ liệu an toàn, linh hoạt và hiệu năng cao.',
                    '• Hệ quản trị CSDL: MySQL / MariaDB phiên bản 10.4 với Storage Engine InnoDB hỗ trợ đầy đủ khóa ngoại (Foreign Keys), giao dịch (Transactions) và bảng mã utf8mb4 lưu trữ tiếng Việt chuẩn xác.',
                    '• Frontend: HTML5 ngữ nghĩa, CSS3 hiện đại, framework Bootstrap 5.3 giúp xây dựng giao diện thể thao đẹp mắt, chuẩn Responsive tương thích trên mọi kích thước màn hình thiết bị.',
                    '• JavaScript Vanilla & AJAX: Thực hiện gửi nhận dữ liệu ngầm không cần tải lại trang (Check slot trùng giờ, lọc sân bóng động, tính tổng tiền tức thời khi chọn dịch vụ).',
                    '• Thư viện ngoại vi: SweetAlert2 (hiển thị thông báo tương tác đẹp mắt), FontAwesome 6 (hệ thống biểu tượng trực quan), Google Maps Embed API (nhúng bản đồ vệ tinh chỉ đường) và VietQR API (sinh mã QR chuyển khoản ngân hàng NAPAS 24/7).'
                ]
            ]
        ]
    ]
];

file_put_contents(__DIR__ . '/content_p1_intro.json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo "Successfully updated content_p1_intro.json (" . strlen(json_encode($data)) . " bytes)\n";

<?php
// make_content_p1.php - Cover, Phieu giao do an, Loi noi dau, Phan mo dau, Chuong 1
$data = [
    'university' => 'TRƯỜNG ĐẠI HỌC SƯ PHẠM KỸ THUẬT VINH',
    'faculty' => 'KHOA CÔNG NGHỆ THÔNG TIN',
    'subject' => 'ĐỒ ÁN PHÁT TRIỂN ỨNG DỤNG WEB',
    'title' => 'XÂY DỰNG WEBSITE ĐẶT SÂN BÓNG ĐÁ TRỰC TUYẾN',
    'student_name' => '............................................................',
    'student_id' => '............................................................',
    'student_class' => '............................................................',
    'lecturer' => '............................................................',
    'academic_year' => '2026 – 2027',
    'location' => 'Nghệ An, Năm 2026',

    'phieu_giao' => [
        'tasks' => [
            'Khảo sát thực trạng quy trình quản lý và đặt sân bóng đá mini cỏ nhân tạo trên địa bàn thực tế.',
            'Phân tích yêu cầu chức năng, yêu cầu phi chức năng và xác định các tác nhân (Actors) tham gia vào hệ thống.',
            'Thiết kế hệ thống thông tin: Xây dựng biểu đồ Use Case tổng quát và chi tiết, thiết kế cơ sở dữ liệu quan hệ gồm 11 bảng chuẩn hóa bậc 3 (3NF), thiết kế kiến trúc hệ thống 3 tầng và sơ đồ dòng nghiệp vụ đặt sân.',
            'Lập trình và triển khai website hoàn chỉnh (phân hệ Khách hàng Front-end): Giao diện thể thao trực quan, tìm kiếm lọc sân, chi tiết sân tích hợp Google Maps, đặt sân 5/7 người, thuật toán ngăn chặn trùng khung giờ tức thời bằng AJAX, đặt dịch vụ đi kèm, xem lịch sử đặt sân, kết nối tìm đối bóng giao lưu.',
            'Lập trình và hoàn thiện phân hệ Quản trị viên (Admin Portal): Dashboard thống kê doanh thu, quản lý danh mục sân bóng, cụm sân, loại sân, thư viện ảnh, tiếp nhận và duyệt đơn đặt sân, quản lý dịch vụ tiện ích, quản lý khách hàng và kiểm duyệt tin tìm đối.',
            'Kiểm thử hệ thống bằng phương pháp hộp đen (Black-box Testing) với 18 kịch bản kiểm thử (Test Cases) thực tế, đánh giá ưu nhược điểm và hoàn thiện báo cáo đồ án.'
        ],
        'schedule' => [
            ['stt' => 1, 'content' => 'Khảo sát thực tế, thu thập yêu cầu và xác định phạm vi đề tài', 'time' => 'Tuần 1 - Tuần 2', 'result' => 'Hoàn thành đề cương và tài liệu đặc tả yêu cầu'],
            ['stt' => 2, 'content' => 'Phân tích thiết kế hệ thống, vẽ biểu đồ Use Case, thiết kế 11 bảng CSDL MySQL', 'time' => 'Tuần 3 - Tuần 4', 'result' => 'Hoàn thành CSDL và tài liệu thiết kế hệ thống'],
            ['stt' => 3, 'content' => 'Lập trình giao diện Front-end người dùng và các chức năng đặt sân, lọc sân, tìm đối', 'time' => 'Tuần 5 - Tuần 7', 'result' => 'Hoàn thành toàn bộ phân hệ người dùng Front-end'],
            ['stt' => 4, 'content' => 'Lập trình phân hệ Quản trị Admin, Dashboard thống kê, quản lý đơn đặt và dịch vụ', 'time' => 'Tuần 8 - Tuần 9', 'result' => 'Hoàn thành toàn bộ phân hệ Quản trị Backend'],
            ['stt' => 5, 'content' => 'Kiểm thử toàn diện hệ thống (Black-box), sửa lỗi, viết báo cáo đồ án và chuẩn bị bảo vệ', 'time' => 'Tuần 10', 'result' => 'Hoàn thành sản phẩm và báo cáo đồ án hoàn chỉnh']
        ]
    ],

    'loi_noi_dau' => [
        'Trong bối cảnh công nghệ thông tin và mạng Internet phát triển vượt bậc như hiện nay, các nền tảng kỹ thuật số đã len lỏi và tạo ra những cuộc cách mạng sâu sắc trong mọi mặt đời sống xã hội. Tại Việt Nam, bóng đá phong trào (đặc biệt là sân cỏ nhân tạo 5 người và 7 người) luôn là bộ môn thể thao được đông đảo học sinh, sinh viên, cán bộ công nhân viên và người dân yêu thích nhất. Tuy nhiên, phương thức kết nối giữa người chơi và các chủ sân bóng từ trước tới nay vẫn mang đậm tính truyền thống thủ công, tồn tại nhiều bất cập lớn.',
        'Thông thường, khi có nhu cầu đá bóng, người đại diện đội bóng phải lần lượt gọi điện thoại tới từng sân bóng để dò hỏi tình trạng sân trống, thời gian còn trống và giá tiền. Phương pháp này không chỉ tiêu tốn nhiều thời gian, công sức mà còn khiến khách hàng rơi vào thế bị động. Về phía các chủ quản lý sân bóng, việc theo dõi lịch thi đấu chủ yếu dựa vào sổ sách ghi tay hoặc bảng tính thô sơ dẫn đến việc dễ xảy ra nhầm lẫn, tình trạng "chồng lịch" (hai đội cùng đặt một sân trong một khung giờ) gây ức chế và tranh cãi, thất thoát doanh thu cũng như khó thống kê hiệu quả kinh doanh.',
        'Nhận thức rõ những bài toán nhức nhối đó, dưới sự hướng dẫn nhiệt tình của quý thầy cô Khoa Công nghệ Thông tin - Trường Đại học Sư phạm Kỹ thuật Vinh, em đã lựa chọn đề tài: "Xây dựng website đặt sân bóng đá trực tuyến" (thương hiệu hệ thống BongDa16h). Đề tài hướng tới mục tiêu cung cấp giải pháp chuyển đổi số toàn diện, giúp khách hàng có thể tra cứu thông tin, vị trí sân bóng qua bản đồ vệ tinh, kiểm tra khung giờ trống và đặt sân tức thời chỉ với vài thao tác trực tuyến đơn giản. Đồng thời, hệ thống cung cấp cho nhà quản trị công cụ quản trị tập trung, tự động hóa toàn bộ quy trình vận hành và báo cáo doanh thu minh bạch.',
        'Mặc dù đã rất nỗ lực nghiên cứu, phân tích và triển khai hệ thống dựa trên năng lực thực tế, song do giới hạn về mặt thời gian cũng như kinh nghiệm thực tế của một sinh viên, báo cáo chắc chắn khó tránh khỏi những thiếu sót nhất định. Em rất mong nhận được sự lượng thứ, những ý kiến đóng góp quý báu và sự chỉ dẫn tận tình từ quý Thầy/Cô hội đồng chấm thi để đồ án được hoàn thiện hơn nữa và có thể ứng dụng rộng rãi vào thực tiễn đời sống.'
    ],

    'phan_mo_dau' => [
        'ly_do' => 'Thể dục thể thao nói chung và bóng đá phong trào nói riêng đang là hoạt động rèn luyện sức khỏe phổ biến hàng đầu tại các thành phố lớn. Cùng với sự bùng nổ của các tổ hợp sân cỏ nhân tạo, nhu cầu thuê sân tập luyện và thi đấu giao lưu tăng cao đột biến, đặc biệt vào các khung giờ cao điểm (từ 17h00 đến 21h30 các ngày trong tuần và trọn vẹn hai ngày cuối tuần). Tuy nhiên, rào cản lớn nhất hiện nay là việc thiếu một cổng thông tin trực tuyến tập trung, đáng tin cậy giúp kết nối giữa các cụm sân và cộng đồng cầu thủ phong trào. Người chơi thường xuyên đối mặt với cảnh "cháy sân" hoặc phải di chuyển lòng vòng để tìm sân trống. Do đó, việc xây dựng website đặt sân bóng đá trực tuyến là một đòi hỏi cấp bách và mang tính thực tiễn vô cùng to lớn.',
        'muc_tieu' => [
            'Đối với Khách hàng (Cầu thủ, Đội bóng): Cung cấp giao diện hiện đại, dễ sử dụng, hỗ trợ tra cứu đầy đủ danh mục sân bóng theo loại sân (5 người, 7 người), theo khu vực cụm sân và mức giá; xem hình ảnh thực tế và vị trí bản đồ Google Maps tương tác; xem trạng thái sân trống theo thời gian thực và đặt sân kèm dịch vụ tiện ích trực tuyến nhanh chóng; hỗ trợ sàn giao lưu kết nối tìm đối thủ bóng đá xung quanh sân.',
            'Đối với Ban Quản trị / Chủ sân: Xây dựng trung tâm điều hành trực quan giúp theo dõi toàn diện hoạt động kinh doanh; tự động hóa khâu tiếp nhận và quản lý đơn đặt sân, ngăn chặn tuyệt đối lỗi trùng lặp lịch thi đấu; quản lý linh hoạt giá thuê theo giờ và các dịch vụ đi kèm; thống kê doanh thu và phân tích hiệu quả hoạt động theo thời gian thực.',
            'Về mặt Khoa học & Đào tạo: Vận dụng toàn diện kiến thức đã học trong môn học Phát triển ứng dụng Web và ngành Công nghệ thông tin để xây dựng một sản phẩm phần mềm hoàn chỉnh, tuân thủ đúng quy trình phân tích thiết kế hệ thống, lập trình bảo mật và kiểm thử phần mềm chuyên nghiệp.'
        ],
        'doi_tuong_pham_vi' => [
            'Đối tượng nghiên cứu: Quy trình nghiệp vụ quản lý, vận hành và đặt sân tại các cụm sân bóng đá cỏ nhân tạo; các công nghệ lập trình Web mã nguồn mở hiện đại gồm PHP, cơ sở dữ liệu MySQL, Web Server Apache, ngôn ngữ HTML5, CSS3, JavaScript, framework Bootstrap 5 và các thư viện tích hợp ngoài (Google Maps Embed API, VietQR).',
            'Phạm vi nghiên cứu: Tập trung giải quyết bài toán đặt sân trực tuyến cho các tổ hợp sân bóng đá 5 người và 7 người trên địa bàn thành phố (lấy dữ liệu thực nghiệm tại Thành phố Vinh, Nghệ An). Không can thiệp sâu vào các môn thể thao khác ngoài bóng đá sân mini.'
        ],
        'phuong_phap' => [
            'Phương pháp khảo sát thực tế: Tiếp cận các cụm sân bóng phong trào, phỏng vấn chủ sân và cầu thủ nghiệp dư để thu thập yêu cầu thực tế và quy trình nghiệp vụ.',
            'Phương pháp phân tích thiết kế hướng đối tượng: Sử dụng ngôn ngữ mô hình hóa UML để xây dựng các biểu đồ Use Case, biểu đồ tuần tự, sơ đồ kiến trúc và thiết kế CSDL quan hệ chuẩn hóa 3NF.',
            'Phương pháp xây dựng phần mềm lặp và tăng trưởng: Xây dựng hệ thống theo từng module chức năng, từ kiến trúc nền tảng, thiết kế CSDL, giao diện Front-end đến các chức năng quản trị Backend.',
            'Phương pháp kiểm thử hộp đen (Black-box Testing): Xây dựng các ca kiểm thử chi tiết để đánh giá độ chính xác, tính ổn định và khả năng xử lý ngoại lệ của toàn bộ hệ thống.'
        ],
        'cau_truc' => 'Báo cáo đồ án được kết cấu thành 5 chương nội dung chính cùng Phần mở đầu, Kết luận và Tài liệu tham khảo: Chương 1 giới thiệu tổng quan về đề tài và khảo sát thực trạng; Chương 2 trình bày chi tiết phân tích và thiết kế hệ thống (yêu cầu, tác nhân, use case, 11 bảng CSDL và sơ đồ luồng); Chương 3 mô tả quá trình xây dựng và triển khai website thực tế với đầy đủ các phân hệ chức năng; Chương 4 tổng hợp kết quả đạt được, hình ảnh thực tế và bảng 18 ca kiểm thử chức năng; Chương 5 đưa ra kết luận, đánh giá hạn chế và đề xuất hướng phát triển mở rộng trong tương lai.'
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
echo "Successfully created content_p1_intro.json (" . strlen(json_encode($data)) . " bytes)\n";

# Batch capture all 25 screenshots with isolated user-data-dir
$chrome = 'C:\Program Files\Google\Chrome\Application\chrome.exe'
$outDir = 'D:\xampp\htdocs\bongda16h\ANH_CHUP_WEBSITE'
$copyDir = 'D:\xampp\htdocs\bongda16h\BAO_CAO_DO_AN_WEBSITE_DAT_SAN_BONG\ANH_CHUP_WEBSITE'
$profile = 'D:\xampp\htdocs\bongda16h\temp_chrome_profile'

$shots = @(
    @{ Name='01_trang_chu.png'; Url='http://127.0.0.1/bongda16h/index.php'; Size='1280,850' },
    @{ Name='02_dang_nhap.png'; Url='http://127.0.0.1/bongda16h/pages/dang-nhap.php'; Size='1280,800' },
    @{ Name='03_dang_ky.png'; Url='http://127.0.0.1/bongda16h/pages/dang-ky.php'; Size='1280,850' },
    @{ Name='04_danh_sach_san_bong.png'; Url='http://127.0.0.1/bongda16h/pages/san-bong.php'; Size='1280,950' },
    @{ Name='05_chi_tiet_san_bong.png'; Url='http://127.0.0.1/bongda16h/pages/chi-tiet-san.php?id=1'; Size='1280,1050' },
    @{ Name='06_thong_tin_gia_dia_chi_map.png'; Url='http://127.0.0.1/bongda16h/pages/chi-tiet-san.php?id=1'; Size='1280,900' },
    @{ Name='07_dat_san_5_nguoi.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=user&redirect=pages/dat-san.php?san_id=3'; Size='1280,1050' },
    @{ Name='08_dat_san_7_nguoi.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=user&redirect=pages/dat-san.php?san_id=1'; Size='1280,1050' },
    @{ Name='09_chon_ngay_gio_dat_san.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=user&redirect=pages/dat-san.php?san_id=1'; Size='1280,850' },
    @{ Name='10_xac_nhan_don_dat_san.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=user&redirect=pages/chi-tiet-don.php?id=1'; Size='1280,1000' },
    @{ Name='11_lich_su_dat_san.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=user&redirect=pages/lich-su-dat-san.php'; Size='1280,850' },
    @{ Name='12_quan_ly_tai_khoan.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=user&redirect=pages/tai-khoan.php'; Size='1280,850' },
    @{ Name='13_tim_doi_bong.png'; Url='http://127.0.0.1/bongda16h/pages/tim-doi-bong.php'; Size='1280,950' },
    @{ Name='14_dang_tin_tim_doi.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=user&redirect=pages/tim-doi-bong.php'; Size='1280,950' },
    @{ Name='15_danh_sach_cum_san.png'; Url='http://127.0.0.1/bongda16h/pages/cum-san.php'; Size='1280,850' },
    @{ Name='16_admin_dashboard.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=admin&redirect=admin/index.php'; Size='1280,900' },
    @{ Name='17_admin_quan_ly_san.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=admin&redirect=admin/san-bong.php'; Size='1280,950' },
    @{ Name='18_admin_them_sua_san.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=admin&redirect=admin/san-bong.php?action=edit&id=1'; Size='1280,1000' },
    @{ Name='19_admin_quan_ly_hinh_anh.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=admin&redirect=admin/hinh-anh.php?san_id=1'; Size='1280,850' },
    @{ Name='20_admin_quan_ly_don_dat.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=admin&redirect=admin/don-dat-san.php'; Size='1280,900' },
    @{ Name='21_admin_chi_tiet_don.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=admin&redirect=admin/chi-tiet-don.php?id=1'; Size='1280,1050' },
    @{ Name='22_admin_quan_ly_khach_hang.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=admin&redirect=admin/nguoi-dung.php'; Size='1280,850' },
    @{ Name='23_admin_quan_ly_dich_vu.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=admin&redirect=admin/dich-vu.php'; Size='1280,850' },
    @{ Name='24_admin_quan_ly_thanh_toan.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=admin&redirect=admin/thanh-toan.php'; Size='1280,850' },
    @{ Name='25_admin_thong_ke_doanh_thu.png'; Url='http://127.0.0.1/bongda16h/auto_login.php?as=admin&redirect=admin/index.php'; Size='1280,900' }
)

foreach ($s in $shots) {
    $dest = Join-Path $outDir $s.Name
    $arg = '--headless=new', '--disable-gpu', '--no-sandbox', ('--user-data-dir=' + $profile), ('--window-size=' + $s.Size), ('--screenshot=' + $dest), $s.Url
    Start-Process -FilePath $chrome -ArgumentList $arg -Wait
    $exists = Test-Path $dest
    Write-Host ('Captured: ' + $s.Name + ' -> ' + $exists)
}

Copy-Item -Path "$outDir\*" -Destination $copyDir -Force
Write-Host 'Copied all screenshots to both folders.'

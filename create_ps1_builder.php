<?php
// create_ps1_builder.php - Assembles PowerShell script with Section Break right at Chapter 1
$psCode = <<<'PSEOF'
# ==============================================================================
# MASTER WORD REPORT BUILDER - PAGE NUMBERING STARTS AT CHAPTER 1
# ==============================================================================
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

$baseDir = "D:\xampp\htdocs\bongda16h"
$diagDir = "$baseDir\BAO_CAO_DO_AN_WEBSITE_DAT_SAN_BONG\SO_DO_HE_THONG"
$imgDir  = "$baseDir\ANH_CHUP_WEBSITE"
$outDir1 = "$baseDir"
$outDir2 = "$baseDir\BAO_CAO_DO_AN_WEBSITE_DAT_SAN_BONG"

$docxName = "BAO_CAO_DO_AN_WEB_DAT_SAN_BONG_DA_45_TRANG.docx"
$pdfName  = "BAO_CAO_DO_AN_WEB_DAT_SAN_BONG_DA_45_TRANG.pdf"

$docxPath1 = "$outDir1\$docxName"
$pdfPath1  = "$outDir1\$pdfName"
$docxPath2 = "$outDir2\$docxName"
$pdfPath2  = "$outDir2\$pdfName"

Write-Host ">>> Loading JSON data files..."
$p1 = [System.IO.File]::ReadAllText("$baseDir\content_p1_intro.json", [System.Text.Encoding]::UTF8) | ConvertFrom-Json
$p2 = [System.IO.File]::ReadAllText("$baseDir\content_p2_ch2.json", [System.Text.Encoding]::UTF8) | ConvertFrom-Json
$p3 = [System.IO.File]::ReadAllText("$baseDir\content_p3_ch3.json", [System.Text.Encoding]::UTF8) | ConvertFrom-Json
$p4 = [System.IO.File]::ReadAllText("$baseDir\content_p4_ch4_ch5.json", [System.Text.Encoding]::UTF8) | ConvertFrom-Json

Write-Host ">>> Starting Microsoft Word Application via COM..."
$word = New-Object -ComObject Word.Application
$word.Visible = $false
$word.DisplayAlerts = 0

function Build-Document([int]$targetImgWidth, [int]$bodySpaceAfter, [double]$bodyLineSpacing) {
    Write-Host "--> Building document with ImgWidth=$targetImgWidth, SpaceAfter=$bodySpaceAfter, LineSpacing=$bodyLineSpacing..."
    $doc = $word.Documents.Add()

    # A4 Page Setup
    $doc.PageSetup.PaperSize = 7 # wdPaperA4
    $doc.PageSetup.TopMargin = 56.7    # 2.0 cm
    $doc.PageSetup.BottomMargin = 56.7 # 2.0 cm
    $doc.PageSetup.LeftMargin = 85.05  # 3.0 cm
    $doc.PageSetup.RightMargin = 56.7  # 2.0 cm

    # Configure Styles
    $h1 = $doc.Styles.Item(-2) # wdStyleHeading1
    $h1.Font.Name = "Times New Roman"
    $h1.Font.Size = 15
    $h1.Font.Bold = $true
    $h1.Font.Color = 0 # Black
    $h1.ParagraphFormat.SpaceBefore = 10
    $h1.ParagraphFormat.SpaceAfter = 4
    $h1.ParagraphFormat.KeepWithNext = $true

    $h2 = $doc.Styles.Item(-3) # wdStyleHeading2
    $h2.Font.Name = "Times New Roman"
    $h2.Font.Size = 13.5
    $h2.Font.Bold = $true
    $h2.Font.Color = 0
    $h2.ParagraphFormat.SpaceBefore = 8
    $h2.ParagraphFormat.SpaceAfter = 3
    $h2.ParagraphFormat.KeepWithNext = $true

    $h3 = $doc.Styles.Item(-4) # wdStyleHeading3
    $h3.Font.Name = "Times New Roman"
    $h3.Font.Size = 13
    $h3.Font.Bold = $true
    $h3.Font.Color = 0
    $h3.ParagraphFormat.SpaceBefore = 6
    $h3.ParagraphFormat.SpaceAfter = 2
    $h3.ParagraphFormat.KeepWithNext = $true

    $sel = $word.Selection

    function Set-NormalText {
        $sel.Style = -1
        $sel.Font.Name = "Times New Roman"
        $sel.Font.Size = 13
        $sel.Font.Bold = $false
        $sel.Font.Italic = $false
        $sel.Font.Color = 0
        $sel.ParagraphFormat.Alignment = 3 # wdAlignParagraphJustify
        $sel.ParagraphFormat.LineSpacingRule = 5 # wdLineSpaceMultiple
        $sel.ParagraphFormat.LineSpacing = $bodyLineSpacing
        $sel.ParagraphFormat.SpaceBefore = 0
        $sel.ParagraphFormat.SpaceAfter = [int]$bodySpaceAfter
    }

    function Add-H1($title) {
        $sel.Style = -2
        $sel.Font.Name = "Times New Roman"
        $sel.Font.Size = 15
        $sel.Font.Bold = $true
        $sel.Font.Color = 0
        $sel.ParagraphFormat.Alignment = 0 # Left
        $sel.ParagraphFormat.SpaceBefore = 10
        $sel.ParagraphFormat.SpaceAfter = 4
        $sel.TypeText($title)
        $sel.TypeParagraph()
        Set-NormalText
    }

    function Add-H2($title) {
        $sel.Style = -3
        $sel.Font.Name = "Times New Roman"
        $sel.Font.Size = 13.5
        $sel.Font.Bold = $true
        $sel.Font.Color = 0
        $sel.ParagraphFormat.Alignment = 0 # Left
        $sel.ParagraphFormat.SpaceBefore = 8
        $sel.ParagraphFormat.SpaceAfter = 3
        $sel.TypeText($title)
        $sel.TypeParagraph()
        Set-NormalText
    }

    function Add-H3($title) {
        $sel.Style = -4
        $sel.Font.Name = "Times New Roman"
        $sel.Font.Size = 13
        $sel.Font.Bold = $true
        $sel.Font.Color = 0
        $sel.ParagraphFormat.Alignment = 0 # Left
        $sel.ParagraphFormat.SpaceBefore = 6
        $sel.ParagraphFormat.SpaceAfter = 2
        $sel.TypeText($title)
        $sel.TypeParagraph()
        Set-NormalText
    }

    function Add-P($text) {
        Set-NormalText
        $sel.TypeText($text)
        $sel.TypeParagraph()
    }

    function Add-ImageItem($filePath, $caption, $desc) {
        if (Test-Path $filePath) {
            $sel.ParagraphFormat.Alignment = 1 # Center
            $sel.ParagraphFormat.SpaceBefore = 4
            $sel.ParagraphFormat.SpaceAfter = 2
            $pic = $sel.InlineShapes.AddPicture($filePath)
            $pic.LockAspectRatio = $true
            $pic.Width = [float]$targetImgWidth
            $sel.TypeParagraph()

            $sel.Font.Name = "Times New Roman"
            $sel.Font.Size = 11
            $sel.Font.Bold = $true
            $sel.Font.Italic = $true
            $sel.ParagraphFormat.Alignment = 1 # Center
            $sel.ParagraphFormat.SpaceBefore = 0
            $sel.ParagraphFormat.SpaceAfter = 2
            $sel.TypeText($caption)
            $sel.TypeParagraph()

            if ($desc -and $desc.Length -gt 0) {
                $sel.Font.Name = "Times New Roman"
                $sel.Font.Size = 11
                $sel.Font.Bold = $false
                $sel.Font.Italic = $true
                $sel.ParagraphFormat.Alignment = 1 # Center
                $sel.ParagraphFormat.SpaceBefore = 0
                $sel.ParagraphFormat.SpaceAfter = 4
                $sel.TypeText("($desc)")
                $sel.TypeParagraph()
            }
            Set-NormalText
        }
    }

    # ==========================================
    # 1. TRANG BÌA (Cover Page)
    # ==========================================
    $sel.ParagraphFormat.Alignment = 1 # Center
    $sel.Font.Name = "Times New Roman"
    $sel.Font.Size = 14
    $sel.Font.Bold = $true
    $sel.ParagraphFormat.SpaceBefore = 0
    $sel.ParagraphFormat.SpaceAfter = 2
    $sel.TypeText("BỘ GIÁO DỤC VÀ ĐÀO TẠO`n")
    $sel.TypeText($p1.university + "`n")
    $sel.TypeText($p1.faculty + "`n`n")

    $sel.Font.Size = 16
    $sel.Font.Bold = $true
    $sel.TypeText($p1.subject + "`n`n`n")

    $sel.Font.Size = 22
    $sel.Font.Bold = $true
    $sel.TypeText("BÁO CÁO ĐỒ ÁN MÔN HỌC`n`n")

    $sel.Font.Size = 18
    $sel.Font.Bold = $true
    $sel.TypeText("ĐỀ TÀI:`n")
    $sel.TypeText($p1.title + "`n`n`n`n")

    $sel.ParagraphFormat.Alignment = 0 # Left
    $sel.Font.Size = 13
    $sel.Font.Bold = $false
    $sel.ParagraphFormat.LeftIndent = 120
    $sel.ParagraphFormat.SpaceAfter = 4
    $sel.TypeText("Giáo viên hướng dẫn:`t" + $p1.lecturer + "`n")
    $sel.TypeText("Sinh viên thực hiện:`t" + $p1.student_name + "`n")
    $sel.TypeText("Mã sinh viên:`t`t" + $p1.student_id + "`n")
    $sel.TypeText("Lớp:`t`t`t" + $p1.student_class + "`n")
    $sel.TypeText("Khóa học:`t`t`t" + $p1.academic_year + "`n`n`n`n`n")

    $sel.ParagraphFormat.LeftIndent = 0
    $sel.ParagraphFormat.Alignment = 1 # Center
    $sel.Font.Size = 13
    $sel.Font.Bold = $true
    $sel.TypeText($p1.location + "`n")
    $sel.InsertBreak(7) # wdPageBreak

    # ==========================================
    # 2. PHIẾU GIAO ĐỒ ÁN
    # ==========================================
    $sel.ParagraphFormat.Alignment = 1 # Center
    $sel.Font.Name = "Times New Roman"
    $sel.Font.Size = 13
    $sel.Font.Bold = $true
    $sel.ParagraphFormat.SpaceBefore = 0
    $sel.ParagraphFormat.SpaceAfter = 2
    $sel.TypeText("TRƯỜNG ĐH SPKT VINH`t`tCỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM`n")
    $sel.TypeText("KHOA CÔNG NGHỆ THÔNG TIN`t`t`tĐộc lập - Tự do - Hạnh phúc`n`n")

    $sel.Font.Size = 16
    $sel.Font.Bold = $true
    $sel.TypeText("PHIẾU GIAO ĐỒ ÁN MÔN HỌC`n")
    $sel.Font.Size = 13
    $sel.TypeText("MÔN HỌC: " + $p1.subject + "`n`n")

    $sel.ParagraphFormat.Alignment = 3 # Justify
    $sel.Font.Size = 13
    $sel.Font.Bold = $false
    $sel.ParagraphFormat.SpaceAfter = 3

    $sel.TypeText("Họ và tên Sinh viên: " + $p1.student_name + "`t`tMã số SV: " + $p1.student_id + "`n")
    $sel.TypeText("Lớp: " + $p1.student_class + "`t`t`t`tNgành: Công nghệ Thông tin`n")
    $sel.TypeText("Ngày giao đồ án: " + $p1.date_start + "`t`t`tNgày hoàn thành: " + $p1.date_end + "`n")
    $sel.Font.Bold = $true
    $sel.TypeText("Tên đồ án: " + $p1.title + "`n`n")

    $sel.Font.Bold = $true
    $sel.TypeText("1. Nhiệm vụ của đồ án:`n")
    $sel.Font.Bold = $false
    foreach ($task in $p1.phieu_giao.tasks) {
        $sel.TypeText("• " + $task + "`n")
    }
    $sel.TypeText("`n")

    $sel.Font.Bold = $true
    $sel.TypeText("2. Theo dõi quá trình thực hiện đồ án:`n")
    $sel.Font.Bold = $false

    # Schedule Table
    $tSched = $doc.Tables.Add($sel.Range, 5, 4)
    $tSched.Borders.Enable = $true
    $tSched.Rows.Alignment = 1
    $tSched.Rows.Item(1).Shading.BackgroundPatternColor = 0xEDEDED
    $tSched.Rows.Item(1).Range.Font.Bold = $true
    $tSched.Rows.Item(1).Range.Font.Size = 11

    $tSched.Cell(1,1).Range.Text = "STT"
    $tSched.Cell(1,2).Range.Text = "Thời gian"
    $tSched.Cell(1,3).Range.Text = "Nội dung kiểm tra tiến độ"
    $tSched.Cell(1,4).Range.Text = "Kết quả dự kiến"

    $tSched.Columns.Item(1).Width = 35
    $tSched.Columns.Item(2).Width = 85
    $tSched.Columns.Item(3).Width = 230
    $tSched.Columns.Item(4).Width = 145

    for ($i = 0; $i -lt $p1.phieu_giao.schedule.Count; $i++) {
        $row = $p1.phieu_giao.schedule[$i]
        $rIdx = $i + 2
        $tSched.Cell($rIdx, 1).Range.Text = $row.stt.ToString()
        $tSched.Cell($rIdx, 2).Range.Text = $row.time
        $tSched.Cell($rIdx, 3).Range.Text = $row.content
        $tSched.Cell($rIdx, 4).Range.Text = $row.result
        $tSched.Rows.Item($rIdx).Range.Font.Size = 10.5
    }

    $sel.EndKey(6) # wdStory
    $sel.TypeParagraph()
    $sel.ParagraphFormat.Alignment = 3
    $sel.Font.Size = 12
    $sel.TypeText("`n3. Ý kiến đồng ý cho bảo vệ của Bộ môn và Giáo viên hướng dẫn:`n")
    $sel.TypeText("....................................................................................................................................................`n`n")

    $sel.ParagraphFormat.Alignment = 1 # Center
    $sel.TypeText("TRƯỞNG KHOA`t`t`tGIÁO VIÊN HƯỚNG DẪN`t`t`tSINH VIÊN THỰC HIỆN`n")
    $sel.TypeText(" (Ký và ghi rõ họ tên)`t`t`t    (Ký và ghi rõ họ tên)`t`t`t     (Ký và ghi rõ họ tên)`n`n`n`n")
    $sel.TypeText($p1.dean + "`t`t`t" + $p1.lecturer + "`t`t`t" + $p1.student_name + "`n")
    $sel.InsertBreak(7) # wdPageBreak

    # ==========================================
    # 3. MỤC LỤC TỰ ĐỘNG
    # ==========================================
    $sel.ParagraphFormat.Alignment = 1 # Center
    $sel.Font.Name = "Times New Roman"
    $sel.Font.Size = 16
    $sel.Font.Bold = $true
    $sel.ParagraphFormat.SpaceBefore = 6
    $sel.ParagraphFormat.SpaceAfter = 12
    $sel.TypeText("MỤC LỤC`n`n")

    $tocRange = $sel.Range
    $toc = $doc.TablesOfContents.Add($tocRange, $true, 1, 3)
    $sel.EndKey(6)
    $sel.InsertBreak(7) # wdPageBreak

    # ==========================================
    # 4. LỜI NÓI ĐẦU
    # ==========================================
    Add-H1("LỜI NÓI ĐẦU")
    foreach ($p in $p1.loi_noi_dau) {
        Add-P($p)
    }

    # ==========================================
    # 5. PHẦN MỞ ĐẦU
    # ==========================================
    Add-H1("PHẦN MỞ ĐẦU")
    Add-H2("1. Lý do chọn đề tài")
    Add-P($p1.phan_mo_dau.ly_do)

    Add-H2("2. Mục tiêu xây dựng website")
    foreach ($m in $p1.phan_mo_dau.muc_tieu) {
        Add-P("• " + $m)
    }

    Add-H2("3. Đối tượng và phạm vi nghiên cứu")
    foreach ($d in $p1.phan_mo_dau.doi_tuong_pham_vi) {
        Add-P("• " + $d)
    }

    Add-H2("4. Phương pháp thực hiện")
    foreach ($pm in $p1.phan_mo_dau.phuong_phap) {
        Add-P("• " + $pm)
    }

    Add-H2("5. Cấu trúc báo cáo")
    Add-P($p1.phan_mo_dau.cau_truc)

    # ==========================================
    # SECTION BREAK HERE: PAGE NUMBERING STARTS AT CHƯƠNG 1
    # ==========================================
    $sel.InsertBreak(2) # wdSectionBreakNextPage
    $sec2 = $doc.Sections.Item(2)
    $sec2.Footers.Item(1).LinkToPrevious = $false
    $sec2.Footers.Item(1).PageNumbers.RestartNumberingAtSection = $true
    $sec2.Footers.Item(1).PageNumbers.StartingNumber = 1
    $sec2.Footers.Item(1).PageNumbers.Add(2, $true) | Out-Null # Center align

    # ==========================================
    # 6. CHƯƠNG 1: TỔNG QUAN ĐỀ TÀI (PAGE 1 STARTS HERE)
    # ==========================================
    Add-H1($p1.chuong1.title)
    foreach ($sec in $p1.chuong1.sections) {
        Add-H2($sec.title)
        foreach ($p in $sec.paragraphs) {
            Add-P($p)
        }
    }
    $sel.InsertBreak(7)

    # ==========================================
    # 7. CHƯƠNG 2: PHÂN TÍCH VÀ THIẾT KẾ HỆ THỐNG
    # ==========================================
    Add-H1($p2.title)
    foreach ($sec in $p2.sections) {
        Add-H2($sec.title)
        if ($sec.paragraphs) {
            foreach ($p in $sec.paragraphs) {
                Add-P($p)
            }
        }

        # Diagrams
        if ($sec.diagrams) {
            foreach ($diag in $sec.diagrams) {
                $diagFile = "$diagDir\" + $diag.file
                Add-ImageItem $diagFile $diag.caption $diag.desc
            }
        }

        # Use cases spec tables
        if ($sec.use_cases) {
            foreach ($uc in $sec.use_cases) {
                Add-H3($uc.name)
                $tUC = $doc.Tables.Add($sel.Range, 4, 2)
                $tUC.Borders.Enable = $true
                $tUC.Rows.Alignment = 1
                $tUC.Rows.Item(1).Range.Font.Size = 11
                $tUC.Columns.Item(1).Width = 110
                $tUC.Columns.Item(2).Width = 380

                $tUC.Cell(1,1).Range.Text = "Tác nhân"
                $tUC.Cell(1,1).Range.Font.Bold = $true
                $tUC.Cell(1,2).Range.Text = $uc.actor

                $tUC.Cell(2,1).Range.Text = "Tiền điều kiện"
                $tUC.Cell(2,1).Range.Font.Bold = $true
                $tUC.Cell(2,2).Range.Text = $uc.precondition

                $tUC.Cell(3,1).Range.Text = "Hậu điều kiện"
                $tUC.Cell(3,1).Range.Font.Bold = $true
                $tUC.Cell(3,2).Range.Text = $uc.postcondition

                $tUC.Cell(4,1).Range.Text = "Luồng sự kiện"
                $tUC.Cell(4,1).Range.Font.Bold = $true
                $stepsText = ""
                foreach ($st in $uc.steps) { $stepsText += $st + "`n" }
                $tUC.Cell(4,2).Range.Text = $stepsText.TrimEnd()

                $sel.EndKey(6)
                $sel.TypeParagraph()
                Set-NormalText
            }
        }

        # Database tables
        if ($sec.tables) {
            foreach ($tbl in $sec.tables) {
                Add-H3("Bảng: " + $tbl.name + " (" + $tbl.meaning + ")")
                $numRows = $tbl.columns.Count + 1
                $tDB = $doc.Tables.Add($sel.Range, $numRows, 5)
                $tDB.Borders.Enable = $true
                $tDB.Rows.Alignment = 1
                $tDB.Rows.Item(1).Shading.BackgroundPatternColor = 0xF0F0F0
                $tDB.Rows.Item(1).Range.Font.Bold = $true
                $tDB.Rows.Item(1).Range.Font.Size = 10.5

                $tDB.Cell(1,1).Range.Text = "Tên cột"
                $tDB.Cell(1,2).Range.Text = "Kiểu dữ liệu"
                $tDB.Cell(1,3).Range.Text = "Khóa"
                $tDB.Cell(1,4).Range.Text = "Null"
                $tDB.Cell(1,5).Range.Text = "Mô tả ý nghĩa"

                $tDB.Columns.Item(1).Width = 95
                $tDB.Columns.Item(2).Width = 105
                $tDB.Columns.Item(3).Width = 45
                $tDB.Columns.Item(4).Width = 35
                $tDB.Columns.Item(5).Width = 210

                for ($c = 0; $c -lt $tbl.columns.Count; $c++) {
                    $col = $tbl.columns[$c]
                    $r = $c + 2
                    $tDB.Cell($r, 1).Range.Text = $col.col
                    $tDB.Cell($r, 2).Range.Text = $col.type
                    $tDB.Cell($r, 3).Range.Text = $col.key
                    $tDB.Cell($r, 4).Range.Text = $col.null
                    $tDB.Cell($r, 5).Range.Text = $col.desc
                    $tDB.Rows.Item($r).Range.Font.Size = 10
                }

                $sel.EndKey(6)
                $sel.TypeParagraph()
                Set-NormalText
            }
        }
    }
    $sel.InsertBreak(7)

    # ==========================================
    # 8. CHƯƠNG 3: XÂY DỰNG VÀ TRIỂN KHAI WEBSITE
    # ==========================================
    Add-H1($p3.title)
    foreach ($sec in $p3.sections) {
        Add-H2($sec.title)
        if ($sec.paragraphs) {
            foreach ($p in $sec.paragraphs) {
                Add-P($p)
            }
        }
        if ($sec.images) {
            foreach ($img in $sec.images) {
                $imgPath = "$imgDir\" + $img.file
                Add-ImageItem $imgPath $img.caption $img.desc
            }
        }
    }
    $sel.InsertBreak(7)

    # ==========================================
    # 9. CHƯƠNG 4: KẾT QUẢ THỰC HIỆN VÀ KIỂM THỬ
    # ==========================================
    Add-H1($p4.chuong4.title)
    foreach ($sec in $p4.chuong4.sections) {
        Add-H2($sec.title)
        if ($sec.paragraphs) {
            foreach ($p in $sec.paragraphs) {
                Add-P($p)
            }
        }

        # Test cases table
        if ($sec.test_cases) {
            $numRows = $sec.test_cases.Count + 1
            $tTC = $doc.Tables.Add($sel.Range, $numRows, 6)
            $tTC.Borders.Enable = $true
            $tTC.Rows.Alignment = 1
            $tTC.Rows.Item(1).Shading.BackgroundPatternColor = 0xEDEDED
            $tTC.Rows.Item(1).Range.Font.Bold = $true
            $tTC.Rows.Item(1).Range.Font.Size = 10.5

            $tTC.Cell(1,1).Range.Text = "STT"
            $tTC.Cell(1,2).Range.Text = "Mã TC"
            $tTC.Cell(1,3).Range.Text = "Chức năng kiểm thử"
            $tTC.Cell(1,4).Range.Text = "Dữ liệu đầu vào"
            $tTC.Cell(1,5).Range.Text = "Kết quả thực tế"
            $tTC.Cell(1,6).Range.Text = "Đánh giá"

            $tTC.Columns.Item(1).Width = 25
            $tTC.Columns.Item(2).Width = 40
            $tTC.Columns.Item(3).Width = 105
            $tTC.Columns.Item(4).Width = 140
            $tTC.Columns.Item(5).Width = 140
            $tTC.Columns.Item(6).Width = 45

            for ($t = 0; $t -lt $sec.test_cases.Count; $t++) {
                $tc = $sec.test_cases[$t]
                $r = $t + 2
                $tTC.Cell($r, 1).Range.Text = $tc.stt.ToString()
                $tTC.Cell($r, 2).Range.Text = $tc.id
                $tTC.Cell($r, 3).Range.Text = $tc.feature
                $tTC.Cell($r, 4).Range.Text = $tc.input
                $tTC.Cell($r, 5).Range.Text = $tc.actual
                $tTC.Cell($r, 6).Range.Text = $tc.result
                $tTC.Cell($r, 6).Range.Font.Bold = $true
                $tTC.Rows.Item($r).Range.Font.Size = 9.5
            }

            $sel.EndKey(6)
            $sel.TypeParagraph()
            Set-NormalText
        }
    }
    $sel.InsertBreak(7)

    # ==========================================
    # 10. CHƯƠNG 5: KẾT LUẬN VÀ HƯỚNG PHÁT TRIỂN
    # ==========================================
    Add-H1($p4.chuong5.title)
    foreach ($sec in $p4.chuong5.sections) {
        Add-H2($sec.title)
        if ($sec.paragraphs) {
            foreach ($p in $sec.paragraphs) {
                Add-P($p)
            }
        }
    }
    $sel.InsertBreak(7)

    # ==========================================
    # 11. TÀI LIỆU THAM KHẢO
    # ==========================================
    Add-H1("TÀI LIỆU THAM KHẢO")
    foreach ($ref in $p4.tai_lieu_tham_khao) {
        Add-P($ref)
    }

    # ==========================================
    # UPDATE TOC & CALCULATE PAGES
    # ==========================================
    Write-Host "Updating Table of Contents..."
    try {
        $toc.Update()
    } catch {
        Write-Host "TOC update exception: " $_.Exception.Message
    }

    $actualPages = $doc.ComputeStatistics(2) # 2 = wdStatisticPages
    Write-Host "===> Current Total Pages: $actualPages <==="
    return @{ doc = $doc; pages = $actualPages }
}

# Calibration settings:
$targetImgWidth = 320
$bodySpaceAfter = 2
$bodyLineSpacing = 16.0

$res = Build-Document $targetImgWidth $bodySpaceAfter $bodyLineSpacing
$doc = $res.doc
$pages = $res.pages

Write-Host "Result: $pages pages (Target: 45 pages)"

# If not exactly 45 pages, adjust slightly
if ($pages -ne 45) {
    Write-Host "Adjusting to hit 45 pages exactly..."
    $doc.Close(0)
    if ($pages -gt 45) {
        $diff = $pages - 45
        $targetImgWidth = [int][Math]::Max(280, 320 - ($diff * 10))
        $bodySpaceAfter = [int][Math]::Max(1, 2 - [Math]::Round($diff * 0.4))
        $bodyLineSpacing = [Math]::Max(14.5, 16.0 - ($diff * 0.3))
    } else {
        $diff = 45 - $pages
        $targetImgWidth = [int][Math]::Min(360, 320 + ($diff * 10))
        $bodySpaceAfter = [int][Math]::Min(4, 2 + [Math]::Round($diff * 0.4))
        $bodyLineSpacing = [Math]::Min(18.0, 16.0 + ($diff * 0.3))
    }
    $res = Build-Document $targetImgWidth $bodySpaceAfter $bodyLineSpacing
    $doc = $res.doc
    $pages = $res.pages
    Write-Host "Second pass result: $pages pages"
}

Write-Host ">>> Saving document to $docxPath1..."
$doc.SaveAs([ref]$docxPath1)

Write-Host ">>> Exporting PDF to $pdfPath1..."
try {
    $doc.ExportAsFixedFormat($pdfPath1, 17) # 17 = wdExportFormatPDF
} catch {
    Write-Host "PDF export error: " $_.Exception.Message
}

$doc.Close(0)
$word.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($word) | Out-Null

# Copy to backup location after Word has completely closed
Start-Sleep -Seconds 1
Copy-Item -Path $docxPath1 -Destination $docxPath2 -Force
Copy-Item -Path $pdfPath1 -Destination $pdfPath2 -Force

Write-Host "=========================================================="
Write-Host "HOAN THANH TAO BAO CAO DO AN (SO TRANG BAT DAU CHUONG 1)!"
Write-Host "Docx: $docxPath1 (Pages: $pages)"
Write-Host "PDF:  $pdfPath1"
Write-Host "=========================================================="
PSEOF;

// Write with UTF-8 BOM
$bom = "\xEF\xBB\xBF";
file_put_contents(__DIR__ . '/generate_report_45pages.ps1', $bom . $psCode);
echo "Successfully updated generate_report_45pages.ps1 with UTF-8 BOM (" . strlen($psCode) . " bytes)\n";

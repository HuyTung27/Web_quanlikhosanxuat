<?php
session_start();
require_once "../../config/db.php";

// Thiết lập múi giờ Việt Nam để lấy giờ chính xác
date_default_timezone_set('Asia/Ho_Chi_Minh');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maphieu    = $_POST['maphieu'];
    $loaiphieu  = $_POST['loaiphieu'];
    $manhanvien = $_POST['manhanvien'];
    $makho      = $_POST['makho'];
    $madoitac   = $_POST['madoitac'];
    
    // LẤY NGÀY GIỜ: 
    // Nếu form gửi '2023-10-25', kết quả sẽ là '2023-10-25 14:30:05'
    $ngay_input = $_POST['ngay']; 
    $gio_hien_tai = date('H:i:s');
    $ngay_full = $ngay_input . ' ' . $gio_hien_tai;

    $ds_mahang  = $_POST['mahanghoa'] ?? [];
    $ds_soluong = $_POST['soluong'] ?? [];
    $ds_dongia  = $_POST['dongia'] ?? [];

    if (empty($ds_mahang)) {
        die("Lỗi: Phiếu phải có ít nhất một mặt hàng!");
    }

    try {
        $conn->beginTransaction();

        // 2. LƯU VÀO BẢNG Phieu (Sử dụng biến $ngay_full)
        $sqlPhieu = "INSERT INTO Phieu (Maphieu, LoaiPhieu, MaNhanVien, MaKho, MaDoiTac, Ngay) 
                     VALUES (:maphieu, :loaiphieu, :manhanvien, :makho, :madoitac, :ngay)";
        $stmtPhieu = $conn->prepare($sqlPhieu);
        $stmtPhieu->execute([
            ':maphieu'    => $maphieu,
            ':loaiphieu'  => $loaiphieu,
            ':manhanvien' => $manhanvien,
            ':makho'      => $makho,
            ':madoitac'   => $madoitac,
            ':ngay'       => $ngay_full // Dữ liệu DATETIME
        ]);

        // ... (Giữ nguyên phần mã xử lý Chitietphieu bên dưới) ...
        
        // 3. CHUẨN BỊ MÃ CHI TIẾT PHIẾU TỰ ĐỘNG
        $sqlMaxCTP = "SELECT MaChiTietPhieu FROM Chitietphieu ORDER BY MaChiTietPhieu DESC LIMIT 1";
        $stmtMaxCTP = $conn->query($sqlMaxCTP);
        $lastCTP = $stmtMaxCTP->fetchColumn();
        $currentNum = $lastCTP ? (int)substr($lastCTP, 3) : 0;

        $sqlCT = "INSERT INTO Chitietphieu (MaChiTietPhieu, MaPhieu, MaHang, SoLuong, DonGia, TrangThai) 
                  VALUES (:mactp, :maphieu, :mahang, :soluong, :dongia, :trangthai)";
        $stmtCT = $conn->prepare($sqlCT);

        foreach ($ds_mahang as $index => $mahang) {
            $currentNum++;
            $newMaCTP = 'CTP' . str_pad($currentNum, 3, '0', STR_PAD_LEFT);
            $stmtCT->execute([
                ':mactp'     => $newMaCTP,
                ':maphieu'   => $maphieu,
                ':mahang'    => $mahang,
                ':soluong'   => $ds_soluong[$index],
                ':dongia'    => $ds_dongia[$index],
                ':trangthai' => 'Chờ duyệt'
            ]);
        }

        $conn->commit();
        $redirectFile = ($loaiphieu === 'NHAP') ? '/HTML/Phieu/phieu_nhap.php' : '/HTML/Phieu/phieu_xuat.php';

        echo "<script>
                alert('Tạo phiếu $maphieu thành công!');
                window.location.href = '$redirectFile';
            </script>";

    } catch (Exception $e) {
        $conn->rollBack();
        die("Lỗi hệ thống: " . $e->getMessage());
    }
}
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../../config/db.php';

// 1. Xử lý thời gian
$tu_ngay  = $_GET['tu_ngay'] ?? date('Y-m-01'); 
$den_ngay = $_GET['den_ngay'] ?? date('Y-m-d'); 

// Tạo mốc cuối ngày để không sót dữ liệu DATETIME
$den_ngay_full = $den_ngay . ' 23:59:59';

$search   = $_GET['search'] ?? '';
$isAjax   = isset($_GET['ajax']);

// 2. Điều kiện lọc
$where_clause = "p.LoaiPhieu = 'Nhap' AND ctk.SoLuongNhap > 0 AND p.Ngay BETWEEN :tu_ngay AND :den_ngay";
$params = [
    ':tu_ngay' => $tu_ngay,
    ':den_ngay' => $den_ngay_full // Quan trọng nhất ở đây
];

// Kết hợp điều kiện tìm kiếm nhanh nếu có
if ($search !== '') {
    $where_clause .= " AND (h.MaHang LIKE :kw OR h.TenHang LIKE :kw OR p.MaPhieu LIKE :kw)";
    $params[':kw'] = "%$search%";
}

$sql = "
SELECT h.MaHang, h.TenHang, h.DonVi, ctp.DonGia, ctk.SoLuongNhap, p.MaPhieu, p.Ngay,
       (ctk.SoLuongNhap * ctp.DonGia) AS ThanhTien
FROM hanghoa h
INNER JOIN chitietthekho ctk ON h.MaTheKho = ctk.MaTheKho
INNER JOIN phieu p ON ctk.MaPhieu = p.MaPhieu
INNER JOIN chitietphieu ctp ON ctp.MaPhieu = p.MaPhieu AND ctp.MaHang = h.MaHang
WHERE $where_clause
ORDER BY p.Ngay DESC, p.MaPhieu DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$ds_nhapkho = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- TÍNH TỔNG ---
$tong_sl = 0;
$tong_tien = 0;
foreach ($ds_nhapkho as $item) {
    $tong_sl += $item['SoLuongNhap'];
    $tong_tien += $item['ThanhTien'];
}

// Trả về dữ liệu cho Ajax
if ($isAjax) {
    if (empty($ds_nhapkho)) {
        echo "<tr><td colspan='7' style='text-align:center; padding: 20px;'>Không tìm thấy dữ liệu.</td></tr>";
    } else {
        foreach ($ds_nhapkho as $item) {
            echo "<tr>
                <td><b>{$item['MaPhieu']}</b><br><small>".date('d/m/Y', strtotime($item['Ngay']))."</small></td>
                <td>{$item['MaHang']}</td>
                <td>{$item['TenHang']}</td>
                <td style='text-align:center;'>{$item['DonVi']}</td>
                <td style='text-align:right;'>".number_format($item['SoLuongNhap'])."</td>
                <td style='text-align:right;'>".number_format($item['DonGia'])."</td>
                <td style='text-align:right; color: #27ae60; font-weight:bold;'>".number_format($item['ThanhTien'])."</td>
            </tr>";
        }
        // Dòng tổng cộng cho Ajax
        echo "<tr style='background: #f8f9fa; font-weight: bold; border-top: 2px solid #dee2e6;'>
                <td colspan='4' style='text-align: right;'>TỔNG CỘNG</td>
                <td style='text-align: right;'>".number_format($tong_sl)."</td>
                <td></td>
                <td style='text-align: right; color: #e74c3c;'>".number_format($tong_tien)."</td>
              </tr>";
    }
    exit;
}
?>
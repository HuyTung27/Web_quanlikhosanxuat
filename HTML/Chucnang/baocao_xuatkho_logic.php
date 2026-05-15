<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../../config/db.php';

// 1. NHẬN VÀ XỬ LÝ BIẾN THỜI GIAN
$tu_ngay  = $_GET['tu_ngay'] ?? date('Y-m-01');
$den_ngay = $_GET['den_ngay'] ?? date('Y-m-d');
$search   = $_GET['search'] ?? '';
$isAjax   = isset($_GET['ajax']);

// Chuyển mốc đến ngày thành cuối ngày (23:59:59) để khớp với kiểu dữ liệu DATETIME
$den_ngay_full = $den_ngay . ' 23:59:59';

// 2. CHUẨN BỊ SQL
$sql = "
SELECT 
    h.MaHang, 
    h.TenHang, 
    h.DonVi, 
    ctp.DonGia,
    ctk.SoLuongXuat,
    p.MaPhieu,
    p.Ngay,
    (ctk.SoLuongXuat * ctp.DonGia) AS ThanhTien
FROM hanghoa h
INNER JOIN chitietthekho ctk 
    ON h.MaTheKho = ctk.MaTheKho
INNER JOIN phieu p 
    ON ctk.MaPhieu = p.MaPhieu
INNER JOIN chitietphieu ctp
    ON ctp.MaPhieu = p.MaPhieu
   AND ctp.MaHang = h.MaHang
WHERE p.Ngay BETWEEN :tu_ngay AND :den_ngay
  AND p.LoaiPhieu = 'Xuat'
  AND ctk.SoLuongXuat > 0
";

$params = [
    ':tu_ngay' => $tu_ngay,
    ':den_ngay' => $den_ngay_full // Sử dụng biến đã có giờ phút giây
];

if ($search !== '') {
    $where_search = " AND (h.MaHang LIKE :kw OR h.TenHang LIKE :kw OR p.MaPhieu LIKE :kw)";
    $sql .= $where_search;
    $params[':kw'] = "%$search%";
}

$sql .= " ORDER BY p.Ngay DESC, p.MaPhieu DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$ds_xuatkho = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- TÍNH TỔNG CỘNG ---
$tong_sl = 0;
$tong_tien = 0;
foreach ($ds_xuatkho as $item) {
    $tong_sl += $item['SoLuongXuat'];
    $tong_tien += $item['ThanhTien'];
}

/* 3. AJAX TRẢ KẾT QUẢ VỚI ĐỊNH DẠNG NGÀY GIỜ CHI TIẾT */
if ($isAjax) {
    if (empty($ds_xuatkho)) {
        echo "<tr><td colspan='7' style='text-align:center; padding: 20px;'>Không có dữ liệu xuất hàng trong khoảng này.</td></tr>";
    } else {
        foreach ($ds_xuatkho as $item) {
            // Hiển thị thêm giờ:phút để người quản lý dễ theo dõi trình tự xuất
            $ngay_hien_thi = date('d/m/Y H:i', strtotime($item['Ngay']));
            
            echo "<tr>
                <td><b>{$item['MaPhieu']}</b><br><small>{$ngay_hien_thi}</small></td>
                <td>{$item['MaHang']}</td>
                <td>{$item['TenHang']}</td>
                <td style='text-align:center;'>{$item['DonVi']}</td>
                <td style='text-align:right; font-weight:bold; color: #e74c3c;'>".number_format($item['SoLuongXuat'])."</td>
                <td style='text-align:right;'>".number_format($item['DonGia'])."</td>
                <td style='text-align:right; font-weight:bold;'>".number_format($item['ThanhTien'])."</td>
            </tr>";
        }
        
        echo "<tr style='background: #fdf2f2; font-weight: bold; border-top: 2px solid #e74c3c;'>
            <td colspan='4' style='text-align:right;'>TỔNG CỘNG:</td>
            <td style='text-align:right; color: #e74c3c;'>".number_format($tong_sl)."</td>
            <td></td>
            <td style='text-align:right;'>".number_format($tong_tien)."</td>
        </tr>";
    }
    exit;
}
?>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../../config/db.php';

// 1. NHẬN BIẾN VÀ CHUẨN HÓA THỜI GIAN
$tu_ngay  = $_GET['tu_ngay'] ?? date('Y-m-01');
$den_ngay = $_GET['den_ngay'] ?? date('Y-m-d');
$search   = $_GET['search'] ?? '';
$isAjax   = isset($_GET['ajax']);

// Chuẩn hóa để lấy chính xác dữ liệu DATETIME
$tu_ngay_start = $tu_ngay . ' 00:00:00';
$den_ngay_end  = $den_ngay . ' 23:59:59';

// 2. SQL TRUY VẤN TỔN ĐẦU VÀ TỔN CUỐI (SỬA: Lấy bản ghi mới nhất theo MaChiTietTheKho DESC - thứ tự insert thực tế)
$sql = "
SELECT 
    h.MaHang,
    h.TenHang,
    h.DonVi,
    h.DuTruToiThieu,
    h.DuTruToiDa,
    h.MaTheKho,
    -- Tồn đầu kỳ: Bản ghi insert cuối cùng TRƯỚC thời điểm bắt đầu lọc
    COALESCE((
        SELECT ctk3.TonKhoLucSau 
        FROM chitietthekho ctk3
        INNER JOIN phieu p3 ON ctk3.MaPhieu = p3.MaPhieu
        WHERE ctk3.MaTheKho = h.MaTheKho 
          AND p3.Ngay < :tu_ngay_start
        ORDER BY ctk3.MaChiTietTheKho DESC
        LIMIT 1
    ), 0) AS TonDauKy,
    -- Tồn cuối kỳ: Bản ghi insert cuối cùng TRONG khoảng lọc
    COALESCE((
        SELECT ctk2.TonKhoLucSau
        FROM chitietthekho ctk2
        INNER JOIN phieu p2 ON ctk2.MaPhieu = p2.MaPhieu
        WHERE ctk2.MaTheKho = h.MaTheKho 
          AND p2.Ngay BETWEEN :tu_ngay_start AND :den_ngay_end
        ORDER BY ctk2.MaChiTietTheKho DESC
        LIMIT 1
    ), 0) AS TonCuoiKy
FROM hanghoa h
WHERE 1=1
";

$params = [
    ':tu_ngay_start' => $tu_ngay_start,
    ':den_ngay_end'  => $den_ngay_end
];

if ($search !== '') {
    $sql .= " AND (h.MaHang LIKE :kw OR h.TenHang LIKE :kw)";
    $params[':kw'] = "%$search%";
}

$sql .= " ORDER BY h.MaHang ASC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$ds_tonkho = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. XỬ LÝ KẾT QUẢ TRẢ VỀ (AJAX)
if ($isAjax) {
    if (empty($ds_tonkho)) {
        echo "<tr><td colspan='8' style='text-align:center; padding: 20px;'>Không có dữ liệu tồn kho trong khoảng này.</td></tr>";
    } else {
        foreach ($ds_tonkho as $hang) {
            // Nếu không có giao dịch trong kỳ → tồn cuối kỳ = tồn đầu kỳ (logic cũ giữ nguyên)
            $ton_cuoi = ($hang['TonCuoiKy'] == 0 && $hang['TonDauKy'] > 0) ? $hang['TonDauKy'] : $hang['TonCuoiKy'];

            // Logic 3 trạng thái: Thiếu - Thừa - An toàn
            $statusClass = 'success';
            $statusText = 'An toàn';

            if ($ton_cuoi < $hang['DuTruToiThieu']) {
                $statusClass = 'danger';
                $statusText = 'Thiếu hàng';
            } elseif ($hang['DuTruToiDa'] > 0 && $ton_cuoi > $hang['DuTruToiDa']) {
                $statusClass = 'warning';
                $statusText = 'Thừa hàng';
            }

            echo "<tr>
                <td><b>{$hang['MaHang']}</b></td>
                <td>{$hang['TenHang']}</td>
                <td>{$hang['DonVi']}</td>
                <td style='text-align:right;'>" . number_format($hang['TonDauKy']) . "</td>
                <td style='text-align:right; font-weight:bold; color: #2c3e50;'>" . number_format($ton_cuoi) . "</td>
                <td style='text-align:right; color: #7f8c8d;'>" . number_format($hang['DuTruToiThieu']) . "</td>
                <td style='text-align:right; color: #7f8c8d;'>" . number_format($hang['DuTruToiDa']) . "</td>
                <td><span class='status-badge $statusClass'>$statusText</span></td>
            </tr>";
        }
    }
    exit;
}

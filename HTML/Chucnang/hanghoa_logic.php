<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../../config/db.php';

if (!isset($_SESSION['user'])) {
    exit();
}

$user = $_SESSION['user'];
$chucvu = $user['ChucVu'];
$search = $_GET['search'] ?? '';

// 1. Ánh xạ Mã Kho
$maKho = "";
if (strpos($chucvu, 'Nhiên liệu') !== false) $maKho = "K01";
elseif (strpos($chucvu, 'Nguyên liệu') !== false) $maKho = "K02";
elseif (strpos($chucvu, 'Phụ tùng') !== false) $maKho = "K03";
elseif (strpos($chucvu, 'Thành phẩm') !== false) $maKho = "K04";

// 2. SQL - SỬA: Lấy bản ghi mới nhất theo MAX(MaChiTietTheKho) thay vì MAX(Ngay)
$sql = "SELECT h.MaHang, h.TenHang, h.DonVi, h.DuTruToiThieu, h.DuTruToiDa, h.MaTheKho,
               COALESCE(ct_latest.TonKhoLucSau, 0) AS TonHienTai
        FROM hanghoa h
        LEFT JOIN (
            -- Subquery lấy bản ghi có MaChiTietTheKho lớn nhất (mới nhất insert) cho mỗi Thẻ Kho
            SELECT ct.MaTheKho, ct.TonKhoLucSau
            FROM chitietthekho ct
            WHERE ct.MaChiTietTheKho = (
                SELECT MAX(ct2.MaChiTietTheKho)
                FROM chitietthekho ct2
                WHERE ct2.MaTheKho = ct.MaTheKho
            )
        ) ct_latest ON h.MaTheKho = ct_latest.MaTheKho
        WHERE h.MaKho = :maKho";

if ($search !== '') {
    $sql .= " AND (h.MaHang LIKE :search OR h.TenHang LIKE :search OR h.DonVi LIKE :search)";
}

$stmt = $conn->prepare($sql);
$params = [':maKho' => $maKho];
if ($search !== '') {
    $params[':search'] = "%$search%";
}
$stmt->execute($params);
$ds_hanghoa = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- PHẦN MỚI: Nếu là yêu cầu AJAX ---
if (isset($_GET['ajax'])) {
    if (!empty($ds_hanghoa)) {
        foreach ($ds_hanghoa as $hang) {
            $statusClass = ($hang['TonHienTai'] < $hang['DuTruToiThieu']) ? 'danger' : 'success';
            $statusText = ($hang['TonHienTai'] < $hang['DuTruToiThieu']) ? 'Cần nhập hàng' : 'An toàn';
            $tonKho = number_format($hang['TonHienTai']);
            $min = number_format($hang['DuTruToiThieu']);
            $max = number_format($hang['DuTruToiDa']);

            // Xử lý an toàn nếu MaTheKho rỗng
            $maTheKho = $hang['MaTheKho'] ?? '';

            echo "<tr>
                    <td><strong>{$hang['MaHang']}</strong></td>
                    <td>{$hang['TenHang']}</td>
                    <td>{$hang['DonVi']}</td>
                    <td class='inventory-num'>{$tonKho}</td>
                    <td>{$min}</td>
                    <td>{$max}</td>
                    <td><span class='status-badge {$statusClass}'>{$statusText}</span></td>
                    <td>";
            if ($maTheKho) {
                echo "<a href='chi_tiet_the_kho.php?ma_the_kho={$maTheKho}' class='btn-view'>
                        <i class='fas fa-history'></i> Xem thẻ kho
                      </a>";
            } else {
                echo "<span style='color: #aaa; font-size: 12px;'>Chưa có thẻ</span>";
            }
            echo "</td></tr>";
        }
    } else {
        echo "<tr><td colspan='8' style='text-align: center;'>Không tìm thấy hàng hóa.</td></tr>";
    }
    exit;
}

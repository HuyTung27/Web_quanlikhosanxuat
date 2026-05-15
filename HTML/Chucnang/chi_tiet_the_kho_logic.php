<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include '../../config/db.php';

$maTheKho = $_GET['ma_the_kho'] ?? '';

if (empty($maTheKho)) {
    die("Không tìm thấy mã thẻ kho.");
}

// 1. Lấy thông tin chung của hàng hóa
$sql_info = "SELECT h.*, k.TenKho FROM hanghoa h 
             JOIN kho k ON h.MaKho = k.MaKho 
             WHERE h.MaTheKho = :maTheKho";
$stmt_info = $conn->prepare($sql_info);
$stmt_info->execute([':maTheKho' => $maTheKho]);
$hang = $stmt_info->fetch(PDO::FETCH_ASSOC);

if (!$hang) { die("Hàng hóa không tồn tại."); }

// 2. Lấy lịch sử chi tiết (JOIN với bảng phieu để lấy Ngày)
// Giả định bảng phieu có cột MaPhieu và NgayLap
$sql_history = "SELECT ct.*, p.Ngay, p.LoaiPhieu 
                FROM chitietthekho ct
                LEFT JOIN phieu p ON ct.MaPhieu = p.MaPhieu
                WHERE ct.MaTheKho = :maTheKho
                ORDER BY ct.MaChiTietTheKho DESC";
$stmt_history = $conn->prepare($sql_history);
$stmt_history->execute([':maTheKho' => $maTheKho]);
$history = $stmt_history->fetchAll(PDO::FETCH_ASSOC);
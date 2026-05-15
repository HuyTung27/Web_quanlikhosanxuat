<?php
session_start();
require_once "../../config/db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit();
}

$taikhoan = trim($_POST['taikhoan'] ?? '');
$matkhau  = $_POST['matkhau'] ?? '';

if (empty($taikhoan) || empty($matkhau)) {
    $_SESSION['error'] = "Vui lòng nhập đầy đủ tài khoản và mật khẩu!";
    header("Location: login.php");
    exit();
}

$sql = "SELECT * FROM nhanvien WHERE Taikhoan = :taikhoan AND MatKhau = :matkhau";
$stmt = $conn->prepare($sql);
$stmt->execute([':taikhoan' => $taikhoan, ':matkhau' => $matkhau]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    $_SESSION['user'] = $user;
    $_SESSION['user_id'] = $user['MaNhanVien'];
    $chucvu = $user['ChucVu'];
    $tenNhanVien = $user['Ten']; 

    $loaiKho = "";
    if (strpos($chucvu, 'Thành phẩm') !== false) $loaiKho = "Thành phẩm";
    elseif (strpos($chucvu, 'Nguyên liệu') !== false) $loaiKho = "Nguyên liệu";
    elseif (strpos($chucvu, 'Nhiên liệu') !== false) $loaiKho = "Nhiên liệu";
    elseif (strpos($chucvu, 'Phụ tùng') !== false) $loaiKho = "Phụ tùng";
    
    $_SESSION['loai_kho'] = $loaiKho;

   // Điều hướng sau khi login thành công
    if ($chucvu === 'Giám đốc') {
        header("Location: ../Giaodien/giamdoc.php");
    } elseif (str_contains($chucvu, 'Quản lý kho')) {
        header("Location:  ../Giaodien/quanlykho.php");
    } elseif (str_contains($chucvu, 'Thủ kho')) {
        header("Location: ../Giaodien/thukho.php");
    } else {
        $_SESSION['error'] = "Chức vụ không hợp lệ!";
        header("Location: login.php");
    }
        exit();
} else {
    $_SESSION['error'] = "Tài khoản hoặc mật khẩu không đúng!";
    header("Location: login.php");
    exit();
}
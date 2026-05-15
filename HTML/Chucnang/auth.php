<?php
// auth.php - file này include ở đầu các trang cần bảo vệ
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Kiểm tra đã đăng nhập chưa
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    $_SESSION['error'] = "Bạn chưa đăng nhập!";
    header("Location: ../Chucnang/login.php"); // điều chỉnh đường dẫn cho phù hợp
    exit();
}

// 2. Kiểm tra thời gian không hoạt động (1 tiếng)
$session_lifetime = 3600; // 3600 giây = 1 tiếng

if (isset($_SESSION['last_activity'])) {
    $inactive_time = time() - $_SESSION['last_activity'];
    
    if ($inactive_time >= $session_lifetime) {
        session_unset();
        session_destroy();
        
        $_SESSION['error'] = "Phiên đăng nhập đã hết hạn do không hoạt động. Vui lòng đăng nhập lại!";
        header("Location: ../Chucnang/login.php");
        exit();
    }
}

// Cập nhật lại thời gian hoạt động
$_SESSION['last_activity'] = time();

// (Tùy chọn) Giới hạn thời gian đăng nhập tối đa bất kể hoạt động
/*
$max_total_time = 7200; // ví dụ: 2 tiếng kể từ lúc login
if (time() - $_SESSION['login_time'] >= $max_total_time) {
    session_unset();
    session_destroy();
    
    $_SESSION['error'] = "Đã hết thời gian phiên đăng nhập tối đa!";
    header("Location: ../../login.php");
    exit();
}
*/
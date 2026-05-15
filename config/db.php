<?php
$host = "127.0.0.1";
$port = 3306;
$dbname = "quanlykho";
$username = "root";      // đổi nếu bạn đặt khác
$password = "";          // đổi nếu có mật khẩu

try {
    $conn = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8",
        $username,
        $password
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Lỗi kết nối CSDL: " . $e->getMessage());
}

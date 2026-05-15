<?php
require_once "../../config/db.php";

if (isset($_GET['makho'])) {
    $makho = $_GET['makho'];
    
    // Truy vấn hàng hóa dựa trên makho (giả sử bảng HangHoa có cột makho)
    // Nếu cấu trúc của bạn khác (ví dụ qua bảng trung gian), hãy điều chỉnh SQL
    $sql = "SELECT mahang, tenhang FROM hanghoa WHERE makho = :makho";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['makho' => $makho]);
    $dsHangHoa = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($dsHangHoa) > 0) {
        echo '<option value="">-- Chọn hàng hóa --</option>';
        foreach ($dsHangHoa as $hh) {
            echo '<option value="'.htmlspecialchars($hh['mahang']).'">'.htmlspecialchars($hh['tenhang']).'</option>';
        }
    } else {
        echo '<option value="">Kho này chưa có hàng hóa</option>';
    }
}
?>
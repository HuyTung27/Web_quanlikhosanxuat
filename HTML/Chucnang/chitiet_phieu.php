<?php
session_start();

// Kiểm tra quyền
$user = $_SESSION['user'];
$chucvu = $user['ChucVu'] ?? '';

if (strpos($chucvu, 'Quản lý kho') === false) {
    exit("Bạn không có quyền truy cập trang này");
}

include '../../config/db.php';

// Kiểm tra mã phiếu
if (!isset($_GET['maphieu'])) {
    exit("Thiếu mã phiếu");
}

$maphieu = $_GET['maphieu'];

// Lấy chi tiết phiếu
$sql = "
    SELECT
        ctp.MaChiTietPhieu,
        ctp.MaPhieu,
        h.TenHang,
        ctp.SoLuong,
        ctp.DonGia,
        h.DonVi AS DonViTinh,
        (ctp.SoLuong * ctp.DonGia) AS ThanhTien,
        ctp.TrangThai
    FROM chitietphieu ctp
    JOIN hanghoa h ON ctp.MaHang = h.MaHang
    WHERE ctp.MaPhieu = :maphieu
";

$stmt = $conn->prepare($sql);
$stmt->execute(['maphieu' => $maphieu]);
$dsChiTiet = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết phiếu <?= htmlspecialchars($maphieu) ?></title>

    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css"
    />
    <link rel="stylesheet" href="../../../CSS/index.css" />
</head>
<body>

<header>
    <h1>Chi tiết phiếu: <?= htmlspecialchars($maphieu) ?></h1>
</header>

<div class="wrapper">
<?php include '../../JS/sidebar.php'; ?>

<main>
    <button onclick="history.back()" class="btn btn-secondary" style="margin-bottom:15px;">
    <i class="fas fa-arrow-left"></i> Quay lại
</button>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Mã CT Phiếu</th>
                    <th>Mã Phiếu</th>
                    <th>Tên hàng</th>
                    <th>Số lượng</th>
                    <th>Đơn giá</th>
                    <th>Đơn vị</th>
                    <th>Thành tiền</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($dsChiTiet) > 0): ?>
                <?php foreach ($dsChiTiet as $ct): ?>
                    <tr>
                        <td><?= htmlspecialchars($ct['MaChiTietPhieu']) ?></td>
                        <td><?= htmlspecialchars($ct['MaPhieu']) ?></td>
                        <td><?= htmlspecialchars($ct['TenHang']) ?></td>
                        <td><?= $ct['SoLuong'] ?></td>
                        <td><?= number_format($ct['DonGia']) ?></td>
                        <td><?= htmlspecialchars($ct['DonViTinh']) ?></td>
                        <td><?= number_format($ct['ThanhTien']) ?></td>
                        <td><?= htmlspecialchars($ct['TrangThai']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align:center;">
                        Phiếu chưa có chi tiết
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
</div>

</body>
</html>

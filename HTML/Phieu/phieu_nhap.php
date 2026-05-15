<?php
session_start();

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION['user'])) {
    header("Location: ../Chucnang/login.php");
    exit;
}

require_once "../../config/db.php";

$user = $_SESSION['user'];
$chucvu = $user['ChucVu'] ?? '';
$maNhanVien = $user['MaNhanVien'] ?? null;

if (strpos($chucvu, 'Quản lý kho') === false) {
    exit("Bạn không có quyền truy cập trang này");
}

$filterStatus = $_GET['filter'] ?? 'Tất cả';

// 2. XỬ LÝ HỦY PHIẾU
if (isset($_GET['action']) && $_GET['action'] === 'huy' && isset($_GET['maphieu'])) {
    $maPhieuHuy = $_GET['maphieu'];
    try {
        $conn->beginTransaction();
        $sqlHuy = "UPDATE chitietphieu SET TrangThai = 'Đã Hủy' WHERE MaPhieu = :maphieu AND TrangThai = 'Chờ duyệt'";
        $stmtHuy = $conn->prepare($sqlHuy);
        $stmtHuy->execute(['maphieu' => $maPhieuHuy]);
        $conn->commit();
        header("Location: " . strtok($_SERVER["REQUEST_URI"], '?') . "?filter=" . $filterStatus); 
        exit;
    } catch (Exception $e) {
        $conn->rollBack();
        echo "<script>alert('Lỗi: " . $e->getMessage() . "');</script>";
    }
}

// 3. SQL TRUY VẤN
$sql = "
    SELECT 
        p.Maphieu, k.tenkho, d.tendoitac, p.ngay,
        GROUP_CONCAT(DISTINCT ctp.TrangThai) as cacTrangThai
    FROM Phieu p
    JOIN Kho k ON p.makho = k.makho
    JOIN Doitac d ON p.madoitac = d.madoitac
    JOIN chitietphieu ctp ON p.Maphieu = ctp.MaPhieu
    WHERE p.loaiphieu = 'NHAP' AND p.manhanvien = :manhanvien
";

if ($filterStatus !== 'Tất cả') {
    $sql .= " AND ctp.TrangThai = :status ";
}

$sql .= " GROUP BY p.Maphieu ORDER BY p.ngay DESC";

$stmt = $conn->prepare($sql);
$params = ['manhanvien' => $maNhanVien];
if ($filterStatus !== 'Tất cả') { $params['status'] = $filterStatus; }
$stmt->execute($params);
$dsPhieu = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <title>Quản lý Nhập Kho</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link rel="stylesheet" href="../../CSS/index.css" />
    <style>
        /* Căn chỉnh bảng */
        table th, table td { 
            text-align: center; 
            vertical-align: middle; 
            padding: 12px 8px; 
        }

        /* Nút Chi tiết */
        .btn-view { 
            display: inline-flex; 
            align-items: center; 
            justify-content: center;
            text-decoration: none; 
            background-color: #17a2b8; 
            color: white !important; 
            padding: 6px 15px; 
            border-radius: 4px; 
            font-size: 13px;
            min-width: 100px;
        }
        .btn-view i { margin-left: 8px; }

        /* Nút Thùng rác */
        .btn-delete { 
            color: #dc3545; 
            font-size: 1.2rem; 
            text-decoration: none; 
            transition: 0.2s;
        }
        .btn-delete:hover { color: #a71d2a; transform: scale(1.1); }

        /* Thanh Toolbar */
        .toolbar {
            display: flex; gap: 20px; align-items: center; margin-bottom: 20px;
            background: #fff; padding: 15px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.08);
        }
        .search-container { position: relative; flex: 1; max-width: 350px; }
        .filter-container select { padding: 8px 12px; border-radius: 5px; border: 1px solid #ccc; }
    </style>
</head>
<body>
    <header><h1>Quản lý Nhập Kho</h1></header>

    <div class="wrapper">
        <?php include '../../JS/sidebar.php'; ?>
        <main>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h2 style="font-size: 1.5rem">Danh sách phiếu nhập</h2>
                <a href="taophieu.php?type=NHAP" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Tạo phiếu nhập mới
                </a>
            </div>

            <div class="toolbar">
                <div class="search-container">
                    <input type="text" id="searchInput" placeholder="Tìm kiếm nhanh..." style="width: 100%; padding: 8px 10px 8px 35px; border-radius: 5px; border: 1px solid #ddd;">
                    <i class="fas fa-search" style="position: absolute; left: 12px; top: 11px; color: #aaa;"></i>
                </div>
                <div class="filter-container">
                    <span>Trạng thái: </span>
                    <select onchange="location.href='?filter='+this.value">
                        <option value="Tất cả" <?= $filterStatus == 'Tất cả' ? 'selected' : '' ?>>Tất cả</option>
                        <option value="Chờ duyệt" <?= $filterStatus == 'Chờ duyệt' ? 'selected' : '' ?>>Chờ duyệt</option>
                        <option value="Đã Duyệt" <?= $filterStatus == 'Đã Duyệt' ? 'selected' : '' ?>>Đã Duyệt</option>
                        <option value="Đã Hủy" <?= $filterStatus == 'Đã Hủy' ? 'selected' : '' ?>>Đã Hủy</option>
                    </select>
                </div>
            </div>

            <div class="table-container">
                <table id="receiptTable">
                    <thead>
                        <tr>
                            <th>Mã phiếu</th>
                            <th>Tên Kho</th>
                            <th>Tên Đối Tác</th>
                            <th>Ngày nhập</th>
                            <th>Xem chi tiết</th>
                            <th>Hủy phiếu</th> </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($dsPhieu)): ?>
                            <?php foreach ($dsPhieu as $phieu): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($phieu['Maphieu']) ?></strong></td>
                                    <td><?= htmlspecialchars($phieu['tenkho']) ?></td>
                                    <td><?= htmlspecialchars($phieu['tendoitac']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($phieu['ngay'])) ?></td>
                                    <td>
                                        <a href="/HTML/Chucnang/chitiet_phieu.php?maphieu=<?= $phieu['Maphieu'] ?>" class="btn-view">
                                            Chi tiết <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                    <td>
                                        <?php 
                                        $trangThaiArray = explode(',', $phieu['cacTrangThai']);
                                        if (in_array('Chờ duyệt', $trangThaiArray)): 
                                        ?>
                                            <a href="?action=huy&maphieu=<?= $phieu['Maphieu'] ?>&filter=<?= $filterStatus ?>" 
                                               class="btn-delete" 
                                               onclick="return confirm('Hủy các mặt hàng chờ duyệt của phiếu <?= $phieu['Maphieu'] ?>?');">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        <?php else: ?>
                                            <span style="color: #ccc; font-size: 0.9rem;">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr id="noDataRow"><td colspan="6">Không có dữ liệu</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
    document.getElementById('searchInput').addEventListener('keyup', function() {
        let val = this.value.toLowerCase();
        let rows = document.querySelectorAll('#receiptTable tbody tr');
        rows.forEach(r => {
            if(r.id === 'noDataRow') return;
            r.style.display = r.textContent.toLowerCase().includes(val) ? '' : 'none';
        });
    });
    </script>
</body>
</html>
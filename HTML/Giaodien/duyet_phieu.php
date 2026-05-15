<?php

/**
 * MODULE: QUẢN LÝ DUYỆT PHIẾU NHẬP/XUẤT KHO
 * * Logic xử lý:
 * 1. Xác thực người dùng và phân quyền (Chỉ cho phép Thủ kho).
 * 2. Tự động xác định mã kho (K01-K04) dựa trên chức vụ của nhân viên.
 * 3. Truy vấn danh sách phiếu cần xử lý, tính toán số lượng mặt hàng tồn đọng.
 * 4. Hỗ trợ lọc phiếu theo trạng thái (Chờ duyệt/Hoàn thành).
 */

session_start();
header("Cache-Control: no-cache, must-revalidate");
require_once '../../config/db.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../Chucnang/login.php");
    exit();
}

$user = $_SESSION['user'];
$chucvu = $user['ChucVu'];
$maKho = $_SESSION['loai_kho'] ?? '';

if (strpos($chucvu, 'Thủ kho') === false) {
    die("Bạn không có quyền truy cập trang này!");
}

if (strpos($chucvu, 'Nguyên liệu') !== false) {
    $maKho = 'K02';
} elseif (strpos($chucvu, 'Nhiên liệu') !== false) {
    $maKho = 'K01';
} elseif (strpos($chucvu, 'Phụ tùng') !== false) {
    $maKho = 'K03';
} elseif (strpos($chucvu, 'Thành phẩm') !== false) {
    $maKho = 'K04';
}

if (empty($maKho)) {
    die("Lỗi: Chức vụ của bạn chưa được phân vào kho cụ thể. Vui lòng liên hệ Admin.");
}

$_SESSION['ma_kho'] = $maKho;
$filterStatus = $_GET['status'] ?? 'waiting';

try {
    $sql = "
    SELECT 
        p.MaPhieu, p.Ngay, p.LoaiPhieu, 
        dt.TenDoiTac, nv.Ten AS TenNhanVien,
        COUNT(CASE WHEN ctp.TrangThai != 'Đã hủy' THEN ctp.MaChiTietPhieu END) AS SoMatHang,
        SUM(CASE WHEN ctp.TrangThai IN ('Chờ duyệt', 'Chờ nhập thêm') THEN 1 ELSE 0 END) AS DangXuLy
    FROM phieu p
    LEFT JOIN doitac dt ON p.MaDoiTac = dt.MaDoiTac
    LEFT JOIN nhanvien nv ON p.MaNhanVien = nv.MaNhanVien
    LEFT JOIN chitietphieu ctp ON p.MaPhieu = ctp.MaPhieu
    WHERE p.MaKho = :maKho
    GROUP BY p.MaPhieu
    HAVING SoMatHang > 0 ";

    if ($filterStatus == 'waiting') {
        $sql .= " AND DangXuLy > 0";
    } elseif ($filterStatus == 'completed') {
        $sql .= " AND DangXuLy = 0";
    }

    $sql .= " ORDER BY p.Ngay DESC, p.MaPhieu DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute(['maKho' => $maKho]);
    $phieus = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Lỗi kết nối: " . $e->getMessage());
} ?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Duyệt Phiếu - Hệ thống kho</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link rel="stylesheet" href="../../CSS/index.css">
    <script src="../../JS/side_bar.js"></script>
    <script src="../../JS/index.js"></script>
    <style>
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-completed {
            background: #d1fae5;
            color: #065f46;
        }

        .status-pending {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-waiting-more {
            background: #fff7ed;
            color: #c2410c;
            border: 1px solid #fdba74;
        }

        .filter-bar {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid #f3f4f6;
        }

        .search-input-group {
            position: relative;
            width: 350px;
        }

        .search-input-group input {
            width: 100%;
            padding: 12px 15px 12px 40px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s;
            outline: none;
        }

        .search-input-group input:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .search-input-group i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }

        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: #fff;
            width: 90%;
            max-width: 900px;
            border-radius: 16px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            overflow: hidden;
            animation: slideDown 0.3s ease-out;
            display: flex;
            flex-direction: column;
            max-height: 85vh;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            padding: 20px 30px;
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1f2937;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-title i {
            color: #4f46e5;
        }

        .close-modal-btn {
            font-size: 1.5rem;
            color: #9ca3af;
            cursor: pointer;
            transition: color 0.2s;
            background: none;
            border: none;
        }

        .close-modal-btn:hover {
            color: #ef4444;
        }

        .modal-body {
            padding: 30px;
            overflow-y: auto;
            background: #f9fafb;
        }

        .btn-primary {
            background-color: #4f46e5;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-primary:hover {
            background-color: #4338ca;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        th {
            background: #f8fafc;
            text-align: left;
            padding: 15px;
            color: #64748b;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: #f8fafc;
        }
    </style>
</head>

<body>
    <header>
        <h1>Hệ thống quản lý kho</h1>
    </header>

    <div class="wrapper">
        <?php include '../../JS/sidebar.php'; ?>

        <main style="padding: 20px;">
            <div style="margin-bottom: 25px;">
                <h2 style="font-size: 1.8rem; color: #111827;">📋 Duyệt Phiếu Nhập/Xuất</h2>
                <p style="color: #6b7280;">Quản lý kho: <b><?= htmlspecialchars($maKho) ?></b></p>
            </div>

            <div class="filter-bar">
                <div style="display:flex; gap: 10px; align-items:center;">
                    <div class="search-input-group">
                        <i class="fas fa-search"></i>
                        <input list="phieuCodes" id="searchInput" placeholder="Tìm kiếm mã phiếu, đối tác...">
                    </div>

                    <select id="filterStatus" onchange="window.location.href='?status='+this.value"
                        style="padding: 12px; border-radius: 8px; border: 1px solid #e5e7eb; outline:none; cursor:pointer;">
                        <option value="waiting" <?= $filterStatus == 'waiting' ? 'selected' : '' ?>>⏳ Đang chờ duyệt</option>
                        <option value="completed" <?= $filterStatus == 'completed' ? 'selected' : '' ?>>✅ Đã hoàn thành</option>
                        <option value="all" <?= $filterStatus == 'all' ? 'selected' : '' ?>>📋 Tất cả phiếu</option>
                    </select>
                </div>

                <button onclick="location.reload()" class="btn-primary">
                    <i class="fas fa-sync-alt"></i> Làm mới
                </button>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Mã Phiếu</th>
                            <th>Đối tác</th>
                            <th>Người lập</th>
                            <th>Ngày tạo</th>
                            <th>Loại phiếu</th>
                            <th style="text-align: center;">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="phieuTable">
                        <?php if (empty($phieus)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center; padding:40px; color: #6b7280;">
                                    <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 10px; display:block;"></i>
                                    Hiện chưa có phiếu nào cần xử lý.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($phieus as $row): ?>
                                <tr>
                                    <td style="font-weight: 700; color: #4f46e5;">
                                        #<?php echo htmlspecialchars($row['MaPhieu']); ?>
                                    </td>
                                    <td>
                                        <div style="font-weight: 500;"><?php echo htmlspecialchars($row['TenDoiTac'] ?? '-'); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['TenNhanVien'] ?? '-'); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['Ngay'])); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo ($row['LoaiPhieu'] == 'NHAP') ? 'status-completed' : 'status-pending'; ?>">
                                            <?php echo ($row['LoaiPhieu'] == 'NHAP') ? 'Nhập kho' : 'Xuất kho'; ?>
                                        </span>

                                        <?php if ($row['DangXuLy'] > 0): ?>
                                            <div style="margin-top: 5px; font-size: 11px; color: #dc2626;">
                                                <i class="fas fa-exclamation-triangle"></i> Còn <b><?= $row['DangXuLy'] ?></b> mặt hàng cần xử lý
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <button onclick="xemChiTietPhieu('<?php echo htmlspecialchars($row['MaPhieu']); ?>')"
                                            class="btn" style="color:#4f46e5; background: #eef2ff; border-radius: 6px; padding: 6px 12px; border:none; cursor:pointer;"
                                            title="Xem chi tiết">
                                            Xử lý phiếu <i class="fas fa-chevron-right" style="margin-left: 5px;"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <div id="detailModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">
                    <i class="fas fa-file-invoice"></i> <span id="modalTitle">Chi tiết phiếu</span>
                </div>
                <button class="close-modal-btn" onclick="closeModalDetail()">&times;</button>
            </div>

            <div id="modalBody" class="modal-body">
            </div>
        </div>
    </div>

    <script>
        /**
         * CLIENT-SIDE LOGIC
         * * Quản lý tương tác người dùng:
         * - Tìm kiếm & Lọc phiếu trực tiếp trên bảng.
         * - Xử lý Modal: Hiển thị form chi tiết và load dữ liệu qua AJAX.
         * - Xử lý Duyệt: Gửi request cập nhật trạng thái và tự động làm mới nội dung.
         * - Quản lý trạng thái: Sử dụng cờ 'flagThayDoi' để xác định khi nào cần reload trang danh sách.
         */

        let flagThayDoi = false;

        document.getElementById('searchInput').addEventListener('input', function() {
            let filter = this.value.toUpperCase();
            let rows = document.querySelectorAll('#phieuTable tr');
            rows.forEach(row => {
                let text = row.textContent.toUpperCase();
                row.style.display = text.indexOf(filter) > -1 ? '' : 'none';
            });
        });

        function xemChiTietPhieu(maPhieu) {
            flagThayDoi = false;
            document.getElementById('modalTitle').textContent = 'Chi tiết phiếu #' + maPhieu;
            document.getElementById('detailModal').style.display = 'flex';
            loadNoiDungPhieu(maPhieu);
        }

        function loadNoiDungPhieu(maPhieu) {
            document.getElementById('modalBody').innerHTML = `<div style="text-align:center; padding: 50px;"><i class="fas fa-spinner fa-spin"></i> Đang tải...</div>`;

            fetch(`../Chucnang/thaotac_duyetphieu.php?maphieu=${encodeURIComponent(maPhieu)}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('modalBody').innerHTML = html;
                })
                .catch(() => {
                    document.getElementById('modalBody').innerHTML = '<p style="color:red;text-align:center;">Lỗi khi tải dữ liệu</p>';
                });
        }

        function closeModalDetail() {
            document.getElementById('detailModal').style.display = 'none';
            if (flagThayDoi) {
                location.reload();
            }
        }

        function capNhatTrangThai(maChiTiet, trangThai, maPhieu) {
            if (!confirm(`Xác nhận chuyển trạng thái thành "${trangThai}"?`)) return;

            let formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('maChiTiet', maChiTiet);
            formData.append('trangThai', trangThai);

            fetch('../Chucnang/thaotac_duyetphieu.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        flagThayDoi = true;
                        loadNoiDungPhieu(maPhieu);
                    } else {
                        alert('Lỗi: ' + data.message);
                    }
                })
                .catch(err => console.error(err));
        }

        window.onclick = function(event) {
            if (event.target == document.getElementById('detailModal')) {
                closeModalDetail();
            }
        }
    </script>
</body>

</html>
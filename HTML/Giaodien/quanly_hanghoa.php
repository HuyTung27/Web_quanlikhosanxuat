<?php session_start(); ?>
<?php
// 1. Nhúng file xử lý logic (bao gồm kết nối DB, phân quyền và lấy dữ liệu)
include '../Chucnang/quanly_hanghoa_logic.php';
$suggestedMaHang = generateNextMaHang($conn);
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý danh mục hàng hóa - Hệ thống kho</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link rel="stylesheet" href="../../CSS/index.css" />
    <style>
        /* CSS CHO MODAL HỘP THOẠI */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(3px);
        }

        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 25px;
            width: 450px;
            border-radius: 10px;
            position: relative;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .close {
            position: absolute;
            right: 20px;
            top: 15px;
            font-size: 28px;
            cursor: pointer;
            color: #aaa;
        }

        .close:hover {
            color: #000;
        }

        /* FORM TRONG MODAL */
        .form-add label {
            display: block;
            margin-top: 10px;
            font-weight: bold;
            font-size: 14px;
        }

        .form-add input,
        .form-add select {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
        }

        /* NÚT THÊM HÀNG */
        .btn-open-modal {
            background: #28a745;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 15px;
            transition: 0.3s;
        }

        .btn-open-modal:hover {
            background: #218838;
        }

        /* THANH HÀNH ĐỘNG & BỘ LỌC */
        .action-bar {
            margin: 20px 0;
        }

        .filter-group {
            display: flex;
            gap: 15px;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #eee;
        }

        .btn-view {
            background: #17a2b8;
            color: white;
            padding: 5px 10px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 12px;
        }

        .btn-view:hover {
            background: #138496;
        }

        /* Trạng thái tồn kho giống trang thủ kho */
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }

        .status-badge.danger {
            background: #ffcccc;
            color: #cc0000;
        }

        .status-badge.warning {
            background: #fff3cd;
            color: #856404;
        }

        .status-badge.success {
            background: #ccffcc;
            color: #006600;
        }

        .inventory-num {
            font-weight: bold;
            font-size: 15px;
        }
    </style>
</head>

<body>
    <header>
        <h1>Hệ thống quản lý kho</h1>
    </header>

    <div class="wrapper">
        <?php include '../../JS/sidebar.php'; ?>

        <main>
            <div class="banner">
                <h2><i class="fas fa-user-shield"></i> Cổng thông tin Quản lý</h2>
                <p>Xin chào: <strong><?= $_SESSION['user']['Ten'] ?></strong> | Chức vụ: <strong><?= $chucvu ?></strong></p>
            </div>
            <?php if (isset($_SESSION['error_msg'])): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #f5c6cb;">
                    <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['error_msg'];
                                                                unset($_SESSION['error_msg']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['success_msg'])): ?>
                <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #c3e6cb;">
                    <i class="fas fa-check-circle"></i> <?= $_SESSION['success_msg'];
                                                        unset($_SESSION['success_msg']); ?>
                </div>
            <?php endif; ?>

            <div class="action-bar">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <button class="btn-open-modal" onclick="openModal()">
                        <i class="fas fa-plus-circle"></i> Thêm hàng hóa mới
                    </button>
                    <div style="font-size: 14px; color: #555;">
                        <i class="fas fa-list-ul"></i> Số lượng: <span id="item-count" style="font-weight: bold; color: #007bff;"><?= count($ds_hanghoa) ?></span> hàng hóa
                    </div>
                </div>

                <div class="filter-group">
                    <div style="position: relative; flex: 3;">
                        <i class="fas fa-search" style="position: absolute; left: 12px; top: 12px; color: #aaa;"></i>
                        <input type="text" id="live-search" placeholder="Tìm kiếm nhanh theo mã hàng hoặc tên hàng..."
                            style="width: 100%; padding: 10px 10px 10px 35px; border: 1px solid #ddd; border-radius: 5px;">
                    </div>

                    <select id="filter-kho" style="flex: 1; padding: 10px; border-radius: 5px; border: 1px solid #ddd; cursor: pointer; background-color: #fcfcfc;">
                        <option value="">-- Tất cả kho --</option>
                        <?php if (strpos($chucvu, 'Nguyên liệu') !== false): ?>
                            <option value="K01">Kho Nhiên liệu</option>
                            <option value="K02">Kho Nguyên liệu</option>
                            <option value="K03">Kho Phụ tùng</option>
                        <?php else: ?>
                            <option value="K04">Kho Thành phẩm</option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>

            <div style="overflow-x: auto;">
                <table class="styled-table">
                    <thead>
                        <tr>
                            <th>Kho</th>
                            <th>Mã Hàng</th>
                            <th>Tên Hàng Hóa</th>
                            <th>Đơn Vị</th>
                            <th>Tồn Hiện Tại</th>
                            <th>Dự Trữ (Min)</th>
                            <th>Dự Trữ (Max)</th>
                            <th>Trạng Thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="table-body">
                        <?php foreach ($ds_hanghoa as $hang): ?>
                            <?php
                            // Logic phân loại trạng thái
                            $statusClass = 'success';
                            $statusText = 'An toàn';
                            if ($hang['TonHienTai'] < $hang['DuTruToiThieu']) {
                                $statusClass = 'danger';
                                $statusText = 'Cần nhập hàng';
                            } elseif ($hang['DuTruToiDa'] > 0 && $hang['TonHienTai'] > $hang['DuTruToiDa']) {
                                $statusClass = 'warning';
                                $statusText = 'Thừa hàng';
                            }
                            ?>
                            <tr>
                                <td><span style="color: #666;"><?= $hang['TenKho'] ?></span></td>
                                <td><strong><?= $hang['MaHang'] ?></strong></td>
                                <td><?= $hang['TenHang'] ?></td>
                                <td><?= $hang['DonVi'] ?></td>
                                <td class="inventory-num"><?= number_format($hang['TonHienTai']) ?></td>
                                <td><?= number_format($hang['DuTruToiThieu']) ?></td>
                                <td><?= number_format($hang['DuTruToiDa']) ?></td>
                                <td><span class="status-badge <?= $statusClass ?>"><?= $statusText ?></span></td>
                                <td>
                                    <a href="chi_tiet_the_kho.php?ma_the_kho=<?= $hang['MaTheKho'] ?>" class="btn-view">
                                        <i class="fas fa-history"></i> Xem thẻ kho
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3 style="border-bottom: 2px solid #28a745; padding-bottom: 10px; margin-bottom: 20px;">
                <i class="fas fa-box-open"></i> Nhập thông tin hàng hóa mới
            </h3>

            <form method="POST" class="form-add">
                <input type="hidden" name="action" value="add">

                <label>Mã Hàng Hóa (Tự động):</label>
                <input type="text" name="ma_hang" value="<?= $suggestedMaHang ?>" readonly style="background-color: #f0f0f0; cursor: not-allowed;">
                <small style="color: #666;">* Hệ thống tự động đánh mã tăng dần</small>

                <label>Tên Hàng Hóa:</label>
                <input type="text" name="ten_hang" placeholder="Tên đầy đủ của mặt hàng" required>

                <label>Đơn Vị Tính:</label>
                <input type="text" name="don_vi" placeholder="Ví dụ: Cái, Kg, Lít..." required>

                <label>Kho Lưu Trữ:</label>
                <select name="ma_kho" required>
                    <?php if (strpos($chucvu, 'Nguyên liệu') !== false): ?>
                        <option value="K01">K01 - Nhiên liệu</option>
                        <option value="K02">K02 - Nguyên liệu</option>
                        <option value="K03">K03 - Phụ tùng</option>
                    <?php else: ?>
                        <option value="K04">K04 - Thành phẩm</option>
                    <?php endif; ?>
                </select>

                <div style="display: flex; gap: 15px;">
                    <div style="flex: 1;">
                        <label>Dự trữ tối thiểu (Min):</label>
                        <input type="number" name="min" value="0">
                    </div>
                    <div style="flex: 1;">
                        <label>Dự trữ tối đa (Max):</label>
                        <input type="number" name="max" value="1000">
                    </div>
                </div>

                <button type="submit" class="btn-open-modal" style="width: 100%; margin-top: 25px;">
                    <i class="fas fa-save"></i> Xác nhận lưu hàng hóa
                </button>
            </form>
        </div>
    </div>

    <script>
        // Các hàm xử lý đóng mở Modal
        const modal = document.getElementById('addModal');

        function openModal() {
            modal.style.display = 'block';
        }

        function closeModal() {
            modal.style.display = 'none';
        }

        // Live Search & Filter AJAX
        const searchInput = document.getElementById('live-search');
        const filterKho = document.getElementById('filter-kho');
        const tableBody = document.getElementById('table-body');
        const itemCount = document.getElementById('item-count');

        function updateTable() {
            const sValue = searchInput.value;
            const kValue = filterKho.value;

            fetch(`../Chucnang/quanly_hanghoa_logic.php?ajax=1&search=${encodeURIComponent(sValue)}&filter_kho=${kValue}`)
                .then(res => res.text())
                .then(html => {
                    tableBody.innerHTML = html;
                    // Cập nhật số dòng hiện có (trừ trường hợp rỗng)
                    const rows = tableBody.querySelectorAll('tr');
                    itemCount.innerText = rows.length;
                });
        }

        searchInput.addEventListener('input', updateTable);
        filterKho.addEventListener('change', updateTable);

        // Đóng modal khi click ra vùng ngoài hộp thoại
        window.onclick = function(event) {
            if (event.target == modal) closeModal();
        }
    </script>
</body>

</html>
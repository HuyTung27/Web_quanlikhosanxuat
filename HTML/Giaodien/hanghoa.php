<?php session_start(); ?>
<?php include '../Chucnang/hanghoa_logic.php'; ?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Quản lý kho hàng</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link rel="stylesheet" href="../../CSS/index.css" />
    <style>
        /* CSS cho nút xem thẻ kho giống trang Quản lý */
        .btn-view {
            background: #17a2b8;
            color: white;
            padding: 6px 12px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 13px;
            display: inline-block;
        }

        .btn-view:hover {
            background: #138496;
            color: white;
        }

        .status-badge.danger {
            background: #ffcccc;
            color: #cc0000;
            padding: 4px 8px;
            border-radius: 4px;
        }

        .status-badge.success {
            background: #ccffcc;
            color: #006600;
            padding: 4px 8px;
            border-radius: 4px;
        }

        /* Thêm vào trong thẻ <style> */
        .status-badge.warning {
            background: #fff3cd;
            color: #856404;
            padding: 4px 8px;
            border-radius: 4px;
        }
    </style>
</head>
<header>Danh mục hàng hóa</header>

<body>

    <div class="wrapper">
        <?php include '../../JS/sidebar.php'; ?>
        <main>
            <div class="banner">
                <h2><i class="fas fa-boxes"></i> Danh mục hàng hóa</h2>
                <p>Thủ kho: <strong><?= $_SESSION['user']['Ten'] ?></strong> | Kho: <strong><?= $_SESSION['user']['ChucVu'] ?></strong></p>
            </div>

            <div class="search-container" style="margin: 20px 0;">
                <div style="position: relative; max-width: 500px;">
                    <i class="fas fa-search" style="position: absolute; left: 12px; top: 12px; color: #aaa;"></i>
                    <input type="text" id="live-search" placeholder="Nhập mã hàng hoặc tên hàng để tìm..."
                        style="width: 100%; padding: 10px 10px 10px 35px; border: 1px solid #ddd; border-radius: 20px;">
                </div>
            </div>

            <table class="styled-table">
                <thead>
                    <tr>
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
                    <?php if (!empty($ds_hanghoa)): ?>
                        <?php foreach ($ds_hanghoa as $hang): ?>
                            <?php
                            $ton = (float)$hang['TonHienTai'];
                            $min = (float)$hang['DuTruToiThieu'];
                            $max = (float)$hang['DuTruToiDa'];

                            if ($ton < $min) {
                                $statusClass = 'danger';
                                $statusText = 'Cần nhập hàng';
                            } elseif ($max > 0 && $ton > $max) {
                                $statusClass = 'warning';
                                $statusText = 'Vượt quá tối đa';
                            } else {
                                $statusClass = 'success';
                                $statusText = 'An toàn';
                            }
                            ?>
                            <tr>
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
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center;">Không có dữ liệu hàng hóa.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </main>
    </div>

    <script>
        const searchInput = document.getElementById('live-search');
        const tableBody = document.getElementById('table-body');

        searchInput.addEventListener('input', function() {
            const query = this.value;
            fetch(`../Chucnang/hanghoa_logic.php?ajax=1&search=${encodeURIComponent(query)}`)
                .then(response => response.text())
                .then(html => {
                    tableBody.innerHTML = html;
                })
                .catch(error => console.warn('Lỗi tìm kiếm:', error));
        });
    </script>
</body>

</html>
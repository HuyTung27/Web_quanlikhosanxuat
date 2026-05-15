<?php
session_start();
//include '../Chucnang/auth.php';
include '../Chucnang/baocao_tonkho_logic.php';

$tu_ngay = $_GET['tu_ngay'] ?? date('Y-m-01');
$den_ngay = $_GET['den_ngay'] ?? date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Báo cáo tồn kho theo khoảng thời gian</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link rel="stylesheet" href="../../CSS/index.css" />
    <style>
        .filter-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            padding: 15px 20px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin: 20px 0;
            border: 1px solid #f0f0f0;
        }

        .filter-form {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .input-group {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f8f9fa;
            padding: 8px 15px;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .input-group input {
            border: none;
            background: transparent;
            outline: none;
            font-weight: 500;
        }

        .btn-filter {
            background: #6c5ce7;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-filter:hover {
            background: #5b4bc4;
        }

        .btn-print-custom {
            background: #2d3436;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }

        .label-text {
            font-size: 0.9em;
            color: #666;
            font-weight: 600;
        }

        @media print {

            header,
            .sidebar,
            .filter-container,
            .search-container,
            .banner {
                display: none !important;
            }

            .wrapper main {
                width: 100% !important;
                margin: 0;
            }

            .print-header {
                display: block !important;
                text-align: center;
            }
        }

        .print-header {
            display: none;
        }

        /* --- CSS cho Trạng thái tồn kho --- */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 700;
            display: inline-block;
            text-align: center;
            min-width: 100px;
        }

        /* Trạng thái Thiếu hàng */
        .status-badge.danger {
            background-color: #fff5f5;
            color: #e74c3c;
            border: 1px solid #ffcccc;
        }

        /* Trạng thái An toàn */
        .status-badge.success {
            background-color: #f0fff4;
            color: #27ae60;
            border: 1px solid #c6f6d5;
        }

        /* Trạng thái Thừa hàng (Nếu bạn dùng logic ở file logic trước đó) */
        .status-badge.warning {
            background-color: #fffaf0;
            color: #f39c12;
            border: 1px solid #feebc8;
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
            <div class="print-header">
                <h2 style="text-transform: uppercase;">Báo Cáo Tồn Kho Cuối Kỳ</h2>
                <p>Khoảng thời gian: <?= date('d/m/Y', strtotime($tu_ngay)) ?> - <?= date('d/m/Y', strtotime($den_ngay)) ?></p>
            </div>

            <div class="banner" style="background: linear-gradient(135deg, #6c5ce7, #a29bfe);">
                <h2><i class="fas fa-boxes-stacked"></i> Báo cáo tồn kho theo khoảng thời gian</h2>
                <p>Đang xem tồn kho từ: <strong><?= date('d/m/Y', strtotime($tu_ngay)) ?></strong> đến <strong><?= date('d/m/Y', strtotime($den_ngay)) ?></strong></p>
            </div>

            <div class="filter-container">
                <form method="get" id="filterForm" class="filter-form">
                    <div class="input-group">
                        <span class="label-text">Từ ngày:</span>
                        <input type="date" name="tu_ngay" value="<?= $tu_ngay ?>">
                    </div>
                    <div class="input-group">
                        <span class="label-text">Đến ngày:</span>
                        <input type="date" name="den_ngay" value="<?= $den_ngay ?>">
                    </div>
                    <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Lọc dữ liệu</button>
                </form>
            </div>

            <div class="search-container" style="margin-bottom: 20px;">
                <div style="position: relative; max-width: 450px;">
                    <i class="fas fa-search" style="position: absolute; left: 15px; top: 12px; color: #aaa;"></i>
                    <input type="text" id="live-search" placeholder="Tìm nhanh theo mã hoặc tên hàng..."
                        style="width: 100%; padding: 10px 15px 10px 40px; border-radius: 25px; border: 1px solid #eee;">
                </div>
            </div>

            <table class="styled-table">
                <thead>
                    <tr>
                        <th>Mã Hàng</th>
                        <th>Tên Hàng</th>
                        <th>Đơn Vị</th>
                        <th>Tồn Đầu Kỳ</th>
                        <th>Tồn Cuối Kỳ</th>
                        <th>Dự Trữ Min</th>
                        <th>Dự Trữ Max</th>
                        <th>Trạng Thái</th>
                    </tr>
                </thead>

                <tbody id="table-body">
                    <?php if (!empty($ds_tonkho)): ?>
                        <?php foreach ($ds_tonkho as $hang): ?>
                            <tr>
                                <td><b><?= $hang['MaHang'] ?></b></td>
                                <td><?= $hang['TenHang'] ?></td>
                                <td><?= $hang['DonVi'] ?></td>
                                <td style="text-align:right;"><?= number_format($hang['TonDauKy'] ?? 0) ?></td>
                                <td style="text-align:right; font-weight:bold;"><?= number_format($hang['TonCuoiKy']) ?></td>
                                <td><?= number_format($hang['DuTruToiThieu']) ?></td>
                                <td><?= number_format($hang['DuTruToiDa']) ?></td>
                                <td>
                                    <?php
                                    // Xác định class và text dựa trên logic tồn kho
                                    $statusClass = 'success';
                                    $statusText = 'An toàn';

                                    if ($hang['TonCuoiKy'] < $hang['DuTruToiThieu']) {
                                        $statusClass = 'danger';
                                        $statusText = 'Thiếu hàng';
                                    } elseif ($hang['DuTruToiDa'] > 0 && $hang['TonCuoiKy'] > $hang['DuTruToiDa']) {
                                        $statusClass = 'warning';
                                        $statusText = 'Thừa hàng';
                                    }
                                    ?>
                                    <span class="status-badge <?= $statusClass ?>">
                                        <i class="fas <?= $statusClass === 'danger' ? 'fa-exclamation-triangle' : ($statusClass === 'warning' ? 'fa-info-circle' : 'fa-check-circle') ?>"></i>
                                        <?= $statusText ?>
                                    </span>
                                </td>

                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align:center; padding: 30px; color: #999;">Không có phát sinh giao dịch nào trong khoảng thời gian này.</td>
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
            const formData = new FormData(document.getElementById('filterForm'));
            const params = new URLSearchParams(formData);
            params.append('ajax', '1');
            params.append('search', this.value);

            fetch(`../Chucnang/baocao_tonkho_logic.php?${params.toString()}`)
                .then(res => res.text())
                .then(html => tableBody.innerHTML = html);
        });
    </script>
</body>

</html>
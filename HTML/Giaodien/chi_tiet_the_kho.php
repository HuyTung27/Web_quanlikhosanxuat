<?php include '../Chucnang/chi_tiet_the_kho_logic.php'; ?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Chi tiết thẻ kho - <?= $hang['TenHang'] ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link rel="stylesheet" href="../CSS/index.css" />
    <style>
        .navigation-header {
            margin-top: 12px;
        }

        .btn-back-modern {
            display: inline-flex;
            align-items: center;
            padding: 8px 12px;
            background-color: #e2e8f0;
            color: #1f2937;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            transition: background-color 0.2s, color 0.2s;
        }

        .btn-back-modern:hover {
            background-color: #3b82f6;
            color: white;
        }

        .btn-back-modern i {
            margin-right: 6px;
        }
    </style>
</head>
<header>Chi tiết thẻ kho</header>

<body>
    <div class="wrapper">
        <?php include '../../JS/sidebar.php'; ?>
        <main>
            <div class="banner">
                <h2><i class="fas fa-file-alt"></i> Chi tiết thẻ kho: <?= $hang['MaTheKho'] ?></h2>
                <p>Hàng hóa: <strong><?= $hang['TenHang'] ?></strong> | Kho: <strong><?= $hang['TenKho'] ?></strong></p>
                <div class="navigation-header">
                    <a href="javascript:history.back()" class="btn-back-modern">
                        <i class="fas fa-chevron-left"></i>
                        <span>Quay lại</span>
                    </a>
                </div>
            </div>

            <table class="styled-table" style="margin-top: 20px;">
                <thead>
                    <tr>
                        <th>Ngày lập</th>
                        <th>Mã Phiếu</th>
                        <th>Tồn đầu</th>
                        <th>Nhập</th>
                        <th>Xuất</th>
                        <th>Tồn cuối</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($history)): ?>
                        <?php foreach ($history as $row): ?>
                            <tr>
                                <td><?= date('d/m/Y H:i', strtotime($row['Ngay'])) ?></td>
                                <td><strong><?= $row['MaPhieu'] ?></strong></td>
                                <td><?= number_format($row['TonKhoLucDau']) ?></td>
                                <td style="color: green; font-weight: bold;">
                                    <?= $row['SoLuongNhap'] > 0 ? '+' . number_format($row['SoLuongNhap']) : '-' ?>
                                </td>
                                <td style="color: red; font-weight: bold;">
                                    <?= $row['SoLuongXuat'] > 0 ? '-' . number_format($row['SoLuongXuat']) : '-' ?>
                                </td>
                                <td style="background: #f0f9ff; font-weight: bold;">
                                    <?= number_format($row['TonKhoLucSau']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align:center;">Chưa có lịch sử giao dịch cho mặt hàng này.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </main>
    </div>
</body>

</html>
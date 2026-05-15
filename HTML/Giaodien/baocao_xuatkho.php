<?php
session_start();
//include '../Chucnang/auth.php';
include '../Chucnang/baocao_xuatkho_logic.php';

$tu_ngay = $_GET['tu_ngay'] ?? date('Y-m-01');
$den_ngay = $_GET['den_ngay'] ?? date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo cáo xuất kho theo khoảng thời gian</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link rel="stylesheet" href="../../CSS/index.css" />
    <style>
        .filter-container {
            display: flex; justify-content: space-between; align-items: center;
            background: #ffffff; padding: 15px 20px; border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin: 20px 0; border: 1px solid #f0f0f0;
        }
        .filter-form { display: flex; align-items: center; gap: 15px; }
        .input-group {
            display: flex; align-items: center; gap: 10px; background: #f8f9fa;
            padding: 8px 15px; border-radius: 8px; border: 1px solid #ddd;
        }
        .input-group input { border: none; background: transparent; outline: none; font-weight: 500; }
        
        /* Đổi màu nút Lọc sang đỏ/cam theo đặc trưng của Xuất kho nhưng giữ style của Nhập kho */
        .btn-filter { 
            background: #e74c3c; color: white; border: none; padding: 10px 20px; 
            border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.3s; 
        }
        .btn-filter:hover { background: #c0392b; }
        
        .btn-print-custom { background: #2d3436; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .label-text { font-size: 0.9em; color: #666; font-weight: 600; }
        
        /* Style cho dòng tổng cộng giống baocao_nhapkho */
        .row-total { background: #f8f9fa; font-weight: bold; border-top: 2px solid #dee2e6; }
    </style>
</head>
<body>
<header><h1>Hệ thống quản lý kho</h1></header>
<div class="wrapper">
    <?php include '../../JS/sidebar.php'; ?>
    <main>
        <div class="banner" style="background: linear-gradient(135deg, #e74c3c, #ff7675);">
            <h2><i class="fas fa-file-export"></i> Báo cáo xuất kho theo khoảng thời gian</h2>
            <p>Thời gian: <strong><?= date('d/m/Y', strtotime($tu_ngay)) ?></strong> đến <strong><?= date('d/m/Y', strtotime($den_ngay)) ?></strong></p>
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
                <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Lọc dữ liệu</button>
            </form>
        </div>

        <div class="search-container" style="margin-bottom: 20px;">
            <div style="position: relative; max-width: 450px;">
                <i class="fas fa-search" style="position: absolute; left: 15px; top: 12px; color: #aaa;"></i>
                <input type="text" id="live-search" placeholder="Tìm theo mã phiếu, mã hàng, tên hàng..." 
                       style="width: 100%; padding: 10px 15px 10px 40px; border-radius: 25px; border: 1px solid #eee; box-shadow: inset 0 2px 4px rgba(0,0,0,0.02);">
            </div>
        </div>

        <table class="styled-table">
            <thead>
                <tr>
                    <th>Mã Phiếu/Ngày</th>
                    <th>Mã Hàng</th>
                    <th>Tên Hàng</th>
                    <th>ĐVT</th>
                    <th>SL Xuất</th>
                    <th>Đơn Giá</th>
                    <th>Thành Tiền</th>
                </tr>
            </thead>
            <tbody id="table-body">
                <?php if (!empty($ds_xuatkho)): ?>
                    <?php foreach ($ds_xuatkho as $item): ?>
                        <tr>
                            <td>
                                <b><?= $item['MaPhieu'] ?></b><br>
                                <small><?= date('d/m/Y', strtotime($item['Ngay'])) ?></small>
                            </td>
                            <td><?= $item['MaHang'] ?></td>
                            <td><?= $item['TenHang'] ?></td>
                            <td style="text-align:center;"><?= $item['DonVi'] ?></td>
                            <td style="text-align:right; font-weight:bold; color: #e74c3c;"><?= number_format($item['SoLuongXuat']) ?></td>
                            <td style="text-align:right;"><?= number_format($item['DonGia']) ?></td>
                            <td style="text-align:right; font-weight:bold;"><?= number_format($item['ThanhTien']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="row-total">
                        <td colspan="4" style="text-align: right;">TỔNG CỘNG</td>
                        <td style="text-align: right; color: #e74c3c;"><?= number_format($tong_sl) ?></td>
                        <td></td>
                        <td style="text-align: right; color: #e74c3c;"><?= number_format($tong_tien) ?></td>
                    </tr>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center; padding: 30px; color: #999;">Không tìm thấy dữ liệu xuất kho trong khoảng thời gian này.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </main>
</div>

<script>
// Logic Live Search đồng bộ
const searchInput = document.getElementById('live-search');
const tableBody  = document.getElementById('table-body');

searchInput.addEventListener('input', function () {
    const formData = new FormData(document.getElementById('filterForm'));
    const params = new URLSearchParams(formData);
    params.append('ajax', '1');
    params.append('search', this.value);

    fetch(`../Chucnang/baocao_xuatkho_logic.php?${params.toString()}`)
        .then(res => res.text())
        .then(html => {
            tableBody.innerHTML = html;
        });
});
</script>
</body>
</html>
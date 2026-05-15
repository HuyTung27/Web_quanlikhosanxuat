<?php

/**
 * MODULE: XỬ LÝ NGHIỆP VỤ DUYỆT CHI TIẾT PHIẾU & GHI THẺ KHO
 * * Logic xử lý:
 * 1. POST: Cập nhật trạng thái từng mặt hàng, tính toán tồn kho và ghi log vào thẻ kho (Transaction).
 * 2. GET: Truy vấn danh sách chi tiết mặt hàng theo mã phiếu để hiển thị lên Modal.
 * 3. Kiểm soát tồn kho: Cảnh báo vượt định mức tối đa (nhập) hoặc thiếu hàng (xuất).
 * 
 * THÊM MỚI: Không cho phép duyệt nếu ngày hiện tại khác ngày tạo phiếu (hết hạn duyệt).
 */

session_start();
require_once '../../config/db.php';

// THÊM MỚI: Đảm bảo timezone đúng (Việt Nam)
date_default_timezone_set('Asia/Ho_Chi_Minh');

/**
 * PHẦN 1: XÁC THỰC QUYỀN TRUY CẬP
 */
if (!isset($_SESSION['user']) || !isset($_SESSION['ma_kho'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        echo json_encode(['status' => 'error', 'message' => 'Phiên đăng nhập hết hạn']);
    } else {
        echo '<p style="color:red; text-align:center;">Phiên đăng nhập hết hạn.</p>';
    }
    exit;
}

$maKhoUser = $_SESSION['ma_kho'];

/**
 * PHẦN 2: XỬ LÝ CẬP NHẬT TRẠNG THÁI & GHI THẺ KHO (POST)
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    header('Content-Type: application/json');
    $maChiTiet = $_POST['maChiTiet'] ?? '';
    $trangThaiYeuCau = $_POST['trangThai'] ?? '';

    try {
        $conn->beginTransaction();

        // THÊM MỚI: Lấy thông tin phiếu để kiểm tra ngày tạo
        $sqlPhieu = "SELECT p.MaPhieu, p.Ngay 
                     FROM chitietphieu ctp 
                     JOIN phieu p ON ctp.MaPhieu = p.MaPhieu 
                     WHERE ctp.MaChiTietPhieu = :maChiTiet";
        $stmtPhieu = $conn->prepare($sqlPhieu);
        $stmtPhieu->execute([':maChiTiet' => $maChiTiet]);
        $phieuInfo = $stmtPhieu->fetch(PDO::FETCH_ASSOC);

        if (!$phieuInfo) throw new Exception("Không tìm thấy phiếu.");

        $ngayTao = date('Y-m-d', strtotime($phieuInfo['Ngay']));
        $ngayHienTai = date('Y-m-d');

        if ($ngayTao !== $ngayHienTai) {
            throw new Exception("Phiếu đã hết hạn duyệt (ngày hôm sau). Không thể xử lý.");
        }

        // Tiếp tục logic cũ...
        $sqlInfo = "SELECT ctp.MaHang, ctp.SoLuong, p.LoaiPhieu, p.MaPhieu, hh.MaTheKho, hh.TenHang, 
                    (SELECT SUM(SoLuongXuat) FROM chitietthekho WHERE MaPhieu = p.MaPhieu AND MaTheKho = hh.MaTheKho) as DaXuatTruocDo
                    FROM chitietphieu ctp
                    JOIN phieu p ON ctp.MaPhieu = p.MaPhieu
                    JOIN hanghoa hh ON ctp.MaHang = hh.MaHang
                    WHERE ctp.MaChiTietPhieu = :maChiTiet";
        $stmtInfo = $conn->prepare($sqlInfo);
        $stmtInfo->execute([':maChiTiet' => $maChiTiet]);
        $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

        if (!$info) throw new Exception("Không tìm thấy thông tin mặt hàng.");

        if ($trangThaiYeuCau === 'Đã duyệt') {
            $maTheKho = $info['MaTheKho'];
            $soLuongYeuCau = (int)$info['SoLuong'];
            $loaiPhieu = $info['LoaiPhieu'];
            $maPhieu = $info['MaPhieu'];

            $sqlTon = "SELECT ct.TonKhoLucSau 
                       FROM chitietthekho ct
                       JOIN phieu p ON ct.MaPhieu = p.MaPhieu
                       WHERE ct.MaTheKho = :maTheKho
                       ORDER BY p.Ngay DESC, ct.MaChiTietTheKho DESC 
                       LIMIT 1";
            $stmtTon = $conn->prepare($sqlTon);
            $stmtTon->execute([':maTheKho' => $maTheKho]);
            $lastRecord = $stmtTon->fetch(PDO::FETCH_ASSOC);
            $tonDau = $lastRecord ? (int)$lastRecord['TonKhoLucSau'] : 0;

            $slNhap = 0;
            $slXuat = 0;
            $trangThaiCuoi = 'Đã duyệt';

            if ($loaiPhieu === 'NHAP') {
                $slNhap = $soLuongYeuCau;
            } else if ($loaiPhieu === 'XUAT') {
                if ($tonDau < $soLuongYeuCau) {
                    throw new Exception("Không thể duyệt: Kho không đủ hàng để đáp ứng toàn bộ phiếu xuất.");
                }
                $slXuat = $soLuongYeuCau;
            }

            $tonSau = $tonDau + $slNhap - $slXuat;
            $timestamp = time();

            if ($slNhap > 0 || $slXuat > 0) {
                $maCTTK = 'CT' . $timestamp . rand(10, 99);
                $sqlLog = "INSERT INTO chitietthekho (MaChiTietTheKho, MaTheKho, MaPhieu, TonKhoLucDau, TonKhoLucSau, SoLuongNhap, SoLuongXuat) 
                           VALUES (:maCTTK, :maTheKho, :maPhieu, :tonDau, :tonSau, :slNhap, :slXuat)";
                $stmtLog = $conn->prepare($sqlLog);
                $stmtLog->execute([
                    ':maCTTK'  => $maCTTK,
                    ':maTheKho' => $maTheKho,
                    ':maPhieu' => $maPhieu,
                    ':tonDau'  => $tonDau,
                    ':tonSau'  => $tonSau,
                    ':slNhap'  => $slNhap,
                    ':slXuat'  => $slXuat
                ]);
            }
        }

        $sqlUp = "UPDATE chitietphieu SET TrangThai = :trangThai WHERE MaChiTietPhieu = :maChiTiet";
        $stmtUp = $conn->prepare($sqlUp);
        $stmtUp->execute([':trangThai' => $trangThaiCuoi, ':maChiTiet' => $maChiTiet]);

        $conn->commit();
        echo json_encode(['status' => 'success', 'message' => 'Cập nhật thành công']);
    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

/**
 * PHẦN 3: TRUY VẤN DỮ LIỆU HIỂN THỊ (GET)
 */
$maPhieu = $_GET['maphieu'] ?? '';
$sql = "SELECT ctp.*, hh.TenHang, hh.DonVi, hh.DuTruToiThieu, hh.DuTruToiDa, p.LoaiPhieu, p.Ngay,
        -- Lấy tồn kho dựa trên thời gian phiếu mới nhất
        (SELECT ct2.TonKhoLucSau 
         FROM chitietthekho ct2 
         JOIN phieu p2 ON ct2.MaPhieu = p2.MaPhieu 
         WHERE ct2.MaTheKho = hh.MaTheKho 
         ORDER BY p2.Ngay DESC, ct2.MaChiTietTheKho DESC 
         LIMIT 1) as TonKhoHienTai,
        
        (SELECT SUM(SoLuongXuat) FROM chitietthekho WHERE MaPhieu = ctp.MaPhieu AND MaTheKho = hh.MaTheKho) as DaXuatThucTe
        FROM chitietphieu ctp 
        JOIN phieu p ON ctp.MaPhieu = p.MaPhieu
        JOIN hanghoa hh ON ctp.MaHang = hh.MaHang 
        WHERE ctp.MaPhieu = :maPhieu";

$stmt = $conn->prepare($sql);
$stmt->execute(['maPhieu' => $maPhieu]);
$details = $stmt->fetchAll(PDO::FETCH_ASSOC);

// THÊM MỚI: Kiểm tra hết hạn duyệt dựa trên ngày tạo phiếu (lấy từ record đầu tiên)
$isExpired = false;
$ngayTao = '';
if (!empty($details)) {
    $ngayTao = date('Y-m-d', strtotime($details[0]['Ngay']));
    $ngayHienTai = date('Y-m-d');
    $isExpired = ($ngayTao !== $ngayHienTai);
}
?>

<div class="table-responsive">
    <!-- THÊM MỚI: Thông báo chung nếu hết hạn -->
    <?php if ($isExpired): ?>
        <div style="background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 8px; margin-bottom: 15px; text-align: center; font-weight: bold;">
            <i class="fas fa-exclamation-triangle"></i> Phiếu đã hết hạn duyệt (ngày tạo: <?= date('d/m/Y', strtotime($ngayTao)) ?>)<br>
            Không thể duyệt hoặc xử lý thêm mặt hàng nào nữa.
        </div>
    <?php else: ?>
        <div style="background: #e0f7fa; color: #006064; padding: 10px; border-radius: 6px; margin-bottom: 15px; text-align: center;">
            <i class="fas fa-info-circle"></i> Phiếu chỉ được duyệt trong ngày tạo (hôm nay: <?= date('d/m/Y') ?>).
        </div>
    <?php endif; ?>

    <table class="table" style="width:100%; border-collapse: collapse; font-family: sans-serif;">
        <thead>
            <tr style="background-color: #f3f4f6; border-bottom: 2px solid #e5e7eb;">
                <th style="padding:12px; text-align:center; width: 50px;">STT</th>
                <th style="padding:12px; text-align:left;">Mặt hàng</th>
                <th style="padding:12px; text-align:center; width: 80px;">ĐVT</th>
                <th style="padding:12px; text-align:right; width: 120px;">Số lượng</th>
                <th style="padding:12px; text-align:center; width: 130px;">Trạng thái</th>
                <th style="padding:12px; text-align:center; width: 130px;">Hành động</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stt = 1;
            foreach ($details as $item):
                $tonHienTai = (float)($item['TonKhoHienTai'] ?? 0);
                $toiThieu = (float)($item['DuTruToiThieu'] ?? 0);
                $toiDa = (float)($item['DuTruToiDa'] ?? 0);
                $soLuongYeuCau = (float)$item['SoLuong'];
                $status = $item['TrangThai'];
                $loaiPhieu = $item['LoaiPhieu'];

                $canApprove = true;
                $reason = "";
                if ($loaiPhieu === 'XUAT' && $status === 'Chờ duyệt') {
                    if ($tonHienTai < $soLuongYeuCau) {
                        $canApprove = false;
                        $reason = "Thiếu hàng";
                    }
                }

                // THÊM MỚI: Nếu hết hạn, không cho duyệt dù còn "Chờ duyệt"
                if ($isExpired) {
                    $canApprove = false;
                    $reason = "Hết hạn duyệt";
                }
            ?>
                <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding:10px; text-align:center;"><?= $stt++ ?></td>

                    <td style="padding:10px;">
                        <strong><?= htmlspecialchars($item['TenHang']) ?></strong>

                        <?php if ($loaiPhieu === 'NHAP' && $status === 'Chờ duyệt' && $toiDa > 0 && ($tonHienTai + $soLuongYeuCau) > $toiDa): ?>
                            <div style="color:#b45309; font-size:11px; background:#fefce8; padding:4px; margin-top:4px; border-radius:4px; border-left: 3px solid #eab308;">
                                Sẽ vượt tối đa: <?= number_format(($tonHienTai + $soLuongYeuCau) - $toiDa) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($tonHienTai < $toiThieu): ?>
                            <div style="color:#d97706; font-size:10px; margin-top:4px;">
                                <i class="fas fa-exclamation-triangle"></i> Dưới mức tối thiểu (Hiện: <?= number_format($tonHienTai) ?>)
                            </div>
                        <?php endif; ?>
                    </td>

                    <td style="padding:10px; text-align:center;"><?= htmlspecialchars($item['DonVi']) ?></td>
                    <td style="padding:10px; text-align:right;"><strong><?= number_format($soLuongYeuCau) ?></strong></td>

                    <td style="padding:10px; text-align:center;">
                        <?php $color = ($status == 'Đã duyệt') ? '#10b981' : '#d97706'; ?>
                        <span style="color: <?= $color ?>; font-weight:bold; font-size: 13px;"><?= $status ?></span>
                    </td>

                    <td style="padding:10px; text-align:center;">
                        <?php if ($status == 'Chờ duyệt'): ?>
                            <?php if ($canApprove): ?>
                                <button
                                    onclick="capNhatTrangThai('<?= $item['MaChiTietPhieu'] ?>', 'Đã duyệt', '<?= $maPhieu ?>')"
                                    style="background:#10b981; color:white; border:none; padding:6px 12px; border-radius:4px; cursor:pointer; font-size: 13px;">
                                    Duyệt
                                </button>
                            <?php else: ?>
                                <span style="color:#ef4444; font-size: 12px; font-weight: bold; background: #fee2e2; padding: 4px; border-radius: 4px;">
                                    <?= $reason ?>
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color:#9ca3af; font-size: 13px;"><i class="fas fa-check-double"></i> Hoàn tất</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
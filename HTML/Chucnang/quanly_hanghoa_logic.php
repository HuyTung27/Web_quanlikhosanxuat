<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../../config/db.php';

function generateNextMaHang($conn, $prefix = 'HH')
{
    // Tìm mã hàng lớn nhất bắt đầu bằng tiền tố (ví dụ HH)
    $sql = "SELECT MaHang FROM hanghoa WHERE MaHang LIKE :prefix ORDER BY MaHang DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':prefix' => $prefix . '%']);
    $lastMa = $stmt->fetchColumn();

    if (!$lastMa) {
        // Nếu chưa có mã nào, bắt đầu từ HH001
        return $prefix . "001";
    }

    // Tách phần số từ chuỗi (loại bỏ phần 'HH')
    $number = (int)substr($lastMa, strlen($prefix));
    $nextNumber = $number + 1;

    // Trả về mã mới với định dạng 3 chữ số (ví dụ: HH041)
    // str_pad giúp giữ số 0 ở đầu: 1 -> 001, 41 -> 041
    return $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
}

$user = $_SESSION['user'] ?? null;
if (!$user) {
    header("Location: login.php");
    exit();
}

$chucvu = $user['ChucVu'];
$search = $_GET['search'] ?? '';
$filter_kho = $_GET['filter_kho'] ?? '';

// 1. Phân quyền danh sách Kho
$allowed_warehouses = [];
if (strpos($chucvu, 'Nguyên liệu') !== false) {
    $allowed_warehouses = ['K01', 'K02', 'K03'];
} elseif (strpos($chucvu, 'Thành phẩm') !== false) {
    $allowed_warehouses = ['K04'];
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $maHang = generateNextMaHang($conn);
    $maKho = $_POST['ma_kho'];
    $tenHang = $_POST['ten_hang'];
    $donVi = $_POST['don_vi'];
    $min = $_POST['min'];
    $max = $_POST['max'];
    $maTheKho = "TK_" . $maHang;

    if (in_array($maKho, $allowed_warehouses)) {
        try {
            // 1. Kiểm tra xem Mã hàng đã tồn tại chưa
            $sql_check = "SELECT COUNT(*) FROM hanghoa WHERE MaHang = :maHang";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->execute([':maHang' => $maHang]);

            if ($stmt_check->fetchColumn() > 0) {
                // Nếu đã tồn tại, lưu thông báo lỗi
                $_SESSION['error_msg'] = "Lỗi: Mã hàng '$maHang' đã tồn tại trong hệ thống!";
            } else {
                // 2. Nếu chưa tồn tại thì mới tiến hành INSERT
                $sql_insert = "INSERT INTO hanghoa (MaHang, MaTheKho, MaKho, TenHang, DonVi, DuTruToiThieu, DuTruToiDa) 
                               VALUES (:maHang, :maTheKho, :maKho, :tenHang, :donVi, :min, :max)";
                $stmt = $conn->prepare($sql_insert);
                $stmt->execute([
                    ':maHang' => $maHang,
                    ':maTheKho' => $maTheKho,
                    ':maKho' => $maKho,
                    ':tenHang' => $tenHang,
                    ':donVi' => $donVi,
                    ':min' => $min,
                    ':max' => $max
                ]);
                $_SESSION['success_msg'] = "Thêm hàng hóa '$tenHang' thành công!";
            }
            header("Location: ../Giaodien/quanly_hanghoa.php");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error_msg'] = "Lỗi hệ thống: " . $e->getMessage();
            header("Location: ../Giaodien/quanly_hanghoa.php");
            exit();
        }
    }
}

// 3. Truy vấn danh sách có lọc và tìm kiếm
$sql = "SELECT h.*, k.TenKho, COALESCE(ct_latest.TonKhoLucSau, 0) AS TonHienTai
        FROM hanghoa h
        JOIN kho k ON h.MaKho = k.MaKho
        LEFT JOIN (
            -- Subquery sửa: Lấy bản ghi mới nhất theo MAX(MaChiTietTheKho) (insert cuối cùng)
            SELECT ct.MaTheKho, ct.TonKhoLucSau
            FROM chitietthekho ct
            WHERE ct.MaChiTietTheKho = (
                SELECT MAX(ct2.MaChiTietTheKho)
                FROM chitietthekho ct2
                WHERE ct2.MaTheKho = ct.MaTheKho
            )
        ) ct_latest ON h.MaTheKho = ct_latest.MaTheKho
        WHERE h.MaKho IN (" . implode(',', array_fill(0, count($allowed_warehouses), '?')) . ")";

$params = $allowed_warehouses;

if ($filter_kho !== '') {
    $sql .= " AND h.MaKho = ?";
    $params[] = $filter_kho;
}
if ($search !== '') {
    $sql .= " AND (h.MaHang LIKE ? OR h.TenHang LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$ds_hanghoa = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Trả về kết quả cho AJAX
if (isset($_GET['ajax'])) {
    if (!empty($ds_hanghoa)) {
        foreach ($ds_hanghoa as $hang) {
            // Logic trạng thái giống trang thủ kho
            $statusClass = 'success';
            $statusText = 'An toàn';
            if ($hang['TonHienTai'] < $hang['DuTruToiThieu']) {
                $statusClass = 'danger';
                $statusText = 'Cần nhập hàng';
            } elseif ($hang['DuTruToiDa'] > 0 && $hang['TonHienTai'] > $hang['DuTruToiDa']) {
                $statusClass = 'warning';
                $statusText = 'Thừa hàng';
            }

            $tonKho = number_format($hang['TonHienTai']);
            $min = number_format($hang['DuTruToiThieu']);
            $max = number_format($hang['DuTruToiDa']);

            echo "<tr>
                    <td><span style='color: #666; font-size: 13px;'>{$hang['TenKho']}</span></td>
                    <td><strong>{$hang['MaHang']}</strong></td>
                    <td>{$hang['TenHang']}</td>
                    <td>{$hang['DonVi']}</td>
                    <td class='inventory-num'>{$tonKho}</td>
                    <td>{$min}</td>
                    <td>{$max}</td>
                    <td><span class='status-badge {$statusClass}'>{$statusText}</span></td>
                    <td>
                        <a href='../Giaodien/chi_tiet_the_kho.php?ma_the_kho={$hang['MaTheKho']}' class='btn-view'>
                            <i class='fas fa-history'></i> Xem thẻ kho
                        </a>
                    </td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='9' style='text-align: center;'>Không tìm thấy hàng hóa.</td></tr>";
    }
    exit;
}

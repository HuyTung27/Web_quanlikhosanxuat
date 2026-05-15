<?php
session_start();
require_once '../../config/db.php';

$mode = isset($_GET['id']) ? 'edit' : 'add';
$id = $_GET['id'] ?? '';
$userRole = $_SESSION['user']['ChucVu'] ?? '';

// Xác định loại đối tác mặc định
$loaiDoiTacMacDinh = 'Nhà cung cấp';
if (strpos($userRole, 'Quản lý kho Nguyên liệu') !== false) {
    $loaiDoiTacMacDinh = 'Nhà cung cấp';
} elseif (strpos($userRole, 'Quản lý kho Thành phẩm') !== false) {
    $loaiDoiTacMacDinh = 'Đại lý';
}

// XỬ LÝ XÓA
if (isset($_GET['action']) && $_GET['action'] == 'delete' && $id) {
    $stmt = $conn->prepare("DELETE FROM doitac WHERE MaDoiTac = ?");
    $stmt->execute([$id]);
    header("Location: ../Giaodien/doitac.php");
    exit();
}

// XỬ LÝ LƯU (INSERT/UPDATE)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ma = trim($_POST['MaDoiTac']);
    $ten = $_POST['TenDoiTac'];
    $cccd = $_POST['SoCCCD'];
    $sdt = $_POST['SoDienThoai'];
    $hd = $_POST['SoHopDong'];
    $ngay = $_POST['NgayKy'];
    $loai = $loaiDoiTacMacDinh;
    $is_edit = $_POST['is_edit'] ?? '0';

    try {
        if ($is_edit == '0') {
            $checkStmt = $conn->prepare("SELECT COUNT(*) FROM doitac WHERE MaDoiTac = ?");
            $checkStmt->execute([$ma]);
            if ($checkStmt->fetchColumn() > 0) {
                die("<script>alert('Lỗi: Mã đối tác [$ma] đã tồn tại!'); window.history.back();</script>");
            }
            $sql = "INSERT INTO doitac (MaDoiTac, TenDoiTac, SoCCCD, SoDienThoai, SoHopDong, NgayKy, LoaiDoiTac) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $params = [$ma, $ten, $cccd, $sdt, $hd, $ngay, $loai];
        } else {
            $sql = "UPDATE doitac SET TenDoiTac=?, SoCCCD=?, SoDienThoai=?, SoHopDong=?, NgayKy=? WHERE MaDoiTac=?";
            $params = [$ten, $cccd, $sdt, $hd, $ngay, $ma];
        }
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        header("Location: ../Giaodien/doitac.php?success=1");
        exit();
    } catch (PDOException $e) {
        die("Lỗi hệ thống: " . $e->getMessage());
    }
}

// LẤY DỮ LIỆU
$data = ['MaDoiTac' => '', 'TenDoiTac' => '', 'SoCCCD' => '', 'SoDienThoai' => '', 'SoHopDong' => '', 'NgayKy' => '', 'LoaiDoiTac' => $loaiDoiTacMacDinh];
if ($mode == 'edit') {
    $stmt = $conn->prepare("SELECT * FROM doitac WHERE MaDoiTac = ?");
    $stmt->execute([$id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!-- Chỉ phần nội dung form (không có <html><head><body>) -->
<div class="form-container">
    <h2 class="form-title">
        <?php echo ($mode == 'edit') ? '<i class="fas fa-edit"></i> Chỉnh sửa đối tác' : '<i class="fas fa-plus"></i> Thêm đối tác mới'; ?>
    </h2>

    <form method="POST" action="../Chucnang/capnhat_doitac.php" class="doi-tac-form">
        <input type="hidden" name="is_edit" value="<?php echo ($mode == 'edit') ? '1' : '0'; ?>">

        <div class="form-grid">
            <div class="form-group">
                <label class="required">Mã đối tác</label>
                <input type="text" name="MaDoiTac" value="<?php echo htmlspecialchars($data['MaDoiTac']); ?>"
                    <?php echo ($mode == 'edit') ? 'readonly' : 'required'; ?>>
            </div>

            <div class="form-group">
                <label class="required">Tên đối tác</label>
                <input type="text" name="TenDoiTac" value="<?php echo htmlspecialchars($data['TenDoiTac']); ?>" required>
            </div>

            <div class="form-group">
                <label class="required">CCCD / Mã số thuế</label>
                <input type="text" name="SoCCCD" value="<?php echo htmlspecialchars($data['SoCCCD']); ?>" required>
            </div>

            <div class="form-group">
                <label class="required">Số điện thoại</label>
                <input type="text" name="SoDienThoai" value="<?php echo htmlspecialchars($data['SoDienThoai']); ?>" required>
            </div>

            <div class="form-group">
                <label>Số hợp đồng</label>
                <input type="text" name="SoHopDong" value="<?php echo htmlspecialchars($data['SoHopDong']); ?>">
            </div>

            <div class="form-group">
                <label class="required">Ngày ký</label>
                <input type="date" name="NgayKy" value="<?php echo htmlspecialchars($data['NgayKy']); ?>" required>
            </div>

            <div class="form-group full-width">
                <label>Loại đối tác</label>
                <input type="text" name="LoaiDoiTac_display" value="<?php echo htmlspecialchars($data['LoaiDoiTac']); ?>" readonly>
            </div>
        </div>

        <div class="form-actions">
            <button type="button" onclick="window.parent.closeModal()" class="btn btn-cancel">Hủy bỏ</button>
            <button type="submit" class="btn btn-primary">Lưu thông tin</button>
        </div>
    </form>
</div>
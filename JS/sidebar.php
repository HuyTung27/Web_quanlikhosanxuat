<?php
// Lấy thông tin từ session
$user = $_SESSION['user'] ?? null;
$chucvu = $user['ChucVu'] ?? '';
$loaiKho = $_SESSION['loai_kho'] ?? '';

// Xác định trang chủ tương ứng với chức vụ
$trang_chu = "HTML/Chucnang/login.php";

if ($chucvu == 'Giám đốc') {
    $trang_chu = "giamdoc.php";
} elseif (strpos($chucvu, 'Quản lý kho') !== false) {
    $trang_chu = "quanlykho.php";
} elseif (strpos($chucvu, 'Thủ kho') !== false) {
    $trang_chu = "thukho.php";
}

// Lấy tên file hiện tại để highlight menu
$current_page = basename($_SERVER['PHP_SELF']);

// Hàm hỗ trợ kiểm tra active class
function isActive($menu_link, $current_page)
{
    return ($menu_link === $current_page) ? 'active-menu' : '';
}
?>

<aside>
    <nav>

        <?php if ($chucvu == 'Giám đốc'): ?>
            <a href="../Giaodien/giamdoc.php" class="sidebar-link <?= isActive($trang_chu, $current_page) ?>" id="nav-home">
                <i class="fas fa-home"></i> Trang chủ
            </a>
            <a href="../../HTML/Giaodien/baocao_nhapkho.php"
                class="sidebar-link <?= isActive('baocao_nhapkho.php', $current_page) ?>">
                <i class="fas fa-arrow-right-to-bracket"></i> Báo cáo nhập kho
            </a>

            <a href="../../HTML/Giaodien/baocao_xuatkho.php"
                class="sidebar-link <?= isActive('baocao_xuatkho.php', $current_page) ?>">
                <i class="fas fa-arrow-right-from-bracket"></i> Báo cáo xuất kho
            </a>

            <a href="../../HTML/Giaodien/baocao_tonkho.php"
                class="sidebar-link <?= isActive('baocao_tonkho.php', $current_page) ?>">
                <i class="fas fa-boxes-stacked"></i> Báo cáo tồn kho
            </a>

        <?php elseif (strpos($chucvu, 'Thủ kho') !== false): ?>
            <a href="../Giaodien/thukho.php" class="sidebar-link <?= isActive($trang_chu, $current_page) ?>" id="nav-home">
                <i class="fas fa-home"></i> Trang chủ
            </a>
            <a href="../Giaodien/hanghoa.php" class="sidebar-link <?= isActive('hanghoa.php', $current_page) ?>">
                <i class="fas fa-tasks"></i> Hàng hóa kho <?= mb_strtolower($loaiKho, 'UTF-8') ?>
            </a>
            <a href="../Giaodien/duyet_phieu.php" class="sidebar-link <?= isActive('duyet_phieu.php', $current_page) ?>">
                <i class="fas fa-tasks"></i> Duyệt phiếu
            </a>


        <?php elseif (strpos($chucvu, 'Quản lý kho') !== false): ?>
            <a href="../Giaodien/quanlykho.php" class="sidebar-link <?= isActive($trang_chu, $current_page) ?>" id="nav-home">
                <i class="fas fa-home"></i> Trang chủ
            </a>
            <a href="../Phieu/phieu_nhap.php" class="sidebar-link <?= isActive('phieu_nhap.php', $current_page) ?>" id="nav-import">
                <i class="fas fa-arrow-right-to-bracket"></i> Nhập kho
            </a>
            <a href="../Phieu/phieu_xuat.php" class="sidebar-link <?= isActive('phieu_xuat.php', $current_page) ?>" id="nav-export">
                <i class="fas fa-arrow-right-from-bracket"></i> Xuất kho
            </a>
            <a href="../Giaodien/quanly_hanghoa.php" class="sidebar-link <?= isActive('quanly_hanghoa.php', $current_page) ?>" id="nav-inventory">
                <i class="fas fa-boxes"></i> Quản lý hàng hóa
            </a>
            <a href="../Giaodien/doitac.php" class="sidebar-link <?= isActive('doitac.php', $current_page) ?>" id="nav-partners">
                <i class="fas fa-handshake"></i> Quản lý đối tác
            </a>

        <?php endif; ?>

        <hr style="border: 0; border-top: 1px solid #eee; margin: 10px 0;">

        <a href="../Chucnang/logout.php" class="sidebar-link">
            <i class="fas fa-sign-out-alt"></i> Đăng xuất
        </a>
    </nav>
</aside>
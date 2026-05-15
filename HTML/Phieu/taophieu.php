<?php
// 1. Kiểm tra session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../../config/db.php";

// 2. KIỂM TRA ĐĂNG NHẬP
if (!isset($_SESSION['user'])) {
    header("Location: ../../Chucnang/login.php");
    exit;
}

$type = isset($_GET['type']) ? $_GET['type'] : '';
$title = ($type === 'NHAP') ? "Nhập Kho" : (($type === 'XUAT') ? "Xuất Kho" : exit("Loại phiếu không hợp lệ!"));
$chucvu = $_SESSION['user']['ChucVu'] ?? '';

// 3. TẠO MÃ PHIẾU TỰ ĐỘNG
$prefix = ($type === 'NHAP') ? 'PN' : 'PX';
$sqlMax = "SELECT Maphieu FROM Phieu WHERE Maphieu LIKE :prefix ORDER BY Maphieu DESC LIMIT 1";
$stmtMax = $conn->prepare($sqlMax);
$stmtMax->execute(['prefix' => $prefix . '%']);
$lastMa = $stmtMax->fetchColumn();
$newMa = $lastMa ? $prefix . str_pad((int)substr($lastMa, 2) + 1, 3, '0', STR_PAD_LEFT) : $prefix . '001';

// 4. LỌC DANH SÁCH KHO THEO CHỨC VỤ
if ($chucvu === 'Quản lý kho Nguyên liệu') {
    $sqlKho = "SELECT makho, tenkho FROM Kho WHERE tenkho IN ('Nhiên Liệu', 'Nguyên Liệu', 'Phụ Tùng')";
} elseif ($chucvu === 'Quản lý kho Thành phẩm') {
    $sqlKho = "SELECT makho, tenkho FROM Kho WHERE tenkho = 'Thành Phẩm'";
} else {
    $sqlKho = "SELECT makho, tenkho FROM Kho";
}
$stmtKho = $conn->prepare($sqlKho);
$stmtKho->execute();
$dsKho = $stmtKho->fetchAll(PDO::FETCH_ASSOC);

// 5. LẤY TOÀN BỘ HÀNG HÓA KÈM TỒN KHO MỚI NHẤT (Logic yêu cầu)
// Truy vấn lấy bản ghi mới nhất trong chitietthekho dựa trên MaChiTietTheKho (timestamp-like)
$sqlHH = "SELECT h.MaHang, h.TenHang, h.MaKho, h.DuTruToiThieu, h.DuTruToiDa, 
                 COALESCE(ct_latest.TonKhoLucSau, 0) AS TonHienTai
          FROM hanghoa h
          LEFT JOIN (
              SELECT ct.MaTheKho, ct.TonKhoLucSau
              FROM chitietthekho ct
              WHERE ct.MaChiTietTheKho = (
                  SELECT MAX(ct2.MaChiTietTheKho)
                  FROM chitietthekho ct2
                  WHERE ct2.MaTheKho = ct.MaTheKho
              )
          ) ct_latest ON h.MaTheKho = ct_latest.MaTheKho";
$stmtHH = $conn->prepare($sqlHH);
$stmtHH->execute();
$allHangHoa = $stmtHH->fetchAll(PDO::FETCH_ASSOC);

// 6. LỌC ĐỐI TÁC
$loaiDoiTacFilter = "";
if ($chucvu === 'Quản lý kho Nguyên liệu') {
    $loaiDoiTacFilter = ($type === 'NHAP') ? "Nhà cung cấp" : "Xưởng";
} elseif ($chucvu === 'Quản lý kho Thành phẩm') {
    $loaiDoiTacFilter = ($type === 'XUAT') ? "Đại Lý" : "Xưởng";
}

if (!empty($loaiDoiTacFilter)) {
    $sqlDT = "SELECT madoitac, tendoitac, LoaiDoiTac FROM Doitac WHERE LoaiDoiTac = :loai";
    $stmtDT = $conn->prepare($sqlDT);
    $stmtDT->execute(['loai' => $loaiDoiTacFilter]);
} else {
    $sqlDT = "SELECT madoitac, tendoitac, LoaiDoiTac FROM Doitac";
    $stmtDT = $conn->query($sqlDT);
}
$dsDoiTac = $stmtDT->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tạo phiếu <?= $title ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link rel="stylesheet" href="../../../CSS/index.css" />
    <style>
        .form-container { max-width: 950px; margin: 20px auto; background: #ffffff; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .form-control { width: 100%; padding: 12px; border: 1.5px solid #ddd; border-radius: 10px; box-sizing: border-box; outline: none; transition: 0.3s; }
        .form-control:focus { border-color: #007bff; box-shadow: 0 0 8px rgba(0, 123, 255, 0.25); }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #444; }
        .btn { padding: 12px 25px; font-weight: bold; border-radius: 10px; cursor: pointer; border: none; transition: 0.3s; }
        .btn-primary { background: linear-gradient(135deg, #007bff, #0056b3); color: white; }
        .btn-secondary { background: #6c757d; color: white; text-decoration: none; display: inline-block; margin-left: 10px; }
        .hanghoa-row { transition: background-color 0.3s ease; }
        .error-msg { font-size: 11px; color: #d9534f; display: block; margin-top: 5px; font-weight: bold; min-height: 15px; }
        .row-warning { border: 2px solid #ffc107 !important; background-color: #fff9e6 !important; }
    </style>
</head>
<body>
    <header><h1>Quản lý <?= $title ?></h1></header>

    <div class="wrapper">
        <?php include '../../JS/sidebar.php'; ?>
        
        <main>
            <div class="form-container">
                <h2>Tạo Phiếu <?= $title ?> Mới</h2>
                <hr>
                <form id="formPhieu" action="/HTML/Chucnang/xuly_luu_phieu.php" method="POST" onsubmit="return validateXuatKho()">
                    <input type="hidden" id="loai_phieu_hidden" name="loaiphieu" value="<?= $type ?>">

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px;">
                        <div>
                            <label style="color: #d9534f;">Mã phiếu:</label>
                            <input type="text" name="maphieu" value="<?= $newMa ?>" readonly class="form-control" style="background-color: #fff3f3; font-weight: bold; border: 1px solid #d9534f;">
                        </div>
                        <div>
                            <label>Nhân viên thực hiện:</label>
                            <input type="text" name="manhanvien" value="<?= $_SESSION['user']['MaNhanVien'] ?>" readonly class="form-control" style="background: #f8f9fa;">
                        </div>
                    </div>

                    <div style="margin-bottom: 15px;">
                        <label>Chọn Kho <span style="color: red;">*</span>:</label>
                        <select name="makho" id="select-kho-chinh" required class="form-control">
                            <?php if (count($dsKho) > 1): ?><option value="">-- Chọn kho --</option><?php endif; ?>
                            <?php foreach ($dsKho as $kho): ?>
                                <option value="<?= htmlspecialchars($kho['makho']) ?>" <?= count($dsKho) === 1 ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($kho['tenkho']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="margin-bottom: 15px;">
                        <label>Chọn Đối Tác <span style="color: red;">*</span>:</label>
                        <select name="madoitac" id="select-doitac" required class="form-control" onchange="checkDoiTacXuong()">
                            <option value="">-- Chọn đối tác --</option>
                            <?php foreach ($dsDoiTac as $dt): ?>
                                <option value="<?= htmlspecialchars($dt['madoitac']) ?>" data-loai="<?= htmlspecialchars($dt['LoaiDoiTac'] ?? '') ?>">
                                    <?= htmlspecialchars($dt['tendoitac']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label>Ngày lập:</label>
                        <input type="date" name="ngay" value="<?= date('Y-m-d') ?>" required class="form-control">
                    </div>

                    <hr>
                    <table style="width: 100%; border-collapse: collapse; margin-top: 15px;" id="table-hanghoa">
                        <thead>
                            <tr style="background: #f8f9fa; border-bottom: 2px solid #eee;">
                                <th style="padding: 10px; text-align: left;">Hàng hóa *</th>
                                <th style="padding: 10px; width: 120px;">Số lượng</th>
                                <th style="padding: 10px; width: 150px;">Đơn giá</th>
                                <th style="padding: 10px; width: 150px;">Thành tiền</th>
                                <th style="width: 50px;"></th>
                            </tr>
                        </thead>
                        <tbody id="ds_hanghoa_body">
                            <tr class="hanghoa-row">
                                <td style="padding: 10px;">
                                    <select name="mahanghoa[]" class="form-control select-hanghoa" required onchange="validateTrungHangHoa()">
                                        <option value="">-- Chọn kho trước --</option>
                                    </select>
                                    <small class="error-msg"></small>
                                </td>
                                <td><input type="number" name="soluong[]" class="form-control soluong" min="1" value="1" oninput="tinhTienDong(this)"></td>
                                <td><input type="number" name="dongia[]" class="form-control dongia" min="0" value="0" oninput="tinhTienDong(this)"></td>
                                <td><input type="text" class="form-control thanhtien" readonly style="background: #e9ecef; font-weight: bold; color: #28a745;" value="0"></td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>

                    <button type="button" class="btn" style="background: #28a745; color: white; margin-top: 15px;" onclick="themDongHang()">
                        <i class="fas fa-plus"></i> Thêm mặt hàng
                    </button>

                    <div style="text-align: right; margin-top: 20px;">
                        <strong>Tổng cộng phiếu: <span id="tong_cong_phieu" style="color: #d9534f; font-size: 1.4rem;">0</span> VNĐ</strong>
                    </div>

                    <div style="margin-top: 30px;">
                        <button type="submit" class="btn btn-primary">Xác nhận tạo phiếu</button>
                        <a href="javascript:history.back()" class="btn btn-secondary">Quay lại</a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
    // Nhận dữ liệu hàng hóa từ PHP
    const inventoryData = <?= json_encode($allHangHoa) ?>;
    let htmlOptionsHangHoa = '<option value="">-- Chọn hàng hóa --</option>';

    // 1. Logic so sánh tồn kho và xác nhận tạo phiếu
    function validateXuatKho() {
        const loaiPhieu = document.getElementById('loai_phieu_hidden').value;
        if (loaiPhieu !== 'XUAT') return true; 

        let canhBaoText = "";
        let coVuotTon = false;

        document.querySelectorAll('.hanghoa-row').forEach((row) => {
            const select = row.querySelector('.select-hanghoa');
            const inputSL = row.querySelector('.soluong');
            
            if (select.value !== "") {
                const optionSelected = select.options[select.selectedIndex];
                const tonKho = parseFloat(optionSelected.getAttribute('data-tonkho')) || 0;
                const soLuongXuat = parseFloat(inputSL.value) || 0;
                const tenHang = optionSelected.text.split(" (Tồn:")[0];

                if (soLuongXuat > tonKho) {
                    coVuotTon = true;
                    canhBaoText += `- ${tenHang}: Xuất ${soLuongXuat} > Tồn hiện tại: ${tonKho}\n`;
                    row.classList.add('row-warning');
                } else {
                    row.classList.remove('row-warning');
                }
            }
        });

        if (coVuotTon) {
            // Hiển thị hộp thoại Confirm (Tiếp tục = OK, Hủy = Cancel)
            const result = confirm("CẢNH BÁO TỒN KHO!\n\n" + canhBaoText + "\nSố lượng xuất vượt quá tồn kho hiện tại. Bạn có chắc chắn muốn TIẾP TỤC tạo phiếu không?\n\n- Nhấn OK để xác nhận tạo.\n- Nhấn Hủy để quay lại chỉnh sửa.");
            return result; // Nếu false, form sẽ không gửi
        }
        return true; 
    }

    // 2. Báo đỏ khi trùng mặt hàng
    function validateTrungHangHoa() {
        const rows = document.querySelectorAll('.hanghoa-row');
        const seenIds = [];
        rows.forEach(row => {
            row.style.backgroundColor = "transparent";
            row.querySelector('.error-msg').innerText = "";
        });

        rows.forEach(row => {
            const select = row.querySelector('.select-hanghoa');
            const val = select.value;
            if (val !== "") {
                if (seenIds.includes(val)) {
                    row.style.backgroundColor = "#fff5f5";
                    row.querySelector('.error-msg').innerText = "⚠ Đã chọn mặt hàng này!";
                } else {
                    seenIds.push(val);
                }
            }
        });
    }

    // 3. Khóa đơn giá nếu chọn Xưởng
    function checkDoiTacXuong() {
        const selectDoiTac = document.getElementById('select-doitac');
        const selectedOption = selectDoiTac.options[selectDoiTac.selectedIndex];
        const isXuong = selectedOption.getAttribute('data-loai') === "Xưởng" || selectedOption.text.includes("Xưởng");

        document.querySelectorAll('.hanghoa-row').forEach(row => {
            const inputDonGia = row.querySelector('.dongia');
            if (isXuong) {
                inputDonGia.value = 0;
                inputDonGia.readOnly = true;
                inputDonGia.style.backgroundColor = "#f1f3f5";
            } else {
                inputDonGia.readOnly = false;
                inputDonGia.style.backgroundColor = "#fff";
            }
            tinhTienDong(inputDonGia);
        });
    }

    // 4. Hàm render danh sách hàng hóa theo Kho đã chọn (Không dùng Ajax)
    function renderHangHoaOptions(maKho) {
        let options = '<option value="">-- Chọn hàng hóa --</option>';
        const filtered = inventoryData.filter(item => item.MaKho == maKho);
        filtered.forEach(item => {
            options += `<option value="${item.MaHang}" data-tonkho="${item.TonHienTai}">
                            ${item.TenHang} (Tồn: ${item.TonHienTai})
                        </option>`;
        });
        return options;
    }

    document.getElementById('select-kho-chinh').addEventListener('change', function() {
        const maKho = this.value;
        if (!maKho) return;

        htmlOptionsHangHoa = renderHangHoaOptions(maKho);
        document.querySelectorAll('.select-hanghoa').forEach(s => s.innerHTML = htmlOptionsHangHoa);
        
        // Reset bảng về 1 dòng khi đổi kho
        const tbody = document.getElementById('ds_hanghoa_body');
        while (tbody.rows.length > 1) tbody.deleteRow(1);
        tinhTongPhieu();
    });

    // 5. Thêm dòng
    function themDongHang() {
        const tbody = document.getElementById('ds_hanghoa_body');
        const selectDoiTac = document.getElementById('select-doitac');
        const isXuong = selectDoiTac.options[selectDoiTac.selectedIndex]?.getAttribute('data-loai') === "Xưởng" || selectDoiTac.options[selectDoiTac.selectedIndex]?.text.includes("Xưởng");
        const readOnlyAttr = isXuong ? 'readonly style="background-color: #f1f3f5;"' : '';

        const newRow = document.createElement('tr');
        newRow.className = 'hanghoa-row';
        newRow.innerHTML = `
            <td style="padding: 10px;">
                <select name="mahanghoa[]" class="form-control select-hanghoa" required onchange="validateTrungHangHoa()">
                    ${htmlOptionsHangHoa}
                </select>
                <small class="error-msg"></small>
            </td>
            <td><input type="number" name="soluong[]" class="form-control soluong" min="1" value="1" oninput="tinhTienDong(this)"></td>
            <td><input type="number" name="dongia[]" class="form-control dongia" min="0" value="0" ${readOnlyAttr} oninput="tinhTienDong(this)"></td>
            <td><input type="text" class="form-control thanhtien" readonly style="background: #e9ecef; font-weight: bold; color: #28a745;" value="0"></td>
            <td><button type="button" onclick="xoaDong(this)" style="color:#d9534f; border:none; background:none; cursor:pointer;"><i class="fas fa-trash-alt"></i></button></td>
        `;
        tbody.appendChild(newRow);
    }

    function xoaDong(btn) {
        btn.closest('tr').remove();
        tinhTongPhieu();
        validateTrungHangHoa();
    }

    function tinhTienDong(input) {
        const row = input.closest('tr');
        const sl = parseFloat(row.querySelector('.soluong').value) || 0;
        const dg = parseFloat(row.querySelector('.dongia').value) || 0;
        row.querySelector('.thanhtien').value = (sl * dg).toLocaleString('vi-VN');
        tinhTongPhieu();
    }

    function tinhTongPhieu() {
        let tong = 0;
        document.querySelectorAll('.hanghoa-row').forEach(row => {
            const sl = parseFloat(row.querySelector('.soluong').value) || 0;
            const dg = parseFloat(row.querySelector('.dongia').value) || 0;
            tong += (sl * dg);
        });
        document.getElementById('tong_cong_phieu').innerText = tong.toLocaleString('vi-VN');
    }

    // Tự động load hàng hóa nếu kho đã được chọn sẵn (cho trường hợp Quản lý chỉ có 1 kho)
    window.onload = function() {
        const selectKho = document.getElementById('select-kho-chinh');
        if(selectKho.value) {
            selectKho.dispatchEvent(new Event('change'));
        }
    }
    </script>
</body>
</html>
<?php
session_start();
header("Cache-Control: no-cache, must-revalidate");
require_once '../../config/db.php';
if (!isset($_SESSION['user'])) {
    header("Location: ../Chucnang/login.php");
    exit();
}

$user = $_SESSION['user'];
$chucvu = $user['ChucVu'];

try {
    // Logic lấy dữ liệu theo chức vụ
    $sql = "SELECT * FROM doitac";
    if (strpos($chucvu, 'Nguyên liệu') !== false) {
        $sql .= " WHERE LoaiDoiTac = 'Nhà cung cấp'";
    } elseif (strpos($chucvu, 'Thành phẩm') !== false) {
        $sql .= " WHERE LoaiDoiTac = 'Đại lý'";
    }
    $sql .= " ORDER BY MaDoiTac DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $partners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Lỗi kết nối: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Đối tác - Hệ thống kho</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <link rel="stylesheet" href="../../CSS/index.css">
    <style>
        /* Modal chung - override hoàn toàn index.css */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.6);
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            width: 92%;
            max-width: 760px;
            max-height: 92vh;
            overflow-y: auto;
            position: relative;
            margin: 20px;
        }

        .close-modal {
            position: absolute;
            top: 16px;
            right: 20px;
            font-size: 32px;
            font-weight: bold;
            color: #6b7280;
            cursor: pointer;
            z-index: 10;
            line-height: 1;
        }

        .close-modal:hover {
            color: #ef4444;
        }

        /* Form container */
        .form-container {
            background: white;
            width: 100%;
            border-radius: 0 0 12px 12px;
        }

        .form-title {
            background: #f8f9fa;
            padding: 20px 24px;
            font-size: 1.4rem;
            font-weight: 600;
            color: #333;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
        }

        .doi-tac-form {
            padding: 24px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px 24px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        label {
            font-size: 0.95rem;
            font-weight: 500;
            color: #444;
        }

        .required::after {
            content: "*";
            color: #e63946;
            margin-left: 4px;
            font-weight: bold;
        }

        input[type="text"],
        input[type="date"] {
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.95rem;
            background: #fff;
            transition: border-color 0.2s;
            width: 100%;
        }

        input[type="text"]:focus,
        input[type="date"]:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }

        input[readonly] {
            background: #f3f4f6;
            color: #6b7280;
            cursor: not-allowed;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }

        .form-actions .btn {
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
        }

        .form-actions .btn-cancel {
            background: #e5e7eb;
            color: #374151;
        }

        .form-actions .btn-cancel:hover {
            background: #d1d5db;
        }

        .form-actions .btn-primary {
            background: #3b82f6;
            color: white;
        }

        .form-actions .btn-primary:hover {
            background: #2563eb;
        }

        @media (max-width: 640px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <script src="../../JS/side_bar.js"></script>
    <script src="../../JS/index.js"></script>
</head>

<body>
    <header>
        <h1>Hệ thống quản lý kho</h1>
    </header>
    <div class="wrapper">
        <?php include '../../JS/sidebar.php'; ?>

        <main>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="font-size: 1.5rem">🤝 Danh sách đối tác</h2>
                <button onclick="openCreateModal('../Chucnang/capnhat_doitac.php')" class="btn btn-primary">+ Thêm mới</button>
            </div>

            <div style="background: white; padding: 15px; border-radius: 10px; margin-bottom: 20px; display: flex; gap: 15px; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
                <label>🔍 Tìm mã đối tác:</label>
                <input list="partnerCodes" id="searchInput" placeholder="Gõ mã để tìm..." style="padding: 8px; width: 250px; border: 1px solid #ddd; border-radius: 5px;">
                <datalist id="partnerCodes">
                    <?php foreach ($partners as $p): ?>
                        <option value="<?php echo $p['MaDoiTac']; ?>"><?php echo $p['TenDoiTac']; ?></option>
                    <?php endforeach; ?>
                </datalist>
                <button onclick="location.reload()" class="btn">Tất cả</button>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Mã đối tác</th>
                            <th>Tên đối tác</th>
                            <th>CCCD/MST</th>
                            <th>SĐT</th>
                            <th>Số HĐ</th>
                            <th>Loại</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="partnerTable">
                        <?php foreach ($partners as $row): ?>
                            <tr>
                                <td style="font-weight: bold;"><?php echo $row['MaDoiTac']; ?></td>
                                <td><?php echo $row['TenDoiTac']; ?></td>
                                <td><?php echo $row['SoCCCD']; ?></td>
                                <td><?php echo $row['SoDienThoai']; ?></td>
                                <td><?php echo $row['SoHopDong']; ?></td>
                                <td><span class="status-badge <?php echo ($row['LoaiDoiTac'] == 'Nhà cung cấp') ? 'status-completed' : 'status-pending'; ?>">
                                        <?php echo $row['LoaiDoiTac']; ?></span></td>
                                <td>
                                    <button onclick="editPartner('<?php echo $row['MaDoiTac']; ?>')" class="btn" style="color:#4f46e5"><i class="fas fa-edit"></i></button>
                                    <button onclick="deletePartner('<?php echo $row['MaDoiTac']; ?>')" class="btn" style="color:#ef4444"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <div id="createModal" class="modal-overlay">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <div id="modal-body-content"></div>
        </div>
    </div>

    <script>
        // Tìm kiếm nhanh trong bảng
        document.getElementById('searchInput').addEventListener('input', function() {
            let filter = this.value.toUpperCase();
            let rows = document.querySelectorAll('#partnerTable tr');
            rows.forEach(row => {
                let code = row.cells[0].textContent.toUpperCase();
                row.style.display = code.indexOf(filter) > -1 ? '' : 'none';
            });
        });

        function editPartner(id) {
            openCreateModal('../Chucnang/capnhat_doitac.php?id=' + id);
        }

        function deletePartner(id) {
            if (confirm('Bạn có muốn xóa đối tác này không?')) {
                // Bạn có thể tạo file delete riêng hoặc dùng chính capnhat_doitac.php xử lý action=delete
                window.location.href = '../Chucnang/capnhat_doitac.php?action=delete&id=' + id;
            }
        }
    </script>
</body>

</html>
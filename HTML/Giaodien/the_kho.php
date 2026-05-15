<?php session_start(); ?>
<?php
//include '../Chucnang/auth.php';
?>
<!DOCTYPE html>
<html lang="vi">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Quản lý hàng hóa - Hệ thống quản lý kho</title>
    <script src="../../JS/index.js"></script>
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css"
    />
    <link rel="stylesheet" href="../../CSS/index.css" />
  </head>
  <body>
    <header>
      <h1>Hệ thống quản lý kho</h1>
    </header>

    <div class="wrapper">
      <?php include '../../JS/sidebar.php'; ?>
      <main>
        <div
          style="
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
          "
        >
          <h2 style="font-size: 1.5rem">📦 Quản lý hàng hóa</h2>
          <button
            onclick="openCreateModal('../Chucnang/form_them_hang.php')"
            class="btn btn-primary"
          >
            + Thêm hàng hóa
          </button>
        </div>

        <div class="stats-grid" style="margin-bottom: 24px">
          <div class="card">
            <p>Tổng mặt hàng</p>
            <h3 id="total-items">0</h3>
          </div>
          <div class="card">
            <p>Đủ hàng</p>
            <h3 id="in-stock-items" style="color: #10b981">0</h3>
          </div>
          <div class="card">
            <p>Cần nhập thêm</p>
            <h3 id="low-stock-items" style="color: #ef4444">0</h3>
          </div>
        </div>

        <input
          type="text"
          id="search-input"
          class="search-bar"
          placeholder="🔍 Tìm kiếm mã hoặc tên hàng..."
        />

        <div id="inventory-container" class="inventory-list"></div>
      </main>
    </div>

    <div id="createModal" class="modal-overlay" style="display: none">
      <div class="modal-content">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <div id="modal-body-content"></div>
      </div>
    </div>
  </body>
</html>

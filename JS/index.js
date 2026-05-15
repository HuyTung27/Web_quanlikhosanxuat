/* index.js - HỆ THỐNG QUẢN LÝ KHO THỐNG NHẤT */



// --- 2. QUẢN LÝ SỰ KIỆN TRANG ---
document.addEventListener("DOMContentLoaded", () => {
  // Kiểm tra nếu đang ở trang tạo phiếu nhập
  if (document.getElementById("formNhapKho")) {
    initForm("IMPORT");
  }
  // Kiểm tra nếu đang ở trang tạo phiếu xuất
  if (document.getElementById("formXuatKho")) {
    initForm("EXPORT");
  }
  // Render theo từng trang cụ thể
  if (document.getElementById("inventory-container")) renderProducts(products);
  if (document.getElementById("export-table-body"))
    renderTable("export-table-body", allExports);
  if (document.getElementById("import-table-body"))
    renderTable("import-table-body", allImports);

  // Xử lý Form tìm kiếm hàng hóa
  const searchInput = document.getElementById("search-input");
  if (searchInput) {
    searchInput.addEventListener("input", (e) => {
      const val = e.target.value.toLowerCase();
      const filtered = products.filter(
        (p) =>
          p.id.toLowerCase().includes(val) || p.name.toLowerCase().includes(val)
      );
      renderProducts(filtered);
    });
  }

  // Lắng nghe sự kiện Submit cho các Form (Dành cho trang tạo phiếu lẻ hoặc Modal)
  const formThemHang = document.getElementById("formThemHang");
  if (formThemHang)
    formThemHang.addEventListener("submit", (e) => {
      e.preventDefault();
      saveNewProduct();
    });

  const formNhapKho = document.getElementById("formNhapKho");
  if (formNhapKho)
    formNhapKho.addEventListener("submit", (e) => {
      e.preventDefault();
      saveTransaction("IMPORT");
    });

  const formTaoPhieuXuat = document.getElementById("formXuatKho");
  if (formTaoPhieuXuat)
    formTaoPhieuXuat.addEventListener("submit", (e) => {
      e.preventDefault();
      saveTransaction("EXPORT");
    });
});

// --- 3. HÀM XỬ LÝ NGHIỆP VỤ ---

// Lưu Hàng Hóa Mới
function saveNewProduct() {
  const newProd = {
    id: document.getElementById("maHang").value,
    name: document.getElementById("tenHang").value,
    min: parseInt(document.getElementById("minStock").value),
    max: parseInt(document.getElementById("maxStock").value),
    stock: parseInt(document.getElementById("currentStock").value),
  };
  products.push(newProd);
  localStorage.setItem("warehouse_products", JSON.stringify(products));
  alert("Thêm hàng hóa thành công!");
  location.reload();
}

// Lưu Phiếu Nhập / Xuất và CẬP NHẬT KHO
function saveTransaction(type) {
  const maPhieu = document.getElementById("maPhieu").value;
  const doiTac = document.getElementById(
    type === "IMPORT" ? "maPhieu" : "khachHang"
  ).value; // Tùy biến theo ID form của bạn
  const ngay = new Date().toLocaleDateString("vi-VN");

  // Lấy thông tin hàng hóa từ các input trong table (dòng đầu tiên)
  const tenHangInput = document.querySelector("tbody input[type='text']").value;
  const soLuongInput = parseInt(
    document.querySelector("tbody input[type='number']").value
  );
  // Lưu phiếu
  const newRecord = {
    code: maPhieu,
    partner: doiTac,
    date: ngay,
    status: "Chờ xử lý",
    itemName: tenHangInput,
    quantity: soLuongInput,
  };

  if (type === "IMPORT") {
    allImports.push(newRecord);
    localStorage.setItem("warehouse_imports", JSON.stringify(allImports));
  } else {
    allExports.push(newRecord);
    localStorage.setItem("warehouse_exports", JSON.stringify(allExports));
  }
  window.location.href =
    type === "IMPORT" ? "phieu_nhap.html" : "phieu_xuat.html";
}

// --- 4. HÀM HIỂN THỊ GIAO DIỆN ---

function renderProducts(data) {
  const container = document.getElementById("inventory-container");
  if (!container) return;

  container.innerHTML = data
    .map((p) => {
      const isLow = p.stock < p.min;
      return `
        <div class="item-card">
            <div class="item-info">
                <span style="color: #9ca3af; font-size: 12px">Mã: ${p.id}</span>
                <span class="status-badge ${
                  isLow ? "status-pending" : "status-completed"
                }" style="margin-left:10px">
                    ${isLow ? "Cần nhập" : "Đủ hàng"}
                </span>
                <h3>${p.name}</h3>
                <div class="item-details">
                    <div>Tối thiểu<br><span>${p.min}</span></div>
                    <div>Tối đa<br><span>${p.max}</span></div>
                    <div>Số lượng<br><span class="val-highlight" style="color:${
                      isLow ? "#ef4444" : "#10b981"
                    }">${p.stock}</span></div>
                </div>
            </div>
            <div class="actions">
                <button class="btn" style="background:#eff6ff; color:#1d4ed8" onclick="openDetailModal('${
                  p.id
                }')">📄 Chi tiết</button>
                <button class="btn" style="background:#fef2f2; color:#dc2626" onclick="deleteProduct('${
                  p.id
                }')"><i class="fas fa-trash"></i></button>
            </div>
        </div>`;
    })
    .join("");

  // Cập nhật con số thống kê
  if (document.getElementById("total-items")) {
    document.getElementById("total-items").innerText = data.length;
    document.getElementById("in-stock-items").innerText = data.filter(
      (p) => p.stock >= p.min
    ).length;
    document.getElementById("low-stock-items").innerText = data.filter(
      (p) => p.stock < p.min
    ).length;
  }
}

function renderTable(targetId, data) {
  const tbody = document.getElementById(targetId);
  if (!tbody) return;

  tbody.innerHTML = data
    .map((item) => {
      // Xác định class dựa trên trạng thái
      const statusClass =
        item.status === "Hoàn thành" ? "status-completed" : "status-pending";

      return `
        <tr>
            <td>${item.code}</td>
            <td>${item.partner || item.customer || "---"}</td>
            <td>${item.date}</td>
            <td><span class="status-badge ${statusClass}">${
        item.status
      }</span></td>
        </tr>
    `;
    })
    .reverse()
    .join("");
}

// Hàm mở chi tiết hàng hóa (ĐÃ SỬA LỖI ĐỔ DỮ LIỆU)
async function openDetailModal(productId) {
  const modal = document.getElementById("createModal");
  const container = document.getElementById("modal-body-content");
  const product = products.find((p) => p.id === productId);
  if (!product) return;

  try {
    const response = await fetch("chi_tiet_the_kho.html");
    container.innerHTML = await response.text();

    // Đổ dữ liệu
    document.getElementById("detail-maHang").innerText = product.id;
    document.getElementById("detail-tenHang").innerText = product.name;
    document.getElementById("detail-min").innerText = product.min;
    document.getElementById("detail-max").innerText = product.max;
    document.getElementById("detail-stock").innerText = product.stock;

    // Lọc lịch sử từ cả 2 nguồn Import/Export
    const history = [
      ...allImports
        .filter((i) => i.itemName === product.name)
        .map((i) => ({
          ...i,
          type: "Nhập",
          color: "#10b981",
          icon: "fa-arrow-down",
        })),
      ...allExports
        .filter((e) => e.itemName === product.name)
        .map((e) => ({
          ...e,
          type: "Xuất",
          color: "#3b82f6",
          icon: "fa-arrow-up",
          quantity: -e.quantity,
        })),
    ].sort((a, b) => new Date(b.date) - new Date(a.date));

    document.getElementById("history-list").innerHTML =
      history
        .map((h) => {
          // Nếu phiếu chưa hoàn thành, có thể hiển thị màu vàng nhạt hoặc icon khác
          const isPending = h.status === "Đang chờ";
          const statusColor = isPending ? "#f59e0b" : h.color; // Màu vàng cam cho Đang chờ

          return `
        <div style="display:flex; justify-content:space-between; padding:10px; border-bottom:1px solid #eee; opacity: ${
          isPending ? "0.7" : "1"
        }">
            <span>
                <i class="fas ${
                  isPending ? "fa-clock" : h.icon
                }" style="color:${statusColor}"></i> 
                ${h.type} - ${h.status} (${h.date})
            </span>
            <b style="color:${statusColor}">${h.quantity > 0 ? "+" : ""}${
            h.quantity
          }</b>
        </div>
    `;
        })
        .join("") || "Chưa có giao dịch.";

    modal.style.display = "flex";
  } catch (e) {
    console.error(e);
  }
}

// Các hàm hỗ trợ Modal khác
function closeModal() {
  document.getElementById("createModal").style.display = "none";
}
function deleteProduct(id) {
  if (confirm("Xóa mặt hàng này?")) {
    products = products.filter((p) => p.id !== id);
    localStorage.setItem("warehouse_products", JSON.stringify(products));
    renderProducts(products);
  }
}
// Hàm dùng chung để mở modal nạp form từ file khác (nếu cần)
// Hàm dùng chung để mở modal nạp form từ file khác
async function openCreateModal(url) {
  const modal = document.getElementById("createModal");
  const container = document.getElementById("modal-body-content");

  try {
    // 1. Tải nội dung file
    const response = await fetch(url);
    const htmlText = await response.text();

    // 2. Chỉ lấy nội dung trong thẻ <main> hoặc <div class="form-card"> để tránh lồng thẻ html/head/body
    const parser = new DOMParser();
    const doc = parser.parseFromString(htmlText, "text/html");

    // Ưu tiên lấy form-card, nếu không có thì lấy main, không thì lấy body
    const contentNode =
      doc.querySelector(".form-card") || doc.querySelector("main") || doc.body;

    // Đổ dữ liệu vào Modal
    container.innerHTML = contentNode.innerHTML;
    modal.style.display = "flex";

    // 3. Khởi tạo dữ liệu (Tự động điền Mã phiếu, Nhân viên...)
    // Cần setTimeout nhỏ để đảm bảo HTML đã được dựng xong
    setTimeout(() => {
      if (url.includes("tao_phieu_nhap")) {
        initForm("IMPORT");
      } else if (url.includes("tao_phieu_xuat")) {
        initForm("EXPORT");
      }

      // 4. Gán lại sự kiện Submit cho form mới nạp vào (QUAN TRỌNG)
      // Vì code lắng nghe sự kiện lúc đầu trang (DOMContentLoaded) không tác động lên form mới này
      const formHang = container.querySelector("#formThemHang");
      if (formHang)
        formHang.addEventListener("submit", (e) => {
          e.preventDefault();
          saveNewProduct();
        });

      const formNhap = container.querySelector("#formNhapKho");
      if (formNhap)
        formNhap.addEventListener("submit", (e) => {
          e.preventDefault();
          saveTransaction("IMPORT");
        });

      const formXuat = container.querySelector("#formXuatKho");
      if (formXuat)
        formXuat.addEventListener("submit", (e) => {
          e.preventDefault();
          saveTransaction("EXPORT");
        });
    }, 50);
  } catch (e) {
    console.error("Lỗi mở modal:", e);
    alert(
      "Không thể tải biểu mẫu. Vui lòng kiểm tra lại file (nhấn F12 Console để xem lỗi)."
    );
  }
}
//..........................................................................

function initForm(type) {
  const maPhieuInput = document.getElementById("maPhieu");
  const nhanVienInput = document.getElementById("nhanVien");
  const dtSelect = document.getElementById("doiTacSelect");
  const khoSelect = document.getElementById("khoSelect");

  // 1. Điền nhân viên
  if (nhanVienInput) {
    nhanVienInput.value = `${currentUser.id} - ${currentUser.name}`;
  }
  // 2. Tạo mã phiếu
  if (maPhieuInput) {
    const prefix = type === "IMPORT" ? "PNK" : "PXK";
    const randomId = Math.floor(Math.random() * 1000)
      .toString()
      .padStart(3, "0");
    maPhieuInput.value = `${prefix}${randomId}`;
  } // 3. Đổ dữ liệu Đối tác
  if (dtSelect) {
    dtSelect.innerHTML = partners
      .map((p) => `<option value="${p.id}">${p.id} - ${p.name}</option>`)
      .join("");
  }
  // 4. Đổ dữ liệu Kho
  if (khoSelect) {
    khoSelect.innerHTML =
      '<option value="">-- Chọn kho --</option>' +
      warehouses
        .map((k) => `<option value="${k.id}">${k.id} - ${k.name}</option>`)
        .join("");
  }
  // 5. Ẩn bảng hàng hóa
  const table = document.querySelector(".form-body table");
  if (table) table.style.display = "none";
}

// 5. Chỉ hiển thị hàng hóa sau khi chọn kho
function handleWarehouseChange() {
  const khoVal = document.getElementById("khoSelect").value;
  const table = document.querySelector("table");
  if (khoVal) {
    table.style.display = "table";
    loadProductDataList(); // Nạp danh sách hàng vào datalist
  } else {
    table.style.display = "none";
  }
}

function loadProductDataList() {
  const list = document.getElementById("productList");
  // 'products' lấy từ localStorage đã thống nhất ở các bước trước
  list.innerHTML = products
    .map((p) => `<option value=\"${p.id} - ${p.name}\">`)
    .join("");
}

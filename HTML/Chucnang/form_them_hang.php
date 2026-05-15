<main>
  <div class="form-header">
    <h2 style="font-size: 1.25rem">Thêm hàng hóa mới</h2>
  </div>
  <form id="formThemHang" class="form-body">
    <div class="form-group" style="margin-bottom: 16px">
      <label>Mã hàng *</label>
      <input type="text" id="maHang" required placeholder="VD: A01" />
    </div>
    <div class="form-group" style="margin-bottom: 16px">
      <label>Tên hàng *</label>
      <input type="text" id="tenHang" required placeholder="Tên sản phẩm" />
    </div>
    <div class="grid-2">
      <div class="form-group">
        <label>Dự trữ tối thiểu</label>
        <input type="number" id="minStock" value="10" />
      </div>
      <div class="form-group">
        <label>Dự trữ tối đa</label>
        <input type="number" id="maxStock" value="100" />
      </div>
    </div>
    <div class="form-group" style="margin-bottom: 24px">
      <label>Số lượng ban đầu</label>
      <input type="number" id="currentStock" value="0" />
    </div>
    <div style="display: flex; justify-content: flex-end; gap: 12px">
      <button
        type="button"
        onclick="closeModal()"
        class="btn"
        style="background: #e5e7eb; color: #374151"
      >
        Hủy
      </button>
      <button type="submit" class="btn btn-primary" style="background: #10b981" onclick="closeModal()">
        Thêm
      </button>
    </div>
  </form>
</main>

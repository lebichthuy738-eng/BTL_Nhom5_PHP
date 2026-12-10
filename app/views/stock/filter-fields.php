<select name="stock" aria-label="Mọi tình trạng tồn kho">
  <option value="">Mọi tình trạng tồn kho</option>
  <option value="available" <?= $filters['stock'] === 'available' ? 'selected' : '' ?>>Còn hàng</option>
  <option value="low" <?= $filters['stock'] === 'low' ? 'selected' : '' ?>>Sắp hết hàng</option>
  <option value="empty" <?= $filters['stock'] === 'empty' ? 'selected' : '' ?>>Hết hàng</option>
</select>
<select name="expiry" aria-label="Mọi hạn sử dụng">
  <option value="">Mọi hạn sử dụng</option>
  <option value="valid" <?= $filters['expiry'] === 'valid' ? 'selected' : '' ?>>Còn hạn</option>
  <option value="soon" <?= $filters['expiry'] === 'soon' ? 'selected' : '' ?>>Sắp hết hạn</option>
  <option value="expired" <?= $filters['expiry'] === 'expired' ? 'selected' : '' ?>>Đã hết hạn</option>
  <option value="none" <?= $filters['expiry'] === 'none' ? 'selected' : '' ?>>Không có hạn sử dụng</option>
</select>

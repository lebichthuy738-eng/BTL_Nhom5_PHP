<?php
  $title = 'Quản lý tài khoản';
  $isEdit = !empty($edit);
?>
<style>
  .account-name {
    display:flex;
    align-items:center;
    gap:9px
  }
  .account-avatar {
    width:40px;
    height:40px;
    border-radius:50%;
    object-fit:cover;
    flex:0 0 40px;
    border:2px solid #fff1f3
  }
  .avatar-preview {
    display:flex;
    align-items:center;
    gap:12px
  }
  .avatar-preview img {
    width:76px;
    height:76px;
    border-radius:50%;
    object-fit:cover;
    border:2px solid #fff1f3
  }
  .avatar-preview span {
    color:#6f6d69;
    font-size:13px
  }
</style>
<h2>👥 Quản lý tài khoản nhân viên</h2>
<div class="grid2">
  <div class="card">
    <h3><?= $isEdit ? 'Sửa tài khoản' : 'Thêm nhân viên' ?></h3>
    <form method="post" action="<?= url('users/save') ?>" class="form" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $isEdit ? (int) $edit['id'] : 0 ?>">
      <div class="avatar-preview">
        <img src="<?= !empty($edit['avatar_path']) ? e(base_url() . '/' . $edit['avatar_path']) : e(asset('images/images.jpg')) ?>" alt="Ảnh đại diện">
        <span><?= !empty($edit['avatar_path']) ? 'Ảnh đại diện hiện tại' : 'Ảnh đại diện mặc định' ?></span>
      </div>
      <label>Ảnh đại diện mới (JPG, PNG, GIF, WEBP; tối đa 3 MB)<input type="file" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp"></label>
      <label>Họ tên *<input name="name" required value="<?= e($edit['name'] ?? '') ?>"></label>
      <label>Tên đăng nhập *<input name="username" <?= $isEdit ? 'readonly' : 'required' ?> value="<?= e($edit['username'] ?? '') ?>"></label>
      <label>Mật khẩu <?= $isEdit ? '(để trống nếu không đổi)' : '*' ?><input type="password" name="password" minlength="6" <?= $isEdit ? '' : 'required' ?>></label>
      <label>Số điện thoại<input name="phone" value="<?= e($edit['phone'] ?? '') ?>"></label>
      <label>Email<input type="email" name="email" value="<?= e($edit['email'] ?? '') ?>"></label>
      <label>Câu hỏi bảo mật *<input name="question" required value="<?= e($edit['security_question'] ?? '') ?>"></label>
      <label>Câu trả lời bảo mật <?= $isEdit ? '(để trống nếu không đổi)' : '*' ?><input name="answer" <?= $isEdit ? '' : 'required' ?>></label>
      <label>Mã PIN 6 số <?= $isEdit ? '(để trống nếu không đổi)' : '*' ?><input name="pin" inputmode="numeric" maxlength="6" pattern="\d{6}" <?= $isEdit ? '' : 'required' ?>></label>
      <div class="row">
        <button class="btn primary">Lưu</button>
        <?php if ($isEdit): ?>
          <a class="btn" href="<?= url('users/index') ?>">Hủy</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
  <div class="card">
    <h3>Danh sách tài khoản</h3>
    <div class="scroll">
      <table class="table">
        <thead>
          <tr>
            <th>Họ tên</th>
            <th>Đăng nhập</th>
            <th>Quyền</th>
            <th>Hoạt động</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $x): ?>
            <tr>
              <td>
                <div class="account-name"><img class="account-avatar" src="<?= !empty($x['avatar_path']) ? e(base_url() . '/' . $x['avatar_path']) : e(asset('images/images.jpg')) ?>" alt="Ảnh đại diện của <?= e($x['name']) ?>"><span><?= e($x['name']) ?></span></div>
              </td>
              <td><?= e($x['username']) ?></td>
              <td><?= $x['role'] === 'admin' ? 'Admin' : 'Nhân viên' ?></td>
              <td>
                <form method="post" action="<?= url('users/toggle') ?>">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $x['id'] ?>">
                  <input type="checkbox" <?= $x['active'] ? 'checked' : '' ?> onchange="this.form.submit()" <?= $x['id'] == Auth::id() ? 'disabled' : '' ?>>
                </form>
              </td>
              <td class="actions">
                <a href="<?= url('users/index', ['id' => $x['id']]) ?>">Sửa</a>
                <?php if ($x['role'] !== 'admin'): ?>
                  <form method="post" action="<?= url('users/delete') ?>" data-confirm="Xóa tài khoản này?">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="link danger">Xóa</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

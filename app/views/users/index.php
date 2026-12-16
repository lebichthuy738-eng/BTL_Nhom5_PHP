<?php $title = 'Quản lý tài khoản'; $isEdit = !empty($edit); ?>
<style nonce="<?= e(csp_nonce()) ?>">
.account-name{display:flex;align-items:center;gap:9px}.account-initial{display:grid;width:36px;height:36px;flex:0 0 36px;place-items:center;border-radius:50%;background:#fff1f3;color:#d93148;font-weight:700}
</style>
<h2>👥 Quản lý tài khoản nhân viên</h2>
<div class="grid2">
  <div class="card">
    <h3><?= $isEdit ? 'Sửa tài khoản' : 'Thêm nhân viên' ?></h3>
    <form method="post" action="<?= url('users/save') ?>" class="form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $isEdit ? (int) $edit['id'] : 0 ?>">
      <label>Họ tên *<input name="name" required value="<?= e($edit['name'] ?? '') ?>"></label>
      <label>Tên đăng nhập *<input name="username" <?= $isEdit ? 'readonly' : 'required' ?> value="<?= e($edit['username'] ?? '') ?>"></label>
      <label>Mật khẩu <?= $isEdit ? '(để trống nếu không đổi)' : '*' ?><input type="password" name="password" minlength="6" <?= $isEdit ? '' : 'required' ?>></label>
      <label>Số điện thoại <?= $isEdit ? '' : '*' ?><input name="phone" <?= $isEdit ? '' : 'required' ?> value="<?= e($edit['phone'] ?? '') ?>"></label>
      <label>Email <?= $isEdit ? '' : '*' ?><input type="email" name="email" <?= $isEdit ? '' : 'required' ?> value="<?= e($edit['email'] ?? '') ?>"></label>
      <label>Câu hỏi bảo mật *<input name="question" required value="<?= e($edit['security_question'] ?? '') ?>" placeholder="Ví dụ: Bạn sinh ra ở thành phố nào?"></label>
      <label>Câu trả lời bảo mật <?= $isEdit ? '(để trống nếu không đổi)' : '*' ?><input name="answer" autocomplete="off" <?= $isEdit ? '' : 'required' ?>></label>
      <p class="muted">Khôi phục tài khoản cần câu trả lời bảo mật và mã PIN 6 số.</p>
      <label>Mã PIN 6 số <?= $isEdit ? '(để trống nếu không đổi)' : '*' ?><input name="pin" inputmode="numeric" maxlength="6" pattern="\d{6}" <?= $isEdit ? '' : 'required' ?>></label>
      <div class="row"><button class="btn primary">Lưu</button><?php if ($isEdit): ?><a class="btn" href="<?= url('users/index') ?>">Hủy</a><?php endif; ?></div>
    </form>
  </div>
  <div class="card">
    <h3>Danh sách tài khoản</h3>
    <div class="scroll"><table class="table"><thead><tr><th>Họ tên</th><th>Đăng nhập</th><th>Quyền</th><th>Hoạt động</th><th></th></tr></thead><tbody>
    <?php foreach ($users as $x): ?>
      <tr>
        <td><div class="account-name"><span class="account-initial" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($x['name'], 0, 1))) ?></span><span><?= e($x['name']) ?></span></div></td>
        <td><?= e($x['username']) ?></td>
        <td><?= $x['role'] === 'admin' ? 'Admin' : 'Nhân viên' ?></td>
        <td><form method="post" action="<?= url('users/toggle') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><input type="checkbox" class="js-submit-on-change" <?= $x['active'] ? 'checked' : '' ?> <?= $x['id'] == Auth::id() ? 'disabled' : '' ?>></form></td>
        <td class="actions"><a href="<?= url('users/index', ['id' => $x['id']]) ?>">Sửa</a>
          <?php if ($x['role'] !== 'admin'): ?><form method="post" action="<?= url('users/delete') ?>" data-confirm="Xóa tài khoản này?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="link danger">Xóa</button></form><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  </div>
</div>

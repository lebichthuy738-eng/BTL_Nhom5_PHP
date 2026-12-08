// Tiện ích chung: xác nhận trước khi xóa, ẩn thông báo, chặn Enter của máy quét làm submit form.
document.addEventListener('submit', function (e) {
  var m = e.target.getAttribute('data-confirm');
  if (m && !confirm(m)) e.preventDefault();
});
document.addEventListener('keydown', function (e) {
  if (e.key === 'Enter' && e.target.id === 'barcode') e.preventDefault();
});
setTimeout(function () {
  var a = document.querySelector('.content > .alert');
  if (a) a.style.display = 'none';
}, 6000);

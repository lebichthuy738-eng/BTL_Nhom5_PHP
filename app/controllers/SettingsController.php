<?php
/** MODULE E - Cài đặt cửa hàng, VietQR và ngưỡng cảnh báo (Admin). */
class SettingsController extends Controller
{
    public const BANKS = [
        '970436' => 'Vietcombank', '970415' => 'VietinBank', '970418' => 'BIDV', '970405' => 'Agribank',
        '970407' => 'Techcombank', '970422' => 'MB Bank', '970416' => 'ACB', '970432' => 'VPBank',
        '970423' => 'TPBank', '970403' => 'Sacombank', '970441' => 'VIB', '970437' => 'HDBank',
    ];

    public function __construct() {
        parent::__construct();
        Auth::requireAdmin();
    }

    public function index(): void
    {
        $this->render('settings/index', ['s' => Setting::all(), 'banks' => self::BANKS]);
    }

    public function save(): void
    {
        $this->requirePost();
        $low = post('low_stock_threshold');
        $days = post('expiry_warning_days');
        if (!is_numeric($low) || $low < 0 || !is_numeric($days) || $days < 0) {
            flash('Ngưỡng cảnh báo tồn kho và hạn sử dụng không được nhỏ hơn 0', 'error');
            redirect('settings/index');
        }
        $bin = post('bank_bin');
        $acc = post('bank_account');
        if ($acc !== '' && (!isset(self::BANKS[$bin]) || !preg_match('/^\d{6,19}$/', $acc))) {
            flash('Không thể xác thực tài khoản ngân hàng: kiểm tra lại ngân hàng và số tài khoản (6-19 chữ số)', 'error');
            redirect('settings/index');
        }
        foreach (['store_name', 'store_address', 'store_phone', 'bank_bin', 'bank_account', 'bank_account_name', 'low_stock_threshold', 'expiry_warning_days'] as $k) {
            Setting::set($k, $k === 'bank_account_name' ? mb_strtoupper(post($k)) : post($k));
        }
        flash('Cập nhật cấu hình thành công');
        redirect('settings/index');
    }
}

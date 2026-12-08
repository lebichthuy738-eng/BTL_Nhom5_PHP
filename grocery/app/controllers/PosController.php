<?php
/** MODULE D - Màn hình bán hàng POS. */
class PosController extends Controller
{
    public function index(): void
    {
        $bankReady = Setting::get('bank_account') !== '' && Setting::get('bank_bin') !== '';
        $this->render('pos/index', [
            'products' => Product::sellable(),
            'bank' => [
                'ready' => $bankReady,
                'bin' => Setting::get('bank_bin'), 'account' => Setting::get('bank_account'), 'name' => Setting::get('bank_account_name'),
            ],
        ]);
    }

    /** AJAX: nhận giỏ hàng (JSON), tạo hóa đơn, trả về id để in. */
    public function checkout(): void
    {
        $this->requirePost();
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        // CSRF cho request JSON gửi qua header
        try {
            $id = Sale::checkout($in['cart'] ?? [], (string) ($in['method'] ?? 'cash'), (float) ($in['paid'] ?? 0), (float) ($in['discount'] ?? 0));
            $this->json(['ok' => true, 'sale_id' => $id, 'invoice_url' => url('sales/invoice', ['id' => $id])]);
        } catch (DomainException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }
}

<?php
/** MODULE D - Màn hình bán hàng POS. */
class PosController extends Controller
{
    public function index(): void
    {
        $this->render('pos/index', [
            'products' => Sale::posProducts(),
            'bank' => [
                'ready' => Sale::hasVietQrConfig(),
                'bin' => trim(Setting::get('bank_bin')), 'account' => trim(Setting::get('bank_account')), 'name' => Setting::get('bank_account_name'),
            ],
        ]);
    }

    /** AJAX: nhận giỏ hàng (JSON), tạo hóa đơn, trả về id để in. */
    public function checkout(): void
    {
        $this->requirePost();
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        if (!is_array($in['cart'] ?? null) || !is_string($in['method'] ?? 'cash')
            || !is_numeric($in['paid'] ?? 0) || (isset($in['total']) && !is_numeric($in['total']))) {
            $this->json(['ok' => false, 'message' => 'Dữ liệu thanh toán không hợp lệ. Vui lòng tải lại POS.'], 422);
        }
        // Khi mất phản hồi, gửi lại cùng yêu cầu trong phiên sẽ nhận hóa đơn cũ.
        $key = hash('sha256', Auth::id() . ':' . json_encode($in));
        $recent = $_SESSION['pos_receipts'] ?? [];
        try {
            $id = $recent[$key] ?? Sale::checkout(
                $in['cart'], $in['method'] ?? 'cash', (float) ($in['paid'] ?? 0),
                0, isset($in['total']) ? (float) $in['total'] : null
            );
            if (!empty($in['requestId'])) {
                $recent[$key] = $id;
                $_SESSION['pos_receipts'] = array_slice($recent, -20, null, true);
            }
            $this->json(['ok' => true, 'sale_id' => $id, 'code' => Sale::find($id)['sale_code'],
                'invoice_url' => url('sales/invoice', ['id' => $id])]);
        } catch (DomainException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }
}

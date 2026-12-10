<?php
/** Shared export column definitions for management lists and reports. */
final class ListExport
{
    public static function category(iterable $records, string $suffix = ''): void
    {
        Xlsx::export('danh-muc-' . ($suffix ?: date('Ymd')), 'Danh mục', $records, [
            'Tên danh mục' => 'name',
            'Mô tả' => 'description',
            'Số sản phẩm' => 'product_count',
        ], ['product_count'], []);
    }

    public static function supplier(iterable $records, string $suffix = ''): void
    {
        Xlsx::export('nha-cung-cap-' . ($suffix ?: date('Ymd')), 'Nhà cung cấp', $records, [
            'Tên nhà cung cấp' => 'name',
            'Người liên hệ' => 'contact_person',
            'Điện thoại' => 'phone',
            'Email' => 'email',
            'Địa chỉ' => 'address',
            'Ghi chú' => 'notes',
            'Trạng thái' => 'status_name',
        ], [], []);
    }

    public static function product(iterable $records, string $suffix = ''): void
    {
        Xlsx::export('san-pham-' . ($suffix ?: date('Ymd')), 'Sản phẩm', $records, [
            'Mã vạch' => 'barcode',
            'Sản phẩm' => 'name',
            'Danh mục' => 'category_name',
            'Nhà cung cấp' => 'supplier_name',
            'Đơn vị' => 'unit',
            'Giá vốn (đ)' => 'cost_price',
            'Giá bán (đ)' => 'sell_price',
            'Tồn kho' => 'stock',
            'Hạn sử dụng' => 'expiry_date',
            'Trạng thái' => 'status_name',
        ], ['cost_price', 'sell_price', 'stock'], ['expiry_date']);
    }

    public static function purchase(iterable $records, string $suffix = ''): void
    {
        Xlsx::export('phieu-nhap-' . ($suffix ?: date('Ymd')), 'Phiếu nhập', $records, [
            'Mã phiếu' => 'order_code',
            'Ngày nhập' => 'created_at',
            'Nhà cung cấp' => 'supplier_name',
            'Người lập' => 'user_name',
            'Tổng tiền (đ)' => 'total',
            'Trạng thái' => 'status_name',
        ], ['total'], ['created_at']);
    }

    public static function sale(iterable $records, string $suffix = ''): void
    {
        Xlsx::export('hoa-don-' . ($suffix ?: date('Ymd')), 'Hóa đơn', $records, [
            'Mã hóa đơn' => 'sale_code',
            'Thời gian' => 'created_at',
            'Thu ngân' => 'user_name',
            'Thanh toán' => 'method_name',
            'Tổng tiền (đ)' => 'total',
        ], ['total'], ['created_at']);
    }

    public static function inventory(iterable $records, string $suffix = ''): void
    {
        Xlsx::export('ton-kho-' . ($suffix ?: date('Ymd')), 'Tồn kho', $records, [
            'Mã vạch' => 'barcode',
            'Sản phẩm' => 'name',
            'Đơn vị' => 'unit',
            'Tồn kho' => 'stock',
            'Tồn tối thiểu' => 'min_stock',
            'HSD gần nhất' => 'expiry_date',
            'Giá vốn (đ)' => 'cost_price',
            'Giá bán (đ)' => 'sell_price',
            'Giá trị tồn theo vốn (đ)' => 'cost_value',
        ], ['stock', 'min_stock', 'cost_price', 'sell_price', 'cost_value'], ['expiry_date']);
    }

    public static function movement(iterable $records, string $suffix = ''): void
    {
        Xlsx::export('bien-dong-kho-' . ($suffix ?: date('Ymd')), 'Biến động kho', $records, [
            'Thời gian' => 'created_at',
            'Sản phẩm' => 'product_name',
            'Loại' => 'type_name',
            'Thay đổi' => 'quantity',
            'Tồn trước' => 'before_stock',
            'Tồn sau' => 'after_stock',
            'Người thực hiện' => 'user_name',
            'Ghi chú' => 'note',
        ], ['quantity', 'before_stock', 'after_stock'], ['created_at']);
    }

    public static function batch(iterable $records, string $suffix = ''): void
    {
        Xlsx::export('lo-hang-' . ($suffix ?: date('Ymd')), 'Lô hàng', $records, [
            'Mã phiếu' => 'order_code',
            'Ngày nhập' => 'created_at',
            'Số lượng nhập' => 'quantity',
            'Còn lại' => 'remaining_qty',
            'Hạn sử dụng' => 'expiry_date',
        ], ['quantity', 'remaining_qty'], ['expiry_date']);
    }

    public static function top(iterable $records, string $suffix = ''): void
    {
        Xlsx::export('top-san-pham-' . ($suffix ?: date('Ymd')), 'Top sản phẩm', $records, [
            'Sản phẩm' => 'name',
            'Đơn vị' => 'unit',
            'Số lượng' => 'qty',
            'Doanh thu (đ)' => 'revenue',
            'Lợi nhuận (đ)' => 'profit',
        ], ['qty', 'revenue', 'profit'], []);
    }

    public static function day(iterable $records, string $suffix = ''): void
    {
        Xlsx::export('doanh-thu-theo-ngay-' . ($suffix ?: date('Ymd')), 'Doanh thu theo ngày', $records, [
            'Ngày' => 'd',
            'Số đơn' => 'orders',
            'Doanh thu (đ)' => 'revenue',
            'Lợi nhuận (đ)' => 'profit',
        ], ['orders', 'revenue', 'profit'], ['d']);
    }
}

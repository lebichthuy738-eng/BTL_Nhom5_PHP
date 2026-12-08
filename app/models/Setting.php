<?php
/** MODULE E - Cấu hình cửa hàng / VietQR / ngưỡng cảnh báo (bảng settings dạng key-value). */
class Setting
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Database::all('SELECT setting_key, setting_value FROM settings') as $r) {
                self::$cache[$r['setting_key']] = (string) $r['setting_value'];
            }
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        $a = self::all();
        return isset($a[$key]) && $a[$key] !== '' ? $a[$key] : $default;
    }

    public static function set(string $key, string $value): void
    {
        Database::exec('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', [$key, $value]);
        self::$cache = null;
    }
}

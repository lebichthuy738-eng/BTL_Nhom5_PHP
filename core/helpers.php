<?php
/** Hàm tiện ích dùng chung cho toàn hệ thống. */

function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

function csp_nonce(): string { return (string) ($GLOBALS['csp_nonce'] ?? ''); }

function money($v): string { return number_format((float) $v, 0, ',', '.') . ' đ'; }

function qty($v): string
{
    $s = rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    return $s === '' ? '0' : $s;
}

function base_url(): string
{
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return $dir;
}

function url(string $route = 'dashboard/index', array $q = []): string
{
    $q = array_merge(['r' => $route], $q);
    return base_url() . '/index.php?' . http_build_query($q);
}

function asset(string $path): string
{
    $file = ROOT . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? (hash_file('sha256', $file) ?: '1') : '1';
    return base_url() . '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

function redirect(string $route, array $q = []): void
{
    header('Location: ' . url($route, $q));
    exit;
}

function flash(?string $msg = null, string $type = 'success')
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_rotate(): void
{
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    $raw = hex2bin(csrf_token());
    $mask = random_bytes(32);
    $masked = bin2hex($mask . ($mask ^ $raw));
    return '<input type="hidden" name="_csrf" value="' . e($masked) . '">';
}

function csrf_check(): void
{
    $t = (string) ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    $sessionHex = csrf_token();
    $valid = false;
    if (strlen($t) === 64 && ctype_xdigit($t)) {
        $valid = hash_equals($sessionHex, strtolower($t));
    } elseif (strlen($t) === 128 && ctype_xdigit($t)) {
        $bin = hex2bin($t);
        if ($bin !== false) {
            $unmasked = bin2hex(substr($bin, 0, 32) ^ substr($bin, 32, 32));
            $valid = hash_equals($sessionHex, $unmasked);
        }
    }
    if (!$valid) {
        http_response_code(403);
        exit('Phiên làm việc không hợp lệ (CSRF). Vui lòng tải lại trang.');
    }
}

function post(string $k, $d = '') { return isset($_POST[$k]) ? trim((string) $_POST[$k]) : $d; }
function get(string $k, $d = '') { return isset($_GET[$k]) ? trim((string) $_GET[$k]) : $d; }

/** Sinh mã dạng HD000001 / PN000001 */
function next_code(string $prefix, string $table, string $col): string
{
    $max = Database::value("SELECT MAX(CAST(SUBSTRING($col, " . (strlen($prefix) + 1) . ") AS UNSIGNED)) FROM $table");
    return $prefix . str_pad((string) ((int) $max + 1), 6, '0', STR_PAD_LEFT);
}

function date_vn(?string $d, bool $time = false): string
{
    if (!$d) return '';
    $t = strtotime($d);
    return date($time ? 'd/m/Y H:i' : 'd/m/Y', $t);
}

/* Dự phòng khi máy chủ chưa bật extension mbstring (XAMPP mặc định đã bật). */
if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $s, ?string $enc = null): string { return strtolower($s); }
}
if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper(string $s, ?string $enc = null): string { return strtoupper($s); }
}
if (!function_exists('mb_substr')) {
    function mb_substr(string $s, int $start, ?int $len = null, ?string $enc = null): string
    {
        $chars = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return implode('', array_slice($chars, $start, $len));
    }
}

<?php
/** Front controller: index.php?r=controller/action */
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
$cfg = require ROOT . '/config/config.php';
date_default_timezone_set($cfg['timezone']);
ini_set('display_errors', $cfg['debug'] ? '1' : '0');

$cspNonce = base64_encode(random_bytes(18));
$GLOBALS['csp_nonce'] = $cspNonce;
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; script-src 'self' 'nonce-{$cspNonce}'; script-src-attr 'none'; style-src 'self' 'nonce-{$cspNonce}' https://fonts.googleapis.com; style-src-attr 'none'; img-src 'self' data: https://img.vietqr.io; font-src 'self' data: https://fonts.gstatic.com; connect-src 'self'");

$secureCookie = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params(['httponly' => true, 'secure' => $secureCookie, 'samesite' => 'Lax']);
session_start();

require ROOT . '/core/helpers.php';
spl_autoload_register(function (string $c) {
    foreach (['core', 'app/models', 'app/controllers'] as $dir) {
        $f = ROOT . "/$dir/$c.php";
        if (is_file($f)) { require $f; return; }
    }
});

$route = $_GET['r'] ?? (Auth::check() ? 'dashboard/index' : 'auth/login');
[$ctl, $act] = array_pad(explode('/', $route, 2), 2, 'index');
$ctl = preg_replace('/[^a-z]/', '', strtolower($ctl));
$act = preg_replace('/[^a-zA-Z_]/', '', $act ?: 'index');
$class = ucfirst($ctl) . 'Controller';

try {
    if (!class_exists($class) || !method_exists($class, $act) || $act === '__construct') {
        http_response_code(404);
        Controller::renderStatic('layout/404', [], Auth::check());
        exit;
    }
    (new $class())->$act();
} catch (Throwable $e) {
    http_response_code(500);
    if ($cfg['debug']) {
        echo '<pre class="debug-error">' . e($e->getMessage()) . "\n" . e($e->getTraceAsString()) . '</pre>';
    } else {
        echo 'Có lỗi xảy ra. Vui lòng thử lại sau.';
    }
}

<?php
/** Controller cơ sở: render view trong layout, trả JSON, kiểm tra quyền. */
abstract class Controller
{
    protected bool $public = false;   // true: không cần đăng nhập (trang login, khôi phục MK)

    public function __construct()
    {
        if (!$this->public) Auth::requireLogin();
    }

    protected function render(string $view, array $data = [], bool $layout = true): void
    {
        self::renderStatic($view, $data, $layout);
    }

    public static function renderStatic(string $view, array $data = [], bool $layout = true): void
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require ROOT . '/app/views/' . $view . '.php';
        $content = ob_get_clean();
        if ($layout) {
            require ROOT . '/app/views/layout/main.php';
        } else {
            echo $content;
        }
    }

    protected function json($data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function requirePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Phương thức không hợp lệ.');
        }
        csrf_check();
    }
}

<?php
// Cấu hình kết nối CSDL (XAMPP mặc định: root, không mật khẩu)
return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'grocery_store',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'timezone' => 'Asia/Ho_Chi_Minh',
    'debug'    => getenv('APP_DEBUG') === '1',
];

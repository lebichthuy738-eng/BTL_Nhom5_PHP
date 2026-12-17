<?php
declare(strict_types=1);
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'self'; base-uri 'none'; form-action 'none'");
header('Location: public/index.php', true, 302);
exit;

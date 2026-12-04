<?php
declare(strict_types=1);
return [
    'name' => $_ENV['APP_NAME'] ?? 'Kwarcab',
    'url' => $_ENV['APP_URL'] ?? 'http://localhost/kwarcab',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'timezone' => 'Asia/Jakarta',
    'upload_max_mb' => 5,
    'allowed_image_mimes' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'],
    'blocked_ext' => ['php','phtml','php3','php4','php5','php7','php8','phar','phps','exe','com','bat','cmd','sh','cgi','pl','py','js','mjs','html','htm','shtml','svg','asp','aspx','jsp','htaccess'],
];

<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$length = 6;
$code = '';
$maxIndex = strlen($alphabet) - 1;

for ($i = 0; $i < $length; $i++) {
    $code .= $alphabet[random_int(0, $maxIndex)];
}

$_SESSION['captcha_code'] = $code;
$_SESSION['captcha_created'] = time();

echo json_encode(['code' => $code]);

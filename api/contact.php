<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

header('Content-Type: application/json; charset=UTF-8');

function jsonResponse(int $status, bool $success, string $message): void
{
    http_response_code($status);
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonResponse(405, false, 'Method not allowed.');
}

$name = trim((string) ($_POST['Name'] ?? ''));
$mobile = trim((string) ($_POST['MobileNumber'] ?? ''));
$email = trim((string) ($_POST['Email'] ?? ''));
$captcha = trim((string) ($_POST['Captcha'] ?? ''));

if ($name === '' || $mobile === '' || $email === '' || $captcha === '') {
    jsonResponse(400, false, 'Please fill in all required fields and the CAPTCHA.');
}

// Strip header-injection characters before validating
$nameClean = str_replace(["\r", "\n"], ' ', $name);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(400, false, 'Please enter a valid email address.');
}

if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $mobile)) {
    jsonResponse(400, false, 'Please enter a valid phone number.');
}

$sessionCode = (string) ($_SESSION['captcha_code'] ?? '');
$captchaCreated = (int) ($_SESSION['captcha_created'] ?? 0);
unset($_SESSION['captcha_code'], $_SESSION['captcha_created']);

if ($sessionCode === '' || (time() - $captchaCreated) > 900) {
    jsonResponse(400, false, 'CAPTCHA expired. Please refresh and try again.');
}

if (!hash_equals(strtoupper($sessionCode), strtoupper($captcha))) {
    jsonResponse(400, false, 'Invalid CAPTCHA code. Please try again.');
}

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoloadPath)) {
    jsonResponse(500, false, 'Server mail dependencies are not installed.');
}
require_once $autoloadPath;

$configPath = __DIR__ . '/config.php';
$config = is_file($configPath) ? require $configPath : [
    'smtp_host'       => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
    'smtp_port'       => (int) (getenv('SMTP_PORT') ?: 587),
    'smtp_encryption' => getenv('SMTP_ENCRYPTION') ?: 'tls',
    'smtp_user'       => getenv('SMTP_USER') ?: '',
    'smtp_pass'       => getenv('SMTP_PASS') ?: '',
    'mail_from'       => getenv('MAIL_FROM') ?: '',
    'mail_from_name'  => getenv('MAIL_FROM_NAME') ?: 'Kafty Technologies Website',
    'mail_to'         => getenv('MAIL_TO') ?: '',
];

if (empty($config['smtp_user']) || empty($config['smtp_pass']) || empty($config['mail_to'])) {
    jsonResponse(500, false, 'Mail server is not configured.');
}

$safeName = htmlspecialchars($nameClean, ENT_QUOTES, 'UTF-8');
$safeMobile = htmlspecialchars($mobile, ENT_QUOTES, 'UTF-8');
$safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = (string) $config['smtp_host'];
    $mail->SMTPAuth = true;
    $mail->Username = (string) $config['smtp_user'];
    $mail->Password = (string) $config['smtp_pass'];
    $mail->SMTPSecure = ($config['smtp_encryption'] ?? 'tls') === 'ssl'
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int) $config['smtp_port'];
    $mail->CharSet = 'UTF-8';

    $mail->setFrom((string) ($config['mail_from'] ?: $config['smtp_user']), (string) $config['mail_from_name']);
    $mail->addAddress((string) $config['mail_to']);
    $mail->addReplyTo($email, $nameClean);

    $mail->isHTML(true);
    $mail->Subject = 'New Contact Inquiry from ' . $nameClean;
    $mail->Body = <<<HTML
        <div style="font-family: Arial, sans-serif; line-height: 1.6; color: #1e293b;">
            <h2 style="color: #e67e22; margin-bottom: 12px;">New Contact Form Submission</h2>
            <p><strong>Name:</strong> {$safeName}</p>
            <p><strong>Phone:</strong> {$safeMobile}</p>
            <p><strong>Email:</strong> {$safeEmail}</p>
        </div>
    HTML;
    $mail->AltBody = "New Contact Form Submission\n\nName: {$nameClean}\nPhone: {$mobile}\nEmail: {$email}\n";

    $mail->send();
    jsonResponse(200, true, 'Thanks for contacting us! Your message has been sent.');
} catch (Exception $e) {
    error_log('Contact mailer error: ' . $mail->ErrorInfo);
    jsonResponse(500, false, 'Unable to send email right now. Please try again later.');
}

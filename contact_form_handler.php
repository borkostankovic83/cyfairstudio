<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . DIRECTORY_SEPARATOR . 'error.log');

$configuredPath = getenv('CYFAIRSTUDIO_CONFIG');
$configPaths = array_filter([
    is_string($configuredPath) && $configuredPath !== '' ? $configuredPath : null,
    dirname(__DIR__) . DIRECTORY_SEPARATOR . 'cyfairstudio_config.php',
    __DIR__ . DIRECTORY_SEPARATOR . 'cyfairstudio_config.php',
]);
$configPath = null;
foreach ($configPaths as $candidate) {
    if (is_file($candidate)) {
        $configPath = $candidate;
        break;
    }
}
$autoloadPath = __DIR__ . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

header('Content-Type: text/plain; charset=utf-8');

if ($configPath === null) {
    error_log(
        'Missing cyfairstudio_config.php. Copy cyfairstudio_config.example.php to the parent directory.'
    );
    http_response_code(500);
    echo 'The contact form is not configured yet. Please contact the site owner directly.';
    exit;
}
if (!is_file($autoloadPath)) {
    error_log('Missing Composer autoload.php. Run "composer install" in the website directory.');
    http_response_code(500);
    echo 'The contact form is temporarily unavailable. Please try again later.';
    exit;
}

require_once $configPath;
require_once $autoloadPath;
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'pricing_store.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'recaptcha.php';

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo 'Method not allowed.';
    exit;
}

$name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
$email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
$message = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';
$submittedPlan = is_string($_POST['plan'] ?? null) ? trim($_POST['plan']) : '';
$allowedPlans = array_column(loadPricing()['plans'], 'name');
$plan = in_array($submittedPlan, $allowedPlans, true) ? $submittedPlan : '';

if ($name === '' || $email === '' || $message === '') {
    http_response_code(400);
    echo 'Please fill in all fields.';
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo 'Please enter a valid email address.';
    exit;
}

$recaptchaToken = is_string($_POST['recaptcha_token'] ?? null)
    ? trim($_POST['recaptcha_token'])
    : '';
$recaptchaResult = recaptchaVerifyToken(
    $recaptchaToken,
    is_string($_SERVER['REMOTE_ADDR'] ?? null) ? $_SERVER['REMOTE_ADDR'] : ''
);
if (empty($recaptchaResult['success'])) {
    http_response_code(403);
    echo $recaptchaResult['message'] ?? 'The security check failed. Please try again.';
    exit;
}

$storedMessage = ($plan !== '' ? "Package interest: {$plan}\n\n" : '') . $message;

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS contacts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $stmt = $pdo->prepare(
        'INSERT INTO contacts (name, email, message, created_at)
         VALUES (:name, :email, :message, NOW())'
    );
    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':message' => $storedMessage,
    ]);
} catch (PDOException $e) {
    error_log('Contact form database error: ' . $e->getMessage());
    http_response_code(500);
    echo 'Unable to save your message. Please try again later.';
    exit;
}

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASS;
    $mail->Port = (int) SMTP_PORT;
    $mail->SMTPSecure = $mail->Port === 465
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->CharSet = PHPMailer::CHARSET_UTF8;

    $fromAddress = defined('SMTP_FROM') && SMTP_FROM !== '' ? SMTP_FROM : SMTP_USER;
    $mail->setFrom($fromAddress, SMTP_FROM_NAME);

    $recipients = defined('RECIPIENTS') ? RECIPIENTS : [SMTP_USER];
    $recipients = is_array($recipients) ? $recipients : [$recipients];
    foreach ($recipients as $recipient) {
        $recipient = trim((string) $recipient);
        if ($recipient !== '') {
            $mail->addAddress($recipient);
        }
    }

    $mail->addReplyTo($email, $name);
    $mail->isHTML(true);
    $mail->Subject = 'New inquiry from the CyFair Studio website - ' . $name;

    $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeEmail = htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeMessage = nl2br(htmlspecialchars($storedMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    $replyUrl = 'mailto:' . rawurlencode($email);
    $receivedAt = date('F j, Y \a\t g:i A');

    $mail->Body = <<<HTML
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New CyFair Studio inquiry</title>
</head>
<body style="margin:0;padding:0;background:#F8FAFC;font-family:Arial,Helvetica,sans-serif;color:#1F2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;background:#F8FAFC;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;border-collapse:separate;border-spacing:0;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 12px 35px rgba(38,59,54,.12);">
                    <tr>
                        <td style="padding:34px 40px;background:#0A1F44;">
                            <p style="margin:0 0 8px;color:#06B6D4;font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;">New website inquiry</p>
                            <h1 style="margin:0;color:#ffffff;font-size:30px;line-height:1.2;font-weight:700;">CyFair Studio</h1>
                            <p style="margin:10px 0 0;color:#dce3df;font-size:15px;line-height:1.5;">A new message arrived through your website.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:36px 40px;">
                            <p style="margin:0 0 24px;color:#61706b;font-size:13px;">Received {$receivedAt}</p>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">
                                <tr>
                                    <td style="width:50%;padding:0 10px 20px 0;vertical-align:top;">
                                        <p style="margin:0 0 6px;color:#8b9692;font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;">From</p>
                                        <p style="margin:0;color:#1F2937;font-size:16px;font-weight:700;">{$safeName}</p>
                                    </td>
                                    <td style="width:50%;padding:0 0 20px 10px;vertical-align:top;">
                                        <p style="margin:0 0 6px;color:#8b9692;font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;">Email</p>
                                        <p style="margin:0;color:#1F2937;font-size:16px;word-break:break-word;">{$safeEmail}</p>
                                    </td>
                                </tr>
                            </table>
                            <div style="margin:4px 0 28px;padding:24px;background:#F8FAFC;border-left:4px solid #3B82F6;border-radius:8px;">
                                <p style="margin:0 0 10px;color:#8b9692;font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;">Message</p>
                                <p style="margin:0;color:#3f4c48;font-size:15px;line-height:1.7;">{$safeMessage}</p>
                            </div>
                            <a href="{$replyUrl}" style="display:inline-block;padding:14px 24px;background:#3B82F6;border-radius:7px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;">Reply to {$safeName}</a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 40px;background:#f8f7f3;border-top:1px solid #e8e6df;">
                            <p style="margin:0 0 7px;color:#1F2937;font-size:15px;font-weight:700;">CyFair<span style="color:#8B5CF6;font-weight:400;">Studio</span></p>
                            <p style="margin:0;color:#7d8985;font-size:12px;line-height:1.5;">Sent from the CyFair Studio website contact form.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

    $mail->AltBody =
        "New inquiry from the CyFair Studio website\n\n"
        . "Name: {$name}\n"
        . "Email: {$email}\n"
        . "Received: {$receivedAt}\n\n"
        . "Message:\n{$storedMessage}";

    $mail->send();
    echo 'Thank you for contacting us! Your message has been sent.';
} catch (PHPMailerException $e) {
    error_log('Contact form SMTP error: ' . $mail->ErrorInfo);
    http_response_code(502);
    echo 'Your message was saved, but the email could not be sent. Please try again later.';
}
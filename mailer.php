<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

/**
 * Cipta instance PHPMailer yang telah dikonfigurasi daripada config.php
 *
 * @param string|null $fromName Nama penghantar pilihan (guna default config jika null)
 * @return PHPMailer
 */
function createMailer(?string $fromName = null): PHPMailer {
    $config = require __DIR__ . '/config.php';
    $smtp = $config['smtp'];

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = $smtp['host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtp['username'];
    $mail->Password   = $smtp['password'];
    $mail->SMTPSecure = ($smtp['encryption'] === 'smtps')
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = (int) $smtp['port'];

    $mail->setFrom($smtp['from_email'], $fromName ?? $smtp['from_name']);

    return $mail;
}

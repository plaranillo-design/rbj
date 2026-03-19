<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

require_once __DIR__ . '/PHPMailer-6.9.1/src/Exception.php';
require_once __DIR__ . '/PHPMailer-6.9.1/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer-6.9.1/src/SMTP.php';

/**
 * Send email through SMTP using PHPMailer.
 *
 * @return array{ok:bool,message:string}
 */
function rbj_send_smtp_email(
    string $to_email,
    string $to_name,
    string $subject,
    string $html_body,
    string $alt_body = ''
): array {
    global $rbj_mail;

    if (!is_array($rbj_mail) || empty($rbj_mail['enabled'])) {
        return ['ok' => false, 'message' => 'SMTP is disabled.'];
    }

    $host = trim((string)($rbj_mail['host'] ?? ''));
    $port = (int)($rbj_mail['port'] ?? 0);
    $username = trim((string)($rbj_mail['username'] ?? ''));
    $password = (string)($rbj_mail['password'] ?? '');
    $from_email = trim((string)($rbj_mail['from_email'] ?? ''));
    $from_name = trim((string)($rbj_mail['from_name'] ?? 'RBJ Accessories'));
    $reply_to = trim((string)($rbj_mail['reply_to'] ?? ''));
    $encryption = strtolower(trim((string)($rbj_mail['encryption'] ?? 'tls')));
    $debug = !empty($rbj_mail['debug']);

    if ($host === '' || $port <= 0 || $username === '' || $password === '' || $from_email === '') {
        return ['ok' => false, 'message' => 'SMTP configuration is incomplete.'];
    }

    $send_attempt = function (string $attempt_host, int $attempt_port, string $attempt_encryption) use (
        $to_email,
        $to_name,
        $subject,
        $html_body,
        $alt_body,
        $host,
        $port,
        $username,
        $password,
        $from_email,
        $from_name,
        $reply_to,
        $debug
    ): array {
        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $mail->isSMTP();
        $mail->Host = $attempt_host;
        $mail->Port = $attempt_port;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->Timeout = 20;
        $mail->SMTPKeepAlive = false;
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false
            ]
        ];
        $mail->SMTPAutoTLS = true;
        $mail->SMTPDebug = $debug ? 2 : 0;
        $mail->Debugoutput = 'error_log';
        $mail->Hostname = gethostname() ?: 'localhost';

        if ($attempt_encryption === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($attempt_encryption === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = false;
        }

        $mail->setFrom($from_email, $from_name !== '' ? $from_name : 'RBJ Accessories');
        if ($reply_to !== '') {
            $mail->addReplyTo($reply_to);
        }
        $mail->addAddress($to_email, $to_name);
        $mail->Subject = $subject;
        $mail->isHTML(true);
        $mail->Body = $html_body;
        $mail->AltBody = $alt_body !== '' ? $alt_body : strip_tags($html_body);

        $mail->send();
        return ['ok' => true, 'message' => 'Email sent.'];
    };

    try {
        return $send_attempt($host, $port, $encryption);
    } catch (PHPMailerException $e) {
        $first_error = $e->getMessage();

        // Fallback 1: force IPv4 host resolution (helps on some Apache/IPv6 setups).
        $ipv4_host = gethostbyname($host);
        if ($ipv4_host !== '' && $ipv4_host !== $host) {
            try {
                return $send_attempt($ipv4_host, $port, $encryption);
            } catch (Throwable $ignored) {
            }
        }

        // Fallback 2: Gmail SSL port in case STARTTLS:587 is blocked for Apache process.
        if (strtolower($host) === 'smtp.gmail.com' && !($port === 465 && $encryption === 'ssl')) {
            try {
                return $send_attempt('smtp.gmail.com', 465, 'ssl');
            } catch (Throwable $ignored) {
            }
        }

        return ['ok' => false, 'message' => $first_error];
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

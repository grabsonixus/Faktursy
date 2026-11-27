<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\SettingsRepository;
use RuntimeException;

final class MailService
{
    public function __construct(
        private readonly SettingsRepository $settings,
    ) {
    }

    public function send(string $toEmail, string $toName, string $subject, string $htmlBody, string $textBody): void
    {
        $cfg = $this->settings->getMailConfig();

        if ($cfg['host'] === '' || $cfg['from_address'] === '') {
            throw new RuntimeException('Konfiguracja SMTP jest niepełna (brak hosta lub adresu nadawcy).');
        }

        if (class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            $this->sendViaPhpMailer($cfg, $toEmail, $toName, $subject, $htmlBody, $textBody);
            return;
        }

        $this->sendViaNativeSmtp($cfg, $toEmail, $toName, $subject, $htmlBody, $textBody);
    }

    /**
     * @param array{host: string, port: int, username: string, password: string, encryption: string, from_address: string, from_name: string} $cfg
     */
    private function sendViaPhpMailer(
        array $cfg,
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody,
    ): void {
        $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mailer->CharSet = 'UTF-8';
        $mailer->isSMTP();
        $mailer->Host = $cfg['host'];
        $mailer->Port = $cfg['port'];
        $mailer->Timeout = 15;

        if ($cfg['username'] !== '') {
            $mailer->SMTPAuth = true;
            $mailer->Username = $cfg['username'];
            $mailer->Password = $cfg['password'];
        }

        if ($cfg['encryption'] === 'tls') {
            $mailer->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($cfg['encryption'] === 'ssl') {
            $mailer->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mailer->SMTPSecure = '';
            $mailer->SMTPAutoTLS = false;
        }

        $mailer->setFrom($cfg['from_address'], $cfg['from_name']);
        $mailer->addAddress($toEmail, $toName);
        $mailer->isHTML(true);
        $mailer->Subject = $subject;
        $mailer->Body = $htmlBody;
        $mailer->AltBody = $textBody;
        $mailer->send();
    }

    /**
     * Lekki wbudowany klient SMTP (działa także bez zainstalowanego Composera/PHPMailera).
     *
     * @param array{host: string, port: int, username: string, password: string, encryption: string, from_address: string, from_name: string} $cfg
     */
    private function sendViaNativeSmtp(
        array $cfg,
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody,
    ): void {
        $transport = $cfg['encryption'] === 'ssl' ? 'ssl://' : 'tcp://';
        $remote = $transport . $cfg['host'] . ':' . $cfg['port'];

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client($remote, $errno, $errstr, 15);
        if (!is_resource($socket)) {
            throw new RuntimeException(sprintf('Nie można połączyć z serwerem SMTP (%s): %s', $remote, $errstr));
        }

        stream_set_timeout($socket, 15);

        try {
            $this->expectSmtp($socket, [220]);
            $ehloHost = gethostname() ?: 'localhost';
            $this->sendSmtpCommand($socket, 'EHLO ' . $ehloHost, [250]);

            if ($cfg['encryption'] === 'tls') {
                $this->sendSmtpCommand($socket, 'STARTTLS', [220]);
                $cryptoOk = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($cryptoOk !== true) {
                    throw new RuntimeException('Nie udało się nawiązać szyfrowania STARTTLS.');
                }
                $this->sendSmtpCommand($socket, 'EHLO ' . $ehloHost, [250]);
            }

            if ($cfg['username'] !== '') {
                $this->sendSmtpCommand($socket, 'AUTH LOGIN', [334]);
                $this->sendSmtpCommand($socket, base64_encode($cfg['username']), [334]);
                $this->sendSmtpCommand($socket, base64_encode($cfg['password']), [235]);
            }

            $this->sendSmtpCommand($socket, 'MAIL FROM:<' . $cfg['from_address'] . '>', [250]);
            $this->sendSmtpCommand($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
            $this->sendSmtpCommand($socket, 'DATA', [354]);

            $boundary = 'b_' . bin2hex(random_bytes(12));
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFrom = '=?UTF-8?B?' . base64_encode($cfg['from_name']) . '?= <' . $cfg['from_address'] . '>';
            $encodedTo = $toName !== '' ? '=?UTF-8?B?' . base64_encode($toName) . '?= <' . $toEmail . '>' : '<' . $toEmail . '>';

            $headers = [
                'Date: ' . date('r'),
                'From: ' . $encodedFrom,
                'To: ' . $encodedTo,
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            ];

            $body = implode("\r\n", [
                '--' . $boundary,
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                chunk_split(base64_encode($textBody)),
                '--' . $boundary,
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                chunk_split(base64_encode($htmlBody)),
                '--' . $boundary . '--',
            ]);

            $message = implode("\r\n", $headers) . "\r\n\r\n" . $body;
            $dotStuffed = str_replace("\r\n.", "\r\n..", $message);

            fwrite($socket, $dotStuffed . "\r\n.\r\n");
            $this->expectSmtp($socket, [250]);
            $this->sendSmtpCommand($socket, 'QUIT', [221]);
        } finally {
            fclose($socket);
        }
    }

    /**
     * @param resource $socket
     * @param list<int> $expectedCodes
     */
    private function sendSmtpCommand($socket, string $command, array $expectedCodes): void
    {
        fwrite($socket, $command . "\r\n");
        $this->expectSmtp($socket, $expectedCodes);
    }

    /**
     * @param resource $socket
     * @param list<int> $expectedCodes
     */
    private function expectSmtp($socket, array $expectedCodes): void
    {
        $response = '';
        while (($line = fgets($socket, 1024)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }

        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException('Błąd serwera SMTP: ' . trim($response));
        }
    }
}

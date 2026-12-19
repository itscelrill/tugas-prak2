<?php
/**
 * SMTP Mailer Sederhana & Mandiri untuk Gmail & Mail Server
 * Mendukung STARTTLS (port 587) dan SSL (port 465)
 */

require_once __DIR__ . DIRECTORY_SEPARATOR . 'otp_config.php';

function sendSmtpEmail($to, $subject, $htmlBody) {
    // 1. Cek jika SMTP dikonfigurasi dengan user dan password
    $smtpUser = defined('SMTP_USER') ? trim(SMTP_USER) : '';
    $smtpPass = defined('SMTP_PASS') ? trim(str_replace(' ', '', SMTP_PASS)) : '';
    $fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Mandiri Taspen';

    if (!empty($smtpUser) && !empty($smtpPass)) {
        try {
            $host = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
            $port = defined('SMTP_PORT') ? (int)SMTP_PORT : 587;
            $secure = defined('SMTP_SECURE') ? strtolower(SMTP_SECURE) : 'tls';

            $targetHost = ($secure === 'ssl' || $port === 465) ? 'ssl://' . $host : $host;
            $socket = @fsockopen($targetHost, $port, $errno, $errstr, 15);

            if (!$socket) {
                throw new Exception("Tidak dapat terhubung ke server SMTP ($host:$port): $errstr ($errno)");
            }

            stream_set_timeout($socket, 15);

            $read = function() use ($socket) {
                $response = '';
                while ($line = fgets($socket, 512)) {
                    $response .= $line;
                    if (substr($line, 3, 1) === ' ') break;
                }
                return $response;
            };

            $send = function($cmd) use ($socket) {
                fputs($socket, $cmd . "\r\n");
            };

            $greet = $read();
            if (substr($greet, 0, 3) !== '220') {
                fclose($socket);
                throw new Exception("Respon awal SMTP tidak valid: " . trim($greet));
            }

            $send("EHLO localhost");
            $ehloRes = $read();

            if ($secure === 'tls' || $port === 587) {
                $send("STARTTLS");
                $tlsRes = $read();
                if (substr($tlsRes, 0, 3) !== '220') {
                    fclose($socket);
                    throw new Exception("STARTTLS ditolak: " . trim($tlsRes));
                }

                $cryptoMethod = STREAM_CRYPTO_METHOD_TLS_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                    $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                }
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                    $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
                }

                $cryptoOk = stream_socket_enable_crypto($socket, true, $cryptoMethod);
                if (!$cryptoOk) {
                    fclose($socket);
                    throw new Exception("Gagal mengaktifkan enkripsi TLS");
                }

                $send("EHLO localhost");
                $read();
            }

            $send("AUTH LOGIN");
            $authRes = $read();
            if (substr($authRes, 0, 3) !== '334') {
                fclose($socket);
                throw new Exception("AUTH LOGIN ditolak: " . trim($authRes));
            }

            $send(base64_encode($smtpUser));
            $userRes = $read();
            if (substr($userRes, 0, 3) !== '334') {
                fclose($socket);
                throw new Exception("Username SMTP ditolak: " . trim($userRes));
            }

            $send(base64_encode($smtpPass));
            $passRes = $read();
            if (substr($passRes, 0, 3) !== '235') {
                fclose($socket);
                throw new Exception("Autentikasi SMTP gagal (periksa sandi aplikasi Google Anda): " . trim($passRes));
            }

            $send("MAIL FROM:<" . $smtpUser . ">");
            $mailFromRes = $read();
            if (substr($mailFromRes, 0, 3) !== '250') {
                fclose($socket);
                throw new Exception("MAIL FROM ditolak: " . trim($mailFromRes));
            }

            $send("RCPT TO:<" . $to . ">");
            $rcptRes = $read();
            if (substr($rcptRes, 0, 3) !== '250') {
                fclose($socket);
                throw new Exception("RCPT TO ditolak: " . trim($rcptRes));
            }

            $send("DATA");
            $dataRes = $read();
            if (substr($dataRes, 0, 3) !== '354') {
                fclose($socket);
                throw new Exception("Perintah DATA ditolak: " . trim($dataRes));
            }

            $boundary = md5(uniqid(microtime(true), true));
            $headers = [];
            $headers[] = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <" . $smtpUser . ">";
            $headers[] = "To: <" . $to . ">";
            $headers[] = "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=";
            $headers[] = "MIME-Version: 1.0";
            $headers[] = "Content-Type: text/html; charset=UTF-8";
            $headers[] = "Content-Transfer-Encoding: base64";
            $headers[] = "X-Mailer: MandiriTaspen-Absensi/2.0";

            $messageData = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
            $send($messageData);
            $finalRes = $read();

            $send("QUIT");
            fclose($socket);

            if (substr($finalRes, 0, 3) === '250') {
                return ['success' => true, 'provider' => 'gmail_smtp', 'message' => 'Email OTP berhasil dikirim ke ' . $to];
            } else {
                throw new Exception("Server menolak pengiriman: " . trim($finalRes));
            }
        } catch (Throwable $e) {
            error_log("SMTP Error: " . $e->getMessage());
            return [
                'success' => false,
                'provider' => 'gmail_smtp',
                'message' => 'Gagal mengirim email via Google Gmail: ' . $e->getMessage()
            ];
        }
    }

    return [
        'success' => false,
        'provider' => 'none',
        'message' => 'Server belum terhubung ke Google Gmail resmi. Kredensial akun pengirim (SMTP_USER dan Sandi Aplikasi Google SMTP_PASS) belum diisi di otp_config.php.'
    ];
}

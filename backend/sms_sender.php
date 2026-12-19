<?php
/**
 * Modul Pengirim Pesan OTP ke Ponsel Karyawan
 * Mendukung WhatsApp Gateway Fonnte, SMS GSM Zenziva, dan Twilio SMS
 * Absensi Karyawan Mandiri Taspen KCP Cibinong
 */

require_once __DIR__ . DIRECTORY_SEPARATOR . 'otp_config.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'wa_sender.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'http_client.php';

/**
 * Format nomor lokal untuk provider lokal Indonesia (08xxxxxxxxx)
 */
function formatLocalPhone08($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (substr($phone, 0, 2) === '62') {
        $phone = '0' . substr($phone, 2);
    } elseif (substr($phone, 0, 1) !== '0') {
        $phone = '0' . $phone;
    }
    return $phone;
}

/**
 * Kirim Pesan OTP ke nomor ponsel pengguna (WhatsApp Fonnte / SMS)
 */
function sendSmsOtp($phone, $otpCode) {
    if (!defined('SMS_ENABLED') || !SMS_ENABLED) {
        return ['success' => false, 'provider' => 'disabled', 'message' => 'Layanan pengiriman ke nomor ponsel dinonaktifkan di konfigurasi.'];
    }

    $provider = defined('SMS_PROVIDER') ? strtolower(SMS_PROVIDER) : 'fonnte';
    $apiKey = defined('SMS_API_KEY') ? trim(SMS_API_KEY) : '';
    $apiSecret = defined('SMS_API_SECRET') ? trim(SMS_API_SECRET) : '';
    $phone62 = formatIndonesianPhone($phone);
    $phone08 = formatLocalPhone08($phone);

    // 1. Prioritas Utama: Provider Fonnte (WhatsApp ke nomor ponsel / Script WA)
    if ($provider === 'fonnte' || empty($provider)) {
        if (function_exists('sendWhatsAppOtp')) {
            $waRes = sendWhatsAppOtp($phone, $otpCode);
            if ($waRes['success']) {
                return [
                    'success' => true,
                    'provider' => $waRes['provider'] ?? 'fonnte',
                    'script_otp' => $waRes['script_otp'] ?? null,
                    'message' => $waRes['message'] ?? ('Kode OTP berhasil dikirimkan ke nomor ponsel ' . $phone62 . ' via WhatsApp.')
                ];
            }
            return $waRes;
        }
    }

    $smsMessage = "BANK MANDIRI TASPEN: Yth. Karyawan, Kode Verifikasi Resmi (OTP) Anda: {$otpCode}. Berlaku 10 menit. Mohon tidak membagikan kode ini demi keamanan akun Anda.";

    // 2. Provider Zenziva (Layanan SMS Gateway GSM Indonesia)
    if ($provider === 'zenziva' && !empty($apiKey) && !empty($apiSecret)) {
        try {
            $url = 'https://console.zenziva.net/reguler/api/sendsms/';
            $params = [
                'userkey' => $apiKey,
                'passkey' => $apiSecret,
                'to' => $phone08,
                'message' => $smsMessage
            ];

            $response = safeHttpPostRequest($url, $params, [], false);
            if ($response) {
                $resData = json_decode($response, true);
                if (isset($resData['status']) && (string)$resData['status'] === '1') {
                    return [
                        'success' => true,
                        'provider' => 'zenziva',
                        'message' => 'SMS OTP berhasil dikirimkan ke nomor ' . $phone08
                    ];
                }
                return [
                    'success' => false,
                    'provider' => 'zenziva',
                    'message' => 'Zenziva: ' . ($resData['text'] ?? 'Gagal mengirim SMS')
                ];
            }
        } catch (Throwable $e) {
            error_log("Zenziva SMS Error: " . $e->getMessage());
        }
    }

    // 3. Provider Twilio SMS
    if ($provider === 'twilio' && !empty($apiKey) && !empty($apiSecret)) {
        try {
            $fromNumber = defined('SMS_SENDER_ID') && !empty(SMS_SENDER_ID) ? SMS_SENDER_ID : '';
            $url = "https://api.twilio.com/2010-04-01/Accounts/{$apiKey}/Messages.json";

            $headers = [
                'Authorization: Basic ' . base64_encode("{$apiKey}:{$apiSecret}")
            ];
            $postParams = [
                'From' => $fromNumber,
                'To' => '+' . $phone62,
                'Body' => $smsMessage
            ];

            $response = safeHttpPostRequest($url, $postParams, $headers, false);
            if ($response) {
                $resData = json_decode($response, true);
                if (!empty($resData['sid'])) {
                    return [
                        'success' => true,
                        'provider' => 'twilio',
                        'message' => 'SMS OTP berhasil dikirimkan via Twilio ke +' . $phone62
                    ];
                }
            }
        } catch (Throwable $e) {
            error_log("Twilio SMS Error: " . $e->getMessage());
        }
    }

    // 4. Fallback ke Fonnte jika provider lain gagal atau belum diisi
    if (function_exists('sendWhatsAppOtp')) {
        $waRes = sendWhatsAppOtp($phone, $otpCode);
        if ($waRes['success']) {
            return [
                'success' => true,
                'provider' => $waRes['provider'],
                'message' => 'Kode OTP berhasil dikirim ke nomor HP ' . $phone62 . ' via WhatsApp (Fonnte).'
            ];
        }
    }

    return [
        'success' => false,
        'provider' => 'none',
        'message' => 'Gateway pesan ponsel belum aktif. Masukkan Token Fonnte di konfigurasi (.env).'
    ];
}

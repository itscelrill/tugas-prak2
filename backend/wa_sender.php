<?php
/**
 * Pengirim Pesan OTP WhatsApp & Nomor Handphone
 * Terintegrasi dengan WhatsApp Gateway Fonnte (https://fonnte.com)
 */

require_once __DIR__ . DIRECTORY_SEPARATOR . 'otp_config.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'http_client.php';

if (!function_exists('formatIndonesianPhone')) {
    function formatIndonesianPhone($phone) {
        // Normalisasi format nomor telepon ke 628xxxx
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }
        return $phone;
    }
}

/**
 * Cek status koneksi perangkat WhatsApp di akun Fonnte
 */
function checkFonnteDeviceStatus($overrideToken = '') {
    $token = !empty(trim((string)$overrideToken))
        ? trim((string)$overrideToken)
        : (defined('FONNTE_TOKEN') && !empty(FONNTE_TOKEN)
            ? trim(FONNTE_TOKEN)
            : (defined('WA_API_TOKEN') ? trim(WA_API_TOKEN) : ''));
    if (empty($token)) {
        return ['checked' => false, 'status' => false, 'connected' => false, 'device_status' => '', 'device' => '', 'reason' => 'Token Fonnte kosong.'];
    }
    $response = safeHttpPostRequest('https://api.fonnte.com/device', [], [
        'Authorization: ' . $token
    ], false);
    $resData = is_string($response) ? json_decode($response, true) : null;
    if (!is_array($resData)) {
        return ['checked' => false, 'status' => false, 'connected' => false, 'device_status' => '', 'device' => '', 'reason' => 'Respon status perangkat Fonnte tidak valid.'];
    }
    $devStatus = (string)($resData['device_status'] ?? '');
    return [
        'checked' => true,
        'status' => !empty($resData['status']),
        'connected' => (strtolower($devStatus) === 'connect'),
        'device_status' => $devStatus,
        'device' => (string)($resData['device'] ?? ''),
        'name' => (string)($resData['name'] ?? ''),
        'quota' => $resData['quota'] ?? null,
        'expired' => (string)($resData['expired'] ?? ''),
        'reason' => (string)($resData['reason'] ?? '')
    ];
}

/**
 * Kirim kode OTP WhatsApp via Script WA / Webhook opsional (WA_SCRIPT_URL)
 */
function sendWaScriptOtp($phone, $otpCode, $message = '', $overrideUrl = '') {
    $waScriptUrl = !empty(trim((string)$overrideUrl))
        ? trim((string)$overrideUrl)
        : (defined('WA_SCRIPT_URL') ? trim(WA_SCRIPT_URL) : '');
    if (empty($waScriptUrl)) {
        return [
            'success' => false,
            'provider' => 'none',
            'message' => 'URL Script WhatsApp (WA_SCRIPT_URL) belum dikonfigurasi.'
        ];
    }

    $targetPhone = formatIndonesianPhone($phone);
    if (strlen($targetPhone) < 10) {
        return [
            'success' => false,
            'provider' => 'wa_script',
            'message' => 'Nomor WhatsApp tujuan tidak valid (' . htmlspecialchars($phone) . ').'
        ];
    }

    $payload = json_encode([
        'action' => 'kirim',
        'target' => $targetPhone,
        'phone' => $targetPhone,
        'nomor' => $targetPhone,
        'otp' => (string)$otpCode,
        'code' => (string)$otpCode,
        'message' => (string)$message
    ]);

    $response = safeHttpPostRequest($waScriptUrl, $payload, [
        'Content-Type: application/json',
        'Accept: application/json'
    ], true);

    if (empty($response)) {
        return [
            'success' => false,
            'provider' => 'wa_script',
            'message' => 'Script WA tidak mengembalikan respon.'
        ];
    }

    $resData = json_decode($response, true);
    if (is_array($resData)) {
        $isOk = function_exists('isScriptSuccessResponse')
            ? isScriptSuccessResponse($resData, false)
            : (!empty($resData['success']) && empty($resData['error']));
        if ($isOk) {
            return [
                'success' => true,
                'provider' => 'wa_script',
                'message' => $resData['message'] ?? ('Pesan OTP WhatsApp berhasil dikirim ke ' . $targetPhone . ' via Script WA.'),
                'script_otp' => !empty($resData['otp']) ? trim((string)$resData['otp']) : null
            ];
        }
        return [
            'success' => false,
            'provider' => 'wa_script',
            'message' => $resData['message'] ?? $resData['error'] ?? $resData['reason'] ?? 'Script WA gagal mengirim pesan.'
        ];
    }

    return [
        'success' => false,
        'provider' => 'wa_script',
        'message' => 'Respon Script WA tidak valid.'
    ];
}

/**
 * Verifikasi OTP WhatsApp via Script WA (WA_SCRIPT_URL) jika script menghasilkan OTP mandiri
 */
function verifyWaScriptOtp($phone, $otpCode, $overrideUrl = '') {
    $waScriptUrl = !empty(trim((string)$overrideUrl))
        ? trim((string)$overrideUrl)
        : (defined('WA_SCRIPT_URL') ? trim(WA_SCRIPT_URL) : '');
    if (empty($waScriptUrl)) {
        return ['success' => false, 'message' => 'Script WA belum dikonfigurasi.'];
    }
    $targetPhone = formatIndonesianPhone($phone);
    $code = trim((string)$otpCode);
    if (strlen($targetPhone) < 10 || $code === '') {
        return ['success' => false, 'message' => 'Nomor WhatsApp dan kode OTP wajib diisi.'];
    }

    $response = safeHttpPostRequest($waScriptUrl, json_encode([
        'action' => 'verifikasi',
        'target' => $targetPhone,
        'phone' => $targetPhone,
        'nomor' => $targetPhone,
        'otp' => $code,
        'code' => $code
    ]), [
        'Content-Type: application/json',
        'Accept: application/json'
    ], true);

    $resData = is_string($response) ? json_decode($response, true) : null;
    if (is_array($resData)) {
        $isOk = function_exists('isScriptSuccessResponse')
            ? isScriptSuccessResponse($resData, true)
            : (!empty($resData['success']) && empty($resData['error']));
        return [
            'success' => $isOk,
            'message' => $resData['message'] ?? ($isOk ? 'Verifikasi OTP WA berhasil.' : 'Kode OTP WA tidak valid.')
        ];
    }
    return ['success' => false, 'message' => 'Respon Script WA tidak valid.'];
}

/**
 * Kirim kode OTP ke WhatsApp pengguna via Fonnte Gateway (atau Script WA opsional)
 * 
 * @param string $phone Nomor handphone tujuan (08xxx atau 628xxx)
 * @param string $otpCode Kode OTP 6 digit
 * @param string $appName Nama instansi
 * @return array Hasil ['success' => bool, 'provider' => 'fonnte'|'wa_script'|'none', 'message' => string]
 */
function sendWhatsAppOtp($phone, $otpCode, $appName = 'Mandiri Taspen KCP Cibinong') {
    $token = defined('FONNTE_TOKEN') && !empty(FONNTE_TOKEN) 
        ? trim(FONNTE_TOKEN) 
        : (defined('WA_API_TOKEN') ? trim(WA_API_TOKEN) : '');
    $waScriptUrl = defined('WA_SCRIPT_URL') ? trim(WA_SCRIPT_URL) : '';

    $message = "*PT BANK MANDIRI TASPEN*\n"
             . "*Kantor Cabang Pembantu Cibinong*\n\n"
             . "Yth. Bapak/Ibu Karyawan,\n\n"
             . "Berikut adalah Kode Verifikasi Resmi (OTP) Anda:\n\n"
             . "🔐 *{$otpCode}*\n\n"
             . "Kode verifikasi ini berlaku selama 10 menit untuk keperluan autentikasi sistem absensi.\n\n"
             . "⚠️ *Peringatan Keamanan:*\n"
             . "Demi menjaga kerahasiaan dan keamanan akun Anda, mohon tidak membagikan kode ini kepada pihak mana pun, termasuk pihak yang mengatasnamakan PT Bank Mandiri Taspen.\n\n"
             . "Terima kasih atas kerja sama dan dedikasi Anda.";

    if (empty($token)) {
        if (!empty($waScriptUrl)) {
            return sendWaScriptOtp($phone, $otpCode, $message, $waScriptUrl);
        }
        return [
            'success' => false,
            'provider' => 'none',
            'not_configured' => true,
            'message' => 'Layanan pengiriman OTP WhatsApp sedang dalam penyesuaian sistem. Silakan gunakan pengiriman OTP melalui Email terdaftar.'
        ];
    }

    $targetPhone = formatIndonesianPhone($phone);
    if (strlen($targetPhone) < 10) {
        return [
            'success' => false,
            'provider' => 'fonnte',
            'message' => 'Nomor WhatsApp tujuan tidak valid (' . htmlspecialchars($phone) . ').'
        ];
    }

    $response = safeHttpPostRequest('https://api.fonnte.com/send', [
        'target' => $targetPhone,
        'message' => $message,
        'countryCode' => '62',
    ], [
        "Authorization: " . $token
    ], false);

    if (empty($response)) {
        if (!empty($waScriptUrl)) {
            $fallback = sendWaScriptOtp($phone, $otpCode, $message, $waScriptUrl);
            if (!empty($fallback['success'])) return $fallback;
        }
        return [
            'success' => false,
            'provider' => 'fonnte',
            'message' => 'Server Fonnte mengembalikan respon kosong atau koneksi terputus.'
        ];
    }

    $resData = json_decode($response, true);
    if (is_array($resData)) {
        if (isset($resData['status']) && ($resData['status'] === true || $resData['status'] === 'true' || $resData['status'] === 1)) {
            $detail = (string)($resData['detail'] ?? '');
            if (stripos($detail, 'queue') !== false) {
                $dev = checkFonnteDeviceStatus($token);
                if (!empty($dev['checked']) && empty($dev['connected'])) {
                    if (!empty($waScriptUrl)) {
                        $fallback = sendWaScriptOtp($phone, $otpCode, $message, $waScriptUrl);
                        if (!empty($fallback['success'])) return $fallback;
                    }
                    return [
                        'success' => false,
                        'provider' => 'fonnte',
                        'device_disconnected' => true,
                        'device_status' => $dev['device_status'],
                        'message' => 'Perangkat WhatsApp Fonnte (' . ($dev['device'] ?: 'terdaftar') . ') sedang terputus (' . ($dev['device_status'] ?: 'disconnect') . '). Silakan scan ulang QR WhatsApp di https://md.fonnte.com agar OTP terkirim.'
                    ];
                }
            }
            return [
                'success' => true,
                'provider' => 'fonnte',
                'message' => 'Pesan OTP WhatsApp berhasil dikirim ke nomor ' . $targetPhone
            ];
        }

        if (!empty($waScriptUrl)) {
            $fallback = sendWaScriptOtp($phone, $otpCode, $message, $waScriptUrl);
            if (!empty($fallback['success'])) return $fallback;
        }
        $reason = $resData['reason'] ?? $resData['message'] ?? 'Fonnte menolak pengiriman.';
        return [
            'success' => false,
            'provider' => 'fonnte',
            'device_disconnected' => (stripos((string)$reason, 'disconnect') !== false),
            'message' => 'Fonnte: ' . $reason
        ];
    }

    return [
        'success' => false,
        'provider' => 'fonnte',
        'message' => 'Respon Fonnte tidak valid: ' . substr($response, 0, 150)
    ];
}

/**
 * Tes koneksi dan pengiriman pesan WhatsApp via Fonnte
 */
function testFonnteConnection($testPhone, $overrideToken = '', $overrideWaScriptUrl = '') {
    $token = !empty(trim((string)$overrideToken))
        ? trim((string)$overrideToken)
        : (defined('FONNTE_TOKEN') && !empty(FONNTE_TOKEN)
            ? trim(FONNTE_TOKEN)
            : (defined('WA_API_TOKEN') ? trim(WA_API_TOKEN) : ''));
    $waScriptUrl = !empty(trim((string)$overrideWaScriptUrl))
        ? trim((string)$overrideWaScriptUrl)
        : (defined('WA_SCRIPT_URL') ? trim(WA_SCRIPT_URL) : '');

    if (empty($token) && empty($waScriptUrl)) {
        return [
            'success' => false,
            'message' => 'Token WhatsApp Fonnte / Script WA belum diisi.'
        ];
    }

    $targetPhone = formatIndonesianPhone($testPhone);
    $sampleOtp = sprintf('%06d', mt_rand(100000, 999999));
    $message = "*PT BANK MANDIRI TASPEN*\n"
             . "*Kantor Cabang Pembantu Cibinong*\n\n"
             . "Yth. Bapak/Ibu Karyawan,\n\n"
             . "Berikut adalah Kode Verifikasi Resmi (OTP) Anda:\n\n"
             . "🔐 *{$sampleOtp}*\n\n"
             . "Kode verifikasi ini berlaku selama 10 menit untuk keperluan autentikasi sistem absensi.\n\n"
             . "⚠️ *Peringatan Keamanan:*\n"
             . "Demi menjaga kerahasiaan dan keamanan akun Anda, mohon tidak membagikan kode ini kepada pihak mana pun, termasuk pihak yang mengatasnamakan PT Bank Mandiri Taspen.\n\n"
             . "Terima kasih atas kerja sama dan dedikasi Anda.";

    if (empty($token) && !empty($waScriptUrl)) {
        return sendWaScriptOtp($targetPhone, $sampleOtp, $message, $waScriptUrl);
    }

    $dev = checkFonnteDeviceStatus($token);
    if (!empty($dev['checked']) && empty($dev['connected'])) {
        if (!empty($waScriptUrl)) {
            $fb = sendWaScriptOtp($targetPhone, $sampleOtp, $message, $waScriptUrl);
            if (!empty($fb['success'])) return $fb;
        }
        return [
            'success' => false,
            'provider' => 'fonnte',
            'device_disconnected' => true,
            'device_status' => $dev['device_status'],
            'device' => $dev['device'],
            'message' => 'Perangkat WhatsApp Fonnte (' . ($dev['device'] ?: 'terdaftar') . ') saat ini berstatus "' . ($dev['device_status'] ?: 'disconnect') . '". Silakan scan ulang QR WhatsApp di https://md.fonnte.com agar OTP terkirim.'
        ];
    }

    $response = safeHttpPostRequest('https://api.fonnte.com/send', [
        'target' => $targetPhone,
        'message' => $message,
        'countryCode' => '62',
    ], [
        "Authorization: " . $token
    ], false);

    $resData = json_decode($response, true);
    if (is_array($resData) && !empty($resData['status'])) {
        return ['success' => true, 'message' => 'Pesan tes WhatsApp berhasil terkirim ke ' . $targetPhone . ' via Fonnte.'];
    }

    $reason = $resData['reason'] ?? $resData['message'] ?? 'Periksa token atau koneksi device WhatsApp di md.fonnte.com.';
    return ['success' => false, 'message' => 'Fonnte: ' . $reason];
}

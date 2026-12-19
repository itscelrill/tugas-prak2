<?php
/**
 * Modul Pengirim Email OTP via Google Apps Script Web App
 * Keuntungan:
 * 1. Tidak memerlukan SMTP App Password atau konfigurasi port 587/465.
 * 2. Mengirimkan email resmi langsung dari akun Gmail Anda via Google Cloud infrastructure.
 * 3. 100% Gratis (Kuota standar Google: 100 email/hari untuk akun pribadi, 1500/hari untuk Google Workspace).
 */

require_once __DIR__ . DIRECTORY_SEPARATOR . 'otp_config.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'http_client.php';

if (!function_exists('isScriptSuccessResponse')) {
    function isScriptSuccessResponse($resData, $acceptValidWord = false) {
        if (!is_array($resData)) return false;
        if (
            (array_key_exists('success', $resData) && ($resData['success'] === false || $resData['success'] === 0 || $resData['success'] === 'false'))
            || (array_key_exists('status', $resData) && ($resData['status'] === false || $resData['status'] === 'false' || $resData['status'] === 'error' || $resData['status'] === 0))
            || !empty($resData['error'])
        ) {
            return false;
        }
        if (
            !empty($resData['success'])
            || (isset($resData['status']) && ($resData['status'] === 'success' || $resData['status'] === true || $resData['status'] === 1))
        ) {
            return true;
        }
        if (!array_key_exists('success', $resData) && !array_key_exists('status', $resData) && !empty($resData['message'])) {
            $msg = (string)$resData['message'];
            if (preg_match('/tidak\s+valid|invalid|salah|gagal|kedaluwarsa|expired|belum|error/i', $msg)) {
                return false;
            }
            $rx = $acceptValidWord ? '/kirim|berhasil|\bvalid\b/i' : '/kirim|berhasil/i';
            return (bool)preg_match($rx, $msg);
        }
        return false;
    }
}

/**
 * Kirim email OTP menggunakan Google Apps Script Web App
 * 
 * @param string $to Alamat email penerima
 * @param string $otpCode Kode OTP 6 digit
 * @param string $subject Judul email (opsional)
 * @param string $appName Nama aplikasi / institusi
 * @return array Hasil pengiriman ['success' => bool, 'provider' => 'google_apps_script', 'message' => string]
 */
function sendGoogleScriptEmail($to, $otpCode, $subject = '', $appName = 'Mandiri Taspen KCP Cibinong', $overrideScriptUrl = '') {
    $scriptUrl = !empty(trim((string)$overrideScriptUrl))
        ? trim((string)$overrideScriptUrl)
        : (defined('GOOGLE_SCRIPT_URL') ? trim(GOOGLE_SCRIPT_URL) : '');
    
    if (empty($scriptUrl)) {
        return [
            'success' => false,
            'provider' => 'google_apps_script',
            'message' => 'URL Google Apps Script belum diisi di file .env (GOOGLE_SCRIPT_URL).'
        ];
    }

    $to = trim(strtolower($to));
    if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return [
            'success' => false,
            'provider' => 'google_apps_script',
            'message' => 'Format alamat email penerima tidak valid.'
        ];
    }

    $subject = !empty($subject) ? $subject : "Kode OTP Verifikasi Akun - " . $appName;

    $payload = json_encode([
        'action' => 'kirim',
        'to' => $to,
        'email' => $to,
        'otp' => (string)$otpCode,
        'code' => (string)$otpCode,
        'subject' => $subject,
        'appName' => $appName,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

    $response = safeHttpPostRequest(
        $scriptUrl,
        $payload,
        ['Content-Type: application/json', 'Accept: application/json'],
        true
    );

    if (empty($response)) {
        return [
            'success' => false,
            'provider' => 'google_apps_script',
            'message' => 'Google Apps Script tidak mengembalikan respon (koneksi terputus atau timeout).'
        ];
    }

    $resData = json_decode($response, true);
    if (is_array($resData)) {
        if (isScriptSuccessResponse($resData, false)) {
            return [
                'success' => true,
                'provider' => 'google_apps_script',
                'message' => $resData['message'] ?? ('Email OTP berhasil dikirim ke ' . $to . ' melalui Google Apps Script resmi.'),
                'script_otp' => !empty($resData['otp']) ? trim((string)$resData['otp']) : null
            ];
        }
        $errMsg = $resData['message'] ?? $resData['error'] ?? 'Pengiriman email gagal oleh Google Apps Script.';
        return [
            'success' => false,
            'provider' => 'google_apps_script',
            'message' => $errMsg
        ];
    }

    // Coba via HTTP GET jika Web App menggunakan endpoint GET
    $getUrl = $scriptUrl . (strpos($scriptUrl, '?') === false ? '?' : '&') . http_build_query([
        'action' => 'kirim',
        'to' => $to,
        'email' => $to,
        'otp' => (string)$otpCode,
        'code' => (string)$otpCode,
        'subject' => $subject,
        'appName' => $appName,
        't' => time()
    ]);
    $getResponse = safeHttpGetRequest($getUrl, ['Accept: application/json']);
    if (!empty($getResponse)) {
        $getResData = json_decode($getResponse, true);
        if (is_array($getResData) && isScriptSuccessResponse($getResData, false)) {
            return [
                'success' => true,
                'provider' => 'google_apps_script',
                'message' => $getResData['message'] ?? ('Email OTP berhasil dikirim ke ' . $to . ' melalui Google Apps Script resmi.'),
                'script_otp' => !empty($getResData['otp']) ? trim((string)$getResData['otp']) : null
            ];
        }
    }

    // Jika respon bukan JSON murni (misal halaman otorisasi Google HTML atau fungsi doPost belum ada)
    if (strpos($response, '<html') !== false || strpos($response, 'accounts.google.com') !== false) {
        if (strpos($response, 'doPost') !== false || strpos($response, 'Portal Otentikasi Pegawai') !== false || strpos($response, 'sandboxFrame') !== false || strpos($response, 'Simulasi Autentikasi OTP') !== false) {
            return [
                'success' => false,
                'provider' => 'google_apps_script',
                'message' => 'Google Apps Script memerlukan fungsi doPost(e) agar dapat menerima perintah kirim OTP otomatis. Tambahkan fungsi doPost(e) di script Anda lalu Deploy versi baru.'
            ];
        }
        return [
            'success' => false,
            'provider' => 'google_apps_script',
            'message' => 'Google Apps Script memerlukan izin akses publik. Pastikan opsi "Who has access" saat Deploy diatur ke "Anyone" (Siapa Saja).'
        ];
    }

    return [
        'success' => false,
        'provider' => 'google_apps_script',
        'message' => 'Respon Google Apps Script tidak terduga: ' . substr(strip_tags($response), 0, 150)
    ];
}

/**
 * Verifikasi OTP menggunakan Google Apps Script jika skrip memiliki validasi mandiri
 */
function verifyGoogleScriptOtp($email, $otpCode, $overrideScriptUrl = '') {
    $scriptUrl = !empty(trim((string)$overrideScriptUrl))
        ? trim((string)$overrideScriptUrl)
        : (defined('GOOGLE_SCRIPT_URL') ? trim(GOOGLE_SCRIPT_URL) : '');
    if (empty($scriptUrl)) {
        return ['success' => false, 'message' => 'Google Apps Script belum dikonfigurasi.'];
    }

    $target = trim(strtolower($email));
    $code = trim((string)$otpCode);
    $payload = json_encode([
        'action' => 'verifikasi',
        'to' => $target,
        'email' => $target,
        'otp' => $code,
        'code' => $code
    ]);

    $response = safeHttpPostRequest(
        $scriptUrl,
        $payload,
        ['Content-Type: application/json', 'Accept: application/json'],
        true
    );

    if (empty($response)) {
        return ['success' => false, 'message' => 'Tidak ada respon dari Google Apps Script.'];
    }

    $resData = json_decode($response, true);
    if (is_array($resData)) {
        $isOk = isScriptSuccessResponse($resData, true);
        return [
            'success' => $isOk,
            'message' => $resData['message'] ?? ($isOk ? 'Verifikasi OTP berhasil.' : 'Kode OTP tidak valid.')
        ];
    }

    return ['success' => false, 'message' => 'Respon Google Apps Script tidak valid.'];
}

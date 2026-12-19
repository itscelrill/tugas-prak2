<?php
/**
 * Konfigurasi Koneksi Pengiriman OTP ke Gmail & Nomor Handphone (SMS & WA)
 * Mendukung Google Apps Script & SMTP untuk Gmail, serta Fonnte untuk WhatsApp
 * Membaca variabel dari file .env secara otomatis
 * Absensi Karyawan Mandiri Taspen KCP Cibinong
 */

// 1. Parser file .env mandiri & ringan
if (!function_exists('loadEnvFile')) {
    function loadEnvFile($filePath) {
        if (!file_exists($filePath)) return;
        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || strpos($line, '#') === 0) continue;
            if (strpos($line, '=') !== false) {
                list($name, $value) = explode('=', $line, 2);
                $name = trim($name);
                $value = trim($value);
                // Hilangkan tanda petik ganda atau tunggal
                if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                    (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
                    $value = substr($value, 1, -1);
                }
                putenv("{$name}={$value}");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

// Muat berkas .env
loadEnvFile(__DIR__ . DIRECTORY_SEPARATOR . '.env');

// Helper untuk mengambil nilai konfigurasi
if (!function_exists('getEnvVal')) {
    function getEnvVal($key, $default = '') {
        $val = getenv($key);
        if ($val !== false && $val !== '') return $val;
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') return $_ENV[$key];
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') return $_SERVER[$key];
        return $default;
    }
}

// ==============================================================================
// 1. PENGIRIMAN EMAIL GOOGLE GMAIL RESMI (GOOGLE APPS SCRIPT & SMTP)
// ==============================================================================
// A. Google Apps Script Web App (Rekomendasi Utama: Tanpa sandi 2FA / port blocked)
define('GOOGLE_SCRIPT_URL', getEnvVal('GOOGLE_SCRIPT_URL', 'https://script.google.com/macros/s/AKfycbzP9g1Woix4Y4yZz-1DQvOyqZC7Eb0n-B-JTX_iPGsdrVwvqm32IZASO3YWRmrX4h1cBw/exec'));

// B. Google Gmail SMTP (Metode Alternatif)
define('SMTP_ENABLED', getEnvVal('SMTP_ENABLED', 'true') === 'true');
define('SMTP_HOST', getEnvVal('SMTP_HOST', 'smtp.gmail.com'));
define('SMTP_PORT', (int)getEnvVal('SMTP_PORT', '587'));
define('SMTP_SECURE', getEnvVal('SMTP_SECURE', 'tls'));
define('SMTP_USER', getEnvVal('SMTP_USER', ''));
define('SMTP_PASS', getEnvVal('SMTP_PASS', ''));
define('SMTP_FROM_NAME', getEnvVal('SMTP_FROM_NAME', 'Mandiri Taspen KCP Cibinong'));

// Tentukan metode Gmail default:
// Jika GOOGLE_SCRIPT_URL terisi, gunakan google_script; jika tidak, gunakan smtp
$gmailMethod = getEnvVal('GMAIL_METHOD', '');
if (empty($gmailMethod)) {
    $gmailMethod = !empty(GOOGLE_SCRIPT_URL) ? 'google_script' : 'smtp';
}
define('GMAIL_METHOD', $gmailMethod);

// ==============================================================================
// 2. PENGIRIMAN PESAN KE NOMOR HANDPHONE (WHATSAPP FONNTE & SMS)
// ==============================================================================
define('SMS_ENABLED', getEnvVal('SMS_ENABLED', 'true') === 'true');
define('SMS_PROVIDER', strtolower(getEnvVal('SMS_PROVIDER', 'fonnte')));

// A. Token WhatsApp Fonnte (Scan QR di https://fonnte.com)
$fonnteToken = getEnvVal('FONNTE_TOKEN', '');
if (empty($fonnteToken)) {
    $fonnteToken = getEnvVal('WA_API_TOKEN', '');
}
define('FONNTE_TOKEN', $fonnteToken);
define('WA_API_TOKEN', $fonnteToken);
define('WA_SCRIPT_URL', trim((string)getEnvVal('WA_SCRIPT_URL', '')));
define('WA_ENABLED', true);
define('WA_PROVIDER', 'fonnte');

// B. SMS GSM Zenziva & Twilio (Alternatif)
define('ZENZIVA_USERKEY', getEnvVal('ZENZIVA_USERKEY', ''));
define('ZENZIVA_PASSKEY', getEnvVal('ZENZIVA_PASSKEY', ''));
define('TWILIO_ACCOUNT_SID', getEnvVal('TWILIO_ACCOUNT_SID', ''));
define('TWILIO_AUTH_TOKEN', getEnvVal('TWILIO_AUTH_TOKEN', ''));
define('TWILIO_PHONE_NUMBER', getEnvVal('TWILIO_PHONE_NUMBER', ''));

$currentProvider = strtolower(SMS_PROVIDER);
if ($currentProvider === 'zenziva') {
    define('SMS_API_KEY', ZENZIVA_USERKEY);
    define('SMS_API_SECRET', ZENZIVA_PASSKEY);
    define('SMS_SENDER_ID', 'MANDIRITASPEN');
} elseif ($currentProvider === 'twilio') {
    define('SMS_API_KEY', TWILIO_ACCOUNT_SID);
    define('SMS_API_SECRET', TWILIO_AUTH_TOKEN);
    define('SMS_SENDER_ID', TWILIO_PHONE_NUMBER);
} else {
    // Provider Fonnte / WhatsApp
    define('SMS_API_KEY', FONNTE_TOKEN);
    define('SMS_API_SECRET', '');
    define('SMS_SENDER_ID', 'MANDIRITASPEN');
}

// ==============================================================================
// 3. LOGIKA KEDALUWARSA KODE OTP
// ==============================================================================
define('OTP_LOG_TO_DB', true);
define('OTP_EXPIRATION_MINUTES', (int)getEnvVal('OTP_EXPIRATION_MINUTES', '10'));

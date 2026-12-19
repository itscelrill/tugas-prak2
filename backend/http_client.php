<?php
/**
 * Universal HTTP Client Helper
 * Menangani pengiriman HTTP POST ke API pihak ketiga (Fonnte & Google Apps Script)
 * Aman dan kompatibel penuh: menggunakan cURL jika tersedia, atau native PHP Stream Context
 * jika ekstensi cURL belum aktif di Apache/Laragon (bebas error 'Call to undefined function curl_init').
 */

if (!function_exists('safeHttpPostRequest')) {
    function safeHttpPostRequest($url, $data, $headers = [], $isJson = false) {
        $payload = $isJson 
            ? (is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE))
            : (is_array($data) ? http_build_query($data) : $data);

        // 1. Opsi Utama: Menggunakan cURL jika ekstensi aktif
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, 25);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

            $response = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);

            if (!$err && !empty($response)) {
                return $response;
            }
        }

        // 2. Opsi Andal: Menggunakan Native PHP Stream Context (Tidak membutuhkan php_curl extension)
        $headerLines = [];
        foreach ($headers as $h) {
            $headerLines[] = trim($h);
        }
        if ($isJson) {
            $headerLines[] = "Content-Type: application/json";
            $headerLines[] = "Accept: application/json";
        } else {
            $headerLines[] = "Content-Type: application/x-www-form-urlencoded";
        }
        $headerLines[] = "Content-Length: " . strlen($payload);

        $streamOpts = [
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", array_unique($headerLines)) . "\r\n",
                'content' => $payload,
                'timeout' => 25,
                'follow_location' => 1,
                'max_redirects' => 5,
                'ignore_errors' => true
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false
            ]
        ];

        $context = stream_context_create($streamOpts);
        $response = @file_get_contents($url, false, $context);

        return $response;
    }
}

if (!function_exists('safeHttpGetRequest')) {
    function safeHttpGetRequest($url, $headers = []) {
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, 25);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

            $response = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);

            if (!$err && !empty($response)) {
                return $response;
            }
        }

        $headerLines = [];
        foreach ($headers as $h) {
            $headerLines[] = trim($h);
        }
        $streamOpts = [
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", array_unique($headerLines)) . "\r\n",
                'timeout' => 25,
                'follow_location' => 1,
                'max_redirects' => 5,
                'ignore_errors' => true
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false
            ]
        ];

        $context = stream_context_create($streamOpts);
        return @file_get_contents($url, false, $context);
    }
}

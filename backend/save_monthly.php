<?php
header('Content-Type: application/json; charset=utf-8');

// Folder penyimpanan file rekap bulanan di server lokal
$saveDir = __DIR__ . DIRECTORY_SEPARATOR . 'rekap_bulanan';
if (!is_dir($saveDir)) {
    if (!mkdir($saveDir, 0755, true) && !is_dir($saveDir)) {
        if (!headers_sent()) http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Gagal membuat folder rekap_bulanan di server.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'CLI';

// Metode GET: melihat daftar file rekap yang tersimpan
if ($method === 'GET') {
    $files = [];
    $scanned = scandir($saveDir);
    if ($scanned) {
        foreach ($scanned as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $saveDir . DIRECTORY_SEPARATOR . $item;
            $files[] = [
                'filename' => $item,
                'size' => filesize($path),
                'updated' => date('c', filemtime($path))
            ];
        }
    }
    echo json_encode([
        'success' => true,
        'folder' => 'rekap_bulanan',
        'files' => $files
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Metode POST: menerima konten CSV & JSON per bulan dan menyimpannya sebagai file
if ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $payload = json_decode($rawInput, true);

    if (!is_array($payload) || empty($payload['month'])) {
        if (!headers_sent()) http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Parameter month diperlukan dalam format YYYY-MM.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $month = $payload['month'];
    if (!preg_match('/^(\d{4}-\d{2}|semua_data)$/', $month)) {
        if (!headers_sent()) http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Format bulan tidak valid. Gunakan format YYYY-MM (misal: 2026-10) atau semua_data.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $csvContent = isset($payload['csv']) ? (string)$payload['csv'] : '';
    $jsonContent = isset($payload['json']) ? (string)$payload['json'] : '';

    $csvFile = $saveDir . DIRECTORY_SEPARATOR . "absensi_{$month}.csv";
    $jsonFile = $saveDir . DIRECTORY_SEPARATOR . "absensi_{$month}.json";

    $savedFiles = [];

    if ($csvContent !== '') {
        if (file_put_contents($csvFile, $csvContent) !== false) {
            $savedFiles[] = "rekap_bulanan/absensi_{$month}.csv";
        }
    }

    if ($jsonContent !== '') {
        if (file_put_contents($jsonFile, $jsonContent) !== false) {
            $savedFiles[] = "rekap_bulanan/absensi_{$month}.json";
        }
    }

    echo json_encode([
        'success' => true,
        'month' => $month,
        'message' => "Data absensi bulan {$month} berhasil disimpan ke file di folder rekap_bulanan.",
        'files' => $savedFiles
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!headers_sent()) http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan.'], JSON_UNESCAPED_UNICODE);

<?php

/**

 * REST API Sinkronisasi MySQL Database Laragon

 * Absensi Karyawan Mandiri Taspen KCP Cibinong

 */

ob_start();

header('Content-Type: application/json; charset=utf-8');

header('Access-Control-Allow-Origin: *');

header('Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE');

header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

header('Access-Control-Allow-Private-Network: true');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {

    http_response_code(200);

    exit;

}

function sendApiResponse($data, $statusCode = 200) {

    if (ob_get_length()) {

        ob_clean();

    }

    http_response_code($statusCode);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode($data, JSON_UNESCAPED_UNICODE);

    exit;

}

require_once __DIR__ . DIRECTORY_SEPARATOR . 'db.php';

require_once __DIR__ . DIRECTORY_SEPARATOR . 'otp_config.php';

require_once __DIR__ . DIRECTORY_SEPARATOR . 'google_script_mailer.php';

require_once __DIR__ . DIRECTORY_SEPARATOR . 'smtp_mailer.php';

require_once __DIR__ . DIRECTORY_SEPARATOR . 'wa_sender.php';

require_once __DIR__ . DIRECTORY_SEPARATOR . 'sms_sender.php';

require_once __DIR__ . DIRECTORY_SEPARATOR . 'backup_helpers.php';

if (($_GET['action'] ?? '') === 'download_ios_profile') {
    $isAdmin = (($_GET['target'] ?? '') === 'admin');
    $iconB64 = '';
    foreach (['icons/apple-touch-icon.png', 'icons/app-icon-192.png'] as $relIcon) {
        $iconPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relIcon);
        if (is_file($iconPath)) {
            $raw = file_get_contents($iconPath);
            if ($raw !== false) {
                $iconB64 = trim(chunk_split(base64_encode($raw), 76, "\n      "));
                break;
            }
        }
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api.php')), '/');
    $appUrl = $scheme . '://' . $host . ($dir ? $dir : '') . ($isAdmin ? '/admin.html' : '/index.html');
    $label = $isAdmin ? 'SinerGo Admin' : 'SinerGo';
    $displayName = $isAdmin ? 'SinerGo Admin — Mandiri Taspen' : 'SinerGo — Absensi Mandiri Taspen';
    $desc = $isAdmin
        ? 'Profil pemasangan aplikasi Admin SinerGo PT Bank Mandiri Taspen KCP Cibinong ke Layar Utama iPhone/iPad.'
        : 'Profil pemasangan aplikasi SinerGo PT Bank Mandiri Taspen KCP Cibinong ke Layar Utama iPhone/iPad.';
    $profileId = $isAdmin ? 'id.co.bankmandiritaspen.sinergo.admin.ios.profile' : 'id.co.bankmandiritaspen.sinergo.ios.profile';
    $profileUuid = $isAdmin ? 'A4F3B210-6D4E-4B89-9C12-8F2026000101' : 'A4F3B210-6D4E-4B89-9C12-8F2026000001';
    $clipId = $isAdmin ? 'id.co.bankmandiritaspen.sinergo.admin.ios.webclip' : 'id.co.bankmandiritaspen.sinergo.ios.webclip';
    $clipUuid = $isAdmin ? 'A4F3B210-6D4E-4B89-9C12-8F2026000102' : 'A4F3B210-6D4E-4B89-9C12-8F2026000002';
    $filename = $isAdmin ? 'SinerGo-Admin-iOS.mobileconfig' : 'SinerGo-iOS.mobileconfig';
    $esc = static function ($s) {
        return htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    };
    $iconBlock = $iconB64 !== ''
        ? "\n      <key>Icon</key>\n      <data>\n      " . $iconB64 . "\n      </data>"
        : '';

    $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
        . "<!DOCTYPE plist PUBLIC \"-//Apple//DTD PLIST 1.0//EN\" \"http://www.apple.com/DTDs/PropertyList-1.0.dtd\">\n"
        . "<plist version=\"1.0\">\n"
        . "<dict>\n"
        . "  <key>PayloadContent</key>\n"
        . "  <array>\n"
        . "    <dict>\n"
        . "      <key>FullScreen</key>\n"
        . "      <true/>" . $iconBlock . "\n"
        . "      <key>IgnoreManifestScope</key>\n"
        . "      <false/>\n"
        . "      <key>IsRemovable</key>\n"
        . "      <true/>\n"
        . "      <key>Label</key>\n"
        . "      <string>" . $esc($label) . "</string>\n"
        . "      <key>PayloadDescription</key>\n"
        . "      <string>" . $esc($desc) . "</string>\n"
        . "      <key>PayloadDisplayName</key>\n"
        . "      <string>" . $esc($displayName) . "</string>\n"
        . "      <key>PayloadIdentifier</key>\n"
        . "      <string>" . $esc($clipId) . "</string>\n"
        . "      <key>PayloadOrganization</key>\n"
        . "      <string>PT Bank Mandiri Taspen KCP Cibinong</string>\n"
        . "      <key>PayloadType</key>\n"
        . "      <string>com.apple.webClip.managed</string>\n"
        . "      <key>PayloadUUID</key>\n"
        . "      <string>" . $esc($clipUuid) . "</string>\n"
        . "      <key>PayloadVersion</key>\n"
        . "      <integer>1</integer>\n"
        . "      <key>Precomposed</key>\n"
        . "      <true/>\n"
        . "      <key>URL</key>\n"
        . "      <string>" . $esc($appUrl) . "</string>\n"
        . "    </dict>\n"
        . "  </array>\n"
        . "  <key>PayloadDescription</key>\n"
        . "  <string>" . $esc($desc) . "</string>\n"
        . "  <key>PayloadDisplayName</key>\n"
        . "  <string>" . $esc($displayName) . "</string>\n"
        . "  <key>PayloadIdentifier</key>\n"
        . "  <string>" . $esc($profileId) . "</string>\n"
        . "  <key>PayloadOrganization</key>\n"
        . "  <string>PT Bank Mandiri Taspen KCP Cibinong</string>\n"
        . "  <key>PayloadRemovalDisallowed</key>\n"
        . "  <false/>\n"
        . "  <key>PayloadScope</key>\n"
        . "  <string>User</string>\n"
        . "  <key>PayloadType</key>\n"
        . "  <string>Configuration</string>\n"
        . "  <key>PayloadUUID</key>\n"
        . "  <string>" . $esc($profileUuid) . "</string>\n"
        . "  <key>PayloadVersion</key>\n"
        . "  <integer>1</integer>\n"
        . "</dict>\n"
        . "</plist>";

    if (ob_get_length()) {
        ob_clean();
    }
    header('Content-Type: application/x-apple-aspen-config; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    echo $xml;
    exit;
}

try {

    $pdo = getDbConnection();

} catch (Throwable $e) {

    sendApiResponse([

        'success' => false,

        'message' => 'Koneksi ke database gagal: ' . $e->getMessage()

    ], 500);

}

$rawInput = file_get_contents('php://input');

$parsed = !empty($rawInput) ? json_decode($rawInput, true) : null;

$action = $_GET['action'] ?? $_POST['action'] ?? ($parsed['action'] ?? '');

define('PRESENCE_ONLINE_TTL_SEC', 90);

function ensurePresenceTables($pdo) {
    static $done = false;
    if ($done) return;
    $done = true;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `user_presence` (
            `user_id` VARCHAR(100) NOT NULL PRIMARY KEY,
            `employee_name` VARCHAR(200) NOT NULL DEFAULT '',
            `status` VARCHAR(20) NOT NULL DEFAULT 'offline',
            `last_seen_epoch` BIGINT NOT NULL DEFAULT 0,
            `last_seen_at` VARCHAR(32) DEFAULT NULL,
            `last_enter_at` VARCHAR(32) DEFAULT NULL,
            `last_exit_at` VARCHAR(32) DEFAULT NULL,
            `last_event` VARCHAR(40) DEFAULT NULL,
            `device_info` VARCHAR(160) DEFAULT NULL,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `user_activity_logs` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` VARCHAR(100) NOT NULL,
            `employee_name` VARCHAR(200) NOT NULL DEFAULT '',
            `event_type` VARCHAR(40) NOT NULL,
            `status_after` VARCHAR(20) NOT NULL,
            `event_at` VARCHAR(32) NOT NULL,
            `event_epoch` BIGINT NOT NULL DEFAULT 0,
            `note` TEXT DEFAULT NULL,
            `device_info` VARCHAR(160) DEFAULT NULL,
            INDEX `idx_ual_user_epoch` (`user_id`, `event_epoch`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function formatUserPresenceRow($row, $nowEpoch = null) {
    if (!$row || !is_array($row)) return null;
    if ($nowEpoch === null) $nowEpoch = time();
    $lastSeenEpoch = (int)($row['last_seen_epoch'] ?? 0);
    $rawStatus = strtolower((string)($row['status'] ?? 'offline'));
    $isFresh = ($rawStatus === 'online') && (($nowEpoch - $lastSeenEpoch) <= PRESENCE_ONLINE_TTL_SEC);
    $effectiveStatus = $isFresh ? 'online' : 'offline';
    $lastEvent = (!$isFresh && $rawStatus === 'online') ? 'session_timeout' : ($row['last_event'] ?? null);
    return [
        'userId' => (string)($row['user_id'] ?? ''),
        'employeeName' => (string)($row['employee_name'] ?? ''),
        'status' => $effectiveStatus,
        'isOnline' => $isFresh,
        'lastSeenEpoch' => $lastSeenEpoch,
        'lastSeenAt' => $row['last_seen_at'] ?? null,
        'lastEnterAt' => $row['last_enter_at'] ?? null,
        'lastExitAt' => $row['last_exit_at'] ?? ((!$isFresh && $rawStatus === 'online') ? ($row['last_seen_at'] ?? null) : null),
        'lastEvent' => $lastEvent,
        'deviceInfo' => (string)($row['device_info'] ?? ''),
        'updatedAt' => $row['updated_at'] ?? null,
    ];
}

function formatUserActivityLogRow($row) {
    if (!$row || !is_array($row)) return null;
    return [
        'id' => (int)($row['id'] ?? 0),
        'userId' => (string)($row['user_id'] ?? ''),
        'employeeName' => (string)($row['employee_name'] ?? ''),
        'eventType' => (string)($row['event_type'] ?? ''),
        'statusAfter' => (string)($row['status_after'] ?? 'offline'),
        'eventAt' => (string)($row['event_at'] ?? ''),
        'eventEpoch' => (int)($row['event_epoch'] ?? 0),
        'note' => (string)($row['note'] ?? ''),
        'deviceInfo' => (string)($row['device_info'] ?? ''),
    ];
}

function fetchPresenceAndLogs($pdo, $isLite = false) {
    $out = ['userPresence' => [], 'userActivityLogs' => []];
    try {
        ensurePresenceTables($pdo);
        $nowEpoch = time();
        $pRows = $pdo->query("SELECT * FROM `user_presence`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($pRows as $r) {
            $fmt = formatUserPresenceRow($r, $nowEpoch);
            if ($fmt) $out['userPresence'][] = $fmt;
        }
        if (!$isLite) {
            $lRows = $pdo->query("SELECT * FROM `user_activity_logs` ORDER BY `id` DESC LIMIT 180")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($lRows as $r) {
                $fmt = formatUserActivityLogRow($r);
                if ($fmt) $out['userActivityLogs'][] = $fmt;
            }
        }
    } catch (Throwable $e) {}
    return $out;
}

if ($action === 'user_presence' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {
    try {
        ensurePresenceTables($pdo);
        $payload = is_array($parsed) ? $parsed : $_POST;
        $uid = trim((string)($payload['user_id'] ?? $payload['userId'] ?? $_GET['user_id'] ?? ''));
        if ($uid === '') {
            sendApiResponse(['success' => false, 'message' => 'Parameter user_id wajib diisi.'], 400);
        }
        $evt = strtolower(trim((string)($payload['event'] ?? $payload['event_type'] ?? $_GET['event'] ?? 'heartbeat')));
        $isOnlineEvent = in_array($evt, ['login', 'open_app', 'heartbeat', 'online'], true);
        $nextStatus = $isOnlineEvent ? 'online' : 'offline';
        $nowEpoch = time();
        $tz = new DateTimeZone('Asia/Jakarta');
        $nowWib = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        $exStmt = $pdo->prepare("SELECT * FROM `user_presence` WHERE `user_id` = ? LIMIT 1");
        $exStmt->execute([$uid]);
        $existing = $exStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        $uStmt = $pdo->prepare("SELECT `full_name` FROM `users` WHERE `id` = ? LIMIT 1");
        $uStmt->execute([$uid]);
        $uRow = $uStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        $empName = trim((string)($payload['employee_name'] ?? $payload['employeeName'] ?? $payload['name'] ?? ($uRow['full_name'] ?? ($existing['employee_name'] ?? ''))));
        $devInfo = substr(trim((string)($payload['device_info'] ?? $payload['deviceInfo'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? ($existing['device_info'] ?? '')))), 0, 120);
        $note = trim((string)($payload['note'] ?? ''));
        $wasOnline = $existing && strtolower((string)($existing['status'] ?? '')) === 'online' && (($nowEpoch - (int)($existing['last_seen_epoch'] ?? 0)) <= PRESENCE_ONLINE_TTL_SEC);
        $enterAt = $isOnlineEvent
            ? (($evt === 'login' || $evt === 'open_app' || !$wasOnline || empty($existing['last_enter_at'])) ? $nowWib : $existing['last_enter_at'])
            : ($existing['last_enter_at'] ?? null);
        $exitAt = !$isOnlineEvent ? $nowWib : ($existing['last_exit_at'] ?? null);

        $up = $pdo->prepare("
            INSERT INTO `user_presence` (`user_id`, `employee_name`, `status`, `last_seen_epoch`, `last_seen_at`, `last_enter_at`, `last_exit_at`, `last_event`, `device_info`)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `employee_name` = IF(VALUES(`employee_name`) <> '', VALUES(`employee_name`), `employee_name`),
                `status` = VALUES(`status`),
                `last_seen_epoch` = VALUES(`last_seen_epoch`),
                `last_seen_at` = VALUES(`last_seen_at`),
                `last_enter_at` = COALESCE(VALUES(`last_enter_at`), `last_enter_at`),
                `last_exit_at` = COALESCE(VALUES(`last_exit_at`), `last_exit_at`),
                `last_event` = VALUES(`last_event`),
                `device_info` = IF(VALUES(`device_info`) <> '', VALUES(`device_info`), `device_info`)
        ");
        $up->execute([$uid, $empName, $nextStatus, $nowEpoch, $nowWib, $enterAt, $exitAt, $evt, $devInfo]);

        $shouldLog = in_array($evt, ['login', 'open_app', 'logout', 'close_app', 'idle_logout', 'offline'], true) || ($evt === 'heartbeat' && !$wasOnline);
        if ($shouldLog) {
            $logEvt = $evt === 'heartbeat' ? 'open_app' : ($evt === 'offline' ? 'close_app' : $evt);
            $recStmt = $pdo->prepare("SELECT `id`, `event_type`, `status_after`, `event_epoch` FROM `user_activity_logs` WHERE `user_id` = ? ORDER BY `id` DESC LIMIT 1");
            $recStmt->execute([$uid]);
            $recent = $recStmt->fetch(PDO::FETCH_ASSOC);
            $isDup = $recent && ($recent['status_after'] === $nextStatus) && (($nowEpoch - (int)$recent['event_epoch']) <= 6) && !($logEvt === 'login' && $recent['event_type'] !== 'login');
            if (!$isDup) {
                $insLog = $pdo->prepare("INSERT INTO `user_activity_logs` (`user_id`, `employee_name`, `event_type`, `status_after`, `event_at`, `event_epoch`, `note`, `device_info`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $insLog->execute([$uid, $empName, $logEvt, $nextStatus, $nowWib, $nowEpoch, $note !== '' ? $note : null, $devInfo !== '' ? $devInfo : null]);
            }
        }
        $exStmt->execute([$uid]);
        $fresh = $exStmt->fetch(PDO::FETCH_ASSOC);
        sendApiResponse(['success' => true, 'presence' => formatUserPresenceRow($fresh, $nowEpoch)]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

if ($action === 'get_user_activity_logs') {
    try {
        ensurePresenceTables($pdo);
        $uid = trim((string)($_GET['user_id'] ?? ($parsed['user_id'] ?? '')));
        $limit = max(1, min(200, (int)($_GET['limit'] ?? ($parsed['limit'] ?? 80))));
        $nowEpoch = time();
        if ($uid !== '') {
            $pStmt = $pdo->prepare("SELECT * FROM `user_presence` WHERE `user_id` = ? LIMIT 1");
            $pStmt->execute([$uid]);
            $pRow = $pStmt->fetch(PDO::FETCH_ASSOC) ?: null;
            $lStmt = $pdo->prepare("SELECT * FROM `user_activity_logs` WHERE `user_id` = ? ORDER BY `id` DESC LIMIT " . $limit);
            $lStmt->execute([$uid]);
            $lRows = $lStmt->fetchAll(PDO::FETCH_ASSOC);
            sendApiResponse([
                'success' => true,
                'presence' => formatUserPresenceRow($pRow, $nowEpoch),
                'logs' => array_values(array_filter(array_map('formatUserActivityLogRow', $lRows))),
            ]);
        } else {
            $data = fetchPresenceAndLogs($pdo, false);
            sendApiResponse([
                'success' => true,
                'presenceList' => $data['userPresence'],
                'logs' => $data['userActivityLogs'],
            ]);
        }
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

// 1. Cek Status Koneksi Database

if ($action === 'status' || (!$action && (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'))) {

    try {

        $userCount = (int)$pdo->query("SELECT COUNT(*) FROM `users`")->fetchColumn();

        $attCount = (int)$pdo->query("SELECT COUNT(*) FROM `attendance`")->fetchColumn();

        $leaveCount = (int)$pdo->query("SELECT COUNT(*) FROM `leave_requests`")->fetchColumn();

        $permCount = (int)$pdo->query("SELECT COUNT(*) FROM `permission_requests`")->fetchColumn();

        sendApiResponse([

            'success' => true,

            'connected' => true,

            'database' => DB_NAME,

            'host' => DB_HOST . ':' . DB_PORT,

            'counts' => [

                'users' => $userCount,

                'attendance' => $attCount,

                'leaves' => $leaveCount,

                'permissions' => $permCount,

            ],

            'server_time' => date('Y-m-d H:i:s'),

            'message' => 'Terhubung ke database MySQL Laragon (' . DB_NAME . ')'

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);

    }

}

// 2. Ambil Semua Data dari Database (Fetch All)

if ($action === 'fetch_all') {

    try {

        $isLite = isset($_GET['lite']) && ($_GET['lite'] === '1' || $_GET['lite'] === 'true');
        $omitPhotos = isset($_GET['photos']) && ($_GET['photos'] === '0' || $_GET['photos'] === 'false');
        $liteUid = trim((string)($_GET['user_id'] ?? ''));

        if (!$isLite) {
            try {

                $pdo->exec("ALTER TABLE `users` ADD COLUMN `nip` VARCHAR(50) DEFAULT NULL AFTER `full_name`");

            } catch (Throwable $e) {}

            try {

                $pdo->exec("ALTER TABLE `users` ADD COLUMN `end_of_tenure` VARCHAR(50) DEFAULT NULL AFTER `specialization`");

            } catch (Throwable $e) {}

            try {

                $pdo->exec("ALTER TABLE `permission_requests` ADD COLUMN `approved_by` VARCHAR(100) DEFAULT NULL AFTER `status`");

                $pdo->exec("ALTER TABLE `permission_requests` ADD COLUMN `approved_at` DATETIME DEFAULT NULL AFTER `approved_by`");

                $pdo->exec("ALTER TABLE `permission_requests` ADD COLUMN `approval_note` TEXT DEFAULT NULL AFTER `approved_at`");

            } catch (Throwable $e) {}

            // Pastikan akun test & data akun yang telah dihapus permanen ikut terhapus dari basis data

            $pdo->exec("DELETE FROM `users` WHERE `id` LIKE 'test%' OR `id` = '3bbacfa0-b1cf-426a-bb06-c0bdc19fb36d' OR `email` LIKE '%@example.com' OR `email` LIKE '%.test@%' OR LOWER(`email`) LIKE '%muhammadkevinsaudulloh%' OR `username` LIKE '%test%' OR LOWER(`username`) LIKE '%muhammadkevinsaudulloh%' OR `full_name` LIKE '%Test Name%' OR `full_name` LIKE '%Bambang Sudrajat%' OR LOWER(`full_name`) LIKE '%kevin saudulloh%' OR LOWER(`full_name`) LIKE '%muhammad kevin%'");

            $pdo->exec("DELETE FROM `attendance` WHERE `id` IN ('f18dc4be-1c59-4a7f-aeeb-24d450bc6001', '3a2e53d4-4d43-4175-92a1-e7158bc80ed8') OR `user_id` = '3bbacfa0-b1cf-426a-bb06-c0bdc19fb36d' OR LOWER(`employee_name`) LIKE '%kevin saudulloh%' OR LOWER(`employee_name`) LIKE '%muhammad kevin%'");

            $pdo->exec("DELETE FROM `leave_requests` WHERE `id` IN ('leave-waiting-001', 'leave-held-001', 'leave-rejected-001', '87900f2b-dc33-4e79-9f95-f61b5fbc4b58') OR `id` LIKE 'leave-%-001' OR `user_id` = '3bbacfa0-b1cf-426a-bb06-c0bdc19fb36d' OR LOWER(`employee_name`) LIKE '%kevin saudulloh%' OR LOWER(`employee_name`) LIKE '%muhammad kevin%'");

            $pdo->exec("DELETE FROM `permission_requests` WHERE `id` IN ('perm-waiting-001', 'perm-held-001', 'perm-rejected-001', 'af7b2e73-de56-4423-bb96-59b8e1681253') OR `id` LIKE 'perm-%-001' OR `user_id` = '3bbacfa0-b1cf-426a-bb06-c0bdc19fb36d' OR LOWER(`employee_name`) LIKE '%kevin saudulloh%' OR LOWER(`employee_name`) LIKE '%muhammad kevin%'");

            $pdo->exec("DELETE FROM `otp` WHERE LOWER(`nomor`) LIKE '%muhammadkevinsaudulloh%'");
        }

        // Tutup lembur otomatis apabila sudah melewati batas jam lembur yang diatur admin

        try { autoCloseExpiredOvertime($pdo); } catch (Throwable $e) {}

        $branchPolicy = fetchBranchPolicy($pdo);

        if ($isLite) {
            if ($liteUid !== '' && !$omitPhotos) {
                $uStmt = $pdo->prepare("SELECT id, username, full_name, nip, email, phone, CASE WHEN id = ? OR LENGTH(COALESCE(avatar, '')) <= 1024 THEN avatar ELSE '' END AS avatar, gender, domicile, birth_date, specialization, end_of_tenure, institution, is_phone_verified, is_email_verified, role, password_salt, password_hash FROM `users`");
                $uStmt->execute([$liteUid]);
                $users = $uStmt->fetchAll();

                $aStmt = $pdo->prepare("SELECT id, user_id, employee_name, `date`, check_in, check_out, overtime_check_in, overtime_check_out, note, CASE WHEN user_id = ? THEN check_in_photo ELSE NULL END AS check_in_photo, CASE WHEN user_id = ? THEN check_out_photo ELSE NULL END AS check_out_photo, CASE WHEN user_id = ? THEN overtime_check_in_photo ELSE NULL END AS overtime_check_in_photo, CASE WHEN user_id = ? THEN overtime_check_out_photo ELSE NULL END AS overtime_check_out_photo, check_in_location, check_out_location, overtime_check_in_location, overtime_check_out_location FROM `attendance` ORDER BY `date` DESC, `check_in` DESC");
                $aStmt->execute([$liteUid, $liteUid, $liteUid, $liteUid]);
                $attendance = $aStmt->fetchAll();
            } else {
                $users = $pdo->query("SELECT id, username, full_name, nip, email, phone, CASE WHEN LENGTH(COALESCE(avatar, '')) <= 1024 THEN avatar ELSE '' END AS avatar, gender, domicile, birth_date, specialization, end_of_tenure, institution, is_phone_verified, is_email_verified, role, password_salt, password_hash FROM `users`")->fetchAll();
                $attendance = $pdo->query("SELECT id, user_id, employee_name, `date`, check_in, check_out, overtime_check_in, overtime_check_out, note, NULL AS check_in_photo, NULL AS check_out_photo, NULL AS overtime_check_in_photo, NULL AS overtime_check_out_photo, check_in_location, check_out_location, overtime_check_in_location, overtime_check_out_location FROM `attendance` ORDER BY `date` DESC, `check_in` DESC")->fetchAll();
            }
        } else {
            $users = $pdo->query("SELECT id, username, full_name, nip, email, phone, avatar, gender, domicile, birth_date, specialization, end_of_tenure, institution, is_phone_verified, is_email_verified, role, password_salt, password_hash FROM `users`")->fetchAll();

            $attendance = $pdo->query("SELECT * FROM `attendance` ORDER BY `date` DESC, `check_in` DESC")->fetchAll();
        }

        $leaves = $pdo->query("SELECT * FROM `leave_requests` ORDER BY `start_date` DESC")->fetchAll();

        $permissions = $pdo->query("SELECT * FROM `permission_requests` ORDER BY `date` DESC")->fetchAll();

        // Format ulang data agar presisi sesuai struktur JavaScript

        $formattedAtt = array_map(function($row) {

            return [

                'id' => $row['id'],

                'userId' => $row['user_id'],

                'name' => $row['employee_name'],

                'date' => $row['date'],

                'checkIn' => $row['check_in'],

                'checkOut' => $row['check_out'],

                'overtimeCheckIn' => $row['overtime_check_in'],

                'overtimeCheckOut' => $row['overtime_check_out'],

                'note' => $row['note'] ?? '',

                'checkInPhoto' => $row['check_in_photo'],

                'checkOutPhoto' => $row['check_out_photo'],

                'overtimeCheckInPhoto' => $row['overtime_check_in_photo'],

                'overtimeCheckOutPhoto' => $row['overtime_check_out_photo'],

                'checkInLocation' => $row['check_in_location'] ? json_decode($row['check_in_location'], true) : null,

                'checkOutLocation' => $row['check_out_location'] ? json_decode($row['check_out_location'], true) : null,

                'overtimeCheckInLocation' => $row['overtime_check_in_location'] ? json_decode($row['overtime_check_in_location'], true) : null,

                'overtimeCheckOutLocation' => $row['overtime_check_out_location'] ? json_decode($row['overtime_check_out_location'], true) : null,

            ];

        }, $attendance);

        $formattedLeaves = array_map(function($row) {

            return [

                'id' => $row['id'],

                'userId' => $row['user_id'],

                'employeeName' => $row['employee_name'],

                'leaveType' => $row['leave_type'],

                'date' => $row['start_date'],

                'startDate' => $row['start_date'],

                'endDate' => $row['end_date'],

                'days' => (float)$row['days'],

                'reason' => $row['reason'],

                'emergencyContact' => $row['emergency_contact'] ?? '',

                'supervisorName' => $row['supervisor_name'] ?? '',

                'status' => $row['status'] ?? 'Menunggu Persetujuan Atasan',

                'approvedBy' => $row['approved_by'],

                'approvedAt' => $row['approved_at'],

                'approvalNote' => $row['approval_note'] ?? '',

            ];

        }, $leaves);

        $formattedPerms = array_map(function($row) {

            return [

                'id' => $row['id'],

                'userId' => $row['user_id'],

                'employeeName' => $row['employee_name'],

                'permissionType' => $row['permission_type'],

                'date' => $row['date'],

                'duration' => $row['duration'] ?? '',

                'timeRange' => $row['time_range'] ?? '',

                'reason' => $row['reason'],

                'notes' => $row['notes'] ?? '',

                'status' => $row['status'] ?? 'Menunggu Persetujuan Atasan',

                'approvedBy' => $row['approved_by'] ?? null,

                'approvedAt' => $row['approved_at'] ?? null,

                'approvalNote' => $row['approval_note'] ?? '',

            ];

        }, $permissions);

        ensureAnnouncementsTable($pdo);

        $annRows = $pdo->query("SELECT * FROM `announcements` ORDER BY `is_active` DESC, `created_at` DESC")->fetchAll();

        $formattedAnnouncements = array_map('formatAnnouncementRow', $annRows);

        $presenceBundle = fetchPresenceAndLogs($pdo, $isLite);

        echo json_encode([

            'success' => true,

            'database' => DB_NAME,

            'accounts' => $users,

            'attendance' => $formattedAtt,

            'leaves' => $formattedLeaves,

            'permissions' => $formattedPerms,

            'announcements' => $formattedAnnouncements,

            'userPresence' => $presenceBundle['userPresence'],

            'userActivityLogs' => $presenceBundle['userActivityLogs'],

            'branchPolicy' => $branchPolicy,

            'deletedIds' => ['users' => [], 'attendance' => [], 'leaves' => [], 'permissions' => []]

        ], JSON_UNESCAPED_UNICODE);

        exit;

    } catch (Exception $e) {

        http_response_code(500);

        echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);

        exit;

    }

}

function applyLitePayloadFilterToResponse(&$users, &$formattedAtt, $liteUserId = '') {
    $uid = trim((string)$liteUserId);
    if (is_array($formattedAtt)) {
        foreach ($formattedAtt as &$att) {
            if (!$uid || trim((string)($att['userId'] ?? '')) !== $uid) {
                $att['checkInPhoto'] = null;
                $att['checkOutPhoto'] = null;
                $att['overtimeCheckInPhoto'] = null;
                $att['overtimeCheckOutPhoto'] = null;
            }
        }
        unset($att);
    }
    if (is_array($users)) {
        foreach ($users as &$u) {
            if (!$uid || trim((string)($u['id'] ?? '')) !== $uid) {
                if (isset($u['avatar']) && is_string($u['avatar']) && strlen($u['avatar']) > 1024) {
                    $u['avatar'] = '';
                }
            }
        }
        unset($u);
    }
}

function isPurgedKevinRow($idVal, $uidVal, $nameVal, $emailOrUserVal = '') {
    $low = strtolower((string)$idVal . ' ' . (string)$uidVal . ' ' . (string)$nameVal . ' ' . (string)$emailOrUserVal);
    return (
        in_array((string)$idVal, ['f18dc4be-1c59-4a7f-aeeb-24d450bc6001', '3a2e53d4-4d43-4175-92a1-e7158bc80ed8', '87900f2b-dc33-4e79-9f95-f61b5fbc4b58', 'af7b2e73-de56-4423-bb96-59b8e1681253'], true) ||
        (string)$idVal === '3bbacfa0-b1cf-426a-bb06-c0bdc19fb36d' ||
        (string)$uidVal === '3bbacfa0-b1cf-426a-bb06-c0bdc19fb36d' ||
        strpos($low, 'kevin saudulloh') !== false ||
        strpos($low, 'muhammad kevin') !== false ||
        strpos($low, 'muhammadkevinsaudulloh') !== false
    );
}

function pickBestAttendanceLocationJson($existingJson, $incomingLoc) {
    $incStr = !empty($incomingLoc) ? (is_string($incomingLoc) ? $incomingLoc : json_encode($incomingLoc)) : null;
    if (empty($incStr)) return $existingJson ?: null;
    if (empty($existingJson)) return $incStr;
    $exArr = json_decode((string)$existingJson, true);
    $incArr = json_decode((string)$incStr, true);
    $exHasLat = is_array($exArr) && isset($exArr['latitude']) && is_numeric($exArr['latitude']);
    $incHasLat = is_array($incArr) && isset($incArr['latitude']) && is_numeric($incArr['latitude']);
    if (!$exHasLat && $incHasLat) return $incStr;
    return $existingJson;
}

function upsertAttendanceRecordMerged(PDO $pdo, array $att, array $remappedUserIds = []) {
    if (empty($att['id']) || empty($att['date'])) return null;
    $attUserId = $att['userId'] ?? ($att['user_id'] ?? null);
    if ($attUserId && isset($remappedUserIds[$attUserId])) {
        $attUserId = $remappedUserIds[$attUserId];
    }
    $empName = trim((string)($att['name'] ?? ($att['employeeName'] ?? ($att['employee_name'] ?? 'Karyawan'))));
    if ($empName === '') $empName = 'Karyawan';
    if (isPurgedKevinRow($att['id'], $attUserId, $empName)) return null;

    $rawDate = trim((string)$att['date']);
    $attDate = preg_match('/^\d{4}-\d{2}-\d{2}/', $rawDate, $dm) ? $dm[0] : (strtotime($rawDate) !== false ? date('Y-m-d', strtotime($rawDate)) : null);
    if (!$attDate) return null;

    if (empty($attUserId) || $attUserId === 'user-local') {
        if ($empName !== 'Karyawan') {
            $lookup = $pdo->prepare("SELECT id FROM `users` WHERE LOWER(full_name) = LOWER(?) OR LOWER(username) = LOWER(?) LIMIT 1");
            $lookup->execute([$empName, $empName]);
            $foundId = $lookup->fetchColumn();
            if ($foundId) $attUserId = $foundId;
        }
    }
    if (empty($attUserId)) $attUserId = 'user-local';

    $checkIn = $att['checkIn'] ?? ($att['checkInTime'] ?? ($att['check_in'] ?? null));
    $checkOut = $att['checkOut'] ?? ($att['checkOutTime'] ?? ($att['check_out'] ?? null));
    $otIn = $att['overtimeCheckIn'] ?? ($att['overtime_check_in'] ?? null);
    $otOut = $att['overtimeCheckOut'] ?? ($att['overtime_check_out'] ?? null);
    $note = (string)($att['note'] ?? '');

    $existing = null;
    $qById = $pdo->prepare("SELECT * FROM `attendance` WHERE id = ? LIMIT 1");
    $qById->execute([$att['id']]);
    $existing = $qById->fetch(PDO::FETCH_ASSOC);
    if (!$existing && $attUserId !== 'user-local') {
        $qByUid = $pdo->prepare("SELECT * FROM `attendance` WHERE user_id = ? AND `date` = ? LIMIT 1");
        $qByUid->execute([$attUserId, $attDate]);
        $existing = $qByUid->fetch(PDO::FETCH_ASSOC);
    }
    if (!$existing && $empName !== 'Karyawan') {
        $qByName = $pdo->prepare("SELECT * FROM `attendance` WHERE LOWER(employee_name) = LOWER(?) AND `date` = ? LIMIT 1");
        $qByName->execute([$empName, $attDate]);
        $existing = $qByName->fetch(PDO::FETCH_ASSOC);
    }

    if ($existing) {
        $mergedUid = (!empty($existing['user_id']) && $existing['user_id'] !== 'user-local') ? $existing['user_id'] : $attUserId;
        $mergedName = (!empty($existing['employee_name']) && $existing['employee_name'] !== 'Karyawan') ? $existing['employee_name'] : $empName;
        $mergedCheckIn = !empty($existing['check_in']) ? $existing['check_in'] : $checkIn;
        $mergedCheckOut = !empty($checkOut) ? $checkOut : ($existing['check_out'] ?? null);
        $mergedOtIn = !empty($otIn) ? $otIn : ($existing['overtime_check_in'] ?? null);
        $mergedOtOut = !empty($otOut) ? $otOut : ($existing['overtime_check_out'] ?? null);
        $mergedNote = $note !== '' ? $note : ($existing['note'] ?? '');
        $mergedInLoc = pickBestAttendanceLocationJson($existing['check_in_location'] ?? null, $att['checkInLocation'] ?? null);
        $mergedOutLoc = pickBestAttendanceLocationJson($existing['check_out_location'] ?? null, $att['checkOutLocation'] ?? null);
        $mergedOtInLoc = pickBestAttendanceLocationJson($existing['overtime_check_in_location'] ?? null, $att['overtimeCheckInLocation'] ?? null);
        $mergedOtOutLoc = pickBestAttendanceLocationJson($existing['overtime_check_out_location'] ?? null, $att['overtimeCheckOutLocation'] ?? null);
        $forcePhoto = !empty($att['forcePhotoUpdate']) || !empty($att['force_photo_update']);
        $mergedInPhoto = ($forcePhoto && !empty($att['checkInPhoto']))
            ? $att['checkInPhoto']
            : (!empty($existing['check_in_photo']) ? $existing['check_in_photo'] : ($att['checkInPhoto'] ?? null));
        $mergedOutPhoto = !empty($att['checkOutPhoto']) ? $att['checkOutPhoto'] : ($existing['check_out_photo'] ?? null);
        $mergedOtInPhoto = ($forcePhoto && !empty($att['overtimeCheckInPhoto']))
            ? $att['overtimeCheckInPhoto']
            : (!empty($existing['overtime_check_in_photo']) ? $existing['overtime_check_in_photo'] : ($att['overtimeCheckInPhoto'] ?? null));
        $mergedOtOutPhoto = !empty($att['overtimeCheckOutPhoto']) ? $att['overtimeCheckOutPhoto'] : ($existing['overtime_check_out_photo'] ?? null);

        $upd = $pdo->prepare("
            UPDATE `attendance` SET
                user_id = ?, employee_name = ?, check_in = ?, check_out = ?,
                overtime_check_in = ?, overtime_check_out = ?, note = ?,
                check_in_location = ?, check_out_location = ?, overtime_check_in_location = ?, overtime_check_out_location = ?,
                check_in_photo = ?, check_out_photo = ?, overtime_check_in_photo = ?, overtime_check_out_photo = ?
            WHERE id = ?
        ");
        $upd->execute([
            $mergedUid, $mergedName, $mergedCheckIn, $mergedCheckOut,
            $mergedOtIn, $mergedOtOut, $mergedNote,
            $mergedInLoc, $mergedOutLoc, $mergedOtInLoc, $mergedOtOutLoc,
            $mergedInPhoto, $mergedOutPhoto, $mergedOtInPhoto, $mergedOtOutPhoto,
            $existing['id']
        ]);
        return $existing['id'];
    }

    $ins = $pdo->prepare("
        INSERT INTO `attendance` (
            id, user_id, employee_name, date, check_in, check_out,
            overtime_check_in, overtime_check_out, note,
            check_in_location, check_out_location, overtime_check_in_location, overtime_check_out_location,
            check_in_photo, check_out_photo, overtime_check_in_photo, overtime_check_out_photo
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $ins->execute([
        $att['id'], $attUserId, $empName, $attDate, $checkIn, $checkOut,
        $otIn, $otOut, $note,
        pickBestAttendanceLocationJson(null, $att['checkInLocation'] ?? null),
        pickBestAttendanceLocationJson(null, $att['checkOutLocation'] ?? null),
        pickBestAttendanceLocationJson(null, $att['overtimeCheckInLocation'] ?? null),
        pickBestAttendanceLocationJson(null, $att['overtimeCheckOutLocation'] ?? null),
        $att['checkInPhoto'] ?? null, $att['checkOutPhoto'] ?? null,
        $att['overtimeCheckInPhoto'] ?? null, $att['overtimeCheckOutPhoto'] ?? null
    ]);
    return $att['id'];
}

// 3. Sinkronisasi Penuh Dua Arah (Sync All)

if ($action === 'sync_all' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true);

    if (!is_array($payload)) {

        http_response_code(400);

        echo json_encode(['success' => false, 'message' => 'Payload JSON tidak valid'], JSON_UNESCAPED_UNICODE);

        exit;

    }

    // Pastikan kolom baru sudah ada sebelum transaksi

    try {

        $pdo->exec("ALTER TABLE `users` ADD COLUMN `nip` VARCHAR(50) DEFAULT NULL AFTER `full_name`");

    } catch (Throwable $e) {}

    try {

        $pdo->exec("ALTER TABLE `users` ADD COLUMN `birth_date` VARCHAR(30) DEFAULT NULL AFTER `full_name`");

    } catch (Throwable $e) {}

    try {

        $pdo->exec("ALTER TABLE `users` ADD COLUMN `end_of_tenure` VARCHAR(50) DEFAULT NULL AFTER `specialization`");

    } catch (Throwable $e) {}

    $pdo->beginTransaction();

    try {

        $remappedUserIds = [];

        // A. Sinkronisasi Pengguna (Users) — cek id/email/username agar konflik tidak menggagalkan batch

        if (!empty($payload['accounts']) && is_array($payload['accounts'])) {

            $findUserStmt = $pdo->prepare("SELECT id FROM `users` WHERE id = ? OR LOWER(email) = LOWER(?) OR LOWER(username) = LOWER(?) LIMIT 1");

            $userUpdStmt = $pdo->prepare("
                UPDATE `users` SET
                    full_name = IF(? IS NOT NULL AND ? != '' AND ? != 'Karyawan', ?, full_name),
                    nip = IF(? IS NOT NULL AND ? != '', ?, nip),
                    phone = IF(? IS NOT NULL AND ? != '', ?, phone),
                    avatar = IFNULL(?, avatar),
                    gender = IF(? IS NOT NULL AND ? != '', ?, gender),
                    domicile = IF(? IS NOT NULL AND ? != '', ?, domicile),
                    birth_date = IF(? IS NOT NULL AND ? != '', ?, birth_date),
                    specialization = IF(? IS NOT NULL AND ? != '', ?, specialization),
                    end_of_tenure = IF(? IS NOT NULL AND ? != '', ?, end_of_tenure),
                    institution = IF(? IS NOT NULL AND ? != '', ?, institution),
                    is_phone_verified = IF(? = 1, 1, is_phone_verified),
                    is_email_verified = IF(? = 1, 1, is_email_verified),
                    role = IF(? IS NOT NULL AND ? != '', ?, role),
                    password_salt = IF((? = 1 AND ? != '') OR password_salt = '' OR password_salt IS NULL, ?, password_salt),
                    password_hash = IF((? = 1 AND ? != '') OR password_hash = '' OR password_hash IS NULL, ?, password_hash)
                WHERE id = ?
            ");

            $userInsStmt = $pdo->prepare("
                INSERT INTO `users` (id, username, full_name, nip, email, phone, avatar, gender, domicile, birth_date, specialization, end_of_tenure, institution, is_phone_verified, is_email_verified, role, password_salt, password_hash)
                VALUES (:id, :username, :full_name, :nip, :email, :phone, :avatar, :gender, :domicile, :birth_date, :specialization, :end_of_tenure, :institution, :is_phone_verified, :is_email_verified, :role, :password_salt, :password_hash)
            ");

            foreach ($payload['accounts'] as $acc) {

                if (empty($acc['id']) || empty($acc['username']) || empty($acc['email'])) continue;

                $accId = strtolower($acc['id']);

                $accEmail = strtolower($acc['email']);

                $accUser = strtolower($acc['username']);

                $accName = strtolower($acc['full_name'] ?? ($acc['name'] ?? ''));

                if (str_starts_with($accId, 'test') || $accId === '3bbacfa0-b1cf-426a-bb06-c0bdc19fb36d' || str_contains($accEmail, 'test') || str_contains($accEmail, 'muhammadkevinsaudulloh') || str_ends_with($accEmail, '@example.com') ||

                    str_contains($accUser, 'test') || str_contains($accUser, 'muhammadkevinsaudulloh') || str_contains($accName, 'test name') || str_contains($accName, 'bambang sudrajat') || str_contains($accName, 'kevin saudulloh') || str_contains($accName, 'muhammad kevin')) {

                    continue;

                }

                $forcePw = !empty($acc['password_updated']) ? 1 : 0;

                $findUserStmt->execute([$acc['id'], $acc['email'], $acc['username']]);
                $matchedId = $findUserStmt->fetchColumn();

                if ($matchedId) {
                    if ($matchedId !== $acc['id']) $remappedUserIds[$acc['id']] = $matchedId;
                    $fullNameVal = $acc['full_name'] ?? ($acc['name'] ?? 'Karyawan');
                    $nipVal = $acc['nip'] ?? null;
                    $phoneVal = $acc['phone'] ?? '';
                    $avVal = $acc['avatar'] ?? null;
                    $genVal = $acc['gender'] ?? null;
                    $domVal = $acc['domicile'] ?? null;
                    $bdVal = $acc['birth_date'] ?? null;
                    $spVal = $acc['specialization'] ?? null;
                    $eotVal = $acc['end_of_tenure'] ?? null;
                    $instVal = $acc['institution'] ?? null;
                    $pvVal = !empty($acc['is_phone_verified']) ? 1 : 0;
                    $evVal = isset($acc['is_email_verified']) ? (!empty($acc['is_email_verified']) ? 1 : 0) : 1;
                    $roleVal = $acc['role'] ?? 'karyawan';
                    $saltVal = $acc['password_salt'] ?? '';
                    $hashVal = $acc['password_hash'] ?? '';
                    $userUpdStmt->execute([
                        $fullNameVal, $fullNameVal, $fullNameVal, $fullNameVal,
                        $nipVal, $nipVal, $nipVal,
                        $phoneVal, $phoneVal, $phoneVal,
                        $avVal,
                        $genVal, $genVal, $genVal,
                        $domVal, $domVal, $domVal,
                        $bdVal, $bdVal, $bdVal,
                        $spVal, $spVal, $spVal,
                        $eotVal, $eotVal, $eotVal,
                        $instVal, $instVal, $instVal,
                        $pvVal, $evVal,
                        $roleVal, $roleVal, $roleVal,
                        $forcePw, $saltVal, $saltVal,
                        $forcePw, $hashVal, $hashVal,
                        $matchedId
                    ]);
                } else {
                    $userInsStmt->execute([
                        ':id' => $acc['id'],
                        ':username' => $acc['username'],
                        ':full_name' => $acc['full_name'] ?? ($acc['name'] ?? 'Karyawan'),
                        ':nip' => $acc['nip'] ?? null,
                        ':email' => $acc['email'],
                        ':phone' => $acc['phone'] ?? '',
                        ':avatar' => $acc['avatar'] ?? null,
                        ':gender' => $acc['gender'] ?? null,
                        ':domicile' => $acc['domicile'] ?? null,
                        ':birth_date' => $acc['birth_date'] ?? null,
                        ':specialization' => $acc['specialization'] ?? null,
                        ':end_of_tenure' => $acc['end_of_tenure'] ?? null,
                        ':institution' => $acc['institution'] ?? null,
                        ':is_phone_verified' => !empty($acc['is_phone_verified']) ? 1 : 0,
                        ':is_email_verified' => isset($acc['is_email_verified']) ? (!empty($acc['is_email_verified']) ? 1 : 0) : 1,
                        ':role' => $acc['role'] ?? 'karyawan',
                        ':password_salt' => $acc['password_salt'] ?? '',
                        ':password_hash' => $acc['password_hash'] ?? '',
                    ]);
                }

            }

        }

        // B. Sinkronisasi Absensi (Attendance)

        if (!empty($payload['attendance']) && is_array($payload['attendance'])) {

            foreach ($payload['attendance'] as $att) {

                if (!is_array($att)) continue;

                upsertAttendanceRecordMerged($pdo, $att, $remappedUserIds);

            }

        }

        $isAdmin = !empty($payload['is_admin']) || !empty($payload['isAdmin']);

        // C. Sinkronisasi Cuti (Leave Requests)

        if (!empty($payload['leaves']) && is_array($payload['leaves'])) {

            $leaveUpdateSql = $isAdmin

                ? "ON DUPLICATE KEY UPDATE

                    employee_name = VALUES(employee_name),

                    supervisor_name = VALUES(supervisor_name),

                    status = VALUES(status),

                    approved_by = VALUES(approved_by),

                    approved_at = VALUES(approved_at),

                    approval_note = VALUES(approval_note)"

                : "ON DUPLICATE KEY UPDATE

                    employee_name = VALUES(employee_name),

                    supervisor_name = VALUES(supervisor_name),

                    status = IF(status IS NOT NULL AND status != '', status, VALUES(status)),

                    approved_by = IF(approved_by IS NOT NULL AND approved_by != '', approved_by, VALUES(approved_by)),

                    approved_at = IF(approved_at IS NOT NULL, approved_at, VALUES(approved_at)),

                    approval_note = IF(approval_note IS NOT NULL AND approval_note != '', approval_note, VALUES(approval_note))";

            $leaveStmt = $pdo->prepare("

                INSERT INTO `leave_requests` (

                    id, user_id, employee_name, leave_type, start_date, end_date,

                    days, reason, emergency_contact, supervisor_name, status,

                    approved_by, approved_at, approval_note

                ) VALUES (

                    :id, :user_id, :employee_name, :leave_type, :start_date, :end_date,

                    :days, :reason, :emergency_contact, :supervisor_name, :status,

                    :approved_by, :approved_at, :approval_note

                ) $leaveUpdateSql

            ");

            foreach ($payload['leaves'] as $lv) {

                if (empty($lv['id']) || in_array($lv['id'], ['leave-waiting-001', 'leave-held-001', 'leave-rejected-001', '87900f2b-dc33-4e79-9f95-f61b5fbc4b58']) || substr($lv['id'], -4) === '-001') continue;

                $lvUserId = $lv['userId'] ?? ($lv['user_id'] ?? null);

                $lvEmpName = $lv['employeeName'] ?? ($lv['employee_name'] ?? 'Karyawan');
                $lvLow = strtolower((string)$lv['id'] . ' ' . (string)$lvUserId . ' ' . (string)$lvEmpName);
                if (
                    (string)$lvUserId === '3bbacfa0-b1cf-426a-bb06-c0bdc19fb36d' ||
                    strpos($lvLow, 'kevin saudulloh') !== false ||
                    strpos($lvLow, 'muhammad kevin') !== false ||
                    strpos($lvLow, 'muhammadkevinsaudulloh') !== false
                ) {
                    continue;
                }

                $rawStart = $lv['startDate'] ?? ($lv['date'] ?? null);

                if (empty($rawStart)) continue;

                $startTime = strtotime($rawStart);

                if ($startTime === false) continue;

                $startDate = date('Y-m-d', $startTime);

                $rawEnd = $lv['endDate'] ?? $rawStart;

                $endTime = strtotime($rawEnd);

                $endDate = $endTime !== false ? date('Y-m-d', $endTime) : $startDate;

                $approvedAt = null;

                if (!empty($lv['approvedAt'])) {

                    $atTime = strtotime($lv['approvedAt']);

                    if ($atTime !== false) {

                        $approvedAt = date('Y-m-d H:i:s', $atTime);

                    }

                }

                if (empty($lvUserId) || $lvUserId === 'user-local') {

                    if (!empty($lvEmpName)) {

                        $lookup = $pdo->prepare("SELECT id FROM `users` WHERE full_name = ? OR username = ? LIMIT 1");

                        $lookup->execute([$lvEmpName, $lvEmpName]);

                        $foundId = $lookup->fetchColumn();

                        if ($foundId) $lvUserId = $foundId;

                    }

                }

                if (empty($lvUserId)) $lvUserId = 'user-local';

                $leaveStmt->execute([

                    ':id' => $lv['id'],

                    ':user_id' => $lvUserId,

                    ':employee_name' => $lvEmpName,

                    ':leave_type' => $lv['leaveType'] ?? 'Cuti Tahunan',

                    ':start_date' => $startDate,

                    ':end_date' => $endDate,

                    ':days' => (float)($lv['days'] ?? 1),

                    ':reason' => $lv['reason'] ?? '',

                    ':emergency_contact' => $lv['emergencyContact'] ?? null,

                    ':supervisor_name' => $lv['supervisorName'] ?? null,

                    ':status' => $lv['status'] ?? 'Menunggu Persetujuan Atasan',

                    ':approved_by' => $lv['approvedBy'] ?? null,

                    ':approved_at' => $approvedAt,

                    ':approval_note' => $lv['approvalNote'] ?? null,

                ]);

            }

        }

        // D. Sinkronisasi Izin (Permission Requests)

        if (!empty($payload['permissions']) && is_array($payload['permissions'])) {

            $permUpdateSql = $isAdmin

                ? "ON DUPLICATE KEY UPDATE

                    employee_name = VALUES(employee_name),

                    duration = VALUES(duration),

                    time_range = VALUES(time_range),

                    notes = VALUES(notes),

                    status = VALUES(status),

                    approved_by = VALUES(approved_by),

                    approved_at = VALUES(approved_at),

                    approval_note = VALUES(approval_note)"

                : "ON DUPLICATE KEY UPDATE

                    employee_name = VALUES(employee_name),

                    duration = VALUES(duration),

                    time_range = VALUES(time_range),

                    notes = VALUES(notes),

                    status = IF(status IS NOT NULL AND status != '', status, VALUES(status)),

                    approved_by = IF(approved_by IS NOT NULL AND approved_by != '', approved_by, VALUES(approved_by)),

                    approved_at = IF(approved_at IS NOT NULL, approved_at, VALUES(approved_at)),

                    approval_note = IF(approval_note IS NOT NULL AND approval_note != '', approval_note, VALUES(approval_note))";

            $permStmt = $pdo->prepare("

                INSERT INTO `permission_requests` (

                    id, user_id, employee_name, permission_type, date,

                    duration, time_range, reason, notes, status,

                    approved_by, approved_at, approval_note

                ) VALUES (

                    :id, :user_id, :employee_name, :permission_type, :date,

                    :duration, :time_range, :reason, :notes, :status,

                    :approved_by, :approved_at, :approval_note

                ) $permUpdateSql

            ");

            foreach ($payload['permissions'] as $pm) {

                if (empty($pm['id']) || empty($pm['date'])) continue;

                $pmUserId = $pm['userId'] ?? ($pm['user_id'] ?? null);

                $pmEmpName = $pm['employeeName'] ?? ($pm['employee_name'] ?? 'Karyawan');
                $pmLow = strtolower((string)$pm['id'] . ' ' . (string)$pmUserId . ' ' . (string)$pmEmpName);
                if (
                    in_array((string)$pm['id'], ['af7b2e73-de56-4423-bb96-59b8e1681253'], true) ||
                    (string)$pmUserId === '3bbacfa0-b1cf-426a-bb06-c0bdc19fb36d' ||
                    strpos($pmLow, 'kevin saudulloh') !== false ||
                    strpos($pmLow, 'muhammad kevin') !== false ||
                    strpos($pmLow, 'muhammadkevinsaudulloh') !== false
                ) {
                    continue;
                }

                $permTime = strtotime($pm['date']);

                if ($permTime === false) continue;

                $permDate = date('Y-m-d', $permTime);

                if (empty($pmUserId) || $pmUserId === 'user-local') {

                    if (!empty($pmEmpName)) {

                        $lookup = $pdo->prepare("SELECT id FROM `users` WHERE full_name = ? OR username = ? LIMIT 1");

                        $lookup->execute([$pmEmpName, $pmEmpName]);

                        $foundId = $lookup->fetchColumn();

                        if ($foundId) $pmUserId = $foundId;

                    }

                }

                if (empty($pmUserId)) $pmUserId = 'user-local';

                $approvedAt = null;

                if (!empty($pm['approvedAt'])) {

                    $ts = strtotime($pm['approvedAt']);

                    if ($ts !== false) $approvedAt = date('Y-m-d H:i:s', $ts);

                }

                $permStmt->execute([

                    ':id' => $pm['id'],

                    ':user_id' => $pmUserId,

                    ':employee_name' => $pmEmpName,

                    ':permission_type' => $pm['permissionType'] ?? 'Izin',

                    ':date' => $permDate,

                    ':duration' => $pm['duration'] ?? null,

                    ':time_range' => $pm['timeRange'] ?? null,

                    ':reason' => $pm['reason'] ?? '',

                    ':notes' => $pm['notes'] ?? null,

                    ':status' => $pm['status'] ?? 'Menunggu Persetujuan Atasan',

                    ':approved_by' => $pm['approvedBy'] ?? null,

                    ':approved_at' => $approvedAt,

                    ':approval_note' => $pm['approvalNote'] ?? null,

                ]);

            }

        }

        if ($pdo->inTransaction()) {

            $pdo->commit();

        }

    } catch (Exception $e) {

        if ($pdo->inTransaction()) {

            $pdo->rollBack();

        }

        http_response_code(500);

        echo json_encode(['success' => false, 'message' => 'Gagal sinkronisasi: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);

        exit;

    }

    // Tutup lembur yang melewati batas & buat arsipan otomatis via kode bila ada perubahan

    try { autoCloseExpiredOvertime($pdo); } catch (Throwable $e) {}

    try { autoSaveSystemArchives($pdo, __DIR__, 'sinkronisasi_sistem', false); } catch (Throwable $e) {}

    $branchPolicy = fetchBranchPolicy($pdo);

    // Ambil data terbaru gabungan setelah sinkronisasi

    $users = $pdo->query("SELECT id, username, full_name, nip, email, phone, avatar, gender, domicile, birth_date, specialization, end_of_tenure, institution, is_phone_verified, is_email_verified, role, password_salt, password_hash FROM `users`")->fetchAll();

    $attendance = $pdo->query("SELECT * FROM `attendance` ORDER BY `date` DESC, `check_in` DESC")->fetchAll();

    $leaves = $pdo->query("SELECT * FROM `leave_requests` ORDER BY `start_date` DESC")->fetchAll();

    $permissions = $pdo->query("SELECT * FROM `permission_requests` ORDER BY `date` DESC")->fetchAll();

    $formattedAtt = array_map(function($row) {

        return [

            'id' => $row['id'],

            'userId' => $row['user_id'],

            'name' => $row['employee_name'],

            'date' => $row['date'],

            'checkIn' => $row['check_in'],

            'checkOut' => $row['check_out'],

            'overtimeCheckIn' => $row['overtime_check_in'],

            'overtimeCheckOut' => $row['overtime_check_out'],

            'note' => $row['note'] ?? '',

            'checkInPhoto' => $row['check_in_photo'],

            'checkOutPhoto' => $row['check_out_photo'],

            'overtimeCheckInPhoto' => $row['overtime_check_in_photo'],

            'overtimeCheckOutPhoto' => $row['overtime_check_out_photo'],

            'checkInLocation' => $row['check_in_location'] ? json_decode($row['check_in_location'], true) : null,

            'checkOutLocation' => $row['check_out_location'] ? json_decode($row['check_out_location'], true) : null,

            'overtimeCheckInLocation' => $row['overtime_check_in_location'] ? json_decode($row['overtime_check_in_location'], true) : null,

            'overtimeCheckOutLocation' => $row['overtime_check_out_location'] ? json_decode($row['overtime_check_out_location'], true) : null,

        ];

    }, $attendance);

    $formattedLeaves = array_map(function($row) {

        return [

            'id' => $row['id'],

            'userId' => $row['user_id'],

            'employeeName' => $row['employee_name'],

            'leaveType' => $row['leave_type'],

            'date' => $row['start_date'],

            'startDate' => $row['start_date'],

            'endDate' => $row['end_date'],

            'days' => (float)$row['days'],

            'reason' => $row['reason'],

            'emergencyContact' => $row['emergency_contact'] ?? '',

            'supervisorName' => $row['supervisor_name'] ?? '',

            'status' => $row['status'] ?? 'Menunggu Persetujuan Atasan',

            'approvedBy' => $row['approved_by'],

            'approvedAt' => $row['approved_at'],

            'approvalNote' => $row['approval_note'] ?? '',

        ];

    }, $leaves);

    $formattedPerms = array_map(function($row) {

        return [

            'id' => $row['id'],

            'userId' => $row['user_id'],

            'employeeName' => $row['employee_name'],

            'permissionType' => $row['permission_type'],

            'date' => $row['date'],

            'duration' => $row['duration'] ?? '',

            'timeRange' => $row['time_range'] ?? '',

            'reason' => $row['reason'],

            'notes' => $row['notes'] ?? '',

            'status' => $row['status'] ?? 'Menunggu Persetujuan Atasan',

            'approvedBy' => $row['approved_by'] ?? null,

            'approvedAt' => $row['approved_at'] ?? null,

            'approvalNote' => $row['approval_note'] ?? '',

        ];

    }, $permissions);

    ensureAnnouncementsTable($pdo);

    $annRows = $pdo->query("SELECT * FROM `announcements` ORDER BY `is_active` DESC, `created_at` DESC")->fetchAll();

    $formattedAnnouncements = array_map('formatAnnouncementRow', $annRows);

    $isLite = isset($_GET['lite']) && ($_GET['lite'] === '1' || $_GET['lite'] === 'true');
    if ($isLite) {
        applyLitePayloadFilterToResponse($users, $formattedAtt, $_GET['user_id'] ?? '');
    }
    $presenceBundle = fetchPresenceAndLogs($pdo, $isLite);

    echo json_encode([

        'success' => true,

        'message' => 'Sinkronisasi berhasil ke MySQL (' . DB_NAME . ')',

        'accounts' => $users,

        'attendance' => $formattedAtt,

        'leaves' => $formattedLeaves,

        'permissions' => $formattedPerms,

        'announcements' => $formattedAnnouncements,

        'userPresence' => $presenceBundle['userPresence'],

        'userActivityLogs' => $presenceBundle['userActivityLogs'],

        'branchPolicy' => $branchPolicy,

        'deletedIds' => ['users' => [], 'attendance' => [], 'leaves' => [], 'permissions' => []]

    ], JSON_UNESCAPED_UNICODE);

    exit;

}

// 3B. Bersihkan Seluruh Data Database (Wipe / Reset Data)

if ($action === 'clear_all_data' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    try {

        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

        $pdo->exec("TRUNCATE TABLE `attendance`;");

        $pdo->exec("TRUNCATE TABLE `leave_requests`;");

        $pdo->exec("TRUNCATE TABLE `permission_requests`;");

        $pdo->exec("TRUNCATE TABLE `otp`;");

        $pdo->exec("TRUNCATE TABLE `users`;");

        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

        sendApiResponse([

            'success' => true,

            'message' => 'Seluruh data akun dan riwayat di database berhasil dibersihkan (kosong total).'

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal membersihkan database: ' . $e->getMessage()], 500);

    }

}

// 4. Update Persetujuan Cuti oleh Atasan / Admin (Approve, Reject, Hold, Pending)

if (($action === 'approve_leave' || $action === 'decide_leave') && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true);

    $leaveId = $payload['leaveId'] ?? ($payload['id'] ?? '');

    $status = $payload['status'] ?? 'Disetujui Resmi';

    $approvedBy = $payload['approvedBy'] ?? '';

    $approvalNote = $payload['approvalNote'] ?? '';

    if (!$leaveId) {

        sendApiResponse(['success' => false, 'message' => 'Parameter leaveId wajib diisi.'], 400);

    }

    $isPending = ($status === 'Menunggu Persetujuan Atasan' || $status === 'Menunggu Atasan');

    $approvedAt = $isPending ? null : date('Y-m-d H:i:s');

    $approvedByVal = $isPending ? null : ($approvedBy ?: 'Kepala Cabang Cibinong');

    $stmt = $pdo->prepare("

        UPDATE `leave_requests`

        SET status = :status, approved_by = :approved_by, approved_at = :approved_at, approval_note = :approval_note

        WHERE id = :id

    ");

    $stmt->execute([

        ':status' => $status,

        ':approved_by' => $approvedByVal,

        ':approved_at' => $approvedAt,

        ':approval_note' => $approvalNote,

        ':id' => $leaveId

    ]);

    sendApiResponse([

        'success' => true,

        'message' => 'Status persetujuan cuti berhasil dicatat di database MySQL.',

        'leaveId' => $leaveId,

        'status' => $status,

        'approvedBy' => $approvedByVal,

        'approvedAt' => $approvedAt,

        'approvalNote' => $approvalNote

    ]);

}

// 4A. Update Persetujuan Izin & Dispensasi oleh Atasan / Admin (Approve, Reject, Hold, Pending)

if (($action === 'approve_permission' || $action === 'decide_permission') && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true);

    $permId = $payload['permId'] ?? ($payload['permissionId'] ?? ($payload['id'] ?? ''));

    $status = $payload['status'] ?? 'Disetujui Resmi';

    $approvedBy = $payload['approvedBy'] ?? '';

    $approvalNote = $payload['approvalNote'] ?? '';

    if (!$permId) {

        sendApiResponse(['success' => false, 'message' => 'Parameter permId wajib diisi.'], 400);

    }

    $isPending = ($status === 'Menunggu Persetujuan Atasan' || $status === 'Menunggu Atasan');

    $approvedAt = $isPending ? null : date('Y-m-d H:i:s');

    $approvedByVal = $isPending ? null : ($approvedBy ?: 'Kepala Cabang Cibinong');

    $stmt = $pdo->prepare("

        UPDATE `permission_requests`

        SET status = :status, approved_by = :approved_by, approved_at = :approved_at, approval_note = :approval_note

        WHERE id = :id

    ");

    $stmt->execute([

        ':status' => $status,

        ':approved_by' => $approvedByVal,

        ':approved_at' => $approvedAt,

        ':approval_note' => $approvalNote,

        ':id' => $permId

    ]);

    sendApiResponse([

        'success' => true,

        'message' => 'Status keputusan izin berhasil dicatat di database MySQL.',

        'permId' => $permId,

        'status' => $status,

        'approvedBy' => $approvedByVal,

        'approvedAt' => $approvedAt,

        'approvalNote' => $approvalNote

    ]);

}

// 4B. Hapus Satu Data Presensi

if ($action === 'delete_attendance' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = !empty($raw) ? json_decode($raw, true) : null;

    $id = $payload['id'] ?? ($_POST['id'] ?? ($_GET['id'] ?? ''));

    if (empty($id)) {

        sendApiResponse(['success' => false, 'message' => 'Parameter id presensi wajib diisi.'], 400);

    }

    try {

        try { autoSaveSystemArchives($pdo, __DIR__, 'sebelum_hapus_presensi', true); } catch (Throwable $e) {}

        $stmt = $pdo->prepare("DELETE FROM `attendance` WHERE id = :id");

        $stmt->execute([':id' => $id]);

        sendApiResponse(['success' => true, 'message' => 'Data presensi berhasil dihapus.']);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal menghapus data presensi: ' . $e->getMessage()], 500);

    }

}

// 4C. Hapus Satu Permohonan Cuti

if ($action === 'delete_leave' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = !empty($raw) ? json_decode($raw, true) : null;

    $id = $payload['id'] ?? ($_POST['id'] ?? ($_GET['id'] ?? ''));

    if (empty($id)) {

        sendApiResponse(['success' => false, 'message' => 'Parameter id cuti wajib diisi.'], 400);

    }

    try {

        try { autoSaveSystemArchives($pdo, __DIR__, 'sebelum_hapus_cuti', true); } catch (Throwable $e) {}

        $stmt = $pdo->prepare("DELETE FROM `leave_requests` WHERE id = :id");

        $stmt->execute([':id' => $id]);

        sendApiResponse(['success' => true, 'message' => 'Data permohonan cuti berhasil dihapus.']);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal menghapus data cuti: ' . $e->getMessage()], 500);

    }

}

// 4D. Hapus Satu Permohonan Izin

if ($action === 'delete_permission' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = !empty($raw) ? json_decode($raw, true) : null;

    $id = $payload['id'] ?? ($_POST['id'] ?? ($_GET['id'] ?? ''));

    if (empty($id)) {

        sendApiResponse(['success' => false, 'message' => 'Parameter id izin wajib diisi.'], 400);

    }

    try {

        try { autoSaveSystemArchives($pdo, __DIR__, 'sebelum_hapus_izin', true); } catch (Throwable $e) {}

        $stmt = $pdo->prepare("DELETE FROM `permission_requests` WHERE id = :id");

        $stmt->execute([':id' => $id]);

        sendApiResponse(['success' => true, 'message' => 'Data permohonan izin berhasil dihapus.']);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal menghapus data izin: ' . $e->getMessage()], 500);

    }

}

// 4E. Simpan / Perbarui Satu Record Presensi Secara Langsung (Real-Time Save)

if ($action === 'save_attendance' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true);

    if (!is_array($payload)) {

        sendApiResponse(['success' => false, 'message' => 'Format JSON presensi tidak valid.'], 400);

    }

    $att = isset($payload['record']) && is_array($payload['record']) ? $payload['record'] : $payload;

    if (empty($att['id']) || empty($att['date'])) {

        sendApiResponse(['success' => false, 'message' => 'Parameter id dan date presensi wajib diisi.'], 400);

    }

    $attUserId = $att['userId'] ?? ($att['user_id'] ?? null);

    $empName = $att['name'] ?? ($att['employee_name'] ?? 'Karyawan');

    $attLow = strtolower((string)$att['id'] . ' ' . (string)$attUserId . ' ' . (string)$empName);

    if (

        in_array((string)$att['id'], ['f18dc4be-1c59-4a7f-aeeb-24d450bc6001', '3a2e53d4-4d43-4175-92a1-e7158bc80ed8'], true) ||

        (string)$attUserId === '3bbacfa0-b1cf-426a-bb06-c0bdc19fb36d' ||

        strpos($attLow, 'kevin saudulloh') !== false ||

        strpos($attLow, 'muhammad kevin') !== false ||

        strpos($attLow, 'muhammadkevinsaudulloh') !== false

    ) {

        sendApiResponse(['success' => true, 'skipped' => true, 'message' => 'Data akun terhapus diabaikan.']);

    }

    try {

        $savedId = upsertAttendanceRecordMerged($pdo, $att);

        if (!$savedId) {

            sendApiResponse(['success' => true, 'skipped' => true, 'message' => 'Data akun terhapus diabaikan.']);

        }

        $rowStmt = $pdo->prepare("SELECT * FROM `attendance` WHERE `id` = ? LIMIT 1");
        $rowStmt->execute([$savedId]);
        $savedRow = $rowStmt->fetch(PDO::FETCH_ASSOC);
        $formattedSaved = $savedRow ? formatAttendanceDbRow($savedRow) : $att;

        sendApiResponse(['success' => true, 'message' => 'Presensi berhasil disimpan ke basis data.', 'record' => $formattedSaved]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal menyimpan presensi: ' . $e->getMessage()], 500);

    }

}

if ($action === 'get_attendance_photos') {
    $id = trim((string)($_GET['id'] ?? ($parsed['id'] ?? '')));
    if ($id === '') {
        sendApiResponse(['success' => false, 'message' => 'Parameter id presensi wajib diisi.'], 400);
    }
    try {
        $stmt = $pdo->prepare("SELECT id, check_in_photo, check_out_photo, overtime_check_in_photo, overtime_check_out_photo FROM `attendance` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            sendApiResponse(['success' => false, 'message' => 'Data presensi tidak ditemukan.'], 404);
        }
        sendApiResponse([
            'success' => true,
            'id' => $row['id'],
            'checkInPhoto' => $row['check_in_photo'],
            'checkOutPhoto' => $row['check_out_photo'],
            'overtimeCheckInPhoto' => $row['overtime_check_in_photo'],
            'overtimeCheckOutPhoto' => $row['overtime_check_out_photo'],
        ]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => 'Gagal memuat foto presensi: ' . $e->getMessage()], 500);
    }
}

// 4F. Hapus Akun Karyawan Beserta Seluruh Data Terkait Secara Permanen

if ($action === 'delete_user' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = !empty($raw) ? json_decode($raw, true) : [];

    $id = trim((string)($payload['id'] ?? ($_POST['id'] ?? ($_GET['id'] ?? ''))));

    $email = trim((string)($payload['email'] ?? ''));

    $name = trim((string)($payload['name'] ?? ($payload['full_name'] ?? '')));

    if ($id === '' && $email === '' && $name === '') {

        sendApiResponse(['success' => false, 'message' => 'Parameter id, email, atau nama akun wajib diisi.'], 400);

    }

    try {

        $pdo->beginTransaction();

        if ($id !== '') {

            $pdo->prepare("DELETE FROM `attendance` WHERE user_id = ?")->execute([$id]);

            $pdo->prepare("DELETE FROM `leave_requests` WHERE user_id = ?")->execute([$id]);

            $pdo->prepare("DELETE FROM `permission_requests` WHERE user_id = ?")->execute([$id]);

            try {
                ensurePresenceTables($pdo);
                $pdo->prepare("DELETE FROM `user_presence` WHERE user_id = ?")->execute([$id]);
                $pdo->prepare("DELETE FROM `user_activity_logs` WHERE user_id = ?")->execute([$id]);
            } catch (Throwable $e) {}

            $pdo->prepare("DELETE FROM `users` WHERE id = ?")->execute([$id]);

        }

        if ($email !== '') {

            $pdo->prepare("DELETE FROM `otp` WHERE LOWER(nomor) = LOWER(?)")->execute([$email]);

            $pdo->prepare("DELETE FROM `users` WHERE LOWER(email) = LOWER(?)")->execute([$email]);

        }

        if ($name !== '') {

            $pdo->prepare("DELETE FROM `attendance` WHERE LOWER(employee_name) = LOWER(?)")->execute([$name]);

            $pdo->prepare("DELETE FROM `leave_requests` WHERE LOWER(employee_name) = LOWER(?)")->execute([$name]);

            $pdo->prepare("DELETE FROM `permission_requests` WHERE LOWER(employee_name) = LOWER(?)")->execute([$name]);

            $pdo->prepare("DELETE FROM `users` WHERE LOWER(full_name) = LOWER(?)")->execute([$name]);

        }

        $pdo->commit();

        sendApiResponse(['success' => true, 'message' => 'Akun dan seluruh data terkait berhasil dihapus permanen.']);

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) $pdo->rollBack();

        sendApiResponse(['success' => false, 'message' => 'Gagal menghapus akun: ' . $e->getMessage()], 500);

    }

}

// 5. Kirim Kode OTP ke Gmail & Nomor Handphone

if ($action === 'send_otp' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true);

    if (!is_array($payload)) {

        $payload = $_POST;

    }

    $email = trim($payload['email'] ?? '');

    $phone = trim($payload['phone'] ?? '');

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        sendApiResponse(['success' => false, 'message' => 'Format alamat email tidak valid.'], 400);

    }

    // Domain resmi yang diizinkan: Google Gmail (@gmail.com) atau Email Resmi Bank Mandiri Taspen (@bankmandiritaspen.co.id)

    $emailParts = explode('@', $email);

    $domain = strtolower(end($emailParts));

    $allowedDomains = ['gmail.com', 'googlemail.com', 'bankmandiritaspen.co.id', 'mandiritaspen.co.id'];

    if (!in_array($domain, $allowedDomains)) {

        sendApiResponse([

            'success' => false,

            'message' => 'Pendaftaran diizinkan menggunakan Google Gmail (@gmail.com) atau Email Resmi Bank Mandiri Taspen (@bankmandiritaspen.co.id). Email dengan domain (' . htmlspecialchars($domain) . ') tidak diizinkan.'

        ], 400);

    }

    if (!$phone) {

        sendApiResponse(['success' => false, 'message' => 'Nomor handphone wajib diisi.'], 400);

    }

    // Pastikan tabel `otp` ada di database

    try {

        $pdo->exec("CREATE TABLE IF NOT EXISTS `otp` (

            `id` INT NOT NULL AUTO_INCREMENT,

            `nomor` VARCHAR(100) NOT NULL,

            `otp` INT(4) NOT NULL,

            `waktu` INT(20) NOT NULL,

            PRIMARY KEY (`id`),

            KEY `idx_nomor` (`nomor`),

            KEY `idx_waktu` (`waktu`)

        ) ENGINE = InnoDB DEFAULT CHARSET=utf8mb4;");

        // Cek apakah email sudah terdaftar di users

        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM `users` WHERE LOWER(email) = LOWER(:email)");

        $checkStmt->execute([':email' => $email]);

        if ((int)$checkStmt->fetchColumn() > 0) {

            sendApiResponse(['success' => false, 'message' => 'Alamat email ' . htmlspecialchars($email) . ' sudah terdaftar. Silakan login.'], 409);

        }

        // Hasilkan 6 digit OTP acak resmi Bank Mandiri Taspen (sama untuk Email & WA)

        $otpCode = sprintf('%06d', mt_rand(100000, 999999));

        $emailOtp = $otpCode;

        $phoneOtp = $otpCode;

        $waktu = time();

        // Bersihkan OTP kadaluwarsa (> 10 menit) atau data lama nomor/email ini

        $delOld = $pdo->prepare("DELETE FROM `otp` WHERE nomor = :email OR nomor = :phone OR nomor = :phone62 OR waktu < :expiredCutoff");

        $phone62 = function_exists('formatIndonesianPhone') ? formatIndonesianPhone($phone) : $phone;

        $delOld->execute([

            ':email' => strtolower($email),

            ':phone' => $phone,

            ':phone62' => $phone62,

            ':expiredCutoff' => ($waktu - 600)

        ]);

        // Simpan kode OTP ke tabel `otp` (id, nomor, otp, waktu)

        $insStmt = $pdo->prepare("INSERT INTO `otp` (nomor, otp, waktu) VALUES (:nomor, :otp, :waktu)");

        // 1. Simpan OTP Email

        $insStmt->execute([

            ':nomor' => strtolower($email),

            ':otp' => (int)$emailOtp,

            ':waktu' => $waktu

        ]);

        // 2. Simpan OTP Nomor Handphone (WhatsApp)

        $insStmt->execute([

            ':nomor' => $phone,

            ':otp' => (int)$phoneOtp,

            ':waktu' => $waktu

        ]);

        // 1. Kirim email sungguhan ke Google Gmail pengguna

        $subject = "Kode OTP Pendaftaran Akun - Mandiri Taspen KCP Cibinong";

        $htmlMessage = '<!DOCTYPE html>

<html>

<head><meta charset="utf-8"></head>

<body style="font-family: Arial, sans-serif; background-color: #f4f7f6; margin: 0; padding: 24px;">

  <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #dce5ef; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">

    <div style="background: #092f59; padding: 20px 24px; text-align: center; color: #ffffff;">

      <h2 style="margin: 0; font-size: 20px; font-weight: 800; letter-spacing: -0.5px;">MANDIRI TASPEN</h2>

      <p style="margin: 4px 0 0; font-size: 11px; color: #ffc400; text-transform: uppercase; font-weight: 700;">Absensi Karyawan KCP Cibinong</p>

    </div>

    <div style="padding: 24px;">

      <h3 style="margin-top: 0; color: #172c49; font-size: 16px;">Kode Verifikasi Pendaftaran</h3>

      <p style="color: #55675c; font-size: 13px; line-height: 1.6;">Halo, gunakan kode OTP berikut untuk memverifikasi akun Anda:</p>

      <div style="text-align: center; margin: 24px 0;">

        <span style="display: inline-block; font-size: 32px; font-weight: 800; letter-spacing: 6px; color: #092f59; background: #edf5ff; padding: 12px 28px; border-radius: 10px; border: 1px dashed #227bd8;">' . $emailOtp . '</span>

      </div>

      <p style="color: #64778c; font-size: 12px; margin-bottom: 0;">Kode ini berlaku selama <strong>10 menit</strong>. Jangan berikan kode ini kepada siapa pun demi keamanan akun Anda.</p>

    </div>

    <div style="background: #f8faf9; padding: 12px 24px; border-top: 1px solid #edf1ed; text-align: center; font-size: 11px; color: #879890;">

      © ' . date('Y') . ' PT Bank Mandiri Taspen KCP Cibinong. Sistem Absensi Resmi.

    </div>

  </div>

</body>

</html>';

        // 1. Kirim Email OTP ke Google Gmail pengguna (Google Apps Script atau SMTP)

        $hasGoogleScript = defined('GOOGLE_SCRIPT_URL') && !empty(trim(GOOGLE_SCRIPT_URL));

        $hasSmtp = defined('SMTP_USER') && !empty(trim(SMTP_USER)) && defined('SMTP_PASS') && !empty(trim(SMTP_PASS));

        $emailResult = ['success' => false, 'message' => 'Layanan Gmail belum dikonfigurasi.'];

        if ($hasGoogleScript) {

            $emailResult = sendGoogleScriptEmail($email, $emailOtp, $subject, "Mandiri Taspen KCP Cibinong");

            $emailOk = !empty($emailResult['success']);

            if ($emailOk && !empty($emailResult['script_otp']) && preg_match('/^\d{4,8}$/', (string)$emailResult['script_otp'])) {

                $insStmt->execute([':nomor' => strtolower($email), ':otp' => (int)$emailResult['script_otp'], ':waktu' => $waktu]);

            }

        } elseif ($hasSmtp) {

            $emailResult = sendSmtpEmail($email, $subject, $htmlMessage);

            $emailOk = !empty($emailResult['success']);

        } else {

            $emailResult = [

                'success' => false,

                'provider' => 'none',

                'message' => 'Akun pengirim Google Gmail belum dihubungkan. Masukkan URL Google Apps Script Web App atau Sandi Aplikasi SMTP di konfigurasi (.env).'

            ];

            $emailOk = false;

        }

        // 2. Kirim pesan OTP ke WhatsApp ponsel pengguna (Fonnte / Script WA / SMS)

        $smsResult = sendSmsOtp($phone, $phoneOtp);

        $smsOk = !empty($smsResult['success']);

        if ($smsOk && !empty($smsResult['script_otp']) && preg_match('/^\d{4,8}$/', (string)$smsResult['script_otp'])) {

            $insStmt->execute([':nomor' => $phone, ':otp' => (int)$smsResult['script_otp'], ':waktu' => $waktu]);

        }

        $waOk = $smsOk && in_array(($smsResult['provider'] ?? ''), ['fonnte', 'wa_script'], true);

        $errDetails = [];

        if (!$emailOk) {

            if (!$hasGoogleScript && !$hasSmtp) {

                $errDetails[] = 'Akun Google Gmail pengirim belum dihubungkan (masukkan URL Google Apps Script atau Sandi Aplikasi Gmail di .env)';

            } else {

                $errDetails[] = 'Google Gmail gagal: ' . ($emailResult['message'] ?? 'Gagal mengirim email');

            }

        }

        if (!$smsOk && !$waOk) {

            $fonnteSet = defined('FONNTE_TOKEN') && !empty(trim(FONNTE_TOKEN));

            if (!$fonnteSet) {

                $errDetails[] = 'Layanan WhatsApp/SMS ponsel belum dihubungkan (masukkan Token Fonnte di .env)';

            } else {

                $errDetails[] = 'WhatsApp/Ponsel gagal: ' . ($smsResult['message'] ?? $waResult['message'] ?? 'Gagal mengirim ke ponsel');

            }

        }

        if (!$emailOk && !$smsOk && !$waOk) {

            sendApiResponse([

                'success' => false,

                'message' => 'Gagal mengirim kode OTP. Email: ' . ($emailResult['message'] ?? 'Belum terhubung') . '. WhatsApp: ' . ($smsResult['message'] ?? 'Belum terhubung') . '.',

                'email' => $email,

                'phone' => $phone,

                'email_sent' => false,

                'sms_sent' => false,

                'wa_sent' => false,

                'email_reason' => ($emailResult['message'] ?? 'Layanan Gmail belum dihubungkan'),

                'wa_reason' => ($smsResult['message'] ?? 'Layanan WhatsApp belum dihubungkan'),

                'demo_mode' => false,

                'demo_email_otp' => null,

                'demo_phone_otp' => null,

                'expires_in' => 600

            ], 400);

        }

        $sentNotes = [];

        if ($emailOk) {

            $providerLabel = ($emailResult['provider'] ?? '') === 'google_apps_script' ? ' (Google Apps Script)' : '';

            $sentNotes[] = "kotak masuk Google Gmail (" . htmlspecialchars($email) . "){$providerLabel}";

        }

        if ($smsOk || $waOk) {

            $sentNotes[] = "WhatsApp ponsel (" . htmlspecialchars($phone) . ") via Fonnte";

        }

        $msgText = 'Kode OTP resmi berhasil dikirimkan ke ' . implode(' dan ', $sentNotes) . '. Silakan periksa notifikasi di aplikasi Gmail dan WhatsApp ponsel Anda.';

        if ($emailOk && !$smsOk && !$waOk) {

            $msgText = 'Kode OTP resmi telah dikirim ke kotak masuk Google Gmail (' . htmlspecialchars($email) . ').';

        } elseif (!$emailOk && ($smsOk || $waOk)) {

            $msgText = 'Kode OTP resmi telah dikirim ke WhatsApp ponsel (' . htmlspecialchars($phone) . ').';

        }

        // Respon ke frontend

        sendApiResponse([

            'success' => true,

            'message' => $msgText,

            'email' => $email,

            'phone' => $phone,

            'email_sent' => $emailOk,

            'sms_sent' => $smsOk,

            'wa_sent' => $waOk,

            'wa_reason' => ($smsResult['message'] ?? ''),

            'email_reason' => ($emailResult['message'] ?? ''),

            'expires_in' => 600

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal memproses OTP: ' . $e->getMessage()], 500);

    }

}

// 6. Verifikasi Kode OTP Email & Nomor Handphone

if ($action === 'verify_otp' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true);

    if (!is_array($payload)) {

        $payload = $_POST;

    }

    $email = trim($payload['email'] ?? '');

    $phone = trim($payload['phone'] ?? '');

    $emailOtp = trim($payload['email_otp'] ?? ($payload['otp'] ?? ''));

    $phoneOtp = trim($payload['phone_otp'] ?? '');

    if (!$email || !$emailOtp) {

        sendApiResponse(['success' => false, 'message' => 'Alamat email dan kode OTP email wajib diisi.'], 400);

    }

    try {

        $currentTime = time();

        $validCutoff = $currentTime - 600; // Berlaku 10 menit

        $phone62 = function_exists('formatIndonesianPhone') ? formatIndonesianPhone($phone) : $phone;

        // 1. Validasi OTP Email (Gmail / Apps Script) dari tabel `otp`

        $emailStmt = $pdo->prepare("SELECT id, otp, waktu FROM `otp` WHERE nomor = :email AND waktu >= :validCutoff ORDER BY id DESC LIMIT 1");

        $emailStmt->execute([':email' => strtolower($email), ':validCutoff' => $validCutoff]);

        $emailRecord = $emailStmt->fetch();

        $isEmailOtpValid = false;

        $deleteIds = [];

        if ($emailRecord && (string)$emailRecord['otp'] === (string)$emailOtp) {

            $isEmailOtpValid = true;

            $deleteIds[] = (int)$emailRecord['id'];

        } else {

            // Verifikasi juga ke Google Apps Script (jika Apps Script menghasilkan kode OTP sendiri)

            if (function_exists('verifyGoogleScriptOtp') && defined('GOOGLE_SCRIPT_URL') && !empty(trim(GOOGLE_SCRIPT_URL))) {

                $gasVerify = verifyGoogleScriptOtp($email, $emailOtp);

                if (!empty($gasVerify['success'])) {

                    $isEmailOtpValid = true;

                    if ($emailRecord) $deleteIds[] = (int)$emailRecord['id'];

                }

            }

        }

        // 2. Validasi OTP Nomor Handphone (atau fallback jika dikirim via WhatsApp/Script WA)

        $codeToCheckPhone = !empty($phoneOtp) ? $phoneOtp : $emailOtp;

        $isPhoneOtpValid = false;

        if (!empty($codeToCheckPhone) && !empty($phone)) {

            $phoneStmt = $pdo->prepare("SELECT id, otp, waktu FROM `otp` WHERE (nomor = :phone OR nomor = :phone62) AND waktu >= :validCutoff ORDER BY id DESC LIMIT 1");

            $phoneStmt->execute([':phone' => $phone, ':phone62' => $phone62, ':validCutoff' => $validCutoff]);

            $phoneRecord = $phoneStmt->fetch();

            if ($phoneRecord && (string)$phoneRecord['otp'] === (string)$codeToCheckPhone) {

                $isPhoneOtpValid = true;

                $deleteIds[] = (int)$phoneRecord['id'];

            } elseif (function_exists('verifyWaScriptOtp') && defined('WA_SCRIPT_URL') && !empty(trim(WA_SCRIPT_URL))) {

                $waScriptVerify = verifyWaScriptOtp($phone, $codeToCheckPhone);

                if (!empty($waScriptVerify['success'])) {

                    $isPhoneOtpValid = true;

                    if ($phoneRecord) $deleteIds[] = (int)$phoneRecord['id'];

                }

            }

        }

        if (!$isEmailOtpValid && !$isPhoneOtpValid) {

            sendApiResponse(['success' => false, 'message' => 'Kode OTP salah atau telah kedaluwarsa. Periksa kembali notifikasi Email atau WhatsApp Anda.'], 400);

        }

        // Hapus kode OTP yang telah berhasil diverifikasi dari tabel `otp`

        if (!empty($deleteIds)) {

            $deleteIds = array_values(array_unique($deleteIds));

            $placeholders = implode(',', array_fill(0, count($deleteIds), '?'));

            $delStmt = $pdo->prepare("DELETE FROM `otp` WHERE id IN ($placeholders)");

            $delStmt->execute($deleteIds);

        }

        sendApiResponse([

            'success' => true,

            'message' => 'Verifikasi kode OTP Email berhasil!',

            'email' => $email,

            'phone' => $phone

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal verifikasi OTP: ' . $e->getMessage()], 500);

    }

}

// 6B. Kirim Kode OTP ke WhatsApp (Fonnte) untuk Verifikasi / Ubah Nomor HP

if ($action === 'send_phone_otp' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' || ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true) ?: $_POST;

    if (empty($payload)) {

        $payload = $_GET;

    }

    $phone = trim($payload['phone'] ?? '');
    $reqEmail = strtolower(trim($payload['email'] ?? ''));
    $channel = strtolower(trim($payload['channel'] ?? 'whatsapp'));
    $allowEmailFallback = !isset($payload['allow_email_fallback']) || $payload['allow_email_fallback'] !== false;
    $userId = trim($payload['user_id'] ?? '');

    $targetEmail = $reqEmail;
    if ($userId || $phone) {
        $uStmt = $pdo->prepare("SELECT phone, email FROM `users` WHERE id = :id OR phone = :phone LIMIT 1");
        $uStmt->execute([':id' => $userId, ':phone' => $phone]);
        $uRow = $uStmt->fetch();
        if (!$phone && !empty($uRow['phone'])) {
            $phone = trim((string)$uRow['phone']);
        }
        if (!$targetEmail && !empty($uRow['email'])) {
            $targetEmail = strtolower(trim((string)$uRow['email']));
        }
    }

    $hasValidEmail = !empty($targetEmail) && filter_var($targetEmail, FILTER_VALIDATE_EMAIL);
    if (!$phone && !($channel === 'email' && $hasValidEmail)) {
        sendApiResponse(['success' => false, 'message' => 'Nomor WhatsApp wajib diisi.'], 400);
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `otp` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `nomor` VARCHAR(100) NOT NULL,
            `otp` INT(4) NOT NULL,
            `waktu` INT(20) NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_nomor` (`nomor`),
            KEY `idx_waktu` (`waktu`)
        ) ENGINE = InnoDB DEFAULT CHARSET=utf8mb4;");

        $phoneOtp = sprintf('%06d', mt_rand(100000, 999999));
        $waktu = time();
        $phone62 = ($phone && function_exists('formatIndonesianPhone')) ? formatIndonesianPhone($phone) : $phone;

        $delOld = $pdo->prepare("DELETE FROM `otp` WHERE nomor = :phone OR nomor = :phone62 OR nomor = :email OR waktu < :expiredCutoff");
        $delOld->execute([
            ':phone' => $phone ?: '__none__',
            ':phone62' => $phone62 ?: '__none__',
            ':email' => $hasValidEmail ? $targetEmail : '__none__',
            ':expiredCutoff' => ($waktu - 600)
        ]);

        $insStmt = $pdo->prepare("INSERT INTO `otp` (nomor, otp, waktu) VALUES (:nomor, :otp, :waktu)");
        if ($phone) {
            $insStmt->execute([':nomor' => $phone, ':otp' => (int)$phoneOtp, ':waktu' => $waktu]);
        }
        if ($hasValidEmail) {
            $insStmt->execute([':nomor' => $targetEmail, ':otp' => (int)$phoneOtp, ':waktu' => $waktu]);
        }

        if ($channel === 'email') {
            if (!$hasValidEmail) {
                sendApiResponse(['success' => false, 'message' => 'Alamat email akun belum terdaftar untuk menerima kode OTP.'], 400);
            }
            $mailRes = function_exists('sendGmailOtp')
                ? sendGmailOtp($targetEmail, $phoneOtp, 'Kode OTP Verifikasi Nomor WhatsApp - Mandiri Taspen KCP Cibinong')
                : ['success' => false, 'message' => 'Layanan email belum siap.'];
            if (empty($mailRes['success'])) {
                sendApiResponse(['success' => false, 'message' => 'Gagal mengirim kode OTP ke email: ' . ($mailRes['message'] ?? ''), 'email_sent' => false], 500);
            }
            sendApiResponse([
                'success' => true,
                'message' => 'Kode OTP verifikasi resmi telah dikirim ke Email (' . htmlspecialchars($targetEmail) . ').',
                'wa_sent' => false,
                'email_sent' => true,
                'email_fallback_sent' => true,
                'fallback_email' => $targetEmail,
                'phone' => $phone,
                'expires_in' => 600
            ]);
        }

        $waResult = function_exists('sendWhatsAppOtp') ? sendWhatsAppOtp($phone, $phoneOtp) : ['success' => false, 'message' => 'Layanan WhatsApp belum siap.'];
        $isSent = !empty($waResult['success']);

        if (!$isSent) {
            if ($allowEmailFallback && $hasValidEmail && function_exists('sendGmailOtp')) {
                $fbMail = sendGmailOtp($targetEmail, $phoneOtp, 'Kode OTP Verifikasi Nomor WhatsApp - Mandiri Taspen KCP Cibinong');
                if (!empty($fbMail['success'])) {
                    sendApiResponse([
                        'success' => true,
                        'message' => 'Layanan WhatsApp sedang sibuk/terputus. Kode OTP otomatis dikirimkan ke Email terdaftar Anda (' . htmlspecialchars($targetEmail) . ').',
                        'wa_sent' => false,
                        'email_sent' => true,
                        'email_fallback_sent' => true,
                        'fallback_email' => $targetEmail,
                        'provider' => 'google_apps_script_fallback',
                        'phone' => $phone,
                        'expires_in' => 600
                    ]);
                }
            }
            sendApiResponse([
                'success' => false,
                'message' => $waResult['message'] ?? 'Gagal mengirimkan kode OTP ke WhatsApp.',
                'wa_sent' => false,
                'device_disconnected' => !empty($waResult['device_disconnected']),
                'phone' => $phone
            ], 400);
        }

        if (!empty($waResult['script_otp']) && preg_match('/^\d{4,8}$/', (string)$waResult['script_otp'])) {

            $insStmt->execute([':nomor' => $phone, ':otp' => (int)$waResult['script_otp'], ':waktu' => $waktu]);

        }

        sendApiResponse([

            'success' => true,

            'message' => $waResult['message'] ?? ('Kode OTP resmi telah dikirim ke nomor WhatsApp ' . htmlspecialchars($phone) . '.'),

            'wa_sent' => true,

            'provider' => $waResult['provider'] ?? 'fonnte',

            'phone' => $phone,

            'expires_in' => 600

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal memproses OTP telepon: ' . $e->getMessage()], 500);

    }

}

// 6C. Verifikasi Kode OTP Nomor WhatsApp (Fonnte)

if ($action === 'verify_phone_otp' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true) ?: $_POST;

    $phone = trim($payload['phone'] ?? '');
    $email = strtolower(trim($payload['email'] ?? ''));
    $otp = trim($payload['otp'] ?? '');
    $userId = trim($payload['user_id'] ?? '');

    if ((!$phone && !$email) || !$otp) {
        sendApiResponse(['success' => false, 'message' => 'Nomor ponsel dan kode OTP wajib diisi.'], 400);
    }

    try {
        $currentTime = time();
        $validCutoff = $currentTime - 600;
        $phone62 = ($phone && function_exists('formatIndonesianPhone')) ? formatIndonesianPhone($phone) : $phone;
        if (!$email && ($userId || $phone)) {
            $uStmt = $pdo->prepare("SELECT email FROM `users` WHERE id = :id OR phone = :phone LIMIT 1");
            $uStmt->execute([':id' => $userId, ':phone' => $phone]);
            $email = strtolower(trim((string)($uStmt->fetchColumn() ?: '')));
        }

        $phoneStmt = $pdo->prepare("SELECT id, otp, waktu FROM `otp` WHERE (nomor = :phone OR nomor = :phone62 OR nomor = :email) AND waktu >= :validCutoff ORDER BY id DESC LIMIT 1");
        $phoneStmt->execute([
            ':phone' => $phone ?: '__none__',
            ':phone62' => $phone62 ?: '__none__',
            ':email' => $email ?: '__none__',
            ':validCutoff' => $validCutoff
        ]);

        $phoneRecord = $phoneStmt->fetch();

        $isPhoneValid = false;

        if ($phoneRecord && (string)$phoneRecord['otp'] === (string)$otp) {

            $isPhoneValid = true;

            $delStmt = $pdo->prepare("DELETE FROM `otp` WHERE id = :id");

            $delStmt->execute([':id' => (int)$phoneRecord['id']]);

        } elseif (function_exists('verifyWaScriptOtp') && defined('WA_SCRIPT_URL') && !empty(trim(WA_SCRIPT_URL))) {

            $waVer = verifyWaScriptOtp($phone, $otp);

            if (!empty($waVer['success'])) {

                $isPhoneValid = true;

                if ($phoneRecord) {

                    $delStmt = $pdo->prepare("DELETE FROM `otp` WHERE id = :id");

                    $delStmt->execute([':id' => (int)$phoneRecord['id']]);

                }

            }

        }

        if (!$isPhoneValid) {

            sendApiResponse(['success' => false, 'message' => 'Kode OTP salah atau telah kedaluwarsa. Silakan periksa pesan WhatsApp Anda.'], 400);

        }

        if (!empty($userId)) {

            $upd = $pdo->prepare("UPDATE `users` SET `is_phone_verified` = 1 WHERE `id` = :id");

            $upd->execute([':id' => $userId]);

        }

        sendApiResponse([

            'success' => true,

            'message' => 'Kode OTP WhatsApp berhasil diverifikasi!',

            'phone' => $phone

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal verifikasi OTP: ' . $e->getMessage()], 500);

    }

}

// 6D. Update Nomor Telepon Baru ke Database MySQL (Langkah 2 setelah lolos OTP)

if ($action === 'update_phone' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true) ?: $_POST;

    $userId = trim($payload['user_id'] ?? '');

    $newPhone = trim($payload['new_phone'] ?? '');

    if (!$userId || !$newPhone) {

        sendApiResponse(['success' => false, 'message' => 'ID pengguna dan nomor baru wajib diisi.'], 400);

    }

    try {

        $upd = $pdo->prepare("UPDATE `users` SET `phone` = :phone, `is_phone_verified` = 1 WHERE `id` = :id");

        $upd->execute([':phone' => $newPhone, ':id' => $userId]);

        sendApiResponse([

            'success' => true,

            'message' => 'Nomor ponsel berhasil diperbarui ke nomor baru dan terverifikasi di database!',

            'phone' => $newPhone

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal memperbarui nomor: ' . $e->getMessage()], 500);

    }

}

// 6D-2. Update 1 Akun Pengguna Secara Spesifik & Atomik (NIP, No WA, Nama, Jabatan, Role, dll)

if (($action === 'update_user' || $action === 'update_profile') && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true) ?: $_POST;

    $userId = trim($payload['user_id'] ?? ($payload['id'] ?? ''));

    $email = strtolower(trim($payload['email'] ?? ''));

    if (!$userId && !$email) {

        sendApiResponse(['success' => false, 'message' => 'User ID atau Email wajib diisi.'], 400);

    }

    try {

        $stmt = null;

        if (!empty($userId)) {

            $stmt = $pdo->prepare("SELECT * FROM `users` WHERE `id` = :id LIMIT 1");

            $stmt->execute([':id' => $userId]);

        }

        $targetUser = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;

        if (!$targetUser && !empty($email)) {

            $stmt = $pdo->prepare("SELECT * FROM `users` WHERE LOWER(`email`) = :email LIMIT 1");

            $stmt->execute([':email' => $email]);

            $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);

        }

        if (!$targetUser) {

            sendApiResponse(['success' => false, 'message' => 'Akun pengguna tidak ditemukan di database.'], 404);

        }

        $targetId = $targetUser['id'];

        $fields = [];

        $params = [':target_id' => $targetId];

        // 1. NIP

        if (array_key_exists('nip', $payload)) {

            $val = trim((string)$payload['nip']);

            $fields[] = "`nip` = :nip";

            $params[':nip'] = ($val !== '') ? $val : null;

        }

        // 2. Nomor WhatsApp / Ponsel

        if (array_key_exists('phone', $payload)) {

            $val = trim((string)$payload['phone']);

            if ($val !== '') {

                $fields[] = "`phone` = :phone";

                $fields[] = "`is_phone_verified` = 1";

                $params[':phone'] = $val;

            }

        }

        // 3. Nama Lengkap

        if (array_key_exists('full_name', $payload) || array_key_exists('name', $payload)) {

            $val = trim((string)($payload['full_name'] ?? $payload['name']));

            if ($val !== '') {

                $fields[] = "`full_name` = :full_name";

                $params[':full_name'] = $val;

            }

        }

        // 4. Email

        if (array_key_exists('new_email', $payload) || (array_key_exists('email', $payload) && !empty($payload['email']) && strtolower(trim($payload['email'])) !== strtolower($targetUser['email']))) {

            $newEmail = strtolower(trim($payload['new_email'] ?? $payload['email']));

            if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {

                sendApiResponse(['success' => false, 'message' => 'Format email tidak valid.'], 400);

            }

            $chk = $pdo->prepare("SELECT id FROM `users` WHERE LOWER(`email`) = :chk_email AND `id` != :target_id LIMIT 1");

            $chk->execute([':chk_email' => $newEmail, ':target_id' => $targetId]);

            if ($chk->fetch()) {

                sendApiResponse(['success' => false, 'message' => 'Alamat email sudah digunakan oleh pengguna lain.'], 409);

            }

            $fields[] = "`email` = :email";

            $params[':email'] = $newEmail;

        }

        // 5. Spesialisasi / Jabatan

        if (array_key_exists('specialization', $payload) || array_key_exists('jabatan', $payload)) {

            $val = trim((string)($payload['specialization'] ?? $payload['jabatan']));

            $fields[] = "`specialization` = :spec";

            $params[':spec'] = ($val !== '') ? $val : null;

        }

        // 6. Role / Hak Akses

        if (array_key_exists('role', $payload)) {

            $val = trim((string)$payload['role']);

            if (in_array($val, ['karyawan', 'kepala_cabang'])) {

                $fields[] = "`role` = :role";

                $params[':role'] = $val;

            }

        }

        // 7. Jenis Kelamin

        if (array_key_exists('gender', $payload)) {

            $val = trim((string)$payload['gender']);

            $fields[] = "`gender` = :gender";

            $params[':gender'] = ($val !== '') ? $val : null;

        }

        // 8. Domisili

        if (array_key_exists('domicile', $payload)) {

            $val = trim((string)$payload['domicile']);

            $fields[] = "`domicile` = :domicile";

            $params[':domicile'] = ($val !== '') ? $val : null;

        }

        // 9. Tanggal Lahir

        if (array_key_exists('birth_date', $payload)) {

            $val = trim((string)$payload['birth_date']);

            $fields[] = "`birth_date` = :birth_date";

            $params[':birth_date'] = ($val !== '') ? $val : null;

        }

        // 10. Institusi / Unit Kerja

        if (array_key_exists('institution', $payload)) {

            $val = trim((string)$payload['institution']);

            $fields[] = "`institution` = :institution";

            $params[':institution'] = ($val !== '') ? $val : null;

        }

        // 11. Avatar Foto Profil (mendukung unggah baru maupun penghapusan foto ke NULL)

        if (array_key_exists('avatar', $payload)) {

            $avVal = $payload['avatar'];

            $fields[] = "`avatar` = :avatar";

            $params[':avatar'] = (!empty($avVal) && is_string($avVal)) ? $avVal : null;

        }

        if (!empty($fields)) {

            $sql = "UPDATE `users` SET " . implode(", ", $fields) . " WHERE `id` = :target_id";

            $upd = $pdo->prepare($sql);

            $upd->execute($params);

        }

        $refStmt = $pdo->prepare("SELECT id, username, full_name, nip, email, phone, avatar, gender, domicile, birth_date, specialization, end_of_tenure, institution, is_phone_verified, is_email_verified, role FROM `users` WHERE `id` = :id LIMIT 1");

        $refStmt->execute([':id' => $targetId]);

        $updatedUser = $refStmt->fetch(PDO::FETCH_ASSOC);

        sendApiResponse([

            'success' => true,

            'message' => 'Data profil pengguna (NIP, No WA & identitas) berhasil diperbarui di database.',

            'user' => $updatedUser

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal memperbarui data pengguna: ' . $e->getMessage()], 500);

    }

}

// 6E. Kirim Kode OTP ke Alamat Email Baru untuk Verifikasi Perubahan Email

if ($action === 'send_change_email_otp' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' || ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true) ?: $_POST;

    if (empty($payload)) $payload = $_GET;

    $newEmail = strtolower(trim($payload['new_email'] ?? ($payload['email'] ?? '')));

    $userId = trim($payload['user_id'] ?? '');

    if (!$newEmail || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {

        sendApiResponse(['success' => false, 'message' => 'Format alamat email baru tidak valid.'], 400);

    }

    try {

        if (!empty($userId)) {

            $chk = $pdo->prepare("SELECT COUNT(*) FROM `users` WHERE LOWER(email) = :email AND id != :id");

            $chk->execute([':email' => $newEmail, ':id' => $userId]);

            if ((int)$chk->fetchColumn() > 0) {

                sendApiResponse(['success' => false, 'message' => 'Alamat email sudah digunakan oleh akun lain.'], 409);

            }

        }

        $emailOtp = sprintf('%06d', mt_rand(100000, 999999));

        $waktu = time();

        $delOld = $pdo->prepare("DELETE FROM `otp` WHERE nomor = :email OR waktu < :expiredCutoff");

        $delOld->execute([

            ':email' => $newEmail,

            ':expiredCutoff' => ($waktu - 600)

        ]);

        $ins = $pdo->prepare("INSERT INTO `otp` (nomor, otp, waktu) VALUES (:nomor, :otp, :waktu)");

        $ins->execute([

            ':nomor' => $newEmail,

            ':otp' => (int)$emailOtp,

            ':waktu' => $waktu

        ]);

        $subject = "Kode OTP Verifikasi Perubahan Email - Mandiri Taspen KCP Cibinong";

        $htmlMessage = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;padding:20px;background:#f4f7f6;">

        <div style="max-width:500px;margin:0 auto;background:#fff;border-radius:10px;padding:24px;border:1px solid #dce5ef;">

        <h3 style="color:#092f59;">Verifikasi Perubahan Alamat Email</h3>

        <p style="color:#555;">Gunakan kode OTP berikut untuk mengonfirmasi perubahan alamat email Anda di sistem absensi Mandiri Taspen:</p>

        <div style="text-align:center;margin:20px 0;"><span style="font-size:30px;font-weight:800;letter-spacing:6px;color:#092f59;background:#edf5ff;padding:10px 24px;border-radius:8px;">' . $emailOtp . '</span></div>

        <p style="font-size:12px;color:#888;">Kode berlaku selama 10 menit. Jangan bagikan kepada siapa pun.</p>

        </div></body></html>';

        $hasGoogleScript = defined('GOOGLE_SCRIPT_URL') && !empty(trim(GOOGLE_SCRIPT_URL));

        $hasSmtp = defined('SMTP_USER') && !empty(trim(SMTP_USER)) && defined('SMTP_PASS') && !empty(trim(SMTP_PASS));

        $emailSent = false;

        $providerMsg = '';

        if ($hasGoogleScript) {

            $res = sendGoogleScriptEmail($newEmail, $emailOtp, $subject, "Mandiri Taspen KCP Cibinong");

            $emailSent = !empty($res['success']);

            $providerMsg = $res['message'] ?? '';

            if ($emailSent && !empty($res['script_otp']) && preg_match('/^\d{4,8}$/', (string)$res['script_otp'])) {

                $ins->execute([':nomor' => $newEmail, ':otp' => (int)$res['script_otp'], ':waktu' => $waktu]);

            }

        } elseif ($hasSmtp) {

            $res = sendSmtpEmail($newEmail, $subject, $htmlMessage);

            $emailSent = !empty($res['success']);

            $providerMsg = $res['message'] ?? '';

        } else {

            $providerMsg = 'Layanan pengiriman email resmi belum dikonfigurasi di file .env.';

        }

        if (!$emailSent) {

            sendApiResponse([

                'success' => false,

                'message' => 'Gagal mengirim kode OTP ke email resmi: ' . ($providerMsg ?: 'Layanan pengiriman email tidak dapat dihubungi.'),

                'email' => $newEmail,

                'email_sent' => false

            ], 500);

        }

        $msg = "Kode OTP verifikasi resmi telah dikirimkan ke {$newEmail}. Silakan periksa Kotak Masuk atau folder Spam email Anda.";

        sendApiResponse([

            'success' => true,

            'message' => $msg,

            'email' => $newEmail,

            'email_sent' => true,

            'expires_in' => 600

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal mengirim OTP email: ' . $e->getMessage()], 500);

    }

}

// 6F. Verifikasi Kode OTP Email Baru & Simpan ke Database

if ($action === 'verify_change_email_otp' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true) ?: $_POST;

    $newEmail = strtolower(trim($payload['new_email'] ?? ($payload['email'] ?? '')));

    $otp = trim($payload['otp'] ?? '');

    $userId = trim($payload['user_id'] ?? '');

    if (!$newEmail || !$otp) {

        sendApiResponse(['success' => false, 'message' => 'Alamat email baru dan kode OTP wajib diisi.'], 400);

    }

    try {

        $currentTime = time();

        $validCutoff = $currentTime - 600;

        $stmt = $pdo->prepare("SELECT id, otp FROM `otp` WHERE nomor = :email AND waktu >= :validCutoff ORDER BY id DESC LIMIT 1");

        $stmt->execute([':email' => $newEmail, ':validCutoff' => $validCutoff]);

        $record = $stmt->fetch();

        $isVerified = false;

        if ($record && (string)$record['otp'] === (string)$otp) {

            $isVerified = true;

            $del = $pdo->prepare("DELETE FROM `otp` WHERE id = :id");

            $del->execute([':id' => (int)$record['id']]);

        } else {

            $gasVerify = verifyGoogleScriptOtp($newEmail, $otp);

            if (!empty($gasVerify['success'])) {

                $isVerified = true;

                if ($record) {

                    $del = $pdo->prepare("DELETE FROM `otp` WHERE id = :id");

                    $del->execute([':id' => (int)$record['id']]);

                }

            }

        }

        if (!$isVerified) {

            sendApiResponse(['success' => false, 'message' => 'Kode OTP salah atau telah kedaluwarsa. Silakan periksa kembali email Anda.'], 400);

        }

        if (!empty($userId)) {

            $upd = $pdo->prepare("UPDATE `users` SET `email` = :email, `is_email_verified` = 1 WHERE `id` = :id");

            $upd->execute([':email' => $newEmail, ':id' => $userId]);

        }

        sendApiResponse([

            'success' => true,

            'message' => 'Verifikasi kode OTP berhasil! Alamat email baru telah diperbarui dan diverifikasi.',

            'email' => $newEmail

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal verifikasi OTP email: ' . $e->getMessage()], 500);

    }

}

// 6G. Kirim Kode OTP Pemulihan Password (Lupa Password) ke Email & WhatsApp Fonnte

if ($action === 'send_forgot_password_otp' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' || ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true) ?: $_POST;

    if (empty($payload)) $payload = $_GET;

    $method = strtolower(trim($payload['method'] ?? ''));

    $email = strtolower(trim($payload['email'] ?? ''));

    $phone = trim($payload['phone'] ?? '');

    // Tentukan channel pengiriman: jika method email atau hanya email yang diisi, kirim ke email saja

    if ($method === 'email' || (!empty($email) && empty($phone))) {

        $method = 'email';

        $phone = ''; // Jangan kirim ke nomor WhatsApp

    } elseif ($method === 'whatsapp' || $method === 'phone' || (!empty($phone) && empty($email))) {

        $method = 'whatsapp';

        $email = ''; // Jangan kirim ke email

    }

    if ($method === 'email' && !$email) {

        sendApiResponse(['success' => false, 'message' => 'Alamat email aktif wajib diisi.'], 400);

    }

    if ($method === 'whatsapp' && !$phone) {

        sendApiResponse(['success' => false, 'message' => 'Nomor WhatsApp aktif wajib diisi.'], 400);

    }

    if (!$email && !$phone) {

        sendApiResponse(['success' => false, 'message' => 'Alamat email atau nomor WhatsApp aktif wajib diisi.'], 400);

    }

    try {

        $otpCode = sprintf('%06d', mt_rand(100000, 999999));

        $waktu = time();

        $phone62 = function_exists('formatIndonesianPhone') ? formatIndonesianPhone($phone) : $phone;

        // Bersihkan OTP lama sesuai kontak yang dipilih

        if (!empty($email)) {

            $delOld = $pdo->prepare("DELETE FROM `otp` WHERE nomor = :email OR waktu < :expiredCutoff");

            $delOld->execute([':email' => $email, ':expiredCutoff' => ($waktu - 600)]);

            $ins = $pdo->prepare("INSERT INTO `otp` (nomor, otp, waktu) VALUES (:nomor, :otp, :waktu)");

            $ins->execute([':nomor' => $email, ':otp' => (int)$otpCode, ':waktu' => $waktu]);

        }

        if (!empty($phone)) {

            $delOld = $pdo->prepare("DELETE FROM `otp` WHERE nomor = :phone OR nomor = :phone62 OR waktu < :expiredCutoff");

            $delOld->execute([':phone' => $phone, ':phone62' => $phone62, ':expiredCutoff' => ($waktu - 600)]);

            $ins = $pdo->prepare("INSERT INTO `otp` (nomor, otp, waktu) VALUES (:nomor, :otp, :waktu)");

            $ins->execute([':nomor' => $phone, ':otp' => (int)$otpCode, ':waktu' => $waktu]);

        }

        $hasGoogleScript = defined('GOOGLE_SCRIPT_URL') && !empty(trim(GOOGLE_SCRIPT_URL));

        $hasSmtp = defined('SMTP_USER') && !empty(trim(SMTP_USER)) && defined('SMTP_PASS') && !empty(trim(SMTP_PASS));

        $emailSent = false;

        // Kirim hanya jika dipilih metode Email

        if ($method === 'email' && !empty($email) && ($hasGoogleScript || $hasSmtp)) {

            $subject = "Kode OTP Pemulihan Password Akun - Mandiri Taspen KCP Cibinong";

            $htmlMsg = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;padding:20px;background:#f4f7f6;">

            <div style="max-width:500px;margin:0 auto;background:#fff;border-radius:10px;padding:24px;border:1px solid #dce5ef;">

            <h3 style="color:#092f59;">Pemulihan Kata Sandi Akun</h3>

            <p style="color:#555;">Gunakan kode OTP berikut untuk mengatur ulang kata sandi akun absensi Mandiri Taspen Anda:</p>

            <div style="text-align:center;margin:20px 0;"><span style="font-size:30px;font-weight:800;letter-spacing:6px;color:#092f59;background:#edf5ff;padding:10px 24px;border-radius:8px;">' . $otpCode . '</span></div>

            <p style="font-size:12px;color:#888;">Kode berlaku selama 10 menit. Jangan bagikan kepada siapa pun.</p>

            </div></body></html>';

            if ($hasGoogleScript) {

                $eRes = sendGoogleScriptEmail($email, $otpCode, $subject, "Mandiri Taspen KCP Cibinong");

                $emailSent = !empty($eRes['success']);

                if ($emailSent && !empty($eRes['script_otp']) && preg_match('/^\d{4,8}$/', (string)$eRes['script_otp'])) {

                    $ins->execute([':nomor' => $email, ':otp' => (int)$eRes['script_otp'], ':waktu' => $waktu]);

                }

            } elseif ($hasSmtp) {

                $eRes = sendSmtpEmail($email, $subject, $htmlMsg);

                $emailSent = !empty($eRes['success']);

            }

        }

        $waSent = false;

        // Kirim hanya jika dipilih metode WhatsApp

        if ($method === 'whatsapp' && !empty($phone) && function_exists('sendWhatsAppOtp')) {

            $waRes = sendWhatsAppOtp($phone, $otpCode);

            $waSent = !empty($waRes['success']);

            if ($waSent && !empty($waRes['script_otp']) && preg_match('/^\d{4,8}$/', (string)$waRes['script_otp'])) {

                $ins->execute([':nomor' => $phone, ':otp' => (int)$waRes['script_otp'], ':waktu' => $waktu]);

            }

        }

        if ($method === 'email') {

            if (!$emailSent) {

                sendApiResponse([

                    'success' => false,

                    'message' => 'Gagal mengirimkan kode OTP ke email: ' . ($eRes['message'] ?? 'Layanan pengiriman email tidak merespon.'),

                    'email' => $email,

                    'email_sent' => false

                ], 500);

            }

            $msg = "Kode OTP pemulihan resmi telah dikirim ke Email ({$email}). Silakan periksa kotak masuk atau spam email Anda.";

        } else {

            if (!$waSent) {

                sendApiResponse([

                    'success' => false,

                    'message' => 'Gagal mengirimkan kode OTP WhatsApp: ' . ($waRes['message'] ?? 'Layanan WhatsApp Fonnte tidak merespon.'),

                    'phone' => $phone,

                    'wa_sent' => false

                ], 500);

            }

            $msg = "Kode OTP pemulihan resmi telah dikirim ke nomor WhatsApp ({$phone}). Silakan periksa pesan Anda.";

        }

        sendApiResponse([

            'success' => true,

            'message' => $msg,

            'method' => $method,

            'email' => $email,

            'phone' => $phone,

            'email_sent' => $emailSent,

            'wa_sent' => $waSent,

            'expires_in' => 600

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal memproses OTP lupa password: ' . $e->getMessage()], 500);

    }

}

// 6H. Verifikasi Kode OTP Lupa Password

if ($action === 'verify_forgot_password_otp' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true) ?: $_POST;

    $email = strtolower(trim($payload['email'] ?? ''));

    $phone = trim($payload['phone'] ?? '');

    $otp = trim($payload['otp'] ?? '');

    if ((!$email && !$phone) || !$otp) {

        sendApiResponse(['success' => false, 'message' => 'Email/No HP dan kode OTP wajib diisi.'], 400);

    }

    try {

        $currentTime = time();

        $validCutoff = $currentTime - 600;

        $phone62 = function_exists('formatIndonesianPhone') ? formatIndonesianPhone($phone) : $phone;

        $stmt = $pdo->prepare("SELECT id, otp, nomor FROM `otp` WHERE (nomor = :email OR nomor = :phone OR nomor = :phone62) AND waktu >= :validCutoff ORDER BY id DESC LIMIT 1");

        $stmt->execute([':email' => $email, ':phone' => $phone, ':phone62' => $phone62, ':validCutoff' => $validCutoff]);

        $record = $stmt->fetch();

        $isForgotValid = false;

        if ($record && (string)$record['otp'] === (string)$otp) {

            $isForgotValid = true;

            $del = $pdo->prepare("DELETE FROM `otp` WHERE id = :id");

            $del->execute([':id' => (int)$record['id']]);

        } else {

            if (!empty($email) && function_exists('verifyGoogleScriptOtp') && defined('GOOGLE_SCRIPT_URL') && !empty(trim(GOOGLE_SCRIPT_URL))) {

                $gasVerify = verifyGoogleScriptOtp($email, $otp);

                if (!empty($gasVerify['success'])) {

                    $isForgotValid = true;

                }

            }

            if (!$isForgotValid && !empty($phone) && function_exists('verifyWaScriptOtp') && defined('WA_SCRIPT_URL') && !empty(trim(WA_SCRIPT_URL))) {

                $waVerify = verifyWaScriptOtp($phone, $otp);

                if (!empty($waVerify['success'])) {

                    $isForgotValid = true;

                }

            }

            if ($isForgotValid && $record) {

                $del = $pdo->prepare("DELETE FROM `otp` WHERE id = :id");

                $del->execute([':id' => (int)$record['id']]);

            }

        }

        if (!$isForgotValid) {

            sendApiResponse(['success' => false, 'message' => 'Kode OTP salah atau telah kedaluwarsa. Periksa kembali WhatsApp atau Email Anda.'], 400);

        }

        $targetUser = null;

        if (!empty($email)) {

            $chk = $pdo->prepare("SELECT id, email, phone FROM `users` WHERE LOWER(email) = :email LIMIT 1");

            $chk->execute([':email' => $email]);

            $targetUser = $chk->fetch();

        }

        if (!$targetUser && !empty($phone)) {

            $chk = $pdo->prepare("SELECT id, email, phone FROM `users` WHERE phone = :phone OR phone = :phone62 LIMIT 1");

            $chk->execute([':phone' => $phone, ':phone62' => $phone62]);

            $targetUser = $chk->fetch();

        }

        sendApiResponse([

            'success' => true,

            'message' => 'Kode OTP berhasil diverifikasi! Silakan masukkan kata sandi baru Anda.',

            'user_id' => $targetUser ? $targetUser['id'] : null,

            'email' => $targetUser ? $targetUser['email'] : $email,

            'phone' => $targetUser ? $targetUser['phone'] : $phone

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal verifikasi OTP: ' . $e->getMessage()], 500);

    }

}

// 6I. Simpan Kata Sandi Baru setelah Verifikasi OTP Pemulihan

if ($action === 'reset_password_with_otp' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true) ?: $_POST;

    $userId = trim($payload['user_id'] ?? ($payload['id'] ?? ''));

    $email = strtolower(trim($payload['email'] ?? ''));

    $phone = trim($payload['phone'] ?? '');

    $salt = trim($payload['password_salt'] ?? '');

    $hash = trim($payload['password_hash'] ?? '');

    $plainPass = trim($payload['password'] ?? '');

    if ((!$userId && !$email && !$phone) || (empty($hash) && empty($plainPass))) {

        sendApiResponse(['success' => false, 'message' => 'Data reset password tidak lengkap.'], 400);

    }

    try {

        $phone62 = function_exists('formatIndonesianPhone') ? formatIndonesianPhone($phone) : $phone;

        if (empty($hash) && !empty($plainPass)) {

            $salt = bin2hex(random_bytes(16));

            $hash = hash_pbkdf2("sha256", $plainPass, $salt, 100000, 64);

        }

        // Cari ID user spesifik secara ketat agar TIDAK PERNAH mengubah password akun lain

        $targetId = null;

        if (!empty($userId)) {

            $chk = $pdo->prepare("SELECT id FROM `users` WHERE id = :id LIMIT 1");

            $chk->execute([':id' => $userId]);

            $targetId = $chk->fetchColumn();

        }

        if (!$targetId && !empty($email)) {

            $chk = $pdo->prepare("SELECT id FROM `users` WHERE LOWER(email) = :email LIMIT 1");

            $chk->execute([':email' => $email]);

            $targetId = $chk->fetchColumn();

        }

        if (!$targetId && !empty($phone)) {

            $chk = $pdo->prepare("SELECT id FROM `users` WHERE phone = :phone OR phone = :phone62 LIMIT 1");

            $chk->execute([':phone' => $phone, ':phone62' => $phone62]);

            $targetId = $chk->fetchColumn();

        }

        if (!$targetId) {

            sendApiResponse(['success' => false, 'message' => 'Akun pengguna untuk pemulihan kata sandi tidak ditemukan di database.'], 404);

        }

        $upd = $pdo->prepare("UPDATE `users` SET `password_salt` = :salt, `password_hash` = :hash WHERE `id` = :target_id LIMIT 1");

        $upd->execute([

            ':salt' => $salt,

            ':hash' => $hash,

            ':target_id' => $targetId

        ]);

        sendApiResponse([

            'success' => true,

            'password_salt' => $salt,

            'password_hash' => $hash,

            'message' => 'Kata sandi baru berhasil disimpan di database! Silakan login kembali dengan password baru.'

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal menyimpan password baru: ' . $e->getMessage()], 500);

    }

}

// 6J. Perbarui Kata Sandi Akun secara Langsung (Administrator / Karyawan)

if ($action === 'update_password' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true) ?: $_POST;

    $userId = trim($payload['user_id'] ?? ($payload['id'] ?? ''));

    $email = strtolower(trim($payload['email'] ?? ''));

    $salt = trim($payload['password_salt'] ?? '');

    $hash = trim($payload['password_hash'] ?? '');

    if ((!$userId && !$email) || empty($salt) || empty($hash)) {

        sendApiResponse(['success' => false, 'message' => 'Data pembaruan kata sandi tidak lengkap.'], 400);

    }

    try {

        $userRow = null;

        if (!empty($userId)) {

            $stmt = $pdo->prepare("SELECT id, email, password_salt, password_hash FROM `users` WHERE id = :id LIMIT 1");

            $stmt->execute([':id' => $userId]);

            $userRow = $stmt->fetch();

        }

        if (!$userRow && !empty($email)) {

            $stmt = $pdo->prepare("SELECT id, email, password_salt, password_hash FROM `users` WHERE LOWER(email) = :email LIMIT 1");

            $stmt->execute([':email' => $email]);

            $userRow = $stmt->fetch();

        }

        if (!$userRow) {

            sendApiResponse(['success' => false, 'message' => 'Akun pengguna tidak ditemukan di database.'], 404);

        }

        $upd = $pdo->prepare("UPDATE `users` SET `password_salt` = :salt, `password_hash` = :hash WHERE `id` = :target_id");

        $upd->execute([

            ':salt' => $salt,

            ':hash' => $hash,

            ':target_id' => $userRow['id']

        ]);

        sendApiResponse([

            'success' => true,

            'user_id' => $userRow['id'],

            'email' => $userRow['email'],

            'password_salt' => $salt,

            'password_hash' => $hash,

            'message' => 'Kata sandi baru berhasil diperbarui secara permanen di database.'

        ]);

    } catch (Throwable $e) {

        sendApiResponse(['success' => false, 'message' => 'Gagal memperbarui kata sandi: ' . $e->getMessage()], 500);

    }

}

// 7. Ambil Status Konfigurasi Pengirim OTP (Gmail & WhatsApp Fonnte)

if ($action === 'get_otp_config_status') {

    $hasGoogleScript = defined('GOOGLE_SCRIPT_URL') && !empty(trim(GOOGLE_SCRIPT_URL));

    $hasSmtpUser = defined('SMTP_USER') && !empty(trim(SMTP_USER));

    $hasSmtpPass = defined('SMTP_PASS') && !empty(trim(SMTP_PASS));

    $rawFonnte = defined('FONNTE_TOKEN') && !empty(trim(FONNTE_TOKEN))

        ? trim(FONNTE_TOKEN)

        : (defined('WA_API_TOKEN') ? trim(WA_API_TOKEN) : '');

    $hasFonnte = !empty($rawFonnte);

    $maskedFonnte = '';

    if ($hasFonnte) {

        $maskedFonnte = strlen($rawFonnte) > 8

            ? (substr($rawFonnte, 0, 4) . '****' . substr($rawFonnte, -4))

            : '****';

    }

    $waScriptUrl = defined('WA_SCRIPT_URL') ? trim(WA_SCRIPT_URL) : '';

    $hasWaScript = !empty($waScriptUrl);

    $hasSmsKey = defined('SMS_API_KEY') && !empty(trim(SMS_API_KEY));

    $hasTwilioSid = defined('TWILIO_ACCOUNT_SID') && !empty(trim(TWILIO_ACCOUNT_SID));

    $resp = [

        'success' => true,

        'gmail_configured' => ($hasGoogleScript || ($hasSmtpUser && $hasSmtpPass)),

        'gmail_method' => defined('GMAIL_METHOD') ? GMAIL_METHOD : ($hasGoogleScript ? 'google_script' : 'smtp'),

        'google_script_url' => defined('GOOGLE_SCRIPT_URL') ? GOOGLE_SCRIPT_URL : '',

        'google_script_configured' => $hasGoogleScript,

        'gmail_user' => $hasSmtpUser ? (substr(SMTP_USER, 0, 3) . '***@' . (explode('@', SMTP_USER)[1] ?? 'gmail.com')) : '',

        'raw_smtp_user' => $hasSmtpUser ? SMTP_USER : '',

        'smtp_host' => defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com',

        'smtp_port' => defined('SMTP_PORT') ? (string)SMTP_PORT : '587',

        'smtp_secure' => defined('SMTP_SECURE') ? SMTP_SECURE : 'tls',

        'sms_configured' => ($hasFonnte || $hasWaScript || $hasSmsKey || $hasTwilioSid),

        'sms_provider' => defined('SMS_PROVIDER') ? SMS_PROVIDER : 'fonnte',

        'fonnte_configured' => $hasFonnte,

        'fonnte_token' => $maskedFonnte,

        'wa_token' => $maskedFonnte,

        'wa_script_url' => $waScriptUrl,

        'wa_script_configured' => $hasWaScript,

        'zenziva_userkey' => defined('ZENZIVA_USERKEY') ? ZENZIVA_USERKEY : '',

        'twilio_account_sid' => defined('TWILIO_ACCOUNT_SID') ? TWILIO_ACCOUNT_SID : '',

        'twilio_phone_number' => defined('TWILIO_PHONE_NUMBER') ? TWILIO_PHONE_NUMBER : ''

    ];

    if (!empty($_GET['check_device']) && $hasFonnte && function_exists('checkFonnteDeviceStatus')) {

        $resp['fonnte_device'] = checkFonnteDeviceStatus($rawFonnte);

    }

    sendApiResponse($resp);

}

// 8. Simpan Kredensial Pengirim Google Gmail (Apps Script/SMTP) & WhatsApp Fonnte Langsung ke .env

if ($action === 'save_otp_config' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {

    $raw = file_get_contents('php://input');

    $payload = json_decode($raw, true) ?: $_POST;

    $googleScriptUrl = trim($payload['google_script_url'] ?? (defined('GOOGLE_SCRIPT_URL') ? GOOGLE_SCRIPT_URL : ''));

    $gmailMethod = trim($payload['gmail_method'] ?? (!empty($googleScriptUrl) ? 'google_script' : 'smtp'));

    $smtpHost = trim($payload['smtp_host'] ?? 'smtp.gmail.com');

    $smtpPort = trim($payload['smtp_port'] ?? '587');

    $smtpSecure = trim($payload['smtp_secure'] ?? ($smtpPort === '465' ? 'ssl' : 'tls'));

    $smtpUser = trim($payload['smtp_user'] ?? '');

    $smtpPass = trim(str_replace(' ', '', $payload['smtp_pass'] ?? ''));

    if (strpos($smtpPass, '****') !== false && defined('SMTP_PASS')) {

        $smtpPass = SMTP_PASS;

    }

    $smsProvider = strtolower(trim($payload['sms_provider'] ?? 'fonnte'));

    $submittedFonnte = trim($payload['fonnte_token'] ?? $payload['wa_api_token'] ?? $payload['sms_api_key'] ?? '');
    $prevFonnte = defined('FONNTE_TOKEN') ? trim(FONNTE_TOKEN) : (defined('WA_API_TOKEN') ? trim(WA_API_TOKEN) : '');
    if ($submittedFonnte === '' || strpos($submittedFonnte, '****') !== false) {
        $fonnteToken = !empty($payload['clear_fonnte_token']) ? '' : $prevFonnte;
    } else {
        $fonnteToken = $submittedFonnte;
    }

    $waScriptUrl = trim($payload['wa_script_url'] ?? (defined('WA_SCRIPT_URL') ? WA_SCRIPT_URL : ''));

    $zenzivaUser = trim($payload['zenziva_userkey'] ?? ($smsProvider === 'zenziva' ? ($payload['sms_api_key'] ?? '') : ''));

    $zenzivaPass = trim($payload['zenziva_passkey'] ?? ($smsProvider === 'zenziva' ? ($payload['sms_api_secret'] ?? '') : ''));

    $twilioSid = trim($payload['twilio_account_sid'] ?? ($smsProvider === 'twilio' ? ($payload['sms_api_key'] ?? '') : ''));

    $twilioAuth = trim($payload['twilio_auth_token'] ?? ($smsProvider === 'twilio' ? ($payload['sms_api_secret'] ?? '') : ''));

    $twilioPhone = trim($payload['twilio_phone_number'] ?? '');

    $envContent = "# ==============================================================================\n"

        . "# KONFIGURASI RESMI PENGIRIM OTP - MANDIRI TASPEN KCP CIBINONG\n"

        . "# ==============================================================================\n\n"

        . "# ------------------------------------------------------------------------------\n"

        . "# 1. PENGIRIMAN EMAIL GMAIL (GOOGLE APPS SCRIPT WEB APP & SMTP)\n"

        . "# ------------------------------------------------------------------------------\n"

        . "# A. Google Apps Script Web App (Rekomendasi Utama: Tanpa 2FA App Password)\n"

        . "GOOGLE_SCRIPT_URL={$googleScriptUrl}\n"

        . "GMAIL_METHOD={$gmailMethod}\n\n"

        . "# B. Google Gmail SMTP Resmi (Alternatif)\n"

        . "SMTP_ENABLED=true\n"

        . "SMTP_HOST={$smtpHost}\n"

        . "SMTP_PORT={$smtpPort}\n"

        . "SMTP_SECURE={$smtpSecure}\n"

        . "SMTP_USER={$smtpUser}\n"

        . "SMTP_PASS={$smtpPass}\n"

        . "SMTP_FROM_NAME=\"Mandiri Taspen KCP Cibinong\"\n\n"

        . "# ------------------------------------------------------------------------------\n"

        . "# 2. PENGIRIMAN PESAN WHATSAPP & SMS KE NOMOR PONSEL (FONNTE GATEWAY)\n"

        . "# ------------------------------------------------------------------------------\n"

        . "SMS_ENABLED=true\n"

        . "SMS_PROVIDER={$smsProvider}\n\n"

        . "# A. WhatsApp Gateway Fonnte (Scan QR di https://fonnte.com)\n"

        . "FONNTE_TOKEN={$fonnteToken}\n"

        . "WA_API_TOKEN={$fonnteToken}\n"

        . "WA_SCRIPT_URL={$waScriptUrl}\n\n"

        . "# B. SMS GSM Zenziva (https://zenziva.net)\n"

        . "ZENZIVA_USERKEY={$zenzivaUser}\n"

        . "ZENZIVA_PASSKEY={$zenzivaPass}\n\n"

        . "# C. Twilio SMS Gateway (https://twilio.com)\n"

        . "TWILIO_ACCOUNT_SID={$twilioSid}\n"

        . "TWILIO_AUTH_TOKEN={$twilioAuth}\n"

        . "TWILIO_PHONE_NUMBER={$twilioPhone}\n\n"

        . "# ------------------------------------------------------------------------------\n"

        . "# 3. PENGATURAN KEDALUWARSA KODE OTP (MENIT)\n"

        . "# ------------------------------------------------------------------------------\n"

        . "OTP_EXPIRATION_MINUTES=10\n";

    $written = @file_put_contents(__DIR__ . DIRECTORY_SEPARATOR . '.env', $envContent);

    if ($written === false) {

        sendApiResponse(['success' => false, 'message' => 'Gagal menulis file konfigurasi .env. Periksa izin folder.'], 500);

    }

    sendApiResponse([

        'success' => true,

        'message' => 'Pengaturan kredensial .env berhasil disimpan! Sistem sekarang siap mengirimkan kode OTP ke Gmail & WhatsApp.',

        'gmail_configured' => (!empty($googleScriptUrl) || (!empty($smtpUser) && !empty($smtpPass))),

        'sms_configured' => (!empty($fonnteToken) || !empty($waScriptUrl) || !empty($zenzivaUser) || !empty($twilioSid)),

        'wa_script_configured' => !empty($waScriptUrl)

    ]);

}

// 9. Tes Koneksi Pengiriman Email Google (Google Apps Script atau SMTP)

if ($action === 'test_gmail_connection') {

    $overrideScript = trim((string)($_GET['google_script_url'] ?? $_POST['google_script_url'] ?? ($parsed['google_script_url'] ?? '')));

    $resolvedScript = !empty($overrideScript) ? $overrideScript : (defined('GOOGLE_SCRIPT_URL') ? trim(GOOGLE_SCRIPT_URL) : '');

    $hasGoogleScript = !empty($resolvedScript);

    $hasSmtp = defined('SMTP_USER') && !empty(trim(SMTP_USER)) && defined('SMTP_PASS') && !empty(trim(SMTP_PASS));

    if (!$hasGoogleScript && !$hasSmtp) {

        sendApiResponse(['success' => false, 'message' => 'URL Google Apps Script atau Kredensial SMTP belum diisi.'], 400);

    }

    $testTarget = !empty($_GET['email']) ? trim($_GET['email']) : (!empty($_POST['email']) ? trim($_POST['email']) : (!empty($parsed['email']) ? trim($parsed['email']) : ''));

    if (empty($testTarget)) {

        $testTarget = defined('SMTP_USER') && !empty(SMTP_USER) ? SMTP_USER : '';

    }

    if (empty($testTarget)) {

        sendApiResponse(['success' => false, 'message' => 'Masukkan email tujuan pengujian (parameter ?email=anda@gmail.com).'], 400);

    }

    if ($hasGoogleScript) {

        $testResult = sendGoogleScriptEmail($testTarget, "889900", "Tes Koneksi Google Apps Script - Absensi Mandiri Taspen", "Mandiri Taspen KCP Cibinong", $resolvedScript);

    } else {

        $testResult = sendSmtpEmail($testTarget, "Tes Koneksi Google Gmail Absensi", "<h3>Koneksi Google Gmail Berhasil!</h3><p>Server absensi Mandiri Taspen berhasil terhubung ke Google Gmail resmi.</p>");

    }

    sendApiResponse($testResult, $testResult['success'] ? 200 : 400);

}

// 10. Tes Koneksi Pengiriman WhatsApp Fonnte / Script WA

if ($action === 'test_wa_connection') {

    $overrideToken = trim((string)($_GET['fonnte_token'] ?? $_POST['fonnte_token'] ?? ($parsed['fonnte_token'] ?? '')));

    if (strpos($overrideToken, '****') !== false) $overrideToken = '';

    $overrideWaScript = trim((string)($_GET['wa_script_url'] ?? $_POST['wa_script_url'] ?? ($parsed['wa_script_url'] ?? '')));

    $fonnteToken = !empty($overrideToken) ? $overrideToken : (defined('FONNTE_TOKEN') ? trim(FONNTE_TOKEN) : '');

    $waScriptUrl = !empty($overrideWaScript) ? $overrideWaScript : (defined('WA_SCRIPT_URL') ? trim(WA_SCRIPT_URL) : '');

    if (empty($fonnteToken) && empty($waScriptUrl)) {

        sendApiResponse(['success' => false, 'message' => 'Token Fonnte WhatsApp atau URL Script WA belum diisi di konfigurasi (.env).'], 400);

    }

    $testPhone = !empty($_GET['phone']) ? trim($_GET['phone']) : (!empty($_POST['phone']) ? trim($_POST['phone']) : (!empty($parsed['phone']) ? trim($parsed['phone']) : ''));

    if (empty($testPhone)) {

        sendApiResponse(['success' => false, 'message' => 'Masukkan nomor WhatsApp tujuan pengujian (contoh: ?phone=081234567890).'], 400);

    }

    $testResult = testFonnteConnection($testPhone, $fonnteToken, $waScriptUrl);

    sendApiResponse($testResult, $testResult['success'] ? 200 : 400);

}

// 11. Reverse Geocode (Konversi Koordinat GPS ke Nama Tempat / Alamat Resmi)

if ($action === 'reverse_geocode') {

    $lat = isset($_GET['lat']) ? (float)$_GET['lat'] : (isset($_POST['lat']) ? (float)$_POST['lat'] : (isset($parsed['lat']) ? (float)$parsed['lat'] : 0.0));

    $lng = isset($_GET['lng']) ? (float)$_GET['lng'] : (isset($_POST['lng']) ? (float)$_POST['lng'] : (isset($_GET['lon']) ? (float)$_GET['lon'] : (isset($parsed['lng']) ? (float)$parsed['lng'] : 0.0)));

    if (!$lat && !$lng) {

        sendApiResponse(['success' => false, 'message' => 'Koordinat lat/lng tidak valid.'], 400);

    }

    // Koordinat Kantor KCP Cibinong: -6.471597, 106.862024

    $officeLat = -6.471597;

    $officeLng = 106.862024;

    $earthRadius = 6371000;

    $dLat = deg2rad($lat - $officeLat);

    $dLng = deg2rad($lng - $officeLng);

    $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($officeLat)) * cos(deg2rad($lat)) * sin($dLng / 2) * sin($dLng / 2);

    $dist = 2 * $earthRadius * asin(sqrt($a));

    if ($dist <= 150) {

        sendApiResponse([

            'success' => true,

            'is_office' => true,

            'name' => 'Bank Mandiri Taspen KCP Cibinong',

            'address' => 'Jl. Raya Mayor Oking, Cirimekar, Cibinong, Kab. Bogor',

            'distance' => round($dist)

        ]);

    }

    $resultName = '';

    $resultAddress = '';

    $fetchHttp = function($url, $timeout = 4) {

        if (function_exists('curl_init')) {

            $ch = curl_init($url);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) MandiriTaspenApp/1.0');

            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);

            $res = curl_exec($ch);

            curl_close($ch);

            if ($res) return $res;

        }

        $ctx = stream_context_create([

            'http' => [

                'timeout' => $timeout,

                'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) MandiriTaspenApp/1.0\r\nAccept-Language: id\r\n"

            ],

            'ssl' => [

                'verify_peer' => false,

                'verify_peer_name' => false

            ]

        ]);

        return @file_get_contents($url, false, $ctx);

    };

    // 1. Coba via Nominatim OpenStreetMap (sangat detail di Indonesia, ada nama jalan)

    $nomUrl = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$lat}&lon={$lng}&zoom=18&addressdetails=1";

    $rawNom = $fetchHttp($nomUrl, 4);

    if ($rawNom) {

        $dataNom = json_decode($rawNom, true);

        if (!empty($dataNom['address'])) {

            $addr = $dataNom['address'];

            $road = $addr['road'] ?? ($addr['building'] ?? ($addr['amenity'] ?? ''));

            $sub = $addr['suburb'] ?? ($addr['village'] ?? ($addr['neighbourhood'] ?? ''));

            $city = $addr['city_district'] ?? ($addr['city'] ?? ($addr['town'] ?? ''));

            $parts = array_filter([$road, $sub]);

            if (!empty($parts)) {

                $resultName = implode(', ', $parts);

                $resultAddress = implode(', ', array_filter([$road, $sub, $city]));

            } else if (!empty($sub)) {

                $resultName = $city ? "{$sub}, {$city}" : $sub;

                $resultAddress = $resultName;

            }

        }

    }

    // 2. Fallback BigDataCloud API

    if (empty($resultName)) {

        $bdcUrl = "https://api.bigdatacloud.net/data/reverse-geocode-client?latitude={$lat}&longitude={$lng}&localityLanguage=id";

        $rawBdc = $fetchHttp($bdcUrl, 4);

        if ($rawBdc) {

            $data = json_decode($rawBdc, true);

            if ($data) {

                $locality = $data['locality'] ?? ($data['city'] ?? '');

                $admin = $data['localityInfo']['administrative'] ?? [];

                $subdistrict = '';

                $city = $data['city'] ?? '';

                $province = $data['principalSubdivision'] ?? '';

                foreach ($admin as $adm) {

                    if (($adm['adminLevel'] ?? 0) === 6 && empty($subdistrict)) {

                        $subdistrict = $adm['name'] ?? '';

                    }

                    if (($adm['adminLevel'] ?? 0) === 5 && empty($city)) {

                        $city = $adm['name'] ?? '';

                    }

                }

                $parts = array_filter(array_unique([$subdistrict ?: $locality, $city, $province]));

                if (!empty($parts)) {

                    $resultName = implode(', ', array_slice($parts, 0, 2));

                    $resultAddress = implode(', ', $parts);

                }

            }

        }

    }

    if (empty($resultName)) {

        $distKm = round($dist / 1000, 1);

        $resultName = "Lokasi Terdeteksi (±{$distKm} km dari KCP Cibinong)";

        $resultAddress = "Di luar area kantor KCP Cibinong (Jarak ±{$distKm} km)";

    }

    sendApiResponse([

        'success' => true,

        'is_office' => false,

        'name' => $resultName,

        'address' => $resultAddress,

        'distance' => round($dist)

    ]);

}

// 10. Pengumuman Operasional & Acara Resmi Cabang (Add/Upload File & Publikasi)
if ($action === 'save_announcement' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {
    try {
        ensureAnnouncementsTable($pdo);
        $isMultipart = !empty($_POST) || !empty($_FILES);
        $payload = $isMultipart ? $_POST : (is_array($parsed) ? $parsed : []);

        $id = trim((string)($payload['id'] ?? ''));
        if ($id === '') {
            $id = 'ann-' . date('YmdHis') . '-' . bin2hex(random_bytes(4));
        }

        $title = trim((string)($payload['title'] ?? ''));
        $letterNumber = trim((string)($payload['letter_number'] ?? ($payload['letterNumber'] ?? '')));
        $category = trim((string)($payload['category'] ?? 'Pengumuman Operasional'));
        $eventDateRaw = trim((string)($payload['event_date'] ?? ($payload['eventDate'] ?? '')));
        $eventDate = ($eventDateRaw !== '' && strtotime($eventDateRaw) !== false) ? date('Y-m-d', strtotime($eventDateRaw)) : null;
        $content = trim((string)($payload['content'] ?? ''));
        $createdBy = trim((string)($payload['created_by'] ?? ($payload['createdBy'] ?? 'Administrator Cabang')));
        $isActive = isset($payload['is_active']) ? ((int)$payload['is_active'] ? 1 : 0) : 1;

        if ($title === '' && empty($_FILES['attachment']['name'])) {
            sendApiResponse(['success' => false, 'message' => 'Judul pengumuman atau file lampiran wajib diisi.'], 400);
        }

        // Ambil metadata file lama jika memperbarui pengumuman yang sama
        $existingStmt = $pdo->prepare("SELECT file_name, file_path, file_mime, file_size FROM `announcements` WHERE `id` = ? LIMIT 1");
        $existingStmt->execute([$id]);
        $existing = $existingStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $fileName = $existing['file_name'] ?? null;
        $filePath = $existing['file_path'] ?? null;
        $fileMime = $existing['file_mime'] ?? null;
        $fileSize = (int)($existing['file_size'] ?? 0);

        if (!empty($_FILES['attachment']) && ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upErr = (int)($_FILES['attachment']['error'] ?? UPLOAD_ERR_OK);
            if ($upErr !== UPLOAD_ERR_OK) {
                sendApiResponse(['success' => false, 'message' => 'Gagal mengunggah file lampiran (kode error ' . $upErr . ').'], 400);
            }
            $origName = (string)($_FILES['attachment']['name'] ?? 'lampiran');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $allowedExt = ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'];
            if (!in_array($ext, $allowedExt, true)) {
                sendApiResponse(['success' => false, 'message' => 'Format file tidak diizinkan. Gunakan PDF, Gambar (PNG/JPG/WebP), Office (DOCX/XLSX/PPTX), TXT, atau CSV.'], 400);
            }
            $upSize = (int)($_FILES['attachment']['size'] ?? 0);
            if ($upSize > 15 * 1024 * 1024) {
                sendApiResponse(['success' => false, 'message' => 'Ukuran file melebihi batas maksimal 15 MB.'], 400);
            }

            $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'announcements';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                sendApiResponse(['success' => false, 'message' => 'Gagal membuat folder uploads/announcements di server.'], 500);
            }

            $safeBase = preg_replace('/[^a-zA-Z0-9._-]+/', '_', pathinfo($origName, PATHINFO_FILENAME));
            $safeBase = trim($safeBase, '_') ?: 'dokumen';
            $storedName = date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '_' . substr($safeBase, 0, 60) . '.' . $ext;
            $destPath = $uploadDir . DIRECTORY_SEPARATOR . $storedName;

            if (!move_uploaded_file($_FILES['attachment']['tmp_name'], $destPath)) {
                sendApiResponse(['success' => false, 'message' => 'Gagal menyimpan file lampiran ke penyimpanan server.'], 500);
            }

            // Hapus file lampiran lama jika diganti
            if (!empty($existing['file_path'])) {
                $oldReal = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $existing['file_path']));
                $baseReal = realpath($uploadDir);
                if ($oldReal && $baseReal && strpos($oldReal, $baseReal) === 0 && is_file($oldReal)) {
                    @unlink($oldReal);
                }
            }

            $fileName = $origName;
            $filePath = 'uploads/announcements/' . $storedName;
            $fileMime = $_FILES['attachment']['type'] ?: 'application/octet-stream';
            $fileSize = $upSize;
            if ($title === '') {
                $title = pathinfo($origName, PATHINFO_FILENAME);
            }
        } elseif (!empty($payload['remove_attachment'])) {
            if (!empty($existing['file_path'])) {
                $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'announcements';
                $oldReal = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $existing['file_path']));
                $baseReal = realpath($uploadDir);
                if ($oldReal && $baseReal && strpos($oldReal, $baseReal) === 0 && is_file($oldReal)) {
                    @unlink($oldReal);
                }
            }
            $fileName = null;
            $filePath = null;
            $fileMime = null;
            $fileSize = 0;
        }

        $stmt = $pdo->prepare("
            INSERT INTO `announcements` (id, title, letter_number, category, event_date, content, file_name, file_path, file_mime, file_size, created_by, is_active)
            VALUES (:id, :title, :letter_number, :category, :event_date, :content, :file_name, :file_path, :file_mime, :file_size, :created_by, :is_active)
            ON DUPLICATE KEY UPDATE
                title = VALUES(title),
                letter_number = VALUES(letter_number),
                category = VALUES(category),
                event_date = VALUES(event_date),
                content = VALUES(content),
                file_name = VALUES(file_name),
                file_path = VALUES(file_path),
                file_mime = VALUES(file_mime),
                file_size = VALUES(file_size),
                is_active = VALUES(is_active)
        ");
        $stmt->execute([
            ':id' => $id,
            ':title' => $title,
            ':letter_number' => $letterNumber ?: null,
            ':category' => $category ?: 'Pengumuman Operasional',
            ':event_date' => $eventDate,
            ':content' => $content,
            ':file_name' => $fileName,
            ':file_path' => $filePath,
            ':file_mime' => $fileMime,
            ':file_size' => $fileSize,
            ':created_by' => $createdBy,
            ':is_active' => $isActive,
        ]);

        $sel = $pdo->prepare("SELECT * FROM `announcements` WHERE `id` = ? LIMIT 1");
        $sel->execute([$id]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);

        sendApiResponse([
            'success' => true,
            'message' => 'Pengumuman & file lampiran cabang berhasil dipublikasikan.',
            'announcement' => $row ? formatAnnouncementRow($row) : null,
        ]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => 'Gagal menyimpan pengumuman: ' . $e->getMessage()], 500);
    }
}

if ($action === 'toggle_announcement' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {
    try {
        ensureAnnouncementsTable($pdo);
        $payload = is_array($parsed) ? $parsed : $_POST;
        $id = trim((string)($payload['id'] ?? ''));
        $isActive = !empty($payload['is_active']) ? 1 : 0;
        if ($id === '') sendApiResponse(['success' => false, 'message' => 'ID pengumuman diperlukan.'], 400);
        $stmt = $pdo->prepare("UPDATE `announcements` SET `is_active` = ? WHERE `id` = ?");
        $stmt->execute([$isActive, $id]);
        sendApiResponse(['success' => true, 'message' => 'Status tampil pengumuman berhasil diperbarui.']);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

if ($action === 'delete_announcement' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {
    try {
        ensureAnnouncementsTable($pdo);
        $payload = is_array($parsed) ? $parsed : $_POST;
        $id = trim((string)($payload['id'] ?? ''));
        if ($id === '') sendApiResponse(['success' => false, 'message' => 'ID pengumuman diperlukan.'], 400);

        $sel = $pdo->prepare("SELECT file_path FROM `announcements` WHERE `id` = ? LIMIT 1");
        $sel->execute([$id]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);
        try { autoSaveSystemArchives($pdo, __DIR__, 'sebelum_hapus_pengumuman', true); } catch (Throwable $e) {}

        if ($row && !empty($row['file_path'])) {
            $uploadDir = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'announcements');
            $targetFile = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $row['file_path']));
            if ($uploadDir && $targetFile && strpos($targetFile, $uploadDir) === 0 && is_file($targetFile)) {
                $archiveFilesDir = __DIR__ . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . 'archived_files';
                if (!is_dir($archiveFilesDir)) @mkdir($archiveFilesDir, 0755, true);
                @copy($targetFile, $archiveFilesDir . DIRECTORY_SEPARATOR . basename($targetFile));
                @unlink($targetFile);
            }
        }
        $del = $pdo->prepare("DELETE FROM `announcements` WHERE `id` = ?");
        $del->execute([$id]);
        sendApiResponse(['success' => true, 'message' => 'Pengumuman dipindahkan ke arsip cadangan dan dihapus dari daftar aktif.']);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

// 11. Arsip Bulanan & Riwayat Data Lama (Bulan Lalu / Terdahulu + Folder rekap_bulanan/)
if ($action === 'list_monthly_archives') {
    try {
        $meta = listMonthlyArchiveMeta($pdo, __DIR__);
        sendApiResponse([
            'success' => true,
            'months' => $meta['months'],
            'rekapFiles' => $meta['rekapFiles'],
        ]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

if ($action === 'get_monthly_archive') {
    try {
        $month = trim((string)($_GET['month'] ?? ($parsed['month'] ?? 'all')));
        $startDate = trim((string)($_GET['start_date'] ?? ($parsed['start_date'] ?? '')));
        $endDate = trim((string)($_GET['end_date'] ?? ($parsed['end_date'] ?? '')));

        $merged = getMergedDatasetWithRekap($pdo, __DIR__);
        $matchDate = function(string $dStr, string $dEnd = '') use ($month, $startDate, $endDate): bool {
            if ($startDate !== '' || $endDate !== '') {
                $target = substr($dStr, 0, 10);
                if ($target === '') return false;
                if ($startDate !== '' && $target < $startDate) return false;
                if ($endDate !== '' && $target > $endDate) return false;
                return true;
            }
            if ($month === '' || $month === 'all') return true;
            if (str_starts_with($dStr, $month)) return true;
            if ($dEnd !== '' && str_starts_with($dEnd, $month)) return true;
            return false;
        };

        $att = array_values(array_filter($merged['attendance'], fn($r) => $matchDate((string)($r['date'] ?? ''))));
        $leaves = array_values(array_filter($merged['leaves'], fn($r) => $matchDate((string)($r['startDate'] ?? $r['date'] ?? ''), (string)($r['endDate'] ?? ''))));
        $perms = array_values(array_filter($merged['permissions'], fn($r) => $matchDate((string)($r['date'] ?? ''))));

        sendApiResponse([
            'success' => true,
            'month' => $month,
            'accounts' => $merged['accounts'],
            'attendance' => $att,
            'leaves' => $leaves,
            'permissions' => $perms,
            'rekapFiles' => $merged['rekapFiles'],
        ]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

// 12. Pusat Backup & Pemulihan Data (Format Portabel Tanpa App & Restore Penuh)
if ($action === 'list_backups') {
    try {
        $backupDir = __DIR__ . DIRECTORY_SEPARATOR . 'backups';
        $files = [];
        if (is_dir($backupDir)) {
            $scanned = scandir($backupDir);
            if ($scanned) {
                foreach ($scanned as $item) {
                    if ($item === '.' || $item === '..') continue;
                    if (!preg_match('/^[a-zA-Z0-9._-]+\.(json|html|sql)$/i', $item)) continue;
                    $full = $backupDir . DIRECTORY_SEPARATOR . $item;
                    if (!is_file($full)) continue;
                    $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
                    $files[] = [
                        'filename' => $item,
                        'url' => 'backups/' . $item,
                        'format' => strtoupper($ext),
                        'size' => filesize($full),
                        'createdAt' => date('c', filemtime($full)),
                    ];
                }
            }
        }
        usort($files, fn($a, $b) => strcmp($b['createdAt'], $a['createdAt']));
        sendApiResponse(['success' => true, 'files' => $files]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

if ($action === 'create_backup') {
    try {
        $backupDir = __DIR__ . DIRECTORY_SEPARATOR . 'backups';
        if (!is_dir($backupDir) && !mkdir($backupDir, 0755, true) && !is_dir($backupDir)) {
            sendApiResponse(['success' => false, 'message' => 'Gagal membuat folder backups/ di server.'], 500);
        }
        $stamp = date('Ymd_His');
        $bundle = buildFullBackupBundle($pdo, __DIR__);

        $jsonFile = "backup_sinergo_{$stamp}.json";
        $htmlFile = "arsip_mandiri_sinergo_{$stamp}.html";
        $sqlFile = "backup_db_sinergo_{$stamp}.sql";

        file_put_contents($backupDir . DIRECTORY_SEPARATOR . $jsonFile, json_encode($bundle, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        file_put_contents($backupDir . DIRECTORY_SEPARATOR . $htmlFile, buildStandaloneHtmlArchive($bundle));
        file_put_contents($backupDir . DIRECTORY_SEPARATOR . $sqlFile, buildSqlBackupContent($pdo));

        sendApiResponse([
            'success' => true,
            'message' => 'Snapshot backup 3 format (JSON Restore, Arsip HTML Offline Tanpa App, & Database SQL) berhasil dibuat.',
            'stamp' => $stamp,
            'files' => [
                ['filename' => $jsonFile, 'url' => 'backups/' . $jsonFile, 'format' => 'JSON'],
                ['filename' => $htmlFile, 'url' => 'backups/' . $htmlFile, 'format' => 'HTML'],
                ['filename' => $sqlFile, 'url' => 'backups/' . $sqlFile, 'format' => 'SQL'],
            ],
            'counts' => $bundle['metadata']['counts'],
        ]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => 'Gagal membuat backup: ' . $e->getMessage()], 500);
    }
}

if ($action === 'download_backup_format') {
    try {
        $fmt = strtolower(trim((string)($_GET['format'] ?? 'html')));
        $stamp = date('Ymd_His');
        $bundle = buildFullBackupBundle($pdo, __DIR__);

        if (ob_get_length()) ob_clean();
        if ($fmt === 'sql') {
            $content = buildSqlBackupContent($pdo);
            header('Content-Type: application/sql; charset=utf-8');
            header("Content-Disposition: attachment; filename=\"backup_db_sinergo_{$stamp}.sql\"");
            echo $content;
            exit;
        }
        if ($fmt === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            header("Content-Disposition: attachment; filename=\"backup_sinergo_{$stamp}.json\"");
            echo json_encode($bundle, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;
        }
        $html = buildStandaloneHtmlArchive($bundle);
        header('Content-Type: text/html; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"arsip_mandiri_sinergo_{$stamp}.html\"");
        echo $html;
        exit;
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

if ($action === 'delete_backup_file' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {
    try {
        $payload = is_array($parsed) ? $parsed : $_POST;
        $fn = basename((string)($payload['filename'] ?? ''));
        if (!preg_match('/^[a-zA-Z0-9._-]+\.(json|html|sql)$/i', $fn)) {
            sendApiResponse(['success' => false, 'message' => 'Nama file backup tidak valid.'], 400);
        }
        $target = __DIR__ . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . $fn;
        if (is_file($target)) @unlink($target);
        sendApiResponse(['success' => true, 'message' => "File backup {$fn} dihapus dari server."]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

if ($action === 'restore_backup' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {
    try {
        $payload = is_array($parsed) ? $parsed : $_POST;
        $mode = ($payload['mode'] ?? 'merge') === 'replace_all' ? 'replace_all' : 'merge';
        $bundle = null;

        if (!empty($payload['filename'])) {
            $fn = basename((string)$payload['filename']);
            if (!preg_match('/^[a-zA-Z0-9._-]+\.json$/i', $fn)) {
                sendApiResponse(['success' => false, 'message' => 'Hanya file snapshot .json yang dapat dipulihkan langsung ke aplikasi.'], 400);
            }
            $path = __DIR__ . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . $fn;
            if (!is_file($path)) {
                sendApiResponse(['success' => false, 'message' => 'File backup tidak ditemukan di folder server backups/.'], 404);
            }
            $bundle = json_decode((string)file_get_contents($path), true);
        } elseif (!empty($payload['backup']) && is_array($payload['backup'])) {
            $bundle = $payload['backup'];
        } elseif (is_array($payload) && (isset($payload['attendance']) || isset($payload['accounts']) || isset($payload['leaves']))) {
            $bundle = $payload;
        }

        if (!is_array($bundle)) {
            sendApiResponse(['success' => false, 'message' => 'Format payload backup JSON tidak valid.'], 400);
        }

        $counts = restoreBackupDataset($pdo, $bundle, $mode);
        sendApiResponse([
            'success' => true,
            'message' => 'Pemulihan data backup berhasil dijalankan ke database MySQL.',
            'restored' => $counts,
            'mode' => $mode,
        ]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => 'Gagal memulihkan backup: ' . $e->getMessage()], 500);
    }
}

// 13. Kebijakan Operasional & Batasan Lembur Cabang
if ($action === 'get_branch_policy') {
    try {
        autoCloseExpiredOvertime($pdo);
        sendApiResponse(['success' => true, 'policy' => fetchBranchPolicy($pdo)]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

if ($action === 'save_branch_policy' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {
    try {
        $payload = is_array($parsed) ? $parsed : $_POST;
        $updated = saveBranchPolicy($pdo, is_array($payload) ? $payload : []);
        sendApiResponse([
            'success' => true,
            'message' => 'Kebijakan operasional dan batasan lembur cabang berhasil disimpan ke database.',
            'policy' => $updated,
        ]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => 'Gagal menyimpan kebijakan: ' . $e->getMessage()], 500);
    }
}

// 14. Daftar & Pemulihan Arsipan Otomatis (Database & Excel CSV)
if ($action === 'list_auto_archives') {
    try {
        sendApiResponse([
            'success' => true,
            'archives' => listAutoArchives($pdo, __DIR__),
        ]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

if ($action === 'trigger_auto_archive') {
    try {
        $res = autoSaveSystemArchives($pdo, __DIR__, 'arsip_manual', true);
        sendApiResponse([
            'success' => true,
            'message' => 'Arsip cadangan database dan Excel (.csv) berhasil diperbarui.',
            'result' => $res,
        ]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

if ($action === 'delete_auto_archive' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {
    try {
        ensureArchiveBackupsTable($pdo);
        $payload = is_array($parsed) ? $parsed : $_POST;
        $id = (int)($payload['archive_id'] ?? ($_GET['id'] ?? 0));
        if ($id <= 0) {
            sendApiResponse(['success' => false, 'message' => 'ID arsip cadangan tidak valid.'], 400);
        }
        $stmt = $pdo->prepare("DELETE FROM `archive_backups` WHERE `id` = ?");
        $stmt->execute([$id]);
        if ($stmt->rowCount() <= 0) {
            sendApiResponse(['success' => false, 'message' => 'Arsip cadangan tidak ditemukan atau sudah terhapus.'], 404);
        }
        sendApiResponse([
            'success' => true,
            'deletedId' => $id,
            'archives' => listAutoArchives($pdo, __DIR__),
            'message' => 'Arsip cadangan berhasil dihapus dari database.',
        ]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

if ($action === 'cleanup_auto_archives' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {
    try {
        $stats = cleanupAutoArchivesPhp($pdo, __DIR__);
        $msg = $stats['deletedTotal'] > 0
            ? sprintf('Berhasil menghapus %d arsip cadangan (Kosong: %d, Data Terhapus: %d, Duplikat: %d).', $stats['deletedTotal'], $stats['deletedEmpty'], $stats['deletedStale'], $stats['deletedDuplicates'])
            : 'Semua arsip cadangan sudah bersih, sesuai data web aktif & tidak ada duplikat.';
        sendApiResponse(array_merge([
            'success' => true,
            'archives' => listAutoArchives($pdo, __DIR__),
            'message' => $msg,
        ], $stats));
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

if ($action === 'download_auto_archive') {
    try {
        ensureArchiveBackupsTable($pdo);
        $id = (int)($_GET['id'] ?? 0);
        $fmt = strtolower(trim((string)($_GET['format'] ?? 'csv')));
        if ($id > 0) {
            $stmt = $pdo->prepare("SELECT * FROM `archive_backups` WHERE `id` = ? LIMIT 1");
            $stmt->execute([$id]);
        } else {
            $stmt = $pdo->query("SELECT * FROM `archive_backups` ORDER BY `id` DESC LIMIT 1");
        }
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            autoSaveSystemArchives($pdo, __DIR__, 'unduh_arsip', true);
            $row = $pdo->query("SELECT * FROM `archive_backups` ORDER BY `id` DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        }
        if (!$row) sendApiResponse(['success' => false, 'message' => 'Belum ada data arsip tersedia.'], 404);

        if (ob_get_length()) ob_clean();
        $keyName = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)($row['backup_key'] ?? 'arsip'));
        if ($fmt === 'sql') {
            $bundle = json_decode((string)$row['payload_json'], true);
            $b = is_array($bundle) ? $bundle : [];
            $qSql = static function ($v) use ($pdo) {
                return $v === null ? 'NULL' : $pdo->quote((string)$v);
            };
            $lines = [
                "-- ARSIP BACKUP DATABASE ABSENSI KARYAWAN - MANDIRI TASPEN KCP CIBINONG",
                "-- Dibuat pada: " . date('Y-m-d H:i:s'),
                "SET NAMES utf8mb4;",
                "SET FOREIGN_KEY_CHECKS = 0;"
            ];
            foreach (($b['accounts'] ?? $b['users'] ?? []) as $u) {
                $cols = '`id`,`nip`,`full_name`,`username`,`email`,`phone`,`specialization`,`role`';
                $vals = implode(',', [$qSql($u['id'] ?? ''), $qSql($u['nip'] ?? null), $qSql($u['full_name'] ?? $u['name'] ?? ''), $qSql($u['username'] ?? ''), $qSql($u['email'] ?? ''), $qSql($u['phone'] ?? ''), $qSql($u['specialization'] ?? null), $qSql($u['role'] ?? 'karyawan')]);
                $lines[] = "INSERT INTO `users` ({$cols}) VALUES ({$vals}) ON DUPLICATE KEY UPDATE `nip`=VALUES(`nip`),`full_name`=VALUES(`full_name`),`specialization`=VALUES(`specialization`);";
            }
            foreach (($b['attendance'] ?? []) as $a) {
                $cols = '`id`,`user_id`,`employee_name`,`date`,`check_in`,`check_out`,`location`,`address`,`note`';
                $vals = implode(',', [$qSql($a['id'] ?? ''), $qSql($a['userId'] ?? ''), $qSql($a['name'] ?? $a['employeeName'] ?? ''), $qSql($a['date'] ?? ''), $qSql($a['checkIn'] ?? null), $qSql($a['checkOut'] ?? null), $qSql($a['location'] ?? null), $qSql($a['address'] ?? null), $qSql($a['note'] ?? null)]);
                $lines[] = "INSERT INTO `attendance` ({$cols}) VALUES ({$vals}) ON DUPLICATE KEY UPDATE `check_out`=VALUES(`check_out`),`note`=VALUES(`note`);";
            }
            foreach (($b['leaves'] ?? []) as $l) {
                $cols = '`id`,`user_id`,`employee_name`,`leave_type`,`start_date`,`end_date`,`days`,`reason`,`status`,`date`';
                $vals = implode(',', [$qSql($l['id'] ?? ''), $qSql($l['userId'] ?? ''), $qSql($l['employeeName'] ?? ''), $qSql($l['leaveType'] ?? ''), $qSql($l['startDate'] ?? $l['date'] ?? ''), $qSql($l['endDate'] ?? $l['startDate'] ?? ''), $qSql($l['days'] ?? '1'), $qSql($l['reason'] ?? null), $qSql($l['status'] ?? ''), $qSql($l['date'] ?? $l['startDate'] ?? null)]);
                $lines[] = "INSERT INTO `leave_requests` ({$cols}) VALUES ({$vals}) ON DUPLICATE KEY UPDATE `status`=VALUES(`status`);";
            }
            foreach (($b['permissions'] ?? []) as $p) {
                $cols = '`id`,`user_id`,`employee_name`,`permission_type`,`date`,`duration`,`time_range`,`reason`,`status`';
                $vals = implode(',', [$qSql($p['id'] ?? ''), $qSql($p['userId'] ?? ''), $qSql($p['employeeName'] ?? ''), $qSql($p['permissionType'] ?? ''), $qSql($p['date'] ?? ''), $qSql($p['duration'] ?? null), $qSql($p['timeRange'] ?? null), $qSql($p['reason'] ?? null), $qSql($p['status'] ?? '')]);
                $lines[] = "INSERT INTO `permission_requests` ({$cols}) VALUES ({$vals}) ON DUPLICATE KEY UPDATE `status`=VALUES(`status`);";
            }
            $lines[] = "SET FOREIGN_KEY_CHECKS = 1;";
            header('Content-Type: application/sql; charset=utf-8');
            header("Content-Disposition: attachment; filename=\"{$keyName}.sql\"");
            echo implode("\n", $lines) . "\n";
            exit;
        }
        if ($fmt === 'html') {
            $bundle = json_decode((string)$row['payload_json'], true);
            header('Content-Type: text/html; charset=utf-8');
            header("Content-Disposition: attachment; filename=\"{$keyName}.html\"");
            echo function_exists('buildStandaloneHtmlArchive') ? buildStandaloneHtmlArchive(is_array($bundle) ? $bundle : []) : '';
            exit;
        }
        if ($fmt === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            header("Content-Disposition: attachment; filename=\"{$keyName}.json\"");
            echo $row['payload_json'];
            exit;
        }
        if ($fmt === 'xlsx' || $fmt === 'excel') {
            $bundle = json_decode((string)$row['payload_json'], true);
            $xlsxBytes = buildNativeXlsxBinaryFromBundle(is_array($bundle) ? $bundle : []);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header("Content-Disposition: attachment; filename=\"{$keyName}_excel.xlsx\"");
            echo $xlsxBytes;
            exit;
        }
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$keyName}_excel.csv\"");
        echo $row['csv_excel'];
        exit;
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => $e->getMessage()], 500);
    }
}

if ($action === 'restore_auto_archive' && (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST')) {
    try {
        ensureArchiveBackupsTable($pdo);
        $payload = is_array($parsed) ? $parsed : $_POST;
        $archiveId = (int)($payload['archive_id'] ?? 0);
        $mode = ($payload['mode'] ?? 'merge') === 'replace_all' ? 'replace_all' : 'merge';

        if ($archiveId > 0) {
            $stmt = $pdo->prepare("SELECT `payload_json` FROM `archive_backups` WHERE `id` = ? LIMIT 1");
            $stmt->execute([$archiveId]);
        } else {
            $stmt = $pdo->query("SELECT `payload_json` FROM `archive_backups` ORDER BY `id` DESC LIMIT 1");
        }
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || empty($row['payload_json'])) {
            sendApiResponse(['success' => false, 'message' => 'Arsip cadangan tidak ditemukan di database.'], 404);
        }
        $bundle = json_decode($row['payload_json'], true);
        if (!is_array($bundle)) {
            sendApiResponse(['success' => false, 'message' => 'Data JSON pada arsip rusak atau tidak valid.'], 400);
        }

        // Pulihkan lampiran fisik yang tersimpan di backups/archived_files bila ada
        foreach (($bundle['announcements'] ?? []) as $ann) {
            if (!empty($ann['filePath'])) {
                $dest = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $ann['filePath']);
                $archivedSrc = __DIR__ . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . 'archived_files' . DIRECTORY_SEPARATOR . basename($ann['filePath']);
                if (!is_file($dest) && is_file($archivedSrc)) {
                    $destDir = dirname($dest);
                    if (!is_dir($destDir)) @mkdir($destDir, 0755, true);
                    @copy($archivedSrc, $dest);
                }
            }
        }

        $counts = restoreBackupDataset($pdo, $bundle, $mode);
        sendApiResponse([
            'success' => true,
            'message' => 'Data yang hilang berhasil dipulihkan kembali dari arsip database.',
            'restored' => $counts,
        ]);
    } catch (Throwable $e) {
        sendApiResponse(['success' => false, 'message' => 'Gagal memulihkan arsip: ' . $e->getMessage()], 500);
    }
}

sendApiResponse(['success' => false, 'message' => 'Action tidak dikenali.'], 400);


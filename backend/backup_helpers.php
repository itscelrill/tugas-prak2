<?php
/**
 * Helper modular untuk Pengumuman Resmi Cabang, Arsip Bulanan Lama,
 * serta Backup & Pemulihan Data (JSON, HTML Mandiri Tanpa App, SQL).
 */

function ensureAnnouncementsTable(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `announcements` (
            `id` VARCHAR(64) NOT NULL,
            `title` VARCHAR(255) NOT NULL,
            `letter_number` VARCHAR(120) DEFAULT NULL,
            `category` VARCHAR(80) NOT NULL DEFAULT 'Pengumuman Operasional',
            `event_date` DATE DEFAULT NULL,
            `content` TEXT DEFAULT NULL,
            `file_name` VARCHAR(255) DEFAULT NULL,
            `file_path` VARCHAR(500) DEFAULT NULL,
            `file_mime` VARCHAR(120) DEFAULT NULL,
            `file_size` BIGINT DEFAULT 0,
            `created_by` VARCHAR(120) DEFAULT NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_ann_active_created` (`is_active`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function formatAnnouncementRow(array $row): array {
    return [
        'id' => $row['id'],
        'title' => $row['title'] ?? '',
        'letterNumber' => $row['letter_number'] ?? '',
        'category' => $row['category'] ?? 'Pengumuman Operasional',
        'eventDate' => $row['event_date'] ?? null,
        'content' => $row['content'] ?? '',
        'fileName' => $row['file_name'] ?? '',
        'filePath' => $row['file_path'] ?? '',
        'fileMime' => $row['file_mime'] ?? '',
        'fileSize' => (int)($row['file_size'] ?? 0),
        'createdBy' => $row['created_by'] ?? 'Administrator Cabang',
        'isActive' => (int)($row['is_active'] ?? 1) === 1,
        'createdAt' => $row['created_at'] ?? null,
        'updatedAt' => $row['updated_at'] ?? null,
    ];
}

function formatAttendanceDbRow(array $row): array {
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
        'checkInLocation' => !empty($row['check_in_location']) ? json_decode($row['check_in_location'], true) : null,
        'checkOutLocation' => !empty($row['check_out_location']) ? json_decode($row['check_out_location'], true) : null,
        'overtimeCheckInLocation' => !empty($row['overtime_check_in_location']) ? json_decode($row['overtime_check_in_location'], true) : null,
        'overtimeCheckOutLocation' => !empty($row['overtime_check_out_location']) ? json_decode($row['overtime_check_out_location'], true) : null,
    ];
}

function formatLeaveDbRow(array $row): array {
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
}

function formatPermissionDbRow(array $row): array {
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
}

function fetchFormattedSystemDataset(PDO $pdo): array {
    ensureAnnouncementsTable($pdo);
    $users = $pdo->query("SELECT id, username, full_name, nip, email, phone, avatar, gender, domicile, birth_date, specialization, end_of_tenure, institution, is_phone_verified, is_email_verified, role, password_salt, password_hash FROM `users`")->fetchAll(PDO::FETCH_ASSOC);
    $attendance = $pdo->query("SELECT * FROM `attendance` ORDER BY `date` DESC, `check_in` DESC")->fetchAll(PDO::FETCH_ASSOC);
    $leaves = $pdo->query("SELECT * FROM `leave_requests` ORDER BY `start_date` DESC")->fetchAll(PDO::FETCH_ASSOC);
    $permissions = $pdo->query("SELECT * FROM `permission_requests` ORDER BY `date` DESC")->fetchAll(PDO::FETCH_ASSOC);
    $announcements = $pdo->query("SELECT * FROM `announcements` ORDER BY `is_active` DESC, `created_at` DESC")->fetchAll(PDO::FETCH_ASSOC);

    return [
        'accounts' => $users,
        'attendance' => array_map('formatAttendanceDbRow', $attendance),
        'leaves' => array_map('formatLeaveDbRow', $leaves),
        'permissions' => array_map('formatPermissionDbRow', $permissions),
        'announcements' => array_map('formatAnnouncementRow', $announcements),
    ];
}

function readRekapBulananFiles(string $baseDir): array {
    $rekapDir = $baseDir . DIRECTORY_SEPARATOR . 'rekap_bulanan';
    $result = [];
    if (!is_dir($rekapDir)) return $result;
    $items = scandir($rekapDir);
    if (!$items) return $result;
    foreach ($items as $item) {
        if (!preg_match('/^absensi_(\d{4}-\d{2}|semua_data)\.(json|csv)$/i', $item, $m)) continue;
        $fullPath = $rekapDir . DIRECTORY_SEPARATOR . $item;
        $ext = strtolower($m[2]);
        $monthKey = $m[1];
        if (!isset($result[$monthKey])) {
            $result[$monthKey] = [
                'month' => $monthKey,
                'jsonFile' => null,
                'csvFile' => null,
                'size' => 0,
                'updatedAt' => date('c', filemtime($fullPath)),
                'data' => null,
            ];
        }
        $result[$monthKey]['size'] += filesize($fullPath);
        if ($ext === 'json') {
            $result[$monthKey]['jsonFile'] = 'rekap_bulanan/' . $item;
            $raw = @file_get_contents($fullPath);
            $decoded = $raw ? json_decode($raw, true) : null;
            if (is_array($decoded)) $result[$monthKey]['data'] = $decoded;
        } else {
            $result[$monthKey]['csvFile'] = 'rekap_bulanan/' . $item;
        }
    }
    return $result;
}

function getMergedDatasetWithRekap(PDO $pdo, string $baseDir): array {
    $dataset = fetchFormattedSystemDataset($pdo);
    $rekapMap = readRekapBulananFiles($baseDir);

    $attById = [];
    foreach ($dataset['attendance'] as $row) {
        if (!empty($row['id'])) $attById[$row['id']] = $row;
    }
    $leaveById = [];
    foreach ($dataset['leaves'] as $row) {
        if (!empty($row['id'])) $leaveById[$row['id']] = $row;
    }
    $permById = [];
    foreach ($dataset['permissions'] as $row) {
        if (!empty($row['id'])) $permById[$row['id']] = $row;
    }

    foreach ($rekapMap as $entry) {
        $arc = $entry['data'] ?? null;
        if (!is_array($arc)) continue;
        foreach (($arc['kehadiran'] ?? []) as $row) {
            if (!empty($row['id']) && !isset($attById[$row['id']])) {
                $attById[$row['id']] = $row;
            }
        }
        foreach (($arc['cuti'] ?? []) as $row) {
            if (!empty($row['id']) && !isset($leaveById[$row['id']])) {
                if (empty($row['date']) && !empty($row['startDate'])) $row['date'] = $row['startDate'];
                $leaveById[$row['id']] = $row;
            }
        }
        foreach (($arc['izin'] ?? []) as $row) {
            if (!empty($row['id']) && !isset($permById[$row['id']])) {
                $permById[$row['id']] = $row;
            }
        }
    }

    $attList = array_values($attById);
    usort($attList, fn($a, $b) => strcmp($b['date'] ?? '', $a['date'] ?? '') ?: strcmp($b['checkIn'] ?? '', $a['checkIn'] ?? ''));

    $leaveList = array_values($leaveById);
    usort($leaveList, fn($a, $b) => strcmp($b['startDate'] ?? $b['date'] ?? '', $a['startDate'] ?? $a['date'] ?? ''));

    $permList = array_values($permById);
    usort($permList, fn($a, $b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));

    return [
        'accounts' => $dataset['accounts'],
        'attendance' => $attList,
        'leaves' => $leaveList,
        'permissions' => $permList,
        'announcements' => $dataset['announcements'],
        'rekapFiles' => array_values(array_map(function($item) {
            return [
                'month' => $item['month'],
                'jsonFile' => $item['jsonFile'],
                'csvFile' => $item['csvFile'],
                'size' => $item['size'],
                'updatedAt' => $item['updatedAt'],
            ];
        }, $rekapMap)),
    ];
}

function formatIndoMonthYear(string $ym): string {
    $months = [
        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
    ];
    if (preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) {
        return ($months[$m[2]] ?? $m[2]) . ' ' . $m[1];
    }
    return $ym;
}

function listMonthlyArchiveMeta(PDO $pdo, string $baseDir): array {
    $merged = getMergedDatasetWithRekap($pdo, $baseDir);
    $months = [];

    $touch = function(string $dateStr, string $type) use (&$months) {
        if (strlen($dateStr) < 7) return;
        $ym = substr($dateStr, 0, 7);
        if (!preg_match('/^\d{4}-\d{2}$/', $ym)) return;
        if (!isset($months[$ym])) {
            $months[$ym] = [
                'month' => $ym,
                'label' => formatIndoMonthYear($ym),
                'attCount' => 0,
                'leaveCount' => 0,
                'permCount' => 0,
                'hasFile' => false,
                'jsonFile' => null,
                'csvFile' => null,
            ];
        }
        $months[$ym][$type]++;
    };

    foreach ($merged['attendance'] as $r) $touch((string)($r['date'] ?? ''), 'attCount');
    foreach ($merged['leaves'] as $r) $touch((string)($r['startDate'] ?? $r['date'] ?? ''), 'leaveCount');
    foreach ($merged['permissions'] as $r) $touch((string)($r['date'] ?? ''), 'permCount');

    foreach ($merged['rekapFiles'] as $rf) {
        $ym = $rf['month'];
        if ($ym === 'semua_data') continue;
        if (!isset($months[$ym])) {
            $months[$ym] = [
                'month' => $ym,
                'label' => formatIndoMonthYear($ym),
                'attCount' => 0,
                'leaveCount' => 0,
                'permCount' => 0,
                'hasFile' => true,
                'jsonFile' => $rf['jsonFile'],
                'csvFile' => $rf['csvFile'],
            ];
        } else {
            $months[$ym]['hasFile'] = true;
            $months[$ym]['jsonFile'] = $rf['jsonFile'];
            $months[$ym]['csvFile'] = $rf['csvFile'];
        }
    }

    krsort($months);
    $validMonths = array_values(array_filter($months, fn($m) => ((int)($m['attCount'] ?? 0) + (int)($m['leaveCount'] ?? 0) + (int)($m['permCount'] ?? 0)) > 0));
    $validSet = array_flip(array_map(fn($m) => $m['month'], $validMonths));
    $validRekap = array_values(array_filter($merged['rekapFiles'] ?? [], fn($rf) => ($rf['month'] ?? '') === 'semua_data' || isset($validSet[$rf['month'] ?? ''])));
    return [
        'months' => $validMonths,
        'rekapFiles' => $validRekap,
    ];
}

function buildSqlBackupContent(PDO $pdo): string {
    $tables = ['users', 'attendance', 'leave_requests', 'permission_requests', 'announcements'];
    $out = [];
    $out[] = "-- ====================================================================";
    $out[] = "-- BACKUP DATABASE ABSENSI KARYAWAN & KEPALA CABANG";
    $out[] = "-- PT Bank Mandiri Taspen KCP Cibinong";
    $out[] = "-- Dibuat pada: " . date('Y-m-d H:i:s') . " WIB";
    $out[] = "-- Dapat langsung di-import melalui phpMyAdmin / MySQL tanpa aplikasi.";
    $out[] = "-- ====================================================================\n";
    $out[] = "SET NAMES utf8mb4;";
    $out[] = "SET FOREIGN_KEY_CHECKS = 0;\n";

    foreach ($tables as $tbl) {
        $stmtCheck = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($tbl));
        if (!$stmtCheck || !$stmtCheck->fetchColumn()) continue;

        $createRow = $pdo->query("SHOW CREATE TABLE `{$tbl}`")->fetch(PDO::FETCH_NUM);
        if (!empty($createRow[1])) {
            $createSql = preg_replace('/^CREATE TABLE /i', 'CREATE TABLE IF NOT EXISTS ', $createRow[1]);
            $out[] = $createSql . ";\n";
        }

        $rows = $pdo->query("SELECT * FROM `{$tbl}`")->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) continue;

        $cols = array_keys($rows[0]);
        $colSql = implode(', ', array_map(fn($c) => "`{$c}`", $cols));
        $updates = implode(', ', array_map(fn($c) => "`{$c}` = VALUES(`{$c}`)", array_filter($cols, fn($c) => $c !== 'id')));

        foreach ($rows as $row) {
            $vals = [];
            foreach ($cols as $c) {
                $v = $row[$c];
                $vals[] = ($v === null) ? 'NULL' : $pdo->quote((string)$v);
            }
            $valSql = implode(', ', $vals);
            $out[] = "INSERT INTO `{$tbl}` ({$colSql}) VALUES ({$valSql}) ON DUPLICATE KEY UPDATE {$updates};";
        }
        $out[] = "";
    }

    $out[] = "SET FOREIGN_KEY_CHECKS = 1;\n";
    return implode("\n", $out);
}

function buildStandaloneHtmlArchive(array $bundle): string {
    $safeBundle = [
        'metadata' => $bundle['metadata'] ?? [],
        'accounts' => array_map(function($u) {
            return [
                'id' => $u['id'] ?? '',
                'full_name' => $u['full_name'] ?? $u['username'] ?? '-',
                'nip' => $u['nip'] ?? '-',
                'email' => $u['email'] ?? '-',
                'phone' => $u['phone'] ?? '-',
                'specialization' => $u['specialization'] ?? '-',
                'role' => $u['role'] ?? 'karyawan',
                'domicile' => $u['domicile'] ?? '-',
                'institution' => $u['institution'] ?? 'PT Bank Mandiri Taspen KCP Cibinong',
            ];
        }, $bundle['accounts'] ?? []),
        'attendance' => array_map(function($a) {
            $copy = $a;
            unset($copy['checkInPhoto'], $copy['checkOutPhoto'], $copy['overtimeCheckInPhoto'], $copy['overtimeCheckOutPhoto']);
            return $copy;
        }, $bundle['attendance'] ?? []),
        'leaves' => $bundle['leaves'] ?? [],
        'permissions' => $bundle['permissions'] ?? [],
        'announcements' => $bundle['announcements'] ?? [],
    ];

    $jsonPayload = json_encode($safeBundle, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $createdLabel = htmlspecialchars($bundle['metadata']['createdAtWib'] ?? date('d M Y H:i') . ' WIB', ENT_QUOTES, 'UTF-8');

    return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Arsip Backup Mandiri SinerGo &mdash; Bank Mandiri Taspen</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'Segoe UI', Arial, sans-serif; background: #f1f5f9; color: #0f172a; }
    .topbar { background: linear-gradient(135deg, #092f59 0%, #0d427d 100%); color: #fff; padding: 20px 28px; border-bottom: 4px solid #ffc400; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; }
    .topbar h1 { margin: 0; font-size: 20px; }
    .topbar p { margin: 4px 0 0; font-size: 13px; color: #e2e8f0; }
    .btn { border: none; border-radius: 8px; padding: 10px 16px; font-weight: 700; cursor: pointer; font-size: 13px; }
    .btn-gold { background: #ffc400; color: #092f59; }
    .btn-light { background: #ffffff; color: #092f59; }
    .wrap { max-width: 1240px; margin: 24px auto; padding: 0 18px 40px; }
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin-bottom: 20px; }
    .stat { background: #fff; border-radius: 12px; padding: 14px 16px; border: 1px solid #e2e8f0; box-shadow: 0 2px 6px rgba(15,23,42,.05); }
    .stat .lbl { font-size: 11px; text-transform: uppercase; font-weight: 700; color: #64748b; }
    .stat .val { font-size: 24px; font-weight: 800; color: #092f59; margin-top: 4px; }
    .toolbar { background: #fff; padding: 14px 16px; border-radius: 12px; border: 1px solid #e2e8f0; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin-bottom: 16px; }
    .tabs { display: flex; flex-wrap: wrap; gap: 6px; }
    .tab { border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; border-radius: 8px; padding: 8px 14px; font-weight: 700; font-size: 13px; cursor: pointer; }
    .tab.active { background: #092f59; color: #fff; border-color: #092f59; }
    .filters { display: flex; flex-wrap: wrap; gap: 8px; }
    input, select { padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; }
    .card { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 12px rgba(15,23,42,.05); }
    .table-wrap { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th { background: #f8fafc; color: #092f59; text-align: left; padding: 11px 12px; border-bottom: 2px solid #e2e8f0; white-space: nowrap; }
    td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
    tr:hover td { background: #f8fafc; }
    .badge { display: inline-block; padding: 3px 8px; border-radius: 99px; font-size: 11px; font-weight: 700; background: #e0f2fe; color: #0369a1; }
    @media print { .no-print { display: none !important; } body { background: #fff; } .card { border: none; box-shadow: none; } }
  </style>
</head>
<body>
  <header class="topbar">
    <div>
      <h1>ARSIP BACKUP OFFLINE &mdash; SINERGO BANK MANDIRI TASPEN</h1>
      <p>KCP Cibinong &bull; Dicadangkan pada: {$createdLabel} &bull; File ini dapat dibuka &amp; dicetak kapan saja tanpa menjalankan aplikasi server.</p>
    </div>
    <div class="no-print" style="display:flex;gap:8px;">
      <button type="button" class="btn btn-gold" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
  </header>

  <main class="wrap">
    <section class="stats" id="stats-row"></section>
    <section class="toolbar no-print">
      <div class="tabs" id="tabs-bar">
        <button class="tab active" data-tab="attendance">Riwayat Presensi</button>
        <button class="tab" data-tab="leaves">Pengajuan Cuti</button>
        <button class="tab" data-tab="permissions">Izin &amp; Dispensasi</button>
        <button class="tab" data-tab="accounts">Daftar Pegawai</button>
        <button class="tab" data-tab="announcements">Pengumuman Cabang</button>
      </div>
      <div class="filters">
        <input type="month" id="f-month" title="Filter Bulan (Kosong = Semua Bulan)">
        <input type="text" id="f-search" placeholder="Cari nama / keterangan...">
      </div>
    </section>
    <section class="card">
      <div class="table-wrap" id="table-container"></div>
    </section>
  </main>

  <script>
    const DATA = {$jsonPayload};
    let activeTab = 'attendance';
    const esc = (s) => String(s ?? '-').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');

    document.getElementById('stats-row').innerHTML = [
      ['Total Karyawan & Pejabat', (DATA.accounts || []).length],
      ['Total Rekor Presensi', (DATA.attendance || []).length],
      ['Total Pengajuan Cuti', (DATA.leaves || []).length],
      ['Total Izin & Dispensasi', (DATA.permissions || []).length],
      ['Pengumuman Resmi', (DATA.announcements || []).length],
    ].map(([l, v]) => `<div class="stat"><div class="lbl">\${l}</div><div class="val">\${v}</div></div>`).join('');

    function renderTable() {
      const m = document.getElementById('f-month').value;
      const q = document.getElementById('f-search').value.trim().toLowerCase();
      let html = '';

      if (activeTab === 'attendance') {
        const rows = (DATA.attendance || []).filter(r => (!m || String(r.date || '').startsWith(m)) && (!q || JSON.stringify(r).toLowerCase().includes(q)));
        html = `<table><thead><tr><th>No</th><th>Nama</th><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Lembur</th><th>Catatan</th></tr></thead><tbody>` +
          (rows.length ? rows.map((r, i) => `<tr><td>\${i+1}</td><td><strong>\${esc(r.name)}</strong></td><td>\${esc(r.date)}</td><td>\${esc(r.checkIn || '-')}</td><td>\${esc(r.checkOut || '-')}</td><td>\${r.overtimeCheckIn ? esc(r.overtimeCheckIn + ' - ' + (r.overtimeCheckOut || '...')) : '-'}</td><td>\${esc(r.note || '-')}</td></tr>`).join('') : `<tr><td colspan="7" style="text-align:center;padding:24px;color:#64748b;">Tidak ada data pada filter ini.</td></tr>`) + `</tbody></table>`;
      } else if (activeTab === 'leaves') {
        const rows = (DATA.leaves || []).filter(r => (!m || String(r.startDate || r.date || '').startsWith(m)) && (!q || JSON.stringify(r).toLowerCase().includes(q)));
        html = `<table><thead><tr><th>No</th><th>Nama</th><th>Jenis Cuti</th><th>Tanggal</th><th>Hari</th><th>Alasan</th><th>Status</th></tr></thead><tbody>` +
          (rows.length ? rows.map((r, i) => `<tr><td>\${i+1}</td><td><strong>\${esc(r.employeeName)}</strong></td><td>\${esc(r.leaveType)}</td><td>\${esc(r.startDate)} s.d. \${esc(r.endDate)}</td><td>\${esc(r.days)}</td><td>\${esc(r.reason)}</td><td><span class="badge">\${esc(r.status)}</span></td></tr>`).join('') : `<tr><td colspan="7" style="text-align:center;padding:24px;color:#64748b;">Tidak ada data cuti.</td></tr>`) + `</tbody></table>`;
      } else if (activeTab === 'permissions') {
        const rows = (DATA.permissions || []).filter(r => (!m || String(r.date || '').startsWith(m)) && (!q || JSON.stringify(r).toLowerCase().includes(q)));
        html = `<table><thead><tr><th>No</th><th>Nama</th><th>Jenis Izin</th><th>Tanggal</th><th>Durasi / Jam</th><th>Alasan</th><th>Status</th></tr></thead><tbody>` +
          (rows.length ? rows.map((r, i) => `<tr><td>\${i+1}</td><td><strong>\${esc(r.employeeName)}</strong></td><td>\${esc(r.permissionType)}</td><td>\${esc(r.date)}</td><td>\${esc(r.duration)} \${esc(r.timeRange || '')}</td><td>\${esc(r.reason)}</td><td><span class="badge">\${esc(r.status)}</span></td></tr>`).join('') : `<tr><td colspan="7" style="text-align:center;padding:24px;color:#64748b;">Tidak ada data izin.</td></tr>`) + `</tbody></table>`;
      } else if (activeTab === 'accounts') {
        const rows = (DATA.accounts || []).filter(r => !q || JSON.stringify(r).toLowerCase().includes(q));
        html = `<table><thead><tr><th>No</th><th>Nama Lengkap</th><th>NIP</th><th>Jabatan</th><th>Peran</th><th>Email</th><th>Telepon</th><th>Domisili</th></tr></thead><tbody>` +
          rows.map((r, i) => `<tr><td>\${i+1}</td><td><strong>\${esc(r.full_name)}</strong></td><td>\${esc(r.nip)}</td><td>\${esc(r.specialization)}</td><td><span class="badge">\${esc(r.role)}</span></td><td>\${esc(r.email)}</td><td>\${esc(r.phone)}</td><td>\${esc(r.domicile)}</td></tr>`).join('') + `</tbody></table>`;
      } else if (activeTab === 'announcements') {
        const rows = (DATA.announcements || []).filter(r => !q || JSON.stringify(r).toLowerCase().includes(q));
        html = `<table><thead><tr><th>No</th><th>Judul Pengumuman</th><th>Nomor Surat</th><th>Kategori</th><th>Tanggal</th><th>Isi</th><th>Lampiran File</th></tr></thead><tbody>` +
          (rows.length ? rows.map((r, i) => `<tr><td>\${i+1}</td><td><strong>\${esc(r.title)}</strong></td><td>\${esc(r.letterNumber || '-')}</td><td>\${esc(r.category)}</td><td>\${esc(r.eventDate || '-')}</td><td>\${esc(r.content || '-')}</td><td>\${esc(r.fileName || '-')}</td></tr>`).join('') : `<tr><td colspan="7" style="text-align:center;padding:24px;color:#64748b;">Tidak ada pengumuman tersimpan.</td></tr>`) + `</tbody></table>`;
      }

      document.getElementById('table-container').innerHTML = html;
    }

    document.querySelectorAll('.tab').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.tab').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        activeTab = btn.dataset.tab;
        renderTable();
      });
    });
    document.getElementById('f-month').addEventListener('input', renderTable);
    document.getElementById('f-search').addEventListener('input', renderTable);
    renderTable();
  </script>
</body>
</html>
HTML;
}

function buildFullBackupBundle(PDO $pdo, string $baseDir): array {
    $merged = getMergedDatasetWithRekap($pdo, $baseDir);
    return [
        'metadata' => [
            'format' => 'sinergo-full-backup-v1',
            'app' => 'SinerGo - Bank Mandiri Taspen KCP Cibinong',
            'createdAt' => date('c'),
            'createdAtWib' => date('d M Y H:i:s') . ' WIB',
            'counts' => [
                'accounts' => count($merged['accounts']),
                'attendance' => count($merged['attendance']),
                'leaves' => count($merged['leaves']),
                'permissions' => count($merged['permissions']),
                'announcements' => count($merged['announcements']),
            ],
        ],
        'accounts' => $merged['accounts'],
        'attendance' => $merged['attendance'],
        'leaves' => $merged['leaves'],
        'permissions' => $merged['permissions'],
        'announcements' => $merged['announcements'],
    ];
}

function restoreBackupDataset(PDO $pdo, array $bundle, string $mode = 'merge'): array {
    ensureAnnouncementsTable($pdo);
    $replaceAll = ($mode === 'replace_all');
    $counts = ['users' => 0, 'attendance' => 0, 'leaves' => 0, 'permissions' => 0, 'announcements' => 0];

    $pdo->beginTransaction();
    try {
        if ($replaceAll) {
            // Mode pulihkan penuh hanya membersihkan tabel transaksi sebelum menanam ulang
            $pdo->exec("DELETE FROM `attendance`");
            $pdo->exec("DELETE FROM `leave_requests`");
            $pdo->exec("DELETE FROM `permission_requests`");
            $pdo->exec("DELETE FROM `announcements`");
        }

        if (!empty($bundle['accounts']) && is_array($bundle['accounts'])) {
            $uSql = $replaceAll
                ? "ON DUPLICATE KEY UPDATE username = VALUES(username), full_name = VALUES(full_name), nip = VALUES(nip), email = VALUES(email), phone = VALUES(phone), avatar = IFNULL(VALUES(avatar), avatar), gender = VALUES(gender), domicile = VALUES(domicile), birth_date = VALUES(birth_date), specialization = VALUES(specialization), institution = VALUES(institution), role = VALUES(role)"
                : "ON DUPLICATE KEY UPDATE full_name = COALESCE(NULLIF(full_name, ''), VALUES(full_name)), nip = COALESCE(NULLIF(nip, ''), VALUES(nip)), avatar = COALESCE(avatar, VALUES(avatar))";
            $stmtU = $pdo->prepare("
                INSERT INTO `users` (id, username, full_name, nip, email, phone, avatar, gender, domicile, birth_date, specialization, end_of_tenure, institution, is_phone_verified, is_email_verified, role, password_salt, password_hash)
                VALUES (:id, :username, :full_name, :nip, :email, :phone, :avatar, :gender, :domicile, :birth_date, :specialization, :end_of_tenure, :institution, :is_phone_verified, :is_email_verified, :role, :password_salt, :password_hash)
                {$uSql}
            ");
            foreach ($bundle['accounts'] as $acc) {
                if (empty($acc['id']) || empty($acc['email'])) continue;
                $bdate = (!empty($acc['birth_date']) && strtotime($acc['birth_date']) !== false) ? date('Y-m-d', strtotime($acc['birth_date'])) : null;
                $stmtU->execute([
                    ':id' => $acc['id'],
                    ':username' => $acc['username'] ?? explode('@', $acc['email'])[0],
                    ':full_name' => $acc['full_name'] ?? $acc['name'] ?? 'Karyawan',
                    ':nip' => $acc['nip'] ?? null,
                    ':email' => $acc['email'],
                    ':phone' => $acc['phone'] ?? '-',
                    ':avatar' => $acc['avatar'] ?? null,
                    ':gender' => $acc['gender'] ?? null,
                    ':domicile' => $acc['domicile'] ?? null,
                    ':birth_date' => $bdate,
                    ':specialization' => $acc['specialization'] ?? null,
                    ':end_of_tenure' => $acc['end_of_tenure'] ?? null,
                    ':institution' => $acc['institution'] ?? 'Mandiri Taspen Cibinong',
                    ':is_phone_verified' => !empty($acc['is_phone_verified']) ? 1 : 0,
                    ':is_email_verified' => isset($acc['is_email_verified']) ? (!empty($acc['is_email_verified']) ? 1 : 0) : 1,
                    ':role' => ($acc['role'] ?? 'karyawan') === 'kepala_cabang' ? 'kepala_cabang' : 'karyawan',
                    ':password_salt' => $acc['password_salt'] ?? '',
                    ':password_hash' => $acc['password_hash'] ?? '',
                ]);
                $counts['users']++;
            }
        }

        if (!empty($bundle['attendance']) && is_array($bundle['attendance'])) {
            $aUpd = $replaceAll
                ? "ON DUPLICATE KEY UPDATE employee_name = VALUES(employee_name), check_in = VALUES(check_in), check_out = VALUES(check_out), overtime_check_in = VALUES(overtime_check_in), overtime_check_out = VALUES(overtime_check_out), note = VALUES(note)"
                : "ON DUPLICATE KEY UPDATE id = id";
            $stmtA = $pdo->prepare("
                INSERT INTO `attendance` (id, user_id, employee_name, date, check_in, check_out, overtime_check_in, overtime_check_out, note, check_in_location, check_out_location, overtime_check_in_location, overtime_check_out_location, check_in_photo, check_out_photo, overtime_check_in_photo, overtime_check_out_photo)
                VALUES (:id, :user_id, :employee_name, :date, :check_in, :check_out, :overtime_check_in, :overtime_check_out, :note, :check_in_location, :check_out_location, :overtime_check_in_location, :overtime_check_out_location, :check_in_photo, :check_out_photo, :overtime_check_in_photo, :overtime_check_out_photo)
                {$aUpd}
            ");
            foreach ($bundle['attendance'] as $att) {
                if (empty($att['id']) || empty($att['date'])) continue;
                $dt = strtotime($att['date']);
                if ($dt === false) continue;
                $stmtA->execute([
                    ':id' => $att['id'],
                    ':user_id' => $att['userId'] ?? ($att['user_id'] ?? 'user-local'),
                    ':employee_name' => $att['name'] ?? ($att['employeeName'] ?? 'Karyawan'),
                    ':date' => date('Y-m-d', $dt),
                    ':check_in' => $att['checkIn'] ?? null,
                    ':check_out' => $att['checkOut'] ?? null,
                    ':overtime_check_in' => $att['overtimeCheckIn'] ?? null,
                    ':overtime_check_out' => $att['overtimeCheckOut'] ?? null,
                    ':note' => $att['note'] ?? '',
                    ':check_in_location' => !empty($att['checkInLocation']) ? json_encode($att['checkInLocation'], JSON_UNESCAPED_UNICODE) : null,
                    ':check_out_location' => !empty($att['checkOutLocation']) ? json_encode($att['checkOutLocation'], JSON_UNESCAPED_UNICODE) : null,
                    ':overtime_check_in_location' => !empty($att['overtimeCheckInLocation']) ? json_encode($att['overtimeCheckInLocation'], JSON_UNESCAPED_UNICODE) : null,
                    ':overtime_check_out_location' => !empty($att['overtimeCheckOutLocation']) ? json_encode($att['overtimeCheckOutLocation'], JSON_UNESCAPED_UNICODE) : null,
                    ':check_in_photo' => $att['checkInPhoto'] ?? null,
                    ':check_out_photo' => $att['checkOutPhoto'] ?? null,
                    ':overtime_check_in_photo' => $att['overtimeCheckInPhoto'] ?? null,
                    ':overtime_check_out_photo' => $att['overtimeCheckOutPhoto'] ?? null,
                ]);
                $counts['attendance']++;
            }
        }

        if (!empty($bundle['leaves']) && is_array($bundle['leaves'])) {
            $lUpd = $replaceAll
                ? "ON DUPLICATE KEY UPDATE status = VALUES(status), approved_by = VALUES(approved_by), approved_at = VALUES(approved_at), approval_note = VALUES(approval_note)"
                : "ON DUPLICATE KEY UPDATE id = id";
            $stmtL = $pdo->prepare("
                INSERT INTO `leave_requests` (id, user_id, employee_name, leave_type, start_date, end_date, days, reason, emergency_contact, supervisor_name, status, approved_by, approved_at, approval_note)
                VALUES (:id, :user_id, :employee_name, :leave_type, :start_date, :end_date, :days, :reason, :emergency_contact, :supervisor_name, :status, :approved_by, :approved_at, :approval_note)
                {$lUpd}
            ");
            foreach ($bundle['leaves'] as $lv) {
                if (empty($lv['id'])) continue;
                $sStr = $lv['startDate'] ?? ($lv['date'] ?? '');
                if (!$sStr || strtotime($sStr) === false) continue;
                $sDate = date('Y-m-d', strtotime($sStr));
                $eStr = $lv['endDate'] ?? $sDate;
                $eDate = ($eStr && strtotime($eStr) !== false) ? date('Y-m-d', strtotime($eStr)) : $sDate;
                $appAt = (!empty($lv['approvedAt']) && strtotime($lv['approvedAt']) !== false) ? date('Y-m-d H:i:s', strtotime($lv['approvedAt'])) : null;
                $stmtL->execute([
                    ':id' => $lv['id'],
                    ':user_id' => $lv['userId'] ?? ($lv['user_id'] ?? 'user-local'),
                    ':employee_name' => $lv['employeeName'] ?? ($lv['employee_name'] ?? 'Karyawan'),
                    ':leave_type' => $lv['leaveType'] ?? 'Cuti Tahunan',
                    ':start_date' => $sDate,
                    ':end_date' => $eDate,
                    ':days' => (float)($lv['days'] ?? 1),
                    ':reason' => $lv['reason'] ?? '',
                    ':emergency_contact' => $lv['emergencyContact'] ?? null,
                    ':supervisor_name' => $lv['supervisorName'] ?? null,
                    ':status' => $lv['status'] ?? 'Menunggu Persetujuan Atasan',
                    ':approved_by' => $lv['approvedBy'] ?? null,
                    ':approved_at' => $appAt,
                    ':approval_note' => $lv['approvalNote'] ?? null,
                ]);
                $counts['leaves']++;
            }
        }

        if (!empty($bundle['permissions']) && is_array($bundle['permissions'])) {
            $pUpd = $replaceAll
                ? "ON DUPLICATE KEY UPDATE status = VALUES(status), approved_by = VALUES(approved_by), approved_at = VALUES(approved_at), approval_note = VALUES(approval_note)"
                : "ON DUPLICATE KEY UPDATE id = id";
            $stmtP = $pdo->prepare("
                INSERT INTO `permission_requests` (id, user_id, employee_name, permission_type, date, duration, time_range, reason, notes, status, approved_by, approved_at, approval_note)
                VALUES (:id, :user_id, :employee_name, :permission_type, :date, :duration, :time_range, :reason, :notes, :status, :approved_by, :approved_at, :approval_note)
                {$pUpd}
            ");
            foreach ($bundle['permissions'] as $pm) {
                if (empty($pm['id']) || empty($pm['date']) || strtotime($pm['date']) === false) continue;
                $appAt = (!empty($pm['approvedAt']) && strtotime($pm['approvedAt']) !== false) ? date('Y-m-d H:i:s', strtotime($pm['approvedAt'])) : null;
                $stmtP->execute([
                    ':id' => $pm['id'],
                    ':user_id' => $pm['userId'] ?? ($pm['user_id'] ?? 'user-local'),
                    ':employee_name' => $pm['employeeName'] ?? ($pm['employee_name'] ?? 'Karyawan'),
                    ':permission_type' => $pm['permissionType'] ?? 'Izin Terlambat',
                    ':date' => date('Y-m-d', strtotime($pm['date'])),
                    ':duration' => $pm['duration'] ?? '',
                    ':time_range' => $pm['timeRange'] ?? '',
                    ':reason' => $pm['reason'] ?? '',
                    ':notes' => $pm['notes'] ?? '',
                    ':status' => $pm['status'] ?? 'Menunggu Persetujuan Atasan',
                    ':approved_by' => $pm['approvedBy'] ?? null,
                    ':approved_at' => $appAt,
                    ':approval_note' => $pm['approvalNote'] ?? null,
                ]);
                $counts['permissions']++;
            }
        }

        if (!empty($bundle['announcements']) && is_array($bundle['announcements'])) {
            $stmtN = $pdo->prepare("
                INSERT INTO `announcements` (id, title, letter_number, category, event_date, content, file_name, file_path, file_mime, file_size, created_by, is_active)
                VALUES (:id, :title, :letter_number, :category, :event_date, :content, :file_name, :file_path, :file_mime, :file_size, :created_by, :is_active)
                ON DUPLICATE KEY UPDATE title = VALUES(title), content = VALUES(content), is_active = VALUES(is_active)
            ");
            foreach ($bundle['announcements'] as $ann) {
                if (empty($ann['id']) || empty($ann['title'])) continue;
                $ev = (!empty($ann['eventDate']) && strtotime($ann['eventDate']) !== false) ? date('Y-m-d', strtotime($ann['eventDate'])) : null;
                $stmtN->execute([
                    ':id' => $ann['id'],
                    ':title' => $ann['title'],
                    ':letter_number' => $ann['letterNumber'] ?? null,
                    ':category' => $ann['category'] ?? 'Pengumuman Operasional',
                    ':event_date' => $ev,
                    ':content' => $ann['content'] ?? '',
                    ':file_name' => $ann['fileName'] ?? null,
                    ':file_path' => $ann['filePath'] ?? null,
                    ':file_mime' => $ann['fileMime'] ?? null,
                    ':file_size' => (int)($ann['fileSize'] ?? 0),
                    ':created_by' => $ann['createdBy'] ?? 'Administrator',
                    ':is_active' => isset($ann['isActive']) ? (!empty($ann['isActive']) ? 1 : 0) : 1,
                ]);
                $counts['announcements']++;
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    return $counts;
}

// ============================================================================
// KEBIJAKAN OPERASIONAL & BATASAN LEMBUR CABANG (TERINTEGRASI DATABASE)
// ============================================================================
function ensureBranchPolicyTable(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `branch_policy` (
            `id` INT NOT NULL DEFAULT 1,
            `checkin_time` VARCHAR(10) NOT NULL DEFAULT '07:30',
            `late_tolerance` INT NOT NULL DEFAULT 15,
            `checkout_time` VARCHAR(10) NOT NULL DEFAULT '17:00',
            `geofence_radius` INT NOT NULL DEFAULT 100,
            `overtime_start_time` VARCHAR(10) NOT NULL DEFAULT '17:00',
            `overtime_end_time` VARCHAR(10) NOT NULL DEFAULT '21:00',
            `overtime_max_minutes` INT NOT NULL DEFAULT 180,
            `overtime_warning_minutes` INT NOT NULL DEFAULT 15,
            `auto_checkout_enabled` TINYINT(1) NOT NULL DEFAULT 1,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function normalizeTimeHHMM(string $val, string $fallback): string {
    $clean = str_replace('.', ':', trim($val));
    if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)/', $clean, $m)) {
        return sprintf('%02d:%02d', (int)$m[1], (int)$m[2]);
    }
    return $fallback;
}

function fetchBranchPolicy(PDO $pdo): array {
    ensureBranchPolicyTable($pdo);
    $row = $pdo->query("SELECT * FROM `branch_policy` WHERE `id` = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $pdo->exec("INSERT IGNORE INTO `branch_policy` (`id`) VALUES (1)");
        $row = $pdo->query("SELECT * FROM `branch_policy` WHERE `id` = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];
    }
    return [
        'checkinTime' => normalizeTimeHHMM((string)($row['checkin_time'] ?? '07:30'), '07:30'),
        'lateTolerance' => max(0, min(180, (int)($row['late_tolerance'] ?? 15))),
        'checkoutTime' => normalizeTimeHHMM((string)($row['checkout_time'] ?? '17:00'), '17:00'),
        'geofenceRadius' => max(20, min(5000, (int)($row['geofence_radius'] ?? 100))),
        'overtimeStartTime' => normalizeTimeHHMM((string)($row['overtime_start_time'] ?? '17:00'), '17:00'),
        'overtimeEndTime' => normalizeTimeHHMM((string)($row['overtime_end_time'] ?? '21:00'), '21:00'),
        'overtimeMaxMinutes' => max(15, min(720, (int)($row['overtime_max_minutes'] ?? 180))),
        'overtimeWarningMinutes' => max(5, min(60, (int)($row['overtime_warning_minutes'] ?? 15))),
        'autoCheckoutEnabled' => isset($row['auto_checkout_enabled']) ? ((int)$row['auto_checkout_enabled'] === 1) : true,
        'updatedAt' => $row['updated_at'] ?? null,
    ];
}

function saveBranchPolicy(PDO $pdo, array $data): array {
    ensureBranchPolicyTable($pdo);
    $cur = fetchBranchPolicy($pdo);
    $checkin = normalizeTimeHHMM((string)($data['checkinTime'] ?? $data['checkin_time'] ?? $cur['checkinTime']), $cur['checkinTime']);
    $tol = max(0, min(180, (int)($data['lateTolerance'] ?? $data['late_tolerance'] ?? $cur['lateTolerance'])));
    $checkout = normalizeTimeHHMM((string)($data['checkoutTime'] ?? $data['checkout_time'] ?? $cur['checkoutTime']), $cur['checkoutTime']);
    $radius = max(20, min(5000, (int)($data['geofenceRadius'] ?? $data['geofence_radius'] ?? $cur['geofenceRadius'])));
    $otStart = normalizeTimeHHMM((string)($data['overtimeStartTime'] ?? $data['overtime_start_time'] ?? $cur['overtimeStartTime']), $cur['overtimeStartTime']);
    $otEnd = normalizeTimeHHMM((string)($data['overtimeEndTime'] ?? $data['overtime_end_time'] ?? $cur['overtimeEndTime']), $cur['overtimeEndTime']);
    $otMax = max(15, min(720, (int)($data['overtimeMaxMinutes'] ?? $data['overtime_max_minutes'] ?? $cur['overtimeMaxMinutes'])));
    $otWarn = max(5, min(60, (int)($data['overtimeWarningMinutes'] ?? $data['overtime_warning_minutes'] ?? $cur['overtimeWarningMinutes'])));
    $autoOut = array_key_exists('autoCheckoutEnabled', $data)
        ? (!empty($data['autoCheckoutEnabled']) ? 1 : 0)
        : (array_key_exists('auto_checkout_enabled', $data) ? (!empty($data['auto_checkout_enabled']) ? 1 : 0) : ($cur['autoCheckoutEnabled'] ? 1 : 0));

    $stmt = $pdo->prepare("
        INSERT INTO `branch_policy` (id, checkin_time, late_tolerance, checkout_time, geofence_radius, overtime_start_time, overtime_end_time, overtime_max_minutes, overtime_warning_minutes, auto_checkout_enabled)
        VALUES (1, :ci, :tol, :co, :rad, :ots, :ote, :otm, :otw, :auto)
        ON DUPLICATE KEY UPDATE
            checkin_time = VALUES(checkin_time),
            late_tolerance = VALUES(late_tolerance),
            checkout_time = VALUES(checkout_time),
            geofence_radius = VALUES(geofence_radius),
            overtime_start_time = VALUES(overtime_start_time),
            overtime_end_time = VALUES(overtime_end_time),
            overtime_max_minutes = VALUES(overtime_max_minutes),
            overtime_warning_minutes = VALUES(overtime_warning_minutes),
            auto_checkout_enabled = VALUES(auto_checkout_enabled)
    ");
    $stmt->execute([
        ':ci' => $checkin,
        ':tol' => $tol,
        ':co' => $checkout,
        ':rad' => $radius,
        ':ots' => $otStart,
        ':ote' => $otEnd,
        ':otm' => $otMax,
        ':otw' => $otWarn,
        ':auto' => $autoOut,
    ]);
    return fetchBranchPolicy($pdo);
}

function autoCloseExpiredOvertime(PDO $pdo): int {
    $policy = fetchBranchPolicy($pdo);
    if (empty($policy['autoCheckoutEnabled'])) return 0;

    $tz = new DateTimeZone('Asia/Jakarta');
    $now = new DateTimeImmutable('now', $tz);
    $nowTs = $now->getTimestamp();
    $maxSeconds = ((int)$policy['overtimeMaxMinutes']) * 60;
    $endHHMM = $policy['overtimeEndTime'];

    $openRows = $pdo->query("
        SELECT `id`, `date`, `overtime_check_in`, `note`
        FROM `attendance`
        WHERE `overtime_check_in` IS NOT NULL
          AND `overtime_check_in` != ''
          AND (`overtime_check_out` IS NULL OR `overtime_check_out` = '')
    ")->fetchAll(PDO::FETCH_ASSOC);

    if (!$openRows) return 0;

    $upd = $pdo->prepare("UPDATE `attendance` SET `overtime_check_out` = :out_time, `note` = :note WHERE `id` = :id");
    $closed = 0;

    foreach ($openRows as $row) {
        $dStr = trim((string)($row['date'] ?? ''));
        $otIn = normalizeTimeHHMM((string)($row['overtime_check_in'] ?? ''), '');
        if ($dStr === '' || $otIn === '') continue;

        $startDt = DateTimeImmutable::createFromFormat('Y-m-d H:i', "{$dStr} {$otIn}", $tz);
        $cutoffDt = DateTimeImmutable::createFromFormat('Y-m-d H:i', "{$dStr} {$endHHMM}", $tz);
        if (!$startDt || !$cutoffDt) continue;

        if ($cutoffDt <= $startDt && $endHHMM <= $otIn) {
            // Jika batas akhir lembur diset lebih kecil dari jam mulai (mis. lewat tengah malam)
            $cutoffDt = $cutoffDt->modify('+1 day');
        }
        $maxDurDt = $startDt->modify("+{$maxSeconds} seconds");
        $deadlineDt = ($maxDurDt < $cutoffDt) ? $maxDurDt : $cutoffDt;

        if ($nowTs >= $deadlineDt->getTimestamp()) {
            $outDot = $deadlineDt->format('H.i');
            $outColon = $deadlineDt->format('H:i');
            $oldNote = trim((string)($row['note'] ?? ''));
            $autoTag = "[Lembur selesai otomatis pada pukul {$outColon} WIB sesuai batas waktu lembur]";
            $newNote = str_contains($oldNote, 'Lembur selesai otomatis')
                ? $oldNote
                : ($oldNote !== '' ? "{$oldNote} | {$autoTag}" : $autoTag);
            $upd->execute([':out_time' => $outDot, ':note' => $newNote, ':id' => $row['id']]);
            $closed++;
        }
    }
    return $closed;
}

// ============================================================================
// ARSIPAN CADANGAN OTOMATIS VIA KODE (DATABASE + EXCEL CSV + JSON)
// ============================================================================
function ensureArchiveBackupsTable(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `archive_backups` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `backup_key` VARCHAR(100) NOT NULL,
            `trigger_reason` VARCHAR(120) NOT NULL DEFAULT 'auto',
            `record_summary` VARCHAR(255) NOT NULL DEFAULT '',
            `payload_json` LONGTEXT NOT NULL,
            `csv_excel` LONGTEXT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_archive_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function buildCsvExcelBundle(array $bundle): string {
    $escCsv = fn($v) => '"' . str_replace('"', '""', (string)($v ?? '')) . '"';
    $lines = [];
    $lines[] = implode(',', array_map($escCsv, ['Kategori', 'ID Data', 'Nama Pegawai / Judul', 'Tanggal', 'Jam Masuk / Mulai', 'Jam Pulang / Selesai', 'Lembur Masuk', 'Lembur Pulang', 'Status / Keterangan']));

    foreach (($bundle['attendance'] ?? []) as $a) {
        $lines[] = implode(',', array_map($escCsv, [
            'Presensi',
            $a['id'] ?? '',
            $a['name'] ?? '',
            $a['date'] ?? '',
            $a['checkIn'] ?? '-',
            $a['checkOut'] ?? '-',
            $a['overtimeCheckIn'] ?? '-',
            $a['overtimeCheckOut'] ?? '-',
            $a['note'] ?? '-',
        ]));
    }
    foreach (($bundle['leaves'] ?? []) as $l) {
        $lines[] = implode(',', array_map($escCsv, [
            'Cuti',
            $l['id'] ?? '',
            $l['employeeName'] ?? '',
            ($l['startDate'] ?? '') . ' s.d. ' . ($l['endDate'] ?? ''),
            $l['leaveType'] ?? '',
            ($l['days'] ?? 1) . ' hari',
            '-',
            '-',
            ($l['status'] ?? '') . ' - ' . ($l['reason'] ?? ''),
        ]));
    }
    foreach (($bundle['permissions'] ?? []) as $p) {
        $lines[] = implode(',', array_map($escCsv, [
            'Izin',
            $p['id'] ?? '',
            $p['employeeName'] ?? '',
            $p['date'] ?? '',
            $p['permissionType'] ?? '',
            $p['duration'] ?? '',
            '-',
            '-',
            ($p['status'] ?? '') . ' - ' . ($p['reason'] ?? ''),
        ]));
    }
    foreach (($bundle['announcements'] ?? []) as $ann) {
        $lines[] = implode(',', array_map($escCsv, [
            'Pengumuman',
            $ann['id'] ?? '',
            $ann['title'] ?? '',
            $ann['eventDate'] ?? '',
            $ann['letterNumber'] ?? '',
            $ann['category'] ?? '',
            '-',
            '-',
            $ann['fileName'] ?? ($ann['content'] ?? ''),
        ]));
    }

    return "\xEF\xBB\xBF" . implode("\r\n", $lines);
}

function isEmptyArchiveSummaryPhp(?string $summary): bool {
    $txt = trim((string)$summary);
    if ($txt === '') return true;
    $isZero = static function (string $pat) use ($txt): bool {
        if (preg_match('/(\d+)\s+' . $pat . '/i', $txt, $m)) {
            return (int)$m[1] === 0;
        }
        return true;
    };
    return $isZero('Presensi') && $isZero('Cuti') && $isZero('Izin') && $isZero('(?:Edaran|Pengumuman)');
}

function cleanupAutoArchivesPhp(PDO $pdo, string $baseDir): array {
    ensureArchiveBackupsTable($pdo);
    $merged = getMergedDatasetWithRekap($pdo, $baseDir);
    $attIds = array_flip(array_filter(array_map(fn($x) => (string)($x['id'] ?? ''), $merged['attendance'] ?? [])));
    $leaveIds = array_flip(array_filter(array_map(fn($x) => (string)($x['id'] ?? ''), $merged['leaves'] ?? [])));
    $permIds = array_flip(array_filter(array_map(fn($x) => (string)($x['id'] ?? ''), $merged['permissions'] ?? [])));
    $annIds = array_flip(array_filter(array_map(fn($x) => (string)($x['id'] ?? ''), $merged['announcements'] ?? [])));

    $rows = $pdo->query("SELECT `id`, `payload_json`, `csv_excel` FROM `archive_backups` ORDER BY `id` DESC")->fetchAll(PDO::FETCH_ASSOC);
    $seen = [];
    $deleteIds = [];
    $deletedEmpty = 0;
    $deletedStale = 0;
    $deletedDuplicates = 0;

    foreach ($rows as $r) {
        $bundle = json_decode((string)($r['payload_json'] ?? ''), true);
        if (!is_array($bundle)) {
            $deleteIds[] = (int)$r['id'];
            $deletedEmpty++;
            continue;
        }
        $att = $bundle['attendance'] ?? [];
        $leaves = $bundle['leaves'] ?? [];
        $perms = $bundle['permissions'] ?? [];
        $anns = $bundle['announcements'] ?? [];
        if (count($att) === 0 && count($leaves) === 0 && count($perms) === 0 && count($anns) === 0) {
            $deleteIds[] = (int)$r['id'];
            $deletedEmpty++;
            continue;
        }
        $hasDeleted = false;
        foreach ([[$att, $attIds], [$leaves, $leaveIds], [$perms, $permIds], [$anns, $annIds]] as [$arr, $valid]) {
            foreach ($arr as $item) {
                $sid = trim((string)($item['id'] ?? ''));
                if ($sid !== '' && !isset($valid[$sid])) {
                    $hasDeleted = true;
                    break 2;
                }
            }
        }
        if ($hasDeleted) {
            $deleteIds[] = (int)$r['id'];
            $deletedStale++;
            continue;
        }
        $fp = trim((string)($r['csv_excel'] ?? ''));
        if ($fp !== '' && isset($seen[$fp])) {
            $deleteIds[] = (int)$r['id'];
            $deletedDuplicates++;
            continue;
        }
        if ($fp !== '') $seen[$fp] = true;
    }

    if ($deleteIds) {
        $in = implode(',', array_map('intval', $deleteIds));
        $pdo->exec("DELETE FROM `archive_backups` WHERE `id` IN ({$in})");
    }

    return [
        'deletedEmpty' => $deletedEmpty,
        'deletedStale' => $deletedStale,
        'deletedDuplicates' => $deletedDuplicates,
        'deletedTotal' => count($deleteIds),
        'remainingCount' => count($rows) - count($deleteIds),
    ];
}

function autoSaveSystemArchives(PDO $pdo, string $baseDir, string $reason = 'auto', bool $forceNewRow = false): array {
    ensureArchiveBackupsTable($pdo);
    $tz = new DateTimeZone('Asia/Jakarta');
    $nowWib = new DateTimeImmutable('now', $tz);
    $bundle = buildFullBackupBundle($pdo, $baseDir);
    $counts = $bundle['metadata']['counts'];
    $summary = sprintf(
        '%d Akun, %d Presensi, %d Cuti, %d Izin, %d Pengumuman',
        $counts['accounts'] ?? 0,
        $counts['attendance'] ?? 0,
        $counts['leaves'] ?? 0,
        $counts['permissions'] ?? 0,
        $counts['announcements'] ?? 0
    );

    if (((int)($counts['attendance'] ?? 0) + (int)($counts['leaves'] ?? 0) + (int)($counts['permissions'] ?? 0) + (int)($counts['announcements'] ?? 0)) === 0) {
        return ['skipped' => true, 'empty' => true, 'summary' => $summary];
    }

    $jsonStr = json_encode($bundle, JSON_UNESCAPED_UNICODE);
    $csvStr = buildCsvExcelBundle($bundle);
    $latestStamp = $nowWib->format('Ymd_His');
    $backupKey = $forceNewRow ? ('ARSIP_' . $latestStamp) : ('ARSIP_' . $nowWib->format('Ymd_H'));

    $prev = $pdo->query("SELECT `id`, `csv_excel` FROM `archive_backups` ORDER BY `id` DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($prev && $prev['csv_excel'] === $csvStr) {
        if (!$forceNewRow) {
            return ['skipped' => true, 'duplicate' => true, 'summary' => $summary];
        }
        $upd = $pdo->prepare("UPDATE `archive_backups` SET `backup_key` = ?, `trigger_reason` = ?, `payload_json` = ?, `created_at` = NOW() WHERE `id` = ?");
        $upd->execute([$backupKey, $reason, $jsonStr, (int)$prev['id']]);
        return ['skipped' => false, 'updatedExisting' => true, 'summary' => $summary];
    }

    $stmt = $pdo->prepare("INSERT INTO `archive_backups` (backup_key, trigger_reason, record_summary, payload_json, csv_excel) VALUES (:k, :r, :s, :j, :c)");
    $stmt->execute([
        ':k' => $backupKey,
        ':r' => $reason,
        ':s' => $summary,
        ':j' => $jsonStr,
        ':c' => $csvStr,
    ]);

    // Batasi maksimal 25 riwayat otomatis agar tabel DB tetap ringan
    $pdo->exec("DELETE FROM `archive_backups` WHERE `id` NOT IN (SELECT `id` FROM (SELECT `id` FROM `archive_backups` ORDER BY `id` DESC LIMIT 25) AS keep_rows)");

    // Simpan salinan Excel (.xlsx & .csv) serta master (.json) terbaru di folder backups/
    $backupDir = $baseDir . DIRECTORY_SEPARATOR . 'backups';
    if (!is_dir($backupDir)) @mkdir($backupDir, 0755, true);
    @file_put_contents($backupDir . DIRECTORY_SEPARATOR . 'arsip_otomatis_terbaru.json', $jsonStr);
    @file_put_contents($backupDir . DIRECTORY_SEPARATOR . 'arsip_excel_terbaru.csv', $csvStr);
    @file_put_contents($backupDir . DIRECTORY_SEPARATOR . 'arsip_excel_terbaru.xlsx', buildNativeXlsxBinaryFromBundle($bundle));

    // Cadangkan pula berkas lampiran fisik pengumuman ke backups/archived_files/ agar tahan kehilangan berkas
    $archFilesDir = $backupDir . DIRECTORY_SEPARATOR . 'archived_files';
    if (!is_dir($archFilesDir)) @mkdir($archFilesDir, 0755, true);
    foreach (($bundle['announcements'] ?? []) as $ann) {
        if (!empty($ann['filePath'])) {
            $srcFile = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $ann['filePath']);
            $dstFile = $archFilesDir . DIRECTORY_SEPARATOR . basename($ann['filePath']);
            if (is_file($srcFile) && !is_file($dstFile)) {
                @copy($srcFile, $dstFile);
            }
        }
    }

    return ['skipped' => false, 'summary' => $summary, 'key' => $backupKey];
}

function buildPurePhpZipStore(array $files): string {
    $localParts = '';
    $centralParts = '';
    $offset = 0;
    $dt = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $yr = max(1980, (int)$dt->format('Y'));
    $dosTime = (((int)$dt->format('H') & 31) << 11) | (((int)$dt->format('i') & 63) << 5) | (((int)$dt->format('s') >> 1) & 31);
    $dosDate = ((($yr - 1980) & 127) << 9) | (((int)$dt->format('n') & 15) << 5) | ((int)$dt->format('j') & 31);

    foreach ($files as $name => $data) {
        $crc = crc32($data);
        $len = strlen($data);
        $nlen = strlen($name);
        $localHdr = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $dosTime, $dosDate, $crc, $len, $len, $nlen, 0) . $name;
        $localParts .= $localHdr . $data;
        $centralParts .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $dosTime, $dosDate, $crc, $len, $len, $nlen, 0, 0, 0, 0, 0, $offset) . $name;
        $offset += strlen($localHdr) + $len;
    }

    $cnt = count($files);
    $eocd = pack('VvvvvVVv', 0x06054b50, 0, 0, $cnt, $cnt, strlen($centralParts), $offset, 0);
    return $localParts . $centralParts . $eocd;
}

function xlsxColLetterPhp(int $colIdx1Based): string {
    $n = $colIdx1Based;
    $out = '';
    while ($n > 0) {
        $rem = ($n - 1) % 26;
        $out = chr(65 + $rem) . $out;
        $n = intdiv($n - 1, 26);
    }
    return $out;
}

function xlsxEscPhp($val): string {
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', ' ', (string)($val ?? ''));
    return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function buildNativeXlsxBinaryFromBundle(array $bundle): string {
    $headers = ['No', 'Kategori', 'Nama Pegawai / Perihal', 'Tanggal', 'Jam Masuk / Jenis', 'Jam Pulang / Durasi', 'Lembur / Keterangan', 'Status'];
    $rows = [];
    $no = 1;
    foreach (($bundle['attendance'] ?? []) as $a) {
        $ot = !empty($a['overtimeCheckIn']) ? ('Lembur ' . $a['overtimeCheckIn'] . '-' . ($a['overtimeCheckOut'] ?? '...')) : ($a['note'] ?? '-');
        $rows[] = [(string)($no++), 'Presensi', $a['name'] ?? '-', $a['date'] ?? '-', $a['checkIn'] ?? '-', $a['checkOut'] ?? '-', $ot, !empty($a['checkIn']) ? 'Hadir' : 'Belum'];
    }
    foreach (($bundle['leaves'] ?? []) as $l) {
        $rows[] = [(string)($no++), 'Cuti', $l['employeeName'] ?? '-', ($l['startDate'] ?? '') . ' s.d. ' . ($l['endDate'] ?? ''), $l['leaveType'] ?? '-', ($l['days'] ?? 1) . ' hari', $l['reason'] ?? '-', $l['status'] ?? '-'];
    }
    foreach (($bundle['permissions'] ?? []) as $p) {
        $rows[] = [(string)($no++), 'Izin', $p['employeeName'] ?? '-', $p['date'] ?? '-', $p['permissionType'] ?? '-', $p['duration'] ?? '-', $p['reason'] ?? '-', $p['status'] ?? '-'];
    }
    foreach (($bundle['announcements'] ?? []) as $ann) {
        $rows[] = [(string)($no++), 'Pengumuman', $ann['title'] ?? '-', $ann['eventDate'] ?? '-', $ann['category'] ?? '-', $ann['letterNumber'] ?? '-', $ann['fileName'] ?? ($ann['content'] ?? '-'), !empty($ann['isActive']) ? 'Tayang' : 'Arsip'];
    }

    $colCount = count($headers);
    $lastCol = xlsxColLetterPhp($colCount);
    $widths = [];
    foreach ($headers as $ci => $h) {
        $maxLen = mb_strlen($h, 'UTF-8') + 4;
        foreach ($rows as $r) {
            $len = mb_strlen((string)($r[$ci] ?? ''), 'UTF-8') + 3;
            if ($len > $maxLen) $maxLen = $len;
        }
        $widths[$ci] = min(46, max($ci === 0 ? 7 : 14, $maxLen));
    }
    $colsXml = '';
    foreach ($widths as $ci => $w) {
        $c1 = $ci + 1;
        $colsXml .= '<col min="' . $c1 . '" max="' . $c1 . '" width="' . number_format((float)$w, 1, '.', '') . '" customWidth="1"/>';
    }

    $cellXml = function (int $rIdx, int $cIdx, string $val, int $styleIdx): string {
        $ref = xlsxColLetterPhp($cIdx) . $rIdx;
        return '<c r="' . $ref . '" t="inlineStr" s="' . $styleIdx . '"><is><t xml:space="preserve">' . xlsxEscPhp($val) . '</t></is></c>';
    };

    $tz = new DateTimeZone('Asia/Jakarta');
    $nowStr = (new DateTimeImmutable('now', $tz))->format('Y-m-d H:i') . ' WIB';
    $title = 'ARSIP DATA KEPEGAWAIAN - PT BANK MANDIRI TASPEN KCP CIBINONG';
    $subtitle = 'Arsip Otomatis Database & Excel | Dicetak: ' . $nowStr . ' | Total Baris: ' . count($rows);

    $sheetData = '';
    $r1 = '';
    $r2 = '';
    for ($i = 0; $i < $colCount; $i++) {
        $r1 .= $cellXml(1, $i + 1, $i === 0 ? $title : '', 1);
        $r2 .= $cellXml(2, $i + 1, $i === 0 ? $subtitle : '', 2);
    }
    $sheetData .= '<row r="1" ht="28" customHeight="1">' . $r1 . '</row>';
    $sheetData .= '<row r="2" ht="22" customHeight="1">' . $r2 . '</row>';
    $sheetData .= '<row r="3" ht="8" customHeight="1"/>';
    $r4 = '';
    foreach ($headers as $i => $h) {
        $r4 .= $cellXml(4, $i + 1, $h, 3);
    }
    $sheetData .= '<row r="4" ht="26" customHeight="1">' . $r4 . '</row>';

    $centered = [0 => true, 1 => true, 3 => true, 7 => true];
    foreach ($rows as $rOff => $rArr) {
        $rNum = 5 + $rOff;
        $isOdd = ($rOff % 2) === 1;
        $cells = '';
        $maxLines = 1;
        for ($ci = 0; $ci < $colCount; $ci++) {
            $txt = (string)($rArr[$ci] ?? '-');
            $estLines = max(1, (int)ceil(mb_strlen($txt, 'UTF-8') / max(10, $widths[$ci] - 2)));
            if ($estLines > $maxLines) $maxLines = $estLines;
            $sIdx = isset($centered[$ci]) ? ($isOdd ? 7 : 6) : ($isOdd ? 5 : 4);
            $cells .= $cellXml($rNum, $ci + 1, $txt, $sIdx);
        }
        $ht = min(96, max(20, $maxLines * 15 + 6));
        $sheetData .= '<row r="' . $rNum . '" ht="' . $ht . '" customHeight="1">' . $cells . '</row>';
    }

    $lastRow = max(4, 4 + count($rows));
    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="20"/><cols>' . $colsXml . '</cols>'
        . '<sheetData>' . $sheetData . '</sheetData>'
        . '<autoFilter ref="A4:' . $lastCol . $lastRow . '"/>'
        . '<mergeCells count="2"><mergeCell ref="A1:' . $lastCol . '1"/><mergeCell ref="A2:' . $lastCol . '2"/></mergeCells>'
        . '<pageSetup orientation="landscape" paperSize="9" fitToWidth="1" fitToHeight="0"/>'
        . '</worksheet>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="4">'
        . '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10"/><color rgb="FF092F59"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="10.5"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="7">'
        . '<fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF092F59"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF0C2A4D"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/></patternFill></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
        . '</fills>'
        . '<borders count="4">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top/><bottom style="medium"><color rgb="FFF4A900"/></bottom><diagonal/></border>'
        . '<border><left style="thin"><color rgb="FF1E3A5F"/></left><right style="thin"><color rgb="FF1E3A5F"/></right><top style="thin"><color rgb="FF1E3A5F"/></top><bottom style="medium"><color rgb="FFF4A900"/></bottom><diagonal/></border>'
        . '</borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="8">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
        . '<xf numFmtId="0" fontId="2" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
        . '<xf numFmtId="0" fontId="3" fillId="4" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
        . '</cellXfs></styleSheet>';

    return buildPurePhpZipStore([
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Rekapitulasi" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/styles.xml' => $stylesXml,
        'xl/worksheets/sheet1.xml' => $sheetXml,
    ]);
}

function listAutoArchives(PDO $pdo, string $baseDir): array {
    ensureArchiveBackupsTable($pdo);
    $rows = $pdo->query("SELECT `id`, `backup_key`, `trigger_reason`, `record_summary`, LENGTH(`payload_json`) AS json_size, LENGTH(`csv_excel`) AS csv_size, `created_at` FROM `archive_backups` ORDER BY `id` DESC LIMIT 25")->fetchAll(PDO::FETCH_ASSOC);
    $filtered = array_filter($rows, fn($r) => (int)($r['json_size'] ?? 0) > 2 && !isEmptyArchiveSummaryPhp((string)($r['record_summary'] ?? '')));
    return array_values(array_map(function($r) {
        return [
            'id' => (int)$r['id'],
            'backupKey' => $r['backup_key'],
            'reason' => $r['trigger_reason'],
            'summary' => $r['record_summary'],
            'jsonSize' => (int)$r['json_size'],
            'csvSize' => (int)$r['csv_size'],
            'createdAt' => $r['created_at'],
        ];
    }, $filtered));
}


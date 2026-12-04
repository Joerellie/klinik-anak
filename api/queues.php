<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

// Ensure tensi_darah exists in vital_signs so SELECT never fails
try {
    if ($db_driver === 'mysql') {
        $cols = $pdo->query("SHOW COLUMNS FROM vital_signs LIKE 'tensi_darah'")->fetchAll();
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE vital_signs ADD COLUMN tensi_darah VARCHAR(30) DEFAULT NULL AFTER id_asisten");
        }
    } elseif ($db_driver === 'pgsql') {
        $pdo->exec("ALTER TABLE vital_signs ADD COLUMN IF NOT EXISTS tensi_darah VARCHAR(30) DEFAULT NULL");
    }
} catch (Exception $e) {}

// Auto-keep active demo queues on today's date so live board & portals are never empty on a new day
try {
    $todayCheck = date('Y-m-d');
    $cntToday = $pdo->prepare("SELECT COUNT(*) FROM queues WHERE DATE(waktu_daftar) = ?");
    $cntToday->execute([$todayCheck]);
    if ($cntToday->fetchColumn() == 0) {
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("UPDATE queues SET waktu_daftar = ? WHERE status != 'batal'")->execute([$nowStr]);
    }
} catch (Exception $e) {}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Mask child name for privacy on public queue display (e.g., "Kenzo Pratama" -> "K***o P. (5 thn)")
function maskName($fullName, $ageText = '') {
    $parts = explode(' ', trim($fullName));
    $first = $parts[0] ?? '';
    if (strlen($first) > 2) {
        $masked = substr($first, 0, 1) . '***' . substr($first, -1);
    } else {
        $masked = substr($first, 0, 1) . '***';
    }
    if (isset($parts[1])) {
        $masked .= ' ' . substr($parts[1], 0, 1) . '.';
    }
    return $ageText ? "$masked ($ageText)" : $masked;
}

// 1. Live Queue Data for Public TV & Mobile Queue View (3 Polis: Umum, Gigi, Vaksin)
if ($action === 'live') {
    $today = date('Y-m-d');
    
    $stmt = $pdo->prepare("SELECT q.*, p.nama_anak, p.tanggal_lahir, p.jenis_kelamin, p.kode_rm
                          FROM queues q
                          JOIN patients p ON q.id_pasien = p.id
                          WHERE DATE(q.waktu_daftar) = ?
                          ORDER BY q.id ASC");
    $stmt->execute([$today]);
    $allQueues = $stmt->fetchAll();

    // Organize by 3 Polis (Tindakan Ringan merged into Poli Umum)
    $polis = ['umum', 'gigi', 'vaksin'];
    $summary = [];

    foreach ($polis as $poli) {
        $poliQueues = array_values(array_filter($allQueues, function($q) use ($poli) {
            $qPoli = ($q['poli_tujuan'] === 'tindakan') ? 'umum' : $q['poli_tujuan'];
            return $qPoli === $poli;
        }));

        $currentDoctor = null;
        $currentAssistant = null;
        $waitingList = [];
        $completedCount = 0;

        foreach ($poliQueues as $q) {
            $age = calculateAge($q['tanggal_lahir']);
            $qPoli = ($q['poli_tujuan'] === 'tindakan') ? 'umum' : $q['poli_tujuan'];
            $item = [
                'id' => $q['id'],
                'nomor_antrean' => $q['nomor_antrean'],
                'nama_anak_masked' => maskName($q['nama_anak'], $age['text']),
                'nama_anak_full' => $q['nama_anak'],
                'usia' => $age['text'],
                'status' => $q['status'],
                'poli_tujuan' => $qPoli,
                'keluhan_awal' => $q['keluhan_awal'],
                'estimasi_menit' => $q['estimasi_menit'],
                'waktu_daftar' => date('H:i', strtotime($q['waktu_daftar'])),
            ];

            if ($q['status'] === 'ruang_dokter') {
                $currentDoctor = $item;
            } elseif ($q['status'] === 'ruang_asisten') {
                $currentAssistant = $item;
            } elseif (in_array($q['status'], ['menunggu_asisten', 'menunggu_dokter'])) {
                $waitingList[] = $item;
            } elseif (in_array($q['status'], ['kasir', 'selesai'])) {
                $completedCount++;
            }
        }

        $summary[$poli] = [
            'total' => count($poliQueues),
            'completed' => $completedCount,
            'current_doctor' => $currentDoctor,
            'current_assistant' => $currentAssistant,
            'waiting_list' => $waitingList,
            'waiting_count' => count($waitingList)
        ];
    }

    // Latest called queue for speech announcement trigger
    $latestCallStmt = $pdo->prepare("SELECT q.nomor_antrean, q.poli_tujuan, q.status, p.nama_anak
                                     FROM queues q
                                     JOIN patients p ON q.id_pasien = p.id
                                     WHERE DATE(q.waktu_daftar) = ?
                                     AND q.status IN ('ruang_asisten', 'ruang_dokter')
                                     ORDER BY COALESCE(q.waktu_panggil_dokter, q.waktu_panggil_asisten, q.waktu_daftar) DESC
                                     LIMIT 1");
    $latestCallStmt->execute([$today]);
    $latestCall = $latestCallStmt->fetch();
    if ($latestCall && $latestCall['poli_tujuan'] === 'tindakan') {
        $latestCall['poli_tujuan'] = 'umum';
    }

    jsonResponse([
        'success' => true,
        'server_time' => date('H:i:s'),
        'server_date' => date('d M Y'),
        'is_open' => (date('H') >= 8 && date('H') < 17),
        'summary' => $summary,
        'latest_call' => $latestCall ?: null
    ]);
}

// 2. Ticket Tracking for Parents / Users
if ($action === 'track_ticket') {
    $code = trim($_GET['code'] ?? '');
    if (empty($code)) {
        jsonResponse(['success' => false, 'error' => 'Nomor antrean atau kode RM wajib diisi.'], 400);
    }

    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT q.*, p.nama_anak, p.tanggal_lahir, p.kode_rm
                          FROM queues q
                          JOIN patients p ON q.id_pasien = p.id
                          WHERE (q.nomor_antrean = ? OR p.kode_rm = ?)
                          AND DATE(q.waktu_daftar) = ?
                          ORDER BY q.id DESC LIMIT 1");
    $stmt->execute([$code, $code, $today]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        jsonResponse(['success' => false, 'error' => 'Nomor antrean tidak ditemukan untuk hari ini.'], 404);
    }

    if ($ticket['poli_tujuan'] === 'tindakan') {
        $ticket['poli_tujuan'] = 'umum';
    }

    $age = calculateAge($ticket['tanggal_lahir']);
    $ticket['usia_formatted'] = $age['text'];

    // Calculate queue position in front of this ticket
    $posStmt = $pdo->prepare("SELECT COUNT(*) FROM queues
                             WHERE poli_tujuan = ?
                             AND DATE(waktu_daftar) = ?
                             AND status IN ('menunggu_asisten', 'ruang_asisten', 'menunggu_dokter')
                             AND id < ?");
    $posStmt->execute([$ticket['poli_tujuan'], $today, $ticket['id']]);
    $positionAhead = $posStmt->fetchColumn();

    $ticket['people_ahead'] = $positionAhead;
    $ticket['estimated_minutes_remaining'] = ($positionAhead + 1) * 12;

    jsonResponse(['success' => true, 'ticket' => $ticket]);
}

// 3. Queue List for Admin / Staff Portals
if ($action === 'list') {
    $statusFilter = $_GET['status'] ?? '';
    $poliFilter = $_GET['poli'] ?? '';
    $today = date('Y-m-d');
    
    $query = "SELECT q.*, p.nama_anak, p.kode_rm, p.tanggal_lahir, p.jenis_kelamin, p.nama_ortu, p.no_hp, p.riwayat_alergi,
                     vs.tensi_darah, vs.berat_badan, vs.tinggi_badan, vs.suhu_tubuh, vs.lingkar_kepala, vs.status_gizi, vs.catatan_asisten,
                     mr.diagnosis, mr.tindakan_medis, mr.resep_obat, mr.catatan_gigi, mr.id_dokter,
                     d.nama_lengkap AS nama_dokter,
                     tx.status_bayar, tx.total_biaya, tx.no_nota, tx.metode_pembayaran, tx.bagi_hasil_dokter, tx.bagian_klinik
              FROM queues q
              JOIN patients p ON q.id_pasien = p.id
              LEFT JOIN vital_signs vs ON q.id = vs.id_antrean
              LEFT JOIN medical_records mr ON q.id = mr.id_antrean
              LEFT JOIN doctors d ON mr.id_dokter = d.id
              LEFT JOIN transactions tx ON q.id = tx.id_antrean
              WHERE DATE(q.waktu_daftar) = ?";
    
    $params = [$today];
    if (!empty($statusFilter)) {
        if ($statusFilter === 'kasir_all') {
            $query .= " AND (q.status IN ('kasir', 'selesai') OR tx.id IS NOT NULL)";
        } else {
            $query .= " AND q.status = ?";
            $params[] = $statusFilter;
        }
    }
    if (!empty($poliFilter)) {
        $query .= " AND q.poli_tujuan = ?";
        $params[] = $poliFilter;
    }

    $query .= " ORDER BY q.id ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    foreach ($rows as &$r) {
        if ($r['poli_tujuan'] === 'tindakan') {
            $r['poli_tujuan'] = 'umum';
        }
        $age = calculateAge($r['tanggal_lahir']);
        $r['usia_formatted'] = $age['text'];
    }

    jsonResponse(['success' => true, 'data' => $rows]);
}

// 4. Create New Queue Entry (Resepsionis / Online Registration)
if ($action === 'create') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $id_pasien = intval($input['id_pasien'] ?? 0);
    $poli_tujuan = trim($input['poli_tujuan'] ?? 'umum');
    $keluhan_awal = trim($input['keluhan_awal'] ?? '');

    if ($id_pasien <= 0) {
        jsonResponse(['success' => false, 'error' => 'Pasien belum dipilih.'], 400);
    }

    // Merge 'tindakan' into 'umum'
    if (!in_array($poli_tujuan, ['umum', 'gigi', 'vaksin'])) {
        $poli_tujuan = 'umum';
    }

    // Prefix for queue number: U = Umum (& Tindakan Ringan), G = Gigi, V = Vaksin
    $prefixMap = ['umum' => 'U', 'gigi' => 'G', 'vaksin' => 'V'];
    $prefix = $prefixMap[$poli_tujuan];
    $today = date('Y-m-d');

    // Generate queue number today
    $stmtNum = $pdo->prepare("SELECT COUNT(*) FROM queues WHERE poli_tujuan = ? AND DATE(waktu_daftar) = ?");
    $stmtNum->execute([$poli_tujuan, $today]);
    $nextSeq = $stmtNum->fetchColumn() + 1;
    $nomor_antrean = sprintf("%s-%03d", $prefix, $nextSeq);

    $insert = $pdo->prepare("INSERT INTO queues (nomor_antrean, id_pasien, poli_tujuan, keluhan_awal, status, estimasi_menit)
                             VALUES (?, ?, ?, ?, 'menunggu_asisten', 15)");
    $insert->execute([$nomor_antrean, $id_pasien, $poli_tujuan, $keluhan_awal]);
    $newQueueId = $pdo->lastInsertId();

    // Fetch full patient data for printable ticket
    $patStmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
    $patStmt->execute([$id_pasien]);
    $patient = $patStmt->fetch();
    $age = calculateAge($patient['tanggal_lahir']);

    jsonResponse([
        'success' => true,
        'message' => 'Nomor antrean berhasil diterbitkan!',
        'id' => $newQueueId,
        'nomor_antrean' => $nomor_antrean,
        'poli_tujuan' => $poli_tujuan,
        'patient' => [
            'nama_anak' => $patient['nama_anak'],
            'kode_rm' => $patient['kode_rm'],
            'usia_formatted' => $age['text'],
            'nama_ortu' => $patient['nama_ortu']
        ]
    ]);
}

// 5. Update Queue Status (Transitions: Panggil Asisten -> Ke Dokter -> Selesai -> Kasir)
if ($action === 'update_status') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $queueId = intval($input['id'] ?? 0);
    $newStatus = trim($input['status'] ?? '');

    $allowedStatuses = ['menunggu_asisten', 'ruang_asisten', 'menunggu_dokter', 'ruang_dokter', 'kasir', 'selesai', 'batal'];
    if (!in_array($newStatus, $allowedStatuses)) {
        jsonResponse(['success' => false, 'error' => 'Status tidak valid.'], 400);
    }

    $now = date('Y-m-d H:i:s');
    $timeField = '';
    $params = [$newStatus];
    if ($newStatus === 'ruang_asisten') {
        $timeField = ", waktu_panggil_asisten = ?";
        $params[] = $now;
    } elseif ($newStatus === 'menunggu_dokter') {
        $timeField = ", waktu_selesai_asisten = ?";
        $params[] = $now;
    } elseif ($newStatus === 'ruang_dokter') {
        $timeField = ", waktu_panggil_dokter = ?";
        $params[] = $now;
    } elseif ($newStatus === 'kasir') {
        $timeField = ", waktu_selesai_dokter = ?";
        $params[] = $now;
    } elseif ($newStatus === 'selesai') {
        $timeField = ", waktu_selesai_kasir = ?";
        $params[] = $now;
    }
    $params[] = $queueId;

    $stmt = $pdo->prepare("UPDATE queues SET status = ? $timeField WHERE id = ?");
    $stmt->execute($params);

    jsonResponse(['success' => true, 'message' => "Status antrean diperbarui ke $newStatus"]);
}

jsonResponse(['success' => false, 'error' => 'Action tidak valid.'], 400);

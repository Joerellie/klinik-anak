<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Get invoice details by id_antrean or transaction id
if ($action === 'get_invoice') {
    $id_antrean = intval($_GET['id_antrean'] ?? 0);
    $id_tx = intval($_GET['id_tx'] ?? 0);

    $sqlBase = "SELECT tx.*, q.nomor_antrean, q.poli_tujuan, q.keluhan_awal,
                       p.nama_anak, p.kode_rm, p.tanggal_lahir, p.nama_ortu, p.no_hp,
                       mr.diagnosis, mr.resep_obat, mr.tindakan_medis, mr.catatan_gigi, mr.edukasi_ortu, mr.jadwal_kontrol,
                       vs.tensi_darah, vs.berat_badan, vs.tinggi_badan, vs.suhu_tubuh, vs.status_gizi,
                       vr.nama_vaksin, vr.dosis_ke, vr.nomor_batch,
                       u.nama_lengkap AS nama_kasir,
                       ud.nama_lengkap AS nama_dokter,
                       ud.persen_bagi_hasil AS dokter_persen_default
                FROM transactions tx
                JOIN queues q ON tx.id_antrean = q.id
                JOIN patients p ON tx.id_pasien = p.id
                LEFT JOIN medical_records mr ON q.id = mr.id_antrean
                LEFT JOIN vital_signs vs ON q.id = vs.id_antrean
                LEFT JOIN vaccination_records vr ON q.id = vr.id_antrean
                LEFT JOIN users u ON tx.id_kasir = u.id
                LEFT JOIN doctors ud ON COALESCE(tx.id_dokter, mr.id_dokter) = ud.id";

    if ($id_antrean > 0) {
        $stmt = $pdo->prepare("$sqlBase WHERE tx.id_antrean = ? LIMIT 1");
        $stmt->execute([$id_antrean]);
    } else {
        $stmt = $pdo->prepare("$sqlBase WHERE tx.id = ? LIMIT 1");
        $stmt->execute([$id_tx]);
    }

    $invoice = $stmt->fetch();
    if (!$invoice) {
        jsonResponse(['success' => false, 'error' => 'Data tagihan kasir tidak ditemukan.'], 404);
    }

    if ($invoice['poli_tujuan'] === 'tindakan') {
        $invoice['poli_tujuan'] = 'umum';
    }

    $age = calculateAge($invoice['tanggal_lahir']);
    $invoice['usia_formatted'] = $age['text'];

    // Format monetary values
    $invoice['biaya_konsultasi_fmt'] = 'Rp ' . number_format($invoice['biaya_konsultasi'], 0, ',', '.');
    $invoice['biaya_tindakan_fmt'] = 'Rp ' . number_format($invoice['biaya_tindakan'], 0, ',', '.');
    $invoice['biaya_obat_vaksin_fmt'] = 'Rp ' . number_format($invoice['biaya_obat_vaksin'], 0, ',', '.');
    $invoice['biaya_admin_fmt'] = 'Rp ' . number_format($invoice['biaya_admin'], 0, ',', '.');
    $invoice['total_biaya_fmt'] = 'Rp ' . number_format($invoice['total_biaya'], 0, ',', '.');
    $invoice['bagi_hasil_dokter_fmt'] = 'Rp ' . number_format($invoice['bagi_hasil_dokter'] ?? 0, 0, ',', '.');
    $invoice['bagian_klinik_fmt'] = 'Rp ' . number_format($invoice['bagian_klinik'] ?? 0, 0, ',', '.');

    jsonResponse(['success' => true, 'invoice' => $invoice]);
}

// Process payment (and recalculate Bagi Hasil Dokter)
if ($action === 'pay') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $id_antrean = intval($input['id_antrean'] ?? 0);
    $metode = trim($input['metode_pembayaran'] ?? 'tunai');
    $catatan = trim($input['catatan'] ?? '');

    if ($id_antrean <= 0) {
        jsonResponse(['success' => false, 'error' => 'Antrean tidak valid.'], 400);
    }

    $user = getLoggedInUser();
    $id_kasir = ($user && ($user['role'] ?? '') !== 'dokter') ? $user['id'] : 1;
    $now = date('Y-m-d H:i:s');

    $chk = $pdo->prepare("SELECT tx.*, mr.id_dokter AS mr_dokter_id, d.persen_bagi_hasil AS doc_persen
                          FROM transactions tx
                          LEFT JOIN medical_records mr ON tx.id_antrean = mr.id_antrean
                          LEFT JOIN doctors d ON COALESCE(tx.id_dokter, mr.id_dokter) = d.id
                          WHERE tx.id_antrean = ?");
    $chk->execute([$id_antrean]);
    $tx = $chk->fetch();
    if (!$tx) {
        jsonResponse(['success' => false, 'error' => 'Nota transaksi tidak ditemukan.'], 404);
    }

    $biaya_konsultasi = isset($input['biaya_konsultasi']) ? intval($input['biaya_konsultasi']) : intval($tx['biaya_konsultasi']);
    $biaya_tindakan = isset($input['biaya_tindakan']) ? intval($input['biaya_tindakan']) : intval($tx['biaya_tindakan']);
    $biaya_obat_vaksin = isset($input['biaya_obat_vaksin']) ? intval($input['biaya_obat_vaksin']) : intval($tx['biaya_obat_vaksin']);
    $biaya_admin = isset($input['biaya_admin']) ? intval($input['biaya_admin']) : intval($tx['biaya_admin']);
    $total_biaya = $biaya_konsultasi + $biaya_tindakan + $biaya_obat_vaksin + $biaya_admin;

    $id_dokter = intval($tx['id_dokter'] ?: ($tx['mr_dokter_id'] ?: 4));
    $persen_bagi_hasil = intval($tx['doc_persen'] ?: ($tx['persen_bagi_hasil'] ?: 60));
    $jasaMedis = $biaya_konsultasi + $biaya_tindakan;
    $bagi_hasil_dokter = intval(round($jasaMedis * ($persen_bagi_hasil / 100.0)));
    $bagian_klinik = $total_biaya - $bagi_hasil_dokter;

    $finalCatatan = !empty($catatan) ? $catatan : $tx['catatan'];

    // Update transaction
    $upTx = $pdo->prepare("UPDATE transactions SET id_dokter = ?, biaya_konsultasi = ?, biaya_tindakan = ?, biaya_obat_vaksin = ?, biaya_admin = ?, total_biaya = ?, persen_bagi_hasil = ?, bagi_hasil_dokter = ?, bagian_klinik = ?, status_bayar = 'lunas', metode_pembayaran = ?, waktu_bayar = ?, id_kasir = ?, catatan = ? WHERE id_antrean = ?");
    $upTx->execute([$id_dokter, $biaya_konsultasi, $biaya_tindakan, $biaya_obat_vaksin, $biaya_admin, $total_biaya, $persen_bagi_hasil, $bagi_hasil_dokter, $bagian_klinik, $metode, $now, $id_kasir, $finalCatatan, $id_antrean]);

    // Update queue status to 'selesai'
    $upQ = $pdo->prepare("UPDATE queues SET status = 'selesai', waktu_selesai_kasir = ? WHERE id = ?");
    $upQ->execute([$now, $id_antrean]);

    jsonResponse([
        'success' => true,
        'message' => 'Pembayaran berhasil dikonfirmasi! Bagi hasil dokter otomatis tercatat.',
        'total_biaya' => $total_biaya,
        'bagi_hasil_dokter' => $bagi_hasil_dokter,
        'bagian_klinik' => $bagian_klinik
    ]);
}

// Daily Financial & Doctor Revenue-Sharing Report
if ($action === 'daily_report') {
    $date = $_GET['date'] ?? date('Y-m-d');
    $scope = $_GET['scope'] ?? 'today'; // 'today' or 'all'

    $whereTx = ($scope === 'all') ? "1=1" : "DATE(tx.created_at) = ?";
    $paramsTx = ($scope === 'all') ? [] : [$date];

    // Revenue & revenue-share totals
    $sumStmt = $pdo->prepare("SELECT 
        COUNT(CASE WHEN status_bayar = 'lunas' THEN 1 END) as total_lunas_transaksi,
        COALESCE(SUM(CASE WHEN status_bayar = 'lunas' THEN total_biaya ELSE 0 END), 0) as total_omzet,
        COALESCE(SUM(CASE WHEN status_bayar = 'lunas' THEN biaya_konsultasi ELSE 0 END), 0) as omzet_konsultasi,
        COALESCE(SUM(CASE WHEN status_bayar = 'lunas' THEN biaya_tindakan ELSE 0 END), 0) as omzet_tindakan,
        COALESCE(SUM(CASE WHEN status_bayar = 'lunas' THEN biaya_obat_vaksin ELSE 0 END), 0) as omzet_obat,
        COALESCE(SUM(CASE WHEN status_bayar = 'lunas' THEN biaya_admin ELSE 0 END), 0) as omzet_admin,
        COALESCE(SUM(CASE WHEN status_bayar = 'lunas' THEN bagi_hasil_dokter ELSE 0 END), 0) as total_bagi_hasil_dokter,
        COALESCE(SUM(CASE WHEN status_bayar = 'lunas' THEN bagian_klinik ELSE 0 END), 0) as total_bagian_klinik
        FROM transactions tx
        WHERE $whereTx");
    $sumStmt->execute($paramsTx);
    $summary = $sumStmt->fetch();

    // Doctor Revenue Share Breakdown per Doctor
    $shareStmt = $pdo->prepare("SELECT
        d.id AS id_dokter,
        d.nama_lengkap AS nama_dokter,
        d.spesialisasi,
        d.persen_bagi_hasil,
        COUNT(CASE WHEN tx.status_bayar = 'lunas' THEN 1 END) AS jumlah_pasien_lunas,
        COUNT(tx.id) AS jumlah_pasien_total,
        COALESCE(SUM(CASE WHEN tx.status_bayar = 'lunas' THEN (tx.biaya_konsultasi + tx.biaya_tindakan) ELSE 0 END), 0) AS total_jasa_medis,
        COALESCE(SUM(CASE WHEN tx.status_bayar = 'lunas' THEN tx.bagi_hasil_dokter ELSE 0 END), 0) AS total_bagi_hasil_dokter,
        COALESCE(SUM(CASE WHEN tx.status_bayar = 'lunas' THEN tx.bagian_klinik ELSE 0 END), 0) AS total_bagian_klinik,
        COALESCE(SUM(CASE WHEN tx.status_bayar = 'lunas' THEN tx.total_biaya ELSE 0 END), 0) AS total_omzet_dokter
        FROM doctors d
        LEFT JOIN medical_records mr ON mr.id_dokter = d.id
        LEFT JOIN transactions tx ON tx.id_antrean = mr.id_antrean AND ($whereTx)
        WHERE d.status = 'approved'
        GROUP BY d.id, d.nama_lengkap, d.spesialisasi, d.persen_bagi_hasil
        ORDER BY total_bagi_hasil_dokter DESC, d.id ASC");
    $shareStmt->execute($paramsTx);
    $doctorShares = $shareStmt->fetchAll();

    foreach ($doctorShares as &$ds) {
        $ds['total_jasa_medis_fmt'] = 'Rp ' . number_format($ds['total_jasa_medis'], 0, ',', '.');
        $ds['total_bagi_hasil_dokter_fmt'] = 'Rp ' . number_format($ds['total_bagi_hasil_dokter'], 0, ',', '.');
        $ds['total_bagian_klinik_fmt'] = 'Rp ' . number_format($ds['total_bagian_klinik'], 0, ',', '.');
        $ds['total_omzet_dokter_fmt'] = 'Rp ' . number_format($ds['total_omzet_dokter'], 0, ',', '.');
    }
    unset($ds);

    // Patient count per poli
    $poliWhere = ($scope === 'all') ? "1=1" : "DATE(waktu_daftar) = ?";
    $poliStmt = $pdo->prepare("SELECT CASE WHEN poli_tujuan = 'tindakan' THEN 'umum' ELSE poli_tujuan END AS poli_tujuan, COUNT(*) as jumlah
                              FROM queues
                              WHERE $poliWhere
                              GROUP BY CASE WHEN poli_tujuan = 'tindakan' THEN 'umum' ELSE poli_tujuan END");
    $poliStmt->execute($paramsTx);
    $perPoli = $poliStmt->fetchAll();

    // Transaction list with Doctor & Revenue Share details
    $listStmt = $pdo->prepare("SELECT tx.*, q.nomor_antrean, q.poli_tujuan, p.nama_anak, p.kode_rm,
                                      d.nama_lengkap AS nama_dokter
                               FROM transactions tx
                               JOIN queues q ON tx.id_antrean = q.id
                               JOIN patients p ON tx.id_pasien = p.id
                               LEFT JOIN medical_records mr ON q.id = mr.id_antrean
                               LEFT JOIN doctors d ON COALESCE(tx.id_dokter, mr.id_dokter) = d.id
                               WHERE $whereTx
                               ORDER BY tx.id DESC");
    $listStmt->execute($paramsTx);
    $transactions = $listStmt->fetchAll();

    foreach ($transactions as &$tx) {
        if ($tx['poli_tujuan'] === 'tindakan') {
            $tx['poli_tujuan'] = 'umum';
        }
        $tx['total_biaya_fmt'] = 'Rp ' . number_format($tx['total_biaya'], 0, ',', '.');
        $tx['bagi_hasil_dokter_fmt'] = 'Rp ' . number_format($tx['bagi_hasil_dokter'] ?? 0, 0, ',', '.');
        $tx['bagian_klinik_fmt'] = 'Rp ' . number_format($tx['bagian_klinik'] ?? 0, 0, ',', '.');
    }
    unset($tx);

    jsonResponse([
        'success' => true,
        'date' => $date,
        'scope' => $scope,
        'summary' => [
            'total_omzet_fmt' => 'Rp ' . number_format($summary['total_omzet'], 0, ',', '.'),
            'total_omzet_raw' => intval($summary['total_omzet']),
            'total_lunas' => intval($summary['total_lunas_transaksi']),
            'omzet_konsultasi_fmt' => 'Rp ' . number_format($summary['omzet_konsultasi'], 0, ',', '.'),
            'omzet_tindakan_fmt' => 'Rp ' . number_format($summary['omzet_tindakan'], 0, ',', '.'),
            'omzet_obat_fmt' => 'Rp ' . number_format($summary['omzet_obat'], 0, ',', '.'),
            'omzet_admin_fmt' => 'Rp ' . number_format($summary['omzet_admin'], 0, ',', '.'),
            'total_bagi_hasil_dokter_fmt' => 'Rp ' . number_format($summary['total_bagi_hasil_dokter'], 0, ',', '.'),
            'total_bagi_hasil_dokter_raw' => intval($summary['total_bagi_hasil_dokter']),
            'total_bagian_klinik_fmt' => 'Rp ' . number_format($summary['total_bagian_klinik'], 0, ',', '.'),
            'total_bagian_klinik_raw' => intval($summary['total_bagian_klinik'])
        ],
        'doctor_shares' => $doctorShares,
        'per_poli' => $perPoli,
        'transactions' => $transactions
    ]);
}

// Personal Doctor Revenue Share Summary (For Doctor Panel)
if ($action === 'my_doctor_share') {
    $id_dokter = intval($_GET['id_dokter'] ?? 0);
    if ($id_dokter <= 0) {
        $user = getLoggedInUser();
        $id_dokter = ($user && ($user['role'] ?? '') === 'dokter') ? intval($user['id']) : 4;
    }

    $dStmt = $pdo->prepare("SELECT id, nama_lengkap, spesialisasi, persen_bagi_hasil FROM doctors WHERE id = ?");
    $dStmt->execute([$id_dokter]);
    $doc = $dStmt->fetch();

    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT
        COUNT(CASE WHEN tx.status_bayar = 'lunas' THEN 1 END) AS pasien_lunas,
        COUNT(CASE WHEN tx.status_bayar = 'belum_bayar' THEN 1 END) AS pasien_pending_kasir,
        COALESCE(SUM(CASE WHEN tx.status_bayar = 'lunas' THEN tx.bagi_hasil_dokter ELSE 0 END), 0) AS pendapatan_lunas,
        COALESCE(SUM(tx.bagi_hasil_dokter), 0) AS estimasi_total
        FROM transactions tx
        LEFT JOIN medical_records mr ON tx.id_antrean = mr.id_antrean
        WHERE COALESCE(tx.id_dokter, mr.id_dokter) = ?
        AND DATE(tx.created_at) = ?");
    $stmt->execute([$id_dokter, $today]);
    $stats = $stmt->fetch();

    jsonResponse([
        'success' => true,
        'doctor' => $doc ?: ['id' => $id_dokter, 'nama_lengkap' => 'Dokter Klinik', 'persen_bagi_hasil' => 60],
        'stats' => [
            'pasien_lunas' => intval($stats['pasien_lunas'] ?? 0),
            'pasien_pending_kasir' => intval($stats['pasien_pending_kasir'] ?? 0),
            'pendapatan_lunas_fmt' => 'Rp ' . number_format($stats['pendapatan_lunas'] ?? 0, 0, ',', '.'),
            'estimasi_total_fmt' => 'Rp ' . number_format($stats['estimasi_total'] ?? 0, 0, ',', '.')
        ]
    ]);
}

jsonResponse(['success' => false, 'error' => 'Action tidak valid.'], 400);

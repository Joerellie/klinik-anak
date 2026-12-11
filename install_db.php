<?php
/**
 * Database Initialization & Migration Script for Klinik Anak Happy
 * - Memisahkan database:
 *   1. `users`   : Admin & Staf Operasional (Resepsionis, Asisten Medis)
 *   2. `doctors` : Database Khusus Dokter (STR/SIP, Kode Akses, & % Bagi Hasil)
 *   3. `patients`: Database Khusus Pasien Anak (< 15 Tahun)
 * - Menggabungkan Poli Tindakan Ringan ke Poli Umum ('umum', 'gigi', 'vaksin')
 * - Menambahkan fitur Bagi Hasil Dokter pada `transactions`
 */

$host = 'localhost';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS klinik_anak_happy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database `klinik_anak_happy` created or verified successfully.\n";

    $pdo->exec("USE klinik_anak_happy");

    // Table 1: users (Khusus Admin & Staf: resepsionis, asisten, admin)
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        nama_lengkap VARCHAR(100) NOT NULL,
        role ENUM('resepsionis', 'asisten', 'dokter', 'admin') NOT NULL,
        spesialisasi VARCHAR(100) DEFAULT NULL,
        no_str VARCHAR(50) DEFAULT NULL,
        no_hp VARCHAR(25) DEFAULT NULL,
        email VARCHAR(100) DEFAULT NULL,
        status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
        kode_akses VARCHAR(50) DEFAULT NULL,
        verified_at DATETIME DEFAULT NULL,
        verified_by VARCHAR(100) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Table 1B: doctors (Database Khusus Dokter + Pengaturan Bagi Hasil)
    $pdo->exec("CREATE TABLE IF NOT EXISTS doctors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        nama_lengkap VARCHAR(100) NOT NULL,
        spesialisasi VARCHAR(100) DEFAULT 'Dokter Spesialis Anak (Sp.A)',
        no_str VARCHAR(50) DEFAULT NULL,
        no_hp VARCHAR(25) DEFAULT NULL,
        email VARCHAR(100) DEFAULT NULL,
        persen_bagi_hasil INT NOT NULL DEFAULT 60,
        status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
        kode_akses VARCHAR(50) DEFAULT NULL,
        verified_at DATETIME DEFAULT NULL,
        verified_by VARCHAR(100) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Ensure persen_bagi_hasil exists if doctors table existed previously
    $dCols = $pdo->query("SHOW COLUMNS FROM doctors")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('persen_bagi_hasil', $dCols)) {
        $pdo->exec("ALTER TABLE doctors ADD COLUMN persen_bagi_hasil INT NOT NULL DEFAULT 60 AFTER email");
    }

    // Migrate existing doctors from `users` into `doctors` (preserving their exact ID so medical_records.id_dokter stays intact!)
    $oldDoctors = $pdo->query("SELECT * FROM users WHERE role = 'dokter'")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($oldDoctors)) {
        $migStmt = $pdo->prepare("INSERT IGNORE INTO doctors (id, username, password, nama_lengkap, spesialisasi, no_str, no_hp, email, persen_bagi_hasil, status, kode_akses, verified_at, verified_by, created_at)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, 60, ?, ?, ?, ?, ?)");
        foreach ($oldDoctors as $doc) {
            $migStmt->execute([
                $doc['id'],
                $doc['username'],
                $doc['password'],
                $doc['nama_lengkap'],
                $doc['spesialisasi'] ?: 'Dokter Spesialis Anak (Sp.A)',
                $doc['no_str'],
                $doc['no_hp'],
                $doc['email'],
                $doc['status'] ?: 'approved',
                $doc['kode_akses'],
                $doc['verified_at'],
                $doc['verified_by'],
                $doc['created_at']
            ]);
        }
        // Remove migrated doctor rows from users so `users` only stores Admin & Staff
        $pdo->exec("DELETE FROM users WHERE role = 'dokter'");
        echo "Migrated " . count($oldDoctors) . " doctor(s) from `users` into dedicated `doctors` table.\n";
    }

    // Table 2: patients (Database Khusus Pasien Anak)
    $pdo->exec("CREATE TABLE IF NOT EXISTS patients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kode_rm VARCHAR(25) UNIQUE NOT NULL,
        nama_anak VARCHAR(100) NOT NULL,
        nik VARCHAR(20) DEFAULT NULL,
        tanggal_lahir DATE NOT NULL,
        jenis_kelamin ENUM('L', 'P') NOT NULL,
        nama_ortu VARCHAR(100) NOT NULL,
        no_hp VARCHAR(25) NOT NULL,
        alamat TEXT DEFAULT NULL,
        golongan_darah VARCHAR(5) DEFAULT NULL,
        riwayat_alergi TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Table 3: queues (Antrean Harian: Poli Umum, Poli Gigi, Poli Vaksin - Tindakan Ringan digabung ke Poli Umum)
    $pdo->exec("CREATE TABLE IF NOT EXISTS queues (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nomor_antrean VARCHAR(15) NOT NULL,
        id_pasien INT NOT NULL,
        poli_tujuan ENUM('umum', 'gigi', 'vaksin') NOT NULL DEFAULT 'umum',
        keluhan_awal TEXT DEFAULT NULL,
        status ENUM('menunggu_asisten', 'ruang_asisten', 'menunggu_dokter', 'ruang_dokter', 'kasir', 'selesai', 'batal') NOT NULL DEFAULT 'menunggu_asisten',
        estimasi_menit INT DEFAULT 15,
        waktu_daftar TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        waktu_panggil_asisten DATETIME DEFAULT NULL,
        waktu_selesai_asisten DATETIME DEFAULT NULL,
        waktu_panggil_dokter DATETIME DEFAULT NULL,
        waktu_selesai_dokter DATETIME DEFAULT NULL,
        waktu_selesai_kasir DATETIME DEFAULT NULL,
        INDEX(waktu_daftar),
        INDEX(status),
        CONSTRAINT fk_queue_patient FOREIGN KEY (id_pasien) REFERENCES patients(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Convert any existing 'tindakan' poli rows to 'umum' and tighten ENUM
    $pdo->exec("UPDATE queues SET poli_tujuan = 'umum', nomor_antrean = REPLACE(nomor_antrean, 'T-', 'U-') WHERE poli_tujuan = 'tindakan'");
    $pdo->exec("ALTER TABLE queues MODIFY COLUMN poli_tujuan ENUM('umum', 'gigi', 'vaksin') NOT NULL DEFAULT 'umum'");

    // Table 4: vital_signs (pemeriksaan awal asisten dokter)
    $pdo->exec("CREATE TABLE IF NOT EXISTS vital_signs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_antrean INT NOT NULL,
        id_pasien INT NOT NULL,
        id_asisten INT DEFAULT NULL,
        tensi_darah VARCHAR(30) DEFAULT NULL,
        berat_badan DECIMAL(5,2) NOT NULL,
        tinggi_badan DECIMAL(5,2) NOT NULL,
        suhu_tubuh DECIMAL(4,1) NOT NULL,
        lingkar_kepala DECIMAL(4,1) DEFAULT NULL,
        status_gizi VARCHAR(50) DEFAULT 'Normal',
        catatan_asisten TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_vital_queue FOREIGN KEY (id_antrean) REFERENCES queues(id) ON DELETE CASCADE,
        CONSTRAINT fk_vital_patient FOREIGN KEY (id_pasien) REFERENCES patients(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $vCols = $pdo->query("SHOW COLUMNS FROM vital_signs")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('tensi_darah', $vCols)) {
        $pdo->exec("ALTER TABLE vital_signs ADD COLUMN tensi_darah VARCHAR(30) DEFAULT NULL AFTER id_asisten");
    }
    $pdo->exec("UPDATE vital_signs SET tensi_darah = '100/65 mmHg' WHERE tensi_darah IS NULL OR tensi_darah = ''");

    // Table 4B: vital_signs_logs (log riwayat perubahan suhu, tensi, BB, TB jam demi jam)
    $pdo->exec("CREATE TABLE IF NOT EXISTS vital_signs_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_antrean INT NOT NULL,
        id_pasien INT NOT NULL,
        id_asisten INT DEFAULT NULL,
        nama_asisten VARCHAR(100) DEFAULT NULL,
        tensi_darah VARCHAR(30) DEFAULT NULL,
        berat_badan DECIMAL(5,2) NOT NULL,
        tinggi_badan DECIMAL(5,2) NOT NULL,
        suhu_tubuh DECIMAL(4,1) NOT NULL,
        lingkar_kepala DECIMAL(4,1) DEFAULT NULL,
        status_gizi VARCHAR(50) DEFAULT 'Normal',
        catatan_asisten TEXT DEFAULT NULL,
        perubahan_ringkas TEXT DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX(id_antrean),
        INDEX(id_pasien)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Table 5: medical_records (rekam medis dokter)
    $pdo->exec("CREATE TABLE IF NOT EXISTS medical_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_antrean INT NOT NULL,
        id_pasien INT NOT NULL,
        id_dokter INT DEFAULT NULL,
        anamnesis TEXT DEFAULT NULL,
        pemeriksaan_fisik TEXT DEFAULT NULL,
        diagnosis VARCHAR(255) NOT NULL,
        catatan_gigi TEXT DEFAULT NULL,
        tindakan_medis TEXT DEFAULT NULL,
        resep_obat TEXT DEFAULT NULL,
        edukasi_ortu TEXT DEFAULT NULL,
        jadwal_kontrol DATE DEFAULT NULL,
        biaya_layanan INT DEFAULT 75000,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_mr_queue FOREIGN KEY (id_antrean) REFERENCES queues(id) ON DELETE CASCADE,
        CONSTRAINT fk_mr_patient FOREIGN KEY (id_pasien) REFERENCES patients(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Table 6: vaccination_records (riwayat vaksinasi)
    $pdo->exec("CREATE TABLE IF NOT EXISTS vaccination_records (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_pasien INT NOT NULL,
        id_antrean INT DEFAULT NULL,
        id_dokter INT DEFAULT NULL,
        nama_vaksin VARCHAR(100) NOT NULL,
        dosis_ke INT DEFAULT 1,
        nomor_batch VARCHAR(50) DEFAULT NULL,
        tanggal_vaksin DATE NOT NULL,
        jadwal_vaksin_berikutnya DATE DEFAULT NULL,
        catatan_reaksi TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_vac_patient FOREIGN KEY (id_pasien) REFERENCES patients(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Table 7: medicines_stock (stok obat, vaksin & alkes)
    $pdo->exec("CREATE TABLE IF NOT EXISTS medicines_stock (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kode VARCHAR(30) UNIQUE NOT NULL,
        nama_item VARCHAR(100) NOT NULL,
        kategori ENUM('obat', 'vaksin', 'alat_medis') NOT NULL,
        stok INT NOT NULL DEFAULT 0,
        min_stok INT NOT NULL DEFAULT 10,
        satuan VARCHAR(30) NOT NULL,
        harga_satuan INT NOT NULL DEFAULT 0,
        deskripsi VARCHAR(255) DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Table 8: transactions (kasir / pembayaran + bagi hasil dokter)
    $pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        no_nota VARCHAR(35) UNIQUE NOT NULL,
        id_antrean INT NOT NULL,
        id_pasien INT NOT NULL,
        id_dokter INT DEFAULT NULL,
        id_kasir INT DEFAULT NULL,
        biaya_konsultasi INT NOT NULL DEFAULT 75000,
        biaya_tindakan INT NOT NULL DEFAULT 0,
        biaya_obat_vaksin INT NOT NULL DEFAULT 0,
        biaya_admin INT NOT NULL DEFAULT 10000,
        total_biaya INT NOT NULL DEFAULT 85000,
        persen_bagi_hasil INT NOT NULL DEFAULT 60,
        bagi_hasil_dokter INT NOT NULL DEFAULT 0,
        bagian_klinik INT NOT NULL DEFAULT 0,
        metode_pembayaran ENUM('tunai', 'qris', 'debit', 'transfer') DEFAULT 'tunai',
        status_bayar ENUM('belum_bayar', 'lunas') NOT NULL DEFAULT 'belum_bayar',
        catatan VARCHAR(255) DEFAULT NULL,
        waktu_bayar DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_tx_queue FOREIGN KEY (id_antrean) REFERENCES queues(id) ON DELETE CASCADE,
        CONSTRAINT fk_tx_patient FOREIGN KEY (id_pasien) REFERENCES patients(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $tCols = $pdo->query("SHOW COLUMNS FROM transactions")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('id_dokter', $tCols)) $pdo->exec("ALTER TABLE transactions ADD COLUMN id_dokter INT DEFAULT NULL AFTER id_pasien");
    if (!in_array('persen_bagi_hasil', $tCols)) $pdo->exec("ALTER TABLE transactions ADD COLUMN persen_bagi_hasil INT NOT NULL DEFAULT 60 AFTER total_biaya");
    if (!in_array('bagi_hasil_dokter', $tCols)) $pdo->exec("ALTER TABLE transactions ADD COLUMN bagi_hasil_dokter INT NOT NULL DEFAULT 0 AFTER persen_bagi_hasil");
    if (!in_array('bagian_klinik', $tCols)) $pdo->exec("ALTER TABLE transactions ADD COLUMN bagian_klinik INT NOT NULL DEFAULT 0 AFTER bagi_hasil_dokter");

    echo "All tables verified/updated successfully.\n";

    // Seed Super Admin Aldrich Joerellie (Kode: 040207) & Staff into `users`
    $adminHash = password_hash('040207', PASSWORD_BCRYPT);
    $staffHash = password_hash('password123', PASSWORD_BCRYPT);
    $docHash = password_hash('DOK-04020', PASSWORD_BCRYPT);

    $upsertUser = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role, spesialisasi, status, kode_akses)
        VALUES (?, ?, ?, ?, ?, 'approved', ?)
        ON DUPLICATE KEY UPDATE password = VALUES(password), nama_lengkap = VALUES(nama_lengkap), role = VALUES(role), spesialisasi = VALUES(spesialisasi), status = 'approved', kode_akses = VALUES(kode_akses)");

    $upsertUser->execute(['admin', $adminHash, 'Aldrich Joerellie', 'admin', 'Super Admin & Owner Klinik', '040207']);
    $upsertUser->execute(['aldrich', $adminHash, 'Aldrich Joerellie', 'admin', 'Super Admin & Owner Klinik', '040207']);
    $upsertUser->execute(['resepsionis', $staffHash, 'Kristoforus Vieri, S.Kom', 'resepsionis', 'Front Office & Kasir', NULL]);
    $upsertUser->execute(['asisten1', $staffHash, 'Juan Darren, A.Md.Kep', 'asisten', 'Asisten Medis 1 (Poli Anak)', NULL]);
    $upsertUser->execute(['asisten2', $staffHash, 'Siti Nurhaliza, A.Md.Kep', 'asisten', 'Asisten Medis 2 (Poli Gigi & Vaksin)', NULL]);

    // Seed Default Doctor into dedicated `doctors` table
    $chkDoc = $pdo->prepare("SELECT id FROM doctors WHERE username = 'dokter'");
    $chkDoc->execute();
    if (!$chkDoc->fetch()) {
        $insDoc = $pdo->prepare("INSERT INTO doctors (id, username, password, nama_lengkap, spesialisasi, no_str, no_hp, persen_bagi_hasil, status, kode_akses)
                                 VALUES (4, 'dokter', ?, 'dr. Aldrich Joerellie, Sp.A, B.Med', 'Dokter Spesialis Anak & Bedah Minor', 'STR-3374-04020', '081200000001', 60, 'approved', 'DOK-04020')
                                 ON DUPLICATE KEY UPDATE nama_lengkap = VALUES(nama_lengkap)");
        $insDoc->execute([$docHash]);
    }

    // Backfill transactions id_dokter and bagi_hasil_dokter where missing
    $pdo->exec("UPDATE transactions tx
                LEFT JOIN medical_records mr ON tx.id_antrean = mr.id_antrean
                LEFT JOIN doctors d ON mr.id_dokter = d.id
                SET tx.id_dokter = COALESCE(tx.id_dokter, d.id, 4),
                    tx.persen_bagi_hasil = COALESCE(d.persen_bagi_hasil, tx.persen_bagi_hasil, 60)
                WHERE tx.id_dokter IS NULL");
    $pdo->exec("UPDATE transactions
                SET bagi_hasil_dokter = ROUND((biaya_konsultasi + biaya_tindakan) * (persen_bagi_hasil / 100.0)),
                    bagian_klinik = total_biaya - ROUND((biaya_konsultasi + biaya_tindakan) * (persen_bagi_hasil / 100.0))
                WHERE bagi_hasil_dokter = 0 AND total_biaya > 0");

    // Fix any medical_records whose id_dokter pointed to a non-doctor user (like id=2 asisten1)
    $pdo->exec("UPDATE medical_records SET id_dokter = 4 WHERE id_dokter NOT IN (SELECT id FROM doctors)");

    // Seed / Ensure Medicines (Sirup, Drop, Tablet & Kapsul), Vaccines & Alkes exist
    $stmtMed = $pdo->prepare("INSERT IGNORE INTO medicines_stock (kode, nama_item, kategori, stok, min_stok, satuan, harga_satuan, deskripsi) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $meds = [
        // Obat-obatan Sirup, Drop & Sachet
        ['OBT-001', 'Paracetamol Drop 100mg/ml (15ml)', 'obat', 45, 10, 'Botol', 28000, 'Pereda demam & nyeri bayi/balita'],
        ['OBT-002', 'Paracetamol Sirup 120mg/5ml (60ml)', 'obat', 60, 15, 'Botol', 22000, 'Pereda demam anak rasa strawberry'],
        ['OBT-003', 'Amoxicillin Sirup Kering 125mg/5ml', 'obat', 35, 10, 'Botol', 35000, 'Antibiotik infeksi bakteri'],
        ['OBT-004', 'Cetirizine Drop 10mg/ml (10ml)', 'obat', 28, 8, 'Botol', 42000, 'Antihistamin alergi & gatal'],
        ['OBT-005', 'Zinc Sirup 20mg/5ml (60ml)', 'obat', 50, 10, 'Botol', 30000, 'Suplemen terapi diare balita'],
        ['OBT-006', 'Oralit Serbuk Sachet 200ml', 'obat', 120, 30, 'Sachet', 4500, 'Cairan rehidrasi elektrolit diare'],
        ['OBT-007', 'Ibuprofen Sirup 100mg/5ml (60ml)', 'obat', 40, 10, 'Botol', 32000, 'Antiinflamasi dan antipiretik anak'],
        ['OBT-008', 'Multivitamin Anak Curcuma Plus (100ml)', 'obat', 55, 12, 'Botol', 26000, 'Penambah nafsu makan & daya tahan'],
        // Obat-obatan Tablet & Kapsul
        ['OBT-009', 'Paracetamol Tablet 500mg (Strip 10 Tablet)', 'obat', 80, 15, 'Strip', 10000, 'Pereda demam & nyeri tablet untuk anak > 6 tahun'],
        ['OBT-010', 'Amoxicillin Kapsul 500mg (Strip 10 Kapsul)', 'obat', 60, 15, 'Strip', 18000, 'Antibiotik kapsul untuk infeksi bakteri'],
        ['OBT-011', 'Cefixime Kapsul 100mg (Strip 10 Kapsul)', 'obat', 40, 10, 'Strip', 45000, 'Antibiotik sefalosporin kapsul anak besar'],
        ['OBT-012', 'Vitamin C Tablet Hisap Anak (Botol 30 Tablet)', 'obat', 50, 10, 'Botol', 25000, 'Suplemen daya tahan tubuh tablet hisap rasa jeruk'],
        ['OBT-013', 'CTM Tablet 4mg (Strip 10 Tablet)', 'obat', 90, 20, 'Strip', 8000, 'Antihistamin tablet pereda alergi & pilek'],
        ['OBT-014', 'Zinc Tablet Dispersible 20mg (Strip 10 Tablet)', 'obat', 65, 15, 'Strip', 22000, 'Tablet larut terapi diare anak'],
        ['OBT-015', 'Probiotik L-Bio Kapsul (Strip 10 Kapsul)', 'obat', 45, 10, 'Strip', 65000, 'Suplemen kesehatan pencernaan & diare kapsul'],
        // Vaksinasi anak
        ['VKN-001', 'Vaksin Hepatitis B Rekombinan (Uniject)', 'vaksin', 25, 8, 'Dosis/Pcs', 95000, 'Imunisasi hepatitis B bayi baru lahir'],
        ['VKN-002', 'Vaksin BCG Freeze-Dried + Pelarut', 'vaksin', 20, 5, 'Ampul', 110000, 'Pencegahan TBC anak'],
        ['VKN-003', 'Vaksin Polio Tetes (bOPV 10 dosis)', 'vaksin', 30, 8, 'Vial', 75000, 'Imunisasi polio tetes oral'],
        ['VKN-004', 'Vaksin DTP-HB-Hib (Pentabio)', 'vaksin', 22, 6, 'Vial', 185000, 'Difteri, Tetanus, Pertusis, Hep B, Hib'],
        ['VKN-005', 'Vaksin Campak-Rubella (MR)', 'vaksin', 18, 5, 'Vial', 160000, 'Vaksin pencegahan campak & rubella'],
        ['VKN-006', 'Vaksin PCV 13 (Prevenar / Pneumokokus)', 'vaksin', 14, 4, 'Syringe', 650000, 'Pencegahan radang paru & selaput otak'],
        ['VKN-007', 'Vaksin Rotavirus Oral', 'vaksin', 16, 4, 'Tube', 340000, 'Pencegahan diare berat rotavirus'],
        ['VKN-008', 'Vaksin Influenza Anak Trivalent', 'vaksin', 15, 5, 'Pre-filled', 220000, 'Vaksin influenza tahunan anak'],
        // Alat medis & tindakan
        ['ALT-001', 'Masker Nebulizer Pediatric Size', 'alat_medis', 50, 15, 'Pcs', 35000, 'Masker uap inhalasi anak'],
        ['ALT-002', 'Spuit Disposable 1 cc / Tuberculin', 'alat_medis', 200, 50, 'Pcs', 3000, 'Alat suntik vaksinasi presisi'],
        ['ALT-003', 'Bahan Tambal Gigi Glass Ionomer (GIC)', 'alat_medis', 12, 3, 'Set', 175000, 'Penambalan gigi susu anak'],
        ['ALT-004', 'Anestesi Topikal Spray Gigi Rasa Buah', 'alat_medis', 8, 2, 'Botol', 140000, 'Mati rasa lokal cabut gigi susu']
    ];
    foreach ($meds as $m) {
        $stmtMed->execute($m);
    }

    echo "Separated `users` (Admin & Staff), `doctors` (Doctors & Revenue Share), `patients`, and seeded Tablet/Kapsul/Sirup medicines successfully.\n";
    echo "=== Database Migration & Setup Complete! ===\n";

} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage() . "\n";
    exit(1);
}

-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2026 at 07:27 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `klinik_anak_happy`
--

-- --------------------------------------------------------

--
-- Table structure for table `medical_records`
--

CREATE TABLE `medical_records` (
  `id` int(11) NOT NULL,
  `id_antrean` int(11) NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  `anamnesis` text DEFAULT NULL,
  `pemeriksaan_fisik` text DEFAULT NULL,
  `diagnosis` varchar(255) NOT NULL,
  `catatan_gigi` text DEFAULT NULL,
  `tindakan_medis` text DEFAULT NULL,
  `resep_obat` text DEFAULT NULL,
  `edukasi_ortu` text DEFAULT NULL,
  `jadwal_kontrol` date DEFAULT NULL,
  `biaya_layanan` int(11) DEFAULT 75000,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medical_records`
--

INSERT INTO `medical_records` (`id`, `id_antrean`, `id_pasien`, `id_dokter`, `anamnesis`, `pemeriksaan_fisik`, `diagnosis`, `catatan_gigi`, `tindakan_medis`, `resep_obat`, `edukasi_ortu`, `jadwal_kontrol`, `biaya_layanan`, `created_at`) VALUES
(1, 5, 5, 4, 'Anak terjatuh saat bersepeda, mengeluh perih di lutut kanan.', 'Terdapat vulnus excoriatum (luka lecet) di patella dextra 4x3 cm, kotor pasir, tidak ada fraktur.', 'Vulnus Excoriatum Regio Patella Dextra', NULL, 'Pembersihan luka dengan NaCl 0.9%, asepsis povidone iodine, dan dressing steril kassa sofratulle.', 'Paracetamol sirup 120mg/5ml (3x sehari 1 sendok takar bila nyeri), Salep Gentamicin 0.1% oles 2x sehari', 'Jaga luka tetap kering selama 3 hari, jangan digaruk bila mulai mengering.', NULL, 65000, '2026-11-18 07:14:50'),
(2, 2, 2, 4, 'Gigi geraham bawah berlubang, sekaligus jadwal vaksinasi', 'Tensi 100/65 mmHg, Suhu 37.1C, Karies media gigi 74', 'K02.1 - Karies Gigi Susu 74 & Imunisasi Rutin', 'Gigi 74: TAMBAL; Penambalan Gigi Susu Glass Ionomer (GIC)', 'Penambalan Gigi Susu Glass Ionomer (GIC)', '- Paracetamol Sirup 120mg/5ml (3x1 cth bila nyeri)', 'Hindari makanan manis dan lengket, sikat gigi 2x sehari', NULL, 75000, '2026-11-25 07:52:56'),
(3, 6, 6, 30, 'Pasien datang dengan keluhan: batuk berdahak dan demam parah 2 malam', '', 'covid', '', '', '', '', NULL, 75000, '2026-11-27 09:15:17');

-- --------------------------------------------------------

--
-- Table structure for table `medicines_stock`
--

CREATE TABLE `medicines_stock` (
  `id` int(11) NOT NULL,
  `kode` varchar(30) NOT NULL,
  `nama_item` varchar(100) NOT NULL,
  `kategori` enum('obat','vaksin','alat_medis') NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `min_stok` int(11) NOT NULL DEFAULT 10,
  `satuan` varchar(30) NOT NULL,
  `harga_satuan` int(11) NOT NULL DEFAULT 0,
  `deskripsi` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medicines_stock`
--

INSERT INTO `medicines_stock` (`id`, `kode`, `nama_item`, `kategori`, `stok`, `min_stok`, `satuan`, `harga_satuan`, `deskripsi`, `updated_at`) VALUES
(1, 'OBT-001', 'Paracetamol Drop 100mg/ml (15ml)', 'obat', 45, 10, 'Botol', 28000, 'Pereda demam & nyeri bayi/balita', '2026-11-18 07:14:50'),
(2, 'OBT-002', 'Paracetamol Sirup 120mg/5ml (60ml)', 'obat', 60, 15, 'Botol', 22000, 'Pereda demam anak rasa strawberry', '2026-11-18 07:14:50'),
(3, 'OBT-003', 'Amoxicillin Sirup Kering 125mg/5ml', 'obat', 35, 10, 'Botol', 35000, 'Antibiotik infeksi bakteri', '2026-11-18 07:14:50'),
(4, 'OBT-004', 'Cetirizine Drop 10mg/ml (10ml)', 'obat', 28, 8, 'Botol', 42000, 'Antihistamin alergi & gatal', '2026-11-18 07:14:50'),
(5, 'OBT-005', 'Zinc Sirup 20mg/5ml (60ml)', 'obat', 50, 10, 'Botol', 30000, 'Suplemen terapi diare balita', '2026-11-18 07:14:50'),
(6, 'OBT-006', 'Oralit Serbuk Sachet 200ml', 'obat', 120, 30, 'Sachet', 4500, 'Cairan rehidrasi elektrolit diare', '2026-11-18 07:14:50'),
(7, 'OBT-007', 'Ibuprofen Sirup 100mg/5ml (60ml)', 'obat', 40, 10, 'Botol', 32000, 'Antiinflamasi dan antipiretik anak', '2026-11-18 07:14:50'),
(8, 'OBT-008', 'Multivitamin Anak Curcuma Plus (100ml)', 'obat', 55, 12, 'Botol', 26000, 'Penambah nafsu makan & daya tahan', '2026-11-18 07:14:50'),
(9, 'VKN-001', 'Vaksin Hepatitis B Rekombinan (Uniject)', 'vaksin', 25, 8, 'Dosis/Pcs', 95000, 'Imunisasi hepatitis B bayi baru lahir', '2026-11-18 07:14:50'),
(10, 'VKN-002', 'Vaksin BCG Freeze-Dried + Pelarut', 'vaksin', 19, 5, 'Ampul', 110000, 'Pencegahan TBC anak', '2026-11-25 07:52:56'),
(11, 'VKN-003', 'Vaksin Polio Tetes (bOPV 10 dosis)', 'vaksin', 30, 8, 'Vial', 75000, 'Imunisasi polio tetes oral', '2026-11-18 07:14:50'),
(12, 'VKN-004', 'Vaksin DTP-HB-Hib (Pentabio)', 'vaksin', 22, 6, 'Vial', 185000, 'Difteri, Tetanus, Pertusis, Hep B, Hib', '2026-11-18 07:14:50'),
(13, 'VKN-005', 'Vaksin Campak-Rubella (MR)', 'vaksin', 18, 5, 'Vial', 160000, 'Vaksin pencegahan campak & rubella', '2026-11-18 07:14:50'),
(14, 'VKN-006', 'Vaksin PCV 13 (Prevenar / Pneumokokus)', 'vaksin', 14, 4, 'Syringe', 650000, 'Pencegahan radang paru & selaput otak', '2026-11-18 07:14:50'),
(15, 'VKN-007', 'Vaksin Rotavirus Oral', 'vaksin', 16, 4, 'Tube', 340000, 'Pencegahan diare berat rotavirus', '2026-11-18 07:14:50'),
(16, 'VKN-008', 'Vaksin Influenza Anak Trivalent', 'vaksin', 15, 5, 'Pre-filled', 220000, 'Vaksin influenza tahunan anak', '2026-11-18 07:14:50'),
(17, 'ALT-001', 'Masker Nebulizer Pediatric Size', 'alat_medis', 50, 15, 'Pcs', 35000, 'Masker uap inhalasi anak', '2026-11-18 07:14:50'),
(18, 'ALT-002', 'Spuit Disposable 1 cc / Tuberculin', 'alat_medis', 200, 50, 'Pcs', 3000, 'Alat suntik vaksinasi presisi', '2026-11-18 07:14:50'),
(19, 'ALT-003', 'Bahan Tambal Gigi Glass Ionomer (GIC)', 'alat_medis', 12, 3, 'Set', 175000, 'Penambalan gigi susu anak', '2026-11-18 07:14:50'),
(20, 'ALT-004', 'Anestesi Topikal Spray Gigi Rasa Buah', 'alat_medis', 8, 2, 'Botol', 140000, 'Mati rasa lokal cabut gigi susu', '2026-11-18 07:14:50');

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `id` int(11) NOT NULL,
  `kode_rm` varchar(25) NOT NULL,
  `nama_anak` varchar(100) NOT NULL,
  `nik` varchar(20) DEFAULT NULL,
  `tanggal_lahir` date NOT NULL,
  `jenis_kelamin` enum('L','P') NOT NULL,
  `nama_ortu` varchar(100) NOT NULL,
  `no_hp` varchar(25) NOT NULL,
  `alamat` text DEFAULT NULL,
  `golongan_darah` varchar(5) DEFAULT NULL,
  `riwayat_alergi` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`id`, `kode_rm`, `nama_anak`, `nik`, `tanggal_lahir`, `jenis_kelamin`, `nama_ortu`, `no_hp`, `alamat`, `golongan_darah`, `riwayat_alergi`, `created_at`) VALUES
(1, 'RM-2026-001', 'Kenzo Pratama', '3374012005190001', '2021-05-14', 'L', 'Budi Pratama', '081234567890', 'Jl. Cempaka Indah No. 12, Semarang', 'O', 'Tidak ada riwayat alergi', '2026-11-18 07:14:50'),
(2, 'RM-2026-002', 'Aisyah Putri Azzahra', '3374016508220002', '2022-08-25', 'P', 'Rina Wulandari', '081398765432', 'Jl. Melati Selatan No. 45, Semarang', 'A', 'Alergi Dingin', '2026-11-18 07:14:50'),
(3, 'RM-2026-003', 'Gibran Rakabuming Satria', '3374011202200003', '2020-02-12', 'L', 'Bambang Satria', '085711223344', 'Perum Bukit Asri Blok C-3, Semarang', 'B', 'Alergi Seafood', '2026-11-18 07:14:50'),
(4, 'RM-2026-004', 'Naura Kayla Shabira', '3374014901240004', '2024-01-09', 'P', 'dr. Fitriani Dewi', '087855443322', 'Jl. Pandanaran Barat No. 8, Semarang', 'AB', 'Tidak ada', '2026-11-18 07:14:50'),
(5, 'RM-2026-005', 'Rafi Ahmad Fauzan', '3374011507180005', '2018-07-15', 'L', 'Ahmad Ridwan', '081900112233', 'Jl. Majapahit Raya No. 102, Semarang', 'O', 'Alergi Penisilin', '2026-11-18 07:14:50'),
(6, 'RM-2026-0006', 'Khim simon', '', '2026-11-11', 'L', 'mamah simon', '00000000000', 'Semarang', '-', 'Udang', '2026-11-27 09:11:41'),
(7, 'RM-2026-0007', 'pp', '', '2019-02-03', 'L', 'pp', '0293939393939', '', 'B', 'ikan', '2026-12-04 06:09:52');

-- --------------------------------------------------------

--
-- Table structure for table `queues`
--

CREATE TABLE `queues` (
  `id` int(11) NOT NULL,
  `nomor_antrean` varchar(15) NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `poli_tujuan` enum('umum','gigi','vaksin','tindakan') NOT NULL,
  `keluhan_awal` text DEFAULT NULL,
  `status` enum('menunggu_asisten','ruang_asisten','menunggu_dokter','ruang_dokter','kasir','selesai','batal') NOT NULL DEFAULT 'menunggu_asisten',
  `estimasi_menit` int(11) DEFAULT 15,
  `waktu_daftar` timestamp NULL DEFAULT current_timestamp(),
  `waktu_panggil_asisten` datetime DEFAULT NULL,
  `waktu_selesai_asisten` datetime DEFAULT NULL,
  `waktu_panggil_dokter` datetime DEFAULT NULL,
  `waktu_selesai_dokter` datetime DEFAULT NULL,
  `waktu_selesai_kasir` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `queues`
--

INSERT INTO `queues` (`id`, `nomor_antrean`, `id_pasien`, `poli_tujuan`, `keluhan_awal`, `status`, `estimasi_menit`, `waktu_daftar`, `waktu_panggil_asisten`, `waktu_selesai_asisten`, `waktu_panggil_dokter`, `waktu_selesai_dokter`, `waktu_selesai_kasir`) VALUES
(1, 'U-001', 1, 'umum', 'Demam tinggi 2 hari, batuk berdahak dan pilek', 'ruang_dokter', 10, '2026-12-04 06:08:22', '2026-11-18 13:39:50', '2026-11-18 13:54:50', '2026-11-18 14:09:50', NULL, NULL),
(2, 'G-001', 2, 'gigi', 'Gigi geraham bawah berlubang dan mengeluh sakit saat mengunyah', 'kasir', 12, '2026-12-04 06:08:22', '2026-11-18 14:10:50', '2026-11-25 14:52:56', NULL, '2026-11-25 08:52:56', NULL),
(3, 'V-001', 3, 'vaksin', 'Jadwal suntik Vaksin Influenza Tahunan dan PCV booster', 'ruang_asisten', 15, '2026-12-04 06:08:22', '2026-11-27 16:12:55', '2026-11-27 16:05:41', NULL, NULL, NULL),
(4, 'U-002', 4, 'umum', 'Cek tumbuh kembang bayi 1 tahun dan bintik merah di punggung', 'ruang_asisten', 18, '2026-12-04 06:08:22', '2026-11-27 16:13:05', NULL, NULL, NULL, NULL),
(5, 'T-001', 5, 'tindakan', 'Luka lecet di lutut kanan akibat jatuh dari sepeda dan perlu dibersihkan', 'kasir', 5, '2026-12-04 06:08:22', '2026-11-18 13:24:50', '2026-11-18 13:34:50', '2026-11-18 13:59:50', NULL, NULL),
(6, 'U-003', 6, 'umum', 'batuk berdahak dan demam parah 2 malam', 'selesai', 15, '2026-12-04 06:08:22', '2026-11-27 16:13:10', '2026-11-27 16:14:44', '2026-11-27 16:14:53', '2026-11-27 16:15:17', '2026-11-27 16:15:37'),
(7, 'U-004', 7, 'umum', '', 'menunggu_asisten', 15, '2026-12-04 06:09:54', NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `no_nota` varchar(35) NOT NULL,
  `id_antrean` int(11) NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `id_kasir` int(11) DEFAULT NULL,
  `biaya_konsultasi` int(11) NOT NULL DEFAULT 75000,
  `biaya_tindakan` int(11) NOT NULL DEFAULT 0,
  `biaya_obat_vaksin` int(11) NOT NULL DEFAULT 0,
  `biaya_admin` int(11) NOT NULL DEFAULT 10000,
  `total_biaya` int(11) NOT NULL DEFAULT 85000,
  `metode_pembayaran` enum('tunai','qris','debit','transfer') DEFAULT 'tunai',
  `status_bayar` enum('belum_bayar','lunas') NOT NULL DEFAULT 'belum_bayar',
  `catatan` varchar(255) DEFAULT NULL,
  `waktu_bayar` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `no_nota`, `id_antrean`, `id_pasien`, `id_kasir`, `biaya_konsultasi`, `biaya_tindakan`, `biaya_obat_vaksin`, `biaya_admin`, `total_biaya`, `metode_pembayaran`, `status_bayar`, `catatan`, `waktu_bayar`, `created_at`) VALUES
(1, 'NOTA-20261106-0001', 5, 5, 1, 75000, 65000, 35000, 10000, 185000, 'qris', 'belum_bayar', 'Pembersihan luka + obat sirup & salep', NULL, '2026-11-18 07:14:50'),
(2, 'NOTA-20261125-0002', 2, 2, NULL, 75000, 150000, 117000, 10000, 352000, 'tunai', 'belum_bayar', 'Poli Gigi - K02.1 - Karies Gigi Susu 74 & Imunisasi Rutin (Vaksin: Vaksin BCG Freeze-Dried + Pelarut)', NULL, '2026-11-25 07:52:56'),
(3, 'NOTA-20261127-0006', 6, 6, 30, 75000, 0, 0, 10000, 85000, 'tunai', 'lunas', 'Poli Umum - covid', '2026-11-27 16:15:37', '2026-11-27 09:15:17');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('resepsionis','asisten','dokter','admin') NOT NULL,
  `spesialisasi` varchar(100) DEFAULT NULL,
  `no_str` varchar(50) DEFAULT NULL,
  `no_hp` varchar(25) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved',
  `kode_akses` varchar(50) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `verified_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `role`, `spesialisasi`, `no_str`, `no_hp`, `email`, `status`, `kode_akses`, `verified_at`, `verified_by`, `created_at`) VALUES
(1, 'resepsionis', '$2y$12$.b1JdDYQ0FmPaLhXyryT9u53tj9wm4UeFC9eZOaPO67uwi2Hr7s4i', 'Kristoforus Vieri, S.Kom', 'resepsionis', 'Front Office & Kasir', NULL, NULL, NULL, 'approved', NULL, NULL, NULL, '2026-11-18 07:14:50'),
(2, 'asisten1', '$2y$12$.b1JdDYQ0FmPaLhXyryT9u53tj9wm4UeFC9eZOaPO67uwi2Hr7s4i', 'Juan Darren, A.Md.Kep', 'asisten', 'Asisten Medis 1 (Poli Anak)', NULL, NULL, NULL, 'approved', NULL, NULL, NULL, '2026-11-18 07:14:50'),
(3, 'asisten2', '$2y$12$.b1JdDYQ0FmPaLhXyryT9u53tj9wm4UeFC9eZOaPO67uwi2Hr7s4i', 'Siti Nurhaliza, A.Md.Kep', 'asisten', 'Asisten Medis 2 (Poli Gigi & Vaksin)', NULL, NULL, NULL, 'approved', NULL, NULL, NULL, '2026-11-18 07:14:50'),
(4, 'dokter', '$2y$12$8vy2gIfzCBdXZJfGSH/5we9GfOyF5gh4Err640J003kgpiIDdjxzy', 'dr. Aldrich Joerellie, Sp.A, B.Med', 'dokter', 'Dokter Spesialis Anak & Bedah Minor', NULL, NULL, NULL, 'approved', 'DOK-04020', NULL, NULL, '2026-11-18 07:14:50'),
(5, 'admin', '$2y$12$UtkrV/YLyd2iBy21Lswj7OcL1Ko8k6H3qEAghWA0m9MNvNg3hgOLG', 'Aldrich Joerellie', 'admin', 'Super Admin & Owner Klinik', NULL, NULL, NULL, 'approved', '040207', NULL, NULL, '2026-11-18 07:14:50'),
(7, 'aldrich', '$2y$12$UtkrV/YLyd2iBy21Lswj7OcL1Ko8k6H3qEAghWA0m9MNvNg3hgOLG', 'Aldrich Joerellie', 'admin', 'Super Admin & Owner Klinik', NULL, NULL, NULL, 'approved', '040207', NULL, NULL, '2026-11-23 04:38:13'),
(12, 'dr_budi', '$2y$12$osGIYdSRl9DFDbiAKu/rROMpFNzHwysLq8qR0ePId5ldour4S7ODm', 'dr. Budi Setiawan, Sp.A', 'dokter', 'Dokter Spesialis Anak (Sp.A)', 'STR-3374-2026-99', '081298765432', 'drbudi@gmail.com', 'approved', 'DOK-16968', '2026-11-23 11:57:43', 'Aldrich Joerellie', '2026-11-23 04:57:42'),
(13, 'dr.kris', '$2y$12$hVbgzxPiaGVjd9OTPzqVK./PwxcBVdZ2w8UOwGZ6tw3ZtpvB6uGta', 'KristoForus', 'dokter', 'Dokter Spesialis Anak (Sp.A)', '1234', '0888888888', 'kris@gmail.com', 'approved', 'DOK-41917', '2026-11-23 12:07:19', 'Aldrich Joerellie', '2026-11-23 05:07:02'),
(14, 'dr.theo', '$2y$12$4Vu/u4qMnscDDgt8AGoLaeT/SxIhTe6ou895vhFEV9hNSMNHfyH.K', 'Theo', 'dokter', 'Dokter Gigi Spesialis Kedokteran Gigi Anak (Sp.KGA)', '332781', '081327333407', 'ajoerellie@gmail.com', 'approved', 'DOK-84664', '2026-11-23 12:08:57', 'Aldrich Joerellie', '2026-11-23 05:08:42'),
(15, 'dr.pale', '$2y$12$sfOc2crIy//mw7RsZxyyEuS25Jwxi6dqOUZmGOorFn0YvqzZXZeDq', 'Varely', 'dokter', 'Dokter Umum Konselor Vaksinasi Anak', '332781', '082152948967', 'ajoerellie@gmail.com', 'approved', 'DOK-18698', '2026-11-23 12:22:14', 'Aldrich Joerellie', '2026-11-23 05:22:03'),
(16, 'dr.kriss', '$2y$12$shLKWCynB0AuJyP.khDIrO9qUWjpSR3QtwIhTDEaNOMlQf3HlwHLe', 'Kristo', 'dokter', 'Dokter Umum Konselor Vaksinasi Anak', '332781', '082328646326', 'ajoerellie@gmail.com', 'approved', 'DOK-46185', '2026-11-23 12:36:30', 'Aldrich Joerellie', '2026-11-23 05:35:40'),
(23, 'dr.krisyt', '$2y$12$S.aJIsVAXNo/v0wKUwOTy.JEy/XyH.zsRxgQ3TtjTUKPz1PsKX7Oa', 'KristoForus', 'dokter', 'Dokter Spesialis Anak (Sp.A)', '332781', '082373625322', 'ajoerellie@gmail.com', 'approved', 'DOK-91267', '2026-11-27 15:36:40', 'Aldrich Joerellie', '2026-11-27 08:36:12'),
(30, 'dr.riko', '$2y$12$JqZDuxQvw4SojkCXua6YOu2Z1WIc53yoQg/I2FtDTZV398fFl6GGy', 'Riko kusdarto', 'dokter', 'Dokter Gigi Spesialis Kedokteran Gigi Anak (Sp.KGA)', '67', '081215889082', 'kiss@gmail.com', 'approved', 'DOK-65899', '2026-11-27 16:09:19', 'Aldrich Joerellie', '2026-11-27 09:08:53');

-- --------------------------------------------------------

--
-- Table structure for table `vaccination_records`
--

CREATE TABLE `vaccination_records` (
  `id` int(11) NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `id_antrean` int(11) DEFAULT NULL,
  `id_dokter` int(11) DEFAULT NULL,
  `nama_vaksin` varchar(100) NOT NULL,
  `dosis_ke` int(11) DEFAULT 1,
  `nomor_batch` varchar(50) DEFAULT NULL,
  `tanggal_vaksin` date NOT NULL,
  `jadwal_vaksin_berikutnya` date DEFAULT NULL,
  `catatan_reaksi` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vaccination_records`
--

INSERT INTO `vaccination_records` (`id`, `id_pasien`, `id_antrean`, `id_dokter`, `nama_vaksin`, `dosis_ke`, `nomor_batch`, `tanggal_vaksin`, `jadwal_vaksin_berikutnya`, `catatan_reaksi`, `created_at`) VALUES
(1, 1, NULL, NULL, 'Vaksin Hepatitis B Rekombinan', 1, 'HB-2021-992', '2021-05-14', '2021-06-14', 'Tidak ada KIPI / reaksi negatif', '2026-11-18 07:14:50'),
(2, 1, NULL, NULL, 'Vaksin BCG + Polio 1', 1, 'BCG-8821', '2021-06-20', '2021-08-20', 'Muncul indurasi normal di lengan kanan atas', '2026-11-18 07:14:50'),
(3, 3, NULL, NULL, 'Vaksin DTP-HB-Hib (Pentabio)', 3, 'PENTA-091A', '2020-08-15', '2021-08-15', 'Demam ringan pasca suntik, reda dengan paracetamol', '2026-11-18 07:14:50'),
(4, 2, 2, 4, 'Vaksin BCG Freeze-Dried + Pelarut', 1, 'BATCH-2026-VKN01', '2026-11-25', NULL, 'Diberikan tanpa kontraindikasi / tanpa KIPI', '2026-11-25 07:52:56');

-- --------------------------------------------------------

--
-- Table structure for table `vital_signs`
--

CREATE TABLE `vital_signs` (
  `id` int(11) NOT NULL,
  `id_antrean` int(11) NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `id_asisten` int(11) DEFAULT NULL,
  `tensi_darah` varchar(30) DEFAULT NULL,
  `berat_badan` decimal(5,2) NOT NULL,
  `tinggi_badan` decimal(5,2) NOT NULL,
  `suhu_tubuh` decimal(4,1) NOT NULL,
  `lingkar_kepala` decimal(4,1) DEFAULT NULL,
  `status_gizi` varchar(50) DEFAULT 'Normal',
  `catatan_asisten` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vital_signs`
--

INSERT INTO `vital_signs` (`id`, `id_antrean`, `id_pasien`, `id_asisten`, `tensi_darah`, `berat_badan`, `tinggi_badan`, `suhu_tubuh`, `lingkar_kepala`, `status_gizi`, `catatan_asisten`, `created_at`) VALUES
(1, 1, 1, 2, '100/65 mmHg', 16.50, 102.00, 38.6, 49.5, 'Gizi Baik (Normal)', 'Anak rewel, suhu naik dari 36.6C menjadi 38.6C, nafas sedikit berbunyi grek-grek.', '2026-11-27 05:00:00'),
(2, 3, 3, 5, '100/65 mmHg', 21.00, 117.00, 39.6, 51.0, 'Gizi Baik (Normal)', 'Kondisi anak aktif dan bugar, siap menerima suntikan vaksin.', '2026-11-18 07:14:50'),
(3, 5, 5, 3, '100/65 mmHg', 26.20, 126.00, 36.7, 52.0, 'Normal', 'Luka abrasi lutut kanan, tidak ada perdarahan aktif.', '2026-11-18 07:14:50'),
(4, 2, 2, NULL, '100/65 mmHg', 15.40, 99.50, 37.1, 48.5, 'Gizi Baik (Normal)', '[Vaksin Disiapkan Asisten: Vaksin Influenza Anak Trivalent] Tensi stabil, anak kooperatif', '2026-11-25 07:52:56'),
(5, 6, 6, 30, '100/65 mmHg', 9.00, 80.00, 39.0, 40.0, 'Gizi Baik (Normal)', 'anaknya baru lahir', '2026-11-27 09:14:44');

-- --------------------------------------------------------

--
-- Table structure for table `vital_signs_logs`
--

CREATE TABLE `vital_signs_logs` (
  `id` int(11) NOT NULL,
  `id_antrean` int(11) NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `id_asisten` int(11) DEFAULT NULL,
  `nama_asisten` varchar(100) DEFAULT NULL,
  `tensi_darah` varchar(30) DEFAULT NULL,
  `berat_badan` decimal(5,2) NOT NULL,
  `tinggi_badan` decimal(5,2) NOT NULL,
  `suhu_tubuh` decimal(4,1) NOT NULL,
  `lingkar_kepala` decimal(4,1) DEFAULT NULL,
  `status_gizi` varchar(50) DEFAULT 'Normal',
  `catatan_asisten` text DEFAULT NULL,
  `perubahan_ringkas` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vital_signs_logs`
--

INSERT INTO `vital_signs_logs` (`id`, `id_antrean`, `id_pasien`, `id_asisten`, `nama_asisten`, `tensi_darah`, `berat_badan`, `tinggi_badan`, `suhu_tubuh`, `lingkar_kepala`, `status_gizi`, `catatan_asisten`, `perubahan_ringkas`, `created_at`) VALUES
(1, 1, 1, 2, 'Juan Darren, A.Md.Kep', '95/60 mmHg', 16.50, 102.00, 36.6, 49.5, 'Normal', 'Anak rewel, suhu cukup tinggi, nafas sedikit berbunyi grek-grek.', 'Pengukuran Awal (Baseline Pemeriksaan Asisten)', '2026-11-27 12:00:00'),
(2, 1, 1, 2, 'Juan Darren, A.Md.Kep', '100/65 mmHg', 16.50, 102.00, 38.6, 49.5, 'Gizi Baik (Normal)', 'Anak rewel, suhu naik dari 36.6C menjadi 38.6C, nafas sedikit berbunyi grek-grek.', 'Suhu: 36.6°C → 38.6°C (Naik +2.0°C) • Tensi: 95/60 mmHg → 100/65 mmHg', '2026-11-27 15:48:00'),
(3, 3, 3, 2, 'Juan Darren, A.Md.Kep', '100/65 mmHg', 21.00, 117.00, 37.0, 51.0, 'Gizi Baik (Normal)', 'Kondisi anak aktif dan bugar, siap menerima suntikan vaksin.', 'Pengukuran Awal (Pemeriksaan Pertama Asisten)', '2026-11-18 14:14:50'),
(4, 3, 3, 5, 'Aldrich Joerellie', '100/65 mmHg', 21.00, 117.00, 39.6, 51.0, 'Gizi Baik (Normal)', 'Kondisi anak aktif dan bugar, siap menerima suntikan vaksin.', 'Suhu: 37°C → 39.6°C (Naik +2.6°C)', '2026-11-27 16:05:41'),
(5, 6, 6, 30, 'Riko kusdarto', '100/65 mmHg', 9.00, 80.00, 39.0, 40.0, 'Gizi Baik (Normal)', 'anaknya baru lahir', 'Pengukuran Awal (Pemeriksaan Pertama Asisten)', '2026-11-27 16:14:44');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `medical_records`
--
ALTER TABLE `medical_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_mr_queue` (`id_antrean`),
  ADD KEY `fk_mr_patient` (`id_pasien`);

--
-- Indexes for table `medicines_stock`
--
ALTER TABLE `medicines_stock`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_rm` (`kode_rm`);

--
-- Indexes for table `queues`
--
ALTER TABLE `queues`
  ADD PRIMARY KEY (`id`),
  ADD KEY `waktu_daftar` (`waktu_daftar`),
  ADD KEY `status` (`status`),
  ADD KEY `fk_queue_patient` (`id_pasien`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_nota` (`no_nota`),
  ADD KEY `fk_tx_queue` (`id_antrean`),
  ADD KEY `fk_tx_patient` (`id_pasien`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `vaccination_records`
--
ALTER TABLE `vaccination_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_vac_patient` (`id_pasien`);

--
-- Indexes for table `vital_signs`
--
ALTER TABLE `vital_signs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_vital_queue` (`id_antrean`),
  ADD KEY `fk_vital_patient` (`id_pasien`);

--
-- Indexes for table `vital_signs_logs`
--
ALTER TABLE `vital_signs_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_antrean` (`id_antrean`),
  ADD KEY `id_pasien` (`id_pasien`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `medical_records`
--
ALTER TABLE `medical_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `medicines_stock`
--
ALTER TABLE `medicines_stock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `queues`
--
ALTER TABLE `queues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `vaccination_records`
--
ALTER TABLE `vaccination_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `vital_signs`
--
ALTER TABLE `vital_signs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `vital_signs_logs`
--
ALTER TABLE `vital_signs_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `medical_records`
--
ALTER TABLE `medical_records`
  ADD CONSTRAINT `fk_mr_patient` FOREIGN KEY (`id_pasien`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_mr_queue` FOREIGN KEY (`id_antrean`) REFERENCES `queues` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `queues`
--
ALTER TABLE `queues`
  ADD CONSTRAINT `fk_queue_patient` FOREIGN KEY (`id_pasien`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_tx_patient` FOREIGN KEY (`id_pasien`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tx_queue` FOREIGN KEY (`id_antrean`) REFERENCES `queues` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `vaccination_records`
--
ALTER TABLE `vaccination_records`
  ADD CONSTRAINT `fk_vac_patient` FOREIGN KEY (`id_pasien`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `vital_signs`
--
ALTER TABLE `vital_signs`
  ADD CONSTRAINT `fk_vital_patient` FOREIGN KEY (`id_pasien`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_vital_queue` FOREIGN KEY (`id_antrean`) REFERENCES `queues` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

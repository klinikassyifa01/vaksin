-- Script untuk menambahkan tabel modul Pelayanan Vaksinasi ke database SIMKES Khanza
-- Database: 28112023 (SIMKES Khanza)

USE 28112023;

-- Table structure for permohonan_vaksinasi
CREATE TABLE IF NOT EXISTS `permohonan_vaksinasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_rkm_medis` varchar(15) NOT NULL,
  `no_paspor` varchar(20) NOT NULL,
  `negara_tujuan` varchar(50) DEFAULT NULL,
  `tgl_berangkat` date DEFAULT NULL,
  `jenis_vaksinasi` enum('Meningitis','Polio','Yellow Fever','Hepatitis A','Hepatitis B','Typhoid','Japanese Encephalitis','Lainnya') NOT NULL,
  `nama_travel` varchar(100) DEFAULT NULL,
  `alamat_travel` text DEFAULT NULL,
  `tgl_permohonan` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `keterangan` text DEFAULT NULL,
  `petugas_input` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `no_rkm_medis` (`no_rkm_medis`),
  KEY `tgl_permohonan` (`tgl_permohonan`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='Tabel Permohonan Vaksinasi';

-- Table structure for penapisan_vaksinasi
CREATE TABLE IF NOT EXISTS `penapisan_vaksinasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_rkm_medis` varchar(15) NOT NULL,
  `tgl_penapisan` datetime DEFAULT CURRENT_TIMESTAMP,
  `demam` enum('ya','tidak') DEFAULT 'tidak',
  `suhu_tubuh` decimal(4,2) DEFAULT NULL,
  `batuk_pilek` enum('ya','tidak') DEFAULT 'tidak',
  `sesak_nafas` enum('ya','tidak') DEFAULT 'tidak',
  `mual_muntah` enum('ya','tidak') DEFAULT 'tidak',
  `diare` enum('ya','tidak') DEFAULT 'tidak',
  `riwayat_alergi` enum('ya','tidak') DEFAULT 'tidak',
  `keterangan_alergi` text DEFAULT NULL,
  `hamil_menyusui` enum('ya','tidak') DEFAULT 'tidak',
  `usia_kehamilan` varchar(20) DEFAULT NULL,
  `riwayat_penyakit` text DEFAULT NULL,
  `konsumsi_obat` enum('ya','tidak') DEFAULT 'tidak',
  `keterangan_obat` text DEFAULT NULL,
  `tekanan_darah` varchar(20) DEFAULT NULL,
  `nadi` varchar(10) DEFAULT NULL,
  `bb` decimal(5,2) DEFAULT NULL,
  `tb` decimal(5,2) DEFAULT NULL,
  `kesimpulan` enum('layak','tidak_layak','perlu_konsultasi') DEFAULT 'layak',
  `catatan` text DEFAULT NULL,
  `petugas` varchar(50) DEFAULT NULL,
  `nip_petugas` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `no_rkm_medis` (`no_rkm_medis`),
  KEY `tgl_penapisan` (`tgl_penapisan`),
  KEY `kesimpulan` (`kesimpulan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='Tabel Penapisan Vaksinasi';

-- Table structure for persetujuan_vaksinasi
CREATE TABLE IF NOT EXISTS `persetujuan_vaksinasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_rkm_medis` varchar(15) NOT NULL,
  `tgl_persetujuan` datetime DEFAULT CURRENT_TIMESTAMP,
  `setuju_vaksinasi` enum('ya','tidak') DEFAULT 'ya',
  `nama_wali` varchar(100) DEFAULT NULL,
  `hubungan_wali` enum('Ayah','Ibu','Suami','Istri','Anak','Saudara','Lainnya') DEFAULT NULL,
  `no_ktp_wali` varchar(20) DEFAULT NULL,
  `alamat_wali` text DEFAULT NULL,
  `no_tlp_wali` varchar(20) DEFAULT NULL,
  `tanda_tangan` text DEFAULT NULL COMMENT 'Base64 encoded signature',
  `pernyataan_risiko` enum('ya','tidak') DEFAULT 'ya',
  `pernyataan_kebenaran_data` enum('ya','tidak') DEFAULT 'ya',
  `status` enum('pending','completed','cancelled') DEFAULT 'pending',
  `keterangan` text DEFAULT NULL,
  `petugas_input` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `no_rkm_medis` (`no_rkm_medis`),
  KEY `tgl_persetujuan` (`tgl_persetujuan`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='Tabel Persetujuan Vaksinasi';

-- Table structure for pelaksanaan_vaksinasi
CREATE TABLE IF NOT EXISTS `pelaksanaan_vaksinasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_rkm_medis` varchar(15) NOT NULL,
  `tgl_vaksinasi` datetime DEFAULT CURRENT_TIMESTAMP,
  `jenis_vaksin` varchar(100) NOT NULL,
  `nama_vaksin` varchar(100) NOT NULL,
  `batch_number` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `dosis` varchar(20) DEFAULT NULL,
  `cara_pemberian` enum('Injeksi IM','Injeksi SC','Oral','Intranasal') DEFAULT 'Injeksi IM',
  `lokasi_suntik` varchar(50) DEFAULT NULL,
  `reaksi_langsung` enum('tidak ada','demam ringan','nyeri lokal','bengkak','lainnya') DEFAULT 'tidak ada',
  `keterangan_reaksi` text DEFAULT NULL,
  `petugas_vaksin` varchar(50) NOT NULL,
  `nip_petugas` varchar(20) DEFAULT NULL,
  `sertifikat_no` varchar(50) DEFAULT NULL,
  `status` enum('selesai','pending','batal') DEFAULT 'selesai',
  `keterangan` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `no_rkm_medis` (`no_rkm_medis`),
  KEY `tgl_vaksinasi` (`tgl_vaksinasi`),
  KEY `jenis_vaksin` (`jenis_vaksin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='Tabel Pelaksanaan Vaksinasi';

-- Table structure for monitoring_vaksinasi
CREATE TABLE IF NOT EXISTS `monitoring_vaksinasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_rkm_medis` varchar(15) NOT NULL,
  `pelaksanaan_id` int(11) NOT NULL,
  `tgl_monitoring` datetime DEFAULT CURRENT_TIMESTAMP,
  `hari_ke` int(3) DEFAULT NULL,
  `keluhan` text DEFAULT NULL,
  `suhu_tubuh` decimal(4,2) DEFAULT NULL,
  `tekanan_darah` varchar(20) DEFAULT NULL,
  `kondisi_umum` enum('baik','sedang','buruk') DEFAULT 'baik',
  `efek_samping` enum('tidak ada','ringan','sedang','berat') DEFAULT 'tidak ada',
  `keterangan_efek` text DEFAULT NULL,
  `tindakan` text DEFAULT NULL,
  `petugas` varchar(50) DEFAULT NULL,
  `status` enum('normal','perlu_observasi','perlu_tindakan') DEFAULT 'normal',
  PRIMARY KEY (`id`),
  KEY `no_rkm_medis` (`no_rkm_medis`),
  KEY `pelaksanaan_id` (`pelaksanaan_id`),
  KEY `tgl_monitoring` (`tgl_monitoring`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='Tabel Monitoring Pasca Vaksinasi';

-- Add foreign key constraints
ALTER TABLE `permohonan_vaksinasi` 
ADD CONSTRAINT `fk_permohonan_pasien` 
FOREIGN KEY (`no_rkm_medis`) REFERENCES `pasien` (`no_rkm_medis`) 
ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE `penapisan_vaksinasi` 
ADD CONSTRAINT `fk_penapisan_pasien` 
FOREIGN KEY (`no_rkm_medis`) REFERENCES `pasien` (`no_rkm_medis`) 
ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE `persetujuan_vaksinasi` 
ADD CONSTRAINT `fk_persetujuan_pasien` 
FOREIGN KEY (`no_rkm_medis`) REFERENCES `pasien` (`no_rkm_medis`) 
ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE `pelaksanaan_vaksinasi` 
ADD CONSTRAINT `fk_pelaksanaan_pasien` 
FOREIGN KEY (`no_rkm_medis`) REFERENCES `pasien` (`no_rkm_medis`) 
ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE `monitoring_vaksinasi` 
ADD CONSTRAINT `fk_monitoring_pasien` 
FOREIGN KEY (`no_rkm_medis`) REFERENCES `pasien` (`no_rkm_medis`) 
ON UPDATE CASCADE ON DELETE RESTRICT,
ADD CONSTRAINT `fk_monitoring_pelaksanaan` 
FOREIGN KEY (`pelaksanaan_id`) REFERENCES `pelaksanaan_vaksinasi` (`id`) 
ON UPDATE CASCADE ON DELETE CASCADE;

-- Create indexes for better performance
CREATE INDEX `idx_permohonan_tgl_jenis` ON `permohonan_vaksinasi` (`tgl_permohonan`, `jenis_vaksinasi`);
CREATE INDEX `idx_penapisan_tgl_kesimpulan` ON `penapisan_vaksinasi` (`tgl_penapisan`, `kesimpulan`);
CREATE INDEX `idx_persetujuan_tgl_status` ON `persetujuan_vaksinasi` (`tgl_persetujuan`, `status`);
CREATE INDEX `idx_pelaksanaan_tgl_jenis` ON `pelaksanaan_vaksinasi` (`tgl_vaksinasi`, `jenis_vaksin`);
CREATE INDEX `idx_monitoring_tgl_status` ON `monitoring_vaksinasi` (`tgl_monitoring`, `status`);

-- Insert sample data jika diperlukan (opsional)
-- INSERT INTO permohonan_vaksinasi (no_rkm_medis, no_paspor, negara_tujuan, jenis_vaksinasi, nama_travel) 
-- VALUES ('005001', 'P1234567', 'Arab Saudi', 'Meningitis', 'Travel Haji Makmur');

SELECT 'Tabel modul Pelayanan Vaksinasi berhasil dibuat!' as status;
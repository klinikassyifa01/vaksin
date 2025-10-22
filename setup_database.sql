-- Database setup script for Pelayanan Vaksinasi
-- Run this script in MySQL to create the database and tables

CREATE DATABASE IF NOT EXISTS pelayanan_vaksinasi CHARACTER SET utf8 COLLATE utf8_general_ci;
USE pelayanan_vaksinasi;

-- Table structure for pasien
CREATE TABLE IF NOT EXISTS `pasien` (
  `no_rkm_medis` varchar(15) NOT NULL,
  `nm_pasien` varchar(40) NOT NULL,
  `jk` enum('L','P') NOT NULL,
  `tmp_lahir` varchar(15) NOT NULL,
  `tgl_lahir` date NOT NULL,
  `alamat` varchar(200) NOT NULL,
  `no_tlp` varchar(40) DEFAULT NULL,
  `email` varchar(50) DEFAULT NULL,
  `pekerjaan` varchar(60) DEFAULT NULL,
  PRIMARY KEY (`no_rkm_medis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table structure for permohonan_vaksinasi
CREATE TABLE IF NOT EXISTS `permohonan_vaksinasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_rkm_medis` varchar(15) NOT NULL,
  `no_paspor` varchar(20) NOT NULL,
  `negara_tujuan` varchar(50) DEFAULT NULL,
  `tgl_berangkat` date DEFAULT NULL,
  `jenis_vaksinasi` varchar(50) NOT NULL,
  `nama_travel` varchar(100) DEFAULT NULL,
  `alamat_travel` text DEFAULT NULL,
  `tgl_permohonan` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  PRIMARY KEY (`id`),
  KEY `no_rkm_medis` (`no_rkm_medis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table structure for penapisan_vaksinasi
CREATE TABLE IF NOT EXISTS `penapisan_vaksinasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_rkm_medis` varchar(15) NOT NULL,
  `demam` enum('ya','tidak') DEFAULT 'tidak',
  `batuk_pilek` enum('ya','tidak') DEFAULT 'tidak',
  `sesak_nafas` enum('ya','tidak') DEFAULT 'tidak',
  `mual_muntah` enum('ya','tidak') DEFAULT 'tidak',
  `diare` enum('ya','tidak') DEFAULT 'tidak',
  `riwayat_alergi` enum('ya','tidak') DEFAULT 'tidak',
  `keterangan_alergi` text DEFAULT NULL,
  `hamil_menyusui` enum('ya','tidak') DEFAULT 'tidak',
  `riwayat_penyakit` text DEFAULT NULL,
  `kesimpulan` enum('layak','tidak_layak') DEFAULT 'layak',
  `catatan` text DEFAULT NULL,
  `tgl_penapisan` datetime DEFAULT CURRENT_TIMESTAMP,
  `petugas` varchar(50) DEFAULT 'Admin',
  PRIMARY KEY (`id`),
  KEY `no_rkm_medis` (`no_rkm_medis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Table structure for persetujuan_vaksinasi
CREATE TABLE IF NOT EXISTS `persetujuan_vaksinasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_rkm_medis` varchar(15) NOT NULL,
  `setuju_vaksinasi` enum('ya','tidak') DEFAULT 'ya',
  `nama_wali` varchar(100) DEFAULT NULL,
  `hubungan_wali` varchar(50) DEFAULT NULL,
  `tanda_tangan` text DEFAULT NULL,
  `tgl_persetujuan` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` enum('pending','completed') DEFAULT 'pending',
  PRIMARY KEY (`id`),
  KEY `no_rkm_medis` (`no_rkm_medis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Insert sample patient data
INSERT INTO `pasien` (`no_rkm_medis`, `nm_pasien`, `jk`, `tmp_lahir`, `tgl_lahir`, `alamat`, `no_tlp`, `email`, `pekerjaan`) VALUES
('000001', 'AHMAD SANDI', 'L', 'JAKARTA', '1990-05-15', 'JL. SUDIRMAN NO. 123 JAKARTA', '08123456789', 'ahmad@email.com', 'KARYAWAN SWASTA'),
('000002', 'SITI NURHASANAH', 'P', 'BANDUNG', '1985-08-20', 'JL. ASIA AFRIKA NO. 45 BANDUNG', '08987654321', 'siti@email.com', 'PNS'),
('000003', 'BUDI SANTOSO', 'L', 'SURABAYA', '1992-12-10', 'JL. PEMUDA NO. 67 SURABAYA', '08555666777', 'budi@email.com', 'WIRASWASTA'),
('000004', 'INDIRA PUTRI', 'P', 'MEDAN', '1988-03-25', 'JL. GATOT SUBROTO NO. 89 MEDAN', '08111222333', 'indira@email.com', 'GURU'),
('000005', 'RUDI HARTONO', 'L', 'YOGYAKARTA', '1995-07-12', 'JL. MALIOBORO NO. 15 YOGYAKARTA', '08444555666', 'rudi@email.com', 'MAHASISWA');

-- Add foreign key constraints
ALTER TABLE `permohonan_vaksinasi` ADD CONSTRAINT `fk_permohonan_pasien` FOREIGN KEY (`no_rkm_medis`) REFERENCES `pasien` (`no_rkm_medis`) ON UPDATE CASCADE;
ALTER TABLE `penapisan_vaksinasi` ADD CONSTRAINT `fk_penapisan_pasien` FOREIGN KEY (`no_rkm_medis`) REFERENCES `pasien` (`no_rkm_medis`) ON UPDATE CASCADE;
ALTER TABLE `persetujuan_vaksinasi` ADD CONSTRAINT `fk_persetujuan_pasien` FOREIGN KEY (`no_rkm_medis`) REFERENCES `pasien` (`no_rkm_medis`) ON UPDATE CASCADE;
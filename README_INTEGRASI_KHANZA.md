# Integrasi Modul Pelayanan Vaksinasi dengan Database SIMKES Khanza

## Overview
Modul Pelayanan Vaksinasi telah berhasil diintegrasikan dengan database SIMKES Khanza (database: `28112023`). Aplikasi ini menggunakan data pasien yang sudah ada di SIMKES Khanza dan menambahkan tabel-tabel khusus untuk manajemen pelayanan vaksinasi.

## Konfigurasi Database

### Database Connection
- **Database**: `28112023` (Database SIMKES Khanza)
- **Host**: `localhost`
- **Username**: `root`
- **Password**: `` (kosong)
- **Charset**: `utf8`

### File Konfigurasi
- `conf/conf.php` - Konfigurasi koneksi database
- `db_helper.php` - Fungsi-fungsi helper database

## Tabel Database

### Tabel Utama SIMKES Khanza yang Digunakan:
1. **`pasien`** - Data master pasien (sudah ada di SIMKES Khanza)
   - `no_rkm_medis` (Primary Key)
   - `nm_pasien`
   - `jk` (Jenis Kelamin)
   - `tmp_lahir`
   - `tgl_lahir`
   - `alamat`
   - `no_tlp`
   - `email`
   - `pekerjaan`
   - dll.

### Tabel Baru untuk Modul Vaksinasi:

1. **`permohonan_vaksinasi`** - Data permohonan vaksinasi
   - `id` (Primary Key)
   - `no_rkm_medis` (Foreign Key ke tabel pasien)
   - `no_paspor`
   - `negara_tujuan`
   - `tgl_berangkat`
   - `jenis_vaksinasi` (Meningitis, Polio, Yellow Fever, dll)
   - `nama_travel`
   - `alamat_travel`
   - `tgl_permohonan`
   - `status` (pending, approved, rejected)

2. **`penapisan_vaksinasi`** - Data penapisan medis
   - `id` (Primary Key)
   - `no_rkm_medis`
   - `tgl_penapisan`
   - `demam`, `batuk_pilek`, `sesak_nafas`, dll (screening questions)
   - `suhu_tubuh`, `tekanan_darah`, `nadi`, `bb`, `tb`
   - `kesimpulan` (layak, tidak_layak, perlu_konsultasi)
   - `petugas`

3. **`persetujuan_vaksinasi`** - Data persetujuan/informed consent
   - `id` (Primary Key)
   - `no_rkm_medis`
   - `tgl_persetujuan`
   - `setuju_vaksinasi`
   - `nama_wali`, `hubungan_wali`
   - `tanda_tangan` (Base64 encoded)
   - `status` (pending, completed, cancelled)

4. **`pelaksanaan_vaksinasi`** - Data pelaksanaan vaksinasi
   - `id` (Primary Key)
   - `no_rkm_medis`
   - `tgl_vaksinasi`
   - `jenis_vaksin`, `nama_vaksin`
   - `batch_number`, `expired_date`
   - `cara_pemberian`, `lokasi_suntik`
   - `petugas_vaksin`
   - `sertifikat_no`

5. **`monitoring_vaksinasi`** - Data monitoring pasca vaksinasi
   - `id` (Primary Key)
   - `no_rkm_medis`
   - `pelaksanaan_id`
   - `tgl_monitoring`
   - `hari_ke`
   - `efek_samping`
   - `kondisi_umum`
   - `status` (normal, perlu_observasi, perlu_tindakan)

## Fitur Aplikasi

### 1. Form Permohonan Vaksinasi
- **URL**: `http://localhost/pelayanan_vaksinasi/?act=Permohonan`
- **Fitur**:
  - Pencarian pasien berdasarkan No. Rekam Medis dari database SIMKES Khanza
  - Auto-populate data pasien dari tabel `pasien`
  - Form input data permohonan vaksinasi
  - Penyimpanan ke tabel `permohonan_vaksinasi`
  - Cetak formulir permohonan

### 2. Form Penapisan Vaksinasi
- **URL**: `http://localhost/pelayanan_vaksinasi/?act=Penapisan`
- **Fitur**:
  - Screening kesehatan pasien
  - Input data vital signs
  - Kesimpulan kelayakan vaksinasi
  - Penyimpanan ke tabel `penapisan_vaksinasi`

### 3. Form Persetujuan Vaksinasi
- **URL**: `http://localhost/pelayanan_vaksinasi/?act=Persetujuan`
- **Fitur**:
  - Informed consent vaksinasi
  - Data wali/penanggung jawab
  - Digital signature (opsional)
  - Penyimpanan ke tabel `persetujuan_vaksinasi`

## Instalasi dan Setup

### 1. Persiapan Database
```sql
-- Jalankan script ini di MySQL
USE 28112023;
source setup_khanza_vaksinasi_simple.sql;
```

### 2. File yang Perlu Ada
- `conf/conf.php` - Konfigurasi database
- `db_helper.php` - Helper functions
- `permohonan.php` - Form permohonan
- `penapisan.php` - Form penapisan
- `persetujuan.php` - Form persetujuan
- `cetak_*.php` - File cetak/print

### 3. Testing
- Test koneksi: `http://localhost/pelayanan_vaksinasi/test_db.php`
- Dashboard: `http://localhost/pelayanan_vaksinasi/`
- Form Permohonan: `http://localhost/pelayanan_vaksinasi/?act=Permohonan`

## Keamanan dan Best Practices

### 1. Database Security
- Menggunakan prepared statements untuk mencegah SQL injection
- Validasi input data
- Escape string menggunakan `mysqli_real_escape_string()`

### 2. Session Management
- Session untuk tracking user authentication
- Session timeout handling
- Secure session configuration

### 3. Error Handling
- Logging database errors
- User-friendly error messages
- Graceful error recovery

## Maintenance

### 1. Backup Database
```bash
mysqldump -u root 28112023 > backup_simkes_khanza.sql
```

### 2. Update Structure
- Gunakan migration scripts untuk update struktur tabel
- Backup sebelum melakukan perubahan struktur
- Test di environment development terlebih dahulu

### 3. Monitoring
- Monitor performa query database
- Log aplikasi untuk tracking penggunaan
- Regular cleanup data lama jika diperlukan

## Troubleshooting

### 1. Koneksi Database Gagal
- Pastikan MySQL service berjalan
- Cek username/password database
- Verifikasi nama database (28112023)

### 2. Tabel Tidak Ditemukan
- Jalankan ulang script `setup_khanza_vaksinasi_simple.sql`
- Cek apakah user memiliki permission untuk create table

### 3. Data Pasien Tidak Muncul
- Pastikan ada data di tabel `pasien` SIMKES Khanza
- Cek format No. Rekam Medis sesuai dengan database
- Verifikasi query SQL di log error

## Support dan Pengembangan

### 1. Log Files
- Error log: Check Apache/PHP error logs
- Application log: Custom logging in `db_helper.php`

### 2. Development Environment
- XAMPP untuk local development
- Database tools: phpMyAdmin, MySQL Workbench
- IDE: VS Code dengan PHP extensions

### 3. Production Deployment
- Backup database sebelum deploy
- Update konfigurasi database untuk production
- Set proper file permissions
- Enable appropriate error logging level

---
**Dibuat**: 22 Oktober 2025  
**Version**: 1.0  
**Database**: SIMKES Khanza (28112023)  
**Status**: ✅ Berhasil Terintegrasi
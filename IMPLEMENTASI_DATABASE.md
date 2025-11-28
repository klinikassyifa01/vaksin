# Implementasi Penyimpanan Database untuk Pelayanan Vaksinasi

## Ringkasan
Implementasi ini menambahkan fitur penyimpanan data formulir ke database `pelayanan_vaksinasi` untuk tiga formulir utama:
1. **Formulir Permohonan** → tabel `permohonan_vaksinasi`
2. **Formulir Persetujuan** → tabel `persetujuan_vaksinasi`
3. **Daftar Tilik Penapisan** → tabel `penapisan_vaksinasi`

## 📁 File yang Dimodifikasi

### 1. permohonan.php
**Lokasi**: `c:\xampp\htdocs\vaksinasi\permohonan.php`

**Perubahan**:
- ✅ Menambahkan query INSERT/UPDATE ke tabel `permohonan_vaksinasi`
- ✅ Menyimpan data: no_rkm_medis, no_paspor, negara_tujuan, tgl_berangkat, jenis_vaksinasi, nama_travel, alamat_travel, travel_id, persentase_fee
- ✅ Auto-update jika data sudah ada (berdasarkan no_rkm_medis)
- ✅ Validasi input dengan `cleanInput()` untuk keamanan
- ✅ Status tracking ('Draft', 'Submitted', 'Approved', 'Rejected', 'Completed')

### 2. persetujuan.php
**Lokasi**: `c:\xampp\htdocs\vaksinasi\persetujuan.php`

**Perubahan**:
- ✅ Menambahkan query INSERT/UPDATE ke tabel `persetujuan_vaksinasi`
- ✅ Menyimpan data: no_rkm_medis, nama_pembuat, nik_pembuat, alamat_pembuat, no_tlp_pembuat, hubungan, pilihan_tindakan (JSON), saksi_pasien, dokter_operator, saksi_klinik, kd_dokter
- ✅ Auto-update jika data sudah ada (berdasarkan no_rkm_medis)
- ✅ Konversi array `pilihan_tindakan` ke format JSON
- ✅ Status tracking ('Draft', 'Approved', 'Rejected')

### 3. penapisan.php
**Lokasi**: `c:\xampp\htdocs\vaksinasi\penapisan.php`

**Perubahan**:
- ✅ Menambahkan query INSERT/UPDATE ke tabel `penapisan_vaksinasi`
- ✅ Menyimpan data: no_rkm_medis, jawaban (JSON), keterangan (JSON), diisi_oleh, diverifikasi_oleh, catatan_tambahan
- ✅ Auto-update jika data sudah ada (berdasarkan no_rkm_medis)
- ✅ Konversi array `jawaban` dan `keterangan` ke format JSON
- ✅ Status tracking ('Draft', 'Completed', 'Reviewed')

## 📁 File Baru yang Dibuat

### 1. database_setup.sql
**Lokasi**: `c:\xampp\htdocs\vaksinasi\database_setup.sql`

**Isi**:
- ✅ Script SQL lengkap untuk membuat semua tabel yang diperlukan
- ✅ Struktur tabel dengan kolom yang sesuai dan tipe data yang optimal
- ✅ Index untuk performa query yang baik
- ✅ View `v_laporan_vaksinasi` untuk laporan gabungan
- ✅ Data sample untuk tabel `travel_agen`

### 2. check_database.php
**Lokasi**: `c:\xampp\htdocs\vaksinasi\check_database.php`

**Fungsi**:
- ✅ Web interface untuk memeriksa keberadaan tabel
- ✅ Auto-create tabel yang belum ada
- ✅ Verifikasi struktur kolom tabel
- ✅ Dashboard monitoring database setup

## 🗄️ Struktur Database

### Tabel permohonan_vaksinasi
```sql
- id (PK, AUTO_INCREMENT)
- no_rkm_medis (UNIQUE, VARCHAR(15))
- no_paspor (VARCHAR(50))
- negara_tujuan (VARCHAR(100))
- tgl_berangkat (DATE)
- jenis_vaksinasi (TEXT)
- nama_travel (VARCHAR(200))
- alamat_travel (TEXT)
- travel_id (INT, FK to travel_agen)
- persentase_fee (DECIMAL(5,2))
- tgl_permohonan (DATETIME)
- status (ENUM: Draft/Submitted/Approved/Rejected/Completed)
- created_at, updated_at (DATETIME)
```

### Tabel persetujuan_vaksinasi
```sql
- id (PK, AUTO_INCREMENT)
- no_rkm_medis (UNIQUE, VARCHAR(15))
- nama_pembuat (VARCHAR(200))
- nik_pembuat (VARCHAR(20))
- alamat_pembuat (TEXT)
- no_tlp_pembuat (VARCHAR(20))
- hubungan (VARCHAR(50))
- pilihan_tindakan (JSON)
- saksi_pasien (VARCHAR(200))
- dokter_operator (VARCHAR(200))
- saksi_klinik (VARCHAR(200))
- kd_dokter (VARCHAR(20))
- tgl_persetujuan (DATETIME)
- status (ENUM: Draft/Approved/Rejected)
- created_at, updated_at (DATETIME)
```

### Tabel penapisan_vaksinasi
```sql
- id (PK, AUTO_INCREMENT)
- no_rkm_medis (UNIQUE, VARCHAR(15))
- jawaban (JSON)
- keterangan (JSON)
- diisi_oleh (VARCHAR(200))
- diverifikasi_oleh (VARCHAR(200))
- catatan_tambahan (TEXT)
- tgl_penapisan (DATETIME)
- status (ENUM: Draft/Completed/Reviewed)
- created_at, updated_at (DATETIME)
```

## 🔧 Cara Setup Database

### Metode 1: Manual SQL
1. Buka phpMyAdmin atau MySQL client
2. Pilih database `pelayanan_vaksinasi`
3. Import file `database_setup.sql`

### Metode 2: Web Interface (Recommended)
1. Akses `http://localhost/vaksinasi/check_database.php`
2. Klik "Periksa Database" untuk cek status
3. Klik "Buat Tabel yang Hilang" jika ada tabel yang belum ada
4. Verifikasi semua tabel sudah OK (hijau)

## 📊 Fitur Laporan

### View v_laporan_vaksinasi
View ini menggabungkan data dari ketiga tabel untuk laporan:
- Data permohonan (no_paspor, negara_tujuan, jenis_vaksinasi, dll)
- Data persetujuan (nama_pembuat, dokter_operator, dll)
- Data penapisan (diisi_oleh, diverifikasi_oleh, dll)
- Status gabungan proses vaksinasi

**Query Example**:
```sql
SELECT * FROM v_laporan_vaksinasi 
WHERE DATE(tgl_permohonan) = CURDATE()
ORDER BY tgl_permohonan DESC;
```

## 🔒 Keamanan

### Input Validation
- ✅ Semua input di-escape menggunakan `cleanInput()` function
- ✅ Prepared statement ready (bisa di-upgrade ke prepared statement)
- ✅ JSON encoding untuk data array yang aman

### Database Security
- ✅ UNIQUE constraint pada no_rkm_medis untuk mencegah duplikasi
- ✅ Index pada kolom yang sering di-query
- ✅ Status tracking untuk audit trail

## 🎯 Manfaat untuk Laporan

### 1. Laporan Harian
```sql
SELECT 
    COUNT(*) as total_permohonan,
    SUM(CASE WHEN status_proses = 'Selesai' THEN 1 ELSE 0 END) as selesai,
    DATE(tgl_permohonan) as tanggal
FROM v_laporan_vaksinasi 
GROUP BY DATE(tgl_permohonan)
ORDER BY tanggal DESC;
```

### 2. Laporan Fee Sharing
```sql
SELECT 
    nama_travel,
    COUNT(*) as jumlah_pasien,
    SUM(fee_rupiah) as total_fee
FROM v_laporan_vaksinasi 
WHERE status_proses = 'Selesai'
GROUP BY nama_travel
ORDER BY total_fee DESC;
```

### 3. Laporan Dokter
```sql
SELECT 
    dokter_operator,
    COUNT(*) as jumlah_pasien,
    DATE(tgl_persetujuan) as tanggal
FROM v_laporan_vaksinasi 
WHERE dokter_operator IS NOT NULL
GROUP BY dokter_operator, DATE(tgl_persetujuan)
ORDER BY tanggal DESC;
```

## ✅ Testing Checklist

### Formulir Permohonan
- [ ] Input data lengkap → data tersimpan ke database
- [ ] Update data yang sudah ada → data ter-update, bukan duplikasi
- [ ] Validasi input kosong → error handling yang baik

### Formulir Persetujuan  
- [ ] Input data lengkap → data tersimpan ke database
- [ ] Pilihan multiple (checkbox) → tersimpan dalam format JSON
- [ ] Update data yang sudah ada → data ter-update, bukan duplikasi

### Daftar Tilik Penapisan
- [ ] Input jawaban dan keterangan → tersimpan dalam format JSON
- [ ] Update data yang sudah ada → data ter-update, bukan duplikasi
- [ ] Validasi petugas dan dokter → hanya yang aktif bisa dipilih

### Database Setup
- [ ] Check database tool dapat deteksi tabel yang hilang
- [ ] Auto-create tabel berfungsi dengan baik
- [ ] View laporan dapat di-query

## 🚀 Next Steps (Opsional)

1. **Upgrade ke Prepared Statement** untuk keamanan maksimal
2. **Implementasi Soft Delete** untuk audit trail yang lebih baik  
3. **Backup Otomatis** data formulir yang penting
4. **API Endpoint** untuk integrasi dengan sistem lain
5. **Dashboard Analytics** untuk monitoring real-time

---

**Implementasi Selesai ✅**  
Database penyimpanan untuk semua formulir vaksinasi sudah siap digunakan dan mendukung penarikan laporan yang komprehensif.
# Sistem Vaksinasi & Laporan ICV - Klinik Asy-Syifa'
*Version 1.0 - 08 November 2025*

## 📋 OVERVIEW
Sistem manajemen vaksinasi yang telah dikembangkan untuk mendukung:
- **Formulir Permohonan Vaksinasi** (permohonan.php)
- **Formulir Persetujuan Vaksinasi** (persetujuan.php)  
- **Daftar Tilik Penapisan** (penapisan.php)
- **Input Detail Data Vaksinasi** (data_vaksinasi.php)
- **Laporan Vaksinasi & ICV** (laporan_vaksinasi.php)
- **Manajemen Travel/Agen** (kelola_travel.php)

## 🗂️ FILE STRUKTUR BARU

### 📄 Files Utama Sistem Vaksinasi:
```
📁 c:\xampp\htdocs\vaksinasi\
├── 📄 index.php                    (Dashboard Utama - Updated)
├── 📄 data_vaksinasi.php          (⭐ NEW - Form Input Data Vaksinasi)
├── 📄 laporan_vaksinasi.php       (⭐ NEW - Laporan Detail Vaksinasi)
├── 📄 cari_pasien.php             (⭐ NEW - Pencarian Data Pasien)
├── 📄 permohonan.php              (Updated - Database Storage)
├── 📄 persetujuan.php             (Updated - Database Storage) 
├── 📄 penapisan.php               (Updated - Database Storage)
├── 📄 cetak_permohonan.php        (Updated - Format Tanggal Indonesia)
├── 📄 cetak_persetujuan.php       (Updated - Format Tanggal Indonesia)
├── 📄 cetak_penapisan.php         (Updated - Format Tanggal Indonesia)
├── 📄 date_helper.php             (⭐ NEW - Helper Tanggal Indonesia)
├── 📄 db_helper.php               (Updated - Database Functions)
└── 📄 update_database_vaksinasi.sql (⭐ NEW - Database Schema)
```

## 🛢️ DATABASE STRUKTUR

### Database: `pelayanan_vaksinasi`

#### 1. **Tabel `data_vaksinasi`** (⭐ BARU)
```sql
- id (auto_increment)
- no_rkm_medis (varchar(15)) 
- no_ktp_passport (varchar(20))
- tgl_vaksinasi (date) 
- nama (varchar(100))
- no_telp_hp, tempat_lahir, tgl_lahir, umur, jenis_kelamin
- pekerjaan, alamat_rumah, alamat_kota_kab
- negara_tujuan, jenis_vaksinasi (text)
- no_batch, nomor_icv, expired_date
- vaksin_polio, keterangan
- nama_travel, no_telp_travel
- created_at, updated_at
```

#### 2. **Tabel `log_icv`** (⭐ BARU)
```sql
- Tracking perubahan nomor ICV
- Log insert, update, delete
- Audit trail untuk ICV
```

#### 3. **View `v_laporan_vaksinasi`** (⭐ BARU)
```sql
- JOIN semua tabel vaksinasi
- Data lengkap untuk laporan
- Status expired vaccine
- Statistik per bulan/tahun
```

#### 4. **Tabel Existing** (Updated)
- `permohonan_vaksinasi` - Form permohonan
- `persetujuan_vaksinasi` - Form persetujuan  
- `penapisan_vaksinasi` - Form penapisan
- `travel_agents` - Data travel/agen

## 🚀 FITUR BARU

### 1. **Form Input Data Vaksinasi** (`data_vaksinasi.php`)
- ✅ **Pencarian Pasien Otomatis** dari database SIMKES Khanza
- ✅ **Auto-fill Data Pasien** (nama, alamat, tanggal lahir, dll)
- ✅ **Input Detail Vaksinasi**: No. Batch, Nomor ICV, Expired Date
- ✅ **Multiple Jenis Vaksinasi**: Meningitis, Polio, Yellow Fever, Hepatitis, dll
- ✅ **Data Travel/Agen** terintegrasi
- ✅ **Validasi Form** dan error handling
- ✅ **Update/Insert Logic** berdasarkan No. RM

### 2. **Laporan Vaksinasi & ICV** (`laporan_vaksinasi.php`)
- ✅ **Filtering by Month/Year** - Pilih periode laporan
- ✅ **Filter by Vaccine Type** - Filter berdasarkan jenis vaksin
- ✅ **Export to Excel** - Download laporan dalam format .xlsx
- ✅ **Print Function** - Cetak laporan dengan styling khusus
- ✅ **Responsive Table** - Tampilan optimal di semua device
- ✅ **Search Function** - Pencarian dalam tabel
- ✅ **Indonesian Date Format** - Format tanggal Indonesia
- ✅ **ICV Status Tracking** - Status expired/valid vaccine

### 3. **Pencarian Pasien** (`cari_pasien.php`)
- ✅ **Popup Window Search** - Pencarian dalam window terpisah
- ✅ **Multiple Search Criteria** - Nama, No. RM, NIK
- ✅ **Auto Selection** - Klik untuk pilih pasien
- ✅ **Integration** dengan form utama

### 4. **Dashboard Update** (`index.php`)
- ✅ **Menu Baru**: Input Data Vaksinasi
- ✅ **Menu Baru**: Laporan Vaksinasi
- ✅ **Clean UI** dengan card layout yang rapi

## 📊 LAPORAN VAKSINASI - FITUR DETAIL

### Format Laporan Sesuai Excel Attachment:
| No | No RM | NIK/Passport | Tgl Vaksinasi | Nama | HP | TTL | Umur | JK | Pekerjaan | Alamat | Kota | Negara Tujuan | Jenis Vaksinasi | No Batch | Nomor ICV | Expired Date | Polio | Keterangan | Travel |

### Filter Options:
- **By Month**: Januari - Desember 
- **By Year**: 2024, 2025, 2026, dst
- **By Vaccine Type**: Semua / Meningitis / Polio / Yellow Fever / dst

### Export Options:
- **Excel (.xlsx)**: Download dengan formatting lengkap
- **Print**: Layout khusus untuk cetak A4 landscape

## 🔧 SETUP & INSTALASI

### 1. **Database Setup:**
```bash
# Jalankan script database
mysql -u root < update_database_vaksinasi.sql
```

### 2. **File Permissions:**
```bash
# Pastikan semua file dapat diakses
chmod 644 *.php
```

### 3. **Dependencies:**
- ✅ PHP 7.4+
- ✅ MySQL 5.7+
- ✅ Bootstrap 3.x
- ✅ FontAwesome 6.x
- ✅ PHPOffice/PhpSpreadsheet (untuk Excel export)

## 🎯 CARA PENGGUNAAN

### 1. **Input Data Vaksinasi:**
1. Akses menu "Input Data Vaksinasi" di dashboard
2. Masukkan No. RM pasien → Klik "Cari Pasien" 
3. Data pasien akan ter-isi otomatis
4. Lengkapi data vaksinasi: tanggal, jenis vaksin, batch, ICV
5. Klik "Simpan Data"

### 2. **Lihat Laporan:**
1. Akses menu "Laporan Vaksinasi" di dashboard
2. Pilih filter periode (bulan/tahun)
3. Pilih jenis vaksin (opsional)
4. Klik "Tampilkan Laporan"
5. Export Excel atau Print sesuai kebutuhan

### 3. **Pencarian Pasien:**
- Gunakan button "Lihat Daftar Pasien" di form input
- Cari berdasarkan nama, No. RM, atau NIK
- Klik pada hasil pencarian untuk memilih

## ⚠️ NOTES PENTING

### 1. **Integration dengan SIMKES Khanza:**
- Form mencari data pasien dari database `khanza.pasien`
- Auto-fill nama, alamat, tanggal lahir, dll
- Terintegrasi dengan workflow existing

### 2. **Data Consistency:**
- Setiap form (permohonan, persetujuan, penapisan) menyimpan ke database
- Relasi berdasarkan `no_rkm_medis`
- Data vaksinasi menggabungkan semua informasi

### 3. **Date Formatting:**
- Semua cetak form menggunakan format Indonesia
- Helper function `formatTanggalIndonesia()` 
- Konsistensi di seluruh aplikasi

### 4. **ICV Management:**
- Tracking nomor ICV dengan audit log
- Trigger database untuk monitoring perubahan
- Status expired/valid berdasarkan tanggal

## 🔄 UPDATE LOG

### Version 1.0 (08 November 2025)
✅ **COMPLETED:**
1. Database storage untuk semua form vaksinasi
2. Format tanggal Indonesia di semua cetak form  
3. Form input data vaksinasi lengkap
4. Sistem laporan vaksinasi dengan export Excel
5. Pencarian pasien terintegrasi
6. Update dashboard dengan menu baru
7. Database schema dengan trigger dan view

✅ **TESTED:**
- Database creation dan struktur tabel
- Form input data vaksinasi 
- Laporan vaksinasi display
- Integration dengan SIMKES Khanza

## 📞 SUPPORT

Untuk pertanyaan teknis atau bug report, silakan hubungi developer atau buat issue di repository project.

---
*Generated by GitHub Copilot Assistant - Sistem Vaksinasi Klinik Asy-Syifa'*
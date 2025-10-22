# Panduan Mengatasi "Data Permohonan Tidak Ditemukan"

## Penyebab Masalah
Pesan "Data permohonan vaksinasi belum diisi atau tidak ditemukan" muncul karena:

1. **Belum mengisi form permohonan** - Data permohonan vaksinasi belum diinput ke sistem
2. **Salah nomor rekam medis** - No. RM yang digunakan tidak sesuai
3. **Data belum tersimpan** - Form sudah diisi tapi tidak tersimpan dengan benar

## Cara Mengatasi

### 1. **Isi Form Permohonan Terlebih Dahulu**
   - Buka: `http://localhost/pelayanan_vaksinasi/?act=Permohonan`
   - Masukkan No. Rekam Medis pasien
   - Klik "Cari Pasien"
   - Isi semua data permohonan vaksinasi:
     - No. Paspor ✅
     - Negara Tujuan
     - Tanggal Berangkat
     - Jenis Vaksinasi ✅
     - Nama Travel/Agen
     - Alamat Travel
   - Klik "Simpan & Cetak" atau "Simpan"

### 2. **Verifikasi Data Tersimpan**
   - Setelah menyimpan, sistem akan menampilkan pesan sukses
   - Data akan tersimpan di database tabel `permohonan_vaksinasi`
   - Data juga disimpan di session sebagai backup

### 3. **Cetak Formulir**
   - Setelah data tersimpan, formulir dapat dicetak
   - URL: `cetak_permohonan.php?no_rkm_medis=XXXXXX`
   - Data akan otomatis terisi dari database

## Alur Kerja yang Benar

```
1. Masuk Sistem → Dashboard
   ↓
2. Pilih "Formulir Permohonan Vaksinasi"
   ↓
3. Input No. Rekam Medis → Cari Pasien
   ↓
4. Data Pasien Muncul (dari database SIMKES Khanza)
   ↓
5. Isi Data Permohonan Vaksinasi
   ↓
6. Klik "Simpan & Cetak"
   ↓
7. Data Tersimpan + Formulir Terbuka untuk Cetak
```

## Troubleshooting

### A. **Pasien Tidak Ditemukan**
   ```
   Pesan: "Data pasien dengan No. RM XXXXX tidak ditemukan!"
   Solusi: 
   - Pastikan No. RM benar dan ada di database SIMKES Khanza
   - Cek tabel `pasien` di database `28112023`
   ```

### B. **Data Tidak Tersimpan**
   ```
   Gejala: Form berhasil disubmit tapi data tidak muncul di cetak
   Solusi:
   - Cek koneksi database
   - Pastikan tabel `permohonan_vaksinasi` ada
   - Cek log error di browser console
   ```

### C. **Cetak Kosong**
   ```
   Gejala: Formulir cetak terbuka tapi data kosong
   Solusi:
   - Pastikan sudah mengisi form permohonan
   - Cek URL cetak menggunakan No. RM yang benar
   - Reload halaman cetak
   ```

## Fitur Debug

### 1. **Test Database Connection**
   - URL: `http://localhost/pelayanan_vaksinasi/test_db.php`
   - Untuk memastikan koneksi database berfungsi

### 2. **Debug Permohonan**
   - URL: `http://localhost/pelayanan_vaksinasi/debug_permohonan.php?no_rkm_medis=XXXXX`
   - Untuk melihat detail data permohonan

### 3. **Test Insert**
   - URL: `http://localhost/pelayanan_vaksinasi/test_insert_permohonan.php`
   - Untuk test insert data langsung

## Data Test yang Tersedia

| No. RM | Nama Pasien | Status Data |
|--------|-------------|-------------|
| 005001 | NY ADILAH | ✅ Ada data permohonan |
| 005002 | TN. M. SOFYAN ALI | ✅ Ada data permohonan |
| 005003 | NY. KHOLIFATUS SADIYAH | ❌ Belum ada data |
| 005004 | TN. M HASYIM | ❌ Belum ada data |
| 005005 | NY. LILIK FARIDA | ❌ Belum ada data |

## Kontak Support
Jika masih mengalami masalah, hubungi administrator sistem atau periksa log error di:
- Browser Console (F12 → Console)
- Apache Error Log
- PHP Error Log

---
**Update**: 22 Oktober 2025  
**Status**: ✅ Sistem Berfungsi Normal
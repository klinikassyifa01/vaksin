# Quick Start Guide - Form Permohonan Vaksinasi

## 🚀 Cara Cepat Input Data Permohonan

### Method 1: Form Cepat (⚡ Recommended untuk input cepat)
**URL**: `form_cepat_permohonan.php?no_rkm_medis=XXXXX`

**Langkah-langkah:**
1. Buka link form cepat dengan No. RM pasien
2. Data pasien otomatis muncul
3. Isi data minimal:
   - ✅ No. Paspor (wajib)
   - ✅ Jenis Vaksinasi (wajib)
4. Isi data tambahan (opsional):
   - Negara Tujuan
   - Tanggal Berangkat
   - Nama Travel
   - Alamat Travel
5. Klik "💾 Simpan Data"
6. Klik "📄 Cetak Formulir" untuk mencetak

**Contoh:**
```
http://localhost/pelayanan_vaksinasi/form_cepat_permohonan.php?no_rkm_medis=007530
```

### Method 2: Form Lengkap (📋 Untuk input detail)
**URL**: `?act=Permohonan&no_rkm_medis=XXXXX`

**Langkah-langkah:**
1. Masuk Dashboard
2. Klik "Formulir Permohonan Vaksinasi"
3. Input No. Rekam Medis
4. Klik "Cari Pasien"
5. Isi semua data permohonan
6. Klik "Simpan & Cetak"

## 📝 Akses Dari Halaman Cetak

Jika buka halaman cetak dan data tidak ditemukan, akan muncul 2 tombol:

1. **⚡ Form Cepat** → Buka form input cepat
2. **📋 Form Lengkap** → Buka form lengkap dengan semua field

## 🔗 Direct Links untuk Testing

| No. RM | Nama Pasien | Form Cepat | Form Lengkap |
|--------|-------------|------------|--------------|
| 007530 | TN. SUDJITO | [Form Cepat](form_cepat_permohonan.php?no_rkm_medis=007530) | [Form Lengkap](?act=Permohonan&no_rkm_medis=007530) |
| 005003 | NY. KHOLIFATUS SADIYAH | [Form Cepat](form_cepat_permohonan.php?no_rkm_medis=005003) | [Form Lengkap](?act=Permohonan&no_rkm_medis=005003) |
| 005004 | TN. M HASYIM | [Form Cepat](form_cepat_permohonan.php?no_rkm_medis=005004) | [Form Lengkap](?act=Permohonan&no_rkm_medis=005004) |

## ✅ Field Wajib vs Opsional

### Wajib (Required):
- ✅ No. Rekam Medis
- ✅ No. Paspor
- ✅ Jenis Vaksinasi

### Opsional (Optional):
- ⭕ Negara Tujuan
- ⭕ Tanggal Berangkat
- ⭕ Nama Travel/Agen
- ⭕ Alamat Travel/Agen

## 🎯 Tips Penggunaan

1. **Form Cepat** cocok untuk:
   - Input data darurat/cepat
   - Hanya punya data minimal (No. Paspor & Jenis Vaksinasi)
   - Ingin langsung cetak tanpa banyak klik

2. **Form Lengkap** cocok untuk:
   - Input data lengkap dan detail
   - Perlu validasi lebih lengkap
   - Workflow normal sehari-hari

## 🔄 Workflow Yang Direkomendasikan

```
User menemukan data tidak ada di cetak
         ↓
Pilih "⚡ Form Cepat"
         ↓
Isi minimal: No. Paspor + Jenis Vaksinasi
         ↓
Klik "💾 Simpan Data"
         ↓
Klik "📄 Cetak Formulir"
         ↓
✅ Selesai!
```

---
**Update**: 22 Oktober 2025  
**Feature**: Form Input Cepat untuk efisiensi kerja
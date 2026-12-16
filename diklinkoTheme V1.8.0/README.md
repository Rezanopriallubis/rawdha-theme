# Diklinko Journal Theme 1.6.0 (OJS 3.5)

Child theme dari Default Theme.

## Pemasangan lewat cPanel
1. Unggah `diklinkoTheme-v1.6.0.zip` ke `plugins/themes/` lalu Extract. Hasilnya folder `plugins/themes/diklinkoTheme/`.
2. Untuk pembaruan, timpa isi folder yang sama (jangan mengganti nama folder).
3. Dashboard > Website > Appearance > Theme: pilih "Diklinko Journal Theme".
4. Dashboard > Website > Appearance > Setup > Theme options (lihat opsi editor, Font Awesome, GA4).
5. Bersihkan cache: Administration > Clear Template Cache dan Clear Data Caches.

## Menu induk tanpa tautan
Buat induk dan anak seperti biasa (induk tetap harus punya halaman agar bisa disimpan). Di tema ini, induk yang punya
sub-menu tampil sebagai pemicu dropdown saja.

## Daftar uji setelah dipasang
- Halaman artikel: 3 kolom, pop-up penulis, panel kanan, tombol PDF.
- Academic Editors dan foto, Publication History pada artikel baru dan artikel impor.
- Menu induk: klik tidak berpindah halaman dan URL tidak berubah.
- Lihat sumber halaman: satu `<h1>`, satu `meta description`, satu `canonical`, blok JSON-LD.
- Jika ada galat, lihat `error_log` PHP (baris berawalan `[diklinkoTheme 1.6.0]`).

## Diagnostik
Di sumber halaman (View Source) cari `diklinkoTheme 1.6.0`. Komentar itu memuat URL aset tema dan daftar galat, jika ada.

## Halaman penerbit (situs)
Aktifkan tema yang sama di tingkat situs: Administration > Site Settings > Appearance > Theme. Menu penerbit diatur di
Administration > Site Settings > Appearance > Setup (Navigation Menus, area Primary).

## Tata letak header
Theme options > Tata letak header: **Ringkas** (bilah penerbit + bilah jurnal, bawaan) atau **Klasik** (header bawaan OJS).

## Pengaturan tema (ringkas)
**Situs (penerbit)** - Administration > Site Settings > Appearance > Theme: warna dasar, jumlah Artikel Paling Banyak Diakses
dan Artikel Terbaru, footer.

**Tiap jurnal** - Website > Appearance > Theme: warna dasar, Akreditasi dan pengindeks, statistik hero
(Impact Factor, CiteScore, dst.), footer, ID Google Analytics.

Format footer:
```
# Layanan
Layanan Penulis | https://contoh.id/layanan
Publikasi Jurnal | /publikasi
# Panduan
Untuk Penulis | https://contoh.id/penulis
```
Sosial: `facebook | https://...` (facebook, instagram, x, youtube, linkedin, tiktok, whatsapp, telegram, email, website).

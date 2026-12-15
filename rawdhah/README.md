# Rawdhah v1.0.0 - Child theme untuk OJS 3.5

Tema anak dari Default Theme OJS 3.5. Tata letak kotak (box), nuansa hijau.

## Pemasangan
1. Unggah folder `rawdhah/` ke `plugins/themes/` (atau Administration > Plugins > Upload a New Plugin memakai file .tar.gz).
2. Dashboard > Settings > Website > Plugins > Theme Plugins: aktifkan "Rawdhah".
3. Settings > Website > Appearance > Theme: pilih "Rawdhah", lalu isi opsi (akreditasi, statistik, pengindeks, dll.) dan simpan.
4. Hapus cache: Administration > Clear Template Cache dan Clear Data Caches.

## Menu
Menu "Beranda" ditambahkan otomatis. Atur menu lain di Settings > Website > Setup > Navigation Menus (menu "Primary").

## v1.3.0
- Warna: satu warna dasar (opsi "Base Colour" OJS) + warna aksen kuning (opsi tema). Semua turunan gelap/terang dihitung otomatis.
- Font self-host di folder `fonts/` (tanpa Google Fonts). CSS/JS dimuat versi `.min`; sumber ada di `styles/theme.src.css` dan `js/theme.src.js`.
- SEO: meta description, canonical, Open Graph, JSON-LD, satu H1 per halaman.
- Mode cepat (opsi tema): membuang aset yang tidak dipakai tema.

## v1.6.0
- Crossmark: 2 pilihan logo (horizontal 130x28, persegi 36x36), file SVG ada di `images/crossmark/`. Tampil sebagai item ketiga di deretan Terbit/Lisensi.
- Blok DOI diperkecil, tombol salin hanya ikon. Email penulis korespondensi kini membungkus di layar sempit.
- Tab Daftar Pustaka punya pengantar dengan gaya sama seperti tab Metrik.
- Perbaikan: label dan satuan "Ringkasan Proses" sempat hilang (variabel $t tertimpa).

## v1.7.0 - Halaman Statistik Pengunjung (Google Analytics 4)
Dasbor tampil di halaman custom dengan path `statistik` (atau di mana pun ada teks `[dk-statistik]`).
Pengaturan ada di Appearance > Theme: Property ID, lokasi kunci JSON, tanggal mulai, lama cache.
Kunci service account default: {files_dir}/rawdhah/ga4-service-account.json (jangan di folder publik).
Galat tercatat di error.log dengan awalan "Rawdhah GA4".

## v1.8.0 - Blok sidebar
Lihat PANDUAN-BLOK.md. Blok bawaan: [dk-statistik-ringkas], [dk-metrik-jurnal]. Ikon judul: "[icon:nama] Judul" di baris pertama isi Custom Block.
Data blok memakai cache file yang diperbarui setelah respons terkirim (pengunjung tidak menunggu).

## v1.9.0
- ROR: afiliasi terstruktur OJS 3.5 (beberapa per penulis) dengan ikon ROR; berlaku juga untuk editor dan JSON-LD.
- URL Editorial di blok Portal Penulis dan footer: about/editorialMasthead (OJS 3.5).

## v1.10.0 - Pengumuman
Template baru: arsip pengumuman (frontend/pages/announcements.tpl), pengumuman tunggal (announcement.tpl), dan blok beranda.
Opsi tema: "Jumlah pengumuman di beranda" (dipakai bila Display on Homepage di OJS bernilai 0).

## v1.10.1
Pengumuman dibaca langsung dari tabel OJS (announcements, announcement_settings, announcement_types) dengan cadangan lewat API OJS; semua data punya nilai bawaan sehingga halaman tidak error 500. Galat tercatat di error.log dengan awalan "Rawdhah announcement".

## v1.11.0 - Crossref Cited-by
Daftar karya yang mengutip artikel tampil di tab Statistik dan Metrik, di bawah grafik tren.
Kredensial Crossref: {files_dir}/rawdhah/crossref-credentials.json berisi {"usr":"...","pwd":"..."} (jangan di folder publik).
Data diambil per prefix DOI (irisan per tahun), di-cache 24 jam, diperbarui di belakang layar. Galat tercatat dengan awalan "Rawdhah refresh [crossref-...]"; kata sandi disamarkan.

# Changelog

Format penomoran: MAYOR.MINOR.PATCH
- MAYOR: perubahan besar / tidak kompatibel
- MINOR: penambahan fitur
- PATCH: perbaikan bug dan penyesuaian kecil

## [1.6.0] - 2026-12-13

### Diperbaiki
- **Footer di mobile**: blok merek bergeser ke kanan dan kolom "Tautan" tidak sejajar. Penyebabnya kompiler LESS milik OJS
  (`less.php`) yang selalu menghitung pembagian, sehingga `grid-column: 1 / -1` berubah menjadi `grid-column: -1`.
  Ekspresi itu kini ditulis literal (juga memperbaiki daftar isi artikel di tablet, 760-1100px). Footer kini memakai flexbox
  (merek satu baris penuh, kolom dua per baris di mobile), dan tautan bawah tidak lagi terpotong.
  Seluruh CSS kini diperiksa dengan kompiler yang sama dengan OJS; hasilnya identik dengan kompiler pembanding.
- Pengaturan kolom footer: baris judul tanpa `#` (mis. `Tautan`) yang diikuti baris `Label | URL` kini dikenali sebagai judul kolom.

### Ditambahkan: halaman jurnal bergaya MDPI
- **Arsip**: header halaman dengan breadcrumb dan jumlah terbitan, chip lompat ke volume, terbitan dikelompokkan per volume
  dalam kartu (sampul atau sampul pengganti berwarna jurnal dengan nomor terbitan, judul, tanggal, deskripsi), dan pagination
  Sebelumnya/Berikutnya.
- **Current dan tampilan terbitan**: header (label Terbitan Terkini, Vol/No/Tahun, judul seri), deskripsi, artikel per bagian
  dalam daftar kartu (jenis, ikon akses terbuka, halaman, judul, penulis, abstrak, tanggal, DOI, tombol galley), serta panel
  samping berisi sampul, tanggal terbit, jumlah artikel, DOI, galley terbitan penuh, tombol Semua terbitan, dan lompat ke bagian.
- **Beranda jurnal** (di bawah hero): Terbitan Terkini (6 artikel pertama), Berita dan pengumuman, Tentang jurnal, dan konten
  tambahan beranda. Hook `Templates::Index::journal` tetap dipanggil.
- **Halaman custom** (menu navigasi): header halaman dan teks yang nyaman dibaca (lebar 900px, tabel, kutipan, gambar).
- Blok sidebar OJS (Information, Make a Submission, dll.) pada halaman-halaman di atas tampil sebagai deretan kartu di bawah
  konten, dan halaman OJS lain (about, contact, login, pencarian) memakai kontainer lebih lebar dengan sidebar di kanan.

## [1.5.0] - 2026-12-11

### Diperbaiki
- **Halaman bisa digeser sangat jauh ke kanan (desktop).** Dropdown menu akun disembunyikan dengan `right: -9999px`,
  yang memperluas area gulir halaman hingga sekitar 11.000px saat pengguna login (ada sub-menu nama pengguna). Semua dropdown
  kini disembunyikan di tempatnya (`visibility` + `pointer-events`), dan `overflow-x: clip` dipasang sebagai pengaman.
  Diuji pada lebar 1351, 1024, dan 390px: tidak ada overflow.
- **Tautan Google Scholar di referensi** kini memakai seluruh teks referensi (bukan hanya judul), sehingga hasilnya langsung
  mengarah ke dokumen yang dimaksud.

### Ditambahkan
- **Negara penulis dan editor**: diambil dari data penulis di OJS (cadangan: negara akun pengguna dengan email yang sama).
  Tampil di kartu penulis (baris Afiliasi dan Negara berlabel), ditambahkan ke baris afiliasi di bawah daftar penulis, dan
  masuk ke JSON-LD (`address.addressCountry`). Kartu penulis juga menampilkan afiliasi dengan tautan ROR dan ORCID.
- **Warna mengikuti pengaturan OJS** (opsi *Base colour* bawaan tema, per situs dan per jurnal). Semua turunan warna (tombol,
  hero, kotak lisensi, bagan, footer) dihitung otomatis dan memastikan teks tetap terbaca di atas warna terang.
- **Homepage penerbit**: lebar penuh seperti halaman artikel; kartu jurnal bergaya MDPI (thumbnail atau inisial dengan warna
  jurnal, nama, lencana akreditasi, ISSN); bagian **Artikel Paling Banyak Diakses** (peringkat jumlah dilihat dari semua jurnal,
  diurutkan tertinggi ke terendah, di-cache satu jam) dan **Artikel Terbaru**. Jumlah masing-masing diatur di Pengaturan Tema
  situs (0 menyembunyikan bagian).
- **Akreditasi dan pengindeks per jurnal** (Pengaturan Tema jurnal, bisa lebih dari satu): Jurnal Nasional (ISSN), Jurnal
  Nasional (Non-ISSN), SINTA 1-6, DOAJ, Scopus. Tampil di kartu jurnal homepage penerbit dan di hero jurnal.
- **Hero halaman jurnal** bergaya MDPI dengan warna jurnal: breadcrumb, logo dan nama, lencana, ISSN, deskripsi, tombol
  *Kirim naskah ke ...*, *Terbitan terkini*, *Arsip*, dan panel statistik di kanan (Impact Factor, CiteScore, Pengiriman hingga
  Keputusan Pertama, Diterima hingga Terbit). Nilai statistik diisi di Pengaturan Tema jurnal; yang kosong tidak ditampilkan.
  Gambar beranda jurnal (bila ada) dipakai sebagai latar panel kanan.
- **Footer baru** (situs dan jurnal) yang gelap mengikuti warna tema: merek, teks singkat, kolom tautan, ikon sosial, tautan
  bawah, hak cipta, dan teks footer OJS. Kolom bawaan dibuat otomatis; kolom, sosial, tautan bawah, dan hak cipta dapat
  disesuaikan di Pengaturan Tema (format `Label | URL`, baris `# Judul` memulai kolom baru). URL berbahaya (mis. `javascript:`)
  dibuang.

## [1.4.0] - 2026-12-10

### Ditambahkan
- **Gambar yang diunggah sebagai galley tampil di sidebar "Article Figures"**, bukan lagi sebagai tombol di bagian Teks
  Lengkap. Berlaku untuk galley berformat gambar (PNG, JPG, dst.), baik tergolong galley utama maupun suplemen
  (mis. jenis komponen "Hasil Penelitian"). Gambar di dalam galley HTML tetap ikut ditampilkan seperti sebelumnya.
- **Penampil gambar bergaya MDPI**: thumbnail 3 kolom; klik membuka pop-up dengan judul (Gambar 1, 2, ...), tombol
  **Buka gambar ukuran penuh** (tab baru), tombol sebelumnya/berikutnya (juga panah keyboard), keterangan, dan **detail**
  yang diisi saat unggah berkas di OJS bila tersedia: Nama, Pembuat, Penerbit, Sumber, Subjek, Kontributor, Tanggal, Bahasa.
  Baris yang kosong tidak ditampilkan.
- Gambar pertama dipakai sebagai gambar Open Graph bila artikel tidak punya sampul; JSON-LD ScholarlyArticle memuat
  `associatedMedia` (ImageObject) untuk gambar-gambar tersebut.

### Diperbaiki
- **URL menu penerbit, Login, dan Register** memakai konteks situs `index`:
  `/raziq/en/badan-hukum` menjadi `/index/en/badan-hukum` (sebelumnya segmen jurnal dibuang sehingga `en` dibaca
  sebagai nama jurnal). Tautan judul/logo penerbit mengikuti aturan yang sama: `/index/en`.

## [1.3.2] - 2026-12-10

### Diperbaiki
- **Submenu tidak bisa ditutup di mobile.** Setelah toggle diketuk, ia tetap berstatus fokus dan (di sebagian peramban)
  "hover" yang menempel; aturan `:focus-within`/`:hover` dan kelas `in_focus` tema induk menahan submenu tetap terbuka walau
  status `dk-open` sudah dicabut, sehingga hanya ikon yang kembali. Perbaikan:
  - `:hover` dan `:focus-within` hanya membuka dropdown pada perangkat yang benar-benar punya hover (`@media (hover: hover)`).
  - Di panel hamburger, hanya kelas `dk-open` yang menentukan tampil atau tidaknya submenu.
  - JavaScript menangani klik pada fase *capture* sebagai satu-satunya pengendali toggle, membersihkan `in_focus` dan
    gaya inline dari tema induk saat menutup, dan melepas fokus saat toggle ditutup.
- **Esc** kini menutup dropdown walau fokus masih berada di toggle (keadaan `dk-shut`, hilang otomatis saat fokus atau
  kursor meninggalkan item).
- Ikon chevron di panel hamburger hanya mengikuti status terbuka yang sebenarnya.

## [1.3.1] - 2026-12-10

### Diperbaiki
- **URL menu penerbit** kini di tingkat situs, bukan tingkat jurnal: `/raziq/en/badan-hukum` menjadi `/en/badan-hukum`.
  OJS membuat URL menu dengan jurnal yang sedang dibuka; tema kini membuang segmen jurnal tersebut (hanya segmen
  pertama setelah `index.php`, bila ada). Item bertipe *Remote URL* tidak disentuh.
- **Login dan Register** di bilah penerbit mengarah ke tingkat situs (`/en/login`, `/en/user/register`). Item lain di
  menu akun (Dashboard, Profile, Logout, Administration) tetap di tingkat jurnal karena memang bergantung pada jurnal.
- Tautan judul/logo penerbit (brand) mengarah ke beranda situs, bukan beranda jurnal.
- **Ikon panah submenu**: panah segitiga bawaan tema induk diganti chevron SVG yang menghadap ke bawah saat tertutup dan
  berbalik ke atas saat terbuka (hover, fokus keyboard, atau klik). Berlaku di bilah penerbit, bilah jurnal, panel
  hamburger, dan header klasik.

## [1.3.0] - 2026-12-09

### Diubah: tata letak header (desktop)
Mode **Ringkas** (bawaan) menyusun ulang header jurnal bawaan OJS yang tinggi menjadi dua baris tipis:
1. **Bilah penerbit** (sticky): judul/logo penerbit + menu penerbit di kiri; ikon **pencarian** dan menu **akun**
   (Login/Register atau nama pengguna dengan submenu) di kanan.
2. **Bilah jurnal**: logo (dan nama) jurnal + menu jurnal (Current, Archives, Announcements, About).
   Di halaman artikel, nama jurnal disembunyikan di bilah ini karena sudah ada di toolbar sticky.
Header jurnal bawaan OJS disembunyikan lewat CSS hanya jika bilah baru berhasil disisipkan.
Pilihan **Klasik** (Theme options > Tata letak header) mempertahankan header bawaan OJS di bawah bilah penerbit.
Tautan lewati-ke-konten (skip link) ditambahkan ke bilah penerbit.

### Diubah: versi mobile
- Tombol **Cite**, **Share**, dan **PDF** di toolbar artikel hanya berupa ikon (nama aksesibel tetap ada).
- Menu penerbit, menu jurnal, dan menu akun dipadukan dalam satu panel hamburger; bilah jurnal hanya menampilkan identitas
  jurnal (disembunyikan di halaman artikel).
- Breadcrumb dimulai dengan ikon rumah (Home = beranda jurnal): `Home / Archives / Terbitan`. Di layar kecil hanya
  tampil `Home / … / item terakhir`, dan item terakhir dipotong dengan elipsis bila panjang.
- Daftar isi (TOC) disembunyikan di bawah 760px. Tablet tetap memakai chip.

### Diperbaiki
- Dropdown menu jurnal tertutup toolbar sticky.

## [1.2.1] - 2026-12-09

Perbaikan dari uji 1.2.0 (daftar jurnal kosong di halaman utama penerbit, bilah penerbit tidak tampil, galat Open Graph).

### Diperbaiki
- Galat `Class "PKP\file\PublicFileManager" not found`: di OJS 3.5 kelas ini berada di `APP\file`. Kini dicari di
  kedua namespace. Ini memulihkan data halaman utama penerbit (kartu jurnal, hero, angka, artikel terbaru) dan tag Open Graph
  di halaman artikel (sebelumnya seluruh blok Open Graph gagal).
- Bilah penerbit tidak pernah tampil: filter output menghabiskan bilah itu pada potongan HTML pertama (menu yang dirender
  OJS dengan `fetch()`), sebelum halaman utuh selesai. Kini hanya halaman utuh (yang memiliki `<body>`) yang dapat
  menyisipkannya.
- Daftar jurnal di halaman utama penerbit tidak lagi bergantung pada satu variabel template; ada cadangan lewat
  repositori konteks dan DAO. Hasilnya dicatat di komentar diagnostik (`site: journals=N via=...`).
- Logo/thumbnail yang gagal dimuat tidak lagi menggagalkan bilah penerbit atau tag Open Graph.

## [1.2.0] - 2026-12-09

### Ditambahkan
- **Header penerbit:** bilah di atas header jurnal berisi judul/logo situs (penerbit) dan menu situs (Administration >
  Site Settings > Navigation Menus, area *primary*). Klik judul kembali ke halaman utama penerbit. Bilah ini sticky;
  toolbar artikel menempel di bawahnya. Di ponsel menunya menjadi tombol hamburger. Menu induk di bilah ini juga tidak
  berupa tautan (aturan yang sama dengan menu jurnal).
- **Halaman utama penerbit** (`indexSite.tpl`): hero dengan judul situs, ringkasan dari "About" situs, tombol Jelajahi
  jurnal, penghitung jurnal dan artikel, kartu jurnal (thumbnail atau inisial berwarna, deskripsi, Lihat jurnal,
  Terbitan terkini), artikel terbaru lintas jurnal, dan bagian Tentang penerbit. JSON-LD Organization, WebSite, ItemList.
- **Article Metrics (sidebar):** badge Dimensions (dimuat malas), jumlah sitasi Crossref (diambil dari API Crossref
  berdasarkan DOI, di-cache 24 jam di peramban), jumlah Dilihat dan Unduhan dari statistik penggunaan OJS.
- **Article Metrics (H2 di bagian bawah artikel, masuk TOC):** diagram batang 12 bulan terakhir (Dilihat dan Unduhan),
  berupa SVG yang dibuat di server (tanpa JavaScript tambahan).
- Pop-up penulis/editor: foto profil dari akun OJS (penulis dicocokkan lewat email; tanpa foto tampil inisial),
  afiliasi dengan tautan ROR (OJS 3.5), ORCID, dan ikon tab-baru pada semua tautan eksternal.
- Bagian Lisensi dalam kotak berlatar khusus dengan kalimat gaya MDPI: "(c) 2026 ... Artikel ini ... di bawah syarat dan
  ketentuan lisensi Creative Commons ... (CC BY-NC-SA 4.0)".
- Breadcrumb: Penerbit / Jurnal / Arsip / Terbitan.

### Diubah
- Tombol **Cite** dan **Share** memakai ikon SVG (Lucide) dan teks singkat.
- Blok "Cara Mengutip" tidak lagi tampil di halaman; sitasi hanya ada di pop-up Cite.
  Akibatnya hook `Templates::Article::Details` tidak dipanggil lagi di halaman artikel.
- Referensi: tautan berbentuk `[Website]` dan `[Google Scholar]` di baris baru, dengan ikon tab-baru.
- Baris sitasi (nama jurnal, tahun, volume) diganti DOI sebagai teks tautan tanpa `https://doi.org/`
  (jika DOI belum ada, baris lama tetap tampil).

## [1.1.0] - 2026-12-09

### Ditambahkan
- Referensi berupa daftar bernomor. Di bawah tiap referensi ada tautan **Website** (memakai DOI jika ada, jika tidak URL
  pertama di dalam referensi; tidak tampil jika keduanya tidak ada) dan **Google Scholar** (pencarian otomatis memakai
  judul referensi; jika judul tidak bisa dikenali, memakai seluruh teks referensi tanpa DOI/URL).
- Tombol **Cara Mengutip** di toolbar membuka pop-up: teks sitasi, pilihan gaya sitasi sesuai yang terpasang di plugin
  Citation Style Language (dimuat saat dipilih), tombol **Salin**, dan tautan unduh sitasi (RIS, BibTeX).
- Label Akses Terbuka kini berupa ikon gembok terbuka (SVG) dengan teks alternatif untuk pembaca layar, tanpa teks penuh.
- Meta SEO: `<meta name="description">` (dari abstrak, dipotong otomatis di batas kata, maks. sekitar 158 karakter),
  `<meta name="date">`, `<meta name="last-modified">`, `robots` (artikel), `article:published_time`, `article:modified_time`,
  `og:updated_time`, Twitter Card lengkap.
- JSON-LD diperluas (satu blok `@graph` per halaman): Organization (penerbit), Periodical, ScholarlyArticle
  (penulis + afiliasi + ORCID, editor, DOI, lisensi, hak cipta, kata kunci, daftar referensi `citation`, `isPartOf`
  Issue/Volume/Periodical), BreadcrumbList, WebSite + SearchAction (beranda), PublicationIssue (halaman terbitan),
  CollectionPage (arsip), WebPage (halaman statis dan pengumuman).

### Diperbaiki
- Academic Editors tidak tampil: pengambilan editor kini memakai query langsung ke tabel `stage_assignments` dan
  `user_groups`, tidak lagi bergantung pada API StageAssignment yang berbeda antarversi OJS.
- Bagian SEO dipecah (deskripsi, canonical, Open Graph, JSON-LD) dan masing-masing dilindungi, sehingga satu kegagalan
  tidak menghilangkan yang lain. Meta description kini dicetak langsung oleh tema.
- Komentar diagnostik kini memuat jumlah penugasan editor dan ID peran yang ditemukan.

## [1.0.1] - 2026-12-09

Perbaikan dari uji pertama di instalasi OJS 3.5 (artikel tanpa penulis, abstrak, TOC, dan panel kanan; galat 404 pada theme.js).

### Diperbaiki
- Data artikel (penulis, abstrak, kata kunci, TOC, editor, riwayat, gambar, artikel terkait) sekarang disiapkan saat
  template dirender lewat `{call_hook name="Diklinko::ArticleData"}`, bukan sebelum halaman dirender.
  Setiap bagian juga dibungkus penanganan galat sendiri, sehingga satu bagian yang gagal tidak menyembunyikan bagian lain.
- Galat 404 `theme.js`: skrip kini didaftarkan lewat API tema resmi (`addScript` di `init()`).
  `article.js` digabung ke `theme.js` (satu permintaan).
- Baris sitasi menampilkan "%2023": OJS 3.5 memakai format tanggal PHP (`Y`), bukan `%Y`. Kini: *RZQ* **2023**, *2*(2), 97-101.
- Blok "Cara Mengutip" ganda dihapus. Kini hanya keluaran plugin Citation Style Language (hook `Templates::Article::Details`),
  diletakkan setelah Referensi sesuai urutan TOC.
- Ukuran huruf terlalu kecil: tema induk memakai ukuran dasar bukan 16px, sehingga semua ukuran tema kini dalam px.
- Judul artikel memakai bobot reguler seperti MDPI. Semua gaya artikel diberi cakupan `.dk-page` agar tidak tertimpa tema induk.
- Toolbar tidak lagi terpotong di sisi kanan; wadah artikel kini rata tengah.
- TOC kosong tidak lagi menampilkan judul "Daftar Isi".
- Daftar afiliasi yang diringkas kini terpotong tepat di baris ketiga.
- Pada layar kecil, nama jurnal di toolbar disembunyikan agar tombol muat.

### Ditambahkan
- Komentar HTML diagnostik di `<head>`: `<!-- diklinkoTheme 1.0.1 | assets: ... | ok -->` atau daftar galat yang tertangkap.

## [1.0.0] - 2026-12-09

Rilis pertama. Dasar: Default Child Theme OJS 3 (PKP), untuk OJS 3.5.

### Ditambahkan
- Halaman artikel tunggal 3 kolom bergaya MDPI: Daftar Isi (kiri), konten (tengah), detail (kanan).
  Desktop 3 kolom, tablet 2 kolom, ponsel 1 kolom dengan daftar isi berupa chip yang bisa digeser.
- Toolbar artikel: Cite, Share (Web Share API / salin tautan), Download PDF.
- Daftar isi dibuat di sisi server dari bagian yang tersedia (Abstrak, Kata Kunci, Teks Lengkap,
  Referensi, Cara Mengutip, Lisensi), dengan penanda bagian aktif (scroll-spy).
- Nama penulis membuka pop-up (`<dialog>` bawaan browser): nama, afiliasi, ORCID, Google Scholar.
  Email hanya untuk penulis korespondensi dan dipecah agar tidak mudah dipanen bot.
- Penomoran afiliasi berurutan sesuai urutan penulis (1, 2, 3, ...). Penulis tanpa afiliasi tidak diberi nomor.
- Sidebar kanan (akordeon `<details>`, tanpa JavaScript): Academic Editors, Publication History,
  Article Figures (lightbox), Related Articles. Panel yang tidak punya data disembunyikan.
- Academic Editors diambil dari penugasan tahap workflow naskah (stage assignments), lengkap dengan foto profil OJS.
  Opsi tema: Section + Journal Editor / hanya Section Editor / sembunyikan.
- Publication History: Received (dateSubmitted), Revised (unggahan berkas revisi terakhir, cadangan: tanggal
  keputusan Request Revisions), Accepted (keputusan Accept), Published (datePublished). Baris kosong disembunyikan.
- Menu navigasi: item induk yang memiliki sub-menu tidak lagi berupa tautan (tanpa href, tanpa `#`,
  tidak membuka URL). Klik/Enter/Spasi hanya membuka-menutup sub-menu. Item tanpa anak tetap tautan biasa.
- SEO: meta description otomatis (abstrak / paragraf awal halaman / deskripsi jurnal), canonical sadar locale,
  Open Graph + Twitter Card, JSON-LD (ScholarlyArticle + BreadcrumbList di artikel, Periodical + WebSite di beranda).
- Performa: font Inter lokal (woff2, preload, fallback dengan metrik disesuaikan untuk menekan CLS),
  JavaScript vanilla tanpa library, JS artikel hanya dimuat di halaman artikel.
- Filter output gambar: otomatis menambahkan alt, title, width, height (gambar lokal), loading="lazy" dan decoding="async".
- Opsi tema: hapus Font Awesome bawaan (bawaan: tidak dihapus), ID Google Analytics 4 (dimuat setelah interaksi pertama).
- Bahasa: Inggris dan Indonesia (`id` dan `id_ID`).

### Catatan
- Nama folder tema harus tetap `diklinkoTheme` (tanpa nomor versi). Versi ada pada nama berkas ZIP dan version.xml.
- Belum diuji pada instalasi OJS langsung. Lihat README untuk daftar uji.

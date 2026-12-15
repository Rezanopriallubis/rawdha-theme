# Panduan Blok Sidebar Rawdhah

Semua blok dibuat lewat **Custom Block Manager** bawaan OJS. Urutan dan aktif/nonaktifnya diatur di
Settings > Website > Appearance > Sidebar (seret untuk mengurutkan).

## 1. Blok bawaan tema
Buat Custom Block baru (nama bebas, mis. `statistik`), lalu isi kontennya HANYA dengan satu penanda:

| Penanda di isi blok | Hasil |
|---|---|
| `[dk-statistik-ringkas]` | Blok Statistik Pengunjung: Total Tayangan, Unduhan Artikel, 5 negara teratas, tautan ke halaman statistik |
| `[dk-metrik-jurnal]` | Blok Metrik Kinerja Jurnal: penerimaan, waktu review, waktu terbit, sitasi, h-index |

Judul, ikon, dan desain ditentukan tema. Datanya otomatis; pengaturannya di Appearance > Theme.
Kunjungan pertama setelah penanda dipasang bisa belum menampilkan blok (data sedang disiapkan di belakang layar); muat ulang sekali lagi.

## 2. Blok custom dengan ikon pilihan
Di editor isi blok, tulis BARIS PERTAMA seperti ini, lalu lanjutkan isi blok di bawahnya:

    [icon:users] Mitra Kami

Tema mengubah baris itu menjadi judul berikon dengan desain standar. Tanpa penanda, blok tampil seperti biasa.

## 3. Ikon yang tersedia
`activity`, `alert`, `award`, `bar-chart`, `bell`, `book`, `bookmark`, `calendar`, `chart`, `check`, `clipboard`, `clock`, `code`, `database`, `download`, `edit`, `external`, `eye`, `file`, `flag`, `folder`, `globe`, `heart`, `help`, `home`, `image`, `info`, `layers`, `link`, `lock`, `mail`, `phone`, `pie-chart`, `pin`, `quote`, `rss`, `search`, `send`, `shield`, `star`, `tag`, `target`, `trending-up`, `upload`, `user`, `users`, `video`, `zap`

(Nama ikon tidak peka huruf besar/kecil. Nama yang salah membuat baris pertama tampil apa adanya.)

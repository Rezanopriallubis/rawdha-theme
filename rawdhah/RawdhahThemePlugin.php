<?php

/**
 * Rawdhah - child theme of the OJS Default theme (OJS 3.5).
 * Box layout, green palette, dynamic header/homepage blocks via theme options.
 */

namespace APP\plugins\themes\rawdhah;

use APP\core\Application;
use APP\facades\Repo;
use APP\submission\Submission;
use APP\template\TemplateManager;
use PKP\facades\Locale;
use PKP\plugins\Hook;
use PKP\plugins\ThemePlugin;

class RawdhahThemePlugin extends ThemePlugin
{
    private array $issueCountCache = [];
    private array $seo = [];
    private bool $filterOn = false;
    private bool $lean = true;
    private string $themeUrl = '';

    public function isActive()
    {
        if (defined('SESSION_DISABLE_INIT')) {
            return true;
        }
        return parent::isActive();
    }

    public function init()
    {
        $this->setParent('defaultthemeplugin');

        $this->addOption('dkAccent', 'FieldColor', [
            'label' => 'Warna aksen/pembatas (kuning)',
            'description' => 'Warna utama tema diambil dari opsi "Base Colour" di bagian atas formulir ini. Opsi ini mengatur warna pembatas/aksen.',
            'default' => '#fbb913',
        ]);
        $this->addOption('dkLean', 'FieldOptions', [
            'label' => 'Mode cepat (hapus aset yang tidak dipakai tema)',
            'description' => 'Menghapus FontAwesome, Swiper, Popper, Bootstrap JS, CSS/JS plugin sitasi dan font bawaan Default Theme dari halaman publik. Matikan bila ada plugin pihak ketiga yang butuh aset tersebut.',
            'type' => 'radio',
            'options' => [
                ['value' => true, 'label' => 'Aktif (disarankan)'],
                ['value' => false, 'label' => 'Nonaktif'],
            ],
            'default' => true,
        ]);
        $this->addOption('dkCrossrefStart', 'FieldText', [
            'label' => 'Crossref Cited-by: ambil sitasi sejak (YYYY-MM-DD)',
            'description' => 'Tanggal awal pencarian sitasi (tanggal kecocokan dicatat Crossref). Default 2020-01-01. Kredensial disimpan di file {files_dir}/rawdhah/crossref-credentials.json.',
            'default' => '2020-01-01',
        ]);
        $this->addOption('dkHomeAnnouncements', 'FieldText', [
            'label' => 'Jumlah pengumuman di beranda',
            'description' => 'Dipakai bila isian "Display on Homepage" di pengaturan Announcements OJS bernilai 0. Angka saja. Default 3. Fitur Announcements harus aktif.',
            'default' => '3',
        ]);
        $this->addOption('dkStatLink', 'FieldText', [
            'label' => 'Blok sidebar statistik: tautan "Lihat statistik lengkap"',
            'description' => 'URL lengkap (https://...) atau cukup path halaman custom, mis. statistik. Kosongkan untuk menyembunyikan tautan.',
            'default' => '',
        ]);
        $this->addOption('dkStatSource', 'FieldText', [
            'label' => 'Blok sidebar statistik: teks sumber data (di kanan judul)',
            'description' => 'Contoh: OJS + Google Analytics. Kosongkan untuk menyembunyikan.',
            'default' => 'OJS + Google Analytics',
        ]);
        $this->addOption('dkMetAccept', 'FieldText', [
            'label' => 'Blok metrik: Tingkat Penerimaan (isi manual)',
            'description' => 'Contoh: 23.8%. Kosongkan untuk dihitung otomatis dari data OJS (terbit + dijadwalkan dibagi terbit + dijadwalkan + ditolak).',
            'default' => '',
        ]);
        $this->addOption('dkMetReview', 'FieldText', [
            'label' => 'Blok metrik: Rata-rata Waktu Review (isi manual)',
            'description' => 'Contoh: 26 Hari. Kosongkan untuk dihitung otomatis (naskah dikirim sampai keputusan editor pertama setelah review).',
            'default' => '',
        ]);
        $this->addOption('dkMetPublish', 'FieldText', [
            'label' => 'Blok metrik: Waktu Hingga Publikasi (isi manual)',
            'description' => 'Contoh: 48 Hari. Kosongkan untuk dihitung otomatis (naskah dikirim sampai tanggal terbit).',
            'default' => '',
        ]);
        $this->addOption('dkMetCitations', 'FieldText', [
            'label' => 'Blok metrik: Total Sitasi Ilmiah (isi manual)',
            'description' => 'Contoh: 1.420. Google Scholar tidak punya API resmi, jadi angka dari Google Scholar diisi manual. Kosongkan bila ingin memakai OpenAlex (lihat opsi API key).',
            'default' => '',
        ]);
        $this->addOption('dkMetHindex', 'FieldText', [
            'label' => 'Blok metrik: H-Index (isi manual)',
            'description' => 'Contoh: 18. Kosongkan bila ingin memakai OpenAlex.',
            'default' => '',
        ]);
        $this->addOption('dkMetSource', 'FieldText', [
            'label' => 'Blok metrik: nama sumber H-Index manual',
            'description' => 'Tampil sebagai "{nama} H-Index". Default: Google Scholar.',
            'default' => 'Google Scholar',
        ]);
        $this->addOption('dkOpenAlexKey', 'FieldText', [
            'label' => 'OpenAlex API key (opsional)',
            'description' => 'Gratis di openalex.org/settings/api. Bila diisi, sitasi dan h-index jurnal diambil otomatis dari OpenAlex (berdasarkan ISSN) untuk baris yang tidak diisi manual.',
            'default' => '',
        ]);
        $this->addOption('dkStatsPath', 'FieldText', [
            'label' => 'Statistik: path halaman custom',
            'description' => 'Path halaman custom (Navigation Menu Item) yang memuat dasbor statistik. Default: statistik. Alternatif: tulis [dk-statistik] di isi halaman mana pun.',
            'default' => 'statistik',
        ]);
        $this->addOption('dkGa4Property', 'FieldText', [
            'label' => 'Google Analytics 4: Property ID',
            'description' => 'Angka saja (GA4 > Admin > Property details > Property ID). Bukan Measurement ID (G-XXXX).',
            'default' => '',
        ]);
        $this->addOption('dkGa4KeyPath', 'FieldText', [
            'label' => 'Google Analytics 4: lokasi file kunci service account (JSON)',
            'description' => 'Path absolut di server. Kosongkan untuk memakai {files_dir}/rawdhah/ga4-service-account.json. Jangan simpan di folder publik (public_html).',
            'default' => '',
        ]);
        $this->addOption('dkGa4Start', 'FieldText', [
            'label' => 'Google Analytics 4: hitung data sejak (YYYY-MM-DD)',
            'description' => 'Tanggal awal laporan. Default 2023-01-01.',
            'default' => '2023-01-01',
        ]);
        $this->addOption('dkGa4Hours', 'FieldText', [
            'label' => 'Google Analytics 4: lama cache (jam)',
            'description' => 'Data diambil dari Google paling sering sekali per periode ini. Default 6.',
            'default' => '6',
        ]);
        $this->addOption('dkCrossmark', 'FieldOptions', [
            'label' => 'Logo Crossmark (halaman artikel)',
            'description' => 'Tombol Crossmark tampil di deretan info di bawah hero artikel (setelah Terbit dan Lisensi), hanya bila artikel punya DOI. Jurnal harus sudah terdaftar di program Crossmark Crossref agar popup berisi data.',
            'type' => 'radio',
            'options' => [
                ['value' => 'horizontal', 'label' => 'Horizontal (logo dengan teks, 130 x 28 px)'],
                ['value' => 'square', 'label' => 'Persegi (logo saja, 36 x 36 px)'],
            ],
            'default' => 'horizontal',
        ]);
        $this->addOption('dkAccreditationLabel', 'FieldText', [
            'label' => 'Teks akreditasi (bar atas)',
            'description' => 'Contoh: TERAKREDITASI SINTA 2. Kosongkan untuk menyembunyikan. Boleh diisi teks apa saja.',
            'default' => '',
        ]);
        $this->addOption('dkDoiPrefix', 'FieldText', [
            'label' => 'Prefix DOI (bar atas)',
            'description' => 'Contoh: 10.35870/jiat. Kosongkan untuk menyembunyikan.',
            'default' => '',
        ]);
        $this->addOption('dkBadge', 'FieldText', [
            'label' => 'Lencana kecil di atas judul',
            'description' => 'Contoh: OJS 3.5 PORTAL. Kosongkan untuk menyembunyikan.',
            'default' => 'OJS 3.5 PORTAL',
        ]);
        $this->addOption('dkFrequency', 'FieldText', [
            'label' => 'Teks frekuensi terbit',
            'description' => 'Contoh: Triwulan (3 edisi per tahun: April, Agustus, Desember).',
            'default' => '',
        ]);
        $this->addOption('dkTagline', 'FieldText', [
            'label' => 'Tagline di bawah judul jurnal',
            'description' => 'Satu kalimat deskripsi singkat. Kosongkan untuk menyembunyikan.',
            'default' => '',
        ]);
        $this->addOption('dkStats', 'FieldTextarea', [
            'label' => 'Kotak statistik beranda (maks. 4 baris)',
            'description' => 'Satu baris satu kotak, format: LABEL | NILAI | KETERANGAN. Contoh nilai awal di bawah hanyalah contoh, ganti sesuai data jurnal Anda. Kosongkan semua untuk menyembunyikan.',
            'default' => "Tingkat Penerimaan | 23.8% | Seleksi Ketat\nWaktu Review | 26 Hari | Keputusan Pertama\nTotal Sitasi | 1.420 | Google Scholar\nH-Index | 18 | Bereputasi SINTA 2",
        ]);
        $this->addOption('dkAccrShort', 'FieldText', [
            'label' => 'Status akreditasi: singkatan (lingkaran)',
            'description' => 'Contoh: S2',
            'default' => '',
        ]);
        $this->addOption('dkAccrTitle', 'FieldText', [
            'label' => 'Status akreditasi: judul',
            'description' => 'Contoh: SINTA 2 ACCREDITED. Juga dipakai sebagai lencana di halaman artikel.',
            'default' => '',
        ]);
        $this->addOption('dkAccrBody', 'FieldText', [
            'label' => 'Status akreditasi: lembaga',
            'description' => 'Contoh: Kemendikbudristek RI',
            'default' => '',
        ]);
        $this->addOption('dkAccrSk', 'FieldTextarea', [
            'label' => 'Status akreditasi: nomor SK',
            'description' => 'Teks SK akreditasi.',
            'default' => '',
        ]);
        $this->addOption('dkIndexers', 'FieldTextarea', [
            'label' => 'Daftar pengindeks (logo)',
            'description' => 'Satu baris satu pengindeks, format: NAMA | LOGO | TAUTAN. LOGO boleh nama file di folder images/indexers/ tema, atau URL penuh (mulai https:// atau /). Kosongkan LOGO untuk memakai gambar dummy.',
            'default' => "Pengindeks 1 | dummy.svg | \nPengindeks 2 | dummy.svg | \nPengindeks 3 | dummy.svg | \nPengindeks 4 | dummy.svg | \nPengindeks 5 | dummy.svg | \nPengindeks 6 | dummy.svg | \nPengindeks 7 | dummy.svg | \nPengindeks 8 | dummy.svg | ",
        ]);
        $this->addOption('dkHomeArticles', 'FieldText', [
            'label' => 'Jumlah artikel pilihan di beranda',
            'description' => 'Angka. Default 4.',
            'default' => '4',
        ]);

        $this->addOption('dkEditorialInfo', 'FieldTextarea', [
            'label' => 'Info editorial (tab Editor & Riwayat Naskah)',
            'description' => 'Satu baris satu kotak, format: JUDUL | ISI. Contoh: Model Peer Review | Double-Blind Peer Review (2 reviewer independen). Tampil di semua artikel. Kosongkan untuk menyembunyikan.',
            'default' => '',
        ]);

        $this->addStyle('dk-theme', 'styles/theme.min.css', ['priority' => TemplateManager::STYLE_SEQUENCE_LAST]);
        $this->addScript('dk-theme', 'js/theme.min.js');

        Hook::add('TemplateManager::display', [$this, 'assignThemeData']);
    }

    public function getDisplayName()
    {
        return 'Rawdhah (Child of Default Theme)';
    }

    public function getDescription()
    {
        return 'Tema anak dari Default Theme OJS 3.5 dengan tata letak kotak (box), nuansa hijau keislaman, dan blok dinamis di header serta beranda.';
    }

    private function opt(string $name, string $fallback = ''): string
    {
        $v = $this->getOption($name);
        return ($v === null) ? $fallback : trim((string) $v);
    }

    /** UI strings: [en, id] */
    private function strings(bool $id): array
    {
        $s = [
            'home' => ['Home', 'Beranda'],
            'submit' => ['Submit', 'Kirim Naskah'],
            'submitNow' => ['New Submission', 'Kirim Naskah Baru'],
            'viewCurrent' => ['View Current Issue', 'Lihat Terbitan Terkini'],
            'currentIssue' => ['Current Issue', 'Terbitan Terkini'],
            'tocFull' => ['Full Table of Contents', 'Daftar Isi Lengkap'],
            'tocShort' => ['View TOC', 'Lihat Daftar Isi'],
            'featured' => ['Featured articles in this issue', 'Artikel pilihan terbitan ini'],
            'showing' => ['Showing', 'Menampilkan'],
            'articlesPub' => ['published articles', 'artikel terbit'],
            'announcements' => ['Latest Announcements', 'Pengumuman Terkini'],
            'allAnn' => ['All announcements', 'Semua pengumuman'],
            'indexers' => ['Indexing Partners & Scholarly Repositories', 'Mitra Pengindeks & Repositori Ilmiah'],
            'indexersNote' => ['Articles are registered and indexed globally to maximise visibility and research impact.', 'Artikel didaftarkan dan diindeks secara global untuk memastikan visibilitas dan dampak riset yang optimal.'],
            'accrStatus' => ['Accreditation Status', 'Status Akreditasi'],
            'authorPortal' => ['Author Portal', 'Portal Penulis'],
            'submitOnline' => ['Submit Online', 'Kirim Naskah Online'],
            'authorGuide' => ['Author Guidelines', 'Panduan Penulis'],
            'aboutJournal' => ['About the Journal', 'Tentang Jurnal'],
            'editorialTeam' => ['Editorial Masthead', 'Dewan Editorial'],
            'archives' => ['Journal Archives', 'Arsip Terbitan'],
            'total' => ['Total', 'Total'],
            'issues' => ['Issues', 'Terbitan'],
            'archiveIntro' => ['Digital archive of all issues published by', 'Arsip digital seluruh edisi yang telah dipublikasikan oleh'],
            'filterYear' => ['Filter by year', 'Filter Tahun'],
            'allYears' => ['All years', 'Semua Tahun'],
            'published' => ['Published', 'Dipublikasikan'],
            'articlesIn' => ['Published articles', 'Naskah Terbit'],
            'backArchive' => ['Back to archive', 'Kembali ke Arsip Terbitan'],
            'backIssue' => ['Back to article list', 'Kembali ke Daftar Artikel'],
            'articlesBadge' => ['articles published', 'artikel dipublikasikan'],
            'year' => ['Year', 'Tahun'],
            'openAbs' => ['Show abstract', 'Buka Abstrak'],
            'closeAbs' => ['Hide abstract', 'Tutup Abstrak'],
            'detail' => ['Full details', 'Detail Lengkap'],
            'pageAbbr' => ['pp.', 'Hal.'],
            'manuscripts' => ['articles', 'Naskah'],
            'download' => ['Download', 'Unduh'],
            'tabAbs' => ['Abstract & Keywords', 'Abstrak & Kata Kunci'],
            'tabRefs' => ['References', 'Daftar Pustaka'],
            'tabMetrics' => ['Statistics & Metrics', 'Statistik & Metrik'],
            'tabCite' => ['How to Cite', 'Cara Sitasi'],
            'keywords' => ['Keywords / index terms', 'Kata kunci / istilah indeks'],
            'abstractWord' => ['abstract', 'abstrak'],
            'pubDate' => ['Published', 'Terbit'],
            'license' => ['License', 'Lisensi'],
            'corr' => ['Corresponding author', 'Penulis korespondensi'],
            'copy' => ['Copy', 'Salin'],
            'copied' => ['Copied', 'Tersalin'],
            'active' => ['Active', 'Aktif'],
            'submitted' => ['Submitted', 'Naskah dikirim'],
            'version' => ['Version', 'Versi'],
            'issue' => ['Issue', 'Terbitan'],
            'section' => ['Section', 'Rubrik'],
            'articleCover' => ['Article cover image', 'Gambar sampul artikel'],
            'suppFiles' => ['Supplementary files', 'Berkas pendukung'],
            'noIssue' => ['No issue has been published yet.', 'Belum ada terbitan yang dipublikasikan.'],
            'oldVersion' => ['This is not the latest version of this article.', 'Ini bukan versi terbaru dari artikel ini.'],
            'latestVersion' => ['See latest version', 'Lihat versi terbaru'],
            'noAbstract' => ['No abstract available.', 'Abstrak tidak tersedia.'],
            'noRefs' => ['No references listed.', 'Daftar pustaka tidak tersedia.'],
            'articlesWord' => ['Articles', 'Artikel'],
            'search' => ['Search', 'Pencarian'],
            'readMore' => ['Read more', 'Selengkapnya'],
            'ftCta' => ['Ready to publish your manuscript?', 'Siap menerbitkan naskah Anda?'],
            'ftCtaSub' => ['Submit your work and join our community of authors and reviewers.', 'Kirimkan naskah Anda dan bergabunglah bersama komunitas penulis dan mitra bebestari kami.'],
            'ftNav' => ['Navigation', 'Navigasi'],
            'ftAuthors' => ['For Authors', 'Untuk Penulis'],
            'ftContact' => ['Contact', 'Kontak'],
            'currentShort' => ['Current Issue', 'Terbitan Terkini'],
            'archiveShort' => ['Archives', 'Arsip Terbitan'],
            'annShort' => ['Announcements', 'Pengumuman'],
            'privacy' => ['Privacy Statement', 'Pernyataan Privasi'],
            'contactUs' => ['Contact Us', 'Hubungi Kami'],
            'backTop' => ['Back to top', 'Kembali ke atas'],
            'themeBy' => ['Theme', 'Tema'],
            'citeHead' => ['How to Cite This Article', 'Cara Mengutip Artikel Ini'],
            'citeSub' => ['Choose the citation style that fits your manuscript.', 'Pilih gaya sitasi yang sesuai dengan kebutuhan manuskrip Anda.'],
            'citeErr' => ['This style could not be loaded.', 'Gaya sitasi ini gagal dimuat.'],
            'refHead' => ['References', 'Daftar Pustaka'],
            'refSub' => ['Scholarly works cited in this article. Links to the DOI or original source, and to Google Scholar, support verification and literature tracing.', 'Karya ilmiah yang dirujuk dalam artikel ini. Tautan ke DOI atau sumber asli, serta Google Scholar, membantu verifikasi dan penelusuran literatur.'],
            'refView' => ['View Article', 'Lihat Artikel'],
            'issnE' => ['E-ISSN (Online):', 'E-ISSN (Online):'],
            'issnP' => ['P-ISSN (Print):', 'P-ISSN (Cetak):'],
            'copyCite' => ['Copy Citation', 'Salin Sitasi'],
            'tabHistory' => ['Editor & Article History', 'Editor & Riwayat Naskah'],
            'metHead' => ['Usage & Citation Statistics (Metrics)', 'Statistik Penggunaan & Sitasi'],
            'metSub' => ['Usage data from the OJS statistics system; citations from Crossref and Dimensions.', 'Data penggunaan dari sistem statistik OJS; sitasi dari Crossref dan Dimensions.'],
            'metViews' => ['Total Views', 'Total Dilihat'],
            'metViewsSub' => ['Abstract Views', 'Tayangan Abstrak'],
            'metDl' => ['Total PDF Downloads', 'Total Unduhan PDF'],
            'metDlSub' => ['Galley PDF Downloads', 'Unduhan Berkas PDF'],
            'metDim' => ['Dimensions Citations', 'Sitasi Dimensions'],
            'metDimSub' => ['Dimensions Badge', 'Lencana Dimensions'],
            'metCr' => ['Crossref Citations', 'Sitasi Crossref'],
            'metCrSub' => ['Source: Crossref', 'Sumber: Crossref'],
            'citedHead' => ['Cited by', 'Dikutip oleh'],
            'citedSub' => ['Works that cite this article, as recorded by Crossref Cited-by.', 'Karya yang mengutip artikel ini, sesuai data Cited-by Crossref.'],
            'metTrend' => ['Monthly Reading Trend', 'Tren Pembacaan Bulanan'],
            'metViewsLegend' => ['Views', 'Tayangan'],
            'metDlLegend' => ['Downloads', 'Unduhan'],
            'metNoData' => ['Statistics are not available for this article yet.', 'Statistik belum tersedia untuk artikel ini.'],
            'edHead' => ['Editorial Information & Review History', 'Informasi Editorial & Riwayat Proses Review'],
            'edSub' => ['Transparency of the editorial process for this article.', 'Transparansi tata kelola ilmiah untuk naskah ini.'],
            'edTimeline' => ['Publishing milestones:', 'Kronologi Penerbitan Naskah:'],
            'edEditor' => ['Handling editor:', 'Editor Penanggung Jawab:'],
            'edFacts' => ['Process summary:', 'Ringkasan Proses:'],
            'stepLabel' => ['Step', 'Langkah'],
            'stepReceived' => ['Submission Received', 'Naskah Diterima'],
            'stepRevised' => ['Revised', 'Revisi Naskah'],
            'stepAccepted' => ['Accepted', 'Diterima'],
            'stepPublished' => ['Published', 'Dipublikasikan'],
            'affiliation' => ['Affiliation', 'Afiliasi'],
            'daysAccept' => ['Time to acceptance', 'Waktu hingga diterima'],
            'daysAcceptDesc' => ['Counted from submission to the acceptance decision.', 'Dihitung sejak naskah dikirim sampai keputusan diterima.'],
            'daysPublish' => ['Time to publication', 'Waktu hingga terbit'],
            'daysPublishDesc' => ['Counted from submission to publication.', 'Dihitung sejak naskah dikirim sampai dipublikasikan.'],
            'rounds' => ['Review rounds', 'Putaran review'],
            'roundsDesc' => ['Number of peer-review rounds the manuscript went through.', 'Jumlah putaran penelaahan sejawat yang dilalui naskah.'],
            'days' => ['days', 'hari'],
            'day' => ['day', 'hari'],
            'roundUnit' => ['round', 'putaran'],
            'roundsUnit' => ['rounds', 'putaran'],
            'edNote' => ['The revision step appears only when an editor requested revisions for this article.', 'Langkah revisi hanya tampil bila editor meminta revisi pada naskah ini.'],
            'issnPortal' => ['Open in the ISSN Portal', 'Buka di Portal ISSN'],
            'pubDetails' => ['Publication details:', 'Detail Publikasi:'],
            'stHead' => ['Visitor Statistics', 'Statistik Pengunjung'],
            'stSub' => ['Visit data from Google Analytics 4. Figures count visitors and visits across the whole site, not only article reads.', 'Data kunjungan dari Google Analytics 4. Angka menghitung pengunjung dan kunjungan di seluruh situs, bukan hanya pembacaan artikel.'],
            'stUsers' => ['Visitors', 'Pengunjung'],
            'stUsersSub' => ['Unique users', 'Pengguna unik'],
            'stNew' => ['New visitors', 'Pengunjung baru'],
            'stNewSub' => ['First-time users', 'Pengguna pertama kali'],
            'stSessions' => ['Visits', 'Kunjungan'],
            'stSessionsSub' => ['Sessions', 'Sesi'],
            'stViews' => ['Pages viewed', 'Halaman dilihat'],
            'stViewsSub' => ['Page views', 'Tayangan halaman'],
            'stDur' => ['Avg. visit duration', 'Rerata durasi kunjungan'],
            'stEng' => ['Engagement rate', 'Tingkat keterlibatan'],
            'stSince' => ['Since', 'Sejak'],
            'stUpdated' => ['Updated', 'Diperbarui'],
            'stOnline' => ['online now', 'sedang online'],
            'stTrend' => ['Monthly Visitor Trend', 'Tren Pengunjung Bulanan'],
            'stLegendUsers' => ['Visitors', 'Pengunjung'],
            'stLegendSessions' => ['Visits', 'Kunjungan'],
            'stCountries' => ['Visitors by Country', 'Pengunjung Menurut Negara'],
            'stCountriesSub' => ['countries recorded', 'negara tercatat'],
            'stCities' => ['Top Cities', 'Kota Teratas'],
            'stDevices' => ['Devices', 'Perangkat'],
            'stChannels' => ['Traffic Sources', 'Sumber Kunjungan'],
            'stPages' => ['Most Viewed Articles', 'Artikel Paling Banyak Dilihat'],
            'stViewsWord' => ['views', 'tayangan'],
            'stNone' => ['Visitor statistics are temporarily unavailable.', 'Statistik pengunjung sementara tidak tersedia.'],
            'stSource' => ['Source: Google Analytics 4. Totals can differ from OJS usage statistics because they measure different things.', 'Sumber: Google Analytics 4. Total dapat berbeda dari statistik penggunaan OJS karena keduanya mengukur hal yang berbeda.'],
            'stMin' => ['min', 'mnt'],
            'stSec' => ['sec', 'dtk'],
            'sbViews' => ['Total Views', 'Total Tayangan'],
            'sbDownloads' => ['Article Downloads', 'Unduhan Artikel'],
            'sbFull' => ['View full statistics', 'Lihat statistik lengkap'],
            'mbHead' => ['Journal Performance Metrics', 'Metrik Kinerja Jurnal'],
            'mbAccept' => ['Acceptance Rate', 'Tingkat Penerimaan'],
            'mbReview' => ['Average Review Time', 'Rata-rata Waktu Review'],
            'mbPublish' => ['Time to Publication', 'Waktu Hingga Publikasi'],
            'mbCitations' => ['Total Scholarly Citations', 'Total Sitasi Ilmiah'],
            'mbCitationsOA' => ['Total Citations (OpenAlex)', 'Total Sitasi (OpenAlex)'],
            'mbHindexOA' => ['H-Index (OpenAlex)', 'H-Index (OpenAlex)'],
            'annTitle' => ['Announcements', 'Pengumuman'],
            'annArchive' => ['Announcements Archive', 'Arsip Pengumuman'],
            'annIntro' => ['Official announcements from', 'Pengumuman resmi dari'],
            'annCategory' => ['Category:', 'Kategori:'],
            'annAll' => ['All announcements', 'Semua Pengumuman'],
            'annSearch' => ['Search announcements...', 'Cari pengumuman...'],
            'annCount' => ['announcements', 'pengumuman'],
            'annRead' => ['Read more', 'Baca Selengkapnya'],
            'annBack' => ['Back to announcements', 'Kembali ke Arsip Pengumuman'],
            'annPublished' => ['Published', 'Dipublikasikan'],
            'annNone' => ['No announcements found.', 'Tidak ada pengumuman yang cocok.'],
            'annLabel' => ['Announcement', 'Pengumuman'],
            'poweredBy' => ['Powered by Open Journal Systems', 'Didukung oleh Open Journal Systems'],
        ];
        $out = [];
        foreach ($s as $k => $v) {
            $out[$k] = $id ? $v[1] : $v[0];
        }
        return $out;
    }


    private function hexToHsl(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (!preg_match('/^[0-9a-f]{6}$/i', $hex)) {
            $hex = '0f766e';
        }
        $r = hexdec(substr($hex, 0, 2)) / 255;
        $g = hexdec(substr($hex, 2, 2)) / 255;
        $b = hexdec(substr($hex, 4, 2)) / 255;
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        $h = 0;
        $s = 0;
        if ($max !== $min) {
            $d = $max - $min;
            $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
            if ($max === $r) {
                $h = ($g - $b) / $d + ($g < $b ? 6 : 0);
            } elseif ($max === $g) {
                $h = ($b - $r) / $d + 2;
            } else {
                $h = ($r - $g) / $d + 4;
            }
            $h *= 60;
        }
        return [$h, $s, $l];
    }

    private function hslToHex(float $h, float $s, float $l): string
    {
        $s = max(0, min(1, $s));
        $l = max(0, min(1, $l));
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        $h = fmod($h + 360, 360);
        if ($h < 60) {
            [$r, $g, $b] = [$c, $x, 0];
        } elseif ($h < 120) {
            [$r, $g, $b] = [$x, $c, 0];
        } elseif ($h < 180) {
            [$r, $g, $b] = [0, $c, $x];
        } elseif ($h < 240) {
            [$r, $g, $b] = [0, $x, $c];
        } elseif ($h < 300) {
            [$r, $g, $b] = [$x, 0, $c];
        } else {
            [$r, $g, $b] = [$c, 0, $x];
        }
        return sprintf('#%02x%02x%02x', round(($r + $m) * 255), round(($g + $m) * 255), round(($b + $m) * 255));
    }

    private function crossmarkCfg(): array
    {
        $v = (string) $this->getOption('dkCrossmark');
        $square = ($v === 'square' || substr($v, -2) === '-s');
        $dir = $this->themeUrl . '/images/crossmark/';
        return $square
            ? ['on' => true, 'logo' => $dir . 'crossmark-square.svg', 'width' => 36, 'height' => 36, 'square' => true]
            : ['on' => true, 'logo' => $dir . 'crossmark-horizontal.svg', 'width' => 130, 'height' => 28, 'square' => false];
    }

    private function resolveBase(): string
    {
        $b = (string) $this->getOption('baseColour');
        if (!preg_match('/^#?[0-9a-f]{3}([0-9a-f]{3})?$/i', $b) || strtolower(ltrim($b, '#')) === '1e6292') {
            return '#0f766e';
        }
        return $b;
    }

    /** Whole palette is derived from ONE base colour (OJS "Base Colour" option). */
    private function paletteCss(string $base, string $accent): string
    {
        if (!preg_match('/^#?[0-9a-f]{3}([0-9a-f]{3})?$/i', $base) || strtolower(ltrim($base, '#')) === '1e6292') {
            $base = '#0f766e'; // untouched OJS default blue -> use theme's own green
        }
        if (!preg_match('/^#?[0-9a-f]{3}([0-9a-f]{3})?$/i', $accent)) {
            $accent = '#fbb913';
        }
        [$h, $s, $l] = $this->hexToHsl($base);
        $s = max(0.30, min($s, 0.92));
        $link = $l > 0.38 ? $this->hslToHex($h, $s, 0.32) : $this->hslToHex($h, $s, $l);
        [$ah, $as, $al] = $this->hexToHsl($accent);
        $v = [
            '--dk-hero1' => $this->hslToHex($h, min(0.9, $s * 1.1), 0.10),
            '--dk-hero2' => $this->hslToHex($h, $s * 0.8, 0.20),
            '--dk-nav' => $this->hslToHex($h, $s * 0.8, 0.21),
            '--dk-green-d' => $this->hslToHex($h, $s * 0.9, 0.24),
            '--dk-green' => $link,
            '--dk-mint' => $this->hslToHex($h, min(0.85, $s * 1.05), 0.66),
            '--dk-tint' => $this->hslToHex($h, 0.55, 0.96),
            '--dk-tint-b' => $this->hslToHex($h, 0.50, 0.80),
            '--dk-bg' => $this->hslToHex($h, 0.18, 0.95),
            '--dk-soft' => $this->hslToHex($h, 0.30, 0.97),
            '--dk-line' => $this->hslToHex($h, 0.16, 0.89),
            '--dk-ink' => $this->hslToHex($h, 0.30, 0.11),
            '--dk-muted' => $this->hslToHex($h, 0.08, 0.40),
            '--dk-accent' => $this->hslToHex($ah, $as, $al),
            '--dk-accent-d' => $this->hslToHex($ah, $as, max(0, $al - 0.08)),
        ];
        $out = 'html:root{';
        foreach ($v as $k => $c) {
            $out .= $k . ':' . $c . ';';
        }
        return $out . '}';
    }

    private function jsonLdSafe(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    private function buildSeo($templateMgr, $request, $context): array
    {
        $seo = ['desc' => '', 'type' => 'website', 'image' => '', 'jsonld' => '', 'robots' => '', 'url' => '', 'themeColor' => '', 'site' => '', 'crossmarkDoi' => ''];
        $url = (string) $request->getCompleteUrl();
        $seo['url'] = strtok($url, '?');
        $page = (string) $request->getRequestedPage();
        if (in_array($page, ['login', 'user', 'search', 'submission', 'submissions', 'reviewer', 'dashboard', 'lostPassword'], true)) {
            $seo['robots'] = 'noindex,follow';
        }
        if (!$context) {
            return $seo;
        }
        $seo['site'] = (string) $context->getLocalizedName();
        $ctxDesc = $this->excerpt($context->getLocalizedData('searchDescription') ?: ($context->getLocalizedData('description') ?: $context->getLocalizedName()), 158);
        $seo['desc'] = $ctxDesc;

        $filesDir = (string) $templateMgr->getTemplateVars('publicFilesDir');
        foreach (['homepageImage', 'pageHeaderLogoImage'] as $k) {
            $img = $context->getLocalizedData($k);
            if (is_array($img) && !empty($img['uploadName']) && $filesDir !== '') {
                $seo['image'] = $filesDir . '/' . rawurlencode($img['uploadName']);
                break;
            }
        }

        $article = $templateMgr->getTemplateVars('article');
        $pub = $templateMgr->getTemplateVars('publication');
        $issue = $templateMgr->getTemplateVars('issue');
        $ann = $templateMgr->getTemplateVars('announcement');
        $issn = array_values(array_filter([(string) $context->getData('onlineIssn'), (string) $context->getData('printIssn')]));

        try {
            if ($page === 'article' && $article && $pub) {
                $seo['type'] = 'article';
                $abs = $this->excerpt($pub->getLocalizedData('abstract'), 158);
                if ($abs !== '') {
                    $seo['desc'] = $abs;
                }
                try {
                    $cover = (string) $pub->getLocalizedCoverImageUrl($context->getId());
                    if ($cover !== '') {
                        $seo['image'] = $cover;
                    } elseif ($issue && (string) $issue->getLocalizedCoverImageUrl() !== '') {
                        $seo['image'] = (string) $issue->getLocalizedCoverImageUrl();
                    }
                } catch (\Throwable $e) {
                }
                $authors = [];
                foreach (($pub->getData('authors') ?: []) as $a) {
                    $p = ['@type' => 'Person', 'name' => (string) $a->getFullName()];
                    $orgs = [];
                    foreach ($this->authorAffs($a)['items'] as $it) {
                        $org = ['@type' => 'Organization', 'name' => $it['name']];
                        if ($it['ror'] !== '') {
                            $org['sameAs'] = $it['ror'];
                        }
                        $orgs[] = $org;
                    }
                    if ($orgs) {
                        $p['affiliation'] = count($orgs) === 1 ? $orgs[0] : $orgs;
                    }
                    $orcid = trim((string) $a->getData('orcid'));
                    if ($orcid !== '') {
                        $p['sameAs'] = $orcid;
                    }
                    $authors[] = $p;
                }
                $kw = [];
                $kwAll = $pub->getData('keywords');
                if (is_array($kwAll) && $kwAll) {
                    $list = $kwAll[Locale::getLocale()] ?? ($kwAll[$pub->getData('locale')] ?? reset($kwAll));
                    foreach ((array) $list as $k) {
                        $n = is_array($k) ? ($k['name'] ?? '') : (string) $k;
                        if (trim($n) !== '') {
                            $kw[] = trim($n);
                        }
                    }
                }
                $ld = [
                    '@context' => 'https://schema.org',
                    '@type' => 'ScholarlyArticle',
                    'headline' => trim(strip_tags((string) $pub->getLocalizedTitle())),
                    'url' => $seo['url'],
                    'inLanguage' => substr((string) $pub->getData('locale'), 0, 2),
                    'author' => $authors,
                ];
                if ($seo['desc'] !== '') {
                    $ld['description'] = $seo['desc'];
                }
                if ($pub->getData('datePublished')) {
                    $ld['datePublished'] = date('Y-m-d', strtotime((string) $pub->getData('datePublished')));
                }
                if ($pub->getData('pages')) {
                    $ld['pagination'] = (string) $pub->getData('pages');
                }
                if ($kw) {
                    $ld['keywords'] = implode(', ', $kw);
                }
                if ($seo['image'] !== '') {
                    $ld['image'] = $seo['image'];
                }
                $doi = $pub->getData('doiObject');
                if ($doi) {
                    $ld['identifier'] = ['@type' => 'PropertyValue', 'propertyID' => 'DOI', 'value' => (string) $doi->getData('doi')];
                    if ($this->crossmarkCfg()['on']) {
                        $seo['crossmarkDoi'] = (string) $doi->getData('doi');
                    }
                    $ld['sameAs'] = (string) $doi->getResolvingUrl();
                }
                $lic = (string) ($templateMgr->getTemplateVars('licenseUrl') ?: $pub->getData('licenseUrl'));
                if ($lic !== '') {
                    $ld['license'] = $lic;
                }
                $periodical = ['@type' => 'Periodical', 'name' => (string) $context->getLocalizedName()];
                if ($issn) {
                    $periodical['issn'] = count($issn) === 1 ? $issn[0] : $issn;
                }
                $part = $periodical;
                if ($issue) {
                    if ($issue->getVolume()) {
                        $part = ['@type' => 'PublicationVolume', 'volumeNumber' => (string) $issue->getVolume(), 'isPartOf' => $part];
                    }
                    $part = ['@type' => 'PublicationIssue', 'issueNumber' => (string) $issue->getNumber(), 'isPartOf' => $part];
                    if ($issue->getYear()) {
                        $part['datePublished'] = (string) $issue->getYear();
                    }
                }
                $ld['isPartOf'] = $part;
                $seo['jsonld'] = $this->jsonLdSafe($ld);
            } elseif ($page === 'issue' && $issue && $request->getRequestedOp() !== 'archive') {
                $ident = (string) $issue->getIssueIdentification();
                $d = $this->excerpt($issue->getLocalizedDescription(), 158);
                $seo['desc'] = $d !== '' ? $d : $this->excerpt($ident . ' – ' . $ctxDesc, 158);
                if ((string) $issue->getLocalizedCoverImageUrl() !== '') {
                    $seo['image'] = (string) $issue->getLocalizedCoverImageUrl();
                }
            } elseif ($page === 'announcement' && $ann) {
                $seo['type'] = 'article';
                $sd = $this->annField($ann, 'descriptionShort') ?: $this->annField($ann, 'description');
                $d = $this->excerpt($sd, 158);
                if ($d !== '') {
                    $seo['desc'] = $d;
                }
            } elseif (in_array($page, ['', 'index'], true)) {
                $ld = ['@context' => 'https://schema.org', '@type' => 'Periodical', 'name' => (string) $context->getLocalizedName(), 'url' => $seo['url'], 'description' => $ctxDesc];
                if ($issn) {
                    $ld['issn'] = count($issn) === 1 ? $issn[0] : $issn;
                }
                if ($seo['image'] !== '') {
                    $ld['image'] = $seo['image'];
                }
                $seo['jsonld'] = $this->jsonLdSafe($ld);
            }
        } catch (\Throwable $e) {
            error_log('Rawdhah SEO failed: ' . $e->getMessage());
        }
        return $seo;
    }

    /** Output filter: description/canonical/OG/JSON-LD, font preload, lean asset removal. */
    public function outputFilter($html, $tpl)
    {
        if (!is_string($html) || stripos($html, '</head>') === false) {
            return $html;
        }
        $e = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $seo = $this->seo;

        if ($this->lean) {
            $html = preg_replace('#<link[^>]+(fontawesome|swiper|citationStyleLanguage|name=font)[^>]*>\s*#i', '', $html);
            $html = preg_replace('#<script[^>]+(popper|bootstrap|swiper|themes/default/js/main\.js|articleCitation\.js)[^>]*>\s*</script>\s*#i', '', $html);
        }
        $html = preg_replace('#(<script\b)([^>]+theme\.min\.js[^>]*>)#i', '$1 defer$2', $html, 1);

        $pre = '<link rel="preload" href="' . $e($this->themeUrl . '/fonts/plus-jakarta-sans.woff2') . '" as="font" type="font/woff2" crossorigin>';
        $html = preg_replace_callback('#<head([^>]*)>#i', fn ($m) => '<head' . $m[1] . '>' . $pre, $html, 1);

        if (!$seo) {
            return $html;
        }
        $tags = '';
        $title = '';
        if (preg_match('#<title>(.*?)</title>#is', $html, $m)) {
            $title = trim($m[1]);
        }
        if ($seo['desc'] !== '') {
            $html = preg_replace('#<meta\s+name=["\']description["\'][^>]*>\s*#i', '', $html);
            $tags .= '<meta name="description" content="' . $e($seo['desc']) . '">';
        }
        if ($seo['robots'] !== '' && stripos($html, 'name="robots"') === false) {
            $tags .= '<meta name="robots" content="' . $e($seo['robots']) . '">';
        }
        if ($seo['url'] !== '' && stripos($html, 'rel="canonical"') === false && $seo['robots'] === '') {
            $tags .= '<link rel="canonical" href="' . $e($seo['url']) . '">';
        }
        if ($seo['themeColor'] !== '') {
            $tags .= '<meta name="theme-color" content="' . $e($seo['themeColor']) . '">';
        }
        if (stripos($html, 'property="og:title"') === false && $title !== '') {
            $tags .= '<meta property="og:title" content="' . $title . '">'
                . '<meta property="og:type" content="' . $e($seo['type']) . '">'
                . '<meta property="og:url" content="' . $e($seo['url']) . '">'
                . '<meta property="og:site_name" content="' . $e($seo['site']) . '">';
            if ($seo['desc'] !== '') {
                $tags .= '<meta property="og:description" content="' . $e($seo['desc']) . '">';
            }
            if ($seo['image'] !== '') {
                $tags .= '<meta property="og:image" content="' . $e($seo['image']) . '">';
            }
            $tags .= '<meta name="twitter:card" content="' . ($seo['image'] !== '' ? 'summary_large_image' : 'summary') . '">';
        }
        if (($seo['crossmarkDoi'] ?? '') !== '' && stripos($html, 'content="doi:') === false) {
            $tags .= '<meta name="dc.identifier" content="doi:' . $e($seo['crossmarkDoi']) . '">';
        }
        if ($seo['jsonld'] !== '') {
            $tags .= '<script type="application/ld+json">' . $seo['jsonld'] . '</script>';
        }
        return preg_replace_callback('#</head>#i', fn ($m) => $tags . '</head>', $html, 1);
    }

    public function excerpt($text, $len = 160): string
    {
        $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        return mb_strlen($t) > $len ? rtrim(mb_substr($t, 0, $len - 1)) . '…' : $t;
    }

    public function smDate($value): string
    {
        if (!$value) {
            return '';
        }
        $ts = $value instanceof \DateTimeInterface ? $value->getTimestamp() : strtotime((string) $value);
        if (!$ts) {
            return '';
        }
        $id = str_starts_with(Locale::getLocale(), 'id');
        $m = $id
            ? ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']
            : ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        return date('d', $ts) . ' ' . $m[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    }

    private function lines(string $raw, int $max = 50): array
    {
        $rows = [];
        foreach (preg_split('/\R/', $raw) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $rows[] = array_map('trim', explode('|', $line));
            if (count($rows) >= $max) {
                break;
            }
        }
        return $rows;
    }

    /** Pick the best locale value from a [locale => value] array. */
    private function pickLocale(array $vals, ?string $primary = null): string
    {
        $cur = Locale::getLocale();
        $order = [$cur];
        foreach (array_keys($vals) as $k) {
            if (substr((string) $k, 0, 2) === substr($cur, 0, 2)) {
                $order[] = $k;
            }
        }
        if ($primary) {
            $order[] = $primary;
        }
        foreach ($order as $k) {
            if (isset($vals[$k]) && trim((string) $vals[$k]) !== '') {
                return (string) $vals[$k];
            }
        }
        foreach ($vals as $v) {
            if (is_string($v) && trim($v) !== '') {
                return $v;
            }
        }
        return '';
    }

    private function annField($a, string $field)
    {
        try {
            $v = $a->getLocalizedData($field);
            if (is_string($v) && $v !== '') {
                return $v;
            }
        } catch (\Throwable $e) {
        }
        $getters = ['title' => 'getLocalizedTitle', 'descriptionShort' => 'getLocalizedDescriptionShort', 'description' => 'getLocalizedDescription'];
        try {
            if (isset($getters[$field])) {
                $v = $a->{$getters[$field]}();
                if (is_string($v) && $v !== '') {
                    return $v;
                }
            }
        } catch (\Throwable $e) {
        }
        try {
            $v = method_exists($a, 'getAttribute') ? $a->getAttribute($field) : ($a->$field ?? null);
            if (is_array($v)) {
                return $this->pickLocale($v);
            }
            if (is_string($v)) {
                return $v;
            }
        } catch (\Throwable $e) {
        }
        return '';
    }

    public function assignThemeData($hookName, $args)
    {
        $templateMgr = $args[0];
        $tplName = (string) ($args[1] ?? '');
        $request = Application::get()->getRequest();
        $context = $request->getContext();
        $locale = Locale::getLocale();
        $isId = str_starts_with($locale, 'id');
        $themeUrl = $request->getBaseUrl() . '/' . $this->getPluginPath();

        $templateMgr->registerPlugin('modifier', 'dk_date', [$this, 'smDate']);
        $templateMgr->registerPlugin('modifier', 'dk_excerpt', [$this, 'excerpt']);
        $templateMgr->registerPlugin('function', 'dk_issue_count', [$this, 'smIssueCount']);
        $templateMgr->registerPlugin('function', 'dk_article_meta', [$this, 'smArticleMeta']);
        $templateMgr->registerPlugin('function', 'dk_article_stats', [$this, 'smArticleStats']);
        $templateMgr->registerPlugin('function', 'dk_citation', [$this, 'smCitation']);
        $templateMgr->registerPlugin('function', 'dk_cited_by', [$this, 'smCitedBy']);
        $templateMgr->registerPlugin('modifier', 'dk_blocks', [$this, 'smBlocks']);
        $templateMgr->registerPlugin('function', 'dk_article_editorial', [$this, 'smArticleEditorial']);

        $this->themeUrl = $themeUrl;
        $leanOpt = $this->getOption('dkLean');
        $this->lean = ($leanOpt === null) ? true : (bool) $leanOpt;
        $baseOpt = (string) $this->getOption('baseColour');
        $accentOpt = $this->opt('dkAccent', '#fbb913');
        $paletteCss = $this->paletteCss($baseOpt, $accentOpt);
        if ($this->lean) {
            $paletteCss .= '@font-face{font-family:FontAwesome;src:url(' . $themeUrl . '/fonts/fa-blank.woff2) format("woff2");font-display:block}';
        }
        $templateMgr->addStyleSheet('dk-vars', $paletteCss, ['inline' => true, 'priority' => TemplateManager::STYLE_SEQUENCE_LAST]);
        if (!$this->filterOn) {
            $templateMgr->registerFilter('output', [$this, 'outputFilter']);
            $this->filterOn = true;
        }

        $dk = ['t' => $this->strings($isId), 'themeUrl' => $themeUrl, 'year' => date('Y')];

        $dk['crossmark'] = $this->crossmarkCfg();
        $dk['accreditationLabel'] = $this->opt('dkAccreditationLabel');
        $dk['doiPrefix'] = $this->opt('dkDoiPrefix');
        $dk['badge'] = $this->opt('dkBadge', 'OJS 3.5 PORTAL');
        $dk['frequency'] = $this->opt('dkFrequency');
        $dk['tagline'] = $this->opt('dkTagline');
        $dk['accr'] = [
            'short' => $this->opt('dkAccrShort'),
            'title' => $this->opt('dkAccrTitle'),
            'body' => $this->opt('dkAccrBody'),
            'sk' => $this->opt('dkAccrSk'),
        ];

        $dk['stats'] = [];
        foreach (array_slice($this->lines($this->opt('dkStats')), 0, 4) as $r) {
            $dk['stats'][] = ['label' => $r[0] ?? '', 'value' => $r[1] ?? '', 'sub' => $r[2] ?? ''];
        }

        $dk['indexers'] = [];
        foreach ($this->lines($this->opt('dkIndexers')) as $r) {
            $logo = $r[1] ?? '';
            if ($logo === '') {
                $logo = 'dummy.svg';
            }
            if (!preg_match('#^(https?:)?//|^/#', $logo)) {
                $logo = $themeUrl . '/images/indexers/' . $logo;
            }
            $dk['indexers'][] = ['name' => $r[0] ?? '', 'logo' => $logo, 'url' => $r[2] ?? ''];
        }

        $limit = (int) $this->opt('dkHomeArticles', '4');
        $dk['limit'] = $limit > 0 ? $limit : 4;

        $dk['heroLead'] = '';
        $dk['issn'] = ['online' => '', 'print' => ''];
        $dk['locales'] = [];
        $dk['currentIssue'] = '';
        $dk['currentIssueUrl'] = '';
        try {
        if ($context) {
            $dk['heroLead'] = $this->excerpt($context->getLocalizedData('description'), 280);
            $dk['issn'] = [
                'online' => trim((string) $context->getData('onlineIssn')),
                'print' => trim((string) $context->getData('printIssn')),
            ];
            if (!$dk['doiPrefix']) {
                $dk['doiPrefix'] = (string) $context->getData('doiPrefix');
            }
            $names = $context->getSupportedLocaleNames();
            if (is_array($names) && count($names) > 1) {
                foreach ($names as $key => $name) {
                    $dk['locales'][] = [
                        'key' => $key,
                        'label' => strtoupper(substr($key, 0, 2)),
                        'name' => $name,
                        'active' => $key === $locale,
                        'url' => $request->url(null, 'user', 'setLocale', [$key], ['source' => $request->getRequestUrl()]),
                    ];
                }
            }
            try {
                $cur = Repo::issue()->getCurrent($context->getId());
                if ($cur) {
                    $dk['currentIssue'] = $cur->getIssueIdentification(['showTitle' => false]);
                    $dk['currentIssueUrl'] = $request->url(null, 'issue', 'current');
                }
            } catch (\Throwable $e) {
            }
        }
        } catch (\Throwable $e) {
            error_log('Rawdhah: context data failed: ' . $e->getMessage());
        }

        $this->announcementData($templateMgr, $request, $context, $tplName, $dk);

        try {
            $this->seo = $this->buildSeo($templateMgr, $request, $context);
            if (preg_match('/#([0-9a-f]{6})/i', $paletteCss, $mm) && preg_match('/--dk-hero2:(#[0-9a-f]{6})/i', $paletteCss, $m2)) {
                $this->seo['themeColor'] = $m2[1];
            }
        } catch (\Throwable $e) {
            $this->seo = [];
        }

        $templateMgr->assign('dk', $dk);
        try {
            $this->injectStats($templateMgr, $request, $isId);
        } catch (\Throwable $e) {
            error_log('Rawdhah stats page failed: ' . $e->getMessage());
        }
        return false;
    }

    /** {dk_issue_count issue=$issue} */
    public function smIssueCount($params, $template)
    {
        $issue = $params['issue'] ?? null;
        if (!$issue) {
            return '0';
        }
        $id = $issue->getId();
        if (!isset($this->issueCountCache[$id])) {
            try {
                $this->issueCountCache[$id] = Repo::submission()->getCollector()
                    ->filterByContextIds([$issue->getJournalId()])
                    ->filterByIssueIds([$id])
                    ->filterByStatus([Submission::STATUS_PUBLISHED])
                    ->getCount();
            } catch (\Throwable $e) {
                $this->issueCountCache[$id] = 0;
            }
        }
        return (string) $this->issueCountCache[$id];
    }

    /**
     * OJS 3.5 stores several affiliations per author (name + ROR). Returns
     * ['items' => [['name' => ..., 'ror' => 'https://ror.org/...'|''], ...], 'country' => '...'].
     * Falls back to the older single-string affiliation methods.
     */
    private function authorAffs($a): array
    {
        $items = [];
        try {
            $list = $a->getAffiliations();
            if ($list) {
                foreach ($list as $af) {
                    $name = trim(strip_tags((string) $af->getLocalizedName()));
                    $ror = trim((string) $af->getRor());
                    if ($ror !== '' && !preg_match('#^https?://#i', $ror)) {
                        $ror = 'https://ror.org/' . ltrim($ror, '/');
                    }
                    if ($name !== '' || $ror !== '') {
                        $items[] = ['name' => $name !== '' ? $name : $ror, 'ror' => $ror];
                    }
                }
            }
        } catch (\Throwable $e) {
            $items = [];
        }
        if (!$items) {
            $aff = '';
            try {
                $aff = (string) $a->getLocalizedAffiliationNamesAsString();
            } catch (\Throwable $e) {
                try {
                    $aff = (string) $a->getLocalizedAffiliation();
                } catch (\Throwable $e2) {
                }
            }
            if (trim($aff) === '') {
                try {
                    $aff = (string) $a->getLocalizedData('affiliation');
                } catch (\Throwable $e3) {
                }
            }
            $aff = trim(strip_tags($aff));
            if ($aff !== '') {
                $items[] = ['name' => $aff, 'ror' => ''];
            }
        }
        $country = '';
        if ($items) {
            try {
                $country = trim((string) $a->getCountryLocalized());
            } catch (\Throwable $e) {
            }
        }
        return ['items' => $items, 'country' => $country];
    }

    private function authorAffiliation($a): string
    {
        $d = $this->authorAffs($a);
        $s = implode(', ', array_map(fn ($i) => $i['name'], $d['items']));
        return ($s !== '' && $d['country'] !== '') ? $s . ', ' . $d['country'] : $s;
    }

    private function localeLabel(string $loc): string
    {
        $map = ['id' => 'Bahasa Indonesia', 'en' => 'English', 'ms' => 'Bahasa Melayu', 'ar' => 'العربية'];
        $p = substr($loc, 0, 2);
        return $map[$p] ?? $loc;
    }

    /** {dk_article_meta publication=$publication article=$article} -> assigns $dkMeta */
    public function smArticleMeta($params, $template)
    {
        $pub = $params['publication'] ?? null;
        $article = $params['article'] ?? null;
        $meta = ['authors' => [], 'affs' => [], 'abstracts' => [], 'altTitle' => '', 'keywords' => [], 'refs' => [], 'corr' => null, 'license' => null, 'cover' => '', 'section' => ''];
        if (!$pub) {
            $template->assign('dkMeta', $meta);
            return '';
        }
        $locale = Locale::getLocale();
        $primaryLoc = (string) $pub->getData('locale');

        $sec = $template->getTemplateVars('section');
        if ($sec) {
            try {
                $meta['section'] = (string) $sec->getLocalizedTitle();
            } catch (\Throwable $e) {
                try {
                    $meta['section'] = (string) $sec->getLocalizedData('title');
                } catch (\Throwable $e2) {
                }
            }
        }

        $affGroups = [];
        $primary = $pub->getData('primaryContactId');
        $authors = $pub->getData('authors');
        $n = 0;
        if ($authors) {
            foreach ($authors as $a) {
                $n++;
                $affData = $this->authorAffs($a);
                if ($affData['items']) {
                    $gk = json_encode($affData);
                    $affGroups[$gk]['data'] = $affData;
                    $affGroups[$gk]['nums'][] = $n;
                }
                $isCorr = $primary && $a->getId() == $primary;
                $row = [
                    'n' => $n,
                    'name' => (string) $a->getFullName(),
                    'orcid' => trim((string) $a->getData('orcid')),
                    'corr' => (bool) $isCorr,
                    'email' => $isCorr ? trim((string) $a->getData('email')) : '',
                ];
                if ($isCorr && $row['email'] !== '') {
                    $meta['corr'] = $row;
                }
                $meta['authors'][] = $row;
            }
        }
        foreach ($affGroups as $g) {
            $meta['affs'][] = [
                'nums' => '(' . implode(')(', $g['nums']) . ')',
                'items' => $g['data']['items'],
                'country' => $g['data']['country'],
                'text' => implode(', ', array_column($g['data']['items'], 'name')),
            ];
        }

        $abs = $pub->getData('abstract');
        if (is_array($abs)) {
            $keys = array_keys($abs);
            usort($keys, function ($x, $y) use ($primaryLoc, $locale) {
                $w = fn ($k) => $k === $primaryLoc ? 0 : ($k === $locale ? 1 : 2);
                return $w($x) <=> $w($y);
            });
            foreach ($keys as $k) {
                if (trim(strip_tags((string) $abs[$k])) !== '') {
                    $hmap = ['id' => 'Abstrak', 'ms' => 'Abstrak', 'ar' => 'الملخص'];
                    $meta['abstracts'][] = ['locale' => $k, 'label' => $this->localeLabel($k), 'heading' => $hmap[substr((string) $k, 0, 2)] ?? 'Abstract', 'text' => (string) $abs[$k]];
                }
            }
        }

        $titles = $pub->getData('title');
        if (is_array($titles)) {
            $shown = !empty($titles[$locale]) ? $locale : $primaryLoc;
            foreach ($titles as $k => $t) {
                if ($k !== $shown && trim((string) $t) !== '') {
                    $meta['altTitle'] = (string) $t;
                    break;
                }
            }
        }

        $kw = $pub->getData('keywords');
        if (is_array($kw) && $kw) {
            $list = $kw[$locale] ?? ($kw[$primaryLoc] ?? reset($kw));
            foreach ((array) $list as $k) {
                $s = is_array($k) ? ($k['name'] ?? '') : (is_object($k) ? ($k->name ?? '') : (string) $k);
                if (trim($s) !== '') {
                    $meta['keywords'][] = trim($s);
                }
            }
        }

        $mkRef = function (string $html): array {
            $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            $view = '';
            if (preg_match('#\b(10\.\d{4,9}/[^\s<>"\']+)#i', $plain, $m)) {
                $view = 'https://doi.org/' . rtrim($m[1], '.,;:)]}');
            } elseif (preg_match('#https?://[^\s<>"\']+#i', $plain, $m)) {
                $view = rtrim($m[0], '.,;:)]}');
            }
            $q = preg_replace('#https?://\S+#i', '', $plain);
            $q = preg_replace('#\b10\.\d{4,9}/\S+#i', '', $q);
            $q = trim(mb_substr(trim($q), 0, 220));
            return ['html' => $html, 'view' => $view, 'scholar' => 'https://scholar.google.com/scholar?q=' . rawurlencode($q)];
        };
        $pc = $template->getTemplateVars('parsedCitations');
        if ($pc) {
            foreach ($pc as $c) {
                try {
                    $meta['refs'][] = $mkRef((string) $c->getCitationWithLinks());
                } catch (\Throwable $e) {
                }
            }
        }
        if (!$meta['refs']) {
            foreach (preg_split('/\R+/', (string) $pub->getData('citationsRaw')) as $line) {
                if (trim($line) !== '') {
                    $meta['refs'][] = $mkRef(htmlspecialchars(trim($line)));
                }
            }
        }

        try {
            $ctx = $article ? $article->getData('contextId') : Application::get()->getRequest()->getContext()->getId();
            $meta['cover'] = (string) $pub->getLocalizedCoverImageUrl($ctx);
        } catch (\Throwable $e) {
        }

        $url = (string) ($template->getTemplateVars('licenseUrl') ?: $pub->getData('licenseUrl'));
        if ($url !== '') {
            $label = '';
            if (preg_match('#creativecommons\.org/licenses/([a-z\-]+)/([0-9.]+)#i', $url, $m)) {
                $label = 'CC ' . strtoupper($m[1]) . ' ' . $m[2];
            } elseif (stripos($url, 'publicdomain/zero') !== false) {
                $label = 'CC0';
            } else {
                $label = parse_url($url, PHP_URL_HOST) ?: $url;
            }
            $meta['license'] = ['url' => $url, 'label' => $label];
        }

        $template->assign('dkMeta', $meta);
        return '';
    }

    private function prop($o, string $attr, string $getter)
    {
        try {
            if (method_exists($o, $getter)) {
                return $o->$getter();
            }
        } catch (\Throwable $e) {
        }
        try {
            $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $attr));
            if (method_exists($o, 'getAttribute')) {
                $v = $o->getAttribute($snake);
                if ($v !== null) {
                    return $v;
                }
            }
            if (method_exists($o, 'getData')) {
                $v = $o->getData($attr);
                if ($v !== null) {
                    return $v;
                }
            }
            return $o->$attr ?? null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function fmtNum($n, bool $id): string
    {
        return number_format((int) $n, 0, $id ? ',' : '.', $id ? '.' : ',');
    }

    /** {dk_article_stats article=$article} -> assigns $dkStats */
    public function smArticleStats($params, $template)
    {
        $article = $params['article'] ?? null;
        $id = str_starts_with(Locale::getLocale(), 'id');
        $st = ['ok' => false, 'views' => '0', 'pdf' => '0', 'downloads' => '0', 'months' => [], 'range' => ''];
        if (!$article) {
            $template->assign('dkStats', $st);
            return '';
        }
        $args = ['contextIds' => [$article->getData('contextId')], 'submissionIds' => [$article->getId()]];
        $helper = 'PKP\statistics\PKPStatisticsHelper';
        try {
            $svc = app()->get('publicationStats');
            $interval = defined("$helper::STATISTICS_DIMENSION_MONTH") ? constant("$helper::STATISTICS_DIMENSION_MONTH") : 'month';
            $earliest = defined("$helper::STATISTICS_EARLIEST_DATE") ? constant("$helper::STATISTICS_EARLIEST_DATE") : '2001-01-01';
            $full = $args + ['dateStart' => $earliest, 'dateEnd' => date('Y-m-d')];
            $toMap = function ($rows) {
                $m = [];
                foreach ((array) $rows as $r) {
                    $d = substr((string) ($r['date'] ?? ''), 0, 7);
                    if ($d !== '') {
                        $m[$d] = (int) ($r['value'] ?? 0);
                    }
                }
                return $m;
            };
            $vMap = $toMap($svc->getTimeline($interval, $full + ['assocTypes' => [Application::ASSOC_TYPE_SUBMISSION]]));
            $dMap = $toMap($svc->getTimeline($interval, $full + ['assocTypes' => [Application::ASSOC_TYPE_SUBMISSION_FILE]]));
            $pdfTotal = array_sum($dMap);
            if (defined("$helper::STATISTICS_FILE_TYPE_PDF")) {
                try {
                    $pMap = $toMap($svc->getTimeline($interval, $full + [
                        'assocTypes' => [Application::ASSOC_TYPE_SUBMISSION_FILE],
                        'fileTypes' => [constant("$helper::STATISTICS_FILE_TYPE_PDF")],
                    ]));
                    $pdfTotal = array_sum($pMap);
                } catch (\Throwable $e) {
                }
            }
            $st['views'] = $this->fmtNum(array_sum($vMap), $id);
            $st['downloads'] = $this->fmtNum(array_sum($dMap), $id);
            $st['pdf'] = $this->fmtNum($pdfTotal, $id);
            $st['ok'] = true;

            $names = $id
                ? ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']
                : ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $cur = new \DateTime('first day of this month');
            $cur->modify('-5 months');
            $rows = [];
            $max = 0;
            for ($i = 0; $i < 6; $i++) {
                $key = $cur->format('Y-m');
                $v = $vMap[$key] ?? 0;
                $d = $dMap[$key] ?? 0;
                $max = max($max, $v, $d);
                $rows[] = ['label' => $names[(int) $cur->format('n') - 1] . ' ' . $cur->format('Y'), 'views' => $v, 'downloads' => $d];
                $cur->modify('+1 month');
            }
            if ($max > 0) {
                foreach ($rows as &$r) {
                    $r['vh'] = $r['views'] > 0 ? max(4, (int) round($r['views'] / $max * 100)) : 0;
                    $r['dh'] = $r['downloads'] > 0 ? max(4, (int) round($r['downloads'] / $max * 100)) : 0;
                }
                unset($r);
                $st['months'] = $rows;
                $st['range'] = $rows[0]['label'] . ' – ' . $rows[5]['label'];
            }
        } catch (\Throwable $e) {
            error_log('Rawdhah stats timeline failed: ' . $e->getMessage());
            try {
                $t = app()->get('publicationStats')->getTotals($args);
                $st['views'] = $this->fmtNum($t['abstractViews'] ?? 0, $id);
                $st['downloads'] = $this->fmtNum($t['galleyViews'] ?? 0, $id);
                $st['pdf'] = $this->fmtNum($t['pdfViews'] ?? ($t['galleyViews'] ?? 0), $id);
                $st['ok'] = true;
            } catch (\Throwable $e2) {
                error_log('Rawdhah stats totals failed: ' . $e2->getMessage());
            }
        }
        $template->assign('dkStats', $st);
        return '';
    }

    /** {dk_citation article=$article publication=$publication issue=$issue} -> assigns $dkCite */
    public function smCitation($params, $template)
    {
        $article = $params['article'] ?? null;
        $pub = $params['publication'] ?? null;
        $issue = $params['issue'] ?? null;
        $cite = ['enabled' => false, 'styles' => [], 'downloads' => [], 'fallback' => '', 'firstHtml' => ''];
        if (!$article || !$pub) {
            $template->assign('dkCite', $cite);
            return '';
        }
        $request = Application::get()->getRequest();
        $context = $request->getContext();
        $cid = $context ? $context->getId() : null;
        $qs = ['submissionId' => $article->getId(), 'publicationId' => $pub->getId()];

        // Fallback (APA-like) text built from metadata
        try {
            $names = [];
            foreach (($pub->getData('authors') ?: []) as $a) {
                $fam = '';
                $giv = '';
                try {
                    $fam = (string) $a->getLocalizedFamilyName();
                    $giv = (string) $a->getLocalizedGivenName();
                } catch (\Throwable $e) {
                }
                if ($fam === '') {
                    $names[] = (string) $a->getFullName();
                } else {
                    $ini = '';
                    foreach (preg_split('/\s+/u', trim($giv)) as $part) {
                        if ($part !== '') {
                            $ini .= mb_substr($part, 0, 1) . '. ';
                        }
                    }
                    $names[] = trim($fam . ', ' . trim($ini));
                }
            }
            $authorStr = count($names) > 1 ? implode(', ', array_slice($names, 0, -1)) . ', & ' . end($names) : ($names[0] ?? '');
            $year = $pub->getData('datePublished') ? date('Y', strtotime((string) $pub->getData('datePublished'))) : '';
            $txt = $authorStr . ($year ? " ($year)." : '.') . ' ' . trim(strip_tags((string) $pub->getLocalizedTitle())) . '.';
            if ($context) {
                $txt .= ' ' . $context->getLocalizedName();
            }
            if ($issue) {
                $txt .= ', ' . $issue->getVolume() . ($issue->getNumber() ? '(' . $issue->getNumber() . ')' : '');
            }
            if ($pub->getData('pages')) {
                $txt .= ', ' . $pub->getData('pages');
            }
            $txt .= '.';
            $doi = $pub->getData('doiObject');
            if ($doi) {
                $txt .= ' ' . $doi->getResolvingUrl();
            }
            $cite['fallback'] = trim(preg_replace('/\s+/', ' ', $txt));
        } catch (\Throwable $e) {
        }

        try {
            $plugin = \PKP\plugins\PluginRegistry::getPlugin('generic', 'citationstylelanguageplugin');
            if ($plugin && $plugin->getEnabled($cid)) {
                $styles = $plugin->getEnabledCitationStyles($cid);
                $labels = ['apa' => 'APA', 'ieee' => 'IEEE', 'harvard-cite-them-right' => 'Harvard', 'vancouver' => 'Vancouver',
                    'chicago-author-date' => 'Chicago', 'modern-language-association' => 'MLA', 'ama' => 'AMA', 'turabian-fullnote-bibliography' => 'Turabian',
                    'acm-sig-proceedings' => 'ACM', 'acs-nano' => 'ACS',
                    'associacao-brasileira-de-normas-tecnicas' => 'ABNT'];
                $order = ['apa', 'ieee', 'harvard-cite-them-right', 'vancouver'];
                foreach ((array) $styles as $sty) {
                    $sid = (string) ($sty['id'] ?? '');
                    if ($sid === '') {
                        continue;
                    }
                    $cite['styles'][] = [
                        'id' => $sid,
                        'label' => $labels[$sid] ?? strtoupper((string) ($sty['title'] ?? $sid)),
                        'url' => $request->url(null, 'citationstylelanguage', 'get', [$sid], $qs),
                        'rank' => ($k = array_search($sid, $order, true)) === false ? 99 : $k,
                    ];
                }
                usort($cite['styles'], fn ($x, $y) => $x['rank'] <=> $y['rank']);
                foreach ((array) $plugin->getEnabledCitationDownloads($cid) as $dl) {
                    $did = (string) ($dl['id'] ?? '');
                    if ($did === '') {
                        continue;
                    }
                    $ext = (string) ($dl['fileExtension'] ?? $did);
                    $note = $did === 'ris' ? ' (Mendeley/Zotero)' : ($did === 'bibtex' ? ' (BibTeX)' : '');
                    $cite['downloads'][] = [
                        'id' => $did,
                        'label' => strtoupper($did === 'bibtex' ? 'BibTeX' : $did),
                        'dl' => '.' . $ext . $note,
                        'url' => $request->url(null, 'citationstylelanguage', 'download', [$did], $qs),
                    ];
                }
                $cite['enabled'] = count($cite['styles']) > 0;
                if ($cite['enabled']) {
                    try {
                        $html = (string) $plugin->getCitation($request, $article, $cite['styles'][0]['id'], $params['issue'] ?? null, $pub);
                        if (trim(strip_tags($html)) !== '') {
                            $cite['firstHtml'] = trim($html);
                        }
                    } catch (\Throwable $e) {
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('Rawdhah citation failed: ' . $e->getMessage());
        }

        $template->assign('dkCite', $cite);
        return '';
    }

    private function editorsFor(int $sid): array
    {
        $assignments = [];
        try {
            if (class_exists('\PKP\stageAssignment\StageAssignment')) {
                $assignments = \PKP\stageAssignment\StageAssignment::withSubmissionIds([$sid])->get();
            }
        } catch (\Throwable $e) {
            $assignments = [];
        }
        if (!count($assignments)) {
            try {
                $dao = \PKP\db\DAORegistry::getDAO('StageAssignmentDAO');
                $assignments = $dao->getBySubmissionAndRoleIds($sid, [16, 17])->toArray();
            } catch (\Throwable $e) {
                $assignments = [];
            }
        }
        $out = [];
        $seen = [];
        foreach ($assignments as $as) {
            try {
                $uid = (int) $this->prop($as, 'userId', 'getUserId');
                $gid = (int) $this->prop($as, 'userGroupId', 'getUserGroupId');
                if (!$uid || isset($seen[$uid])) {
                    continue;
                }
                $ug = Repo::userGroup()->get($gid);
                $roleId = $ug ? (int) $this->prop($ug, 'roleId', 'getRoleId') : 0;
                if (!in_array($roleId, [16, 17], true)) {
                    continue;
                }
                $user = Repo::user()->get($uid, true);
                if (!$user) {
                    continue;
                }
                $role = '';
                try {
                    $role = (string) $ug->getLocalizedName();
                } catch (\Throwable $e) {
                    try {
                        $role = (string) $ug->getLocalizedData('name');
                    } catch (\Throwable $e2) {
                    }
                }
                $seen[$uid] = true;
                $name = (string) $user->getFullName();
                $avatar = '';
                try {
                    $img = $user->getData('profileImage');
                    if (is_string($img) && $img !== '') {
                        $img = json_decode($img, true);
                    }
                    if (!is_array($img) || (empty($img['uploadName']) && empty($img['name']))) {
                        $raw = \Illuminate\Support\Facades\DB::table('user_settings')
                            ->where('user_id', $uid)->where('setting_name', 'profileImage')
                            ->whereNotNull('setting_value')->where('setting_value', '!=', '')
                            ->value('setting_value');
                        $img = $raw ? json_decode((string) $raw, true) : null;
                    }
                    $up = is_array($img) ? ($img['uploadName'] ?? ($img['name'] ?? '')) : '';
                    if ($up !== '') {
                        $pubDir = trim((string) (\PKP\config\Config::getVar('files', 'public_files_dir') ?: 'public'), '/');
                        $avatar = Application::get()->getRequest()->getBaseUrl() . '/' . $pubDir . '/site/' . rawurlencode($up);
                    }
                } catch (\Throwable $e) {
                    error_log('Rawdhah avatar failed: ' . $e->getMessage());
                }
                $orcid = trim((string) $user->getData('orcid'));
                if ($orcid !== '' && !preg_match('#^https?://#i', $orcid)) {
                    $orcid = 'https://orcid.org/' . $orcid;
                }
                $parts = preg_split('/\s+/u', trim($name));
                $ini = mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
                $out[] = ['name' => $name, 'role' => $role, 'aff' => $this->authorAffiliation($user), 'affs' => $this->authorAffs($user), 'avatar' => $avatar, 'orcid' => $orcid, 'initials' => $ini];
            } catch (\Throwable $e) {
                continue;
            }
        }
        return $out;
    }

    /** {dk_article_editorial article=$article publication=$publication} -> assigns $dkEd */
    public function smArticleEditorial($params, $template)
    {
        $article = $params['article'] ?? null;
        $pub = $params['publication'] ?? null;
        $id = str_starts_with(Locale::getLocale(), 'id');
        $t = $this->strings($id);
        $ed = ['steps' => [], 'editors' => [], 'facts' => [], 'info' => []];
        if (!$article) {
            $template->assign('dkEd', $ed);
            return '';
        }
        $sid = (int) $article->getId();
        $submitted = $article->getData('dateSubmitted');
        $published = $pub ? $pub->getData('datePublished') : null;
        $accepted = null;
        $revised = null;
        $rounds = 0;

        try {
            $cls = 'PKP\decision\Decision';
            $c = fn ($n, $d) => defined("$cls::$n") ? constant("$cls::$n") : $d;
            $acceptTypes = [$c('ACCEPT', 3)];
            if (defined("$cls::SKIP_EXTERNAL_REVIEW")) {
                $acceptTypes[] = constant("$cls::SKIP_EXTERNAL_REVIEW");
            }
            $reviseTypes = [$c('PENDING_REVISIONS', 2), $c('RESUBMIT', 4)];
            $decisions = Repo::decision()->getCollector()->filterBySubmissionIds([$sid])->getMany();
            foreach ($decisions as $d) {
                $type = (int) $d->getData('decision');
                $ts = strtotime((string) $d->getData('dateDecided'));
                if (!$ts) {
                    continue;
                }
                if (in_array($type, $acceptTypes, true) && ($accepted === null || $ts < $accepted)) {
                    $accepted = $ts;
                }
                if (in_array($type, $reviseTypes, true) && ($revised === null || $ts > $revised)) {
                    $revised = $ts;
                }
            }
        } catch (\Throwable $e) {
            error_log('Rawdhah decisions failed: ' . $e->getMessage());
        }
        try {
            $rounds = (int) Repo::reviewRound()->getCollector()->filterBySubmissionIds([$sid])->getMany()->count();
        } catch (\Throwable $e) {
            $rounds = 0;
        }

        $steps = [];
        if ($submitted) {
            $steps[] = ['label' => $t['stepReceived'], 'date' => $this->smDate($submitted)];
        }
        if ($revised) {
            $steps[] = ['label' => $t['stepRevised'], 'date' => $this->smDate(date('Y-m-d', $revised))];
        }
        if ($accepted) {
            $steps[] = ['label' => $t['stepAccepted'], 'date' => $this->smDate(date('Y-m-d', $accepted))];
        }
        if ($published) {
            $steps[] = ['label' => $t['stepPublished'], 'date' => $this->smDate($published)];
        }
        $last = count($steps) - 1;
        [$hue] = $this->hexToHsl($this->resolveBase());
        foreach ($steps as $i => &$s) {
            $s['n'] = $i + 1;
            $s['last'] = ($i === $last);
            $pos = $last > 0 ? $i / $last : 1.0;
            [$sa, $la, $sb, $lb, $u] = $pos <= 0.5 ? [0.33, 0.86, 0.63, 0.47, $pos / 0.5] : [0.63, 0.47, 0.51, 0.16, ($pos - 0.5) / 0.5];
            $sat = $sa + ($sb - $sa) * $u;
            $lig = $la + ($lb - $la) * $u;
            $s['bg'] = $this->hslToHex($hue, $sat, $lig);
            $s['bd'] = $this->hslToHex($hue, $sat, max(0, $lig - 0.08));
            $s['dark'] = $lig < 0.42;
        }
        unset($s);
        $ed['steps'] = $steps;

        $ed['editors'] = $this->editorsFor($sid);

        $tsSub = $submitted ? strtotime((string) $submitted) : 0;
        $dayStr = fn (int $n) => $n . ' ' . ($n === 1 ? $t['day'] : $t['days']);
        if ($tsSub && $accepted) {
            $ed['facts'][] = ['label' => $t['daysAccept'], 'value' => $dayStr(max(0, (int) round(($accepted - $tsSub) / 86400))), 'desc' => $t['daysAcceptDesc']];
        }
        if ($tsSub && $published && strtotime((string) $published)) {
            $ed['facts'][] = ['label' => $t['daysPublish'], 'value' => $dayStr(max(0, (int) round((strtotime((string) $published) - $tsSub) / 86400))), 'desc' => $t['daysPublishDesc']];
        }
        if ($rounds > 0) {
            $ed['facts'][] = ['label' => $t['rounds'], 'value' => $rounds . ' ' . ($rounds === 1 ? $t['roundUnit'] : $t['roundsUnit']), 'desc' => $t['roundsDesc']];
        }

        foreach ($this->lines($this->opt('dkEditorialInfo')) as $r) {
            if (($r[0] ?? '') !== '' && ($r[1] ?? '') !== '') {
                $ed['info'][] = ['title' => $r[0], 'text' => $r[1]];
            }
        }

        $template->assign('dkEd', $ed);
        return '';
    }

    // ------------------------------------------------------------------
    // Visitor statistics page (Google Analytics 4 Data API)
    // ------------------------------------------------------------------

    private function injectStats($tm, $request, bool $isId): void
    {
        $content = $tm->getTemplateVars('content');
        if (!is_string($content)) {
            return;
        }
        $token = '[dk-statistik]';
        $hasToken = strpos($content, $token) !== false;
        $isPath = false;
        if ((string) $request->getRequestedPage() === 'navigationMenu' && (string) $request->getRequestedOp() === 'view') {
            $args = (array) $request->getRequestedArgs();
            $isPath = (($args[0] ?? '') === $this->opt('dkStatsPath', 'statistik'));
        }
        if (!$hasToken && !$isPath) {
            return;
        }
        $tm->assign('dkGa', $this->ga4Present($this->ga4Data(true, true), $isId));
        $html = $tm->fetch('frontend/components/dkStats.tpl');
        $tm->assign('content', $hasToken ? str_replace($token, $html, $content) : $content . $html);
    }

    private function dataDir(): string
    {
        return rtrim((string) \PKP\config\Config::getVar('files', 'files_dir'), '/\\') . '/rawdhah';
    }

    private function b64u(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    public function ga4Jwt(array $key): string
    {
        $now = time();
        $h = $this->b64u(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $c = $this->b64u(json_encode([
            'iss' => $key['client_email'],
            'scope' => 'https://www.googleapis.com/auth/analytics.readonly',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));
        $sig = '';
        if (!openssl_sign($h . '.' . $c, $sig, $key['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('openssl_sign failed (check the private key in the JSON file)');
        }
        return $h . '.' . $c . '.' . $this->b64u($sig);
    }

    private function ga4Token(array $key): string
    {
        $resp = Application::get()->getHttpClient()->request('POST', 'https://oauth2.googleapis.com/token', [
            'form_params' => ['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $this->ga4Jwt($key)],
            'timeout' => 12,
        ]);
        $j = json_decode((string) $resp->getBody(), true);
        if (empty($j['access_token'])) {
            throw new \RuntimeException('No access_token in Google response');
        }
        return $j['access_token'];
    }

    private function ga4Call(string $token, string $prop, string $method, array $body): array
    {
        $resp = Application::get()->getHttpClient()->request('POST', "https://analyticsdata.googleapis.com/v1beta/properties/{$prop}:{$method}", [
            'headers' => ['Authorization' => 'Bearer ' . $token],
            'json' => $body,
            'timeout' => 25,
        ]);
        return json_decode((string) $resp->getBody(), true) ?: [];
    }

    public function ga4Rows(array $report): array
    {
        $dims = array_column($report['dimensionHeaders'] ?? [], 'name');
        $mets = array_column($report['metricHeaders'] ?? [], 'name');
        $rows = [];
        foreach (($report['rows'] ?? []) as $r) {
            $row = [];
            foreach (($r['dimensionValues'] ?? []) as $i => $v) {
                $row[$dims[$i] ?? $i] = $v['value'] ?? '';
            }
            foreach (($r['metricValues'] ?? []) as $i => $v) {
                $row[$mets[$i] ?? $i] = $v['value'] ?? '0';
            }
            $rows[] = $row;
        }
        return $rows;
    }

    private function ga4Key(string $keyFile): array
    {
        if (!is_file($keyFile)) {
            throw new \RuntimeException('Key file not found: ' . $keyFile);
        }
        $key = json_decode((string) file_get_contents($keyFile), true);
        if (empty($key['client_email']) || empty($key['private_key'])) {
            throw new \RuntimeException('Key file is not a valid service account JSON');
        }
        return $key;
    }

    /** Pull everything from GA4 and return a compact raw array. */
    private function ga4Fetch(string $prop, string $keyFile, string $startOpt): array
    {
        $token = $this->ga4Token($this->ga4Key($keyFile));
        $start = preg_match('/^\d{4}-\d{2}-\d{2}$/', $startOpt) ? $startOpt : '2023-01-01';
        $range = [['startDate' => $start, 'endDate' => 'today']];
        $desc = fn (string $m) => [['metric' => ['metricName' => $m], 'desc' => true]];

        $b1 = $this->ga4Call($token, $prop, 'batchRunReports', ['requests' => [
            ['dateRanges' => $range, 'metrics' => [['name' => 'totalUsers'], ['name' => 'newUsers'], ['name' => 'sessions'], ['name' => 'screenPageViews'], ['name' => 'averageSessionDuration'], ['name' => 'engagementRate']]],
            ['dateRanges' => $range, 'dimensions' => [['name' => 'yearMonth']], 'metrics' => [['name' => 'totalUsers'], ['name' => 'sessions'], ['name' => 'screenPageViews']], 'orderBys' => [['dimension' => ['dimensionName' => 'yearMonth']]], 'limit' => 500],
            ['dateRanges' => $range, 'dimensions' => [['name' => 'country'], ['name' => 'countryId']], 'metrics' => [['name' => 'totalUsers'], ['name' => 'sessions']], 'orderBys' => $desc('totalUsers'), 'limit' => 250],
            ['dateRanges' => $range, 'dimensions' => [['name' => 'city'], ['name' => 'countryId']], 'metrics' => [['name' => 'totalUsers']], 'orderBys' => $desc('totalUsers'), 'limit' => 20],
            ['dateRanges' => $range, 'dimensions' => [['name' => 'deviceCategory']], 'metrics' => [['name' => 'totalUsers']], 'orderBys' => $desc('totalUsers'), 'limit' => 10],
        ]]);
        $r1 = $b1['reports'] ?? [];
        $b2 = $this->ga4Call($token, $prop, 'batchRunReports', ['requests' => [
            ['dateRanges' => $range, 'dimensions' => [['name' => 'sessionDefaultChannelGroup']], 'metrics' => [['name' => 'sessions']], 'orderBys' => $desc('sessions'), 'limit' => 10],
            ['dateRanges' => $range, 'dimensions' => [['name' => 'pageTitle'], ['name' => 'pagePath']], 'metrics' => [['name' => 'screenPageViews']],
                'dimensionFilter' => ['filter' => ['fieldName' => 'pagePath', 'stringFilter' => ['matchType' => 'CONTAINS', 'value' => '/article/view/']]],
                'orderBys' => $desc('screenPageViews'), 'limit' => 10],
        ]]);
        $r2 = $b2['reports'] ?? [];

        $t = $this->ga4Rows($r1[0] ?? [])[0] ?? [];
        $raw = [
            'start' => $start,
            'totals' => [
                'users' => (int) ($t['totalUsers'] ?? 0), 'newUsers' => (int) ($t['newUsers'] ?? 0), 'sessions' => (int) ($t['sessions'] ?? 0),
                'views' => (int) ($t['screenPageViews'] ?? 0), 'avgDur' => (float) ($t['averageSessionDuration'] ?? 0), 'engage' => (float) ($t['engagementRate'] ?? 0),
            ],
            'months' => [], 'countries' => [], 'cities' => [], 'devices' => [], 'channels' => [], 'pages' => [],
        ];
        foreach ($this->ga4Rows($r1[1] ?? []) as $r) {
            $raw['months'][] = ['ym' => $r['yearMonth'], 'users' => (int) $r['totalUsers'], 'sessions' => (int) $r['sessions'], 'views' => (int) $r['screenPageViews']];
        }
        foreach ($this->ga4Rows($r1[2] ?? []) as $r) {
            if (($r['country'] ?? '') !== '(not set)' && (int) $r['totalUsers'] > 0) {
                $raw['countries'][] = ['name' => $r['country'], 'code' => $r['countryId'] ?? '', 'users' => (int) $r['totalUsers']];
            }
        }
        foreach ($this->ga4Rows($r1[3] ?? []) as $r) {
            if (($r['city'] ?? '') !== '(not set)') {
                $raw['cities'][] = ['name' => $r['city'], 'code' => $r['countryId'] ?? '', 'users' => (int) $r['totalUsers']];
            }
        }
        foreach ($this->ga4Rows($r1[4] ?? []) as $r) {
            $raw['devices'][] = ['name' => $r['deviceCategory'], 'users' => (int) $r['totalUsers']];
        }
        foreach ($this->ga4Rows($r2[0] ?? []) as $r) {
            $raw['channels'][] = ['name' => $r['sessionDefaultChannelGroup'], 'sessions' => (int) $r['sessions']];
        }
        foreach ($this->ga4Rows($r2[1] ?? []) as $r) {
            $raw['pages'][] = ['title' => $r['pageTitle'], 'path' => $r['pagePath'], 'views' => (int) $r['screenPageViews']];
        }
        return $raw;
    }

    // ------------------------------------------------------------------
    // File cache with "stale-while-revalidate": visitors never wait for
    // third-party/heavy queries; refreshes run after the response is sent.
    // ------------------------------------------------------------------

    private function cacheRead(string $name): array
    {
        $f = $this->dataDir() . '/' . $name . '.json';
        return is_file($f) ? (json_decode((string) @file_get_contents($f), true) ?: []) : [];
    }

    private function cacheWrite(string $name, array $c): void
    {
        $dir = $this->dataDir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $f = $dir . '/' . $name . '.json';
        @file_put_contents($f, json_encode($c), LOCK_EX);
        @chmod($f, 0600);
    }

    private function refreshNow(string $name, callable $compute)
    {
        $dir = $this->dataDir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $lock = @fopen($dir . '/' . $name . '.lock', 'c');
        if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            $c = $this->cacheRead($name);
            return $c['data'] ?? null; // another request is refreshing
        }
        try {
            $data = $compute();
            $this->cacheWrite($name, ['ts' => time(), 'fail' => 0, 'data' => $data]);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (method_exists($e, 'getResponse') && $e->getResponse()) {
                $msg .= ' | ' . substr((string) $e->getResponse()->getBody(), 0, 300);
            }
            error_log('Rawdhah refresh [' . $name . '] failed: ' . preg_replace('/((?:pwd|password|api_key)=)[^&\s"\']+/i', '$1***', $msg));
            $c = $this->cacheRead($name);
            $c['fail'] = time();
            $this->cacheWrite($name, $c);
            $data = $c['data'] ?? null;
        }
        if ($lock) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
        return $data;
    }

    private array $bgTasks = [];
    private bool $bgRegistered = false;

    private function scheduleRefresh(string $name, callable $compute): void
    {
        if (isset($this->bgTasks[$name])) {
            return;
        }
        $this->bgTasks[$name] = $compute;
        if (!$this->bgRegistered) {
            $this->bgRegistered = true;
            register_shutdown_function([$this, 'runBackground']);
        }
    }

    public function runBackground(): void
    {
        if (!$this->bgTasks) {
            return;
        }
        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            @litespeed_finish_request();
        }
        @ignore_user_abort(true);
        @set_time_limit(90);
        foreach ($this->bgTasks as $name => $fn) {
            $this->refreshNow($name, $fn);
        }
        $this->bgTasks = [];
    }

    /** Cached value; stale/missing values are refreshed in the background (or now, if $allowSync and nothing is cached). */
    private function cached(string $name, int $ttl, callable $compute, bool $allowSync = false, int $cooldown = 600)
    {
        $c = $this->cacheRead($name);
        $has = array_key_exists('data', $c) && $c['data'] !== null;
        $fresh = $has && (time() - (int) ($c['ts'] ?? 0)) < $ttl;
        $coolingDown = (time() - (int) ($c['fail'] ?? 0)) < $cooldown;
        if ($fresh || $coolingDown) {
            return $has ? $c['data'] : null;
        }
        if (!$has && $allowSync) {
            return $this->refreshNow($name, $compute);
        }
        $this->scheduleRefresh($name, $compute);
        return $has ? $c['data'] : null;
    }

    private function cacheTs(string $name): int
    {
        return (int) ($this->cacheRead($name)['ts'] ?? 0);
    }

    /** GA4 data (cached). Never throws. */
    private function ga4Data(bool $allowSync = false, bool $withRealtime = false): array
    {
        $out = ['configured' => false, 'raw' => null, 'ts' => 0, 'realtime' => null];
        $prop = preg_replace('/\D/', '', $this->opt('dkGa4Property'));
        if ($prop === '') {
            return $out;
        }
        $out['configured'] = true;
        $keyFile = $this->opt('dkGa4KeyPath') !== '' ? $this->opt('dkGa4KeyPath') : $this->dataDir() . '/ga4-service-account.json';
        $start = $this->opt('dkGa4Start', '2023-01-01');
        $ttl = max(1, (int) $this->opt('dkGa4Hours', '6')) * 3600;
        $name = 'ga4-' . $prop;
        $out['raw'] = $this->cached($name, $ttl, fn () => $this->ga4Fetch($prop, $keyFile, $start), $allowSync);
        $out['ts'] = $this->cacheTs($name);
        if ($withRealtime) {
            $rt = $this->cached('ga4rt-' . $prop, 120, function () use ($prop, $keyFile) {
                $rep = $this->ga4Call($this->ga4Token($this->ga4Key($keyFile)), $prop, 'runRealtimeReport', ['metrics' => [['name' => 'activeUsers']]]);
                return ['v' => (int) ($this->ga4Rows($rep)[0]['activeUsers'] ?? 0)];
            }, false);
            if (is_array($rt) && time() - $this->cacheTs('ga4rt-' . $prop) < 600) {
                $out['realtime'] = (int) $rt['v'];
            }
        }
        return $out;
    }




    // ------------------------------------------------------------------
    // Crossref Cited-by (list of works citing an article)
    // ------------------------------------------------------------------

    private function crossrefCred(): ?array
    {
        $f = $this->dataDir() . '/crossref-credentials.json';
        if (!is_file($f)) {
            return null;
        }
        $j = json_decode((string) @file_get_contents($f), true);
        return (!empty($j['usr']) && !empty($j['pwd'])) ? ['usr' => (string) $j['usr'], 'pwd' => (string) $j['pwd']] : null;
    }

    private function xmlFirst($node, array $names): string
    {
        foreach ($names as $n) {
            $v = trim((string) ($node->$n ?? ''));
            if ($v !== '') {
                return $v;
            }
        }
        return '';
    }

    /** Parse Crossref query-output XML into [citedDoi(lowercase) => [citing item, ...]]. */
    public function crossrefParse(string $xml): array
    {
        $xml = trim($xml);
        if ($xml === '' || $xml[0] !== '<') {
            throw new \RuntimeException('Unexpected Crossref response: ' . substr(trim(strip_tags($xml)), 0, 120));
        }
        $xml = preg_replace('/\sxmlns(:\w+)?="[^"]*"/', '', $xml);
        $xml = preg_replace('/\sxsi:\w+="[^"]*"/', '', $xml);
        $prev = libxml_use_internal_errors(true);
        $sx = simplexml_load_string($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$sx) {
            throw new \RuntimeException('Crossref returned invalid XML');
        }
        if ($sx->getName() !== 'crossref_result') {
            throw new \RuntimeException('Unexpected Crossref response: ' . substr(trim(preg_replace('/\s+/', ' ', strip_tags($xml))), 0, 120));
        }
        $out = [];
        foreach (($sx->xpath('//forward_link') ?: []) as $fl) {
            $cited = strtolower(trim((string) $fl['doi']));
            foreach ($fl->children() as $cite) {
                $doi = trim((string) $cite->doi);
                if ($cited === '' || $doi === '') {
                    continue;
                }
                $names = [];
                foreach (($cite->contributors->contributor ?? []) as $c) {
                    if ((string) $c['contributor_role'] !== '' && (string) $c['contributor_role'] !== 'author') {
                        continue;
                    }
                    $sur = trim((string) $c->surname);
                    $given = trim((string) $c->given_name);
                    $ini = '';
                    foreach (preg_split('/[\s.]+/u', $given, -1, PREG_SPLIT_NO_EMPTY) as $part) {
                        $ini .= mb_substr($part, 0, 1) . '.';
                    }
                    if ($sur !== '') {
                        $names[] = $ini !== '' ? $sur . ', ' . $ini : $sur;
                    }
                }
                $authors = count($names) > 3 ? implode(', ', array_slice($names, 0, 3)) . ' et al.' : implode(', ', $names);
                $out[$cited][strtolower($doi)] = [
                    'doi' => $doi,
                    'title' => $this->xmlFirst($cite, ['article_title', 'volume_title', 'series_title', 'title']),
                    'authors' => $authors,
                    'journal' => $this->xmlFirst($cite, ['journal_title', 'conf_title']),
                    'year' => $this->xmlFirst($cite, ['year']),
                    'volume' => $this->xmlFirst($cite, ['volume']),
                    'issue' => $this->xmlFirst($cite, ['issue']),
                    'page' => $this->xmlFirst($cite, ['first_page']),
                ];
            }
        }
        foreach ($out as $k => $list) {
            $list = array_values($list);
            usort($list, fn ($a, $b) => strcmp($b['year'], $a['year']) ?: strcmp($a['title'], $b['title']));
            $out[$k] = $list;
        }
        return $out;
    }

    /** All citations for a DOI prefix, fetched in yearly slices to avoid timeouts. */
    private function crossrefFetchAll(string $prefix, array $cred, string $start): array
    {
        $startY = (int) substr(preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) ? $start : '2020-01-01', 0, 4);
        $today = date('Y-m-d');
        $merged = [];
        for ($y = $startY; $y <= (int) date('Y'); $y++) {
            $from = ($y === $startY && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) ? $start : $y . '-01-01';
            $to = min($y . '-12-31', $today);
            $resp = Application::get()->getHttpClient()->request('GET', 'https://doi.crossref.org/servlet/getForwardLinks', [
                'query' => ['usr' => $cred['usr'], 'pwd' => $cred['pwd'], 'doi' => $prefix, 'startDate' => $from, 'endDate' => $to],
                'timeout' => 60,
            ]);
            foreach ($this->crossrefParse((string) $resp->getBody()) as $cited => $list) {
                foreach ($list as $it) {
                    $merged[$cited][strtolower($it['doi'])] = $it;
                }
            }
        }
        foreach ($merged as $k => $list) {
            $list = array_values($list);
            usort($list, fn ($a, $b) => strcmp($b['year'], $a['year']) ?: strcmp($a['title'], $b['title']));
            $merged[$k] = $list;
        }
        return $merged;
    }

    /** {dk_cited_by publication=$publication} -> assigns $dkCited */
    public function smCitedBy($params, $template)
    {
        $res = ['items' => [], 'count' => 0];
        try {
            $pub = $params['publication'] ?? null;
            $dobj = $pub ? $pub->getData('doiObject') : null;
            $doi = $dobj ? strtolower(trim((string) $dobj->getData('doi'))) : '';
            $cred = $this->crossrefCred();
            if ($doi !== '' && $cred && preg_match('#^(10\.\d{4,9})/#', $doi, $m)) {
                $prefix = $m[1];
                $start = $this->opt('dkCrossrefStart', '2020-01-01');
                $map = $this->cached('crossref-' . preg_replace('/\W/', '_', $prefix), 86400, fn () => $this->crossrefFetchAll($prefix, $cred, $start), false, 3600);
                $res['items'] = (is_array($map) && isset($map[$doi])) ? $map[$doi] : [];
                $res['count'] = count($res['items']);
            }
        } catch (\Throwable $e) {
            error_log('Rawdhah cited-by failed: ' . preg_replace('/((?:pwd|password)=)[^&\s"\']+/i', '$1***', $e->getMessage()));
        }
        $template->assign('dkCited', $res);
        return '';
    }

    // ------------------------------------------------------------------
    // Announcements (homepage block, archive page, single page)
    // ------------------------------------------------------------------

    private function annTypeMap(int $cid): array
    {
        static $cache = [];
        if (isset($cache[$cid])) {
            return $cache[$cid];
        }
        $map = [];
        try {
            foreach (Repo::announcementType()->getCollector()->filterByContextIds([$cid])->getMany() as $t) {
                $name = '';
                try {
                    $name = (string) $t->getLocalizedName();
                } catch (\Throwable $e) {
                    try {
                        $name = (string) $t->getLocalizedData('name');
                    } catch (\Throwable $e2) {
                    }
                }
                if (trim($name) !== '') {
                    $map[(int) $t->getId()] = trim($name);
                }
            }
        } catch (\Throwable $e) {
            error_log('Rawdhah announcement types failed: ' . $e->getMessage());
        }
        if (!$map) {
            $map = $this->annTypeMapDb($cid);
        }
        return $cache[$cid] = $map;
    }

    private function longDate($value): string
    {
        $ts = $value ? strtotime((string) $value) : 0;
        if (!$ts) {
            return '';
        }
        $id = str_starts_with(Locale::getLocale(), 'id');
        $m = $id
            ? ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
            : ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        return date('j', $ts) . ' ' . $m[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    }

    private function annId($a): int
    {
        foreach (['getId', 'getKey'] as $m) {
            try {
                $v = $a->$m();
                if ($v) {
                    return (int) $v;
                }
            } catch (\Throwable $e) {
            }
        }
        foreach (['id', 'announcement_id', 'announcementId'] as $p) {
            try {
                $v = $a->$p ?? null;
                if ($v) {
                    return (int) $v;
                }
            } catch (\Throwable $e) {
            }
        }
        return 0;
    }

    private function annTypeId($a): int
    {
        try {
            return (int) $a->getTypeId();
        } catch (\Throwable $e) {
        }
        try {
            return (int) ($a->typeId ?? $a->type_id ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function annExpire($a)
    {
        try {
            return $a->getDateExpire();
        } catch (\Throwable $e) {
            return $a->dateExpire ?? ($a->date_expire ?? null);
        }
    }

    private function annFilterSort(array $list, ?int $limit): array
    {
        $now = time();
        $list = array_values(array_filter($list, function ($a) use ($now) {
            $exp = $this->annExpire($a);
            return !$exp || strtotime((string) $exp) >= $now - 86400;
        }));
        usort($list, fn ($x, $y) => strtotime($this->annDate($y)) <=> strtotime($this->annDate($x)));
        return $limit ? array_slice($list, 0, $limit) : $list;
    }

    /** Read announcements straight from the OJS tables (stable schema across 3.x). */
    private function annFetchDb(int $cid, ?int $onlyId = null): array
    {
        try {
            $DB = '\Illuminate\Support\Facades\DB';
            try {
                $assoc = (int) Application::get()->getContextAssocType();
            } catch (\Throwable $e) {
                $assoc = 256;
            }
            $build = function (bool $withAssoc) use ($DB, $cid, $assoc, $onlyId) {
                $q = $DB::table('announcements')->where('assoc_id', $cid);
                if ($withAssoc) {
                    $q->where('assoc_type', $assoc);
                }
                if ($onlyId) {
                    $q->where('announcement_id', $onlyId);
                }
                return $q->get();
            };
            try {
                $rows = $build(true);
            } catch (\Throwable $e) {
                $rows = $build(false);
            }
            $ids = [];
            foreach ($rows as $r) {
                $ids[] = (int) $r->announcement_id;
            }
            if (!$ids) {
                return [];
            }
            $by = [];
            foreach ($DB::table('announcement_settings')->whereIn('announcement_id', $ids)->whereIn('setting_name', ['title', 'descriptionShort', 'description'])->get() as $r) {
                $by[(int) $r->announcement_id][$r->setting_name][(string) ($r->locale ?? '')] = (string) $r->setting_value;
            }
            $out = [];
            foreach ($rows as $r) {
                $id = (int) $r->announcement_id;
                $out[] = new AnnRow([
                    'id' => $id, 'type' => (int) ($r->type_id ?? 0), 'posted' => (string) ($r->date_posted ?? ''), 'expire' => $r->date_expire ?? null,
                    'title' => $this->pickLocale($by[$id]['title'] ?? []),
                    'descriptionShort' => $this->pickLocale($by[$id]['descriptionShort'] ?? []),
                    'description' => $this->pickLocale($by[$id]['description'] ?? []),
                ]);
            }
            return $out;
        } catch (\Throwable $e) {
            error_log('Rawdhah announcements (DB) failed: ' . $e->getMessage());
            return [];
        }
    }

    private function annTypeMapDb(int $cid): array
    {
        try {
            $DB = '\Illuminate\Support\Facades\DB';
            $ids = [];
            foreach ($DB::table('announcement_types')->where('assoc_id', $cid)->get() as $r) {
                $ids[] = (int) $r->type_id;
            }
            if (!$ids) {
                return [];
            }
            $by = [];
            foreach ($DB::table('announcement_type_settings')->whereIn('type_id', $ids)->where('setting_name', 'name')->get() as $r) {
                $by[(int) $r->type_id][(string) ($r->locale ?? '')] = (string) $r->setting_value;
            }
            $map = [];
            foreach ($ids as $id) {
                $n = trim($this->pickLocale($by[$id] ?? []));
                if ($n !== '') {
                    $map[$id] = $n;
                }
            }
            return $map;
        } catch (\Throwable $e) {
            error_log('Rawdhah announcement types (DB) failed: ' . $e->getMessage());
            return [];
        }
    }

    private function annLoad(int $cid, ?int $limit): array
    {
        $rows = $this->annFetchDb($cid);
        if (!$rows) {
            return $this->annFetch($cid, $limit);
        }
        return $this->annFilterSort($rows, $limit);
    }

    private function annDate($a): string
    {
        try {
            return (string) $a->getDatePosted();
        } catch (\Throwable $e) {
            return (string) ($a->datePosted ?? '');
        }
    }

    /** Active (non-expired) announcements of a journal, newest first. */
    private function annFetch(int $cid, ?int $limit): array
    {
        $out = [];
        try {
            $c = Repo::announcement()->getCollector()->filterByContextIds([$cid]);
            try {
                $c = $c->filterByActive();
            } catch (\Throwable $e) {
            }
            foreach ($c->getMany() as $a) {
                $out[] = $a;
            }
        } catch (\Throwable $e) {
            error_log('Rawdhah announcements fetch failed: ' . $e->getMessage());
            return [];
        }
        return $this->annFilterSort($out, $limit);
    }

    private function annImage($a, int $cid): array
    {
        try {
            $img = $a->getLocalizedData('image');
            if (is_string($img) && $img !== '') {
                $img = json_decode($img, true);
            }
            if (is_array($img) && !empty($img['uploadName'])) {
                $pub = trim((string) (\PKP\config\Config::getVar('files', 'public_files_dir') ?: 'public'), '/');
                $base = rtrim(Application::get()->getRequest()->getBaseUrl(), '/');
                return ['url' => $base . '/' . $pub . '/journals/' . $cid . '/' . rawurlencode($img['uploadName']), 'alt' => (string) ($img['altText'] ?? '')];
            }
        } catch (\Throwable $e) {
        }
        return [];
    }

    private function annItem($a, array $types, $request, bool $full = false, int $cid = 0): array
    {
        $tid = $this->annTypeId($a);
        $aid = $this->annId($a);
        $short = (string) $this->annField($a, 'descriptionShort');
        $body = (string) $this->annField($a, 'description');
        $title = (string) $this->annField($a, 'title');
        $desc = $this->excerpt($short !== '' ? $short : $body, 220);
        $type = $types[$tid] ?? '';
        $item = [
            'id' => $aid, 'title' => $title, 'type' => $type, 'typeId' => $tid,
            'date' => $this->smDate($this->annDate($a)), 'dateLong' => $this->longDate($this->annDate($a)), 'desc' => $desc,
            'url' => $request->url(null, 'announcement', 'view', [$aid]),
            'search' => mb_strtolower($title . ' ' . $desc . ' ' . $type),
        ];
        if ($full) {
            $item['short'] = $short;
            $item['full'] = $body;
            $item['image'] = $this->annImage($a, $cid);
        }
        return $item;
    }

    private function announcementData($tm, $request, $context, string $tpl, array &$dk): void
    {
        $dk['announcements'] = [];
        $dk['annList'] = ['items' => [], 'types' => [], 'all' => true, 'count' => 0, 'intro' => ''];
        $dk['annOne'] = null;
        if (!$context) {
            return;
        }
        try {
            $cid = (int) $context->getId();
            $isHome = str_ends_with($tpl, 'frontend/pages/indexJournal.tpl');
            $isList = str_ends_with($tpl, 'frontend/pages/announcements.tpl');
            $isOne = str_ends_with($tpl, 'frontend/pages/announcement.tpl');
            if (!$isHome && !$isList && !$isOne) {
                return;
            }
            $en = $context->getData('enableAnnouncements');
            $enabled = !($en !== null && !$en);
            $types = $this->annTypeMap($cid);

            if ($isHome && $enabled) {
                $max = (int) $tm->getTemplateVars('numAnnouncementsHomepage');
                if ($max <= 0) {
                    $max = (int) $this->opt('dkHomeAnnouncements', '3');
                }
                if ($max > 0) {
                    foreach ($this->annLoad($cid, $max) as $a) {
                        try {
                            $it = $this->annItem($a, $types, $request);
                            if ($it['title'] !== '') {
                                $dk['announcements'][] = $it;
                            }
                        } catch (\Throwable $e) {
                            error_log('Rawdhah announcement item failed: ' . $e->getMessage());
                        }
                    }
                    if (!$dk['announcements']) {
                        error_log('Rawdhah: homepage announcements empty (cid ' . $cid . ', enabled=' . var_export($en, true) . ')');
                    }
                }
            } elseif ($isList) {
                $all = true;
                $list = $this->annLoad($cid, null);
                if (!$list) {
                    $given = $tm->getTemplateVars('announcements');
                    if ($given) {
                        foreach ($given as $a) {
                            $list[] = $a;
                        }
                        $all = false;
                    }
                }
                $items = [];
                foreach ($list as $a) {
                    try {
                        $it = $this->annItem($a, $types, $request);
                        if ($it['title'] !== '') {
                            $items[] = $it;
                        }
                    } catch (\Throwable $e) {
                        error_log('Rawdhah announcement item failed: ' . $e->getMessage());
                    }
                }
                $typeList = [];
                foreach ($types as $id => $name) {
                    $typeList[] = ['id' => $id, 'name' => $name];
                }
                $dk['annList'] = [
                    'items' => $items, 'types' => $typeList, 'all' => $all, 'count' => count($items),
                    'intro' => (string) $context->getLocalizedData('announcementsIntroduction'),
                ];
            } elseif ($isOne) {
                $obj = $tm->getTemplateVars('announcement');
                $id = $obj ? $this->annId($obj) : 0;
                if (!$id) {
                    $args = (array) $request->getRequestedArgs();
                    $id = (int) ($args[0] ?? 0);
                }
                $row = $id ? ($this->annFetchDb($cid, $id)[0] ?? null) : null;
                $src = $row ?: $obj;
                if ($src) {
                    $dk['annOne'] = $this->annItem($src, $types, $request, true, $cid);
                }
            }
        } catch (\Throwable $e) {
            error_log('Rawdhah announcements failed: ' . $e->getMessage() . ' @' . $e->getLine());
        }
    }

    // ------------------------------------------------------------------
    // Sidebar blocks: icons, default theme blocks (statistics / metrics)
    // ------------------------------------------------------------------

    private const ICONS = [
        'chart' => '<path d="M3 3v18h18"/><path d="m7 15 4-5 3 3 5-7"/>',
        'bar-chart' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'pie-chart' => '<path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/>',
        'trending-up' => '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>',
        'activity' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'globe' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20z"/>',
        'pin' => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        'book' => '<path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
        'clipboard' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>',
        'folder' => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
        'award' => '<circle cx="12" cy="8" r="6"/><path d="M15.5 13.5 17 22l-5-3-5 3 1.5-8.5"/>',
        'star' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'heart' => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'external' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><path d="M15 3h6v6M10 14 21 3"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'lock' => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'check' => '<circle cx="12" cy="12" r="10"/><path d="m8 12 3 3 5-6"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        'help' => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'alert' => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
        'tag' => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
        'bookmark' => '<path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>',
        'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'layers' => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
        'flag' => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>',
        'rss' => '<path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1"/>',
        'quote' => '<path d="M3 21c3 0 7-1 7-8V5H3v8h4"/><path d="M14 21c3 0 7-1 7-8V5h-7v8h4"/>',
        'edit' => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'image' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
        'video' => '<polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/>',
        'code' => '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>',
        'target' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
        'zap' => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
        'send' => '<path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4z"/>',
        'eye' => '<path d="M2 12s4-8 10-8 10 8 10 8-4 8-10 8S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    ];

    public function iconSvg(string $name, int $size = 16): string
    {
        $name = strtolower(trim($name));
        if (!isset(self::ICONS[$name])) {
            return '';
        }
        return '<svg class="dk-i" viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . self::ICONS[$name] . '</svg>';
    }

    private function e($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function regionName(string $code, string $fallback, bool $id): string
    {
        if ($code !== '' && class_exists('\Locale')) {
            $n = \Locale::getDisplayRegion('-' . strtoupper($code), $id ? 'id' : 'en');
            if ($n && strtoupper($n) !== strtoupper($code)) {
                return $n;
            }
        }
        return $fallback;
    }

    private function decimal(float $n, bool $id, int $d = 1): string
    {
        return number_format($n, $d, $id ? ',' : '.', '');
    }

    private function wrapBlock(string $class, string $icon, string $title, string $source, string $body): string
    {
        return '<div class="pkp_block block_dk ' . $class . '"><h2 class="title"><span class="dk-bi">' . $this->iconSvg($icon, 16) . '</span>'
            . '<span class="dk-bt">' . $this->e($title) . '</span>' . ($source !== '' ? '<span class="dk-bsrc">' . $this->e($source) . '</span>' : '')
            . '</h2><div class="content">' . $body . '</div></div>';
    }

    // ----- data sources (all cached, never block the visitor) -----

    private function ojsTotals(int $cid): array
    {
        try {
            $q = fn ($assoc) => (int) \Illuminate\Support\Facades\DB::table('metrics_submission')->where('context_id', $cid)->where('assoc_type', $assoc)->sum('metric');
            return ['views' => $q(Application::ASSOC_TYPE_SUBMISSION), 'downloads' => $q(Application::ASSOC_TYPE_SUBMISSION_FILE)];
        } catch (\Throwable $e) {
            error_log('Rawdhah totals via DB failed, trying stats service: ' . $e->getMessage());
        }
        $helper = 'PKP\statistics\PKPStatisticsHelper';
        $svc = app()->get('publicationStats');
        $interval = defined("$helper::STATISTICS_DIMENSION_MONTH") ? constant("$helper::STATISTICS_DIMENSION_MONTH") : 'month';
        $earliest = defined("$helper::STATISTICS_EARLIEST_DATE") ? constant("$helper::STATISTICS_EARLIEST_DATE") : '2001-01-01';
        $args = ['contextIds' => [$cid], 'dateStart' => $earliest, 'dateEnd' => date('Y-m-d')];
        $sum = function ($assoc) use ($svc, $interval, $args) {
            $t = 0;
            foreach ((array) $svc->getTimeline($interval, $args + ['assocTypes' => [$assoc]]) as $r) {
                $t += (int) ($r['value'] ?? 0);
            }
            return $t;
        };
        return ['views' => $sum(Application::ASSOC_TYPE_SUBMISSION), 'downloads' => $sum(Application::ASSOC_TYPE_SUBMISSION_FILE)];
    }

    private function journalMetrics(int $cid): array
    {
        $out = ['accept' => null, 'review' => null, 'publish' => null];
        $subm = 'APP\submission\Submission';
        try {
            $count = fn (array $st) => (int) Repo::submission()->getCollector()->filterByContextIds([$cid])->filterByStatus($st)->getCount();
            $pub = $count([Submission::STATUS_PUBLISHED]);
            $sch = defined("$subm::STATUS_SCHEDULED") ? $count([constant("$subm::STATUS_SCHEDULED")]) : 0;
            $dec = defined("$subm::STATUS_DECLINED") ? $count([constant("$subm::STATUS_DECLINED")]) : 0;
            if ($pub + $sch + $dec > 0) {
                $out['accept'] = round(($pub + $sch) / ($pub + $sch + $dec) * 100, 1);
            }
        } catch (\Throwable $e) {
            error_log('Rawdhah acceptance rate failed: ' . $e->getMessage());
        }
        try {
            $c = Repo::submission()->getCollector()->filterByContextIds([$cid])->filterByStatus([Submission::STATUS_PUBLISHED]);
            try {
                $c = $c->limit(400);
            } catch (\Throwable $e) {
            }
            $submitted = [];
            $pubDays = [];
            foreach ($c->getMany() as $sub) {
                $ds = strtotime((string) $sub->getData('dateSubmitted'));
                if (!$ds) {
                    continue;
                }
                $submitted[$sub->getId()] = $ds;
                $cp = $sub->getCurrentPublication();
                $dp = $cp ? strtotime((string) $cp->getData('datePublished')) : 0;
                if ($dp && $dp >= $ds) {
                    $pubDays[] = ($dp - $ds) / 86400;
                }
            }
            if ($pubDays) {
                $out['publish'] = (int) round(array_sum($pubDays) / count($pubDays));
            }
            if ($submitted) {
                $cls = 'PKP\decision\Decision';
                $types = [];
                foreach (['ACCEPT' => 3, 'DECLINE' => 4, 'PENDING_REVISIONS' => 2, 'RESUBMIT' => 4] as $n => $d) {
                    $types[] = defined("$cls::$n") ? constant("$cls::$n") : $d;
                }
                $first = [];
                foreach (Repo::decision()->getCollector()->filterBySubmissionIds(array_keys($submitted))->getMany() as $d) {
                    $sid = (int) $d->getData('submissionId');
                    $ts = strtotime((string) $d->getData('dateDecided'));
                    if (!$ts || !isset($submitted[$sid]) || $ts < $submitted[$sid] || !in_array((int) $d->getData('decision'), $types, true)) {
                        continue;
                    }
                    if (!isset($first[$sid]) || $ts < $first[$sid]) {
                        $first[$sid] = $ts;
                    }
                }
                $rev = [];
                foreach ($first as $sid => $ts) {
                    $rev[] = ($ts - $submitted[$sid]) / 86400;
                }
                if ($rev) {
                    $out['review'] = (int) round(array_sum($rev) / count($rev));
                }
            }
        } catch (\Throwable $e) {
            error_log('Rawdhah review/publication time failed: ' . $e->getMessage());
        }
        return $out;
    }

    private function openAlex(array $issns, string $apiKey): ?array
    {
        foreach ($issns as $issn) {
            try {
                $resp = Application::get()->getHttpClient()->request('GET', 'https://api.openalex.org/sources/issn:' . rawurlencode($issn), [
                    'query' => ['api_key' => $apiKey, 'select' => 'id,display_name,cited_by_count,works_count,summary_stats'],
                    'timeout' => 12,
                ]);
                $j = json_decode((string) $resp->getBody(), true);
                if (isset($j['cited_by_count'])) {
                    return ['citations' => (int) $j['cited_by_count'], 'h' => (int) ($j['summary_stats']['h_index'] ?? 0)];
                }
            } catch (\Throwable $e) {
                error_log('Rawdhah OpenAlex [' . $issn . '] failed: ' . $e->getMessage());
            }
        }
        throw new \RuntimeException('Journal not found in OpenAlex');
    }

    private function statLink(): string
    {
        $u = $this->opt('dkStatLink');
        if ($u === '') {
            return '';
        }
        $request = Application::get()->getRequest();
        if (preg_match('#^https?://#i', $u)) {
            return $u;
        }
        if ($u[0] === '/') {
            return rtrim($request->getBaseUrl(), '/') . $u;
        }
        return $request->url(null, 'navigationMenu', 'view', [$u]);
    }

    // ----- default theme blocks -----

    /** @return array{0:string,1:string,2:string}|null [title, source, bodyHtml] */
    private function statsParts(): ?array
    {
        $request = Application::get()->getRequest();
        $context = $request->getContext();
        if (!$context) {
            return null;
        }
        $id = str_starts_with(Locale::getLocale(), 'id');
        $t = $this->strings($id);
        $cid = (int) $context->getId();
        $ttl = max(1, (int) $this->opt('dkGa4Hours', '6')) * 3600;
        $tot = $this->cached('ojs-totals-' . $cid, $ttl, fn () => $this->ojsTotals($cid), false);
        $ga = $this->ga4Data(false, false);
        $countries = [];
        if (!empty($ga['raw']['countries'])) {
            foreach (array_slice($ga['raw']['countries'], 0, 5) as $c) {
                $countries[] = $c;
            }
        }
        if (!$tot && !$countries) {
            return null;
        }
        $h = '';
        if ($tot) {
            $h .= '<div class="dk-bboxes"><div class="dk-bbox"><span>' . $this->e($t['sbViews']) . '</span><strong class="dk-b-ink">' . $this->fmtNum($tot['views'], $id) . '</strong></div>'
                . '<div class="dk-bbox"><span>' . $this->e($t['sbDownloads']) . '</span><strong class="dk-b-amber">' . $this->fmtNum($tot['downloads'], $id) . '</strong></div></div>';
        }
        if ($countries) {
            $h .= '<ol class="dk-bcountries">';
            foreach ($countries as $c) {
                $h .= '<li><span class="dk-bcode">' . $this->e(strtoupper($c['code'])) . '</span><span class="dk-bname">' . $this->e($this->regionName($c['code'], $c['name'], $id))
                    . '</span><span class="dk-bval">' . $this->fmtNum($c['users'], $id) . '</span></li>';
            }
            $h .= '</ol>';
        }
        $link = $this->statLink();
        if ($link !== '') {
            $h .= '<a class="dk-blink" href="' . $this->e($link) . '">' . $this->e($t['sbFull']) . ' ' . $this->iconSvg('send', 14) . '</a>';
        }
        return [$t['stHead'], $this->opt('dkStatSource', 'OJS + Google Analytics'), $h];
    }

    private function metricsParts(): ?array
    {
        $request = Application::get()->getRequest();
        $context = $request->getContext();
        if (!$context) {
            return null;
        }
        $id = str_starts_with(Locale::getLocale(), 'id');
        $t = $this->strings($id);
        $cid = (int) $context->getId();
        $auto = $this->cached('jmetrics-' . $cid, 86400, fn () => $this->journalMetrics($cid), false) ?: [];
        $daysWord = $id ? 'Hari' : 'Days';
        $rows = [];

        $m = $this->opt('dkMetAccept');
        if ($m === '' && isset($auto['accept'])) {
            $m = $this->decimal((float) $auto['accept'], $id) . '%';
        }
        if ($m !== '') {
            $rows[] = [$t['mbAccept'], $m, 'ink'];
        }
        $m = $this->opt('dkMetReview');
        if ($m === '' && isset($auto['review'])) {
            $m = $auto['review'] . ' ' . $daysWord;
        }
        if ($m !== '') {
            $rows[] = [$t['mbReview'], $m, 'ink'];
        }
        $m = $this->opt('dkMetPublish');
        if ($m === '' && isset($auto['publish'])) {
            $m = $auto['publish'] . ' ' . $daysWord;
        }
        if ($m !== '') {
            $rows[] = [$t['mbPublish'], $m, 'ink'];
        }

        $cit = $this->opt('dkMetCitations');
        $hix = $this->opt('dkMetHindex');
        $oa = null;
        $key = $this->opt('dkOpenAlexKey');
        if ($key !== '' && ($cit === '' || $hix === '')) {
            $issns = array_values(array_filter([trim((string) $context->getData('onlineIssn')), trim((string) $context->getData('printIssn'))]));
            if ($issns) {
                $oa = $this->cached('openalex-' . $cid, 86400, fn () => $this->openAlex($issns, $key), false);
            }
        }
        $citLabel = $t['mbCitations'];
        if ($cit === '' && $oa) {
            $cit = $this->fmtNum($oa['citations'], $id);
            $citLabel = $t['mbCitationsOA'];
        }
        if ($cit !== '') {
            $rows[] = [$citLabel, $cit, 'green'];
        }
        $hLabel = $this->opt('dkMetSource', 'Google Scholar') . ' H-Index';
        if ($hix === '' && $oa) {
            $hix = (string) $oa['h'];
            $hLabel = $t['mbHindexOA'];
        }
        if ($hix !== '') {
            $rows[] = [$hLabel, $hix, 'amber'];
        }
        if (!$rows) {
            return null;
        }
        $h = '<ul class="dk-bmetrics">';
        foreach ($rows as $r) {
            $h .= '<li><span class="dk-bm-l">' . $this->e($r[0]) . '</span><span class="dk-bm-v dk-b-' . $r[2] . '">' . $this->e($r[1]) . '</span></li>';
        }
        return [$t['mbHead'], '', $h . '</ul>'];
    }


    /** Custom blocks whose content starts with "[icon:name] Title" become a themed block (icon + title bar + body). */
    private function rebuildIconBlocks(string $html): string
    {
        if (!preg_match('/\[(?:icon|ikon):[a-z0-9-]+\]/i', $html) || !class_exists('DOMDocument')) {
            return $html;
        }
        $prev = libxml_use_internal_errors(true);
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="dk-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $xp = new \DOMXPath($doc);
        $has = fn (string $cls) => 'contains(concat(" ",normalize-space(@class)," ")," ' . $cls . ' ")';
        $changed = false;
        foreach (iterator_to_array($xp->query('//div[@id="dk-root"]/div[' . $has('pkp_block') . ']')) as $blk) {
            $content = $xp->query('./div[' . $has('content') . ']', $blk)->item(0);
            if (!$content) {
                continue;
            }
            $first = null;
            foreach ($content->childNodes as $n) {
                if ($n->nodeType === XML_ELEMENT_NODE) {
                    $first = $n;
                    break;
                }
                if ($n->nodeType === XML_TEXT_NODE && trim($n->textContent) !== '') {
                    break;
                }
            }
            if (!$first || !preg_match('/^\[(?:icon|ikon):([a-z0-9-]+)\]\s*(.*)$/isu', trim($first->textContent), $m) || $this->iconSvg($m[1]) === '') {
                continue;
            }
            foreach (iterator_to_array($xp->query('./h2', $blk)) as $old) {
                $blk->removeChild($old);
            }
            $content->removeChild($first);
            $h2 = $doc->createElement('h2');
            $h2->setAttribute('class', 'title');
            $ic = $doc->createElement('span', '@@DKICON:' . strtolower($m[1]) . '@@');
            $ic->setAttribute('class', 'dk-bi');
            $h2->appendChild($ic);
            if (trim($m[2]) !== '') {
                $tt = $doc->createElement('span');
                $tt->setAttribute('class', 'dk-bt');
                $tt->appendChild($doc->createTextNode(trim($m[2])));
                $h2->appendChild($tt);
            }
            $blk->insertBefore($h2, $content);
            $changed = true;
        }
        if (!$changed) {
            return $html;
        }
        $out = '';
        $root = $xp->query('//div[@id="dk-root"]')->item(0);
        foreach ($root->childNodes as $c) {
            $out .= $doc->saveHTML($c);
        }
        return preg_replace_callback('/@@DKICON:([a-z0-9-]+)@@/', fn ($mm) => $this->iconSvg($mm[1]), $out);
    }

    /**
     * Smarty modifier for the sidebar HTML:
     *  - [dk-statistik-ringkas] / [dk-metrik-jurnal] inside a Custom Block -> default theme block
     *  - Custom Block whose first content line is "[icon:nama] Judul" -> themed block with icon title bar
     *  - [icon:nama] at the start of a block's own <h2> title -> inline SVG icon
     */
    public function smBlocks($html)
    {
        if (!is_string($html) || $html === '' || strpos($html, '[') === false) {
            return $html;
        }
        $defaults = [
            'dk-statistik-ringkas' => ['statsParts', 'chart', 'block_dk_stats'],
            'dk-metrik-jurnal' => ['metricsParts', 'bar-chart', 'block_dk_metrics'],
        ];
        foreach ($defaults as $tok => [$fn, $icon, $class]) {
            if (strpos($html, '[' . $tok . ']') === false) {
                continue;
            }
            try {
                $parts = $this->$fn();
            } catch (\Throwable $e) {
                error_log('Rawdhah block ' . $tok . ' failed: ' . $e->getMessage());
                $parts = null;
            }
            $re = '#<div\s+class="pkp_block[^"]*"[^>]*>\s*(?:<h2[^>]*>(?:(?!</h2>|<div).)*</h2>\s*)?<div\s+class="content">\s*(?:<p>\s*)?\[' . preg_quote($tok, '#') . '\]\s*(?:</p>\s*)?</div>\s*</div>#is';
            $whole = $parts ? $this->wrapBlock($class, $icon, $parts[0], $parts[1], $parts[2]) : '';
            $html = preg_replace_callback($re, fn ($m) => $whole, $html);
            if (strpos($html, '[' . $tok . ']') !== false) { // token mixed with other content: insert the body only
                $body = $parts ? $parts[2] : '';
                $html = str_replace('[' . $tok . ']', $body, $html);
            }
        }
        $html = $this->rebuildIconBlocks($html);
        return preg_replace_callback(
            '#(<h2[^>]*>)\s*\[(?:icon|ikon):([a-z0-9-]+)\]\s*#i',
            fn ($m) => $m[1] . ($this->iconSvg($m[2]) !== '' ? '<span class="dk-bi">' . $this->iconSvg($m[2]) . '</span>' : ''),
            $html
        );
    }

    private function durationStr(float $sec, array $t): string
    {
        $sec = (int) round($sec);
        return $sec >= 60 ? intdiv($sec, 60) . ' ' . $t['stMin'] . ' ' . ($sec % 60) . ' ' . $t['stSec'] : $sec . ' ' . $t['stSec'];
    }

    private function pctStr(float $p, bool $id): string
    {
        return number_format($p, 1, $id ? ',' : '.', '') . '%';
    }

    public function ga4Present(array $d, bool $id): array
    {
        $t = $this->strings($id);
        $out = ['configured' => $d['configured'], 'ok' => false, 'realtime' => $d['realtime']];
        $raw = $d['raw'] ?? null;
        if (!$d['configured'] || !$raw) {
            return $out;
        }
        $tot = $raw['totals'];
        $out['ok'] = true;
        $out['updated'] = $d['ts'] ? $this->smDate(date('Y-m-d', $d['ts'])) . ' ' . date('H:i', $d['ts']) : '';
        $out['totals'] = [
            'users' => $this->fmtNum($tot['users'], $id), 'newUsers' => $this->fmtNum($tot['newUsers'], $id),
            'sessions' => $this->fmtNum($tot['sessions'], $id), 'views' => $this->fmtNum($tot['views'], $id),
            'avgDur' => $this->durationStr($tot['avgDur'], $t), 'engage' => $this->pctStr($tot['engage'] * 100, $id),
        ];

        // months: drop leading empty months, keep the last 12
        $months = $raw['months'];
        while ($months && $months[0]['sessions'] === 0 && $months[0]['users'] === 0) {
            array_shift($months);
        }
        $names = $id ? ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'] : ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $label = fn (string $ym) => $names[(int) substr($ym, 4, 2) - 1] . ' ' . substr($ym, 0, 4);
        $out['since'] = $months ? $label($months[0]['ym']) : '';
        $months = array_slice($months, -12);
        $max = 0;
        foreach ($months as $m) {
            $max = max($max, $m['users'], $m['sessions']);
        }
        $out['months'] = [];
        foreach ($months as $m) {
            $out['months'][] = [
                'label' => $label($m['ym']), 'users' => $this->fmtNum($m['users'], $id), 'sessions' => $this->fmtNum($m['sessions'], $id),
                'uh' => $max && $m['users'] ? max(3, (int) round($m['users'] / $max * 100)) : 0,
                'sh' => $max && $m['sessions'] ? max(3, (int) round($m['sessions'] / $max * 100)) : 0,
            ];
        }
        $out['range'] = $months ? $label($months[0]['ym']) . ' – ' . $label(end($months)['ym']) : '';

        $regionName = function (string $code, string $fallback) use ($id) {
            if ($code !== '' && class_exists('\Locale')) {
                $n = \Locale::getDisplayRegion('-' . strtoupper($code), $id ? 'id' : 'en');
                if ($n && strtoupper($n) !== strtoupper($code)) {
                    return $n;
                }
            }
            return $fallback;
        };
        $sumC = array_sum(array_column($raw['countries'], 'users')) ?: 1;
        $out['countryCount'] = count($raw['countries']);
        $topMax = $raw['countries'][0]['users'] ?? 1;
        $out['countries'] = [];
        foreach (array_slice($raw['countries'], 0, 10) as $c) {
            $out['countries'][] = ['name' => $regionName($c['code'], $c['name']), 'code' => strtoupper($c['code']), 'users' => $this->fmtNum($c['users'], $id),
                'pct' => $this->pctStr($c['users'] / $sumC * 100, $id), 'w' => max(2, (int) round($c['users'] / $topMax * 100))];
        }
        $cMax = $raw['cities'][0]['users'] ?? 1;
        $out['cities'] = [];
        foreach (array_slice($raw['cities'], 0, 8) as $c) {
            $out['cities'][] = ['name' => $c['name'], 'code' => strtoupper($c['code']), 'users' => $this->fmtNum($c['users'], $id), 'w' => max(2, (int) round($c['users'] / $cMax * 100))];
        }
        $dev = ['desktop' => 'Desktop', 'mobile' => $id ? 'Ponsel' : 'Mobile', 'tablet' => 'Tablet', 'smart tv' => 'Smart TV'];
        $sumD = array_sum(array_column($raw['devices'], 'users')) ?: 1;
        $out['devices'] = [];
        foreach ($raw['devices'] as $x) {
            $out['devices'][] = ['name' => $dev[strtolower($x['name'])] ?? $x['name'], 'users' => $this->fmtNum($x['users'], $id),
                'pct' => $this->pctStr($x['users'] / $sumD * 100, $id), 'w' => max(2, (int) round($x['users'] / $sumD * 100))];
        }
        $ch = $id
            ? ['Organic Search' => 'Pencarian organik', 'Direct' => 'Langsung', 'Referral' => 'Rujukan situs lain', 'Organic Social' => 'Media sosial', 'Paid Search' => 'Pencarian berbayar', 'Email' => 'Email', 'Unassigned' => 'Tidak terklasifikasi', 'Cross-network' => 'Lintas jaringan']
            : [];
        $sumS = array_sum(array_column($raw['channels'], 'sessions')) ?: 1;
        $out['channels'] = [];
        foreach ($raw['channels'] as $x) {
            $out['channels'][] = ['name' => $ch[$x['name']] ?? $x['name'], 'users' => $this->fmtNum($x['sessions'], $id),
                'pct' => $this->pctStr($x['sessions'] / $sumS * 100, $id), 'w' => max(2, (int) round($x['sessions'] / $sumS * 100))];
        }
        $out['pages'] = [];
        foreach ($raw['pages'] as $x) {
            $out['pages'][] = ['title' => trim(preg_replace('/\s*\|\s*[^|]*$/u', '', $x['title'])) ?: $x['title'], 'path' => $x['path'], 'views' => $this->fmtNum($x['views'], $id)];
        }
        return $out;
    }
}

/** Plain announcement row with the same getters the theme uses. */
final class AnnRow
{
    public function __construct(private array $d)
    {
    }

    public function getId()
    {
        return $this->d['id'];
    }

    public function getTypeId()
    {
        return $this->d['type'];
    }

    public function getDatePosted()
    {
        return $this->d['posted'];
    }

    public function getDateExpire()
    {
        return $this->d['expire'];
    }

    public function getLocalizedData($field)
    {
        return $this->d[$field] ?? '';
    }
}

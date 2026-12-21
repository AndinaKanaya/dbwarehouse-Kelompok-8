**Laporan Progres Pekan 14**

Kelompok	: 8  
Proses bisnis	: Produksi  
Status		: Hijau / Kuning / Merah

1. Target dan capaian

| Target Pekan Ini | Status | Bukti |
| ----- | :---: | ----- |
| Backend di dashboard/api/: query berparameter, user baca-saja, config.php masuk .gitignore, termasuk endpoint Analysis dan penjelajah | Hijau | [dashboard/api/api.php.](https://github.com/AndinaKanaya/dbwarehouse-Kelompok-8/tree/main/dashboard/api) Semua query memakai prepare dan execute, dengan endpoint untuk Dashboard, Analysis, dan penjelajah. config.php sudah di .gitignore. Sisa: ganti user ke dashboard\_ro dan samakan config.example.php \[cek\] |
| Laman Dashboard sesuai wireframe pekan 10, minimal 5 pertanyaan bisnis berlabel, ada filter global | Hijau | [dashboard/index.html.](https://github.com/AndinaKanaya/dbwarehouse-Kelompok-8/blob/main/dashboard/index.html) Tiga tab (Ringkasan Produksi, Analisis Scrap, Tahapan Produksi) menjawab P1 sampai P8 dengan label nomor, filter global tahun, kategori, dan lokasi, serta cross-filter dari chart alasan scrap (P3) ke tabel produk (P6) |
| Laman Analysis: bagian mengikuti dimensi schema.xml, minimal 3 temuan dan 3 rekomendasi, angka narasi memakai data-v, ada Catatan data dan penjelajah | Hijau | [dashboard/analysis.html](https://github.com/AndinaKanaya/dbwarehouse-Kelompok-8/blob/main/dashboard/analysis.html). Bagian waktu, produk, alasan scrap, dan lokasi, plus temuan, rekomendasi, Catatan data, dan penjelajah.  |
| Laman OLAP view di Tomcat 9 dengan schema pekan 13, satu query per bagian Analysis, tautan dua arah | Hijau | [Folder olap-view/](https://github.com/AndinaKanaya/dbwarehouse-Kelompok-8/tree/main/olap-view) berisi 10 query (queries.json), generator buat\_query.py, dan hasil yang diharapkan. Sisa: runtime Mondrian/JPivot di Tomcat tiap laptop belum semuanya berjalan |
| Navigasi tiga laman, satu klik dari laman mana pun | Hijau |  |
| Bukti angka cocok: Dashboard \= Analysis \= OLAP view \= SQL, per tahun | Hijau | SQL pembanding per kotak Dashboard sudah disusun dan dibandingkan per tahun. Screenshot MDX Q1a sampai Q8 sudah ada di docs/. Sisa: kolase perbandingan SQL dan MDX, serta tabel hasil per bagian |
| README langkah dari nol dan tag v1.0 | Hijau | [README.md](https://github.com/AndinaKanaya/dbwarehouse-Kelompok-8/blob/main/README.md) sudah lengkap sampai Tomcat. Sisa: isi Bagian 15 (catatan uji dari nol) dan buat tag v1.0README.md sudah lengkap sampai Tomcat.  |
| Piagam proyek diperbarui | Hijau | [piagam-proyek.md](https://github.com/AndinaKanaya/dbwarehouse-Kelompok-8/blob/main/piagam-proyek.md) sudah diperbarui  |
| Laporan pekan 14 | Hijau | [laporan/pekan-14.md](https://github.com/AndinaKanaya/dbwarehouse-Kelompok-8/blob/main/laporan/pekan-15.md)  |

2. Kendala pengerjaan : \-

3. Kendala tim : \-

4. Keputusan yang butuh persetujuan sponsor : \-

5. Rencana pekan depan :

| Target  | Penanggung Jawab |
| ----- | :---: |
| Video paparan 5–10 menit (produk berjalan, setiap anggota tampil), diunggah ke YouTube atau Google Drive | Semua Anggota |
| Laporan akhir PDF: ringkasan pekan 9–14, screenshot tiga laman termasuk OLAP view (dengan satu tampilan drill-down), tautan GitHub dan video | Riska |
| Pengumpulan akhir di ILMU2 (repositori, tag v1.0, laporan PDF, dan tautan video) | Semua Anggota |

6. Kontribusi anggota

| Nama | Peran | Yang Dikerjakan Pekan Ini |
| ----- | ----- | ----- |
| Riska Febriana Rahmawati | Project Manager | Laman Analysis, navigasi tiga laman, bukti angka cocok laman Analysis, dan laporan pekan 14 |
| Jamila Farhana | Dashboard Developer | Laman Dashboard, bukti angka cocok laman Dashboard, dan pembaruan piagam proyek |
| Andina Kanaya Azzahra | ETL Developer | API PHP (dashboard/api/) dan README langkah dari nol |
| Khonsa Abidah | OLAP Developer | Laman OLAP view dan bukti angka cocok laman OLAP, README untuk halaman OLAP |
| Moh. Firman Bahri A | Data Modeler | \- |


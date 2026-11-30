**Laporan Progres Pekan 14**

Kelompok	: 8  
Proses bisnis	: Produksi  
Status		: Hijau / Kuning / Merah

1. Target dan capaian

| Target Pekan Ini | Status | Bukti |
| ----- | ----- | ----- |
| olap/schema.xml sesuai desain cube pekan 10, tanpa elemen merah di Schema Workbench  | Hijau | [olap/schema.xml.](https://github.com/AndinaKanaya/dbwarehouse-Kelompok-8/blob/main/olap/schema.xml) Dibuka di Schema Workbench dan terhubung ke dw\_kelompok\_8 (2 cube, 4 dimensi bersama). Query MDX berjalan tanpa error |
| Dimensi Waktu lewat DimensionUsage (tingkat Schema)  | Hijau | Dimensi Tanggal didefinisikan di tingkat Schema, lalu dipakai lewat DimensionUsage (Tanggal Mulai, Tanggal Selesai, Tanggal Jatuh Tempo di cube Produksi, dan empat peran tanggal di cube Produksi Tahap). Lihat [olap/schema.xml](https://github.com/AndinaKanaya/dbwarehouse-Kelompok-8/blob/main/olap/schema.xml)  |
| Minimal satu calculated member  | Hijau | Ada enam : Persentase Scrap %, Persentase Masuk Stok %, Rata-rata Lama Produksi, Rata-rata Selisih Jadwal, Rata-rata Durasi Aktual, dan Persentase Selisih Biaya %. Contoh dipakai di Q7 dan query tambahan, hasilnya cocok dengan SQL |
| Minimal 5 query MDX di olap/query.mdx, tiap query bernomor pertanyaan bisnis  | Hijau | [olap/query.mdx](https://github.com/AndinaKanaya/dbwarehouse-Kelompok-8/blob/main/olap/query.mdx): pertanyaan 1a, 1b, 2 sampai 8, dan satu query tambahan, masing-masing diberi nomor |
| Bukti MDX sama dengan SQL (screenshot hasil MDX dan hasil SQL pembanding)  |  | SQL pembanding Q1a sampai Q8 dan tambahan ada di olap/pembanding.sql. Screenshot hasil MDX di folder docs/ untuk Q1a, Q1b, Q2, Q3, Q6, Q7, dan Q8 |
| Laporan pekan 14  |  | laporan/pekan-14.md  |

2. Kendala pengerjaan : \-

3. Kendala tim : \-

4. Keputusan yang butuh persetujuan sponsor : \-

5. Rencana pekan depan :

| Target  | Penanggung Jawab |
| ----- | :---: |
| Backend dashboard/api/ (query berparameter, user baca-saja, config.example.php  | Khonsa |
| Dashboard sesuai wireframe, minimal 5 pertanyaan bisnis, filter global  | Jamila |
| Bukti angka cocok (dashboard \= SQL \= MDX untuk tiap visual)  | Andina |
| Catatan keputusan di catatan kaki dan kamus data  | Firman |
| README dari nol dan tag v1.0  | Riska |
| Latihan demo, waktu dicatat  | Semua Anggota |

6. Kontribusi anggota

| Nama | Peran | Yang Dikerjakan Pekan Ini |
| ----- | ----- | ----- |
| Riska Febriana Rahmawati | Project Manager | SQL pembanding Q6 (alasan scrap dominan per produk per tahun); penggabungan SQL menjadi olap/pembanding.sql  |
| Jamila Farhana | Dashboard Developer | SQL pembanding Q4 (rata-rata lama produksi per kategori) dan Q5 (persentase scrap per kuartal) |
| Andina Kanaya Azzahra | ETL Developer | SQL pembanding Q1a, Q1b, Q2, Q3, Q7, Q8, dan query tambahan |
| Khonsa Abidah | OLAP Developer | Penyusunan olap/schema.xml (2 cube, 4 dimensi bersama) dan olap/query.mdx |
| Moh. Firman Bahri A | Data Modeler | \- |


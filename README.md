# Data Warehouse Produksi Adventure Works — Kelompok 8

Repositori ini berisi implementasi data warehouse untuk menganalisis proses produksi Adventure Works, mulai dari staging dan ETL, pemodelan dimensional, OLAP, hingga Dashboard dan Analysis.

> **Status dokumen:** panduan operasional untuk pengumpulan akhir. Sebelum tag `v1.0`, lakukan uji dari nol pada komputer anggota lain (Bagian 15) dan pastikan bukti rekonsiliasi final sudah tersimpan.

## 1. Gambaran proyek

### Tujuan

Menyediakan analisis kinerja produksi yang menjawab pertanyaan bisnis mengenai volume produksi, jumlah unit masuk stok, produk dan alasan scrap, durasi produksi, serta performa lokasi kerja.

### Teknologi

| Komponen | Teknologi / konfigurasi |
|---|---|
| Database sumber | PostgreSQL, database `adventureworks`, skema `production` |
| Data warehouse | PostgreSQL, database `dw_kelompok_8`, port pengembangan `5432` |
| ETL | Pentaho Data Integration (Spoon) 9.4.0.0-343 |
| Dashboard dan Analysis | PHP 8.3.x CLI dengan ekstensi `pdo_pgsql` dan `pgsql` |
| OLAP | Mondrian dan JPivot pada Apache Tomcat 9.x (acuan) atau 8.x (lihat tabel versi di bawah) |
| Java | JDK 17 |
| Generator halaman OLAP | Python 3 (pustaka standar) |

### Versi yang dipakai anggota kelompok

| Lingkungan | Tomcat | Status pengujian |
|---|---|---|
| Komputer pengembang utama | **9.0.121** (port 8080) | **Teruji**: OLAP View terbuka, 10 query berjalan, navigasi tiga laman berfungsi. Ini **versi acuan**. |
| Komputer anggota lain | **8.x** (versi dicatat oleh anggota pengguna) | Sudah diuji oleh anggota pengguna Tomcat 8.x. |

Lingkungan acuan lengkap: Java 17.0.8, Tomcat 9.0.121, PHP 8.3.16, PostgreSQL port 5432, driver PostgreSQL JDBC 42.7.15. Versi PostgreSQL dan driver JDBC dapat disesuaikan dengan instalasi masing-masing.

> **Catatan Tomcat:** langkah pada panduan ini sama untuk Tomcat 8.x dan 9.x, tetapiTomcat 9.0.121 adalah versi acuan dan dipakai untuk bukti tugas; Tomcat 8.x juga sudah diuji oleh anggota kelompok. Anggota yang memakai Tomcat 8.x wajib memastikan (1) aplikasi `olap-view` ter-deploy tanpa error di `catalina.*.log`, (2) halaman daftar query terbuka, dan (3) seluruh 10 query berjalan, lalu mengisi kolom status pada tabel di atas. Jangan menyatakan Tomcat 8.x kompatibel sebelum ketiga hal itu terpenuhi. Ketentuan tugas Pekan 14 menyebut Tomcat 9, sehingga Tomcat 9 dipakai untuk bukti kepatuhan tugas dan untuk demo.

### Model dimensional

Data warehouse menggunakan dua tabel fakta:

- `fact_produksi`: grain satu baris untuk setiap work order.
- `fact_produksi_tahap`: grain satu baris untuk setiap tahap kerja pada setiap work order.

Dimensi yang digunakan adalah `dim_tanggal`, `dim_produk`, `dim_alasan_scrap`, dan `dim_lokasi`. Definisi struktur terdapat pada [`sql/ddl.sql`](sql/ddl.sql), sedangkan schema Mondrian berada pada [`olap/schema.xml`](olap/schema.xml).

## 2. Struktur repositori

```text
dbwarehouse-Kelompok-8/
├── dashboard/       Dashboard, Analysis, aset, dan API PHP
├── docs/            Dokumen desain, kamus data, wireframe, dan bukti (termasuk docs/rekonsiliasi/)
├── etl/             Job dan transformasi Pentaho (job_utama.kjb, t01–t06, log_kitchen.txt)
├── laporan/         Laporan mingguan dan laporan akhir
├── olap/            Schema Mondrian (schema.xml), query MDX (query.mdx), SQL pembanding (pembanding.sql)
├── olap-view/       Template halaman OLAP, daftar query, dan generator
├── sql/             DDL, staging, profiling, dan query rekonsiliasi (rekonsiliasi.sql)
├── .gitignore
├── README.md
└── piagam-proyek.md
```

## 3. Persiapan perangkat lunak

Siapkan perangkat lunak berikut sebelum menjalankan proyek:

1. PostgreSQL dan pgAdmin.
2. Pentaho Data Integration / Spoon 9.4.0.0-343.
3. PHP 8.3.x CLI dengan ekstensi `pdo_pgsql` dan `pgsql` aktif.
4. Java JDK 17.
5. Apache Tomcat 9.x (acuan, diuji 9.0.121) atau 8.x (lihat catatan di Bagian 1).
6. Runtime Mondrian dan JPivot beserta dependensinya (lihat Bagian 10.1 untuk berkas yang wajib ada).
7. PostgreSQL JDBC driver yang kompatibel dengan versi PostgreSQL yang digunakan.
8. Python 3 untuk menjalankan `olap-view/buat_query.py`.
9. Git untuk mengambil repositori.

Pastikan perintah `php`, `python`, `git`, dan `psql` dapat dipanggil dari Command Prompt. Jika PHP berasal dari Laragon, gunakan PHP CLI Laragon yang sudah diaktifkan ekstensi PostgreSQL-nya.

## 4. Mengambil repositori

```bash
git clone https://github.com/AndinaKanaya/dbwarehouse-Kelompok-8.git
cd dbwarehouse-Kelompok-8
```

Jalankan semua perintah selanjutnya dari folder utama repositori, kecuali bila disebutkan berbeda.

## 5. Menyiapkan database sumber

Database sumber AdventureWorks harus tersedia terlebih dahulu di PostgreSQL. File dump database sumber tidak disediakan di repositori ini; gunakan berkas sumber yang disediakan untuk praktikum/kelompok.

Nama database sumber adalah `adventureworks`, dengan skema `production`. ETL membaca sembilan tabel sumber berikut:

- `production.workorder`
- `production.workorderrouting`
- `production.product`
- `production.productsubcategory`
- `production.productcategory`
- `production.productcosthistory`
- `production.productlistpricehistory`
- `production.scrapreason`
- `production.location`

Pastikan tabel-tabel tersebut dapat diakses sebelum menjalankan ETL. Pemeriksaan profil sumber tersedia di [`sql/profil_data.sql`](sql/profil_data.sql).

## 6. Membuat database data warehouse

Buat database target bernama `dw_kelompok_8` di PostgreSQL. Contoh menggunakan `psql`:

```bash
createdb -U postgres dw_kelompok_8
```

Jika database sudah ada, jangan menjalankan `createdb` lagi.

### 6.1 Membuat tabel dimensi dan fakta

Jalankan dari folder utama repositori:

```bash
psql -U postgres -d dw_kelompok_8 -v ON_ERROR_STOP=1 -f sql/ddl.sql
```

**Peringatan:** `sql/ddl.sql` menghapus lalu membuat ulang tabel dimensi dan fakta yang didefinisikan di dalamnya. Menjalankan ulang skrip ini akan menghapus data pada tabel-tabel tersebut. Jalankan hanya pada database baru atau saat memang ingin membangun ulang data warehouse, kemudian jalankan ETL kembali.

**Tentang `dim_tanggal`:** dimensi tanggal tidak diisi oleh job ETL. Tabel ini dibuat dan diisi oleh skrip standar sponsor yang terpasang pada `sql/ddl.sql` (1 Januari 2010 sampai 31 Desember 2015, ditambah baris `-1` "Tidak diketahui"). Job utama tidak menghapus atau mengubahnya. Periksa setelah `ddl.sql` selesai:

```sql
SELECT COUNT(*) FROM dim_tanggal;  -- hasil yang diharapkan: 2192
```

### 6.2 Membuat tabel staging

```bash
psql -U postgres -d dw_kelompok_8 -v ON_ERROR_STOP=1 -f sql/staging_ddl.sql
```

Skrip tersebut membuat sembilan tabel staging `stg_` untuk menampung salinan data sumber. Jika dijalankan ulang, tabel staging dibuat ulang dalam keadaan kosong; tabel `dim_` dan `fact_` tidak diubah.

## 7. Menjalankan ETL dengan Pentaho

Folder `etl/` berisi satu job utama dan transformasi yang dipanggil oleh job tersebut:

| Berkas | Jenis | Fungsi |
|---|---|---|
| `job_utama.kjb` | Job Pentaho | Mengatur urutan ekstraksi, pembersihan target, pengisian dimensi, dan pengisian fakta. |
| `t01_ekstrak.ktr` | Transformasi | Mengekstrak data sumber ke tabel staging. |
| `t02_dim_produk.ktr` | Transformasi | Mengisi `dim_produk` (SCD tipe 2). |
| `t03_dim_alasan_scrap.ktr` | Transformasi | Mengisi `dim_alasan_scrap`. |
| `t04_dim_lokasi.ktr` | Transformasi | Mengisi `dim_lokasi`. |
| `t05_fact_produksi.ktr` | Transformasi | Mengisi `fact_produksi`. |
| `t06_fact_produksi_tahap.ktr` | Transformasi | Mengisi `fact_produksi_tahap`. |
| `log_kitchen.txt` | Log | Catatan log eksekusi Pentaho (Kitchen) yang tersedia di folder. |

### 7.1 Menyiapkan koneksi dan variabel

Job `job_utama.kjb` menggunakan koneksi PostgreSQL bernama `dw_kelompok_8` dengan variabel berikut:

| Variabel | Keterangan |
|---|---|
| `DB_HOST` | Host PostgreSQL, misalnya `localhost`. |
| `DB_PORT` | Port PostgreSQL, misalnya `5432`. |
| `DB_DW` | Nama database data warehouse, yaitu `dw_kelompok_8`. |
| `DB_USER` | Pengguna PostgreSQL untuk proses ETL yang memiliki hak tulis pada DW. |
| `DB_PASS` | Kata sandi pengguna ETL. Simpan hanya di konfigurasi lokal. |

Sebelum menjalankan job, pastikan kelima variabel tersebut sudah didefinisikan pada lingkungan Pentaho/Kettle lokal (misalnya di `kettle.properties`) dan dapat dibaca oleh Spoon. Job meneruskan variabel yang tersedia ke transformasi turunannya. Jangan menuliskan kata sandi langsung ke berkas `.kjb`/`.ktr` dan jangan commit berkas konfigurasi lokal yang berisi kredensial.

Selain koneksi target `dw_kelompok_8`, periksa koneksi sumber di transformasi ekstraksi agar mengarah ke database `adventureworks`, skema `production`, dan host/port yang benar pada komputer penguji.

### 7.2 Urutan ETL pada `job_utama.kjb`

1. **`t01_ekstrak.ktr`**: mengekstrak data dari sumber ke tabel staging. Job melanjutkan ke tahap berikutnya hanya jika transformasi ini berhasil.
2. **`Kosongkan fakta dan dimensi`**: SQL yang mengosongkan `fact_produksi_tahap` dan `fact_produksi`, lalu menghapus anggota dimensi lama dari `dim_produk`, `dim_alasan_scrap`, dan `dim_lokasi` sambil mempertahankan baris kunci khusus yang dikecualikan oleh kondisi `WHERE`.
3. **`t02_dim_produk.ktr`**: memuat dimensi produk.
4. **`t03_dim_alasan_scrap.ktr`**: memuat dimensi alasan scrap.
5. **`t04_dim_lokasi.ktr`**: memuat dimensi lokasi.
6. **`t05_fact_produksi.ktr`**: memuat fakta produksi.
7. **`t06_fact_produksi_tahap.ktr`**: memuat fakta tahapan produksi.
8. **`Success`**: menandai job selesai jika rangkaian proses sebelumnya berhasil.

`dim_tanggal` tidak termasuk dalam job (lihat Bagian 6.1). Jika salah satu entry gagal, hop kegagalan mengarah ke `Abort job`. Periksa log dan status setiap langkah, jangan hanya melihat apakah jendela Spoon tertutup.

### 7.3 Peringatan sebelum menjalankan job

> **PERHATIAN: job utama menghapus data pada tabel target sebelum memuat ulang dimensi dan fakta.** Kedua tabel fakta dikosongkan seluruhnya, dan tiga dimensi (`dim_produk`, `dim_alasan_scrap`, `dim_lokasi`) dihapus kecuali baris kunci khusus. Akibatnya setiap penjalanan membangun ulang data warehouse dari sumber, dan riwayat SCD tipe 2 pada `dim_produk` dibentuk ulang dari tabel riwayat sumber, bukan diakumulasi antarpenjalanan. Jalankan hanya ketika memang ingin membangun ulang DW dan setelah memastikan sumber data tersedia. Jangan jalankan pada database yang datanya harus dipertahankan.

Ekstraksi `t01_ekstrak.ktr` dilakukan **sebelum** pengosongan, sehingga jika ekstraksi gagal tahap pengosongan tidak dijalankan. Namun jika kegagalan terjadi **setelah** langkah pengosongan, target dapat berisi data sebagian; jalankan ulang job utama sampai `Success`.

### 7.4 Menjalankan ETL

1. Buka Pentaho Data Integration Spoon 9.4.0.0-343.
2. Buka `etl/job_utama.kjb`.
3. Periksa koneksi dan pastikan variabel `DB_HOST`, `DB_PORT`, `DB_DW`, `DB_USER`, dan `DB_PASS` terisi benar.
4. Pastikan database target memang boleh dibangun ulang. Buat cadangan bila diperlukan.
5. Jalankan job utama satu kali dan pantau urutan entry sampai `Success`.
6. Jika job berhenti pada `Abort job` atau muncul error, periksa log sebelum mencoba ulang.
7. Setelah berhasil, lanjutkan ke pemeriksaan pada Bagian 11.

Jangan menjalankan berkas `.ktr` satu per satu sebagai pengganti job utama.

## 8. Membuat akun database baca-saja

Dua akun baca-saja dipakai agar Dashboard dan OLAP tidak memiliki hak tulis: `dashboard_ro` (API Dashboard) dan `olap_ro` (Mondrian). Jalankan dengan akun pemilik database/superuser, ganti kata sandi contoh dengan kata sandi lokal yang disepakati kelompok, dan jangan commit kata sandi.

```sql
-- Akun untuk Dashboard dan Analysis
CREATE ROLE dashboard_ro LOGIN PASSWORD 'GANTI_DENGAN_KATA_SANDI_LOKAL';
GRANT CONNECT ON DATABASE dw_kelompok_8 TO dashboard_ro;
GRANT USAGE ON SCHEMA public TO dashboard_ro;
GRANT SELECT ON ALL TABLES IN SCHEMA public TO dashboard_ro;

-- Akun untuk OLAP View (Mondrian)
CREATE ROLE olap_ro LOGIN PASSWORD 'GANTI_DENGAN_KATA_SANDI_LOKAL';
GRANT CONNECT ON DATABASE dw_kelompok_8 TO olap_ro;
GRANT USAGE ON SCHEMA public TO olap_ro;
GRANT SELECT ON ALL TABLES IN SCHEMA public TO olap_ro;
```

Jika salah satu role sudah ada, jangan jalankan `CREATE ROLE` lagi; cukup periksa dan sesuaikan hak aksesnya. Agar tabel yang dibuat ulang oleh `ddl.sql` tetap terbaca, atur default privilege untuk role pemilik tabel (ganti `postgres` bila pemiliknya berbeda):

```sql
ALTER DEFAULT PRIVILEGES FOR ROLE postgres IN SCHEMA public
GRANT SELECT ON TABLES TO dashboard_ro, olap_ro;
```

Karena `ddl.sql` membuat ulang tabel, jalankan kembali `GRANT SELECT ON ALL TABLES IN SCHEMA public TO dashboard_ro, olap_ro;` setelah DDL bila akses ditolak. Pastikan kedua role bukan pemilik tabel dan bukan anggota role yang memiliki hak tulis.

## 9. Menyiapkan dan menjalankan Dashboard serta Analysis

### 9.1 Membuat konfigurasi lokal PHP

Salin `dashboard/api/config.example.php` menjadi `dashboard/api/config.php`. Isi dengan host, port, nama database, username baca-saja (`dashboard_ro`), dan kata sandi lokal. Jangan mengunggah `config.php` ke GitHub.

### 9.2 Menjalankan server PHP

Buka Command Prompt pada **folder utama repositori**, lalu jalankan:

```bash
php -S localhost:8000
```

Biarkan jendela tetap terbuka selama Dashboard dan Analysis digunakan.

- Dashboard: <http://localhost:8000/dashboard/index.html>
- Analysis: <http://localhost:8000/dashboard/analysis.html>
- API: <http://localhost:8000/dashboard/api/api.php>

Jika halaman gagal mengambil data, periksa `dashboard/api/config.php`, ekstensi `pdo_pgsql`, status PostgreSQL, dan apakah server PHP masih berjalan.

> Dashboard/Analysis (PHP, port 8000) dan OLAP View (Tomcat, port 8080) adalah dua server terpisah. Keduanya harus aktif agar navigasi antarlaman berfungsi.

## 10. Menyiapkan dan menjalankan OLAP View

OLAP View berjalan sebagai aplikasi web `olap-view` pada Apache Tomcat dengan Mondrian dan JPivot. Repositori menyediakan schema, daftar query, template, dan generator halaman; runtime Mondrian/JPivot dan driver JDBC harus disiapkan di instalasi Tomcat.

### 10.1 Menyiapkan Java, Tomcat, dan runtime

1. Pasang JDK 17 dan pastikan `JAVA_HOME` mengarah ke instalasi JDK. Pada JDK 17, Mondrian/JPivot lama dapat memerlukan opsi `--add-opens` (mis. melalui variabel `JDK_JAVA_OPTIONS`); gunakan opsi yang sama dengan komputer acuan.
2. Ekstrak Apache Tomcat 9.x (acuan) atau 8.x.
3. Buat folder `<TOMCAT_HOME>/webapps/olap-view`, lalu pastikan berkas runtime berikut ada di dalamnya (umumnya disalin dari aplikasi `mondrian` bawaan paket Mondrian):
   - `WEB-INF/lib/`: **seluruh** jar runtime Mondrian dan JPivot (pada komputer acuan berisi 47 berkas). Salinan yang tidak lengkap menyebabkan `ClassNotFoundException` (mis. `mondrian.web.taglib.Listener`) dan aplikasi gagal start (404).
   - `WEB-INF/wcf/` dan `WEB-INF/jpivot/`: folder TLD (`wcf-tags.tld`, `jpivot-tags.tld`). Tanpa keduanya muncul peringatan "Failed to process TLD".
   - `WEB-INF/web.xml`: filter JPivot, listener, dan taglib. Pada `welcome-file-list` gunakan **`index.jsp`**.
   - `error.jsp` dan `busy.jsp` di root `olap-view` (dirujuk oleh filter JPivot).
   - `css/` bila disediakan paket runtime.
   - **Pastikan `jpivot.jar` asli**: ukuran sekitar 700 KB. Berkas berukuran sangat kecil (mis. 348 byte atau 1 KB) adalah stub kosong dan menyebabkan galat `Unable to load tag handler class [com.tonbeller.jpivot.table.TableComponentTag]`. `Salin `jpivot.jar` yang valid dari komputer acuan yang OLAP View-nya sudah berjalan.`
4. Salin PostgreSQL JDBC driver (mis. `postgresql-42.7.15.jar`) ke `<TOMCAT_HOME>/lib`.
5. Siapkan datasource pada `webapps/olap-view/WEB-INF/olap-datasources.xml` dengan database `dw_kelompok_8`, host `localhost`, port `5432`, dan katalog `Kelompok8.xml`.

### 10.2 Menyiapkan konfigurasi OLAP lokal

Salin `olap-view/koneksi.example.json` menjadi `olap-view/koneksi.json` dan sesuaikan:

- `skema`: `../olap/schema.xml`
- `nama_skema`: `Kelompok8.xml`
- `url_dashboard`: `http://localhost:8000/dashboard/index.html`
- `url_analysis`: `http://localhost:8000/dashboard/analysis.html`
- JDBC URL: `jdbc:postgresql://localhost:5432/dw_kelompok_8`

Nilai pada file contoh dapat berbeda dari konfigurasi lokal; sesuaikan port dan URL. Jangan memasukkan kata sandi ke Git.

Buat file konfigurasi eksternal (di luar repositori):

```text
<TOMCAT_HOME>/conf/olap-kelompok-8.properties
```

```properties
jdbcUser=olap_ro
jdbcPassword=ISI_KATA_SANDI_LOKAL
```

### 10.3 Membuat halaman query OLAP

```bash
cd olap-view
python buat_query.py --tujuan "<TOMCAT_HOME>/webapps/olap-view"
```

Generator membaca `queries.json` dan `koneksi.json`, lalu membuat `index.jsp`, `view.jsp`, `WEB-INF/nav.jspf` (navigasi), dan berkas schema pada folder webapp tujuan. Jangan mengedit `nav.jspf` secara manual; ubah sumbernya di `koneksi.json`, lalu jalankan generator lagi. Jika `nav.jspf` tidak ditemukan (galat 500), jalankan generator dengan `--tujuan` yang benar.

### 10.4 Menjalankan Tomcat

```bat
cd /d "<TOMCAT_HOME>\bin"
startup.bat
```

Contoh lokasi Tomcat 9.0.121 pada komputer pengembang: `D:\Mentahan\apache-tomcat-9.0.121`. Untuk Tomcat 8.x, gunakan folder instalasi Tomcat 8.x masing-masing. Biarkan Tomcat tetap berjalan dan jangan menjalankan instance kedua pada port yang sama.

Tomcat yang sudah *start* belum berarti aplikasi berhasil: periksa `<TOMCAT_HOME>/logs/catalina.*.log` bahwa `olap-view` ter-deploy tanpa error, lalu buka halaman daftar query.

- Daftar query: <http://localhost:8080/olap-view/>

Dashboard, Analysis, dan OLAP View dapat dibuka dari menu navigasi masing-masing laman. Peringatan TLD dan pesan "Context is read only" pada log tidak menghalangi aplikasi (juga muncul pada aplikasi `mondrian` bawaan).

## 11. Pemeriksaan hasil

Setelah ETL selesai, periksa jumlah work order dan total kuantitas pada tabel fakta:

```sql
SELECT
    COUNT(*) AS jumlah_work_order,
    SUM(orderqty) AS total_diproduksi,
    SUM(stockedqty) AS total_masuk_stok,
    SUM(scrappedqty) AS total_scrap,
    ROUND(AVG(lama_produksi_hari)::numeric, 2) AS rata_rata_durasi_hari
FROM fact_produksi;
```

Nilai acuan (seluruh tahun, 2011–2014) pada lingkungan pengembang Kelompok 8:

| Indikator `fact_produksi` | Nilai acuan |
|---|---:|
| Jumlah work order | 72.591 |
| Total diproduksi (`orderqty`) | 4.507.721 |
| Total masuk stok (`stockedqty`) | 4.497.070 |
| Total scrap (`scrappedqty`) | 10.651 |
| Rata-rata durasi produksi (seluruh tahun) | 13,24 hari |

Jumlah baris `fact_produksi_tahap` yang diharapkan adalah 67.131. Query rekonsiliasi staging terhadap fakta tersedia di [`sql/rekonsiliasi.sql`](sql/rekonsiliasi.sql) dan bukti hasilnya di `docs/rekonsiliasi/`.

> Angka pada Dashboard/Analysis bergantung pada tahun yang dipilih. Contoh tampilan tahun 2014: 16.089 work order, 914.314 unit diproduksi, 912.607 unit masuk stok, 1.707 unit scrap, rata-rata durasi 13,44 hari. Jangan membandingkan angka satu tahun dengan nilai acuan seluruh tahun.

Angka acuan harus dicocokkan kembali setelah penguji menjalankan ETL dari awal. Selain total keseluruhan, bandingkan angka per tahun pada Dashboard/Analysis, OLAP View (MDX di `olap/query.mdx`), dan SQL pembanding (`olap/pembanding.sql`), lalu simpan screenshot hasilnya di `docs/`.

## 12. Keamanan dan file konfigurasi

Jangan commit kata sandi, file konfigurasi lokal, atau kredensial database. File yang harus tetap lokal:

- `dashboard/api/config.php`
- `olap-view/koneksi.json`
- `<TOMCAT_HOME>/conf/olap-kelompok-8.properties` (di luar repositori)

File contoh yang boleh ada di repositori: `dashboard/api/config.example.php` dan `olap-view/koneksi.example.json` (hanya berisi placeholder). Pastikan `olap-view/koneksi.json` dan `dashboard/api/config.php` tercantum di `.gitignore` sebelum commit.

## 13. Troubleshooting singkat

| Gejala | Hal yang perlu diperiksa |
|---|---|
| Dashboard/Analysis tidak dapat mengambil data | PHP server aktif, PostgreSQL aktif, ekstensi `pdo_pgsql` tersedia, dan `config.php` benar. |
| Dashboard menampilkan 404 | Jalankan `php -S` dari folder utama repositori dan buka `/dashboard/index.html`, bukan `/index.html`. |
| `/olap-view/` 404 | Aplikasi gagal start: cek `catalina.*.log` (jar `WEB-INF/lib` lengkap?). Bila `/olap-view/index.jsp` terbuka tetapi `/olap-view/` tidak, ubah `welcome-file` pada `web.xml` menjadi `index.jsp` lalu restart Tomcat. |
| Galat 500 `nav.jspf` tidak ditemukan | Jalankan `buat_query.py --tujuan` ke folder webapp (Bagian 10.3). |
| 404 `error.jsp` saat membuka query | Salin `error.jsp` dan `busy.jsp` ke root `olap-view` (Bagian 10.1). |
| `Unable to load tag handler class ... TableComponentTag` | `jpivot.jar` kosong/rusak; ganti dengan berkas asli (sekitar 700 KB), restart Tomcat. |
| Peringatan "Failed to process TLD" | Salin folder `WEB-INF/wcf` dan `WEB-INF/jpivot` (Bagian 10.1). |
| Query OLAP gagal koneksi | JDBC driver di `<TOMCAT_HOME>/lib`, datasource XML, port 5432, dan file properties `olap_ro`. |
| Navigasi OLAP salah alamat | Perbaiki `url_dashboard` dan `url_analysis` di `koneksi.json`, jalankan ulang `buat_query.py --tujuan ...`. |
| Perubahan halaman OLAP belum terlihat | `Ctrl + F5`; restart Tomcat bila `web.xml` atau driver JDBC berubah. |

## 14. Rilis repositori

Setelah README, file contoh, kode, bukti rekonsiliasi, dan hasil uji dari nol diperiksa, buat tag rilis:

```bash
git add README.md .gitignore
git commit -m "docs: lengkapi README pengumpulan akhir"
git push origin main

git tag -a v1.0 -m "Pengumpulan akhir proyek DW"
git push origin v1.0
```

Pastikan tag `v1.0` menunjuk ke commit final yang dikumpulkan. Jika repositori privat, berikan akses kepada akun dosen sebelum tenggat.

## 15. Catatan uji dari nol

Uji dari nol dilakukan oleh satu anggota yang **tidak menyusun README**: mengambil repositori pada folder/komputer bersih, mengikuti panduan ini dari awal (database, ETL, OLAP, Dashboard, Analysis), lalu mencatat apakah angka pemeriksaan (Bagian 11) cocok.

| Item | Hasil |
|---|---|
| Penguji | `[belum dilakukan]` |
| Tanggal | `[belum dilakukan]` |
| Versi Tomcat / JDK | `[belum dilakukan]` |
| Angka Bagian 11 cocok? | `[belum dilakukan]` |
| Kendala dan perbaikan README | `[belum dilakukan]` |

Hasil ini menjadi bahan dokumentasi dan video paparan Pekan 15.

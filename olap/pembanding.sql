-- =====================================================================
-- olap/pembanding.sql
-- SQL pembanding untuk query MDX - Kelompok 8 AdventureWorks Production DW
-- Database: dw_kelompok_8 (PostgreSQL)
--
-- Status:
-- Q1a-Q1b : Andina, sudah dibandingkan dengan MDX
-- Q2-Q3   : Firman, sudah dibandingkan dengan MDX
-- Q4-Q5   : Jamila, sudah dibandingkan dengan MDX
-- Q6      : Riska, SQL sudah dijalankan; hasil perbandingan dengan MDX dicatat di laporan
-- Q7-Q8   : Andina, sebelumnya sudah dibandingkan dengan MDX
-- Tambahan: Andina, di luar 8 pertanyaan piagam
--
-- Catatan:
-- Nomor pertanyaan sama dengan olap/query.mdx.
-- Jalankan setiap query secara terpisah di pgAdmin.
-- =====================================================================


-- ---------------------------------------------------------------------
-- [Pertanyaan 1a] Total unit diproduksi dan masuk stok tiap bulan
-- Penanggung jawab: Andina
-- Status: Sudah cocok dengan MDX
-- ---------------------------------------------------------------------
WITH produksi_bulanan AS (
    SELECT
        DATE_TRUNC('month', t.tanggal)::date AS bulan,
        SUM(f.orderqty) AS jumlah_diproduksi,
        SUM(f.stockedqty) AS jumlah_masuk_stok
    FROM fact_produksi AS f
    JOIN dim_tanggal AS t
        ON t.tanggal_key = f.tanggal_mulai_key
    GROUP BY DATE_TRUNC('month', t.tanggal)
)
SELECT
    TO_CHAR(bulan, 'YYYY-MM') AS bulan,
    jumlah_diproduksi,
    jumlah_masuk_stok
FROM produksi_bulanan
ORDER BY bulan;


-- ---------------------------------------------------------------------
-- [Pertanyaan 1b] Bulan dengan jumlah diproduksi tertinggi
-- Penanggung jawab: Andina
-- Status: Sudah cocok dengan MDX
-- ---------------------------------------------------------------------
WITH produksi_bulanan AS (
    SELECT
        DATE_TRUNC('month', t.tanggal)::date AS bulan,
        SUM(f.orderqty) AS jumlah_diproduksi,
        SUM(f.stockedqty) AS jumlah_masuk_stok
    FROM fact_produksi AS f
    JOIN dim_tanggal AS t
        ON t.tanggal_key = f.tanggal_mulai_key
    GROUP BY DATE_TRUNC('month', t.tanggal)
)
SELECT
    TO_CHAR(bulan, 'YYYY-MM') AS bulan,
    jumlah_diproduksi,
    jumlah_masuk_stok
FROM produksi_bulanan
ORDER BY jumlah_diproduksi DESC, bulan ASC
LIMIT 1;


-- ---------------------------------------------------------------------
-- [Pertanyaan 2] Produk yang menghasilkan scrap paling banyak (10 teratas)
-- Penanggung jawab: Firman
-- Status: Sudah cocok dengan MDX
-- Catatan: dikelompokkan dengan produk_id agar versi SCD Type 2 tergabung.
-- ---------------------------------------------------------------------
SELECT
    p.produk_id,
    p.nama_produk,
    SUM(f.scrappedqty) AS jumlah_scrap
FROM fact_produksi AS f
JOIN dim_produk AS p
    ON p.produk_key = f.produk_key
GROUP BY
    p.produk_id,
    p.nama_produk
ORDER BY
    jumlah_scrap DESC,
    p.produk_id ASC
LIMIT 10;


-- ---------------------------------------------------------------------
-- [Pertanyaan 3] Alasan scrap yang paling banyak menyebabkan unit terbuang
-- Penanggung jawab: Firman
-- Status: Sudah cocok dengan MDX
-- ---------------------------------------------------------------------
SELECT
    a.nama_alasan,
    SUM(f.scrappedqty) AS jumlah_scrap,
    SUM(f.orderqty) AS jumlah_diproduksi
FROM fact_produksi AS f
JOIN dim_alasan_scrap AS a
    ON a.alasan_scrap_key = f.alasan_scrap_key
WHERE a.nama_alasan NOT IN ('Tidak ada scrap', 'Tidak diketahui')
GROUP BY
    a.alasan_scrap_key,
    a.nama_alasan
ORDER BY
    jumlah_scrap DESC,
    a.nama_alasan ASC;


-- ---------------------------------------------------------------------
-- [Pertanyaan 4] Kategori produk dengan rata-rata lama produksi terlama
-- Penanggung jawab: Jamila
-- Status: Nilai kategori yang terisi cocok dengan MDX.
-- Catatan: COUNT(lama_produksi_hari) mengabaikan nilai NULL.
-- ---------------------------------------------------------------------
SELECT
    p.kategori,
    ROUND(
        SUM(f.lama_produksi_hari)::numeric
        / NULLIF(COUNT(f.lama_produksi_hari), 0),
        4
    ) AS rata_rata_lama_produksi
FROM fact_produksi AS f
JOIN dim_produk AS p
    ON p.produk_key = f.produk_key
GROUP BY p.kategori
ORDER BY rata_rata_lama_produksi DESC NULLS LAST;


-- ---------------------------------------------------------------------
-- [Pertanyaan 5] Tren persentase scrap tiap kuartal
-- Penanggung jawab: Jamila
-- Status: Sudah cocok dengan MDX
-- ---------------------------------------------------------------------
SELECT
    t.tahun,
    t.kuartal,
    ROUND(
        100.0 * SUM(f.scrappedqty) / NULLIF(SUM(f.orderqty), 0),
        4
    ) AS persentase_scrap
FROM fact_produksi AS f
JOIN dim_tanggal AS t
    ON t.tanggal_key = f.tanggal_mulai_key
GROUP BY
    t.tahun,
    t.kuartal
ORDER BY
    t.tahun,
    t.kuartal;


-- ---------------------------------------------------------------------
-- [Pertanyaan 6] Alasan scrap paling dominan pada tiap produk per tahun
-- Penanggung jawab: Riska
-- Status: SQL sudah dijalankan (299 baris). Hasil perbandingan dengan
--         MDX Q6 dicatat di laporan/pekan-14.md.
--
-- Definisi:
--   Dominan = alasan dengan jumlah scrap terbesar pada satu pasangan
--   produk dan tahun.
--
-- Aturan (disamakan dengan MDX Q6 di olap/query.mdx):
--   1. Tahun diambil dari tanggal mulai (tanggal_mulai_key), sama dengan
--      Q1 dan Q5.
--   2. Produk dikelompokkan dengan produk_id agar versi SCD Type 2
--      tergabung.
--   3. Baris "Tidak ada scrap" dan "Tidak diketahui" dikeluarkan, sama
--      dengan Q3.
--   4. Jika ada seri (jumlah scrap sama), dipilih alasan_scrap_key
--      terkecil, sesuai urutan anggota level Alasan Scrap di schema.xml.
--
-- Hasil: satu baris untuk setiap pasangan (tahun, produk) yang memiliki
-- scrap dengan alasan valid.
-- ---------------------------------------------------------------------
WITH agregat AS (
    SELECT
        p.produk_id,
        p.nama_produk,
        t.tahun,
        a.alasan_scrap_key,
        a.nama_alasan,
        SUM(f.scrappedqty) AS jumlah_scrap
    FROM fact_produksi AS f
    JOIN dim_produk AS p
        ON p.produk_key = f.produk_key
    JOIN dim_tanggal AS t
        ON t.tanggal_key = f.tanggal_mulai_key
    JOIN dim_alasan_scrap AS a
        ON a.alasan_scrap_key = f.alasan_scrap_key
    WHERE a.nama_alasan NOT IN ('Tidak ada scrap', 'Tidak diketahui')
    GROUP BY
        p.produk_id,
        p.nama_produk,
        t.tahun,
        a.alasan_scrap_key,
        a.nama_alasan
),
peringkat AS (
    SELECT
        agregat.*,
        ROW_NUMBER() OVER (
            PARTITION BY produk_id, tahun
            ORDER BY jumlah_scrap DESC, alasan_scrap_key ASC
        ) AS urutan
    FROM agregat
)
SELECT
    tahun,
    produk_id,
    nama_produk,
    nama_alasan,
    jumlah_scrap
FROM peringkat
WHERE urutan = 1
ORDER BY tahun, produk_id;


-- ---------------------------------------------------------------------
-- [Pertanyaan 7] Lokasi kerja yang rata-rata paling terlambat dari jadwal
-- Penanggung jawab: Andina
-- Status: Sudah dibandingkan dengan MDX sebelumnya.
-- Selisih jadwal = aktual selesai - jadwal selesai (hari).
-- Rata-rata dihitung hanya dari operasi yang memiliki selisih jadwal.
-- ---------------------------------------------------------------------
SELECT
    l.nama_lokasi,
    SUM(f.selisih_jadwal_hari) AS total_selisih_jadwal,
    COUNT(f.selisih_jadwal_hari) AS jumlah_operasi_selisih_jadwal,
    ROUND(AVG(f.selisih_jadwal_hari)::numeric, 4) AS rata_rata_selisih_jadwal
FROM fact_produksi_tahap AS f
JOIN dim_lokasi AS l
    ON l.lokasi_key = f.lokasi_key
WHERE
    f.selisih_jadwal_hari IS NOT NULL
    AND l.nama_lokasi <> 'Tidak diketahui'
GROUP BY
    l.lokasi_key,
    l.nama_lokasi
ORDER BY
    rata_rata_selisih_jadwal DESC;


-- ---------------------------------------------------------------------
-- [Pertanyaan 8] Lokasi kerja dengan selisih biaya aktual terhadap biaya
-- rencana paling besar
-- Penanggung jawab: Andina
-- Status: Sudah dibandingkan dengan MDX sebelumnya.
-- Selisih biaya = biaya aktual - biaya rencana.
-- ---------------------------------------------------------------------
SELECT
    l.nama_lokasi,
    SUM(f.biaya_rencana) AS biaya_rencana,
    SUM(f.biaya_aktual) AS biaya_aktual,
    SUM(f.biaya_aktual) - SUM(f.biaya_rencana) AS selisih_biaya
FROM fact_produksi_tahap AS f
JOIN dim_lokasi AS l
    ON l.lokasi_key = f.lokasi_key
WHERE l.nama_lokasi <> 'Tidak diketahui'
GROUP BY
    l.lokasi_key,
    l.nama_lokasi
ORDER BY
    selisih_biaya DESC;


-- ---------------------------------------------------------------------
-- [Tambahan, di luar 8 pertanyaan piagam]
-- Rata-rata durasi aktual dan persentase selisih biaya per lokasi kerja
-- Penanggung jawab: Andina
-- Status: Sudah dibandingkan dengan MDX sebelumnya.
-- ---------------------------------------------------------------------
SELECT
    l.nama_lokasi,
    ROUND(AVG(f.durasi_aktual_hari)::numeric, 4) AS rata_rata_durasi_aktual,
    ROUND(
        100.0 * (SUM(f.biaya_aktual) - SUM(f.biaya_rencana))
        / NULLIF(SUM(f.biaya_rencana), 0),
        4
    ) AS persentase_selisih_biaya
FROM fact_produksi_tahap AS f
JOIN dim_lokasi AS l
    ON l.lokasi_key = f.lokasi_key
WHERE l.nama_lokasi <> 'Tidak diketahui'
GROUP BY
    l.lokasi_key,
    l.nama_lokasi
ORDER BY l.nama_lokasi;


-- ---------------------------------------------------------------------
-- [Pemeriksaan Q6] Query pendukung untuk membandingkan SQL Q6 dengan MDX Q6
-- Penanggung jawab: Riska
-- Jalankan terpisah di pgAdmin dan catat hasilnya di laporan.
-- ---------------------------------------------------------------------

-- P1. Cek seri.
-- Menampilkan pasangan produk-tahun yang memiliki dua alasan atau lebih
-- dengan jumlah scrap tertinggi yang sama.
-- Hasil kosong = tidak ada seri, sehingga pilihan alasan tidak bergantung
-- pada urutan tie-break. Jika ada baris, jelaskan di laporan.
WITH agregat AS (
    SELECT p.produk_id, t.tahun, a.alasan_scrap_key, SUM(f.scrappedqty) AS jumlah_scrap
    FROM fact_produksi AS f
    JOIN dim_produk AS p ON p.produk_key = f.produk_key
    JOIN dim_tanggal AS t ON t.tanggal_key = f.tanggal_mulai_key
    JOIN dim_alasan_scrap AS a ON a.alasan_scrap_key = f.alasan_scrap_key
    WHERE a.nama_alasan NOT IN ('Tidak ada scrap', 'Tidak diketahui')
    GROUP BY p.produk_id, t.tahun, a.alasan_scrap_key
),
maks AS (
    SELECT produk_id, tahun, MAX(jumlah_scrap) AS jumlah_maks
    FROM agregat
    GROUP BY produk_id, tahun
)
SELECT g.produk_id, g.tahun, m.jumlah_maks, COUNT(*) AS jumlah_alasan_seri
FROM agregat AS g
JOIN maks AS m
    ON m.produk_id = g.produk_id AND m.tahun = g.tahun AND g.jumlah_scrap = m.jumlah_maks
GROUP BY g.produk_id, g.tahun, m.jumlah_maks
HAVING COUNT(*) > 1
ORDER BY g.tahun, g.produk_id;

-- P2. Jumlah pasangan produk-tahun pada hasil Q6.
-- Bandingkan angka ini dengan jumlah baris hasil MDX Q6.
WITH agregat AS (
    SELECT p.produk_id, t.tahun, a.alasan_scrap_key
    FROM fact_produksi AS f
    JOIN dim_produk AS p ON p.produk_key = f.produk_key
    JOIN dim_tanggal AS t ON t.tanggal_key = f.tanggal_mulai_key
    JOIN dim_alasan_scrap AS a ON a.alasan_scrap_key = f.alasan_scrap_key
    WHERE a.nama_alasan NOT IN ('Tidak ada scrap', 'Tidak diketahui')
    GROUP BY p.produk_id, t.tahun, a.alasan_scrap_key
)
SELECT COUNT(*) AS jumlah_pasangan_produk_tahun
FROM (SELECT DISTINCT produk_id, tahun FROM agregat) AS x;

-- ============================================================
-- Bukti Implementasi SCD Type 2 - Dimensi Produk
-- Repository: dbwarehouse-Kelompok-8
-- Tujuan: Membuktikan satu produk memiliki lebih dari satu versi
-- Contoh produk: produk_id 707 - Sport-100 Helmet, Red
-- ============================================================

-- 1. Menampilkan produk yang memiliki lebih dari satu versi.
--    produk_id adalah identitas produk dari sistem sumber,
--    sedangkan produk_key adalah surrogate key untuk setiap versi.

SELECT
    produk_id,
    nama_produk,
    COUNT(DISTINCT produk_key) AS jumlah_versi
FROM dim_produk
GROUP BY
    produk_id,
    nama_produk
HAVING COUNT(DISTINCT produk_key) > 1
ORDER BY
    produk_id;


-- 2. Menampilkan detail seluruh versi produk 707.
--    Hasil yang diharapkan dari pengujian:
--    produk_key 212, 213, dan 214.
--    Hanya versi terbaru yang memiliki is_current = TRUE.

SELECT
    produk_key,
    produk_id,
    nama_produk,
    tanggal_mulai,
    tanggal_akhir,
    is_current
FROM dim_produk
WHERE produk_id = 707
ORDER BY produk_key;


-- 3. Memeriksa jumlah versi dan jumlah versi aktif untuk produk 707.

SELECT
    produk_id,
    nama_produk,
    COUNT(*) AS jumlah_versi,
    COUNT(*) FILTER (WHERE is_current = TRUE) AS jumlah_versi_aktif
FROM dim_produk
WHERE produk_id = 707
GROUP BY
    produk_id,
    nama_produk;

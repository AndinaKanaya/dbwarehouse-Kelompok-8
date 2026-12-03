
<?php

header('Content-Type: application/json; charset=utf-8');

require_once 'config.php';

try {

    // Mengambil jenis permintaan dari URL
    $q = $_GET['q'] ?? 'dashboard';


    // ==========================================
    // 1. DAFTAR TAHUN PRODUKSI
    // URL: api.php?q=tahun
    // ==========================================

    if ($q === 'tahun') {

        $stmt = $pdo->query("
            SELECT DISTINCT d.tahun
            FROM fact_produksi f
            JOIN dim_tanggal d
                ON d.tanggal_key = f.tanggal_mulai_key
            ORDER BY d.tahun
        ");

        echo json_encode([
            'success' => true,
            'data' => $stmt->fetchAll(PDO::FETCH_COLUMN)
        ]);

        exit;
    }


    // ==========================================
    // 2. KPI BERDASARKAN TAHUN
    // URL: api.php?q=kpi&tahun=2013
    // ==========================================

    if ($q === 'kpi') {

        $tahun = filter_input(
            INPUT_GET,
            'tahun',
            FILTER_VALIDATE_INT
        );

        if (!$tahun || $tahun < 1900 || $tahun > 2100) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Tahun tidak valid.'
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            SELECT
                COUNT(*) AS total_work_order,
                COALESCE(SUM(f.orderqty), 0) AS total_order,
                COALESCE(SUM(f.stockedqty), 0) AS total_stok,
                COALESCE(SUM(f.scrappedqty), 0) AS total_scrap,
                COALESCE(
                    ROUND(AVG(f.lama_produksi_hari), 2),
                    0
                ) AS rata_durasi
            FROM fact_produksi f
            JOIN dim_tanggal d
                ON d.tanggal_key = f.tanggal_mulai_key
            WHERE d.tahun = :tahun
        ");

        $stmt->execute([
            'tahun' => $tahun
        ]);

        echo json_encode([
            'success' => true,
            'tahun' => $tahun,
            'data' => $stmt->fetch()
        ]);

        exit;
    }


    // ==========================================
    // 3. TREN PRODUKSI BULANAN
    // URL: api.php?q=tren&tahun=2013
    // ==========================================

    if ($q === 'tren') {

        $tahun = filter_input(
            INPUT_GET,
            'tahun',
            FILTER_VALIDATE_INT
        );

        if (!$tahun || $tahun < 1900 || $tahun > 2100) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Tahun tidak valid.'
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            SELECT
                d.bulan,
                d.nama_bulan,
                SUM(f.orderqty) AS total_order,
                SUM(f.stockedqty) AS total_stok
            FROM fact_produksi f
            JOIN dim_tanggal d
                ON d.tanggal_key = f.tanggal_mulai_key
            WHERE d.tahun = :tahun
            GROUP BY
                d.bulan,
                d.nama_bulan
            ORDER BY d.bulan
        ");

        $stmt->execute([
            'tahun' => $tahun
        ]);

        echo json_encode([
            'success' => true,
            'tahun' => $tahun,
            'data' => $stmt->fetchAll()
        ]);

        exit;
    }


    // ==========================================
    // 4. TOP 10 PRODUK BERDASARKAN SCRAP
    // URL: api.php?q=produk_top&tahun=2013
    // ==========================================

    if ($q === 'produk_top') {

        $tahun = filter_input(
            INPUT_GET,
            'tahun',
            FILTER_VALIDATE_INT
        );

        if (!$tahun || $tahun < 1900 || $tahun > 2100) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Tahun tidak valid.'
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            SELECT
                p.produk_id,
                p.nama_produk,
                SUM(f.scrappedqty) AS jumlah_scrap
            FROM fact_produksi f
            JOIN dim_produk p
                ON p.produk_key = f.produk_key
            JOIN dim_tanggal d
                ON d.tanggal_key = f.tanggal_mulai_key
            WHERE d.tahun = :tahun
            GROUP BY
                p.produk_id,
                p.nama_produk
            ORDER BY
                jumlah_scrap DESC,
                p.produk_id ASC
            LIMIT 10
        ");

        $stmt->execute([
            'tahun' => $tahun
        ]);

        echo json_encode([
            'success' => true,
            'tahun' => $tahun,
            'data' => $stmt->fetchAll()
        ]);

        exit;
    }


    // ==========================================
    // 5. PERINGKAT ALASAN SCRAP
    // URL: api.php?q=alasan_scrap&tahun=2013
    // ==========================================

    if ($q === 'alasan_scrap') {

        $tahun = filter_input(
            INPUT_GET,
            'tahun',
            FILTER_VALIDATE_INT
        );

        if (!$tahun || $tahun < 1900 || $tahun > 2100) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Tahun tidak valid.'
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            SELECT
                a.alasan_scrap_key,
                a.nama_alasan,
                SUM(f.scrappedqty) AS jumlah_scrap
            FROM fact_produksi f
            JOIN dim_alasan_scrap a
                ON a.alasan_scrap_key = f.alasan_scrap_key
            JOIN dim_tanggal d
                ON d.tanggal_key = f.tanggal_mulai_key
            WHERE d.tahun = :tahun
              AND a.nama_alasan NOT IN (
                  'Tidak ada scrap',
                  'Tidak diketahui'
              )
            GROUP BY
                a.alasan_scrap_key,
                a.nama_alasan
            ORDER BY
                jumlah_scrap DESC,
                a.alasan_scrap_key ASC
        ");

        $stmt->execute([
            'tahun' => $tahun
        ]);

        echo json_encode([
            'success' => true,
            'tahun' => $tahun,
            'data' => $stmt->fetchAll()
        ]);

        exit;
    }


    // ==========================================
    // 6. ANALISIS LOKASI PRODUKSI
    // URL: api.php?q=lokasi&tahun=2013
    // ==========================================

    if ($q === 'lokasi') {

        $tahun = filter_input(
            INPUT_GET,
            'tahun',
            FILTER_VALIDATE_INT
        );

        if (!$tahun || $tahun < 1900 || $tahun > 2100) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Tahun tidak valid.'
            ]);

            exit;
        }

        $stmt = $pdo->prepare("
            SELECT
                l.lokasi_key,
                l.nama_lokasi,
                COUNT(*) AS total_tahap,
                ROUND(
                    AVG(f.durasi_aktual_hari),
                    2
                ) AS rata_durasi,
                ROUND(
                    AVG(f.selisih_jadwal_hari),
                    2
                ) AS rata_selisih_jadwal,
                ROUND(
                    SUM(f.biaya_aktual),
                    2
                ) AS total_biaya_aktual
            FROM fact_produksi_tahap f
            JOIN dim_lokasi l
                ON l.lokasi_key = f.lokasi_key
            JOIN dim_tanggal d
                ON d.tanggal_key = f.tanggal_aktual_mulai_key
            WHERE d.tahun = :tahun
            GROUP BY
                l.lokasi_key,
                l.nama_lokasi
            ORDER BY
                rata_selisih_jadwal DESC,
                l.lokasi_key ASC
        ");

        $stmt->execute([
            'tahun' => $tahun
        ]);

        echo json_encode([
            'success' => true,
            'tahun' => $tahun,
            'data' => $stmt->fetchAll()
        ]);

        exit;
    }


    // ==========================================
    // 7. DATA ANALISIS
    // URL: api.php?q=analisis&tahun=2013
    // ==========================================

    if ($q === 'analisis') {

        $tahun = filter_input(
            INPUT_GET,
            'tahun',
            FILTER_VALIDATE_INT
        );

        if (!$tahun || $tahun < 1900 || $tahun > 2100) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Tahun tidak valid.'
            ]);

            exit;
        }


        // 1. RINGKASAN PRODUKSI

        $stmt = $pdo->prepare("
            SELECT
                COUNT(*) AS total_work_order,
                COALESCE(SUM(f.orderqty), 0) AS total_order,
                COALESCE(SUM(f.stockedqty), 0) AS total_stok,
                COALESCE(SUM(f.scrappedqty), 0) AS total_scrap,
                COALESCE(
                    ROUND(AVG(f.lama_produksi_hari), 2),
                    0
                ) AS rata_durasi
            FROM fact_produksi f
            JOIN dim_tanggal d
                ON d.tanggal_key = f.tanggal_mulai_key
            WHERE d.tahun = :tahun
        ");

        $stmt->execute([
            'tahun' => $tahun
        ]);

        $ringkasan = $stmt->fetch();


        // 2. BULAN DENGAN PRODUKSI TERTINGGI

        $stmt = $pdo->prepare("
            SELECT
                d.bulan,
                d.nama_bulan,
                SUM(f.orderqty) AS total_order,
                SUM(f.stockedqty) AS total_stok
            FROM fact_produksi f
            JOIN dim_tanggal d
                ON d.tanggal_key = f.tanggal_mulai_key
            WHERE d.tahun = :tahun
            GROUP BY
                d.bulan,
                d.nama_bulan
            ORDER BY
                total_order DESC,
                d.bulan ASC
            LIMIT 1
        ");

        $stmt->execute([
            'tahun' => $tahun
        ]);

        $bulan_tertinggi = $stmt->fetch() ?: null;


        // 3. PRODUK DENGAN SCRAP TERTINGGI

        $stmt = $pdo->prepare("
            SELECT
                p.produk_id,
                p.nama_produk,
                SUM(f.scrappedqty) AS jumlah_scrap
            FROM fact_produksi f
            JOIN dim_produk p
                ON p.produk_key = f.produk_key
            JOIN dim_tanggal d
                ON d.tanggal_key = f.tanggal_mulai_key
            WHERE d.tahun = :tahun
            GROUP BY
                p.produk_id,
                p.nama_produk
            ORDER BY
                jumlah_scrap DESC,
                p.produk_id ASC
            LIMIT 1
        ");

        $stmt->execute([
            'tahun' => $tahun
        ]);

        $produk_tertinggi = $stmt->fetch() ?: null;


        // 4. ALASAN SCRAP TERBANYAK

        $stmt = $pdo->prepare("
            SELECT
                a.alasan_scrap_key,
                a.nama_alasan,
                SUM(f.scrappedqty) AS jumlah_scrap
            FROM fact_produksi f
            JOIN dim_alasan_scrap a
                ON a.alasan_scrap_key = f.alasan_scrap_key
            JOIN dim_tanggal d
                ON d.tanggal_key = f.tanggal_mulai_key
            WHERE d.tahun = :tahun
              AND a.nama_alasan NOT IN (
                  'Tidak ada scrap',
                  'Tidak diketahui'
              )
            GROUP BY
                a.alasan_scrap_key,
                a.nama_alasan
            ORDER BY
                jumlah_scrap DESC,
                a.alasan_scrap_key ASC
            LIMIT 1
        ");

        $stmt->execute([
            'tahun' => $tahun
        ]);

        $alasan_tertinggi = $stmt->fetch() ?: null;


        // 5. LOKASI DENGAN KETERLAMBATAN TERTINGGI

        $stmt = $pdo->prepare("
            SELECT
                l.lokasi_key,
                l.nama_lokasi,
                COUNT(*) AS total_tahap,
                ROUND(
                    AVG(f.selisih_jadwal_hari),
                    2
                ) AS rata_selisih_jadwal
            FROM fact_produksi_tahap f
            JOIN dim_lokasi l
                ON l.lokasi_key = f.lokasi_key
            JOIN dim_tanggal d
                ON d.tanggal_key = f.tanggal_aktual_mulai_key
            WHERE d.tahun = :tahun
            GROUP BY
                l.lokasi_key,
                l.nama_lokasi
            ORDER BY
                rata_selisih_jadwal DESC,
                l.lokasi_key ASC
            LIMIT 1
        ");

        $stmt->execute([
            'tahun' => $tahun
        ]);

        $lokasi_tertinggi = $stmt->fetch() ?: null;


        // MENGIRIM HASIL ANALISIS

        echo json_encode([
            'success' => true,
            'tahun' => $tahun,
            'data' => [
                'ringkasan_produksi' => $ringkasan,
                'bulan_produksi_tertinggi' => $bulan_tertinggi,
                'produk_scrap_tertinggi' => $produk_tertinggi,
                'alasan_scrap_tertinggi' => $alasan_tertinggi,
                'lokasi_keterlambatan_tertinggi' => $lokasi_tertinggi
            ]
        ]);

        exit;
    }


    // ==========================================
    // 8. DATA EXPLORER
    // URL:
    // api.php?q=explorer&jenis=produksi&tahun=2013
    // api.php?q=explorer&jenis=tahap&tahun=2013
    // ==========================================

    if ($q === 'explorer') {

        // Jenis data
        $jenis = $_GET['jenis'] ?? 'produksi';

        if (!is_string($jenis) ||
            !in_array($jenis, ['produksi', 'tahap'], true)
        ) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Jenis data harus produksi atau tahap.'
            ]);

            exit;
        }


        // Validasi tahun
        $tahun = null;

        if (isset($_GET['tahun']) && $_GET['tahun'] !== '') {

            if (!is_string($_GET['tahun'])) {

                http_response_code(400);

                echo json_encode([
                    'success' => false,
                    'message' => 'Tahun tidak valid.'
                ]);

                exit;
            }

            $tahun = filter_var(
                $_GET['tahun'],
                FILTER_VALIDATE_INT
            );

            if ($tahun === false || $tahun < 1900 || $tahun > 2100) {

                http_response_code(400);

                echo json_encode([
                    'success' => false,
                    'message' => 'Tahun tidak valid.'
                ]);

                exit;
            }
        }


        // Validasi ID produk
        $produk_id = null;

        if (isset($_GET['produk_id']) && $_GET['produk_id'] !== '') {

            if (!is_string($_GET['produk_id'])) {

                http_response_code(400);

                echo json_encode([
                    'success' => false,
                    'message' => 'ID produk tidak valid.'
                ]);

                exit;
            }

            $produk_id = filter_var(
                $_GET['produk_id'],
                FILTER_VALIDATE_INT
            );

            if ($produk_id === false || $produk_id < 1) {

                http_response_code(400);

                echo json_encode([
                    'success' => false,
                    'message' => 'ID produk tidak valid.'
                ]);

                exit;
            }
        }


        // Validasi lokasi
        $lokasi_key = null;

        if (isset($_GET['lokasi_key']) && $_GET['lokasi_key'] !== '') {

            if (!is_string($_GET['lokasi_key'])) {

                http_response_code(400);

                echo json_encode([
                    'success' => false,
                    'message' => 'ID lokasi tidak valid.'
                ]);

                exit;
            }

            $lokasi_key = filter_var(
                $_GET['lokasi_key'],
                FILTER_VALIDATE_INT
            );

            if ($lokasi_key === false || $lokasi_key < 1) {

                http_response_code(400);

                echo json_encode([
                    'success' => false,
                    'message' => 'ID lokasi tidak valid.'
                ]);

                exit;
            }
        }


        // Validasi alasan scrap
        $alasan_scrap_key = null;

        if (
            isset($_GET['alasan_scrap_key'])
            && $_GET['alasan_scrap_key'] !== ''
        ) {

            if (!is_string($_GET['alasan_scrap_key'])) {

                http_response_code(400);

                echo json_encode([
                    'success' => false,
                    'message' => 'ID alasan scrap tidak valid.'
                ]);

                exit;
            }

            $alasan_scrap_key = filter_var(
                $_GET['alasan_scrap_key'],
                FILTER_VALIDATE_INT
            );

            if ($alasan_scrap_key === false || $alasan_scrap_key < 1) {

                http_response_code(400);

                echo json_encode([
                    'success' => false,
                    'message' => 'ID alasan scrap tidak valid.'
                ]);

                exit;
            }
        }


        // Validasi limit
        $limitInput = $_GET['limit'] ?? '25';

        if (!is_string($limitInput)) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Limit tidak valid.'
            ]);

            exit;
        }

        $limit = filter_var(
            $limitInput,
            FILTER_VALIDATE_INT
        );

        if ($limit === false || $limit < 1) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Limit tidak valid.'
            ]);

            exit;
        }

        // Maksimal 100 data per permintaan
        $limit = min($limit, 100);


        // Validasi offset
        $offsetInput = $_GET['offset'] ?? '0';

        if (!is_string($offsetInput)) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Offset tidak valid.'
            ]);

            exit;
        }

        $offset = filter_var(
            $offsetInput,
            FILTER_VALIDATE_INT
        );

        if ($offset === false || $offset < 0) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Offset tidak valid.'
            ]);

            exit;
        }


        // Validasi pencarian
        $cariInput = $_GET['cari'] ?? '';

        if (!is_string($cariInput)) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Kata pencarian tidak valid.'
            ]);

            exit;
        }

        $cari = trim($cariInput);

        if (strlen($cari) > 100) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Kata pencarian maksimal 100 karakter.'
            ]);

            exit;
        }


        // Kondisi filter
        $where = [];
        $params = [];


        if ($tahun !== null) {

            $where[] = 'd.tahun = :tahun';
            $params['tahun'] = $tahun;

        }


        if ($produk_id !== null) {

            $where[] = 'p.produk_id = :produk_id';
            $params['produk_id'] = $produk_id;

        }


        // ==========================================
        // DATA PRODUKSI
        // ==========================================

        if ($jenis === 'produksi') {

            $from = "
                FROM fact_produksi f

                JOIN dim_tanggal d
                    ON d.tanggal_key = f.tanggal_mulai_key

                JOIN dim_produk p
                    ON p.produk_key = f.produk_key

                LEFT JOIN dim_alasan_scrap a
                    ON a.alasan_scrap_key = f.alasan_scrap_key
            ";

            $select = "
                SELECT
                    f.workorder_id,
                    d.tanggal AS tanggal_mulai,
                    d.tahun,
                    p.produk_id,
                    p.nama_produk,
                    a.nama_alasan AS alasan_scrap,
                    f.orderqty,
                    f.stockedqty,
                    f.scrappedqty,
                    f.lama_produksi_hari,
                    f.hari_terlambat
            ";

            $order = "
                ORDER BY
                    d.tanggal DESC,
                    f.workorder_id DESC
            ";


            if ($alasan_scrap_key !== null) {

                $where[] = 'f.alasan_scrap_key = :alasan_scrap_key';
                $params['alasan_scrap_key'] = $alasan_scrap_key;

            }


            if ($cari !== '') {

                $where[] = "(
                    CAST(f.workorder_id AS TEXT) ILIKE :cari_workorder
                    OR p.nama_produk ILIKE :cari_produk
                    OR COALESCE(a.nama_alasan, '') ILIKE :cari_alasan
                )";

                $params['cari_workorder'] = '%' . $cari . '%';
                $params['cari_produk'] = '%' . $cari . '%';
                $params['cari_alasan'] = '%' . $cari . '%';

            }

        } else {


            // ==========================================
            // DATA TAHAP PRODUKSI
            // ==========================================

            $from = "
                FROM fact_produksi_tahap f

                JOIN dim_tanggal d
                    ON d.tanggal_key = f.tanggal_aktual_mulai_key

                JOIN dim_produk p
                    ON p.produk_key = f.produk_key

                JOIN dim_lokasi l
                    ON l.lokasi_key = f.lokasi_key

                LEFT JOIN dim_tanggal ds
                    ON ds.tanggal_key = f.tanggal_jadwal_mulai_key

                LEFT JOIN dim_tanggal de
                    ON de.tanggal_key = f.tanggal_jadwal_selesai_key

                LEFT JOIN dim_tanggal df
                    ON df.tanggal_key = f.tanggal_aktual_selesai_key
            ";

            $select = "
                SELECT
                    f.workorder_id,
                    f.operation_sequence,
                    d.tahun,
                    p.produk_id,
                    p.nama_produk,
                    l.lokasi_key,
                    l.nama_lokasi,
                    ds.tanggal AS tanggal_jadwal_mulai,
                    de.tanggal AS tanggal_jadwal_selesai,
                    d.tanggal AS tanggal_aktual_mulai,
                    df.tanggal AS tanggal_aktual_selesai,
                    f.jam_sumber_daya_aktual,
                    f.biaya_rencana,
                    f.biaya_aktual,
                    f.selisih_biaya,
                    f.durasi_aktual_hari,
                    f.selisih_jadwal_hari
            ";

            $order = "
                ORDER BY
                    d.tanggal DESC,
                    f.workorder_id DESC,
                    f.operation_sequence ASC
            ";


            if ($lokasi_key !== null) {

                $where[] = 'l.lokasi_key = :lokasi_key';
                $params['lokasi_key'] = $lokasi_key;

            }


            if ($cari !== '') {

                $where[] = "(
                    CAST(f.workorder_id AS TEXT) ILIKE :cari_workorder
                    OR p.nama_produk ILIKE :cari_produk
                    OR l.nama_lokasi ILIKE :cari_lokasi
                )";

                $params['cari_workorder'] = '%' . $cari . '%';
                $params['cari_produk'] = '%' . $cari . '%';
                $params['cari_lokasi'] = '%' . $cari . '%';

            }

        }


        // ==========================================
        // MEMBANGUN KONDISI WHERE
        // ==========================================

        $whereSql = '';

        if (!empty($where)) {

            $whereSql = ' WHERE ' . implode(' AND ', $where);

        }


        // ==========================================
        // MENGHITUNG JUMLAH DATA
        // ==========================================

        $countStmt = $pdo->prepare("
            SELECT COUNT(*)
            $from
            $whereSql
        ");

        $countStmt->execute($params);

        $total = (int) $countStmt->fetchColumn();


        // ==========================================
        // MENGAMBIL DATA EXPLORER
        // ==========================================

        $stmt = $pdo->prepare("
            $select
            $from
            $whereSql
            $order
            LIMIT :limit
            OFFSET :offset
        ");

        foreach ($params as $key => $value) {

            $stmt->bindValue(
                ':' . $key,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );

        }

        $stmt->bindValue(
            ':limit',
            (int) $limit,
            PDO::PARAM_INT
        );

        $stmt->bindValue(
            ':offset',
            (int) $offset,
            PDO::PARAM_INT
        );

        $stmt->execute();


        // ==========================================
        // MENGIRIM HASIL DATA EXPLORER
        // ==========================================

        echo json_encode([
            'success' => true,
            'jenis' => $jenis,

            'filter' => [
                'tahun' => $tahun,
                'produk_id' => $produk_id,
                'lokasi_key' => $lokasi_key,
                'alasan_scrap_key' => $alasan_scrap_key,
                'cari' => $cari
            ],

            'pagination' => [
                'limit' => $limit,
                'offset' => $offset,
                'total' => $total
            ],

            'data' => $stmt->fetchAll()
        ]);

        exit;
    }


    // ==========================================
    // 9. KPI KESELURUHAN
    // URL: api.php
    // ==========================================

    if ($q === 'dashboard') {

        $stmt = $pdo->query("
            SELECT
                COUNT(*) AS total_work_order,
                COALESCE(SUM(orderqty), 0) AS total_order,
                COALESCE(SUM(stockedqty), 0) AS total_stok,
                COALESCE(SUM(scrappedqty), 0) AS total_scrap,
                COALESCE(
                    ROUND(AVG(lama_produksi_hari), 2),
                    0
                ) AS rata_durasi
            FROM fact_produksi
        ");

        echo json_encode([
            'success' => true,
            'data' => $stmt->fetch()
        ]);

        exit;
    }


    // ==========================================
    // JIKA PARAMETER TIDAK DIKENAL
    // ==========================================

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Parameter API tidak dikenal.'
    ]);


} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Gagal mengambil data dari database.'
    ]);

}
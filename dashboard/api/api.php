<?php
header('Content-Type: application/json; charset=utf-8');

require_once 'config.php';

// ===== HELPER DASHBOARD =====
function jsonOut($d) { echo json_encode(['success' => true, 'data' => $d]); exit; }
function jsonGagal($m, $c = 400) { http_response_code($c); echo json_encode(['success' => false, 'message' => $m]); exit; }
function teksParam($k) { $v = isset($_GET[$k]) ? trim((string)$_GET[$k]) : ''; return ($v === '' || mb_strlen($v) > 60) ? null : $v; }
function tahunParam() {
    $t = filter_input(INPUT_GET, 'tahun', FILTER_VALIDATE_INT);
    if (!$t || $t < 1900 || $t > 2100) jsonGagal('Tahun tidak valid.');
    return $t;
}
function angka($v) { return $v === null ? null : (float)$v; }
function jalankan(PDO $pdo, $sql, array $p) { $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC); }

// Tahun terakhir yang bulannya belum penuh dianggap parsial
function periodeData(PDO $pdo, $tahun) {
    $r = jalankan($pdo, "SELECT MIN(d.bulan) AS b1, MAX(d.bulan) AS b2 FROM fact_produksi f
        JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_mulai_key WHERE d.tahun = :t", ['t' => $tahun])[0];
    $mx = (int)$pdo->query("SELECT MAX(d.tahun) FROM fact_produksi f
        JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_mulai_key")->fetchColumn();
    $b1 = (int)($r['b1'] ?: 1); $b2 = (int)($r['b2'] ?: 12);
    return ['parsial' => ($tahun === $mx && $b2 < 12), 'bulan_awal' => $b1, 'bulan_akhir' => $b2];
}
// Alias wajib di query: d = dim_tanggal, p = dim_produk, l = dim_lokasi
function saring(array $f, $pakaiLokasi = false) {
    $w = ['d.tahun = :tahun']; $p = ['tahun' => $f['tahun']];
    if (!empty($f['b1'])) { $w[] = 'd.bulan BETWEEN :b1 AND :b2'; $p['b1'] = $f['b1']; $p['b2'] = $f['b2']; }
    if ($f['kategori'] !== null) { $w[] = 'p.kategori = :kategori'; $p['kategori'] = $f['kategori']; }
    if ($pakaiLokasi && $f['lokasi'] !== null) { $w[] = 'l.nama_lokasi = :lokasi'; $p['lokasi'] = $f['lokasi']; }
    return [implode(' AND ', $w), $p];
}
// [filter tahun ini, filter tahun lalu (bulan yang sama kalau parsial), periode]
function konteks(PDO $pdo) {
    $tahun = tahunParam(); $per = periodeData($pdo, $tahun);
    $f = ['tahun' => $tahun, 'kategori' => teksParam('kategori'), 'lokasi' => teksParam('lokasi'), 'b1' => null, 'b2' => null];
    $l = $f; $l['tahun'] = $tahun - 1;
    if ($per['parsial']) { $l['b1'] = $per['bulan_awal']; $l['b2'] = $per['bulan_akhir']; }
    return [$f, $l, $per];
}
function kpiProduksi(PDO $pdo, array $f) {
    [$w, $p] = saring($f);
    $r = jalankan($pdo, "SELECT COUNT(*) AS n, COALESCE(SUM(f.orderqty),0) AS total_order,
            COALESCE(SUM(f.stockedqty),0) AS total_stok, COALESCE(SUM(f.scrappedqty),0) AS total_scrap,
            AVG(f.lama_produksi_hari) AS rata_durasi
        FROM fact_produksi f
        JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_mulai_key
        JOIN dim_produk p ON p.produk_key = f.produk_key
        WHERE $w", $p)[0];
    if ((int)$r['n'] === 0) return null;
    return ['total_order' => (int)$r['total_order'], 'total_stok' => (int)$r['total_stok'],
            'total_scrap' => (int)$r['total_scrap'], 'rata_durasi' => angka($r['rata_durasi']) ?? 0];
}
function kpiScrap(PDO $pdo, array $f) {
    [$w, $p] = saring($f);
    $r = jalankan($pdo, "SELECT COUNT(*) AS n, COALESCE(SUM(f.scrappedqty),0) AS total_scrap,
            COUNT(*) FILTER (WHERE f.scrappedqty > 0) AS wo_scrap
        FROM fact_produksi f
        JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_mulai_key
        JOIN dim_produk p ON p.produk_key = f.produk_key
        WHERE $w", $p)[0];
    if ((int)$r['n'] === 0) return null;
    return ['total_scrap' => (int)$r['total_scrap'], 'wo_scrap' => (int)$r['wo_scrap']];
}
function kpiTahap(PDO $pdo, array $f) {
    [$w, $p] = saring($f, true);
    $r = jalankan($pdo, "SELECT COUNT(*) AS n, AVG(t.selisih_jadwal_hari) AS rata_selisih_jadwal,
            COALESCE(SUM(t.biaya_rencana),0) AS biaya_rencana, COALESCE(SUM(t.biaya_aktual),0) AS biaya_aktual
        FROM fact_produksi_tahap t
        JOIN dim_tanggal d ON d.tanggal_key = t.tanggal_aktual_mulai_key
        JOIN dim_produk p ON p.produk_key = t.produk_key
        JOIN dim_lokasi l ON l.lokasi_key = t.lokasi_key
        WHERE $w", $p)[0];
    if ((int)$r['n'] === 0) return null;
    return ['rata_selisih_jadwal' => angka($r['rata_selisih_jadwal']) ?? 0,
            'biaya_rencana' => (float)$r['biaya_rencana'], 'biaya_aktual' => (float)$r['biaya_aktual']];
}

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
            WHERE d.tahun > 0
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

        // ===== ENDPOINT DASHBOARD =====
    if ($q === 'kategori') {
        $r = jalankan($pdo, "SELECT DISTINCT p.kategori FROM fact_produksi f
            JOIN dim_produk p ON p.produk_key = f.produk_key WHERE p.produk_key > 0 ORDER BY 1", []);
        jsonOut(array_column($r, 'kategori'));
    }
    if ($q === 'lokasi_daftar') {
        $r = jalankan($pdo, "SELECT DISTINCT l.nama_lokasi FROM fact_produksi_tahap t
            JOIN dim_lokasi l ON l.lokasi_key = t.lokasi_key WHERE l.lokasi_key > 0 ORDER BY 1", []);
        jsonOut(array_column($r, 'nama_lokasi'));
    }

    // ---- Tab 1: Ringkasan ----
    if ($q === 'kpi_ringkasan') {
        [$f, $l, $per] = konteks($pdo);
        $nol = ['total_order' => 0, 'total_stok' => 0, 'total_scrap' => 0, 'rata_durasi' => 0];
        jsonOut(['periode' => $per, 'sekarang' => kpiProduksi($pdo, $f) ?? $nol, 'tahun_lalu' => kpiProduksi($pdo, $l)]);
    }
    if ($q === 'tren_bulan') {   // P1
        [$f] = konteks($pdo); [$w, $p] = saring($f);
        $r = jalankan($pdo, "SELECT d.bulan, SUM(f.orderqty) AS total_order, SUM(f.stockedqty) AS total_stok
            FROM fact_produksi f
            JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_mulai_key
            JOIN dim_produk p ON p.produk_key = f.produk_key
            WHERE $w GROUP BY d.bulan ORDER BY d.bulan", $p);
        jsonOut(array_map(fn($x) => ['bulan' => (int)$x['bulan'], 'total_order' => (int)$x['total_order'], 'total_stok' => (int)$x['total_stok']], $r));
    }
    if ($q === 'tren_kuartal') { // P5: semua tahun, hanya filter kategori
        $kat = teksParam('kategori');
        $w = 'd.tahun > 0'; $p = [];
        if ($kat !== null) { $w .= ' AND p.kategori = :kategori'; $p['kategori'] = $kat; }
        $r = jalankan($pdo, "SELECT d.tahun, d.kuartal, SUM(f.orderqty) AS total_order, SUM(f.scrappedqty) AS total_scrap
            FROM fact_produksi f
            JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_mulai_key
            JOIN dim_produk p ON p.produk_key = f.produk_key
            WHERE $w GROUP BY d.tahun, d.kuartal ORDER BY d.tahun, d.kuartal", $p);
        jsonOut(array_map(fn($x) => ['tahun' => (int)$x['tahun'], 'kuartal' => (int)$x['kuartal'],
            'total_order' => (int)$x['total_order'], 'total_scrap' => (int)$x['total_scrap']], $r));
    }
    if ($q === 'durasi_kategori') { // P4: semua kategori tetap tampil, filter kategori diabaikan
        [$f] = konteks($pdo); $f['kategori'] = null; [$w, $p] = saring($f);
        $r = jalankan($pdo, "SELECT p.kategori, AVG(f.lama_produksi_hari) AS rata_durasi
            FROM fact_produksi f
            JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_mulai_key
            JOIN dim_produk p ON p.produk_key = f.produk_key
            WHERE $w AND f.lama_produksi_hari IS NOT NULL
            GROUP BY p.kategori ORDER BY rata_durasi DESC", $p);
        jsonOut(array_map(fn($x) => ['kategori' => $x['kategori'], 'rata_durasi' => (float)$x['rata_durasi']], $r));
    }

    // ---- Tab 2: Analisis Scrap ----
    if ($q === 'kpi_scrap') {
        [$f, $l, $per] = konteks($pdo); [$w, $p] = saring($f);
        $top = jalankan($pdo, "SELECT MAX(p.nama_produk) AS nama FROM fact_produksi f
            JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_mulai_key
            JOIN dim_produk p ON p.produk_key = f.produk_key
            WHERE $w AND f.scrappedqty > 0 GROUP BY p.produk_id ORDER BY SUM(f.scrappedqty) DESC LIMIT 1", $p);
        $kini = kpiScrap($pdo, $f) ?? ['total_scrap' => 0, 'wo_scrap' => 0];
        $kini['produk_top'] = $top ? $top[0]['nama'] : null;
        jsonOut(['periode' => $per, 'sekarang' => $kini, 'tahun_lalu' => kpiScrap($pdo, $l)]);
    }
    if ($q === 'scrap_produk') {    // P2
        [$f] = konteks($pdo); [$w, $p] = saring($f);
        $r = jalankan($pdo, "SELECT MAX(p.nama_produk) AS nama_produk, SUM(f.scrappedqty) AS jumlah_scrap
            FROM fact_produksi f
            JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_mulai_key
            JOIN dim_produk p ON p.produk_key = f.produk_key
            WHERE $w AND f.scrappedqty > 0
            GROUP BY p.produk_id ORDER BY jumlah_scrap DESC LIMIT 10", $p);
        jsonOut(array_map(fn($x) => ['nama_produk' => $x['nama_produk'], 'jumlah_scrap' => (int)$x['jumlah_scrap']], $r));
    }
    if ($q === 'scrap_alasan') {    // P3: tanpa key 0 dan -1
        [$f] = konteks($pdo); [$w, $p] = saring($f);
        $r = jalankan($pdo, "SELECT a.nama_alasan AS alasan, SUM(f.scrappedqty) AS jumlah_scrap
            FROM fact_produksi f
            JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_mulai_key
            JOIN dim_produk p ON p.produk_key = f.produk_key
            JOIN dim_alasan_scrap a ON a.alasan_scrap_key = f.alasan_scrap_key
            WHERE $w AND a.alasan_scrap_key > 0
            GROUP BY a.nama_alasan ORDER BY jumlah_scrap DESC", $p);
        jsonOut(array_map(fn($x) => ['alasan' => $x['alasan'], 'jumlah_scrap' => (int)$x['jumlah_scrap']], $r));
    }
    if ($q === 'scrap_alasan_produk') {  // P6: drill-down dari P3
        [$f] = konteks($pdo); [$w, $p] = saring($f);
        $alasan = teksParam('alasan');
        if ($alasan === null) jsonGagal('Alasan scrap wajib diisi.');
        $p['alasan'] = $alasan;
        $r = jalankan($pdo, "WITH per AS (
                SELECT p.produk_id, MAX(p.nama_produk) AS nama_produk, a.nama_alasan, SUM(f.scrappedqty) AS scrap
                FROM fact_produksi f
                JOIN dim_tanggal d ON d.tanggal_key = f.tanggal_mulai_key
                JOIN dim_produk p ON p.produk_key = f.produk_key
                JOIN dim_alasan_scrap a ON a.alasan_scrap_key = f.alasan_scrap_key
                WHERE $w AND a.alasan_scrap_key > 0
                GROUP BY p.produk_id, a.nama_alasan
            ), rk AS (
                SELECT per.*, SUM(scrap) OVER (PARTITION BY produk_id) AS total_produk,
                       RANK() OVER (PARTITION BY produk_id ORDER BY scrap DESC) AS rnk
                FROM per
            )
            SELECT nama_produk, scrap AS jumlah_scrap,
                   ROUND(scrap * 100.0 / NULLIF(total_produk, 0), 2) AS porsi_persen,
                   CASE WHEN rnk = 1 THEN 1 ELSE 0 END AS dominan
            FROM rk WHERE nama_alasan = :alasan AND scrap > 0
            ORDER BY scrap DESC LIMIT 10", $p);
        jsonOut(array_map(fn($x) => ['nama_produk' => $x['nama_produk'], 'jumlah_scrap' => (int)$x['jumlah_scrap'],
            'porsi_persen' => (float)$x['porsi_persen'], 'dominan' => (int)$x['dominan'] === 1], $r));
    }

    // ---- Tab 3: Tahapan Produksi (tahun = tahun tanggal aktual mulai) ----
    if ($q === 'kpi_tahap') {
        [$f, $l, $per] = konteks($pdo);
        $nol = ['rata_selisih_jadwal' => 0, 'biaya_rencana' => 0, 'biaya_aktual' => 0];
        jsonOut(['periode' => $per, 'sekarang' => kpiTahap($pdo, $f) ?? $nol, 'tahun_lalu' => kpiTahap($pdo, $l)]);
    }
    if ($q === 'lokasi_jadwal') {   // P7: semua lokasi tetap tampil, filter lokasi diabaikan
        [$f] = konteks($pdo); [$w, $p] = saring($f);
        $r = jalankan($pdo, "SELECT l.nama_lokasi, AVG(t.selisih_jadwal_hari) AS rata_selisih_jadwal
            FROM fact_produksi_tahap t
            JOIN dim_tanggal d ON d.tanggal_key = t.tanggal_aktual_mulai_key
            JOIN dim_produk p ON p.produk_key = t.produk_key
            JOIN dim_lokasi l ON l.lokasi_key = t.lokasi_key
            WHERE $w AND l.lokasi_key > 0 AND t.selisih_jadwal_hari IS NOT NULL
            GROUP BY l.nama_lokasi ORDER BY rata_selisih_jadwal DESC", $p);
        jsonOut(array_map(fn($x) => ['nama_lokasi' => $x['nama_lokasi'], 'rata_selisih_jadwal' => (float)$x['rata_selisih_jadwal']], $r));
    }
    if ($q === 'lokasi_biaya') {    // P8
        [$f] = konteks($pdo); [$w, $p] = saring($f);
        $r = jalankan($pdo, "SELECT l.nama_lokasi, SUM(t.biaya_rencana) AS biaya_rencana, SUM(t.biaya_aktual) AS biaya_aktual
            FROM fact_produksi_tahap t
            JOIN dim_tanggal d ON d.tanggal_key = t.tanggal_aktual_mulai_key
            JOIN dim_produk p ON p.produk_key = t.produk_key
            JOIN dim_lokasi l ON l.lokasi_key = t.lokasi_key
            WHERE $w AND l.lokasi_key > 0
            GROUP BY l.nama_lokasi ORDER BY SUM(t.biaya_aktual - t.biaya_rencana) DESC", $p);
        jsonOut(array_map(fn($x) => ['nama_lokasi' => $x['nama_lokasi'], 'biaya_rencana' => (float)$x['biaya_rencana'], 'biaya_aktual' => (float)$x['biaya_aktual']], $r));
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
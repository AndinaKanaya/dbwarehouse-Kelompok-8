<%@ page session="true" contentType="text/html; charset=UTF-8" pageEncoding="UTF-8" %>
<%@ taglib uri="http://java.sun.com/jstl/core" prefix="c" %>
<%-- Dibuat oleh buat_query.py dari queries.json. Jangan diedit langsung. --%>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>OLAP view Produksi Kelompok 8</title>
  <link rel="stylesheet" type="text/css" href="css/olap-view.css">
</head>
<body>
<header class="pv-header"><div class="wrap">
  <a class="pv-brand" href="./">OLAP view Produksi Kelompok 8</a>
  <%@ include file="/WEB-INF/nav.jspf" %>
</div></header>
<main class="wrap">
  <h1 class="pv-title">Telusuri cube sendiri</h1>
  <p class="pv-desc">Setiap query membuka tabel pivot dari cube <strong>Produksi</strong> dan <strong>Produksi Tahap</strong>.
    Tabel bisa di-drill, diputar, difilter, dan diekspor. Ada 10 query dalam 4 kelompok, mengikuti bagian di laman Analysis.</p>
  <section class="grup">
    <div class="grup-head"><h2>Waktu</h2><span class="badge">3 query</span></div>
    <div class="kartu-wrap">
      <a class="kartu" href="view.jsp?query=analisis_1">
        <h3>Produksi dan masuk stok tiap bulan</h3>
        <p>Pertanyaan 1a. Jumlah diproduksi dan masuk stok per bulan (tanggal mulai).</p>
        <span class="buka">Buka</span>
      </a>
      <a class="kartu" href="view.jsp?query=analisis_2">
        <h3>Bulan dengan produksi tertinggi</h3>
        <p>Pertanyaan 1b. Satu bulan dengan jumlah diproduksi terbesar.</p>
        <span class="buka">Buka</span>
      </a>
      <a class="kartu" href="view.jsp?query=analisis_6">
        <h3>Tren persentase scrap per kuartal</h3>
        <p>Pertanyaan 5. Persentase scrap tiap kuartal (jumlah scrap dibagi jumlah diproduksi).</p>
        <span class="buka">Buka</span>
      </a>
    </div>
  </section>

  <section class="grup">
    <div class="grup-head"><h2>Produk</h2><span class="badge">2 query</span></div>
    <div class="kartu-wrap">
      <a class="kartu" href="view.jsp?query=analisis_3">
        <h3>10 produk dengan scrap terbanyak</h3>
        <p>Pertanyaan 2. Produk yang menghasilkan scrap paling banyak.</p>
        <span class="buka">Buka</span>
      </a>
      <a class="kartu" href="view.jsp?query=analisis_5">
        <h3>Rata-rata lama produksi per kategori</h3>
        <p>Pertanyaan 4. Kategori dengan rata-rata lama produksi terlama (hanya work order yang sudah selesai).</p>
        <span class="buka">Buka</span>
      </a>
    </div>
  </section>

  <section class="grup">
    <div class="grup-head"><h2>Alasan Scrap</h2><span class="badge">2 query</span></div>
    <div class="kartu-wrap">
      <a class="kartu" href="view.jsp?query=analisis_4">
        <h3>Alasan scrap terbanyak</h3>
        <p>Pertanyaan 3. Alasan yang paling banyak membuang unit. Baris Tidak ada scrap dan Tidak diketahui dikeluarkan.</p>
        <span class="buka">Buka</span>
      </a>
      <a class="kartu" href="view.jsp?query=analisis_7">
        <h3>Alasan scrap dominan per produk per tahun</h3>
        <p>Pertanyaan 6. Untuk tiap produk dan tahun, satu alasan dengan jumlah scrap terbesar.</p>
        <span class="buka">Buka</span>
      </a>
    </div>
  </section>

  <section class="grup">
    <div class="grup-head"><h2>Lokasi</h2><span class="badge">3 query</span></div>
    <div class="kartu-wrap">
      <a class="kartu" href="view.jsp?query=analisis_8">
        <h3>Keterlambatan jadwal per lokasi kerja</h3>
        <p>Pertanyaan 7. Rata-rata selisih jadwal per lokasi; positif berarti terlambat dari jadwal selesai.</p>
        <span class="buka">Buka</span>
      </a>
      <a class="kartu" href="view.jsp?query=analisis_9">
        <h3>Selisih biaya aktual terhadap rencana per lokasi</h3>
        <p>Pertanyaan 8. Biaya rencana, biaya aktual, dan selisih biaya per lokasi; positif berarti melebihi rencana.</p>
        <span class="buka">Buka</span>
      </a>
      <a class="kartu" href="view.jsp?query=analisis_10">
        <h3>Durasi aktual dan persentase selisih biaya per lokasi</h3>
        <p>Tambahan di luar pertanyaan piagam. Rata-rata durasi aktual dan persentase selisih biaya per lokasi.</p>
        <span class="buka">Buka</span>
      </a>
    </div>
  </section>

  <section class="pv-card cara">
    <strong>Cara pakai singkat</strong>
    <ol>
      <li>Klik tanda + atau &minus; di judul baris atau kolom untuk drill down atau menutup kembali.</li>
      <li>Tombol <strong>kubus</strong> di toolbar membuka navigator: pindahkan dimensi ke baris, kolom, atau filter.</li>
      <li>Tombol <strong>tukar sumbu</strong> memutar tabel. Tombol <strong>grafik</strong> menampilkan chart dari tabel yang sama.</li>
      <li>Ikon <strong>Excel</strong> dan <strong>PDF</strong> mengekspor tampilan saat ini.</li>
    </ol>
  </section>
</main>
<footer class="pv-footer">Sumber: data warehouse kelompok, schema <code>/WEB-INF/queries/schema-produksi.xml</code>. Mondrian dan JPivot.</footer>
</body>
</html>

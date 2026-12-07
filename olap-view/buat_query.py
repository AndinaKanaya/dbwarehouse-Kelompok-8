#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
buat_query.py : membuat berkas laman OLAP view dari queries.json dan koneksi.json.

Pemakaian (jalankan dari folder olap-view):
    python buat_query.py --tujuan C:/xampp/tomcat/webapps/olap-kelompok-8
    python buat_query.py --tujuan ... --daftar queries-eksplorasi.json   (daftar lain)

Yang dibuat atau disalin ke folder tujuan (webapp Tomcat yang sudah terekstrak):
    index.jsp                              daftar query (kartu per kelompok)
    view.jsp, css/olap-view.css            disalin dari folder ini
    WEB-INF/nav.jspf                       sidebar navigasi tiga laman (gaya Dashboard dan Analysis)
    WEB-INF/queries/<id>.jsp               satu berkas per query (memuat password: JANGAN di-commit)
    WEB-INF/queries/<nama_skema>           salinan dari olap/schema.xml (bawaan: schema-produksi.xml)

Hanya memakai pustaka standar Python 3. Aman dijalankan berulang.
"""
import argparse
import html
import json
import re
import shutil
import sys
from pathlib import Path
from urllib.parse import quote

FOLDER = Path(__file__).resolve().parent
ID_OK = re.compile(r"^[a-z0-9_]+$")
WAJIB_KONEKSI = ["judul_situs", "skema", "url_dashboard", "url_analysis"]
WAJIB_DB = ["host", "port", "database", "user", "password"]   # tidak perlu bila atribut_koneksi diisi
WAJIB_QUERY = ["id", "grup", "judul", "deskripsi", "bagian", "mdx"]
PENANDA = "dibuat oleh buat_query.py"
MANIFEST = ".dibuat-buat_query.txt"

TEMPLATE_QUERY = """<%@ page session="true" contentType="text/html; charset=UTF-8" pageEncoding="UTF-8" %>
<%@ taglib uri="http://www.tonbeller.com/jpivot" prefix="jp" %>
<%@ taglib uri="http://java.sun.com/jstl/core" prefix="c" %>
<%-- Dibuat oleh buat_query.py dari queries.json. Jangan diedit langsung. --%>
@@PEMBUKA@@
<jp:mondrianQuery id="query01"
  @@ATRIBUT@@
  catalogUri="/WEB-INF/queries/@@SKEMA@@">
@@MDX@@
</jp:mondrianQuery>

<c:set var="title01" scope="session">@@JUDUL@@</c:set>
<c:set var="desc01" scope="session">@@DESKRIPSI@@</c:set>
<c:set var="bagian01" scope="session">@@BAGIAN@@</c:set>
<c:set var="bagianNama01" scope="session">@@BAGIANNAMA@@</c:set>
"""

TEMPLATE_NAV = """<%-- Dibuat oleh buat_query.py dari koneksi.json. Jangan diedit langsung. --%>
<c:set var="analysisUrl" value="@@ANALYSIS@@"/>
<div id="appnav">
  <div class="navin">
    <a class="brand" href="@@DASHBOARD@@">@@SITUS@@<small>@@KELOMPOK@@</small></a>
    <nav aria-label="Laman">
      <a href="@@DASHBOARD@@">Dashboard</a>
      <a href="@@ANALYSIS@@">Analysis</a>
      <a href="./" aria-current="page">OLAP view</a>
    </nav>
  </div>
</div>
"""

TEMPLATE_INDEX = """<%@ page session="true" contentType="text/html; charset=UTF-8" pageEncoding="UTF-8" %>
<%@ taglib uri="http://java.sun.com/jstl/core" prefix="c" %>
<%-- Dibuat oleh buat_query.py dari queries.json. Jangan diedit langsung. --%>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>OLAP View - @@SITUS@@</title>
  <link rel="stylesheet" type="text/css" href="css/olap-view.css">
</head>
<body>
<%@ include file="/WEB-INF/nav.jspf" %>
<main class="wrap">
  <div class="pv-head">
    <div>
      <div class="eyebrow">Business Intelligence / OLAP View</div>
      <h1 class="pv-title">Telusuri cube sendiri</h1>
      <p class="description">Setiap query membuka tabel pivot dari cube <strong>Produksi</strong> dan <strong>Produksi Tahap</strong>.
        Tabel bisa di-drill, diputar, difilter, dan diekspor. Ada @@JUMLAH@@ query dalam @@KELOMPOK_JML@@ kelompok, mengikuti bagian di laman Analysis.</p>
    </div>
  </div>
@@GRUP@@
  <section class="notes">
    <strong>Cara pakai singkat</strong>
    <ol>
      <li>Klik tanda + atau &minus; di judul baris atau kolom untuk drill down atau menutup kembali.</li>
      <li>Tombol <strong>kubus</strong> di toolbar membuka navigator: pindahkan dimensi ke baris, kolom, atau filter.</li>
      <li>Tombol <strong>tukar sumbu</strong> memutar tabel. Tombol <strong>grafik</strong> menampilkan chart dari tabel yang sama.</li>
      <li>Ikon <strong>Excel</strong> dan <strong>PDF</strong> mengekspor tampilan saat ini.</li>
    </ol>
  </section>
</main>
<footer class="foot">@@SITUS@@ &middot; OLAP View &middot; Mondrian dan JPivot</footer>
</body>
</html>
"""


def gagal(pesan):
    sys.exit("[GAGAL] " + pesan)


def baca_json(nama):
    jalur = FOLDER / nama
    if not jalur.exists():
        gagal("Berkas tidak ditemukan: %s" % jalur)
    try:
        with open(jalur, encoding="utf-8") as f:
            return json.load(f)
    except json.JSONDecodeError as e:
        gagal("%s bukan JSON yang valid: %s" % (nama, e))


def periksa(koneksi, daftar):
    for k in WAJIB_KONEKSI:
        if k not in koneksi:
            gagal("koneksi.json kekurangan isian '%s'." % k)
    if not koneksi.get("atribut_koneksi"):
        for k in WAJIB_DB:
            if k not in koneksi:
                gagal("koneksi.json kekurangan isian '%s' (atau isi 'atribut_koneksi')." % k)
    elif "catalogUri" in koneksi["atribut_koneksi"]:
        gagal("'atribut_koneksi' jangan memuat catalogUri; skrip menambahkannya sendiri.")
    if not daftar:
        gagal("queries.json tidak berisi query.")
    ids = set()
    for no, q in enumerate(daftar, 1):
        for k in WAJIB_QUERY:
            if k not in q:
                gagal("Query nomor %d di queries.json kekurangan isian '%s'." % (no, k))
        if not ID_OK.match(q["id"]):
            gagal("id '%s' hanya boleh huruf kecil, angka, dan garis bawah." % q["id"])
        if q["id"] in ids:
            gagal("id '%s' dipakai dua kali." % q["id"])
        ids.add(q["id"])
        if not ID_OK.match(q["bagian"]):
            gagal("bagian '%s' (anchor di laman Analysis) hanya boleh huruf kecil, angka, dan garis bawah." % q["bagian"])


def mdx_teks(mdx):
    return "\n".join(mdx).strip() if isinstance(mdx, list) else str(mdx).strip()


def tulis(jalur, isi):
    jalur.parent.mkdir(parents=True, exist_ok=True)
    jalur.write_text(isi, encoding="utf-8", newline="\n")


def buat_index(koneksi, daftar):
    urutan = []
    for q in daftar:
        if q["grup"] not in urutan:
            urutan.append(q["grup"])
    bagian = []
    for g in urutan:
        isi = [q for q in daftar if q["grup"] == g]
        kartu = []
        for q in isi:
            kartu.append(
                '      <a class="kartu" href="view.jsp?query=%s">\n'
                '        <h3>%s</h3>\n        <p>%s</p>\n        <span class="buka">Buka</span>\n      </a>'
                % (q["id"], html.escape(q["judul"]), html.escape(q["deskripsi"])))
        bagian.append(
            '  <section class="grup">\n'
            '    <div class="grup-head"><h2>%s</h2><span class="badge">%d query</span></div>\n'
            '    <div class="kartu-wrap">\n%s\n    </div>\n  </section>\n'
            % (html.escape(g), len(isi), "\n".join(kartu)))
    teks = TEMPLATE_INDEX
    teks = teks.replace("@@SITUS@@", html.escape(koneksi["judul_situs"]))
    teks = teks.replace("@@JUMLAH@@", str(len(daftar)))
    teks = teks.replace("@@KELOMPOK_JML@@", str(len(urutan)))
    teks = teks.replace("@@GRUP@@", "\n".join(bagian))
    return teks


def periksa_berkas_sumber():
    """Pastikan semua berkas paket ada, supaya tidak ada yang setengah tertulis di folder Tomcat."""
    perlu = [FOLDER / "view.jsp", FOLDER / "css" / "olap-view.css"]
    hilang = [str(j.relative_to(FOLDER)) for j in perlu if not j.exists()]
    if hilang:
        gagal("Berkas paket belum ada di folder %s: %s. "
              "Salin dari paket olap-view (view.jsp dan folder css), lalu jalankan ulang. "
              "Belum ada yang ditulis ke folder tujuan." % (FOLDER, ", ".join(hilang)))


def terapkan(tujuan, koneksi, daftar):
    periksa_berkas_sumber()
    tujuan = Path(tujuan)
    if not (tujuan / "WEB-INF").is_dir():
        gagal("%s bukan folder webapp (tidak ada WEB-INF). Pastikan olap.war sudah terekstrak di webapps." % tujuan)
    folder_q = tujuan / "WEB-INF" / "queries"
    folder_q.mkdir(parents=True, exist_ok=True)

    skema = (FOLDER / koneksi["skema"]).resolve()
    if not skema.exists():
        gagal("Berkas skema tidak ditemukan: %s (periksa isian 'skema' di koneksi.json)" % skema)
    nama_skema = koneksi.get("nama_skema", "schema-produksi.xml")
    shutil.copyfile(skema, folder_q / nama_skema)

    if koneksi.get("atribut_koneksi"):
        atribut = koneksi["atribut_koneksi"].strip()   # disalin dari halaman yang sudah berjalan
    else:
        url = "jdbc:postgresql://%s:%s/%s?user=%s&password=%s" % (
            koneksi["host"], koneksi["port"], koneksi["database"],
            quote(str(koneksi["user"]), safe=""), quote(str(koneksi["password"]), safe=""))
        atribut = 'jdbcDriver="org.postgresql.Driver"\n  jdbcUrl="%s"' % url
    pembuka = koneksi.get("pembuka_jsp", "").strip()
    pembuka = ("\n" + pembuka + "\n") if pembuka else ""

    manifest = folder_q / MANIFEST
    lama = set(manifest.read_text(encoding="utf-8").split()) if manifest.exists() else set()
    baru = set()
    for q in daftar:
        isi = (TEMPLATE_QUERY.replace("@@PEMBUKA@@", pembuka)
               .replace("@@ATRIBUT@@", atribut)
               .replace("@@SKEMA@@", nama_skema)
               .replace("@@MDX@@", mdx_teks(q["mdx"]))
               .replace("@@JUDUL@@", q["judul"])
               .replace("@@DESKRIPSI@@", q["deskripsi"])
               .replace("@@BAGIAN@@", q["bagian"])
               .replace("@@BAGIANNAMA@@", q.get("bagian_nama", q["bagian"])))
        tulis(folder_q / (q["id"] + ".jsp"), isi)
        baru.add(q["id"] + ".jsp")
    for nama in lama - baru:   # hanya hapus berkas yang dulu dibuat skrip ini
        (folder_q / nama).unlink(missing_ok=True)
    manifest.write_text("\n".join(sorted(baru)) + "\n", encoding="utf-8")

    nav = (TEMPLATE_NAV.replace("@@ANALYSIS@@", html.escape(koneksi["url_analysis"], quote=True))
           .replace("@@DASHBOARD@@", html.escape(koneksi["url_dashboard"], quote=True))
           .replace("@@SITUS@@", html.escape(koneksi["judul_situs"]))
           .replace("@@KELOMPOK@@", html.escape(koneksi.get("kelompok", ""))))
    tulis(tujuan / "WEB-INF" / "nav.jspf", nav)

    indeks = tujuan / "index.jsp"
    asli = tujuan / "index.jsp.asli"
    if indeks.exists() and not asli.exists() and PENANDA not in indeks.read_text(encoding="utf-8", errors="ignore").lower():
        shutil.copyfile(indeks, asli)   # simpan index bawaan war sekali saja
    tulis(indeks, buat_index(koneksi, daftar))

    shutil.copyfile(FOLDER / "view.jsp", tujuan / "view.jsp")
    (tujuan / "css").mkdir(exist_ok=True)
    shutil.copyfile(FOLDER / "css" / "olap-view.css", tujuan / "css" / "olap-view.css")

    kelompok = len({q["grup"] for q in daftar})
    print("[OK] %d query dalam %d kelompok ditulis ke %s" % (len(daftar), kelompok, tujuan))
    print("     Buka: view.jsp?query=<id>. Restart Tomcat hanya perlu bila web.xml atau driver berubah.")


def main():
    ap = argparse.ArgumentParser(description="Membuat berkas laman OLAP view.")
    ap.add_argument("--tujuan", required=True, help="folder webapp Tomcat, misalnya C:/xampp/tomcat/webapps/olap-kelompok-8")
    ap.add_argument("--daftar", default="queries.json", help="berkas daftar query (bawaan: queries.json)")
    arg = ap.parse_args()
    koneksi = baca_json("koneksi.json")
    data = baca_json(arg.daftar)
    daftar = data["queries"] if isinstance(data, dict) else data
    periksa(koneksi, daftar)
    terapkan(arg.tujuan, koneksi, daftar)


if __name__ == "__main__":
    main()

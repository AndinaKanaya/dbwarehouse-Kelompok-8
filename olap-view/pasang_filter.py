#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
pasang_filter.py : mendaftarkan view.jsp ke filter JPivot di WEB-INF/web.xml.

web.xml bawaan mondrian.war hanya memasang filter JPivot untuk /testpage.jsp.
Tanpa langkah ini, view.jsp gagal dengan EmptyThreadLocalStackException.

Cara kerja: setiap <filter-mapping> yang memetakan /testpage.jsp disalin sekali
untuk /view.jsp (urutan filter dijaga). web.xml asli disimpan sebagai web.xml.asli.

Pemakaian:
    python pasang_filter.py C:/xampp/tomcat/webapps/olap-kelompok-8
    python pasang_filter.py <folder-webapp> --sumber /analisis-1.jsp   (bila /testpage.jsp tidak ada di web.xml)
Aman dijalankan berulang. Restart Tomcat setelahnya.
"""
import argparse
import re
import shutil
import sys
from pathlib import Path


def nama_filter(blok):
    m = re.search(r"<filter-name>\s*(.*?)\s*</filter-name>", blok, re.S)
    return m.group(1) if m else None


def pola_url(blok):
    return re.findall(r"<url-pattern>\s*(.*?)\s*</url-pattern>", blok, re.S)


def main():
    ap = argparse.ArgumentParser(description="Mendaftarkan /view.jsp ke filter JPivot di web.xml.")
    ap.add_argument("webapp", help="folder webapp, misalnya C:/xampp/tomcat/webapps/olap-kelompok-8")
    ap.add_argument("--sumber", default="/testpage.jsp", help="halaman JPivot yang sudah terdaftar (bawaan: /testpage.jsp)")
    arg = ap.parse_args()
    web = Path(arg.webapp) / "WEB-INF" / "web.xml"
    if not web.exists():
        sys.exit("[GAGAL] web.xml tidak ditemukan: %s" % web)
    teks = web.read_text(encoding="utf-8")
    blok = re.compile(r"<filter-mapping>.*?</filter-mapping>", re.S)
    semua = list(blok.finditer(teks))

    sudah = {nama_filter(m.group(0)) for m in semua if "/view.jsp" in pola_url(m.group(0))}
    sumber = [m for m in semua if arg.sumber in pola_url(m.group(0))]
    if not sumber:
        sys.exit("[GAGAL] Tidak ada <filter-mapping> untuk %s di web.xml. "
                 "Coba --sumber dengan halaman JPivot lain yang sudah jalan (misalnya /analisis-1.jsp), "
                 "atau kirim bagian <filter-mapping> web.xml-mu untuk diperiksa." % arg.sumber)

    hasil, akhir, tambah = [], 0, 0
    for m in semua:
        hasil.append(teks[akhir:m.end()])
        akhir = m.end()
        b = m.group(0)
        if arg.sumber in pola_url(b) and nama_filter(b) not in sudah:
            salinan = re.sub(r"\s*<url-pattern>.*?</url-pattern>", "", b, flags=re.S)
            salinan = re.sub(r"(</filter-name>)", r"\1\n    <url-pattern>/view.jsp</url-pattern>", salinan, count=1)
            hasil.append("\n\n  " + salinan)
            sudah.add(nama_filter(b))
            tambah += 1
    hasil.append(teks[akhir:])

    if tambah == 0:
        print("[OK] view.jsp sudah terdaftar di semua filter. Tidak ada yang diubah.")
        return
    asli = web.with_name("web.xml.asli")
    if not asli.exists():
        shutil.copyfile(web, asli)
    web.write_text("".join(hasil), encoding="utf-8", newline="\n")
    print("[OK] %d filter-mapping untuk /view.jsp ditambahkan. Cadangan: %s" % (tambah, asli.name))
    print("     Restart Tomcat agar berlaku.")


if __name__ == "__main__":
    main()

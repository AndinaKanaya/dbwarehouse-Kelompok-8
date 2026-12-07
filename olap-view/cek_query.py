#!/usr/bin/env python3
"""
cek_query.py  |  Menjalankan SQL pembanding setiap query di queries.json ke PostgreSQL,
lalu menulis hasil-yang-diharapkan.md dan hasil-yang-diharapkan.json.
"""
import argparse
import getpass
import glob
import json
import os
import re
import shutil
import subprocess
import sys
from urllib.parse import quote

DIR = os.path.dirname(os.path.abspath(__file__))


def baca_json(nama):
    path = os.path.join(DIR, nama)
    if not os.path.exists(path):
        sys.exit(f"[GAGAL] {nama} tidak ditemukan di {DIR}")
    with open(path, encoding="utf-8") as f:
        return json.load(f)


def baca_properties(path):
    props = {}
    if os.path.exists(path):
        with open(path, encoding="utf-8") as f:
            for line in f:
                line = line.strip()
                if line and not line.startswith("#") and "=" in line:
                    k, v = line.split("=", 1)
                    props[k.strip()] = v.strip()
    return props


def cari_psql():
    psql = shutil.which("psql")
    if psql:
        return psql
    kandidat = sorted(
        glob.glob(r"C:\Program Files\PostgreSQL\*\bin\psql.exe"),
        reverse=True,
    )
    if kandidat:
        return kandidat[0]
    sys.exit("[GAGAL] psql.exe tidak ditemukan di PATH maupun C:\\Program Files\\PostgreSQL.")


K = baca_json("koneksi.json")
Q = baca_json("queries.json")

# Ekstrak host, port, database, user, password dari atribut_koneksi & properties Tomcat
atribut = K.get("atribut_koneksi", "")
m_url = re.search(r"jdbc:postgresql://([^:/]+):(\d+)/([^\s\"']+)", atribut)
def_host = m_url.group(1) if m_url else K.get("host", "localhost")
def_port = m_url.group(2) if m_url else str(K.get("port", 5433))
def_db = m_url.group(3) if m_url else K.get("database", "dw_kelompok_8")

props = baca_properties(r"C:\xampp\tomcat\conf\olap-kelompok-8.properties")
m_user = re.search(r'jdbcUser="([^"]+)"', atribut)
m_pass = re.search(r'jdbcPassword="([^"]+)"', atribut)

raw_user = m_user.group(1) if m_user else K.get("user", "olap_ro")
raw_pass = m_pass.group(1) if m_pass else K.get("password", "")

def_user = props.get("jdbcUser", "olap_ro") if "<%" in raw_user else raw_user
def_pass = props.get("jdbcPassword", "") if "<%" in raw_pass else raw_pass

ap = argparse.ArgumentParser()
ap.add_argument("-H", "--host", default=def_host)
ap.add_argument("-P", "--port", default=def_port)
ap.add_argument("-d", "--database", default=def_db)
ap.add_argument("-u", "--user", default=def_user)
args = ap.parse_args()

password = def_pass or getpass.getpass(f"Kata sandi PostgreSQL untuk {args.user}: ")

conn_uri = (
    f"postgresql://{quote(args.user, safe='')}:{quote(password, safe='')}"
    f"@{args.host}:{args.port}/{quote(args.database, safe='')}"
)
psql_bin = cari_psql()

out = [
    "# Hasil yang diharapkan di OLAP view",
    "",
    "Dibuat oleh `cek_query.py` dari SQL pembanding di `queries.json`.",
    "Angka di tabel JPivot harus sama (format angka bisa berbeda). Ini tampilan awal, sebelum drill.",
    "",
]
hasil = {}

for q in Q["queries"]:
    if "sql" not in q or not str(q["sql"]).strip():
        print(f"[LEWAT] {q['id']}: belum memiliki kunci 'sql' di queries.json")
        continue

    cmd = [
        psql_bin,
        "-d", conn_uri,
        "-w",
        "-A",
        "-F", "\t",
        "-P", "footer=off",
        "-c", q["sql"],
    ]
    r = subprocess.run(
        cmd,
        stdin=subprocess.DEVNULL,
        capture_output=True,
        text=True,
        encoding="utf-8",
    )
    if r.returncode != 0:
        sys.exit(f"[GAGAL] {q['id']}: {r.stderr.strip()}")

    baris = [line.split("\t") for line in r.stdout.strip().splitlines() if line.strip()]
    if not baris:
        print(f"[KOSONG] {q['id']}: query tidak mengembalikan baris.")
        continue

    mdx_teks = "\n".join(q["mdx"]) if isinstance(q["mdx"], list) else str(q["mdx"])

    hasil[q["id"]] = baris
    out += [
        f"## {q['judul']} (`view.jsp?query={q['id']}`)",
        "",
        "```mdx",
        mdx_teks,
        "```",
        "",
        "| " + " | ".join(baris[0]) + " |",
        "|" + "---|" * len(baris[0]),
    ]
    for row in baris[1:]:
        out.append("| " + " | ".join("" if c == "NULL" else c for c in row) + " |")
    out.append("")

with open(os.path.join(DIR, "hasil-yang-diharapkan.md"), "w", encoding="utf-8") as f:
    f.write("\n".join(out))

with open(os.path.join(DIR, "hasil-yang-diharapkan.json"), "w", encoding="utf-8") as f:
    json.dump(hasil, f, ensure_ascii=False, indent=2)

print(f"Selesai: {len(hasil)} query diproses. Lihat hasil-yang-diharapkan.md")
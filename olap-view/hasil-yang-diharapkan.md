# Hasil yang diharapkan di OLAP view

Dibuat oleh `cek_query.py` dari SQL pembanding di `queries.json`.
Angka di tabel JPivot harus sama (format angka bisa berbeda). Ini tampilan awal, sebelum drill.

## Produksi dan masuk stok tiap bulan (`view.jsp?query=analisis_1`)

```mdx
SELECT {[Measures].[Jumlah Diproduksi], [Measures].[Jumlah Masuk Stok]} ON COLUMNS,
       NON EMPTY [Tanggal Mulai].[Bulan].Members ON ROWS
FROM [Produksi]
```

| Tahun | Bulan | Jumlah Diproduksi | Jumlah Masuk Stok |
|---|---|---|---|
| 2011 | Juni | 27836 | 27822 |
| 2011 | Juli | 61570 | 61436 |
| 2011 | Agustus | 46624 | 46499 |
| 2011 | September | 41536 | 41506 |
| 2011 | Oktober | 92250 | 92162 |
| 2011 | November | 71664 | 71599 |
| 2011 | Desember | 37614 | 37584 |
| 2012 | Januari | 77682 | 77357 |
| 2012 | Februari | 60018 | 59966 |
| 2012 | Maret | 45662 | 45546 |
| 2012 | April | 92220 | 91953 |
| 2012 | Mei | 69758 | 69560 |
| 2012 | Juni | 137667 | 137490 |
| 2012 | Juli | 194270 | 193829 |
| 2012 | Agustus | 150631 | 150110 |
| 2012 | September | 105938 | 105448 |
| 2012 | Oktober | 163176 | 163043 |
| 2012 | November | 124017 | 123850 |
| 2012 | Desember | 83311 | 83236 |
| 2013 | Januari | 220037 | 219661 |
| 2013 | Februari | 10692 | 10687 |
| 2013 | Maret | 110811 | 110706 |
| 2013 | April | 161583 | 161255 |
| 2013 | Mei | 116413 | 115876 |
| 2013 | Juni | 158860 | 158694 |
| 2013 | Juli | 233309 | 232624 |
| 2013 | Agustus | 235037 | 234834 |
| 2013 | September | 135942 | 134623 |
| 2013 | Oktober | 197847 | 197140 |
| 2013 | November | 213157 | 212384 |
| 2013 | Desember | 116275 | 115983 |
| 2014 | Januari | 168119 | 167831 |
| 2014 | Februari | 169168 | 168940 |
| 2014 | Maret | 149188 | 149070 |
| 2014 | April | 208099 | 207348 |
| 2014 | Mei | 216836 | 216514 |
| 2014 | Juni | 2904 | 2904 |

## Bulan dengan produksi tertinggi (`view.jsp?query=analisis_2`)

```mdx
SELECT {[Measures].[Jumlah Diproduksi], [Measures].[Jumlah Masuk Stok]} ON COLUMNS,
       TopCount([Tanggal Mulai].[Bulan].Members, 1, [Measures].[Jumlah Diproduksi]) ON ROWS
FROM [Produksi]
```

| Tahun | Bulan | Jumlah Diproduksi | Jumlah Masuk Stok |
|---|---|---|---|
| 2013 | Agustus | 235037 | 234834 |

## Tren persentase scrap per kuartal (`view.jsp?query=analisis_6`)

```mdx
SELECT {[Measures].[Persentase Scrap %]} ON COLUMNS,
       NON EMPTY [Tanggal Mulai].[Kuartal].Members ON ROWS
FROM [Produksi]
```

| Tahun | Kuartal | Jumlah Diproduksi | Jumlah Scrap | Persentase Scrap |
|---|---|---|---|---|
| 2011 | K2 | 27836 | 14 | 0.05% |
| 2011 | K3 | 149730 | 289 | 0.19% |
| 2011 | K4 | 201528 | 183 | 0.09% |
| 2012 | K1 | 183362 | 493 | 0.27% |
| 2012 | K2 | 299645 | 642 | 0.21% |
| 2012 | K3 | 450839 | 1452 | 0.32% |
| 2012 | K4 | 370504 | 375 | 0.10% |
| 2013 | K1 | 341540 | 486 | 0.14% |
| 2013 | K2 | 436856 | 1031 | 0.24% |
| 2013 | K3 | 604288 | 2207 | 0.37% |
| 2013 | K4 | 527279 | 1772 | 0.34% |
| 2014 | K1 | 486475 | 634 | 0.13% |
| 2014 | K2 | 427839 | 1073 | 0.25% |

## 10 produk dengan scrap terbanyak (`view.jsp?query=analisis_3`)

```mdx
SELECT {[Measures].[Jumlah Scrap]} ON COLUMNS,
       TopCount([Produk].[Produk].Members, 10, [Measures].[Jumlah Scrap]) ON ROWS
FROM [Produksi]
```

| Produk | Jumlah Scrap |
|---|---|
| Fork End | 1374 |
| Seat Stays | 1154 |
| BB Ball Bearing | 1031 |
| Blade | 736 |
| Fork Crown | 692 |
| Chain Stays | 585 |
| Down Tube | 571 |
| Stem | 422 |
| Head Tube | 348 |
| Seat Tube | 342 |

## Rata-rata lama produksi per kategori (`view.jsp?query=analisis_5`)

```mdx
SELECT {[Measures].[Rata-rata Lama Produksi]} ON COLUMNS,
       Order([Produk].[Kategori].Members, [Measures].[Rata-rata Lama Produksi], BDESC) ON ROWS
FROM [Produksi]
```

| Kategori | Rata-rata Lama Produksi (Hari) |
|---|---|
| Bikes | 15.55 |
| Components | 13.80 |
| Tanpa kategori | 11.08 |

## Alasan scrap terbanyak (`view.jsp?query=analisis_4`)

```mdx
SELECT {[Measures].[Jumlah Scrap], [Measures].[Jumlah Diproduksi]} ON COLUMNS,
       Order(Filter([Alasan Scrap].[Alasan Scrap].Members, NOT ([Alasan Scrap].CurrentMember.Name = "Tidak ada scrap") AND NOT ([Alasan Scrap].CurrentMember.Name = "Tidak diketahui")),
             [Measures].[Jumlah Scrap], BDESC) ON ROWS
FROM [Produksi]
```

| Alasan Scrap | Jumlah Scrap |
|---|---|
| Paint process failed | 1271 |
| Trim length too long | 981 |
| Thermoform temperature too low | 876 |
| Drill size too small | 826 |
| Wheel misaligned | 804 |
| Trim length too short | 763 |
| Drill pattern incorrect | 762 |
| Primer process failed | 743 |
| Seat assembly not as ordered | 692 |
| Gouge in metal | 575 |
| Drill size too large | 506 |
| Color incorrect | 491 |
| Brake assembly not as ordered | 459 |
| Thermoform temperature too high | 394 |
| Stress test failed | 306 |
| Handling damage | 202 |

## Alasan scrap dominan per produk per tahun (`view.jsp?query=analisis_7`)

```mdx
SELECT {[Measures].[Jumlah Scrap]} ON COLUMNS,
       Generate(
         NonEmptyCrossJoin([Tanggal Mulai].[Tahun].Members, [Produk].[Produk].Members),
         TopCount({[Tanggal Mulai].CurrentMember} * {[Produk].CurrentMember} *
                  Filter([Alasan Scrap].[Alasan Scrap].Members, NOT ([Alasan Scrap].CurrentMember.Name = "Tidak ada scrap") AND NOT ([Alasan Scrap].CurrentMember.Name = "Tidak diketahui")),
                  1, [Measures].[Jumlah Scrap])) ON ROWS
FROM [Produksi]
```

| Tahun | Produk | Alasan Dominan | Jumlah Scrap |
|---|---|---|---|
| 2011 | BB Ball Bearing | Thermoform temperature too low | 6 |
| 2011 | Chain Stays | Wheel misaligned | 41 |
| 2011 | Down Tube | Primer process failed | 42 |
| 2011 | Front Derailleur | Handling damage | 21 |
| 2011 | Head Tube | Brake assembly not as ordered | 26 |
| 2011 | HL Bottom Bracket | Trim length too short | 14 |
| 2011 | HL Fork | Stress test failed | 12 |
| 2011 | HL Hub | Seat assembly not as ordered | 42 |
| 2011 | HL Mountain Frame - Black, 44 | Drill pattern incorrect | 1 |
| 2011 | HL Mountain Frame - Silver, 42 | Color incorrect | 2 |
| 2011 | HL Mountain Handlebars | Drill size too small | 5 |
| 2011 | HL Mountain Seat Assembly | Brake assembly not as ordered | 6 |
| 2011 | HL Road Rear Wheel | Drill size too large | 3 |
| 2011 | LL Bottom Bracket | Primer process failed | 7 |
| 2011 | LL Fork | Color incorrect | 10 |
| 2011 | LL Road Frame - Black, 58 | Wheel misaligned | 1 |
| 2011 | LL Road Frame - Red, 60 | Brake assembly not as ordered | 2 |
| 2011 | LL Road Rear Wheel | Drill size too large | 17 |
| 2011 | LL Road Seat Assembly | Brake assembly not as ordered | 12 |
| 2011 | ML Crankset | Trim length too short | 12 |
| 2011 | ML Headset | Thermoform temperature too high | 14 |
| 2011 | ML Road Frame - Red, 52 | Gouge in metal | 2 |
| 2011 | ML Road Frame - Red, 58 | Brake assembly not as ordered | 1 |
| 2011 | ML Road Front Wheel | Drill size too large | 5 |
| 2011 | ML Road Handlebars | Thermoform temperature too low | 3 |
| 2011 | ML Road Seat Assembly | Handling damage | 1 |
| 2011 | Mountain-100 Black, 38 | Trim length too long | 1 |
| 2011 | Mountain-100 Black, 44 | Trim length too long | 2 |
| 2011 | Mountain-100 Silver, 42 | Thermoform temperature too low | 2 |
| 2011 | Mountain End Caps | Seat assembly not as ordered | 7 |
| 2011 | Road-650 Black, 52 | Thermoform temperature too low | 1 |
| 2011 | Road-650 Black, 62 | Thermoform temperature too high | 1 |
| 2011 | Road-650 Red, 44 | Stress test failed | 1 |
| 2011 | Road-650 Red, 60 | Stress test failed | 2 |
| 2011 | Seat Stays | Paint process failed | 2 |
| 2011 | Steerer | Seat assembly not as ordered | 65 |
| 2011 | Top Tube | Primer process failed | 32 |
| 2012 | BB Ball Bearing | Wheel misaligned | 10 |
| 2012 | Blade | Seat assembly not as ordered | 297 |
| 2012 | Chain Stays | Drill size too small | 202 |
| 2012 | Fork Crown | Trim length too short | 123 |
| 2012 | Fork End | Trim length too short | 239 |
| 2012 | Front Derailleur | Trim length too long | 40 |
| 2012 | Head Tube | Drill size too small | 126 |
| 2012 | HL Bottom Bracket | Drill size too large | 20 |
| 2012 | HL Mountain Frame - Black, 46 | Thermoform temperature too high | 2 |
| 2012 | HL Mountain Frame - Silver, 38 | Brake assembly not as ordered | 2 |
| 2012 | HL Mountain Frame - Silver, 42 | Thermoform temperature too high | 2 |
| 2012 | HL Mountain Frame - Silver, 44 | Gouge in metal | 1 |
| 2012 | HL Mountain Frame - Silver, 46 | Wheel misaligned | 3 |
| 2012 | HL Mountain Front Wheel | Drill size too large | 14 |
| 2012 | HL Mountain Handlebars | Seat assembly not as ordered | 16 |
| 2012 | HL Road Frame - Black, 48 | Brake assembly not as ordered | 1 |
| 2012 | HL Road Frame - Black, 58 | Thermoform temperature too low | 1 |
| 2012 | HL Road Frame - Red, 44 | Thermoform temperature too low | 1 |
| 2012 | HL Road Front Wheel | Paint process failed | 12 |
| 2012 | HL Road Handlebars | Primer process failed | 10 |
| 2012 | HL Road Rear Wheel | Trim length too short | 10 |
| 2012 | LL Bottom Bracket | Brake assembly not as ordered | 30 |
| 2012 | LL Fork | Paint process failed | 54 |
| 2012 | LL Mountain Front Wheel | Primer process failed | 2 |
| 2012 | LL Road Frame - Black, 44 | Trim length too short | 2 |
| 2012 | LL Road Frame - Black, 52 | Brake assembly not as ordered | 2 |
| 2012 | LL Road Frame - Black, 58 | Wheel misaligned | 2 |
| 2012 | LL Road Frame - Black, 60 | Trim length too long | 1 |
| 2012 | LL Road Frame - Red, 44 | Drill pattern incorrect | 2 |
| 2012 | LL Road Frame - Red, 48 | Handling damage | 3 |
| 2012 | LL Road Frame - Red, 52 | Brake assembly not as ordered | 1 |
| 2012 | LL Road Frame - Red, 60 | Drill size too small | 3 |
| 2012 | LL Road Frame - Red, 62 | Drill size too large | 3 |
| 2012 | LL Road Handlebars | Gouge in metal | 25 |
| 2012 | LL Road Rear Wheel | Drill pattern incorrect | 14 |
| 2012 | ML Crankset | Thermoform temperature too low | 73 |
| 2012 | ML Headset | Trim length too long | 3 |
| 2012 | ML Mountain Frame - Black, 44 | Stress test failed | 1 |
| 2012 | ML Mountain Frame - Black, 48 | Gouge in metal | 2 |
| 2012 | ML Mountain Front Wheel | Trim length too long | 32 |
| 2012 | ML Mountain Handlebars | Drill size too small | 7 |
| 2012 | ML Mountain Seat Assembly | Thermoform temperature too high | 5 |
| 2012 | ML Road Frame-W - Yellow, 38 | Trim length too long | 2 |
| 2012 | ML Road Frame-W - Yellow, 40 | Thermoform temperature too low | 1 |
| 2012 | ML Road Frame-W - Yellow, 48 | Thermoform temperature too high | 2 |
| 2012 | ML Road Frame - Red, 52 | Wheel misaligned | 3 |
| 2012 | ML Road Front Wheel | Seat assembly not as ordered | 6 |
| 2012 | ML Road Rear Wheel | Drill pattern incorrect | 11 |
| 2012 | ML Road Seat Assembly | Paint process failed | 7 |
| 2012 | Mountain-100 Black, 38 | Thermoform temperature too high | 1 |
| 2012 | Mountain-100 Black, 42 | Drill size too large | 2 |
| 2012 | Mountain-100 Black, 48 | Trim length too short | 1 |
| 2012 | Mountain-100 Silver, 38 | Stress test failed | 2 |
| 2012 | Mountain-100 Silver, 44 | Trim length too long | 1 |
| 2012 | Mountain-200 Black, 46 | Drill pattern incorrect | 1 |
| 2012 | Mountain-200 Silver, 38 | Gouge in metal | 2 |
| 2012 | Mountain-200 Silver, 42 | Drill size too small | 2 |
| 2012 | Mountain End Caps | Color incorrect | 42 |
| 2012 | Rear Derailleur | Stress test failed | 51 |
| 2012 | Road-150 Red, 56 | Stress test failed | 1 |
| 2012 | Road-250 Black, 48 | Drill size too small | 1 |
| 2012 | Road-250 Red, 44 | Drill size too large | 2 |
| 2012 | Road-250 Red, 48 | Paint process failed | 1 |
| 2012 | Road-450 Red, 44 | Color incorrect | 1 |
| 2012 | Road-450 Red, 52 | Thermoform temperature too high | 1 |
| 2012 | Road-550-W Yellow, 42 | Drill size too small | 1 |
| 2012 | Road-650 Black, 52 | Gouge in metal | 5 |
| 2012 | Road-650 Black, 58 | Gouge in metal | 2 |
| 2012 | Road-650 Black, 60 | Drill size too large | 2 |
| 2012 | Road-650 Red, 48 | Thermoform temperature too low | 1 |
| 2012 | Road-650 Red, 60 | Color incorrect | 4 |
| 2012 | Road-650 Red, 62 | Drill size too large | 3 |
| 2012 | Seat Stays | Primer process failed | 456 |
| 2012 | Steerer | Color incorrect | 90 |
| 2012 | Stem | Thermoform temperature too low | 72 |
| 2012 | Top Tube | Wheel misaligned | 70 |
| 2013 | BB Ball Bearing | Trim length too long | 678 |
| 2013 | Blade | Brake assembly not as ordered | 203 |
| 2013 | Chain Stays | Drill pattern incorrect | 242 |
| 2013 | Down Tube | Drill size too large | 135 |
| 2013 | Fork Crown | Paint process failed | 140 |
| 2013 | Fork End | Thermoform temperature too low | 273 |
| 2013 | Handlebar Tube | Thermoform temperature too high | 83 |
| 2013 | Head Tube | Drill size too large | 1 |
| 2013 | HL Bottom Bracket | Drill pattern incorrect | 30 |
| 2013 | HL Crankset | Drill size too small | 9 |
| 2013 | HL Fork | Brake assembly not as ordered | 26 |
| 2013 | HL Headset | Seat assembly not as ordered | 16 |
| 2013 | HL Hub | Wheel misaligned | 113 |
| 2013 | HL Mountain Frame - Black, 38 | Primer process failed | 4 |
| 2013 | HL Mountain Frame - Black, 42 | Primer process failed | 3 |
| 2013 | HL Mountain Frame - Black, 46 | Color incorrect | 2 |
| 2013 | HL Mountain Frame - Silver, 38 | Thermoform temperature too high | 1 |
| 2013 | HL Mountain Frame - Silver, 42 | Color incorrect | 2 |
| 2013 | HL Mountain Frame - Silver, 46 | Stress test failed | 1 |
| 2013 | HL Mountain Handlebars | Wheel misaligned | 17 |
| 2013 | HL Road Frame - Black, 44 | Thermoform temperature too low | 1 |
| 2013 | HL Road Frame - Black, 48 | Thermoform temperature too low | 1 |
| 2013 | HL Road Frame - Black, 52 | Wheel misaligned | 1 |
| 2013 | HL Road Frame - Black, 58 | Drill size too small | 1 |
| 2013 | HL Road Frame - Red, 52 | Drill size too small | 1 |
| 2013 | HL Road Handlebars | Trim length too long | 8 |
| 2013 | HL Road Rear Wheel | Drill size too large | 5 |
| 2013 | HL Touring Frame - Blue, 46 | Paint process failed | 2 |
| 2013 | HL Touring Frame - Blue, 50 | Trim length too short | 2 |
| 2013 | HL Touring Frame - Blue, 54 | Color incorrect | 1 |
| 2013 | HL Touring Frame - Blue, 60 | Wheel misaligned | 5 |
| 2013 | HL Touring Frame - Yellow, 46 | Brake assembly not as ordered | 2 |
| 2013 | HL Touring Frame - Yellow, 50 | Trim length too short | 1 |
| 2013 | HL Touring Frame - Yellow, 54 | Thermoform temperature too high | 1 |
| 2013 | HL Touring Frame - Yellow, 60 | Handling damage | 1 |
| 2013 | HL Touring Seat Assembly | Paint process failed | 14 |
| 2013 | LL Bottom Bracket | Handling damage | 20 |
| 2013 | LL Crankset | Thermoform temperature too low | 17 |
| 2013 | LL Headset | Primer process failed | 25 |
| 2013 | LL Mountain Frame - Black, 42 | Gouge in metal | 1 |
| 2013 | LL Mountain Frame - Black, 48 | Handling damage | 1 |
| 2013 | LL Mountain Frame - Silver, 40 | Primer process failed | 1 |
| 2013 | LL Mountain Frame - Silver, 42 | Color incorrect | 1 |
| 2013 | LL Mountain Front Wheel | Drill pattern incorrect | 6 |
| 2013 | LL Mountain Seat Assembly | Thermoform temperature too high | 11 |
| 2013 | LL Road Frame - Black, 48 | Primer process failed | 3 |
| 2013 | LL Road Frame - Black, 52 | Paint process failed | 3 |
| 2013 | LL Road Frame - Black, 58 | Primer process failed | 4 |
| 2013 | LL Road Frame - Black, 60 | Stress test failed | 1 |
| 2013 | LL Road Frame - Red, 52 | Seat assembly not as ordered | 1 |
| 2013 | LL Road Frame - Red, 58 | Thermoform temperature too high | 1 |
| 2013 | LL Road Frame - Red, 60 | Thermoform temperature too high | 1 |
| 2013 | LL Road Frame - Red, 62 | Thermoform temperature too low | 1 |
| 2013 | LL Road Front Wheel | Trim length too short | 21 |
| 2013 | LL Road Handlebars | Thermoform temperature too low | 24 |
| 2013 | LL Road Rear Wheel | Drill size too large | 8 |
| 2013 | LL Road Seat Assembly | Drill size too large | 35 |
| 2013 | LL Touring Frame - Blue, 44 | Brake assembly not as ordered | 1 |
| 2013 | LL Touring Frame - Blue, 54 | Trim length too short | 2 |
| 2013 | LL Touring Frame - Yellow, 50 | Color incorrect | 1 |
| 2013 | LL Touring Frame - Yellow, 62 | Trim length too long | 3 |
| 2013 | ML Bottom Bracket | Trim length too long | 14 |
| 2013 | ML Crankset | Gouge in metal | 59 |
| 2013 | ML Headset | Trim length too long | 92 |
| 2013 | ML Mountain Frame-W - Silver, 40 | Stress test failed | 2 |
| 2013 | ML Mountain Frame - Black, 40 | Wheel misaligned | 2 |
| 2013 | ML Mountain Frame - Black, 44 | Wheel misaligned | 1 |
| 2013 | ML Mountain Front Wheel | Drill pattern incorrect | 22 |
| 2013 | ML Mountain Handlebars | Color incorrect | 1 |
| 2013 | ML Mountain Rear Wheel | Wheel misaligned | 15 |
| 2013 | ML Road Frame-W - Yellow, 38 | Drill pattern incorrect | 1 |
| 2013 | ML Road Frame-W - Yellow, 40 | Gouge in metal | 5 |
| 2013 | ML Road Frame-W - Yellow, 44 | Stress test failed | 1 |
| 2013 | ML Road Frame-W - Yellow, 48 | Brake assembly not as ordered | 1 |
| 2013 | ML Road Front Wheel | Trim length too short | 4 |
| 2013 | ML Road Handlebars | Trim length too long | 8 |
| 2013 | ML Road Rear Wheel | Thermoform temperature too high | 30 |
| 2013 | ML Road Seat Assembly | Trim length too short | 3 |
| 2013 | Mountain-200 Black, 38 | Gouge in metal | 1 |
| 2013 | Mountain-200 Black, 42 | Trim length too long | 3 |
| 2013 | Mountain-200 Black, 46 | Handling damage | 1 |
| 2013 | Mountain-200 Silver, 38 | Drill size too small | 2 |
| 2013 | Mountain-200 Silver, 42 | Gouge in metal | 2 |
| 2013 | Mountain-200 Silver, 46 | Gouge in metal | 2 |
| 2013 | Mountain-300 Black, 40 | Drill pattern incorrect | 2 |
| 2013 | Mountain-300 Black, 44 | Drill pattern incorrect | 1 |
| 2013 | Mountain-300 Black, 48 | Trim length too short | 1 |
| 2013 | Mountain End Caps | Paint process failed | 29 |
| 2013 | Road-250 Black, 44 | Wheel misaligned | 2 |
| 2013 | Road-250 Black, 58 | Drill size too large | 1 |
| 2013 | Road-250 Red, 44 | Paint process failed | 1 |
| 2013 | Road-250 Red, 52 | Drill size too large | 1 |
| 2013 | Road-350-W Yellow, 42 | Gouge in metal | 1 |
| 2013 | Road-550-W Yellow, 38 | Drill size too large | 1 |
| 2013 | Road-550-W Yellow, 40 | Brake assembly not as ordered | 1 |
| 2013 | Road-550-W Yellow, 48 | Drill size too small | 2 |
| 2013 | Road-650 Black, 48 | Thermoform temperature too low | 1 |
| 2013 | Road-650 Black, 52 | Drill size too small | 3 |
| 2013 | Road-650 Black, 58 | Drill size too small | 1 |
| 2013 | Road-650 Black, 62 | Color incorrect | 1 |
| 2013 | Road-650 Red, 44 | Color incorrect | 3 |
| 2013 | Road-650 Red, 48 | Brake assembly not as ordered | 2 |
| 2013 | Road-650 Red, 52 | Thermoform temperature too high | 1 |
| 2013 | Road-650 Red, 58 | Thermoform temperature too high | 1 |
| 2013 | Road-650 Red, 60 | Drill size too large | 3 |
| 2013 | Road-750 Black, 48 | Thermoform temperature too high | 1 |
| 2013 | Road-750 Black, 52 | Drill size too large | 2 |
| 2013 | Road End Caps | Trim length too short | 42 |
| 2013 | Seat Stays | Wheel misaligned | 314 |
| 2013 | Seat Tube | Drill size too small | 180 |
| 2013 | Steerer | Drill size too large | 1 |
| 2013 | Stem | Drill size too small | 87 |
| 2013 | Top Tube | Primer process failed | 78 |
| 2013 | Touring-1000 Blue, 60 | Color incorrect | 2 |
| 2013 | Touring-1000 Yellow, 46 | Wheel misaligned | 1 |
| 2013 | Touring-1000 Yellow, 60 | Drill size too large | 1 |
| 2013 | Touring-2000 Blue, 54 | Paint process failed | 1 |
| 2013 | Touring-3000 Blue, 50 | Gouge in metal | 1 |
| 2013 | Touring-3000 Blue, 58 | Brake assembly not as ordered | 1 |
| 2013 | Touring End Caps | Drill size too large | 89 |
| 2013 | Touring Front Wheel | Color incorrect | 47 |
| 2013 | Touring Rear Wheel | Thermoform temperature too low | 34 |
| 2014 | BB Ball Bearing | Stress test failed | 45 |
| 2014 | Blade | Trim length too long | 8 |
| 2014 | Chain Stays | Handling damage | 3 |
| 2014 | Down Tube | Drill size too large | 131 |
| 2014 | Fork Crown | Paint process failed | 135 |
| 2014 | Fork End | Paint process failed | 263 |
| 2014 | Front Derailleur | Thermoform temperature too high | 60 |
| 2014 | Handlebar Tube | Drill pattern incorrect | 1 |
| 2014 | Head Tube | Trim length too short | 109 |
| 2014 | HL Crankset | Drill size too small | 1 |
| 2014 | HL Headset | Seat assembly not as ordered | 12 |
| 2014 | HL Hub | Trim length too short | 4 |
| 2014 | HL Mountain Frame - Black, 42 | Primer process failed | 2 |
| 2014 | HL Mountain Frame - Silver, 38 | Handling damage | 1 |
| 2014 | HL Road Frame - Red, 58 | Trim length too short | 1 |
| 2014 | HL Touring Frame - Blue, 60 | Wheel misaligned | 4 |
| 2014 | HL Touring Frame - Yellow, 54 | Thermoform temperature too high | 1 |
| 2014 | HL Touring Seat Assembly | Paint process failed | 11 |
| 2014 | LL Bottom Bracket | Thermoform temperature too high | 23 |
| 2014 | LL Fork | Wheel misaligned | 42 |
| 2014 | LL Hub | Thermoform temperature too low | 31 |
| 2014 | LL Mountain Frame - Black, 44 | Drill size too small | 1 |
| 2014 | LL Mountain Handlebars | Color incorrect | 7 |
| 2014 | LL Mountain Rear Wheel | Gouge in metal | 8 |
| 2014 | LL Road Frame - Black, 48 | Primer process failed | 3 |
| 2014 | LL Road Frame - Black, 52 | Brake assembly not as ordered | 1 |
| 2014 | LL Road Front Wheel | Color incorrect | 4 |
| 2014 | LL Road Handlebars | Gouge in metal | 7 |
| 2014 | LL Road Seat Assembly | Handling damage | 8 |
| 2014 | LL Touring Frame - Yellow, 44 | Paint process failed | 1 |
| 2014 | LL Touring Handlebars | Seat assembly not as ordered | 9 |
| 2014 | LL Touring Seat Assembly | Trim length too short | 9 |
| 2014 | ML Crankset | Stress test failed | 1 |
| 2014 | ML Fork | Trim length too long | 21 |
| 2014 | ML Headset | Drill pattern incorrect | 1 |
| 2014 | ML Mountain Frame-W - Silver, 42 | Drill size too small | 1 |
| 2014 | ML Road Frame-W - Yellow, 38 | Drill pattern incorrect | 1 |
| 2014 | ML Road Frame-W - Yellow, 42 | Drill size too small | 2 |
| 2014 | ML Road Handlebars | Color incorrect | 12 |
| 2014 | Mountain-200 Black, 38 | Trim length too long | 1 |
| 2014 | Mountain-200 Black, 42 | Handling damage | 2 |
| 2014 | Mountain-200 Silver, 42 | Drill size too small | 1 |
| 2014 | Mountain End Caps | Thermoform temperature too low | 34 |
| 2014 | Rear Derailleur | Handling damage | 53 |
| 2014 | Road-250 Black, 44 | Brake assembly not as ordered | 1 |
| 2014 | Road-350-W Yellow, 42 | Gouge in metal | 1 |
| 2014 | Road-550-W Yellow, 40 | Color incorrect | 1 |
| 2014 | Road-750 Black, 48 | Drill pattern incorrect | 2 |
| 2014 | Road-750 Black, 52 | Thermoform temperature too low | 2 |
| 2014 | Road-750 Black, 58 | Brake assembly not as ordered | 1 |
| 2014 | Road End Caps | Thermoform temperature too high | 1 |
| 2014 | Seat Stays | Thermoform temperature too low | 15 |
| 2014 | Seat Tube | Gouge in metal | 2 |
| 2014 | Steerer | Wheel misaligned | 102 |
| 2014 | Stem | Drill size too small | 84 |
| 2014 | Top Tube | Primer process failed | 1 |
| 2014 | Touring-1000 Blue, 50 | Trim length too short | 1 |
| 2014 | Touring-1000 Blue, 60 | Color incorrect | 2 |
| 2014 | Touring-1000 Yellow, 46 | Wheel misaligned | 1 |
| 2014 | Touring-1000 Yellow, 60 | Trim length too long | 2 |
| 2014 | Touring-2000 Blue, 54 | Wheel misaligned | 1 |
| 2014 | Touring-3000 Blue, 50 | Gouge in metal | 1 |
| 2014 | Touring-3000 Yellow, 50 | Trim length too long | 1 |
| 2014 | Touring Rear Wheel | Thermoform temperature too low | 26 |

## Keterlambatan jadwal per lokasi kerja (`view.jsp?query=analisis_8`)

```mdx
SELECT {[Measures].[Selisih Jadwal], [Measures].[Jumlah Operasi Selisih Jadwal], [Measures].[Rata-rata Selisih Jadwal]} ON COLUMNS,
       NON EMPTY Order(Filter([Lokasi].[Lokasi].Members, NOT ([Lokasi].CurrentMember.Name = "Tidak diketahui")),
                       [Measures].[Rata-rata Selisih Jadwal], BDESC) ON ROWS
FROM [Produksi Tahap]
```

| Lokasi Kerja | Rata-rata Selisih Jadwal (Hari) |
|---|---|
| Subassembly | 5.67 |
| Frame Forming | 5.65 |
| Final Assembly | 5.64 |
| Frame Welding | 5.64 |
| Specialized Paint | 5.60 |
| Debur and Polish | 5.56 |
| Paint | 5.53 |

## Selisih biaya aktual terhadap rencana per lokasi (`view.jsp?query=analisis_9`)

```mdx
SELECT {[Measures].[Biaya Rencana], [Measures].[Biaya Aktual], [Measures].[Selisih Biaya]} ON COLUMNS,
       NON EMPTY Order(Filter([Lokasi].[Lokasi].Members, NOT ([Lokasi].CurrentMember.Name = "Tidak diketahui")),
                       [Measures].[Selisih Biaya], BDESC) ON ROWS
FROM [Produksi Tahap]
```

| Lokasi Kerja | Biaya Rencana | Biaya Aktual | Selisih Biaya |
|---|---|---|---|
| Paint | 25704.00 | 25704.00 | 0.00 |
| Frame Welding | 518262.50 | 518262.50 | 0.00 |
| Debur and Polish | 21605.00 | 21605.00 | 0.00 |
| Final Assembly | 909146.00 | 909146.00 | 0.00 |
| Subassembly | 1106432.25 | 1106432.25 | 0.00 |
| Specialized Paint | 24264.00 | 24264.00 | 0.00 |
| Frame Forming | 882555.75 | 882555.75 | 0.00 |

## Durasi aktual dan persentase selisih biaya per lokasi (`view.jsp?query=analisis_10`)

```mdx
SELECT {[Measures].[Rata-rata Durasi Aktual], [Measures].[Persentase Selisih Biaya %]} ON COLUMNS,
       NON EMPTY [Lokasi].[Lokasi].Members ON ROWS
FROM [Produksi Tahap]
```

| Lokasi Kerja | Rata-rata Durasi Aktual (Hari) | Persentase Selisih Biaya |
|---|---|---|
| Debur and Polish | 12.70 | 0.00% |
| Final Assembly | 12.46 | 0.00% |
| Frame Forming | 12.37 | 0.00% |
| Frame Welding | 12.44 | 0.00% |
| Paint | 12.64 | 0.00% |
| Specialized Paint | 12.76 | 0.00% |
| Subassembly | 12.31 | 0.00% |

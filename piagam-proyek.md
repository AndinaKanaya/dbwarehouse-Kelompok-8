**Piagam Proyek Data Warehouse**

Kelompok	: 8  
Proses bisnis	: Produksi  
Sponsor	: Mohamad Irwan Afandi, ST, M.Sc.

1. Latar belakang  
   Masalah apa yang dihadapi manajemen Adventure Works?  
   Adventure Works memproduksi ribuan work order setiap tahun, tetapi data produksi (jumlah produksi, scrap, lama produksi, serta jadwal dan biaya tiap tahap produksi) tersimpan di database operasional dan belum bisa dianalisis dengan mudah. Manajemen kesulitan melihat produk dan penyebab scrap yang paling banyak membuang unit, tren produksi dari waktu ke waktu, serta lokasi kerja yang sering terlambat atau melampaui rencana biaya. Data warehouse dan dashboard dibangun agar informasi ini bisa dilihat cepat dan konsisten.  
     
2. Tujuan dan pertanyaan bisnis  
   Minimal 5 pertanyaan yang harus bisa dijawab dashboard.

| No | Pertanyaan bisnis  | Fakta (ukuran)  | Dimensi (sudut pandang)  |
| :---- | :---- | :---- | :---- |
| P1 | Berapa total unit yang diproduksi dan yang masuk stok tiap bulan, dan bulan mana yang tertinggi?  | Jumlah diproduksi, jumlah masuk stok  | Tanggal (bulan)  |
| P2 | Produk mana yang menghasilkan scrap paling banyak?  | Jumlah scrap  | Produk  |
| P3 | Alasan scrap apa yang paling banyak menyebabkan unit terbuang?  | Jumlah scrap, jumlah diproduksi  | Alasan Scrap  |
| P4 | Kategori produk apa yang rata-rata lama produksinya paling lama?  | Lama produksi (hari)  | Produk (kategori)  |
| P5 | Bagaimana tren persentase scrap tiap kuartal?  | Jumlah scrap, jumlah diproduksi  | Tanggal (kuartal)  |
| P6 | Alasan scrap apa yang paling dominan pada tiap produk per tahun?  | Jumlah scrap  | Alasan Scrap, Produk, Tanggal (tahun)  |
| P7 | Lokasi kerja mana yang rata-rata paling terlambat dari jadwal tahap produksi?   | Selisih jadwal tahap (hari)  | Lokasi |
| P8 | Lokasi kerja mana yang selisih biaya aktualnya terhadap biaya rencana paling besar?  | Biaya rencana, biaya aktual, selisih biaya  | Lokasi |

   

   

3. Ruang lingkup  
   **Masuk lingkup:**  
   A. Proses bisnis : Produksi (work order dan tahap produksi) pada database AdventureWorks.  
   B. Rentang tahun data : sesuai data work order yang tersedia di database sumber (2011 sampai 2014, berdasarkan hasil profiling data).   
   C. Tabel sumber : production.workorder, production.scrapreason, production.product, production.productsubcategory, production.productcategory, production.location, production.workorderrouting.   
   D. Ukuran yang dianalisis : jumlah diproduksi, jumlah masuk stok, jumlah scrap, lama produksi (hari), durasi aktual tahap (hari), selisih jadwal (hari), biaya rencana, biaya aktual, dan selisih biaya.  
   E.  Dimensi : tanggal (bulan, kuartal, tahun), produk (termasuk kategori), alasan scrap, dan lokasi.   
   F. Keluaran : data warehouse (dw\_kelompok\_8) dengan dua tabel fakta (fact\_produksi dan fact\_produksi\_tahap), proses ETL dengan Pentaho, kubus OLAP dengan Mondrian, dan dashboard 3 halaman yang menjawab 8 pertanyaan bisnis. 

   **Di luar lingkup**:  
1. Data di luar tabel produksi yang sudah ditetapkan, seperti data pelanggan, vendor, dan keuangan.  
2. Analisis profit dan harga pokok produk. Biaya produksi hanya dianalisis sebatas selisih biaya rencana dan biaya aktual per tahap produksi.  
3. Kinerja karyawan. Efisiensi lokasi kerja hanya dianalisis sebatas keterlambatan jadwal dan selisih biaya per lokasi.    
4. Analisis prediktif (peramalan produksi dan prediksi scrap).  
5. Pemuatan data real-time; ETL berjalan secara batch.  
6. Penerapan di lingkungan produksi, pengaturan hak akses pengguna, dan pemeliharaan setelah proyek selesai.  
7. Perubahan atau perbaikan data di database sumber; data hanya dibaca dan nilai kosong ditangani di sisi ETL.

4. Tim dan peran :   
   A. Riska Febriana Rahmawati \| 23082010136 \| Data Modeler \|  
   B. Jamila Farhana \| 23082010155 \| Dashboard Developer \|

C. Andina Kanaya Azzahra \| 23082010158 \| ETL Developer \|  
	D. Khonsa' Abidah \| 23082010160 \| OLAP Developer \|

5. Lingkungan teknis  
   A. Sumber: PostgreSQL (adventureworks)   
   B. Target: PostgreSQL (dw\_kelompok\_8)  
   C. ETL: Pentaho Data Integration CE    
   D. OLAP: Mondrian     
   E. Dashboard: (chart library)

6. Risiko awal

| Risiko | Dampak | Rencana Penanganan |
| ----- | ----- | ----- |
| Kolom scrapreasonid bernilai NULL pada 71.862 dari 72.591 work order (±99%), karena hanya 729 work order yang mengalami scrap | Relasi ke dimensi alasan scrap gagal, dan baris tanpa scrap bisa hilang atau salah dihitung dalam analisis | Buat dua baris default di dim\_alasan\_scrap: key 0 “Tidak ada scrap” untuk work order tanpa scrap, dan key \-1 “Tidak diketahui”. NULL ditangani di sisi ETL tanpa mengubah database sumber  |
| Kesalahan perhitungan jumlah produksi, unit masuk stok, dan scrap. | Angka pada dashboard tidak sesuai dengan data sumber dan dapat menghasilkan kesimpulan yang keliru. | Memvalidasi rumus perhitungan dan membandingkan hasil ETL dengan query pada database sumber Adventure Works. |
| Data dari beberapa tabel produksi tidak terhubung dengan benar. | Terjadi penghitungan ganda sehingga total produksi dan scrap menjadi lebih besar dari nilai sebenarnya. | Memeriksa relasi antartabel, menggunakan kunci yang tepat, dan memvalidasi hasil JOIN sebelum proses ETL. |

   

7. Kriteria sukses  
1. Data produksi berhasil diekstrak dan dimuat ke data warehouse melalui proses ETL.  
2. Hasil perhitungan jumlah produksi dan scrap pada data warehouse sesuai dengan hasil query validasi pada database sumber, berdasarkan definisi metrik yang telah disepakati.  
3. Dashboard dapat menjawab seluruh pertanyaan bisnis yang tercantum dalam piagam proyek.  
4. Pengguna dapat menganalisis tren produksi dan persentase scrap berdasarkan periode waktu serta membandingkan scrap berdasarkan produk dan alasan scrap.  
5. Perhitungan rata-rata lama produksi hanya menggunakan data yang memenuhi aturan perhitungan yang telah ditetapkan.  
6. Pengguna dapat membandingkan keterlambatan jadwal dan selisih biaya antarlokasi kerja. 
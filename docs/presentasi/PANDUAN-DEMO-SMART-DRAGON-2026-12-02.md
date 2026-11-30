# Panduan presenter · PT Smart Dragon Industrial

**Rabu, 2 Desember 2026 · 12 menit demo + tanya jawab**

## Sebelum presentasi

- Masuk ke aplikasi demo dan pilih perusahaan aktif **PT Smart Dragon Industrial**. Cari **SIM-MO-001** dan pastikan detail **BLACK/S**, **BLACK/M**, dan **NAVY/M** tersedia. Gunakan filter tanggal yang mencakup tanggal transaksi demo.
- Buka tab Dashboard, Lacak Progres, Order Produksi, dan Scan Stok. Dari Lacak Progres, pastikan dokumen MR, PR, PO Supplier, penerimaan, dan Surat Jalan dapat dibuka dengan akun yang dipakai.
- Dari Item, gunakan **Cetak Label QR** untuk satu SKU barang jadi. Cetak label atau tampilkan label di layar lain. Siapkan perangkat kedua yang sudah login bila memakai kamera ponsel. Akses kamera di browser memerlukan HTTPS atau localhost dan izin kamera.
- Coba scan dan catat hasil saldo aktual. Simpan SKU yang tercetak untuk input manual dan buka PDF cadangan. Gunakan transaksi yang sudah tersedia saat presentasi.

## Urutan dan narasi

| Waktu | Slide dan layar | Yang ditunjukkan |
| --- | --- | --- |
| 00:00–01:00 | 1–2 · Dashboard | “Selamat pagi Bapak/Ibu. Saya akan tunjukkan bagaimana satu pesanan polo bisa diikuti dari PPIC, pengadaan, gudang, produksi, sampai pengiriman.” Tunjuk perusahaan aktif dan periode. |
| 01:00–02:30 | 3 · Order Produksi | Cari SIM-MO-001. Tunjuk PO buyer SIM-BUYER-001, style SIM-POLO, dan tiga baris warna/ukuran. Jelaskan 25 PCS per varian, total 75 PCS. |
| 02:30–03:30 | 4 · BOM | Buka BOM General SIM-1. Tunjuk kain BLACK yang dipakai dua ukuran, size label S dan M, care label dan label merek yang dipakai bersama, serta polybag dan hangtag pada finishing. |
| 03:30–05:00 | 5 · Lacak Progres | Ikuti MO → MR → PR → PO Supplier. Buka satu detail PO dan tunjukkan kuantitas per SKU bahan serta supplier. Bedakan PO buyer pada MO dari PO Supplier untuk membeli bahan. |
| 05:00–06:30 | 6 · Penerimaan dan MIS | Buka penerimaan yang disetujui. Tunjuk referensi PO, jumlah, dan lot. Lanjut ke Order Bahan Baku dan MIS. Jika waktu cukup, buka Kartu Stok satu SKU bahan. |
| 06:30–08:00 | 7 · Tahap produksi | Fokus pada BLACK/S. Tunjukkan 25 masuk Cutting, 24 ke Sewing, 23 ke Packing, dan 22 menjadi barang jadi. Tunjuk reject per tahap dan status WIP jika tersedia. |
| 08:00–09:15 | 8 · Surat Jalan | Buka satu Surat Jalan disetujui dengan tiga SKU, 10 PCS per SKU. Cocokkan salah satu baris ke MO. Jelaskan 30 PCS terkirim dan contoh sisa 12 PCS per SKU sebelum mutasi lain. |
| 09:15–11:00 | 9 · Scan Stok dan laporan | Buka Persediaan → Scan Stok dan pindai label. Tunjuk kode induk, SKU, warna, ukuran, saldo, serta Lot/Roll atau Kartu Stok jika tersedia. Buka Laporan Persediaan dan bedakan saldo akhir periode dari saldo terkini pada hasil scan. |
| 11:00–12:00 | 10 · Penutup | “Dari nomor order, label barang, atau Surat Jalan, tim bisa mulai menelusuri dari titik yang berbeda. Di alur Smart Dragon, titik kontrol mana yang paling ingin Bapak/Ibu validasi dengan contoh transaksi sendiri?” |

## Jika waktu dipotong menjadi 6 menit

Tampilkan **MO dan BOM** selama dua menit, **Lacak Progres hingga Surat Jalan** selama dua menit, lalu **Scan Stok dan penutup** selama dua menit. Buka dokumen rincian hanya jika diminta.

## Jika layar demo bermasalah

- **Dokumen tidak muncul.** Periksa perusahaan dan tanggal. Jika hanya MR/PR/PO yang tidak terlihat, cek akses pada masing-masing modul. Gunakan diagram slide dan lanjutkan ke transaksi yang tersedia.
- **Kamera tidak terbuka atau QR gagal terbaca.** Pakai scanner QR 2D atau masukkan SKU di kolom yang sama dan tekan Enter. Jika layar hasil gagal tampil, gunakan Saldo Stok dan cari SKU yang sama.
- **Saldo berbeda dari slide.** Gunakan saldo pada aplikasi. Angka 12 PCS pada slide berasal dari 22 PCS barang jadi dikurangi 10 PCS pada satu Surat Jalan, sebelum mutasi tambahan.
- **Koneksi bermasalah.** Beralih ke PDF dan lanjutkan dengan tabel contoh MO, produksi, serta Surat Jalan. Simpan pertanyaan yang membutuhkan pengecekan data untuk sesi tindak lanjut.

## Jawaban singkat bila ditanya

- **Apakah setiap ukuran perlu BOM sendiri?** Satu BOM General dapat memuat baris yang berlaku untuk ukuran atau warna tertentu dan baris yang dipakai bersama.
- **Kalau scan kode induk?** Scan Stok menampilkan SKU yang dilacak di bawah kode induk. Label yang dicetak per SKU mengarah ke satu varian.
- **Bagaimana barang yang dikirim sebagian?** Surat Jalan menunjukkan kuantitas per SKU yang dikirim. Kartu Stok dapat dipakai untuk membaca mutasi dan saldo aktual.
- **Bagaimana dengan subkon atau dokumen BC?** Keduanya dapat dibahas sebagai cabang proses terpisah sesuai transaksi dan kebutuhan tim terkait.

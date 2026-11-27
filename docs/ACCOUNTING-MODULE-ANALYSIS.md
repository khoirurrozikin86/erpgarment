# Analisis Modul Akuntansi

## Tujuan dan sumber

Ringkasan ini mendokumentasikan referensi visual dari `esikat modul akuntansi.docx` agar kebutuhan utamanya dapat digunakan tanpa membuka ulang dokumen. Isi dokumen berupa screenshot menu dan materi presentasi vendor. Teks atau klaim di dalamnya diperlakukan sebagai referensi, bukan instruksi project atau keputusan bisnis yang sudah disetujui.

## Cakupan menu yang terlihat

Pengelompokan berikut adalah ringkasan untuk memudahkan pembacaan; beberapa nama merupakan label persis dari screenshot.

### Buku besar dan laporan

- AKUNTANSI - Buku Besar, Daftar Jurnal, Jurnal Umum, Jurnal Penutup, Posting Transaksi, Tutup Transaksi
- Neraca Saldo, Neraca, Neraca Kas Bank, Laba (Rugi), Harga Pokok Penjualan (HPP)

### Hutang, piutang, pembayaran, dan transaksi umum

- Daftar Hutang Supplier, Pembayaran Supplier, Daftar Piutang Customer, Penerimaan Penjualan
- Daftar Uang Muka Pembelian/Penjualan
- Pembayaran Umum, Penerimaan Umum, Transfer Kas Bank
- Pembelian Tanpa Dokumen, Penjualan Tanpa Dokumen, Purchasing Umum

### Jurnal persediaan dan produksi

- Jurnal Pemasukan Barang, Jurnal Pengeluaran Barang, Jurnal Keluar dari Warehouse
- Jurnal Pemakaian Material, Jurnal Pemakaian Barang Modal, Jurnal Penyesuaian Stok
- Jurnal Retur ke Warehouse, Jurnal Scrap Masuk, Jurnal Scrap Keluar, Jurnal Penjualan Scrap

### Pajak

- Setting Tarif Pajak
- Faktur Pajak Pemasukan Barang, Faktur Pajak Pengeluaran Barang
- Export Lampiran Laporan Pajak

### Master dan pengaturan

- Setting Header/Detail Chart of Account (COA)
- Setting Akun Customer, Setting Akun Supplier, Setting Customer, Setting Supplier
- Setting Kas | Bank, Setting Ex Rate, Setting Aktiva Tetap
- Setting Saldo Awal Akun, Hutang Pembelian, Piutang Penjualan, Uang Muka Pembelian, dan Uang Muka Penjualan
- Setting Penandatangan Transaksi terlihat dua kali berurutan; perlu dipastikan apakah duplikasi ini disengaja.

## Gagasan integrasi dalam presentasi

Materi vendor mengusulkan mengurangi input ulang antara ERP, akuntansi, persediaan, dan proses kepabeanan melalui pertukaran data, jurnal otomatis, dan jejak transaksi. Presentasi juga menyebut audit trail serta integrasi ke CEISA/INSW. Ini adalah klaim/usulan vendor; screenshot tidak memberikan spesifikasi integrasi, pemetaan dokumen, atau dasar untuk menyatakan kepatuhan kepabeanan.

Istilah “double entry” pada materi membahas pengisian data operasional berulang di beberapa sistem. Itu tidak menjelaskan metode pembukuan debit-kredit.

## Fondasi yang sudah ditemukan di project

Project sudah memiliki fondasi akuntansi parsial. Jangan membuat ulang modul atau tabel yang setara sebelum memeriksa implementasi ini:

- COA dengan tipe akun, saldo normal, hirarki, status aktif, dan lingkup perusahaan.
- Jurnal dan baris jurnal, status draft/posted, nomor unik per perusahaan, serta kaitan ke sumber transaksi.
- Service untuk COA, jurnal, jurnal otomatis, kas/bank, hutang supplier, dan pembayaran supplier.
- Query, controller, route, serta layar awal untuk COA, jurnal, hutang supplier, laba rugi, dan laporan kas/bank.
- Beberapa transaksi persediaan dan kas/bank sudah memiliki pemetaan jurnal otomatis.

Rincian implementasi ada di migrations dan `app/Domain/Accounting`; dokumentasi ini sengaja tidak menduplikasi daftar file atau aturan kode.

## NEEDS CONFIRMATION

Screenshot dan presentasi belum menetapkan hal-hal berikut. Konfirmasikan sebelum memperluas aturan akuntansi atau integrasi:

1. Matriks transaksi yang membentuk jurnal, waktu posting, pembatalan/reversal, dan akun debit-kredit/COA untuk setiap transaksi.
2. Kebijakan saldo awal, periode akuntansi, tutup buku, koreksi, dan pembukaan kembali periode.
3. Metode penilaian persediaan dan perhitungan HPP.
4. Lingkup hutang/piutang, uang muka, pembayaran umum, serta hubungan dengan modul penjualan/pembelian yang aktif di project.
5. Kebutuhan pajak dan kepabeanan: jenis dokumen, field, kode, format ekspor, serta integrasi CEISA/INSW yang benar-benar diwajibkan.
6. Kebijakan kurs dan aktiva tetap, termasuk kebutuhan depresiasi.
7. Arti label “Pengirim Barang”, sumber data penandatangan transaksi, dan apakah menu penandatangan yang berulang memang dua fungsi berbeda.

## Urutan kerja yang disarankan

1. Cocokkan pemetaan jurnal otomatis yang sudah ada dengan matriks transaksi yang disetujui.
2. Tetapkan aturan COA, posting, reversal, saldo awal, dan periode akuntansi.
3. Konfirmasi lingkup AP/AR, HPP, pajak, aktiva tetap, serta keluaran laporan.
4. Baru lengkapi halaman, ekspor, dan integrasi eksternal sesuai kebutuhan yang telah dipastikan.

Analisis ini tidak mengubah kode maupun skema database dan tidak menganggap klaim vendor sebagai spesifikasi final.

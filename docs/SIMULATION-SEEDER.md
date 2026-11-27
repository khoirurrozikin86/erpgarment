# Simulasi satu PO Buyer dan satu MO

Pada database demo yang sudah dimigrasi dan mempunyai perusahaan aktif, jalankan:

```bash
php artisan db:seed --class=SimulationSeeder --force
```

Seeder memilih perusahaan aktif berkode `SD001`, atau perusahaan aktif pertama. Dokumen menggunakan tanggal saat seeder dijalankan. Seluruh skenario disimpan dalam satu transaksi database. Menjalankan seeder kembali setelah berhasil akan melewati skenario yang sudah tersimpan.

## Dokumen utama

| Dokumen | Isi |
| --- | --- |
| PO Buyer | `SIM-BUYER-001` |
| Production Order | `SIM-MO-001`, satu header dengan tiga detail style `SIM-POLO` |
| Detail produksi | BLACK/S, BLACK/M, NAVY/M, masing-masing 25 PCS |
| BOM | Satu BOM General berbasis style. Kain memiliki dua SKU warna dan label ukuran memiliki dua SKU size. Care label, label merek, kancing standar, polybag, dan hangtag memakai masing-masing satu SKU untuk semua varian. |
| Pembelian | Satu MR pengadaan, satu PR, dan satu PO supplier untuk material semua varian |
| Gudang | Satu penerimaan yang disetujui, satu Order Bahan Baku, dan satu MIS |
| Produksi dan pengiriman | Cutting, Sewing, Packing, dan Barang Jadi per detail MO, lalu satu Surat Jalan dengan tiga baris |

Kebutuhan material mengikuti baris BOM yang cocok dengan warna dan ukuran setiap detail MO. Seeder mengisi satu rangkaian transaksi sampai surat jalan, beserta jurnal otomatis dari penerimaan barang.

## Jika database sudah berisi simulasi sebelumnya

Jika skenario satu MO sudah tersedia, jalankan kembali `SimulationSeeder` untuk memperbaiki tautan MR ke header MO apabila dokumen sumber dapat dikenali. MR, PR, PO dan penerimaan yang sudah tercatat akan tampil di Lacak Progres untuk pengguna dengan izin lihat masing-masing modul.

Seeder berhenti apabila menemukan skenario lama dengan banyak MO untuk perusahaan terpilih. Gunakan database demo terpisah atau kosongkan database demo lama melalui prosedur reset yang sudah disetujui. Perintah `RebuildSimulationSeeder` dan `ClearTransactionsSeeder` menghapus transaksi lintas perusahaan. Gunakan hanya pada database demo khusus setelah backup penuh dan konfirmasi bahwa semua transaksi boleh dihapus.

## Katalog item tanpa transaksi

```bash
php artisan db:seed --class=SimulationItemsSeeder --force
```

Perintah ini mengisi katalog garment dan varian. Untuk contoh item dan BOM polo, gunakan `PoloThreeCombinationSeeder`.

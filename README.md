# RAB Teknik All-in-One (Native PHP + MySQL + Vision AI)

Aplikasi web fleksibel untuk menghitung RAB, memecah kebutuhan material dari foto/sketsa/dimensi, membuat daftar belanja toko, serta mengestimasi jumlah tukang, hari kerja, dan realisasi biaya untuk pekerjaan **sipil, renovasi, bongkaran, partisi/plafon, WC/kamar mandi, pagar, MEP/listrik, maupun fabrikasi bengkel (meja, rangka, ducting, dll.)**.

## Instalasi Cepat di XAMPP (Windows)

1. Ekstrak folder `rab_allinone` ke `C:\xampp\htdocs\rab_allinone\`.
2. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), lalu **Import** file `schema.sql`. Ini otomatis membuat database `rab_allinone` beserta contoh awal harga material & tarif tukang.
3. Buka `config.php`:
   - Sesuaikan `DB_USER` / `DB_PASS` jika MySQL XAMPP Anda pakai password.
   - Isi `GEMINI_API_KEY` dengan API key Gemini Anda agar analisis gambar & uraian AI berjalan penuh. (Jika masih kosong, aplikasi otomatis berjalan dalam **Mode Demo** supaya alur & tabelnya tetap bisa langsung Anda tes.)
4. Buka di browser: `http://localhost/rab_allinone/`.

## Instalasi di Ubuntu VPS (Apache / Nginx + PHP 8 + MySQL)

- Letakkan folder di `/var/www/rab_allinone/` dan pastikan folder `uploads/` bisa ditulis oleh user web server (`www-data`).
- Pastikan ekstensi PHP `pdo_mysql`, `curl`, `fileinfo`, dan `mbstring` aktif.
- Anda bisa menyetel `GEMINI_API_KEY` lewat environment variable server atau langsung di `config.php`.

## Alur Pemakaian

1. **Tab Estimator AI:** Unggah foto/sketsa (opsional), pilih jenis pekerjaan, isi dimensi & material, lalu klik **Analisis dengan AI**.
2. Review penjelasan teknis, peringatan lapangan, dan edit langsung angka qty / *waste* / harga / jumlah tukang di tabel draf. Item yang belum ada di master harga ditandai kuning.
3. Klik **Simpan ke Proyek & Daftar Belanja**.
4. **Tab Proyek & Belanja:** Buka proyek yang tersimpan untuk mencentang barang yang sudah dibeli (nyaman lewat HP di toko) atau mengisi biaya aktual saat proyek selesai.
5. **Tab Master Harga & Master Upah:** Perbarui harga lokal toko dan tarif harian tukang Anda kapan saja.

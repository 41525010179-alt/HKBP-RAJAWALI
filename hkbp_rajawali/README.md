# Website Tata Ibadah HKBP Rajawali Pademangan

## Kebutuhan
- XAMPP dengan Apache, MySQL/MariaDB, PHP 8.0+ disarankan
- Browser modern

## Instalasi lokal
1. Ekstrak folder `hkbp_rajawali` ke `C:\xampp\htdocs\` sehingga file utama ada di `C:\xampp\htdocs\hkbp_rajawali\index.php`.
2. Buka XAMPP Control Panel, jalankan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin`.
4. Pilih tab **Import**, pilih file `database.sql`, lalu klik **Import/Go**.
5. Jika MySQL XAMPP menggunakan user `root` tanpa password, `config.php` bisa dibiarkan. Jika ada password, ubah `DB_PASS`.
6. Buka `http://localhost/hkbp_rajawali/`.
7. Buat admin pertama melalui `http://localhost/hkbp_rajawali/admin/create_admin.php`. Gunakan username minimal 4 karakter dan password minimal 12 karakter.
8. Setelah akun berhasil dibuat, **hapus `admin/create_admin.php`**.
9. Login di `http://localhost/hkbp_rajawali/admin/login.php`.

## Mengelola konten
- Klik **Tambah jadwal** untuk membuat ibadah pagi/siang/sore.
- Klik **Liturgi** di dashboard untuk menambahkan bagian, isi liturgi, lagu, nomor lagu, referensi Alkitab, dan respons jemaat.
- Urutan bagian diatur dari nilai **Urutan ke-**; nomor yang lebih kecil tampil lebih dahulu.
- Tombol **Cetak / Simpan PDF** membuka dialog print browser. Pilih **Save as PDF / Simpan sebagai PDF**.
- Jadwal dengan status Draft tidak terlihat oleh jemaat.

## Online / hosting
Agar bisa dibuka jemaat dari internet, deploy ke hosting yang mendukung PHP dan MySQL/MariaDB (cPanel/shared hosting atau VPS). Buat database dan user khusus di hosting, impor `database.sql` lewat phpMyAdmin hosting, lalu ubah `config.php` sesuai host/database/user/password hosting. Upload isi folder ke document root/subfolder hosting. Aktifkan HTTPS. Buat admin pertama secara aman lalu hapus `admin/create_admin.php` segera. Jangan membuka MySQL port ke internet atau menggunakan akun root pada hosting. Untuk website publik, tambahkan perlindungan CSRF pada form admin, rate limiting login, backup rutin, dan pengaturan cookie/session aman sebelum produksi.

## Catatan isi
Data contoh tanggal 11 Oktober 2026 dan teks contoh hanya untuk menguji fungsi. Ganti dengan jadwal dan tata ibadah resmi yang telah disetujui gereja. Pastikan penggunaan teks lagu sesuai hak cipta dan kebijakan gereja.

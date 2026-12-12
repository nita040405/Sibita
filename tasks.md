# TASKS.md

# Development Tasks – Thesis Guidance System

## DEVELOPMENT GUIDELINES

Pengembangan sistem dilakukan secara bertahap berdasarkan fase berikut.

Ketentuan:

- Selesaikan satu fase sebelum melanjutkan ke fase berikutnya.
- Ikuti `requirements.md`.
- Ikuti `architecture.md`.
- Patuhi seluruh aturan `rules.md`.
- Lakukan pengujian setelah menyelesaikan setiap fase.
- Jangan menandai tugas selesai jika belum benar-benar diuji.
- Pastikan perubahan menjaga konsistensi antar dokumen dan kode.

---

## PHASE 1 – PROJECT SETUP

Tujuan: Menyiapkan lingkungan dan struktur awal proyek.

Tasks:

- [ ] Memeriksa PHP dan Composer.
- [ ] Memeriksa instalasi Laravel.
- [ ] Memeriksa MySQL dan XAMPP.
- [ ] Memeriksa dan mempertahankan project Laravel yang sudah ada di folder backend; jangan membuat ulang.
- [ ] Menyiapkan frontend Vue.js 3 + Vite di folder frontend tanpa menghapus folder assets/, css/, dan js/ yang sudah ada.
- [ ] Mengatur koneksi Laravel dengan MySQL.
- [ ] Memastikan dependency Laravel Sanctum yang sudah tersedia dan menyiapkan integrasinya untuk autentikasi token API tanpa memasang ulang package.
- [ ] Mengatur konfigurasi CORS/env agar frontend terpisah dapat mengakses REST API.
- [ ] Memastikan Laravel dapat dijalankan.
- [ ] Memastikan frontend dapat diakses melalui browser.
- [ ] Menguji koneksi backend dan database.

Output:

- Project Laravel yang sudah ada tetap dipertahankan dan dapat dijalankan.
- Frontend Vue.js 3 + Vite dan backend tetap memiliki struktur terpisah.
- Sanctum siap digunakan.
- Database berhasil terhubung.

## PHASE 2 – DATABASE DESIGN

Tujuan: Membuat struktur database sesuai rancangan sistem.

Tasks:

- [ ] Memeriksa migrasi `users` yang sudah ada; jangan membuat ulang atau mengubah migrasi yang telah diterapkan.
- [ ] Membuat migrasi baru untuk `users.nip` yang unik dan nullable; aplikasi mewajibkan NIP pada akun Kaprodi.
- [ ] Memeriksa/melengkapi migrasi tabel `mahasiswa` agar `nim` tetap unik dan terhubung ke `users`.
- [ ] Memeriksa migrasi tabel `dosen`, `pengajuan`, dan `pembimbing` yang sudah ada; mempertahankan migration dan constraint relevan.
- [ ] Memastikan tabel/token Sanctum tersedia sesuai kebutuhan.
- [ ] Mengatur foreign key dan relasi tabel.
- [ ] Mengatur unique constraint yang diperlukan (email, NIP, NIM, NIDN, relasi user-mahasiswa, pengajuan-pembimbing).
- [ ] Mengatur status dosen: `aktif`, `nonaktif`.
- [ ] Mengatur status pengajuan: `menunggu`, `disetujui`, `ditolak`.
- [ ] Mengatur status pembimbing: `aktif`, `selesai`.
- [ ] Menambahkan kolom/struktur yang mendukung riwayat pengajuan dan alasan penolakan.
- [ ] Menjalankan migration.
- [ ] Memeriksa struktur database dan constraint.

Output:

- Seluruh tabel berhasil dibuat.
- Relasi database berjalan dengan baik.
- Status domain dan constraint utama terjaga.

## PHASE 3 – AUTHENTICATION AND AUTHORIZATION

Tujuan: Membuat autentikasi token dan pembatasan hak akses untuk dua aktor login, Mahasiswa dan Kaprodi.

Tasks:

- [ ] Membuat registrasi Mahasiswa; tidak menyediakan registrasi publik Kaprodi.
- [ ] Membuat satu halaman login dengan pilihan peran Mahasiswa dan Kaprodi serta label/placeholder NIM atau NIP yang dinamis.
- [ ] Membuat login Mahasiswa berdasarkan NIM dan password tanpa fallback email.
- [ ] Membuat login Kaprodi berdasarkan NIP dan password tanpa fallback email.
- [ ] Memvalidasi di backend bahwa role akun cocok dengan peran yang dipilih; pilihan frontend tidak memberikan hak akses.
- [ ] Menolak login untuk akun Dosen; Dosen hanya merupakan data yang dikelola Kaprodi.
- [ ] Membuat fitur login dan logout berbasis token Sanctum.
- [ ] Memastikan password menggunakan hashing.
- [ ] Menyediakan seeder akun awal Kaprodi dengan NIP wajib dan tanpa kredensial rahasia hard-coded.
- [ ] Membuat middleware autentikasi Sanctum dan pembatasan role.
- [ ] Menguji login NIM, login NIP, password salah, dan ketidakcocokan peran.
- [ ] Menguji akses role dan token Sanctum pada endpoint terlindungi.
- [ ] Memastikan pengujian database hanya memakai database testing, bukan database utama.

Output:

- Mahasiswa dapat registrasi dan login menggunakan NIM.
- Kaprodi dapat login menggunakan NIP akun hasil seeder.
- Dosen tidak dapat login.
- Backend memvalidasi role akun sebelum menerbitkan token.
- Setiap role hanya dapat mengakses halaman/endpoint sesuai haknya.

## PHASE 4 – STUDENT FEATURES

Tujuan: Membangun fitur yang digunakan mahasiswa.

Tasks:

- [ ] Membuat dashboard mahasiswa.
- [ ] Membuat halaman profil mahasiswa.
- [ ] Membuat fitur mengubah profil.
- [ ] Membuat halaman daftar dosen.
- [ ] Menampilkan informasi kuota dosen (jumlah aktif, sisa kuota, status).
- [ ] Menampilkan dosen kuota penuh tetap terlihat tetapi tidak dapat dipilih.
- [ ] Membuat form pengajuan judul tugas akhir.
- [ ] Membuat fitur memilih dosen pembimbing.
- [ ] Mencegah mahasiswa memiliki lebih dari satu pengajuan berstatus `menunggu`.
- [ ] Mencegah mahasiswa yang sudah memiliki pembimbing `aktif` membuat pengajuan yang melanggar aturan.
- [ ] Mengizinkan mahasiswa mengajukan ulang jika pengajuan sebelumnya `ditolak`.
- [ ] Memastikan riwayat pengajuan tetap tersimpan dan dapat ditampilkan.
- [ ] Membuat fitur melihat status pengajuan dan alasan penolakan.
- [ ] Membuat halaman riwayat pengajuan.
- [ ] Menghubungkan frontend dengan REST API menggunakan token Sanctum.
- [ ] Menguji seluruh fitur mahasiswa.

Output:

- Mahasiswa dapat mengajukan judul tugas akhir.
- Mahasiswa dapat memilih dosen sesuai aturan kuota/ketersediaan.
- Mahasiswa dapat mengajukan ulang setelah ditolak dan melihat riwayat.
- Mahasiswa dapat melihat status pengajuan.

## PHASE 5 – KAPRODI FEATURES

Tujuan: Membangun fitur pengelolaan untuk Kaprodi.

Tasks:

- [ ] Membuat dashboard Kaprodi.
- [ ] Membuat halaman data mahasiswa.
- [ ] Membuat halaman data dosen.
- [ ] Membuat fitur menambahkan dosen.
- [ ] Membuat fitur mengubah data dosen.
- [ ] Membuat fitur menonaktifkan dosen (bukan hard delete) terutama untuk dosen dengan riwayat penugasan.
- [ ] Memastikan dosen `nonaktif` tidak tersedia untuk pengajuan baru.
- [ ] Membuat halaman daftar pengajuan.
- [ ] Membuat halaman detail pengajuan.
- [ ] Membuat fitur menyetujui pengajuan.
- [ ] Membuat fitur menolak pengajuan dengan alasan penolakan wajib/jelas.
- [ ] Membuat fitur menentukan dosen pembimbing akhir.
- [ ] Menampilkan pesan jelas saat persetujuan gagal karena kuota penuh.
- [ ] Membuat halaman riwayat keputusan.
- [ ] Menghubungkan frontend dengan REST API.
- [ ] Menguji seluruh fitur Kaprodi.

Output:

- Kaprodi dapat mengelola data dosen dengan aman.
- Kaprodi dapat memeriksa pengajuan.
- Kaprodi dapat menentukan dosen pembimbing akhir.
- Dosen dengan riwayat tidak dihapus permanen.

## PHASE 6 – QUOTA MANAGEMENT

Tujuan: Membuat pengelolaan kuota dosen.

Tasks:

- [ ] Menentukan kuota maksimal 5 mahasiswa per dosen.
- [ ] Membuat perhitungan mahasiswa bimbingan aktif (`pembimbing.status = aktif`).
- [ ] Membuat perhitungan sisa kuota.
- [ ] Menampilkan informasi kuota pada frontend.
- [ ] Membuat validasi kuota di backend.
- [ ] Memastikan pengajuan `menunggu` tidak dihitung sebagai kuota aktif.
- [ ] Memastikan pengajuan `ditolak` tidak menggunakan kuota.
- [ ] Memastikan penugasan `aktif` menggunakan satu kuota.
- [ ] Memastikan dosen kuota penuh tetap terlihat tetapi tidak dapat dipilih.
- [ ] Menguji kondisi kuota tersedia.
- [ ] Menguji kondisi kuota penuh.

Output:

- Informasi kuota tampil secara akurat.
- Dosen tidak dapat memiliki lebih dari 5 mahasiswa aktif.

## PHASE 7 – CRITICAL HARD PROBLEM

Tujuan: Mencegah pelanggaran kuota akibat permintaan bersamaan dan mencegah persetujuan ganda.

Tasks:

- [ ] Mengimplementasikan database transaction pada proses persetujuan.
- [ ] Mengimplementasikan row-level locking menggunakan `lockForUpdate()` pada baris dosen.
- [ ] Mengimplementasikan row-level locking menggunakan `lockForUpdate()` pada baris pengajuan.
- [ ] Memastikan pengajuan masih berstatus `menunggu` setelah dikunci.
- [ ] Memastikan mahasiswa belum memiliki pembimbing utama `aktif` sebelum membuat penugasan.
- [ ] Menghitung ulang kuota di dalam transaksi.
- [ ] Membuat penugasan hanya jika kuota tersedia.
- [ ] Memperbarui status pengajuan dan membuat penugasan pembimbing dalam transaksi yang sama.
- [ ] Melakukan rollback jika kuota penuh, status tidak valid, atau terjadi kesalahan.
- [ ] Mencegah penugasan pembimbing ganda.
- [ ] Mencegah persetujuan ganda pada pengajuan yang sama.
- [ ] Mengembalikan pesan error yang jelas untuk konflik kuota/status.
- [ ] Menguji persetujuan ketika dosen memiliki 4 mahasiswa aktif.
- [ ] Menguji penolakan mahasiswa keenam.
- [ ] Menguji tiga permintaan persetujuan yang masuk hampir bersamaan.
- [ ] Menguji dua permintaan approve pada pengajuan yang sama.
- [ ] Memastikan tidak ada kuota yang melebihi 5 mahasiswa.

Output:

- Sistem berhasil mencegah kelebihan kuota.
- Hanya satu mahasiswa yang berhasil mendapatkan slot terakhir.
- Persetujuan ganda dicegah.
- Integritas database tetap terjaga.

## PHASE 8 – UI/UX AND INTEGRATION

Tujuan: Menyempurnakan tampilan dan mengintegrasikan seluruh fitur.

Tasks:

- [ ] Membuat desain modern dan profesional.
- [ ] Menggunakan kombinasi warna biru dan putih.
- [ ] Membuat sidebar navigasi.
- [ ] Membuat dashboard mahasiswa.
- [ ] Membuat dashboard Kaprodi.
- [ ] Membuat tabel data yang responsif.
- [ ] Membuat form yang mudah digunakan.
- [ ] Membuat badge status untuk pengajuan, dosen, dan pembimbing.
- [ ] Membuat notifikasi berhasil dan gagal yang jelas.
- [ ] Menampilkan indikator dosen kuota penuh (terlihat, tidak dapat dipilih).
- [ ] Menampilkan pesan jelas saat Kaprodi gagal approve karena kuota penuh.
- [ ] Memastikan seluruh halaman responsif.
- [ ] Memastikan frontend dan backend terintegrasi dengan Sanctum token.

Output:

- Seluruh halaman memiliki tampilan konsisten.
- Seluruh fitur terhubung dan dapat digunakan.
- Pesan error/sukses informatif.

## PHASE 9 – FINAL TESTING

Tujuan: Memastikan seluruh sistem berjalan sesuai kebutuhan.

Tasks:

- [ ] Menguji registrasi Mahasiswa dan login Mahasiswa menggunakan NIM.
- [ ] Menguji login Kaprodi menggunakan NIP.
- [ ] Menguji password salah dan ketidakcocokan role akun dengan peran yang dipilih; token tidak boleh terbit.
- [ ] Memastikan email tidak menjadi fallback login dan Dosen tidak dapat login.
- [ ] Memastikan pengujian database hanya terhubung ke database testing dan tidak menyentuh database utama.
- [ ] Menguji autentikasi Sanctum dan pembatasan hak akses.
- [ ] Menguji pengajuan judul tugas akhir.
- [ ] Menguji persetujuan Kaprodi.
- [ ] Menguji penolakan pengajuan beserta alasan penolakan.
- [ ] Menguji pengajuan ulang setelah ditolak dan penyimpanan riwayat.
- [ ] Menguji larangan lebih dari satu pengajuan `menunggu`.
- [ ] Menguji larangan lebih dari satu pembimbing `aktif`.
- [ ] Menguji pengelolaan dosen.
- [ ] Menguji dosen nonaktif tidak dapat dipilih.
- [ ] Menguji dosen dengan riwayat tidak dihapus permanen.
- [ ] Menguji perhitungan kuota.
- [ ] Menguji mahasiswa keenam.
- [ ] Menguji race condition.
- [ ] Menguji persetujuan ganda pada pengajuan yang sama.
- [ ] Menguji integritas database.
- [ ] Memeriksa konsistensi kontrak API (request/response/status code/pesan error).
- [ ] Memperbaiki bug yang ditemukan.
- [ ] Memastikan seluruh fitur berjalan.

Output:

- Sistem siap untuk demonstrasi final project.

## PHASE 10 – DOCUMENTATION AND DELIVERY

Tujuan: Menyiapkan hasil akhir proyek.

Tasks:

- [ ] Membuat `README.md`.
- [ ] Menjelaskan cara instalasi aplikasi.
- [ ] Menjelaskan konfigurasi database.
- [ ] Menjelaskan konfigurasi Sanctum/CORS untuk frontend-backend terpisah.
- [ ] Mendokumentasikan cara seeding akun awal Kaprodi.
- [ ] Mendokumentasikan REST API (endpoint, request, response JSON, HTTP status code, error).
- [ ] Mendokumentasikan struktur database dan status domain.
- [ ] Menyiapkan bukti pengujian.
- [ ] Menyiapkan demonstrasi aplikasi.
- [ ] Memeriksa seluruh file proyek.

Output:

- Source code aplikasi.
- Dokumentasi proyek.
- Bukti pengujian.
- Aplikasi siap didemonstrasikan.

---

## FINAL PROJECT CHECKLIST

- [ ] Requirements selesai.
- [ ] Architecture selesai.
- [ ] Rules selesai.
- [ ] Tasks selesai.
- [ ] Frontend selesai.
- [ ] Backend selesai.
- [ ] Database berjalan.
- [ ] REST API berjalan.
- [ ] Autentikasi Sanctum berjalan.
- [ ] Seluruh fitur berjalan.
- [ ] Hard Problem berhasil diuji.
- [ ] Persetujuan ganda dicegah.
- [ ] Dokumentasi selesai.

Status proyek: Dalam Pengembangan (Perencanaan diperbarui, implementasi belum dimulai).

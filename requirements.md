# REQUIREMENTS.md

# Sistem Kuota dan Bimbingan Tugas Akhir

## Thesis Guidance System

## 1. Informasi Proyek

- Nama Sistem: Thesis Guidance System
- Tema: Tema 5 – Kuota dan Bimbingan Tugas Akhir
- Platform: Web Application
- Arsitektur: 3-Tier Architecture
- Tujuan: Membangun sistem informasi untuk mengelola pengajuan judul tugas akhir, pemilihan dosen pembimbing, persetujuan Kaprodi, dan pengelolaan kuota bimbingan mahasiswa.

## 2. Latar Belakang

Proses pengajuan judul tugas akhir dan penentuan dosen pembimbing membutuhkan pengelolaan data yang terstruktur. Proses manual berpotensi menyebabkan kesalahan pencatatan, ketidaksesuaian jumlah mahasiswa bimbingan, dan kelebihan kuota dosen.

Oleh karena itu, diperlukan sistem berbasis web yang dapat membantu mahasiswa mengajukan judul tugas akhir serta membantu Kaprodi mengelola dan menyetujui penentuan dosen pembimbing berdasarkan ketersediaan kuota.

## 3. Tujuan Sistem

1. Mempermudah mahasiswa mengajukan judul tugas akhir.
2. Mempermudah Kaprodi memeriksa pengajuan mahasiswa.
3. Membantu Kaprodi menentukan dosen pembimbing.
4. Menampilkan jumlah dan sisa kuota dosen.
5. Mencegah dosen membimbing lebih dari 5 mahasiswa.
6. Menjaga konsistensi data ketika beberapa pengajuan diproses bersamaan.
7. Mencegah persetujuan ganda dan pelanggaran kuota melalui validasi backend yang aman.

## 4. Aktor Sistem

### 4.1 Mahasiswa

Mahasiswa dapat:

- Melakukan registrasi akun.
- Melakukan login dan logout.
- Melihat dan mengubah profil.
- Mengajukan judul tugas akhir.
- Mengisi deskripsi judul tugas akhir.
- Memilih dosen pembimbing yang diinginkan.
- Melihat daftar dosen dan informasi kuotanya.
- Melihat status pengajuan.
- Melihat nama dosen pembimbing yang telah disetujui.
- Melihat riwayat pengajuan.
- Mengajukan ulang judul tugas akhir jika pengajuan sebelumnya ditolak.

### 4.2 Kaprodi

Kaprodi dapat:

- Melakukan login dan logout.
- Melihat dashboard Kaprodi.
- Melihat data mahasiswa.
- Menambahkan, mengubah, dan mengelola data dosen.
- Menonaktifkan dosen yang sudah memiliki riwayat penugasan.
- Melihat seluruh pengajuan mahasiswa.
- Memeriksa judul dan pilihan dosen pembimbing.
- Menyetujui atau menolak pengajuan.
- Menentukan dosen pembimbing akhir.
- Melihat jumlah mahasiswa bimbingan setiap dosen.
- Melihat sisa kuota dosen.
- Melihat riwayat persetujuan dan penolakan.

Catatan:

- Hanya Mahasiswa dan Kaprodi yang memiliki akun dan dapat login.
- Akun awal Kaprodi dibuat melalui database seeder; tidak ada registrasi publik untuk Kaprodi.
- Dosen tidak memiliki akun login dan hanya merupakan data yang dikelola oleh Kaprodi.

## 5. Kebutuhan Fungsional

### 5.1 Autentikasi

- FR-01: Sistem menyediakan registrasi akun Mahasiswa.
- FR-02: Mahasiswa login menggunakan NIM dan password; Kaprodi login menggunakan NIP dan password.
- FR-03: Halaman login berupa satu halaman dengan pilihan peran Mahasiswa dan Kaprodi. Label serta placeholder username berubah mengikuti peran yang dipilih.
- FR-04: Backend mencari akun Mahasiswa berdasarkan NIM dan akun Kaprodi berdasarkan NIP; login menggunakan email tidak tersedia sebagai fallback.
- FR-05: Backend wajib memeriksa bahwa role akun cocok dengan peran yang dipilih. Pilihan peran dari frontend hanya menjadi konteks pencarian dan tidak boleh menjadi dasar pemberian hak akses.
- FR-06: Sistem menyediakan logout dan membatasi akses endpoint berdasarkan role akun yang telah diautentikasi.
- FR-07: Sistem menggunakan Laravel Sanctum dengan token untuk autentikasi REST API antara frontend dan backend yang terpisah. Token hanya diterbitkan setelah kredensial dan role akun terverifikasi.

### 5.2 Pengelolaan Mahasiswa

- FR-08: Mahasiswa dapat melihat profil.
- FR-09: Mahasiswa dapat mengubah profil.
- FR-10: Kaprodi dapat melihat daftar mahasiswa.

### 5.3 Pengajuan Tugas Akhir

- FR-11: Mahasiswa dapat mengajukan judul tugas akhir.
- FR-12: Mahasiswa dapat mengisi deskripsi judul.
- FR-13: Mahasiswa dapat memilih dosen pembimbing.
- FR-14: Sistem menyimpan pengajuan dengan status menunggu.
- FR-15: Mahasiswa dapat melihat status pengajuan.
- FR-16: Mahasiswa dapat melihat alasan penolakan.
- FR-17: Mahasiswa dapat mengajukan ulang jika pengajuan sebelumnya ditolak.
- FR-18: Sistem harus menyimpan riwayat pengajuan mahasiswa.
- FR-19: Sistem tidak boleh mengizinkan mahasiswa memiliki lebih dari satu pengajuan berstatus menunggu.
- FR-20: Sistem tidak boleh mengizinkan mahasiswa yang sudah memiliki pembimbing utama aktif membuat pengajuan baru yang melanggar aturan penugasan.

### 5.4 Pengelolaan Dosen

- FR-21: Kaprodi dapat menambahkan data dosen.
- FR-22: Kaprodi dapat mengubah data dosen.
- FR-23: Kaprodi dapat melihat daftar dosen.
- FR-24: Sistem menampilkan jumlah mahasiswa bimbingan.
- FR-25: Sistem menampilkan sisa kuota dosen.
- FR-26: Status dosen terdiri dari aktif dan nonaktif.
- FR-27: Dosen yang sudah memiliki riwayat penugasan tidak boleh dihapus permanen; dosen tersebut hanya dapat dinonaktifkan.
- FR-28: Dosen dengan kuota penuh tetap terlihat di frontend, tetapi tidak dapat dipilih mahasiswa.

### 5.5 Persetujuan Pengajuan

- FR-29: Kaprodi dapat melihat seluruh pengajuan.
- FR-30: Kaprodi dapat memeriksa judul dan pilihan dosen.
- FR-31: Kaprodi dapat menyetujui atau menolak pengajuan.
- FR-32: Kaprodi dapat menentukan dosen pembimbing akhir.
- FR-33: Sistem menyimpan hasil keputusan.
- FR-34: Mahasiswa dapat melihat hasil keputusan.
- FR-35: Kaprodi harus menerima pesan yang jelas ketika persetujuan gagal karena kuota dosen penuh.
- FR-36: Sistem harus menolak persetujuan ganda pada pengajuan yang sama.

### 5.6 Pengelolaan Kuota

- FR-37: Setiap dosen memiliki kuota maksimal 5 mahasiswa.
- FR-38: Sistem menghitung mahasiswa bimbingan aktif.
- FR-39: Sistem menampilkan sisa kuota dosen.
- FR-40: Sistem menolak persetujuan jika kuota penuh.
- FR-41: Backend melakukan validasi kuota sebelum persetujuan.
- FR-42: Sistem mencegah kelebihan kuota akibat permintaan bersamaan.
- FR-43: Sistem menjaga konsistensi data penugasan dosen.
- FR-44: Status pembimbing terdiri dari aktif dan selesai.

## 6. Kebutuhan Nonfungsional

### 6.1 Keamanan

- Password disimpan menggunakan hashing.
- Akses halaman dan endpoint dibatasi berdasarkan role akun yang diverifikasi backend.
- Semua input divalidasi pada backend.
- Mahasiswa hanya dapat mengakses data miliknya.
- API memiliki autentikasi dan otorisasi menggunakan Laravel Sanctum token.
- Token Sanctum hanya diberikan setelah password dan kecocokan role akun berhasil diverifikasi, lalu harus dikirim pada request API yang dilindungi.
- Backend tidak boleh mempercayai pilihan peran dari frontend sebagai pemberian hak akses.
- Login tidak menggunakan email sebagai fallback; akun Dosen tidak dapat login.

### 6.2 Kinerja

- Sistem dapat menampilkan data dengan baik.
- Proses persetujuan menjaga konsistensi data.
- Sistem dapat menangani permintaan bersamaan.
- Validasi kuota dan status pengajuan dilakukan secara atomik di backend.

### 6.3 Kemudahan Penggunaan

- Tampilan modern dan responsif.
- Navigasi sederhana.
- Informasi status pengajuan mudah ditemukan.
- Pesan kesalahan mudah dipahami.
- Dosen kuota penuh tetap ditampilkan dengan indikator jelas dan tidak dapat dipilih.
- Pesan kegagalan persetujuan karena kuota penuh harus jelas dan informatif bagi Kaprodi.

### 6.4 Integritas Data

- Data mahasiswa, dosen, pengajuan, dan pembimbing saling berhubungan.
- Persetujuan menggunakan database transaction.
- Sistem menggunakan row-level locking pada data dosen dan pengajuan untuk mencegah race condition dan persetujuan ganda.
- Jumlah mahasiswa aktif setiap dosen tidak boleh melebihi 5.
- Validasi penugasan pembimbing aktif dilakukan secara aman di backend.
- Semua pengujian yang menggunakan database harus diarahkan ke database testing dan tidak boleh menggunakan database utama.

### 6.5 Kontrak API

- REST API menggunakan format JSON untuk request dan response.
- Endpoint harus menggunakan HTTP status code yang sesuai.
- Respons error harus menyertakan pesan yang jelas, termasuk alasan penolakan dan pesan kegagalan validasi/kuota.
- Kontrak endpoint kritis (terutama persetujuan/penolakan) harus terdokumentasi secara konsisten.

## 7. Aturan Bisnis

1. Setiap mahasiswa harus memiliki akun.
2. Hanya mahasiswa yang dapat mengajukan judul tugas akhir.
3. Setiap pengajuan diperiksa oleh Kaprodi.
4. Mahasiswa dapat memilih dosen yang diinginkan, tetapi keputusan akhir berada pada Kaprodi.
5. Status dosen adalah `aktif` atau `nonaktif`.
6. Status pengajuan adalah `menunggu`, `disetujui`, atau `ditolak`.
7. Status pembimbing adalah `aktif` atau `selesai`.
8. Maksimal mahasiswa bimbingan setiap dosen adalah 5 orang.
9. Pengajuan yang menunggu persetujuan tidak dihitung sebagai mahasiswa aktif.
10. Pengajuan yang ditolak tidak mengurangi kuota.
11. Pengajuan yang disetujui dan memiliki penugasan pembimbing aktif menggunakan satu kuota.
12. Setiap mahasiswa hanya boleh memiliki satu dosen pembimbing utama yang aktif.
13. Mahasiswa tidak boleh memiliki lebih dari satu pengajuan berstatus menunggu.
14. Mahasiswa boleh mengajukan ulang jika pengajuan sebelumnya ditolak; riwayat pengajuan harus tetap tersimpan.
15. Persetujuan mahasiswa keenam harus ditolak.
16. Validasi kuota wajib dilakukan di backend.
17. Proses persetujuan harus menggunakan transaksi database dan row-level locking pada data dosen serta pengajuan.
18. Dosen dengan kuota penuh tetap terlihat di frontend, tetapi tidak dapat dipilih mahasiswa.
19. Dosen yang sudah memiliki riwayat penugasan tidak boleh dihapus permanen; gunakan status nonaktif.
20. Akun awal Kaprodi dibuat melalui database seeder; tidak ada registrasi publik Kaprodi.
21. Kaprodi harus menerima pesan yang jelas ketika persetujuan gagal karena kuota penuh.
22. Sistem harus menolak persetujuan ganda pada pengajuan yang sama.

## 8. Skenario Pengujian Utama (Hard Problem)

### Skenario 1: Kuota Belum Penuh

Kondisi:

- Dosen A memiliki 3 mahasiswa aktif.
- Kaprodi menyetujui satu mahasiswa baru.

Hasil:

- Pengajuan berhasil.
- Jumlah mahasiswa menjadi 4.
- Sisa kuota menjadi 1.

### Skenario 2: Kuota Tepat Penuh

Kondisi:

- Dosen A memiliki 4 mahasiswa aktif.
- Kaprodi menyetujui satu mahasiswa baru.

Hasil:

- Pengajuan berhasil.
- Jumlah mahasiswa menjadi 5.
- Sisa kuota menjadi 0.

### Skenario 3: Kuota Sudah Penuh

Kondisi:

- Dosen A memiliki 5 mahasiswa aktif.
- Kaprodi mencoba menyetujui mahasiswa baru.

Hasil:

- Persetujuan ditolak.
- Jumlah mahasiswa tetap 5.
- Sistem menampilkan pesan kuota dosen penuh yang jelas kepada Kaprodi.

### Skenario 4: Persetujuan Bersamaan (Race Condition)

Kondisi:

- Dosen A memiliki 4 mahasiswa aktif.
- Tiga mahasiswa mengajukan pilihan dosen A.
- Kaprodi memproses persetujuan secara hampir bersamaan.

Hasil:

- Hanya satu pengajuan yang berhasil mendapatkan kuota terakhir.
- Dua pengajuan lainnya tidak boleh disetujui kepada Dosen A.
- Jumlah mahasiswa aktif tetap maksimal 5.
- Tidak terjadi inkonsistensi database.

### Skenario 5: Persetujuan Ganda pada Pengajuan yang Sama

Kondisi:

- Satu pengajuan berstatus menunggu diproses approve dua kali secara hampir bersamaan.

Hasil:

- Hanya satu proses persetujuan yang berhasil.
- Proses kedua ditolak karena status pengajuan tidak lagi valid untuk disetujui.
- Tidak terbentuk penugasan pembimbing ganda.

### Skenario 6: Pengajuan Ulang Setelah Ditolak

Kondisi:

- Mahasiswa memiliki pengajuan sebelumnya berstatus ditolak.
- Mahasiswa mengajukan judul baru.

Hasil:

- Pengajuan baru dapat dibuat dengan status menunggu.
- Riwayat pengajuan lama tetap tersimpan.

## 9. Teknologi yang Digunakan

### Frontend

- HTML5
- CSS3
- Vue.js 3
- Vite
- Fetch API

### Backend

- PHP
- Laravel Framework
- REST API
- Laravel Sanctum (token authentication)

### Database

- MySQL
- Relational Database
- Database Transaction
- Row-Level Locking

### Development Tools

- Visual Studio Code
- OpenCode
- XAMPP
- Git

## 10. Batasan Sistem

1. Sistem berbentuk aplikasi berbasis web.
2. Sistem memiliki dua role, yaitu mahasiswa dan Kaprodi.
3. Dosen dikelola sebagai data pembimbing oleh Kaprodi dan tidak memiliki akun login.
4. Sistem berfokus pada pengajuan judul, penentuan dosen pembimbing, dan pengelolaan kuota.
5. Maksimal mahasiswa bimbingan setiap dosen adalah 5 orang.
6. Setiap mahasiswa memiliki satu dosen pembimbing utama.
7. Sistem belum mencakup pengelolaan nilai, sidang, dan wisuda.
8. Akun Kaprodi awal dibuat melalui database seeder; tidak ada registrasi publik Kaprodi.

## 11. Kriteria Keberhasilan

Sistem dinyatakan berhasil apabila:

1. Mahasiswa dapat registrasi dan login.
2. Mahasiswa dapat mengajukan judul tugas akhir.
3. Kaprodi dapat memeriksa pengajuan.
4. Kaprodi dapat menentukan dosen pembimbing.
5. Sistem dapat menampilkan jumlah dan sisa kuota.
6. Sistem menolak persetujuan mahasiswa keenam.
7. Sistem mencegah kelebihan kuota ketika terjadi permintaan bersamaan.
8. Sistem mencegah persetujuan ganda pada pengajuan yang sama.
9. Sistem menolak pengajuan baru jika mahasiswa masih memiliki pengajuan menunggu atau pembimbing aktif sesuai aturan.
10. Mahasiswa dapat mengajukan ulang setelah ditolak dan riwayat tetap tersimpan.
11. Dosen dengan riwayat penugasan tidak dihapus permanen, melainkan dinonaktifkan.
12. Seluruh fitur dapat digunakan melalui frontend dan REST API dengan autentikasi Sanctum.

---

Dokumen ini menjadi acuan utama pengembangan Thesis Guidance System. Seluruh implementasi harus mengikuti kebutuhan fungsional, nonfungsional, aturan bisnis, dan skenario pengujian yang telah ditentukan.

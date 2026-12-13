# SIBITA – Sistem Bimbingan Tugas Akhir

## 📌 Tentang SIBITA

**SIBITA (Sistem Bimbingan Tugas Akhir)** merupakan aplikasi berbasis web yang dikembangkan untuk mendukung proses pengelolaan bimbingan tugas akhir mahasiswa. Sistem ini dirancang untuk membantu proses pengajuan judul tugas akhir, pemilihan dosen pembimbing, pengelolaan data akademik, serta pengaturan kuota dosen pembimbing.

Melalui SIBITA, mahasiswa dapat melakukan pengajuan judul tugas akhir secara online dan memantau status pengajuannya. Sementara itu, Ketua Program Studi (Kaprodi) dapat mengelola data mahasiswa, data dosen, memeriksa pengajuan, memberikan keputusan, serta menentukan dosen pembimbing berdasarkan ketersediaan kuota.

SIBITA dikembangkan untuk membuat proses administrasi bimbingan tugas akhir menjadi lebih terstruktur, transparan, dan efisien.

## 🎯 Tujuan Pengembangan

Pengembangan aplikasi SIBITA memiliki beberapa tujuan, yaitu:

1. Mempermudah mahasiswa dalam mengajukan judul atau proposal tugas akhir.
2. Memudahkan Kaprodi dalam mengelola dan memproses pengajuan mahasiswa.
3. Membantu pengelolaan data mahasiswa dan dosen secara terpusat.
4. Mengatur pembagian mahasiswa kepada dosen pembimbing berdasarkan batas kuota.
5. Mencegah terjadinya kelebihan kuota dosen melalui validasi alokasi.
6. Menyediakan informasi status pengajuan dan riwayat keputusan akademik.
7. Meningkatkan efektivitas dan keteraturan proses administrasi bimbingan tugas akhir.

## 👥 Pengguna Sistem

SIBITA memiliki dua jenis pengguna utama:

### 1. Mahasiswa

Mahasiswa merupakan pengguna yang mengajukan judul tugas akhir dan mengikuti proses penentuan dosen pembimbing.

Hak akses mahasiswa meliputi:
- Melakukan registrasi akun.
- Login menggunakan NIM dan kata sandi.
- Melihat informasi dan dashboard mahasiswa.
- Mengajukan judul atau proposal tugas akhir.
- Memilih dosen pembimbing yang tersedia.
- Melihat status pengajuan.
- Melihat informasi dosen pembimbing setelah pengajuan disetujui.
- Melihat notifikasi terkait proses pengajuan.

### 2. Ketua Program Studi (Kaprodi)

Kaprodi merupakan pengguna yang bertanggung jawab mengelola proses administrasi pengajuan dan penentuan dosen pembimbing.

Hak akses Kaprodi meliputi:
- Login menggunakan NIP dan kata sandi.
- Melihat dashboard pengelolaan akademik.
- Mengelola data mahasiswa.
- Mengelola data dosen.
- Melihat daftar pengajuan tugas akhir.
- Memeriksa detail pengajuan mahasiswa.
- Menyetujui atau menolak pengajuan.
- Menentukan dosen pembimbing.
- Memantau kapasitas dan kuota dosen.
- Melihat riwayat keputusan akademik.
- Melihat notifikasi terkait aktivitas pengajuan.

## ✨ Fitur Utama

| Fitur | Deskripsi |
|---|---|
| Autentikasi | Login berdasarkan jenis akun mahasiswa dan Kaprodi. |
| Registrasi Mahasiswa | Pendaftaran akun mahasiswa untuk mengakses sistem. |
| Dashboard | Menampilkan informasi sesuai hak akses pengguna. |
| Pengelolaan Mahasiswa | Mengelola informasi dan data mahasiswa. |
| Pengelolaan Dosen | Mengelola informasi dosen pembimbing. |
| Pengajuan Tugas Akhir | Memfasilitasi mahasiswa mengajukan judul tugas akhir. |
| Pemilihan Dosen | Mahasiswa memilih dosen pembimbing sesuai ketersediaan kuota. |
| Validasi Alokasi | Memastikan jumlah mahasiswa yang disetujui tidak melebihi kapasitas dosen. |
| Keputusan Pengajuan | Kaprodi dapat menyetujui atau menolak pengajuan. |
| Riwayat Keputusan | Menyimpan informasi keputusan terhadap pengajuan mahasiswa. |
| Notifikasi | Menyampaikan informasi terkait aktivitas dan status pengajuan. |

## ⚙️ Aturan Bisnis dan Validasi Kuota

Salah satu fokus utama pengembangan SIBITA adalah pengelolaan kuota dosen pembimbing.

Sistem menerapkan batas maksimal **5 mahasiswa aktif untuk setiap dosen pembimbing**.

Aturan pengelolaan kuota meliputi:

1. Setiap dosen memiliki kapasitas maksimal lima mahasiswa aktif.
2. Pengajuan yang masih berstatus Menunggu tidak langsung mengurangi kuota dosen.
3. Kuota hanya bertambah ketika Kaprodi menyetujui pengajuan mahasiswa.
4. Sebelum persetujuan dilakukan, sistem memeriksa kembali ketersediaan kuota dosen.
5. Apabila kuota telah mencapai batas maksimal, pengajuan berikutnya tidak dapat disetujui untuk dosen tersebut.
6. Jika beberapa mahasiswa memilih dosen yang sama ketika kuota hampir penuh, sistem harus memastikan persetujuan tidak menyebabkan kelebihan kapasitas.
7. Ketika satu pengajuan disetujui dan kuota dosen menjadi penuh, pengajuan lain yang masih Menunggu untuk dosen tersebut secara otomatis ditolak.
8. Pengajuan yang otomatis ditolak memperoleh keterangan penolakan **"Kuota dosen telah penuh"**.
9. Proses validasi dilakukan melalui REST API dan pengelolaan transaksi database agar perubahan alokasi tetap konsisten.

### Contoh Skenario Validasi Kuota

Misalnya, Dosen A memiliki empat mahasiswa aktif dari kapasitas maksimal lima mahasiswa.

Terdapat tiga mahasiswa yang mengajukan tugas akhir dengan memilih Dosen A.

| Mahasiswa | Status Awal | Hasil Keputusan |
|---|---|---|
| Mahasiswa 1 | Menunggu | Disetujui |
| Mahasiswa 2 | Menunggu | Ditolak otomatis |
| Mahasiswa 3 | Menunggu | Ditolak otomatis |

Hasil akhir:

- Kuota awal: 4/5 mahasiswa.
- Satu mahasiswa disetujui.
- Dua pengajuan lainnya otomatis ditolak.
- Kuota akhir: 5/5 mahasiswa.
- Tidak ada pengajuan yang tetap berstatus Menunggu untuk dosen tersebut akibat kuota penuh.

Dengan mekanisme ini, sistem dapat mencegah terjadinya pelanggaran batas maksimal kuota dosen, termasuk ketika terdapat beberapa pengajuan dalam waktu berdekatan.

## 🔄 Alur Penggunaan Sistem

### Alur Mahasiswa

1. Mahasiswa membuka halaman utama SIBITA.
2. Mahasiswa memilih menu Masuk.
3. Mahasiswa login menggunakan NIM dan kata sandi.
4. Mahasiswa masuk ke dashboard.
5. Mahasiswa mengisi dan mengirim pengajuan judul tugas akhir.
6. Mahasiswa memilih dosen pembimbing yang tersedia.
7. Sistem menyimpan pengajuan dengan status Menunggu.
8. Mahasiswa menunggu keputusan dari Kaprodi.
9. Mahasiswa menerima informasi hasil keputusan pengajuan.

### Alur Kaprodi

1. Kaprodi membuka halaman login SIBITA.
2. Kaprodi login menggunakan NIP dan kata sandi.
3. Kaprodi masuk ke dashboard pengelolaan akademik.
4. Kaprodi memeriksa daftar pengajuan mahasiswa.
5. Kaprodi melihat detail pengajuan dan dosen yang diusulkan.
6. Kaprodi memberikan keputusan berupa persetujuan atau penolakan.
7. Sistem melakukan validasi kuota dosen sebelum menyimpan persetujuan.
8. Jika kuota menjadi penuh, sistem secara otomatis menolak pengajuan lain yang masih menunggu untuk dosen tersebut.
9. Keputusan disimpan dan ditampilkan pada riwayat keputusan akademik.

## 🛠️ Teknologi yang Digunakan

SIBITA dikembangkan menggunakan teknologi berikut:

| Teknologi | Kegunaan |
|---|---|
| Laravel 13 | Pengembangan backend dan REST API. |
| PHP | Bahasa pemrograman backend. |
| Vue.js 3 | Pengembangan antarmuka frontend. |
| Vite | Development server dan build frontend. |
| MySQL | Pengelolaan basis data relasional. |
| HTML5 | Struktur halaman web. |
| CSS3 | Pengaturan tampilan dan desain antarmuka. |
| JavaScript | Interaksi dan logika frontend. |
| Git & GitHub | Pengelolaan versi dan kolaborasi pengembangan. |
| XAMPP | Lingkungan server lokal untuk pengembangan. |

## 🏗️ Arsitektur Sistem

SIBITA menggunakan pendekatan pemisahan frontend dan backend yang saling berkomunikasi melalui REST API.

Gambaran arsitektur:

```text
             PENGGUNA
                 |
                 v
          FRONTEND (VUE 3)
                 |
                 v
             REST API
                 |
                 v
          BACKEND (LARAVEL)
                 |
                 v
          VALIDASI BISNIS
                 |
                 v
          DATABASE MYSQL
```

**Penjelasan:**

- **Frontend:** Menampilkan antarmuka dan menerima interaksi pengguna melalui Vue.js.
- **REST API:** Menjadi penghubung komunikasi antara frontend dan backend.
- **Backend:** Menangani autentikasi, pengelolaan data, pengajuan, keputusan, dan validasi alokasi.
- **Database:** Menyimpan data pengguna, mahasiswa, dosen, pengajuan, pembimbing, dan informasi terkait lainnya.

## 📂 Struktur Folder Proyek

Struktur utama proyek SIBITA:

```text
Thesis Guidance System/
│
├── backend/
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/
│   │   ├── api.php
│   │   └── web.php
│   ├── storage/
│   ├── tests/
│   ├── artisan
│   ├── composer.json
│   └── .env.example
│
├── frontend/
│   ├── public/
│   ├── src/
│   │   ├── assets/
│   │   ├── components/
│   │   ├── views/
│   │   ├── router/
│   │   └── services/
│   ├── package.json
│   └── vite.config.js
│
└── README.md
```

*Catatan: Struktur di atas merupakan gambaran direktori utama. Rincian folder dapat menyesuaikan implementasi aktual proyek.*

## 💻 Persyaratan Sistem

Sebelum menjalankan aplikasi, pastikan perangkat telah memiliki:

- PHP yang kompatibel dengan Laravel 13.
- Composer.
- Node.js dan NPM.
- MySQL atau MariaDB.
- XAMPP.
- Git.
- Browser modern seperti Google Chrome.

## 🚀 Cara Instalasi dan Menjalankan Proyek

### 1. Clone Repository

```bash
git clone https://github.com/nita040405/Sibita.git
```

Masuk ke direktori proyek:

```bash
cd Sibita
```

### 2. Menjalankan Backend

Masuk ke folder backend:

```bash
cd backend
```

Install dependency Laravel:

```bash
composer install
```

Salin file konfigurasi:

```bash
copy .env.example .env
```

Buat application key:

```bash
php artisan key:generate
```

Atur konfigurasi database pada file `.env` sesuai database lokal yang digunakan.

Contoh:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=thesis_guidance_system
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan migrasi database sesuai kondisi database dan panduan proyek:

```bash
php artisan migrate
```

Jalankan server backend:

```bash
php artisan serve
```

Backend secara default dapat diakses melalui:

```text
http://127.0.0.1:8000
```

### 3. Menjalankan Frontend

Buka terminal baru dan masuk ke folder frontend:

```bash
cd frontend
```

Install dependency:

```bash
npm install
```

Jalankan frontend:

```bash
npm run dev
```

Frontend secara default dapat diakses melalui:

```text
http://localhost:5173
```

Pastikan konfigurasi alamat REST API pada frontend telah sesuai dengan alamat backend yang sedang dijalankan.

## 🔐 Keamanan dan Konsistensi Data

Dalam pengembangan SIBITA, pengelolaan akses dan konsistensi data menjadi bagian penting.

Beberapa aspek yang diperhatikan meliputi:

- Pembagian hak akses berdasarkan jenis pengguna.
- Validasi data pada sisi backend.
- Penggunaan REST API untuk komunikasi frontend dan backend.
- Validasi kapasitas dosen sebelum persetujuan pengajuan.
- Penggunaan transaksi database untuk menjaga konsistensi perubahan alokasi.
- Pencegahan persetujuan yang menyebabkan kuota dosen melebihi batas maksimal.

## 🧪 Pengujian Sistem

Pengujian dilakukan untuk memastikan fitur sistem berjalan sesuai aturan bisnis yang telah ditentukan.

Salah satu pengujian penting adalah pengujian validasi kuota dosen melalui skenario:

- Kuota dosen berada pada kondisi 4/5.
- Tiga mahasiswa mengajukan judul dengan memilih dosen yang sama.
- Kaprodi menyetujui satu pengajuan.
- Dua pengajuan lainnya harus otomatis ditolak.
- Kuota akhir harus tetap 5/5.

Pengujian juga memperhatikan status pengajuan, alasan penolakan, konsistensi data, dan tidak terjadinya kelebihan kuota.

## 🎨 Tampilan Aplikasi

SIBITA menggunakan desain antarmuka dengan nuansa hijau yang terinspirasi dari identitas visual Universitas Islam Negeri Sultan Aji Muhammad Idris Samarinda.

Tampilan dirancang agar sederhana, modern, responsif, dan mudah digunakan oleh mahasiswa maupun Kaprodi.

## 🎓 Informasi Pengembangan

**Nama Aplikasi:** SIBITA (Sistem Bimbingan Tugas Akhir)

**Jenis Aplikasi:** Sistem Informasi Berbasis Web

**Tema Proyek:** Kuota dan Bimbingan Tugas Akhir (Thesis Guidance System)

**Platform:** Web Application

**Metode Komunikasi:** REST API

**Database:** MySQL

**Backend:** Laravel 13

**Frontend:** Vue.js 3

## 📌 Pengembangan Selanjutnya

Pengembangan SIBITA dapat dilanjutkan dengan beberapa peningkatan, seperti:

- Penyempurnaan fitur administrasi bimbingan tugas akhir.
- Pengembangan laporan dan rekapitulasi pengajuan.
- Peningkatan sistem notifikasi.
- Penyempurnaan keamanan dan pengelolaan hak akses.
- Pengembangan fitur pemantauan proses bimbingan.

## 📄 Lisensi

Proyek SIBITA dikembangkan untuk keperluan proyek akademik dan pembelajaran dalam bidang Sistem Informasi.

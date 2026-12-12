# ARCHITECTURE.md

# Sistem Kuota dan Bimbingan Tugas Akhir

## Thesis Guidance System

## 1. Gambaran Umum Arsitektur

Sistem Kuota dan Bimbingan Tugas Akhir dibangun menggunakan arsitektur 3-Tier yang terdiri dari Presentation Layer, Application Layer, dan Data Layer.

Ketiga lapisan tersebut memiliki fungsi berbeda tetapi saling terhubung untuk menjalankan sistem.

Arsitektur yang digunakan:

1. Presentation Layer: Vue.js 3 dengan Vite sebagai development server dan build tool, HTML5, CSS3, dan JavaScript.
2. Application Layer: Laravel sebagai backend dan REST API.
3. Data Layer: MySQL sebagai database relasional.

Komunikasi antara frontend dan backend menggunakan REST API berbasis JSON dengan autentikasi token Laravel Sanctum.

## 2. Struktur Arsitektur 3-Tier

### 2.1 Presentation Layer (Frontend)

Presentation Layer merupakan bagian antarmuka yang digunakan oleh mahasiswa dan Kaprodi.

Teknologi:

- HTML5
- CSS3
- Vue.js 3
- Vite
- Fetch API

Komponen:

- Satu halaman login dengan pilihan peran Mahasiswa atau Kaprodi.
- Label dan placeholder username pada halaman login berubah sesuai peran: NIM untuk Mahasiswa dan NIP untuk Kaprodi.
- Halaman registrasi Mahasiswa.
- Dashboard mahasiswa.
- Dashboard Kaprodi.
- Halaman pengajuan judul tugas akhir.
- Halaman daftar dosen.
- Halaman informasi kuota.
- Halaman pengelolaan pengajuan.
- Halaman riwayat pengajuan.

Tugas utama:

- Menampilkan informasi kepada pengguna.
- Mengirim permintaan ke backend melalui REST API.
- Mengirim pilihan peran sebagai konteks login, bukan sebagai bukti otorisasi.
- Menyertakan token Sanctum pada request yang membutuhkan autentikasi.
- Menampilkan hasil pemrosesan backend.
- Melakukan validasi input dasar sebelum dikirim.
- Menampilkan dosen dengan kuota penuh sebagai informasi, tetapi menonaktifkan opsi pemilihan.
- Menampilkan pesan kesalahan yang jelas, termasuk kegagalan persetujuan karena kuota penuh.

### 2.2 Application Layer (Backend)

Application Layer merupakan bagian yang menangani logika bisnis dan proses sistem.

Teknologi:

- PHP
- Laravel Framework
- REST API
- Laravel Sanctum

Komponen:

- Routes API untuk menentukan endpoint.
- Controller untuk menangani permintaan.
- Model untuk mengelola data database.
- Middleware untuk autentikasi dan hak akses.
- Validation untuk memeriksa data masukan.
- Service untuk menangani proses bisnis penting.
- Seeder untuk membuat akun awal Kaprodi.

Tugas utama:

- Mengelola autentikasi pengguna berbasis token Sanctum.
- Memproses pengajuan judul tugas akhir.
- Memeriksa hak akses mahasiswa dan Kaprodi.
- Mengelola data dosen dan mahasiswa.
- Memproses persetujuan pengajuan.
- Melakukan validasi kuota dosen.
- Memastikan mahasiswa tidak memiliki lebih dari satu pengajuan menunggu atau lebih dari satu pembimbing utama aktif.
- Menangani database transaction dan row-level locking pada data dosen dan pengajuan.
- Mencegah persetujuan ganda dan race condition.

### 2.3 Data Layer (Database)

Data Layer merupakan bagian yang bertanggung jawab menyimpan dan mengelola data sistem.

Teknologi:

- MySQL
- Relational Database
- InnoDB Storage Engine

Tabel utama:

1. users: Menyimpan akun pengguna dan role.
2. mahasiswa: Menyimpan informasi mahasiswa.
3. dosen: Menyimpan informasi dosen pembimbing.
4. pengajuan: Menyimpan data pengajuan judul tugas akhir.
5. pembimbing: Menyimpan data penugasan dosen pembimbing.
6. personal_access_tokens: Tabel Sanctum untuk menyimpan token API (disediakan melalui migrasi Sanctum yang tersedia; penerapan migrasi mengikuti persetujuan database).

Tugas utama:

- Menyimpan data pengguna.
- Menyimpan data mahasiswa dan dosen.
- Menyimpan pengajuan tugas akhir.
- Menyimpan penugasan dosen pembimbing.
- Menjaga hubungan antar tabel.
- Menjaga integritas data melalui transaksi database.

## 3. Alur Komunikasi Sistem

Alur komunikasi sistem adalah sebagai berikut:

1. Pengguna membuka aplikasi melalui browser.
2. Frontend menampilkan halaman sesuai hak akses pengguna.
3. Pengguna melakukan tindakan seperti login, mengajukan judul, atau memeriksa pengajuan.
4. Frontend mengirimkan permintaan menggunakan Fetch API.
5. Untuk endpoint terlindungi, frontend menyertakan header `Authorization: Bearer <token>`.
6. Backend Laravel menerima permintaan melalui REST API.
7. Middleware Sanctum dan middleware role memeriksa autentikasi serta hak akses.
8. Validation memeriksa data masukan.
9. Controller/Service memproses logika bisnis.
10. Model berkomunikasi dengan database MySQL.
11. Database mengembalikan hasil pemrosesan.
12. Backend mengirimkan respons dalam format JSON dengan HTTP status code yang sesuai.
13. Frontend menampilkan hasil kepada pengguna.

## 4. Rancangan Database

### 4.1 Tabel Users

Fungsi: Menyimpan informasi akun pengguna Mahasiswa dan Kaprodi.

Kolom:

- id
- name
- email (unique; dapat dipakai sebagai data kontak/registrasi, bukan sebagai identitas login)
- password
- role
- nip (unique, nullable; wajib diisi untuk akun ber-role `kaprodi`, null untuk akun non-Kaprodi)
- created_at
- updated_at

Role pengguna:

- `mahasiswa`
- `kaprodi`

Keterangan:

- NIM tetap disimpan pada tabel `mahasiswa`; akun Mahasiswa ditemukan melalui profil Mahasiswa yang terhubung ke `users`.
- NIP Kaprodi direncanakan disimpan pada `users.nip` dan harus unik. Kolom nullable memungkinkan akun non-Kaprodi tidak memiliki NIP.
- Keberadaan NIP diwajibkan oleh validasi aplikasi untuk akun ber-role `kaprodi`.
- Akun Kaprodi awal dibuat melalui database seeder.
- Tidak ada registrasi publik untuk role Kaprodi.
- Dosen adalah data domain yang dikelola Kaprodi dan tidak memiliki akun login.

### 4.2 Tabel Mahasiswa

Fungsi: Menyimpan informasi identitas mahasiswa.

Kolom:

- id
- user_id (foreign key, unique)
- nim (unique)
- nama
- program_studi
- angkatan
- created_at
- updated_at

Relasi:

- Satu akun pengguna memiliki satu data mahasiswa.

### 4.3 Tabel Dosen

Fungsi: Menyimpan informasi dosen pembimbing.

Kolom:

- id
- nidn (unique)
- nama
- email (unique, nullable jika diperlukan oleh kebijakan data)
- bidang_keahlian
- status
- created_at
- updated_at

Nilai status dosen:

- `aktif`
- `nonaktif`

Keterangan:

- Setiap dosen memiliki kuota maksimal 5 mahasiswa bimbingan aktif.
- Dosen berstatus `nonaktif` tidak dapat dipilih pada pengajuan baru.
- Dosen yang sudah memiliki riwayat penugasan tidak boleh dihapus permanen; gunakan status `nonaktif`.

### 4.4 Tabel Pengajuan

Fungsi: Menyimpan pengajuan judul tugas akhir mahasiswa.

Kolom:

- id
- mahasiswa_id (foreign key)
- judul
- deskripsi
- dosen_pilihan_id (foreign key ke dosen)
- status
- alasan_penolakan (nullable)
- created_at
- updated_at

Status pengajuan:

- `menunggu`
- `disetujui`
- `ditolak`

Keterangan:

- Dosen pilihan merupakan dosen yang diajukan mahasiswa.
- Dosen pembimbing akhir ditentukan oleh Kaprodi melalui proses persetujuan.
- Mahasiswa boleh mengajukan ulang jika pengajuan sebelumnya ditolak; riwayat pengajuan lama tetap tersimpan.
- Mahasiswa tidak boleh memiliki lebih dari satu pengajuan berstatus `menunggu`.
- Persetujuan hanya boleh diproses jika pengajuan masih berstatus `menunggu`.

### 4.5 Tabel Pembimbing

Fungsi: Menyimpan data penugasan dosen pembimbing yang telah disetujui.

Kolom:

- id
- mahasiswa_id (foreign key)
- dosen_id (foreign key)
- pengajuan_id (foreign key, unique)
- status
- tanggal_penetapan
- created_at
- updated_at

Nilai status pembimbing:

- `aktif`
- `selesai`

Keterangan:

- Penugasan berstatus `aktif` dihitung sebagai penggunaan kuota dosen.
- Satu mahasiswa hanya boleh memiliki satu pembimbing utama berstatus `aktif`.
- Satu dosen maksimal memiliki 5 mahasiswa bimbingan berstatus `aktif`.
- Validasi penugasan pembimbing aktif harus dilakukan secara aman di backend.
- Sistem harus mencegah penugasan ganda untuk pengajuan yang sama (`pengajuan_id` unique).

## 5. Relasi Database

Relasi antar tabel:

- Users memiliki relasi satu ke satu dengan Mahasiswa.
- Mahasiswa memiliki banyak Pengajuan.
- Dosen dapat memiliki banyak Pengajuan sebagai dosen pilihan.
- Mahasiswa memiliki banyak riwayat Pembimbing, tetapi hanya satu Pembimbing berstatus `aktif`.
- Dosen memiliki banyak penugasan Pembimbing.
- Pengajuan yang disetujui menghasilkan satu penugasan Pembimbing.

Integritas dan constraint:

- Seluruh relasi utama menggunakan foreign key.
- `users.email`, `users.nip` (nullable namun tetap unik), `mahasiswa.user_id`, `mahasiswa.nim`, `dosen.nidn`, dan `pembimbing.pengajuan_id` harus unik.
- NIP wajib divalidasi untuk setiap akun `kaprodi`; akun non-Kaprodi menyimpan `NULL` pada `users.nip`.
- Constraint "satu mahasiswa hanya satu pembimbing aktif" harus dijamin oleh validasi backend dalam transaksi; implementasi DB dapat ditambah mekanisme pendukung yang kompatibel MySQL/InnoDB (misalnya pemeriksaan terkunci/strategi constraint yang aman) tanpa melanggar aturan bisnis.
- Penghapusan dosen dengan riwayat penugasan/pengajuan tidak dilakukan secara fisik; gunakan perubahan status menjadi `nonaktif`.

## 6. Autentikasi dan Otorisasi

### 6.1 Mekanisme Login dan Sanctum

- Hanya Mahasiswa dan Kaprodi yang memiliki akun login; Dosen tidak memiliki akun login.
- Halaman login hanya satu, dengan pilihan peran Mahasiswa dan Kaprodi. Label dan placeholder username berubah mengikuti pilihan peran: NIM untuk Mahasiswa dan NIP untuk Kaprodi.
- Mahasiswa dicari menggunakan NIM pada tabel `mahasiswa`, lalu dihubungkan ke akun pada tabel `users`.
- Kaprodi dicari menggunakan NIP pada kolom `users.nip`.
- Email tidak digunakan sebagai identitas login dan tidak menjadi fallback.
- Request login membawa pilihan `role`, `identifier`, dan `password`. Pilihan role hanya membatasi konteks pencarian akun; backend wajib memeriksa role yang tersimpan pada akun yang ditemukan.
- Backend memeriksa password terhadap hash dan role akun. Jika salah satu tidak cocok, token tidak diterbitkan dan respons kegagalan kredensial tidak membocorkan apakah identitas atau password yang salah.
- Autentikasi API direncanakan menggunakan Laravel Sanctum token. Endpoint login yang berhasil mengembalikan token akses.
- Frontend mengirimkan token pada request terlindungi menggunakan header:

```http
Authorization: Bearer <token>
Accept: application/json
```

- Endpoint terlindungi menggunakan middleware `auth:sanctum` dan pemeriksaan role backend.
- Logout mencabut token yang sedang digunakan.

### 6.2 Aturan Akses

- Registrasi publik hanya untuk Mahasiswa.
- Kaprodi tidak memiliki registrasi publik; akun awal dibuat melalui database seeder dan wajib memiliki NIP.
- Dosen hanya merupakan data yang dikelola Kaprodi dan tidak dapat login.
- Mahasiswa hanya dapat mengakses data miliknya.
- Kaprodi dapat mengakses data pengelolaan sesuai kewenangannya.
- Otorisasi endpoint ditentukan dari role akun yang telah diautentikasi, bukan dari pilihan peran pada request frontend.

## 7. Rancangan REST API

### 7.1 Konvensi Umum

- Base URL API: `/api`.
- Format request dan response: JSON.
- Gunakan header `Accept: application/json`.
- Endpoint terlindungi membutuhkan token Sanctum.
- Respons sukses/error menggunakan struktur yang konsisten.

Contoh respons sukses:

```json
{
  "message": "Berhasil",
  "data": {}
}
```

Contoh respons error validasi:

```json
{
  "message": "Validasi gagal",
  "errors": {
    "field": ["Pesan kesalahan"]
  }
}
```

Contoh respons error bisnis:

```json
{
  "message": "Kuota dosen penuh. Silakan pilih dosen lain."
}
```

Konvensi HTTP status code:

- `200 OK`: permintaan berhasil.
- `201 Created`: data berhasil dibuat.
- `400 Bad Request`: permintaan tidak valid.
- `401 Unauthorized`: belum login/token tidak valid.
- `403 Forbidden`: tidak memiliki hak akses.
- `404 Not Found`: data tidak ditemukan.
- `409 Conflict`: konflik status/kuota/persetujuan ganda.
- `422 Unprocessable Entity`: validasi input gagal.
- `500 Internal Server Error`: kesalahan server.

### 7.2 Autentikasi

- `POST /api/register`
  - Akses: publik.
  - Fungsi: registrasi Mahasiswa saja.
  - Request: `name`, `email` (data akun/kontak, bukan identitas login), `password`, `password_confirmation`, `nim`, `program_studi`, `angkatan`.
  - Response `201`: data user/mahasiswa + token Sanctum.
  - Error: `422` validasi, `409` email/NIM sudah terdaftar.
  - Registrasi publik untuk Kaprodi dan Dosen tidak tersedia.

- `POST /api/login`
  - Akses: publik.
  - Fungsi: login Mahasiswa atau Kaprodi melalui halaman login yang sama.
  - Request: `role` (`mahasiswa` atau `kaprodi`), `identifier`, `password`.
  - Pencarian: jika `role=mahasiswa`, cocokkan `identifier` dengan `mahasiswa.nim`; jika `role=kaprodi`, cocokkan dengan `users.nip`.
  - Validasi: backend memeriksa role akun tersimpan dan password hash. Pilihan role dari frontend hanya konteks pencarian, bukan pemberian hak akses.
  - Email tidak diterima sebagai fallback; akun Dosen tidak dapat login.
  - Response `200`: data user, role akun terverifikasi, dan token Sanctum.
  - Error: `401` untuk identitas/password salah atau role akun tidak cocok (pesan generik); `422` untuk request tidak valid.

- `POST /api/logout`
  - Akses: auth:sanctum.
  - Fungsi: mencabut token aktif.
  - Response `200`: pesan logout berhasil.

- `GET /api/user`
  - Akses: auth:sanctum.
  - Fungsi: mengambil profil user yang sedang login.

### 7.3 Mahasiswa

- `GET /api/mahasiswa/profile`
  - Akses: auth:sanctum, role mahasiswa.
  - Response `200`: data profil mahasiswa.

- `PUT /api/mahasiswa/profile`
  - Akses: auth:sanctum, role mahasiswa.
  - Request: field profil yang diizinkan.
  - Response `200`: profil terbarui.
  - Error: `422` validasi.

- `GET /api/mahasiswa/dosen`
  - Akses: auth:sanctum, role mahasiswa.
  - Fungsi: daftar dosen aktif dengan kuota, sisa kuota, dan status dapat dipilih.
  - Response `200`: daftar dosen; dosen kuota penuh tetap ada dengan penanda `can_be_selected=false`.

- `GET /api/mahasiswa/pengajuan`
  - Akses: auth:sanctum, role mahasiswa.
  - Fungsi: daftar/riwayat pengajuan milik mahasiswa.

- `POST /api/mahasiswa/pengajuan`
  - Akses: auth:sanctum, role mahasiswa.
  - Request: `judul`, `deskripsi`, `dosen_pilihan_id`.
  - Response `201`: pengajuan berstatus `menunggu`.
  - Error: `422` validasi, `409` masih ada pengajuan menunggu/sudah punya pembimbing aktif/dosen nonaktif atau kuota tidak tersedia untuk dipilih.

- `GET /api/mahasiswa/pengajuan/{id}`
  - Akses: auth:sanctum, role mahasiswa (pemilik data).
  - Response `200`: detail pengajuan.

### 7.4 Kaprodi

- `GET /api/kaprodi/dashboard`
  - Akses: auth:sanctum, role kaprodi.
  - Response `200`: ringkasan jumlah mahasiswa, dosen, pengajuan menunggu/disetujui/ditolak.

- `GET /api/kaprodi/mahasiswa`
  - Akses: auth:sanctum, role kaprodi.
  - Response `200`: daftar mahasiswa.

- `GET /api/kaprodi/pengajuan`
  - Akses: auth:sanctum, role kaprodi.
  - Response `200`: daftar seluruh pengajuan.

- `GET /api/kaprodi/pengajuan/{id}`
  - Akses: auth:sanctum, role kaprodi.
  - Response `200`: detail pengajuan.

- `POST /api/kaprodi/pengajuan/{id}/approve`
  - Akses: auth:sanctum, role kaprodi.
  - Request: `dosen_id` (dosen pembimbing akhir, wajib atau default dari pilihan sesuai implementasi yang didokumentasikan; disarankan wajib untuk kejelasan), `catatan` (opsional).
  - Response `200`: pengajuan disetujui, data pembimbing aktif dibuat.
  - Error: `404` pengajuan tidak ditemukan, `409` pengajuan sudah diproses/persetujuan ganda/kuota penuh/mahasiswa sudah punya pembimbing aktif, `422` validasi.

- `POST /api/kaprodi/pengajuan/{id}/reject`
  - Akses: auth:sanctum, role kaprodi.
  - Request: `alasan_penolakan` (wajib).
  - Response `200`: pengajuan ditolak.
  - Error: `404` tidak ditemukan, `409` pengajuan sudah diproses, `422` alasan penolakan kosong/tidak valid.

### 7.5 Dosen dan Kuota

- `GET /api/dosen`
  - Akses: auth:sanctum (role sesuai kebutuhan; minimal kaprodi, mahasiswa dapat menggunakan endpoint daftar dosen mahasiswa).
  - Response `200`: daftar dosen, status, jumlah bimbingan aktif, sisa kuota.

- `POST /api/dosen`
  - Akses: auth:sanctum, role kaprodi.
  - Request: `nidn`, `nama`, `email`, `bidang_keahlian`, `status` (opsional, default `aktif`).
  - Response `201`: dosen dibuat.

- `PUT /api/dosen/{id}`
  - Akses: auth:sanctum, role kaprodi.
  - Request: field dosen yang diizinkan.
  - Response `200`: dosen diperbarui.

- `DELETE /api/dosen/{id}`
  - Akses: auth:sanctum, role kaprodi.
  - Fungsi: **menonaktifkan dosen**, bukan hard delete fisik, terutama jika dosen memiliki riwayat penugasan/pengajuan.
  - Response `200`: dosen berstatus `nonaktif`.
  - Error: `404` tidak ditemukan, `409` jika aturan bisnis menolak operasi.

- `GET /api/dosen/{id}/kuota`
  - Akses: auth:sanctum, role kaprodi atau mahasiswa sesuai kebijakan.
  - Response `200`: `kuota_maksimal`, `jumlah_aktif`, `sisa_kuota`, `status_dosen`.

Catatan kontrak:

- Pesan error harus jelas dan aman (tidak membocorkan detail internal).
- Untuk kegagalan kuota penuh, gunakan `409 Conflict` atau `422` secara konsisten; **disarankan `409 Conflict`** karena konflik kondisi sumber daya. Pesan harus jelas, misalnya: "Kuota dosen pembimbing sudah penuh. Persetujuan tidak dapat diproses."
- Untuk persetujuan ganda/pengajuan sudah diproses, gunakan `409 Conflict` dengan pesan jelas.

## 8. Mekanisme Validasi Kuota dan Persetujuan

Batas maksimal mahasiswa bimbingan setiap dosen adalah 5 mahasiswa berstatus `aktif`.

Proses persetujuan dilakukan dengan tahapan:

1. Kaprodi mengirim permintaan persetujuan dengan dosen pembimbing akhir.
2. Backend memvalidasi autentikasi, role, dan input request.
3. Backend memulai database transaction.
4. Backend mengunci baris pengajuan target menggunakan row-level locking (`lockForUpdate()`).
5. Backend memastikan pengajuan masih berstatus `menunggu`; jika tidak, transaksi dibatalkan dengan error konflik.
6. Backend mengunci baris dosen yang dipilih menggunakan row-level locking (`lockForUpdate()`).
7. Backend memastikan dosen berstatus `aktif`.
8. Backend memastikan mahasiswa belum memiliki pembimbing utama berstatus `aktif`.
9. Backend menghitung ulang jumlah pembimbing berstatus `aktif` untuk dosen tersebut.
10. Jika jumlah masih kurang dari 5, backend membuat record `pembimbing` berstatus `aktif`.
11. Backend memperbarui status pengajuan menjadi `disetujui` dan membersihkan/menyesuaikan alasan penolakan jika ada.
12. Backend melakukan commit transaction.
13. Jika kuota penuh, status pengajuan tidak valid, dosen nonaktif, atau mahasiswa sudah punya pembimbing aktif, backend melakukan rollback dan mengembalikan pesan kesalahan yang jelas.

Seluruh proses tersebut wajib dijalankan di backend.

## 9. Penanganan Race Condition dan Persetujuan Ganda

Race condition dapat terjadi ketika beberapa permintaan persetujuan diproses secara bersamaan, baik pada dosen yang sama maupun pada pengajuan yang sama.

Solusi yang digunakan:

- Menggunakan database transaction.
- Menggunakan row-level locking pada data dosen dan data pengajuan.
- Mengunci baris pengajuan sebelum memeriksa statusnya untuk mencegah persetujuan ganda.
- Mengunci baris data dosen sebelum memeriksa kuota.
- Melakukan penghitungan ulang kuota di dalam transaksi setelah lock diperoleh.
- Membuat penugasan pembimbing hanya jika kuota masih tersedia.
- Memperbarui status pengajuan dalam transaksi yang sama.
- Menggunakan constraint database yang sesuai untuk mencegah penugasan ganda (`pembimbing.pengajuan_id` unique).
- Menangani error konflik secara aman dan mengembalikan HTTP status yang sesuai.

Dengan mekanisme tersebut, sistem memastikan jumlah mahasiswa bimbingan tidak melebihi 5 orang dan satu pengajuan tidak dapat disetujui dua kali.

## 10. Struktur Direktori Proyek

Struktur direktori target (rencana):

```text
thesis-guidance-system/
│
├── requirements.md
├── architecture.md
├── rules.md
├── tasks.md
│
├── frontend/
│   ├── index.html
│   ├── src/
│   │   ├── main.js
│   │   ├── App.vue
│   │   ├── components/
│   │   └── views/
│   ├── assets/        (folder yang sudah ada; pertahankan)
│   ├── css/           (folder yang sudah ada; pertahankan)
│   ├── js/            (folder yang sudah ada; pertahankan)
│   ├── package.json
│   └── vite.config.js
│
└── backend/           (proyek Laravel yang sudah ada; jangan dibuat ulang)
```

Catatan: direktori `src/` dan berkas konfigurasi frontend merupakan target yang dapat ditambahkan saat persiapan frontend. Folder `assets/`, `css/`, dan `js/` yang sudah ada harus tetap dipertahankan.

## 11. Standar Pengembangan

1. Frontend menggunakan Vue.js 3 dan Vite, dengan CSS untuk styling.
2. Backend menggunakan Laravel.
3. Komunikasi frontend dan backend menggunakan REST API JSON.
4. Autentikasi API menggunakan Laravel Sanctum token.
5. Database menggunakan MySQL dengan InnoDB.
6. Proses persetujuan wajib menggunakan transaksi database.
7. Row-level locking wajib diterapkan pada data dosen dan pengajuan saat persetujuan.
8. Sistem menggunakan middleware untuk mengatur hak akses.
9. Kode dibuat modular dan mudah dipelihara.
10. Seluruh kebutuhan harus mengikuti `requirements.md` dan `rules.md`.

## 12. Kesimpulan Arsitektur

Thesis Guidance System menggunakan arsitektur 3-Tier yang memisahkan tampilan pengguna, proses bisnis, dan penyimpanan data. Pemisahan tersebut bertujuan membuat sistem lebih terstruktur, mudah dikembangkan, dan lebih mudah dipelihara.

Penggunaan Laravel REST API, Laravel Sanctum, dan MySQL dengan mekanisme database transaction serta row-level locking pada data dosen dan pengajuan menjadi bagian penting untuk menjaga integritas kuota dosen pembimbing, mencegah persetujuan ganda, dan memastikan konsistensi data.

---

Dokumen ini menjadi pedoman arsitektur teknis dalam pengembangan Thesis Guidance System.

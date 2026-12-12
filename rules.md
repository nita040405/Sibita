# RULES.md

# Coding Rules – Thesis Guidance System

## 1. General Development Rules

1. Seluruh pengembangan harus mengikuti `requirements.md` dan `architecture.md`.
2. Gunakan kode yang terstruktur, modular, dan mudah dipahami.
3. Jangan membuat fitur di luar kebutuhan sistem tanpa persetujuan.
4. Jangan menghapus fitur yang sudah berjalan tanpa alasan yang jelas.
5. Setiap perubahan harus menjaga fungsi yang sudah ada.
6. Gunakan penamaan variabel, fungsi, dan file yang konsisten.
7. Pastikan keempat dokumen perencanaan (`requirements.md`, `architecture.md`, `rules.md`, `tasks.md`) tetap konsisten.

## 2. Technology Rules

### Frontend

- Gunakan HTML5 dan Vue.js 3 untuk antarmuka frontend.
- Gunakan CSS3 untuk styling.
- Gunakan Vite sebagai development server dan build tool frontend.
- Gunakan Fetch API untuk komunikasi dengan backend REST API.
- Jangan menggunakan React atau Angular.
- Gunakan Node.js dan npm untuk instalasi dependensi serta proses development/build frontend; keduanya bukan runtime backend.

### Backend

- Gunakan PHP dan Laravel.
- Gunakan REST API sebagai penghubung frontend dan backend.
- Gunakan Laravel Sanctum untuk autentikasi token API.
- Gunakan Laravel Eloquent untuk pengelolaan database.
- Gunakan Laravel Validation untuk validasi input.
- Gunakan Middleware untuk mengatur autentikasi dan hak akses.

### Database

- Gunakan MySQL.
- Gunakan InnoDB Storage Engine.
- Gunakan foreign key untuk menjaga relasi tabel.
- Gunakan database transaction untuk proses penting.
- Gunakan row-level locking (`lockForUpdate()`) pada proses persetujuan kritis.

## 3. User Role Rules

Sistem hanya memiliki dua role:

### Mahasiswa

- Hanya dapat mengakses halaman dan endpoint mahasiswa.
- Hanya dapat melihat data pengajuan miliknya.
- Hanya dapat mengajukan judul tugas akhir sesuai aturan bisnis.
- Tidak dapat menyetujui pengajuan.
- Tidak dapat mengubah kuota dosen.
- Tidak dapat mengakses dashboard Kaprodi.
- Dapat mengajukan ulang jika pengajuan sebelumnya ditolak, selama tidak melanggar aturan pengajuan aktif/pembimbing aktif.

### Kaprodi

- Dapat mengakses dashboard dan endpoint Kaprodi.
- Dapat melihat seluruh data mahasiswa.
- Dapat mengelola data dosen.
- Dapat memeriksa pengajuan mahasiswa.
- Dapat menyetujui atau menolak pengajuan.
- Dapat menentukan dosen pembimbing akhir.
- Dapat melihat informasi kuota dosen.
- Akun Kaprodi awal dibuat melalui database seeder; tidak ada registrasi publik Kaprodi.

## 4. Authentication and Security Rules

1. Password wajib disimpan menggunakan hashing.
2. Jangan pernah menyimpan password dalam bentuk teks biasa.
3. Hanya Mahasiswa dan Kaprodi yang dapat login; Dosen tidak memiliki akun login.
4. Login Mahasiswa mencari akun berdasarkan NIM; login Kaprodi mencari akun berdasarkan NIP. Email tidak boleh menjadi fallback login.
5. Halaman login tetap satu dengan pilihan peran Mahasiswa/Kaprodi; label dan placeholder username harus mengikuti peran yang dipilih.
6. Backend wajib mencocokkan role akun yang ditemukan dengan peran yang dikirim sebagai pilihan login. Pilihan role dari frontend bukan dasar pemberian hak akses.
7. Semua endpoint terlindungi harus memakai autentikasi Sanctum (`auth:sanctum`) dan pemeriksaan role backend.
8. Validasi semua data yang dikirim pengguna di backend; validasi frontend bukan satu-satunya perlindungan.
9. Jangan menampilkan informasi sensitif kepada pengguna yang tidak berhak dan lindungi data pengguna lain.
10. Jangan menaruh password, secret key, atau kredensial database di kode frontend.
11. Token API hanya boleh diberikan setelah kredensial dan role akun terverifikasi, lalu harus divalidasi pada setiap request terlindungi.
12. Respons error tidak boleh membocorkan detail internal sistem/database.

## 5. Domain Status Rules

1. Status dosen hanya: `aktif`, `nonaktif`.
2. Status pengajuan hanya: `menunggu`, `disetujui`, `ditolak`.
3. Status pembimbing hanya: `aktif`, `selesai`.
4. Transisi status harus valid dan konsisten dengan aturan bisnis.
5. Perhitungan kuota hanya berdasarkan pembimbing berstatus `aktif`.

## 6. Quota Business Rules

1. Setiap dosen memiliki kuota maksimal 5 mahasiswa bimbingan aktif.
2. Kuota dihitung berdasarkan penugasan pembimbing yang berstatus `aktif`.
3. Pengajuan dengan status `menunggu` tidak menggunakan kuota.
4. Pengajuan yang `ditolak` tidak menggunakan kuota.
5. Pengajuan yang `disetujui` harus menghasilkan penugasan pembimbing `aktif` yang valid.
6. Setiap mahasiswa hanya boleh memiliki satu pembimbing utama berstatus `aktif`.
7. Mahasiswa tidak boleh memiliki lebih dari satu pengajuan berstatus `menunggu`.
8. Mahasiswa boleh mengajukan ulang jika pengajuan sebelumnya ditolak; riwayat pengajuan harus tetap tersimpan.
9. Kaprodi menjadi pihak yang memiliki kewenangan persetujuan akhir.
10. Sistem tidak boleh menyetujui penugasan jika kuota dosen sudah penuh.
11. Sisa kuota dihitung dari kuota maksimal dikurangi jumlah mahasiswa bimbingan aktif.
12. Perubahan status pengajuan dan penugasan pembimbing harus konsisten.
13. Dosen dengan kuota penuh tetap terlihat di frontend, tetapi tidak dapat dipilih mahasiswa.
14. Kaprodi harus menerima pesan yang jelas ketika persetujuan gagal karena kuota penuh.

## 7. Critical Concurrency Rules

Bagian ini merupakan aturan paling penting dalam sistem.

1. Validasi kuota wajib dilakukan di backend.
2. Jangan hanya memeriksa kuota melalui frontend.
3. Gunakan database transaction pada proses persetujuan.
4. Gunakan row-level locking pada baris data dosen sebelum memeriksa kuota.
5. Gunakan row-level locking pada baris data pengajuan sebelum memeriksa/mengubah status persetujuan.
6. Gunakan Laravel `DB::transaction()` dan `lockForUpdate()` sesuai kebutuhan.
7. Pastikan pengajuan masih berstatus `menunggu` setelah dikunci sebelum diproses.
8. Hitung ulang jumlah mahasiswa bimbingan aktif setelah data dosen berhasil dikunci.
9. Pastikan mahasiswa belum memiliki pembimbing utama berstatus `aktif` sebelum membuat penugasan baru.
10. Buat penugasan pembimbing hanya jika kuota masih tersedia dan semua validasi lolos.
11. Perbarui status pengajuan dan buat penugasan pembimbing dalam transaksi yang sama.
12. Jika kuota penuh, status tidak valid, atau terjadi pelanggaran aturan bisnis, batalkan proses persetujuan.
13. Jika terjadi kesalahan, lakukan rollback transaksi.
14. Jangan melakukan pemeriksaan kuota/status dan penyimpanan penugasan dalam transaksi terpisah.
15. Pastikan dua permintaan untuk dosen yang sama atau pengajuan yang sama diproses secara aman dan berurutan.
16. Sistem harus mencegah persetujuan ganda pada pengajuan yang sama.

## 8. Database Rules

1. Gunakan migration Laravel untuk membuat tabel.
2. Gunakan foreign key untuk hubungan antar tabel.
3. Gunakan tipe data sesuai kebutuhan.
4. Gunakan unique constraint untuk data yang harus unik (misalnya email user, NIP Kaprodi yang nullable namun unik, NIM, NIDN, relasi user-mahasiswa, `pengajuan_id` pada pembimbing). NIP wajib untuk akun ber-role `kaprodi`; akun non-Kaprodi menyimpan `NULL`.
5. Hindari penyimpanan data yang berulang tanpa kebutuhan.
6. Gunakan timestamps untuk mencatat waktu pembuatan dan perubahan data.
7. Dosen yang sudah memiliki riwayat penugasan/pengajuan tidak boleh dihapus permanen; gunakan status `nonaktif`.
8. Pastikan penghapusan/perubahan data tidak merusak relasi yang masih digunakan.
9. Gunakan constraint dan validasi yang sesuai untuk mencegah penugasan ganda.
10. Pastikan desain mendukung penyimpanan riwayat pengajuan mahasiswa.

## 9. API Rules

1. Gunakan format REST API.
2. Gunakan JSON sebagai format pertukaran data.
3. Gunakan HTTP method sesuai fungsinya:
   - GET untuk membaca data.
   - POST untuk membuat data/aksi bisnis.
   - PUT atau PATCH untuk memperbarui data.
   - DELETE untuk operasi penghapusan/nonaktif sesuai kontrak yang didokumentasikan.
4. Gunakan HTTP status code yang sesuai (`200`, `201`, `400`, `401`, `403`, `404`, `409`, `422`, `500`).
5. Berikan pesan respons yang jelas dan konsisten.
6. Semua endpoint terlindungi harus memiliki autentikasi Sanctum dan validasi hak akses.
7. Jangan memberikan informasi internal database kepada pengguna.
8. Endpoint persetujuan harus mengembalikan pesan jelas saat gagal karena kuota penuh, status pengajuan tidak valid, atau persetujuan ganda.
9. Endpoint penolakan harus memvalidasi dan menyimpan alasan penolakan dengan jelas.
10. Kontrak request/response endpoint kritis harus didokumentasikan di `architecture.md`.

## 10. Frontend UI/UX Rules

1. Gunakan desain modern dan profesional.
2. Gunakan kombinasi warna biru dan putih.
3. Gunakan layout dashboard yang konsisten.
4. Gunakan sidebar untuk navigasi utama.
5. Gunakan card untuk menampilkan informasi penting.
6. Gunakan tabel untuk menampilkan data dosen dan pengajuan.
7. Gunakan badge untuk membedakan status pengajuan, status dosen, dan status pembimbing.
8. Pastikan tampilan responsif di desktop dan mobile.
9. Tampilkan pesan berhasil dan gagal dengan jelas.
10. Dosen dengan kuota penuh tetap terlihat, tetapi opsi pilih harus dinonaktifkan/tidak dapat dipilih.
11. Tampilkan pesan khusus yang jelas ketika Kaprodi gagal menyetujui karena kuota penuh.
12. Jangan membuat tombol yang tidak memiliki fungsi.
13. Jangan membuat kontrol UI atau endpoint login untuk Dosen.
14. Pada satu halaman login, pilihan peran hanya Mahasiswa dan Kaprodi; ubah label serta placeholder username menjadi NIM atau NIP sesuai pilihan.
15. Pilihan peran dari frontend hanya untuk konteks input/login dan tidak boleh menentukan hak akses; otorisasi berasal dari role akun yang diverifikasi backend.

## 11. Code Quality Rules

1. Pisahkan logika frontend dan backend.
2. Hindari pengulangan kode yang tidak diperlukan.
3. Gunakan nama variabel dan fungsi yang menjelaskan kegunaannya.
4. Gunakan Controller untuk menangani request.
5. Gunakan Model untuk interaksi database.
6. Gunakan Service jika logika bisnis membutuhkan pemisahan khusus.
7. Jangan menempatkan seluruh logika sistem dalam satu file.
8. Periksa error sebelum menyelesaikan setiap fitur.
9. Jangan mengubah konfigurasi penting tanpa alasan.
10. Dokumentasikan bagian kode yang memiliki logika kompleks.

## 12. Testing Rules

1. Uji registrasi Mahasiswa dan login Mahasiswa menggunakan NIM.
2. Uji login Kaprodi menggunakan NIP.
3. Uji password salah dan pastikan kredensial tidak dibocorkan.
4. Uji ketidakcocokan role akun dengan peran yang dipilih; backend harus menolak login dan tidak menerbitkan token.
5. Uji bahwa login email tidak tersedia sebagai fallback dan Dosen tidak dapat login.
6. Uji pembatasan hak akses.
7. Uji pengajuan judul tugas akhir.
8. Uji proses persetujuan dan penolakan.
9. Uji penghitungan kuota dosen.
10. Uji persetujuan ketika kuota masih tersedia.
11. Uji penolakan ketika kuota sudah penuh.
12. Uji permintaan persetujuan secara bersamaan (race condition).
13. Uji persetujuan ganda pada pengajuan yang sama.
14. Uji mahasiswa mengajukan ulang setelah ditolak dan riwayat tetap tersimpan.
15. Uji mahasiswa tidak dapat memiliki lebih dari satu pengajuan menunggu.
16. Uji mahasiswa tidak dapat memiliki lebih dari satu pembimbing aktif.
17. Uji dosen dengan riwayat penugasan tidak dapat dihapus permanen (hanya nonaktif).
18. Pastikan tidak ada dosen yang membimbing lebih dari 5 mahasiswa aktif.
19. Pastikan tidak ada penugasan pembimbing ganda untuk mahasiswa/pengajuan.
20. Jalankan pengujian database hanya dengan konfigurasi/database testing; jangan mengarahkan tes ke database utama.

## 13. AI Development Rules

1. Baca `requirements.md`, `architecture.md`, `rules.md`, dan `tasks.md` sebelum melakukan pengembangan.
2. Kerjakan tugas berdasarkan urutan `tasks.md`.
3. Jangan langsung membuat seluruh aplikasi sekaligus.
4. Selesaikan satu fase sebelum melanjutkan ke fase berikutnya.
5. Jelaskan perubahan kode yang dilakukan.
6. Periksa file yang sudah ada sebelum membuat file baru.
7. Jangan menghapus atau mengganti kode yang masih berfungsi tanpa alasan.
8. Jika terdapat konflik antar dokumen, berhenti dan minta klarifikasi.
9. Setelah menyelesaikan setiap fase, lakukan pengujian.
10. Jangan menandai tugas selesai jika belum diverifikasi.

---

Semua aturan dalam dokumen ini wajib dipatuhi selama proses pengembangan Thesis Guidance System.

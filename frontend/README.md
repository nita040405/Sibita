# Thesis Guidance System — Frontend

Frontend Vue 3 untuk Thesis Guidance System. Aplikasi ini berjalan terpisah dari backend Laravel dan memakai CSS biasa.

## Persyaratan

- Node.js 24+ direkomendasikan.
- npm 11+ direkomendasikan.

## Menjalankan saat pengembangan

Jalankan backend Laravel di terminal pertama:

```sh
cd backend
php artisan serve
```

Di terminal kedua, dari root proyek:

```sh
cd frontend
npm install
```

Salin `.env.example` menjadi `.env.local` bila ingin mengubah alamat default. Di PowerShell:

```powershell
Copy-Item .env.example .env.local
```

Lalu jalankan frontend:

```sh
npm run dev
```

Secara default Vite meneruskan request `/api` ke `http://127.0.0.1:8000`. Atur `VITE_BACKEND_ORIGIN` di `.env.local` jika backend berjalan di alamat lain. Nilainya adalah origin Laravel tanpa akhiran `/api`.

`VITE_API_BASE_URL` mengatur prefix API yang dipakai oleh `src/services/api.js`; untuk proxy development, pertahankan nilainya sebagai `/api`. Helper `apiRequest()` mengirim token Sanctum melalui `Authorization: Bearer ...`. Session disimpan selama tab browser aktif di `sessionStorage`, diverifikasi ulang melalui `GET /api/user`, dan dicabut melalui endpoint logout.

Frontend menyediakan dashboard Mahasiswa dan Kaprodi yang memakai endpoint Laravel untuk profil, pengajuan, keputusan, data dosen, dan ringkasan kuota. Hak akses tampilan mengikuti role yang dikembalikan backend; otorisasi endpoint tetap dilakukan oleh middleware Laravel.

## Build dan preview

```sh
npm run build
npm run preview
```

Proxy Vite hanya untuk development. Untuk production, atur reverse proxy dengan origin yang sama atau gunakan `VITE_API_BASE_URL` yang sesuai dan set `CORS_ALLOWED_ORIGINS` di environment backend ke origin frontend.

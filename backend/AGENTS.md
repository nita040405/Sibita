# Backend Agent Instructions

This repository is the existing Laravel backend for Thesis Guidance System. Preserve it; do not recreate the project or remove existing code.

## Project rules

- Do not install or run Laravel Boost. Boost is not part of this project setup.
- Before implementation, read the root `requirements.md`, `architecture.md`, `rules.md`, and `tasks.md`; inspect existing files before editing.
- Work one approved phase at a time. Do not expand beyond the requested scope.
- Do not run migrations, seeders, database resets, or other database-writing operations without explicit approval.
- Any database tests must use the dedicated testing database, never the main database. Verify the effective test connection before running them.
- Do not install or update dependencies without explicit approval.

## Login and authorization rules

- The only login actors are Mahasiswa and Kaprodi. Dosen has no login account and is managed as domain data by Kaprodi.
- Mahasiswa authenticates with NIM and password; Kaprodi authenticates with NIP and password. Do not provide email login fallback.
- Keep one login page with Mahasiswa/Kaprodi role selection and a username label/placeholder that changes between NIM and NIP.
- Treat the selected frontend role only as lookup context. The backend must verify the resolved account's stored role before issuing a token or authorizing access.
- Keep NIM on the `mahasiswa` table. Plan Kaprodi NIP as a unique, nullable `users.nip` column that is required for Kaprodi accounts.
- Use the already-declared Laravel Sanctum dependency for the planned token API; do not reinstall it.

## Environment checks

PHP and Composer may be checked with `php -v` and `composer -V`. If either is unavailable, report that fact and ask for direction; do not install it automatically.


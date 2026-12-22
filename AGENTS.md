# AGENTS.md — Tokped-Project-BE Architecture Invariants

- **OUTPUT MUTLAK:** Saat revisi/refactor/fitur, langsung eksekusi dan berikan ringkasan perubahan seperlunya tanpa basa-basi (kecuali ada risiko migrasi DB, breaking change API, atau diminta penjelasan).
- **JAGA KODE MANUAL:** Dilarang timpa, hapus, atau ubah behavior fitur yang sudah berjalan kecuali diminta eksplisit; hindari refactor kosmetik di luar scope task.
- **KEAMANAN CONFIG & SECRET:** Dilarang hardcode API key, server key, atau token. Semua credential wajib lewat `.env` dan dibaca via `config/*.php` (dilarang panggil `env()` di Controller/Repository).
- **CASE-SENSITIVE PSR-4:** Nama file, folder, dan `namespace` wajib konsisten (PascalCase untuk class/namespace agar aman saat deploy di Linux/Docker).

## 1. Stack & Scope
- **Scope:** REST API E-Commerce **Tokped-Project-BE** untuk dikonsumsi frontend **Vue.js** (Auth, User, Buyer, Store, StoreBalance & History, Withdrawal, ProductCategory, Product & ProductImage, Transaction & Detail, ProductReview, Shipping & Payment).
- **Stack:** PHP `^8.2`, Laravel `^12.0`, Laravel Sanctum `^4.0`, `midtrans/midtrans-php` `^2.6`, RajaOngkir (Komerce API v1), MySQL, Pest `^4.1`.

## 2. Layering & Clean Code Architecture
- **Thin Controller:** Controller hanya menerima `FormRequest` (atau `$request->validate()` di `getAllPaginated`), memanggil Repository lewat Interface, dan mengembalikan response via `App\Helpers\ResponseHelper::jsonResponse()` + `API Resource` (`JsonResource` / `PaginateResource`). Dilarang taruh query Eloquent atau logic bisnis di Controller.
- **Repository Pattern:** Semua akses DB & integrasi eksternal wajib berada di `app/Repositories/*Repository.php` yang mengimplementasikan Interface terkait dan ter-bind di `RepositoryServiceProvider`.
- **Validasi (`FormRequest`):** Semua input `store`/`update`/action wajib punya `FormRequest` terpisah. `attributes()` hanya berisi nama field (bukan `field.rule`), dan `prepareForValidation()` wajib null-safe.
- **Kontrak JSON untuk Vue.js FE:** Semua response wajib lewat `ResponseHelper::jsonResponse($success, $message, $data, $statusCode)`. Status `2xx` wajib `success: true`; status `4xx`/`5xx` (termasuk `404`) wajib `success: false`. Pagination `getAllPaginated` wajib punya fallback default (mis. `$request['row_per_page'] ?? 10`).

## 3. Database, UUID, & Mutasi Saldo
- **UUID Primary Key:** Semua model domain utama wajib pakai `App\Traits\UUID` (`string` UUID, non-incrementing) dan foreign key `uuid` di migration.
- **DB Transaction:** Setiap operasi write (`create`, `update`, `delete`, `approve`) wajib dibungkus `DB::beginTransaction()`, `DB::commit()`, dan `DB::rollBack()` di blok `catch`. Jangan `DB::commit()` sebelum langkah eksternal kritikal selesai, dan hindari nested `beginTransaction` yang tidak terkontrol.
- **Saldo & Ledger (`StoreBalance`):** Mutasi `balance` wajib pakai `bcmath` (`bcadd`, `bcsub`, `bccomp` scale `2`). Satu kejadian mutasi (misal `Withdrawal`) hanya boleh mencatat **1** `StoreBalanceHistory` dan wajib cek status sebelum transisi (idempotent, tidak bisa `approve` dua kali).

## 4. Integrasi Eksternal (RajaOngkir & Midtrans)
- **RajaOngkir (Komerce API):** Config via `config('rajaongkir.api_key')`. `address_id` wajib district/destination ID valid dari API RajaOngkir (sediakan endpoint pencarian lokasi & cek ongkir untuk FE Vue.js). Berat yang dikirim ke API wajib dalam satuan **gram** (`int >= 1`). Jika kurir/service tidak cocok di response, wajib throw `Exception` (dilarang fallback ongkir `0`).
- **Midtrans:** Config wajib baca key snake_case sesuai `config/midtrans.php` (`server_key`, `is_production`, `is_sanitized`, `is_3ds`). Data customer diambil dari relasi `Buyer->User` yang tervalidasi, dan callback/webhook wajib memverifikasi signature sebelum mengubah `payment_status`.

## 5. Security, Testing, & Git Hygiene
- **Auth & Ownership (Vue.js SPA):** Endpoint non-publik wajib memakai middleware `auth:sanctum` (Bearer Token / SPA Sanctum + CORS rapi) serta verifikasi kepemilikan resource / role (mis. `approve` withdrawal & `verified` store hanya admin; edit toko/produk hanya pemilik toko).
- **Verifikasi:** Perubahan logic bisnis/endpoint wajib diuji dengan Pest (`php artisan test`) dan dicek `php artisan route:list` tanpa error.

# API Reference — TaskFlow

Dokumen tunggal backend: **input dan output tiap endpoint**, plus setup, autentikasi,
skema, dan catatan yang dibutuhkan saat integrasi.

Base URL dev: `http://127.0.0.1:8000/api/v1`

Semua contoh di bawah diambil dari respons nyata (`php artisan test` dengan SQLite
in-memory), hanya nilai token dan ID yang dipotong/diganti.

---

## 0. Aturan umum

### Header

```http
Content-Type: application/json
Accept: application/json
Authorization: Bearer <token>      # wajib untuk semua endpoint privat
```

### Bentuk respons sukses

```json
{
  "code": 200,
  "message": "Pesan dalam bahasa Indonesia",
  "data": {}
}
```

- `code` = HTTP status.
- `data` bisa `null`, objek, atau array.
- Tanpa token / token salah: **401**

```json
{ "code": 401, "message": "Belum terautentikasi", "data": null }
```

### Bentuk respons validasi (422)

```json
{
  "code": 422,
  "message": "Validasi gagal",
  "data": {
    "username": ["The username field is required."],
    "email": ["The email field is required."],
    "password": ["The password field is required."]
  }
}
```

Pesan validasi masih bahasa Inggris bawaan Laravel (`The … field is required.`),
sementara pesan bisnis berbahasa Indonesia.

### Bentuk 404

404 memakai handler bawaan Laravel, **bukan** envelope `ApiResponse`:

```json
{
  "message": "No query results for model [App\\Models\\TaskCategory] 11111111-...",
  "exception": "Symfony\\Component\\HttpKernel\\Exception\\NotFoundHttpException",
  "file": "...",
  "line": 773,
  "trace": []
}
```

`exception`/`file`/`line`/`trace` hanya muncul saat `APP_DEBUG=true`.

### Objek User

```json
{
  "id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
  "username": "lukman",
  "email": "lukman@example.com",
  "created_at": "2026-12-21T13:22:42.000000Z",
  "updated_at": "2026-12-21T13:22:42.000000Z"
}
```

`password_hash` tidak pernah dikirim (`$hidden`). ID berformat UUIDv7 (berurutan waktu).

---

## 1. Ringkasan endpoint

| # | Method | Path | Auth | Body | Status sukses |
| --- | --- | --- | --- | --- | --- |
| 1 | POST | `/register` | tidak | `username`, `email`, `password` | 201 |
| 2 | POST | `/login` | tidak | `email`, `password` | 200 |
| 3 | POST | `/logout` | ya | — | 200 |
| 4 | GET | `/user` | ya | — | 200 |
| 5 | PATCH | `/user/profile` | ya | `username?`, `email?` | 200 |
| 6 | PUT | `/user/password` | ya | `old_password`, `password`, `password_confirmation` | 200 |
| 7 | GET | `/category` | ya | — | 200 |
| 8 | POST | `/category` | ya | `name`, `icon_id?` | 201 |
| 9 | DELETE | `/category/{id}` | ya | — | 200 |
| 10 | GET | `/tasks` | ya | — | **500** |
| 11 | POST | `/tasks` | ya | `title`, `description?`, `status?`, `category_id?` | **500** |
| 12 | PUT/PATCH | `/tasks/{id}` | ya | field parsial | **500** |
| 13 | DELETE | `/tasks/{id}` | ya | — | **500** |
| 14 | GET | `/search?q=` | ya | — | **500** |

Endpoint 10–14 belum berfungsi (lihat §6).

---

## 2. Auth

### 2.1 `POST /register`

Buat akun baru, langsung mengembalikan token.

**Input**

```json
{
  "username": "lukman",
  "email": "lukman@example.com",
  "password": "rahasia123"
}
```

| Field | Aturan |
| --- | --- |
| `username` | wajib, string, maks 50, unik |
| `email` | wajib, format email, maks 255, unik |
| `password` | wajib, string, min 8 |

**Output 201**

```json
{
  "code": 201,
  "message": "Registrasi berhasil",
  "data": {
    "user": {
      "username": "lukman",
      "email": "lukman@example.com",
      "id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
      "updated_at": "2026-12-21T13:22:42.000000Z",
      "created_at": "2026-12-21T13:22:42.000000Z"
    },
    "token": "1|W5tQWOVaUOXKSXodAo4DoGaLhW5RIGlBkidpCNtW9da6c336"
  }
}
```

**Output 422** (duplikat / validasi)

```json
{ "code": 422, "message": "Email sudah terdaftar", "data": null }
```

```json
{ "code": 422, "message": "Username sudah dipakai", "data": null }
```

```json
{ "code": 422, "message": "Validasi gagal", "data": { "email": ["The email field is required."] } }
```

**curl**

```bash
curl -X POST http://127.0.0.1:8000/api/v1/register \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"username":"lukman","email":"lukman@example.com","password":"rahasia123"}'
```

---

### 2.2 `POST /login`

**Input**

```json
{ "email": "lukman@example.com", "password": "rahasia123" }
```

**Output 200**

```json
{
  "code": 200,
  "message": "Login berhasil",
  "data": {
    "user": {
      "id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
      "username": "lukman",
      "email": "lukman@example.com",
      "created_at": "2026-12-21T13:22:42.000000Z",
      "updated_at": "2026-12-21T13:22:42.000000Z"
    },
    "token": "2|u9rgTPHyRQDkv4P8QPLW7F6AS6Htt0v0icDMpLUG80ff1f34"
  }
}
```

**Output 401**

```json
{ "code": 401, "message": "Email atau password salah", "data": null }
```

Token lama tidak dihapus saat login ulang; setiap login membuat token baru.

---

### 2.3 `POST /logout`

Butuh header Bearer. Menghapus **token yang sedang dipakai** saja.

**Input**: tidak ada body.

**Output 200**

```json
{ "code": 200, "message": "Logout berhasil", "data": null }
```

**Output 401** bila token tidak valid / sudah dihapus.

---

## 3. User

### 3.1 `GET /user`

**Input**: tidak ada.

**Output 200** — objek user mentah, **tanpa envelope**:

```json
{
  "id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
  "username": "lukman",
  "email": "lukman@example.com",
  "created_at": "2026-12-21T13:22:42.000000Z",
  "updated_at": "2026-12-21T13:22:42.000000Z"
}
```

---

### 3.2 `PATCH /user/profile`

**Input** (kirim salah satu atau keduanya)

```json
{ "username": "lukman2", "email": "baru@example.com" }
```

| Field | Aturan |
| --- | --- |
| `username` | opsional, wajib bila dikirim, maks 50, unik antar user |
| `email` | opsional, wajib bila dikirim, format email, maks 255, unik antar user |

**Output 200**

```json
{
  "code": 200,
  "message": "Profil diperbarui",
  "data": {
    "id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
    "username": "lukman2",
    "email": "lukman@example.com",
    "created_at": "2026-12-21T13:22:42.000000Z",
    "updated_at": "2026-12-21T13:22:42.000000Z"
  }
}
```

**Output 422**

```json
{ "code": 422, "message": "Username sudah dipakai", "data": null }
```

---

### 3.3 `PUT /user/password`

**Input**

```json
{
  "old_password": "rahasia123",
  "password": "rahasia456",
  "password_confirmation": "rahasia456"
}
```

| Field | Aturan |
| --- | --- |
| `old_password` | wajib, harus cocok dengan password sekarang |
| `password` | wajib, min 8, harus sama dengan `password_confirmation` (`confirmed`) |

**Output 200**

```json
{ "code": 200, "message": "Kata sandi diperbarui", "data": null }
```

**Output 422**

```json
{ "code": 422, "message": "Kata sandi lama salah", "data": null }
```

```json
{
  "code": 422,
  "message": "Validasi gagal",
  "data": { "password": ["The password field confirmation does not match."] }
}
```

---

## 4. Kategori

### 4.1 `GET /category`

Daftar kategori milik user, terbaru dulu.

**Input**: tidak ada.

**Output 200**

```json
{
  "code": 200,
  "message": "Daftar kategori",
  "data": [
    {
      "id": "01a298c4-c607-73c5-a9ec-c27a69beb306",
      "user_id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
      "name": "Kerja",
      "icon_id": "3e09c5de-8065-441c-87e0-7bd3285a6c53",
      "created_at": "2026-12-21T13:22:42.000000Z",
      "updated_at": "2026-12-21T13:22:42.000000Z"
    }
  ]
}
```

Bila belum ada kategori: `"data": []`.

---

### 4.2 `POST /category`

**Input**

```json
{ "name": "Kerja", "icon_id": "3e09c5de-8065-441c-87e0-7bd3285a6c53" }
```

| Field | Aturan |
| --- | --- |
| `name` | wajib, maks 50, unik per user |
| `icon_id` | opsional, UUID, harus ada di tabel `icon` |

**Output 201**

```json
{
  "code": 201,
  "message": "Kategori berhasil dibuat",
  "data": {
    "name": "Kerja",
    "icon_id": "3e09c5de-8065-441c-87e0-7bd3285a6c53",
    "user_id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
    "id": "01a298c4-c607-73c5-a9ec-c27a69beb306",
    "updated_at": "2026-12-21T13:22:42.000000Z",
    "created_at": "2026-12-21T13:22:42.000000Z"
  }
}
```

**Output 422**

```json
{ "code": 422, "message": "Kategori sudah ada", "data": null }
```

```json
{ "code": 422, "message": "Icon tidak ditemukan", "data": null }
```

---

### 4.3 `DELETE /category/{id}`

**Input**: `id` di URL (UUID).

**Output 200**

```json
{ "code": 200, "message": "Kategori dihapus", "data": null }
```

**Output 404** bila id tidak ada atau bukan milik user (format §0, bukan envelope).

---

## 5. Task — belum berfungsi

### 5.1 `GET /tasks`

**Output aktual (500)**

```json
{
  "message": "Call to undefined method App\\Models\\User::tasks()",
  "exception": "BadMethodCallException",
  "file": "/…/vendor/laravel/framework/src/Illuminate/Support/Traits/ForwardsCalls.php",
  "line": 67
}
```

### 5.2 `POST /tasks`

**Input yang divalidasi route**

```json
{
  "title": "Belajar Laravel",
  "description": "Bab 3",
  "status": "pending",
  "category_id": "01a298c4-c607-73c5-a9ec-c27a69beb306"
}
```

| Field | Aturan |
| --- | --- |
| `title` | wajib, string, maks 255 |
| `description` | opsional, string |
| `status` | opsional, `pending` / `in_progress` / `completed` |
| `category_id` | opsional, harus ada di `task-category` |

**Output yang diharapkan (kode)**

```json
{ "message": "Task berhasil ditambahkan", "data": { "id": "…", "title": "Belajar Laravel", "status": "pending" } }
```

**Output aktual**: 500 `Call to undefined method App\\Models\\User::tasks()`.

### 5.3 `PUT|PATCH /tasks/{id}`

**Input** (semua opsional): `title`, `description`, `status`, `category_id`.

**Output yang diharapkan**

```json
{ "message": "Task berhasil diperbarui", "data": { "id": "…", "title": "…" } }
```

**Output aktual**: 500 `Class "app\\model\\Task" not found`.

### 5.4 `DELETE /tasks/{id}`

**Output yang diharapkan**

```json
{ "code": 200, "message": "Task dihapus", "data": null }
```

**Output aktual**: 500 (relasi `tasks()` tidak ada).

### 5.5 `GET /search?q=keyword`

**Input**: query `q`.

**Output yang diharapkan**

```json
{
  "code": 200,
  "message": "Hasil pencarian",
  "data": { "tasks": [], "lists": [] }
}
```

**Output aktual**: 500. `q` kosong seharusnya mengembalikan `tasks: []`, `lists: []`.

---

## 6. Kenapa task 500

Ringkas (detail di `DOKUMENTASI.md` §9):

1. `App\Models\User` tidak punya `tasks()` — dipanggil di GET/POST/DELETE `/tasks` dan `/search`.
2. `routes/api.php` mengimpor `use app\model\Task;` (huruf kecil) → autoload PSR-4 gagal.
3. Skema `task` tidak punya `user_id` dan `category_id` NOT NULL, jadi kepemilikan per user belum bisa direpresentasikan.
4. Enum DB `status` hanya `pending|completed`, tetapi validasi menerima `in_progress`.

---

## 7. Tabel field referensi

### user

| Field | Tipe | Catatan |
| --- | --- | --- |
| `id` | uuid | primary key, UUIDv7 |
| `username` | string(50) | unik |
| `email` | string(255) | unik |
| `password_hash` | string | tersembunyi dari response |
| `created_at` / `updated_at` | timestamp | ISO 8601 UTC |

### task-category

| Field | Tipe | Catatan |
| --- | --- | --- |
| `id` | uuid | |
| `user_id` | uuid | FK users, cascade delete |
| `name` | string(50) | unik per user |
| `icon_id` | uuid? | FK icon, null on delete |

### task

| Field | Tipe | Catatan |
| --- | --- | --- |
| `id` | uuid | |
| `category_id` | uuid | **NOT NULL**, FK task-category |
| `title` | string | |
| `description` | text? | |
| `due_date` | timestamp? | belum ada endpoint yang mengisi |
| `status` | enum | `pending` / `completed` (validasi juga menerima `in_progress`) |
| `completed_at` | timestamp? | belum pernah diisi |

---

## 8. Kode status yang mungkin muncul

| Status | Arti | Body |
| --- | --- | --- |
| 200 | sukses | envelope |
| 201 | dibuat | envelope |
| 401 | belum login / token invalid | envelope `Belum terautentikasi` |
| 404 | data tidak ditemukan / bukan milik user | format bawaan Laravel |
| 422 | validasi atau aturan bisnis | envelope, `data` berisi map error atau `null` |
| 500 | bug (task) | format bawaan Laravel + trace bila debug |

Tidak ada 403: akses data user lain dijawab 404, bukan 403.

---

## 9. Setup dan menjalankan

| Aspek | Nilai |
| --- | --- |
| Framework | Laravel 13.40 |
| PHP | ^8.3 (dev: 8.5.14) |
| Auth | Sanctum 4, bearer token |
| DB | MySQL, database `taskflow` |
| DB test | SQLite `:memory:` (`phpunit.xml`) |
| ID | UUIDv7 (`HasUuids`) |

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve            # http://127.0.0.1:8000
```

`.env` menunjuk MySQL remote. Untuk kerja lokal tanpa akses DB tim, pakai
`DB_CONNECTION=sqlite` + `DB_DATABASE=/absolut/path/database/database.sqlite`.

Seeder membuat 5 user, 5 icon, 5 kategori, 10 task; password semua user
`password123`.

```bash
php artisan test                 # 25 test, 84 assertion, lulus
php artisan test --filter=AuthTest
```

Frontend (Vue) harus memanggil lewat proxy dev `/api` → port 8000, atau
`VITE_API_BASE_URL` bila di-deploy.

---

## 10. Autentikasi (detail)

- Token opaque Sanctum berformat `id|plaintext`, disimpan hashed di
  `personal_access_tokens`.
- `users.id` UUID; `tokenable_id` diubah ke `uuid` lewat migrasi
  `2026_12_15_000000_fix_tokenable_id_uuid.php`. Tanpa itu login gagal dengan
  *Data truncated for column 'tokenable_id'*.
- Password di kolom `password_hash`, di-hash `Hash::make()`, tidak pernah keluar di response.
- Logout me-revoke token aktif saja; token lain milik user tetap hidup.
- Setiap login membuat token baru, menambah baris `personal_access_tokens`.
- 401 selalu berbentuk envelope `{code:401, message:"Belum terautentikasi", data:null}`.

Kirim token di setiap request privat:

```http
Authorization: Bearer 2|u9rgTPHyRQDkv4P8QPLW7F6AS6Htt0v0icDMpLUG80ff1f34
```

---

## 11. Struktur dan konvensi

```
app/Http/Controllers/   AuthController, ProfileController, TaskCategoryController,
                        IconController (kosong), Controller
app/Http/Requests/      Login, Register, StoreCategory, UpdateProfile, UpdatePassword
app/Http/Responses/     ApiResponse::make($code, $message, $data)
app/Models/             User, Task, TaskCategory, Icon
routes/api.php          semua endpoint /api/v1
bootstrap/app.php       routing + render ValidationException/AuthenticationException
```

- Validasi di FormRequest, bukan di controller (kecuali route task yang masih closure).
- Semua respons lewat `ApiResponse::make()`.
- Model memakai `HasUuids`, `$fillable` eksplisit, `$table` untuk nama non-konvensi
  (`icon`, `task-category`, `task`).
- Pesan API berbahasa Indonesia, siap tampil di UI. Pesan validasi masih bawaan
  Laravel (Inggris).
- Format kode: Laravel Pint (`vendor/bin/pint`).

---

## 12. Keamanan — `.env` ter-commit

`backend/.env` dilacak git dan berisi `APP_KEY`, `DB_HOST`, `DB_USERNAME`,
`DB_PASSWORD` asli. `.gitignore` hanya mengabaikan `.env.backup` dan
`.env.production`.

Rotasi password DB dan `APP_KEY`, lalu:

```bash
git rm --cached backend/.env
printf '.env\n' >> backend/.gitignore
```

Riwayat git tetap menyimpan nilainya — anggap kredensial tersebut sudah bocor.


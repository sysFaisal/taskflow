# API

Base URL: `http://127.0.0.1:8000/api/v1`

Auth: `Authorization: Bearer <token>`

Endpoint dengan 🔒 wajib token. Tanpa token:

```json
{
  "code": 401,
  "message": "Belum terautentikasi",
  "data": null
}
```

Semua response memakai bentuk:

```json
{
  "code": 200,
  "message": "Pesan",
  "data": {}
}
```

---

## POST /register

Input:

```json
{
  "username": "lukman",
  "email": "lukman@example.com",
  "password": "rahasia123"
}
```

Output 201:

```json
{
  "code": 201,
  "message": "Registrasi berhasil",
  "data": {
    "user": {
      "id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
      "username": "lukman",
      "email": "lukman@example.com",
      "created_at": "2026-12-22T10:00:00.000000Z",
      "updated_at": "2026-12-22T10:00:00.000000Z"
    },
    "token": "1|W5tQWOVaUOXKSXodAo4DoGaLhW5RIGlBkidpCNtW9da6c336"
  }
}
```

Gagal 422:

```json
{
  "code": 422,
  "message": "Email sudah terdaftar",
  "data": null
}
```

```json
{
  "code": 422,
  "message": "Username sudah dipakai",
  "data": null
}
```

```json
{
  "code": 422,
  "message": "Validasi gagal",
  "data": {
    "email": [
      "The email field is required."
    ]
  }
}
```

---

## POST /login

Input:

```json
{
  "email": "lukman@example.com",
  "password": "rahasia123"
}
```

Output 200:

```json
{
  "code": 200,
  "message": "Login berhasil",
  "data": {
    "user": {
      "id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
      "username": "lukman",
      "email": "lukman@example.com",
      "created_at": "2026-12-22T10:00:00.000000Z",
      "updated_at": "2026-12-22T10:00:00.000000Z"
    },
    "token": "2|u9rgTPHyRQDkv4P8QPLW7F6AS6Htt0v0icDMpLUG80ff1f34"
  }
}
```

Gagal 401:

```json
{
  "code": 401,
  "message": "Email atau password salah",
  "data": null
}
```

Gagal 422:

```json
{
  "code": 422,
  "message": "Validasi gagal",
  "data": {
    "email": [
      "The email field is required."
    ]
  }
}
```

---

## POST /logout 🔒

Input: tidak ada.

Output 200:

```json
{
  "code": 200,
  "message": "Logout berhasil",
  "data": null
}
```

---

## GET /user 🔒

Input: tidak ada.

Output 200 (tanpa envelope):

```json
{
  "id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
  "username": "lukman",
  "email": "lukman@example.com",
  "created_at": "2026-12-22T10:00:00.000000Z",
  "updated_at": "2026-12-22T10:00:00.000000Z"
}
```

---

## PATCH /user/profile 🔒

Input:

```json
{
  "username": "lukman2",
  "email": "baru@example.com"
}
```

Output 200:

```json
{
  "code": 200,
  "message": "Profil diperbarui",
  "data": {
    "id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
    "username": "lukman2",
    "email": "baru@example.com",
    "created_at": "2026-12-22T10:00:00.000000Z",
    "updated_at": "2026-12-22T10:05:00.000000Z"
  }
}
```

Gagal 422:

```json
{
  "code": 422,
  "message": "Username sudah dipakai",
  "data": null
}
```

```json
{
  "code": 422,
  "message": "Email sudah terdaftar",
  "data": null
}
```

---

## PUT /user/password 🔒

Input:

```json
{
  "old_password": "rahasia123",
  "password": "rahasia456",
  "password_confirmation": "rahasia456"
}
```

Output 200:

```json
{
  "code": 200,
  "message": "Kata sandi diperbarui",
  "data": null
}
```

Gagal 422:

```json
{
  "code": 422,
  "message": "Kata sandi lama salah",
  "data": null
}
```

```json
{
  "code": 422,
  "message": "Validasi gagal",
  "data": {
    "password": [
      "The password field confirmation does not match."
    ]
  }
}
```

---

## GET /category 🔒

Input: tidak ada.

Output 200:

```json
{
  "code": 200,
  "message": "Daftar kategori",
  "data": [
    {
      "id": "01a298c4-c607-73c5-a9ec-c27a69beb306",
      "name": "Kerja",
      "icon_id": "3e09c5de-8065-441c-87e0-7bd3285a6c53",
      "created_at": "2026-12-22T10:00:00.000000Z",
      "updated_at": "2026-12-22T10:00:00.000000Z"
    }
  ]
}
```

Kosong:

```json
{
  "code": 200,
  "message": "Belum ada kategori",
  "data": []
}
```

---

## GET /category/{id} 🔒

Input: `id` di URL.

Output 200:

```json
{
  "code": 200,
  "message": "Detail kategori",
  "data": {
    "id": "01a298c4-c607-73c5-a9ec-c27a69beb306",
    "name": "Kerja",
    "icon_id": "3e09c5de-8065-441c-87e0-7bd3285a6c53",
    "created_at": "2026-12-22T10:00:00.000000Z",
    "updated_at": "2026-12-22T10:00:00.000000Z"
  }
}
```

Gagal 404:

```json
{
  "code": 404,
  "message": "Kategori tidak ditemukan",
  "data": null
}
```

---

## POST /category 🔒

Input:

```json
{
  "name": "Kerja",
  "icon_id": "3e09c5de-8065-441c-87e0-7bd3285a6c53"
}
```

Output 201:

```json
{
  "code": 201,
  "message": "Kategori berhasil dibuat",
  "data": {
    "id": "01a298c4-c607-73c5-a9ec-c27a69beb306",
    "name": "Kerja",
    "icon_id": "3e09c5de-8065-441c-87e0-7bd3285a6c53",
    "created_at": "2026-12-22T10:00:00.000000Z",
    "updated_at": "2026-12-22T10:00:00.000000Z"
  }
}
```

Gagal 422:

```json
{
  "code": 422,
  "message": "Kategori sudah ada",
  "data": null
}
```

```json
{
  "code": 422,
  "message": "Icon tidak ditemukan",
  "data": null
}
```

---

## PATCH /category/{id} 🔒

Input:

```json
{
  "name": "Pribadi",
  "icon_id": "3e09c5de-8065-441c-87e0-7bd3285a6c53"
}
```

Output 200:

```json
{
  "code": 200,
  "message": "Kategori berhasil diperbarui",
  "data": {
    "id": "01a298c4-c607-73c5-a9ec-c27a69beb306",
    "name": "Pribadi",
    "icon_id": "3e09c5de-8065-441c-87e0-7bd3285a6c53",
    "created_at": "2026-12-22T10:00:00.000000Z",
    "updated_at": "2026-12-22T10:05:00.000000Z"
  }
}
```

Gagal 404:

```json
{
  "code": 404,
  "message": "Kategori tidak ditemukan",
  "data": null
}
```

Gagal 422:

```json
{
  "code": 422,
  "message": "Kategori sudah ada",
  "data": null
}
```

---

## DELETE /category/{id} 🔒

Input: `id` di URL.

Output 200:

```json
{
  "code": 200,
  "message": "Kategori dihapus",
  "data": null
}
```

Gagal 404:

```json
{
  "code": 404,
  "message": "Kategori tidak ditemukan",
  "data": null
}
```

---

## GET /category/{id}/tasks 🔒

Input: `id` di URL.

Output 200:

```json
{
  "code": 200,
  "message": "Daftar task kategori",
  "data": [
    {
      "id": "01a298c4-c6a1-73a4-9f52-5b5f8a3a8a01",
      "user_id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
      "category_id": "01a298c4-c607-73c5-a9ec-c27a69beb306",
      "title": "Belajar Laravel",
      "description": null,
      "due_date": null,
      "status": "pending",
      "completed_at": null,
      "created_at": "2026-12-22T10:00:00.000000Z",
      "updated_at": null
    }
  ]
}
```

Kosong:

```json
{
  "code": 200,
  "message": "Belum ada task di kategori ini",
  "data": []
}
```

Gagal 404:

```json
{
  "code": 404,
  "message": "Kategori tidak ditemukan",
  "data": null
}
```

---

## GET /tasks 🔒

Input: query `status` (opsional): `pending`, `in_progress`, `completed`, atau `trash`.
Tanpa `status` → semua task user.

Output 200:

```json
{
  "code": 200,
  "message": "Daftar task",
  "data": [
    {
      "id": "01a298c4-c6a1-73a4-9f52-5b5f8a3a8a01",
      "user_id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
      "category_id": "01a298c4-c607-73c5-a9ec-c27a69beb306",
      "title": "Belajar Laravel",
      "description": null,
      "due_date": null,
      "status": "pending",
      "completed_at": null,
      "created_at": "2026-12-22T10:00:00.000000Z",
      "updated_at": null
    }
  ]
}
```

Contoh filter:

- `GET /tasks?status=completed` → hanya task berstatus `completed` (untuk view Completed).
- `GET /tasks?status=trash` → hanya task yang sudah masuk trash (untuk view Trash).

`status` tidak valid:

```json
{
  "code": 422,
  "message": "Validasi gagal",
  "data": {
    "status": [
      "The status field must be one of: pending, in_progress, completed, trash."
    ]
  }
}
```

---

## POST /tasks 🔒

Input:

```json
{
  "title": "Belajar Laravel",
  "description": "Bab 3",
  "status": "pending",
  "category_id": "01a298c4-c607-73c5-a9ec-c27a69beb306"
}
```

Output 201 (tanpa envelope):

```json
{
  "message": "Task berhasil ditambahkan",
  "data": {
    "id": "01a298c4-c6a1-73a4-9f52-5b5f8a3a8a01",
    "user_id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
    "category_id": "01a298c4-c607-73c5-a9ec-c27a69beb306",
    "title": "Belajar Laravel",
    "description": "Bab 3",
    "due_date": null,
    "status": "pending",
    "completed_at": null,
    "created_at": "2026-12-22T10:00:00.000000Z",
    "updated_at": "2026-12-22T10:00:00.000000Z"
  }
}
```

Gagal 422:

```json
{
  "code": 422,
  "message": "Validasi gagal",
  "data": {
    "title": [
      "The title field is required."
    ]
  }
}
```

---

## PATCH /tasks/{id} 🔒

Input:

```json
{
  "title": "Belajar Laravel 12",
  "description": "Bab 4",
  "status": "completed",
  "category_id": "01a298c4-c607-73c5-a9ec-c27a69beb306"
}
```

Catatan: `status: "trash"` memindahkan task ke Trash (bukan hapus permanen).
Hapus permanen (irreversibel) memakai `DELETE /tasks/{id}`.
Pulihkan task dari Trash: `PATCH /tasks/{id}` dengan `status: "pending"`.

Output 200 (tanpa envelope):

```json
{
  "message": "Task berhasil diperbarui",
  "data": {
    "id": "01a298c4-c6a1-73a4-9f52-5b5f8a3a8a01",
    "user_id": "01a298c4-c5c9-73b0-b3e8-0c1013c3ab09",
    "category_id": "01a298c4-c607-73c5-a9ec-c27a69beb306",
    "title": "Belajar Laravel 12",
    "description": "Bab 4",
    "due_date": null,
    "status": "completed",
    "completed_at": null,
    "created_at": "2026-12-22T10:00:00.000000Z",
    "updated_at": "2026-12-22T10:05:00.000000Z"
  }
}
```

Gagal 404:

```json
{
  "message": "No query results for model [App\\Models\\Task] 01a298c4-..."
}
```

Gagal 422:

```json
{
  "code": 422,
  "message": "Validasi gagal",
  "data": {
    "status": [
      "The selected status is invalid."
    ]
  }
}
```

---

## DELETE /tasks/{id} 🔒

Input: `id` di URL.

Output 200:

```json
{
  "code": 200,
  "message": "Task dihapus",
  "data": null
}
```

Gagal 404:

```json
{
  "message": "No query results for model [App\\Models\\Task] 01a298c4-..."
}
```

---

## GET /search?q= 🔒

Input: query `q`.

Output 200:

```json
{
  "code": 200,
  "message": "Hasil pencarian",
  "data": {
    "tasks": [
      {
        "id": "01a298c4-c6a1-73a4-9f52-5b5f8a3a8a01",
        "title": "Belajar Laravel"
      }
    ],
    "lists": [
      {
        "id": "01a298c4-c607-73c5-a9ec-c27a69beb306",
        "name": "Kerja"
      }
    ]
  }
}
```

`q` kosong:

```json
{
  "code": 200,
  "message": "Hasil pencarian",
  "data": {
    "tasks": [],
    "lists": []
  }
}
```

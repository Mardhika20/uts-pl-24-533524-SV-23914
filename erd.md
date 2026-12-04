# ERD — Fitur Rencana Masak RecipeBox
Fitur ini menambahkan **satu tabel baru**, `meal_plans`, yang terhubung ke tabel `users` dan `recipes` yang sudah ada.

```mermaid
erDiagram
    users ||--o{ meal_plans : memiliki
    recipes ||--o{ meal_plans : direncanakan

    users {
        bigint id PK
    }
    recipes {
        bigint id PK
    }
    meal_plans {
        bigint id PK
        bigint user_id FK
        bigint recipe_id FK
        timestamp created_at
        timestamp updated_at
    }
```

## Tabel dan kolom
| Tabel | Kolom terkait | Keterangan |
|---|---|---|
| `users` (sudah ada) | `id` BIGINT UNSIGNED, PK | Pemilik rencana masak. |
| `recipes` (sudah ada) | `id` BIGINT UNSIGNED, PK | Resep yang direncanakan. |
| `meal_plans` (baru) | `id` BIGINT UNSIGNED, PK, auto increment | ID baris rencana masak. |
| `meal_plans` | `user_id` BIGINT UNSIGNED, NOT NULL, FK | Mengacu ke `users.id`. |
| `meal_plans` | `recipe_id` BIGINT UNSIGNED, NOT NULL, FK | Mengacu ke `recipes.id`. |
| `meal_plans` | `created_at`, `updated_at` TIMESTAMP, nullable | Waktu pencatatan Laravel. |

## Relasi dan aturan database
- Satu `users` dapat memiliki banyak `meal_plans`; satu `recipes` dapat muncul di rencana banyak pengguna.
- Kombinasi `user_id` dan `recipe_id` harus **UNIQUE** agar satu resep tidak tercatat dua kali untuk pengguna yang sama.
- Kedua foreign key wajib ada dan menggunakan **ON DELETE CASCADE**: data rencana ikut terhapus ketika pengguna atau resep asal dihapus.
- Migration menyediakan `up()` untuk membuat tabel dan `down()` untuk menghapus tabel, sehingga dapat di-*rollback*.
- **Maksimal 3 resep per pengguna** adalah aturan bisnis yang ditegakkan di backend, bukan melalui `UNIQUE` biasa. Pemeriksaan jumlah dan penambahan data dilakukan dalam transaksi agar permintaan bersamaan tidak melewati batas.
- Pengguna hanya boleh membaca dan menghapus baris `meal_plans` dengan `user_id` miliknya; ini diperiksa di backend.

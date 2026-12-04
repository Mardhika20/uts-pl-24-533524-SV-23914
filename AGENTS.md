# Panduan AI Agent — RecipeBox P12

## Konteks proyek
- Backend: Laravel dengan API `backend/routes/api.php` dan autentikasi Laravel Sanctum.
- Frontend: Vue di `frontend/src`, menggunakan service Axios.
- Database: MySQL, migration Laravel, dan Docker Compose.
- Fitur baru: Rencana Masak pribadi dengan maksimal 3 resep per pengguna.

## Aturan pengerjaan
1. Baca `PRD.md`, `erd.md`, `openapi.yaml`, dan `plan.md` **sebelum** menyarankan atau menulis kode.
2. Ikuti urutan lima commit pada `plan.md`: dokumentasi → tes RED → database → backend GREEN → frontend.
3. Tulis serta commit tes penerimaan lebih dulu; jangan mengubah atau melonggarkan tes agar GREEN. Jika gagal, perbaiki implementasi.
4. Gunakan tabel `meal_plans` tersendiri, relasi ke `users` dan `recipes`, FK, `UNIQUE(user_id, recipe_id)`, dan penghapusan cascade.
5. Batasi maksimal tiga resep di backend. Untuk keamanan terhadap penambahan bersamaan, lakukan pemeriksaan dan penyimpanan secara atomik dalam transaksi dengan penguncian yang sesuai.
6. Semua endpoint menggunakan `auth:sanctum`; data yang dibaca/dihapus harus milik pengguna yang sedang login.
7. Jangan mengubah fitur Favorite, Review, Smart Recipe Finder, monitoring P11, atau pengaturan keamanan yang sudah bekerja, kecuali memang diperlukan untuk integrasi yang dijelaskan.
8. Jangan menyertakan `.env`, password, token, atau rahasia lain ke commit. Jangan membuat commit di luar lima langkah perencanaan untuk perubahan fitur.
9. Jelaskan tujuan setiap file dan keputusan kode agar pemilik proyek dapat mempertanggungjawabkannya saat ditanya dosen.

## Catatan satu usulan AI yang dievaluasi
- **Usulan:** Memanfaatkan tabel `favorites` yang sudah ada untuk menyimpan resep Rencana Masak agar tidak perlu migration baru.
- **Keputusan:** Usulan tersebut tidak dipakai karena Favorite menyatakan resep yang disukai, sedangkan Rencana Masak menyatakan resep yang akan dimasak. Jika digabungkan, data dan aturan batas tiga resep bisa saling mengganggu.
- **Pengganti:** Membuat tabel `meal_plans` terpisah dengan relasi, constraint, dan endpoint sendiri. Fitur Favorite tetap berjalan seperti sebelumnya.

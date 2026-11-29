# Rencana Pengerjaan P12 — Fitur Rencana Masak RecipeBox

Pengerjaan dilakukan berurutan pada branch `feature/p12-meal-plan`. **Satu langkah menghasilkan satu commit.** Setiap langkah memiliki bukti dan kriteria selesai/gagal yang bisa diperiksa langsung dari hasil langkah tersebut.

## 1. Dokumentasi kebutuhan dan rancangan

- **Pekerjaan:** Membuat `PRD.md`, `erd.md`, `openapi.yaml`, `plan.md`, dan `AGENTS.md` di folder utama repository.
- **Selesai jika:** Kelima file tersedia; PRD memiliki empat bagian wajib dan minimal tiga kriteria penerimaan yang bisa diuji; ERD berisi tabel, kolom, relasi, dan aturan database; OpenAPI mencantumkan endpoint serta respons sukses/error. Commit ini hanya berisi dokumen.
- **Gagal jika:** Ada dokumen wajib yang belum tersedia, isi dokumen tidak lengkap, atau kode tes/fitur ikut masuk ke commit dokumentasi.
- **Commit 1:** `docs: menambahkan kebutuhan dan perencanaan fitur Rencana Masak P12`

## 2. Menulis tes sebelum implementasi (RED)

- **Pekerjaan:** Membuat `backend/tests/Feature/MealPlanTest.php` berdasarkan kriteria pada PRD, terutama batas tiga resep, duplikat, dan autentikasi. Menjalankan `php artisan test --filter=MealPlanTest` dari folder `backend` pada laptop.
- **Selesai jika:** Tes berjalan dan menunjukkan **RED karena fitur belum diimplementasikan**, bukan karena kesalahan sintaks atau konfigurasi. Screenshot hasil RED tersimpan, dan commit hanya memuat file tes.
- **Gagal jika:** Tes tidak dapat dijalankan, penyebab gagal tidak berkaitan dengan fitur, atau implementasi dibuat sebelum tes di-commit.
- **Commit 2:** `test: menambahkan tes penerimaan Rencana Masak`

## 3. Membuat database dan model

- **Pekerjaan:** Membuat migration tabel `meal_plans`, model `MealPlan`, serta relasi yang diperlukan. Menerapkan foreign key ke `users` dan `recipes`, aturan `UNIQUE(user_id, recipe_id)`, dan `ON DELETE CASCADE`.
- **Selesai jika:** Migration berhasil dijalankan, tabel beserta constraint dapat diperiksa di database, rollback berhasil, dan migration dapat dijalankan kembali. Commit hanya memuat perubahan database/model.
- **Gagal jika:** Migration atau rollback gagal, atau aturan foreign key dan unique tidak sesuai rancangan.
- **Commit 3:** `feat: menambahkan database dan model Rencana Masak`

## 4. Mengimplementasikan backend dan menguji GREEN

- **Pekerjaan:** Membuat endpoint GET, POST, dan DELETE sesuai `openapi.yaml`. Menerapkan autentikasi Sanctum, akses berdasarkan pemilik, batas maksimal tiga resep, penolakan duplikat, dan pemeriksaan batas dalam transaksi dengan penguncian agar permintaan bersamaan tidak melewati batas.
- **Selesai jika:** Tes `MealPlanTest.php` yang sama dari Commit 2 menjadi **GREEN tanpa diubah**, dan respons API sesuai kontrak OpenAPI. Screenshot hasil GREEN tersimpan.
- **Gagal jika:** Ada tes yang masih gagal, tes diubah supaya lulus, atau respons API tidak sesuai kontrak.
- **Commit 4:** `feat: mengimplementasikan API Rencana Masak`

## 5. Menghubungkan frontend dan menguji melalui Docker Compose

- **Pekerjaan:** Menambahkan tombol Rencana Masak, daftar resep tersimpan, fungsi hapus, serta pesan batas tiga resep dan duplikat pada frontend Vue. Menjalankan aplikasi melalui `docker compose up -d`.
- **Selesai jika:** Pengguna dapat menambah, melihat, dan menghapus Rencana Masak dari browser; penambahan resep keempat menampilkan penolakan; serta `docker compose ps` menunjukkan layanan aplikasi berjalan. Screenshot fitur tersimpan.
- **Gagal jika:** Fitur tidak dapat digunakan melalui frontend atau layanan Docker Compose tidak berjalan.
- **Commit 5:** `feat: menghubungkan fitur Rencana Masak ke frontend`

## Ringkasan Urutan Commit

Kelima commit dilakukan secara berurutan sesuai tahapan pengembangan:

- **Commit 1:** `docs: menambahkan kebutuhan dan perencanaan fitur Rencana Masak P12`
- **Commit 2:** `test: menambahkan tes penerimaan Rencana Masak`
- **Commit 3:** `feat: menambahkan database dan model Rencana Masak`
- **Commit 4:** `feat: mengimplementasikan API Rencana Masak`
- **Commit 5:** `feat: menghubungkan fitur Rencana Masak ke frontend`

Setiap commit hanya memuat perubahan sesuai langkah pengerjaannya. Urutan commit diperiksa melalui `git log --oneline` untuk memastikan proses pengembangan sesuai dengan rencana.

## Pemeriksaan akhir dan pengumpulan

Setelah kelima commit selesai, jalankan `git log --oneline` dan cocokkan urutannya dengan `plan.md`. Selanjutnya lakukan push, Pull Request, dan pemeriksaan GitHub Actions. Laporan `P11b_NIM_Nama.pdf` memuat screenshot tes RED dan GREEN, riwayat commit, fitur berjalan, serta satu usulan AI yang ditolak atau diubah beserta alasan dan solusi penggantinya. Pemeriksaan akhir dan pengumpulan bukan langkah commit fitur tambahan.
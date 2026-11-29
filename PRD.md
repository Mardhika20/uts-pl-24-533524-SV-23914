# PRD — Fitur Rencana Masak RecipeBox

## Masalah
Fitur Favorite menyimpan resep yang disukai, tetapi belum menyediakan daftar khusus resep yang ingin dimasak dalam waktu dekat. Pengguna memerlukan Rencana Masak yang terpisah dari Favorite agar pilihan resep lebih terarah.

## Penggunanya siapa
Pengguna RecipeBox yang sudah login dan ingin menyimpan beberapa resep sebagai rencana memasak pribadi. Setiap pengguna hanya dapat melihat dan mengubah daftar miliknya sendiri.

## Di luar cakupan
Penjadwalan berdasarkan tanggal, daftar belanja, notifikasi, berbagi rencana, rekomendasi otomatis, dan perubahan fitur Favorite yang sudah ada.

## Kriteria penerimaan
1. **KP-01 — Tambah dan lihat:** Pengguna login menambahkan resep valid melalui `POST /api/meal-plans` dan menerima HTTP **201**. `GET /api/meal-plans` menghasilkan HTTP **200** dan hanya menampilkan daftar miliknya.
2. **KP-02 — Batas khusus:** Setelah memiliki **3 resep berbeda**, pengguna yang menambahkan resep keempat menerima HTTP **422**; jumlah resep tetap 3.
3. **KP-03 — Duplikat:** Menambahkan resep yang sudah ada dalam rencana menghasilkan HTTP **409** tanpa menambah data, termasuk ketika daftar sudah penuh.
4. **KP-04 — Hapus dan isi ulang:** Menghapus resep milik sendiri melalui `DELETE /api/meal-plans/{recipe}` menghasilkan HTTP **204**. Setelah dihapus, pengguna bisa menambahkan resep lain hingga batas 3.
5. **KP-05 — Akses pribadi:** Permintaan tanpa login mendapat HTTP **401**. Menghapus resep yang tidak ada dalam daftar miliknya menghasilkan HTTP **404**.
6. **KP-06 — Input tidak valid:** `recipe_id` kosong/tidak valid menghasilkan HTTP **422**, sedangkan ID resep yang tidak ditemukan menghasilkan HTTP **404**.

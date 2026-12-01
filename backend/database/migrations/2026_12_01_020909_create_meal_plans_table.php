
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel meal_plans.
     */
    public function up(): void
    {
        Schema::create('meal_plans', function (Blueprint $table) {
            // Primary key
            $table->id();

            // Relasi ke tabel users
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Relasi ke tabel recipes
            $table->foreignId('recipe_id')
                ->constrained('recipes')
                ->cascadeOnDelete();

            // Waktu pembuatan dan pembaruan data
            $table->timestamps();

            // Mencegah resep yang sama disimpan dua kali
            // oleh pengguna yang sama
            $table->unique(['user_id', 'recipe_id']);
        });
    }

    /**
     * Menghapus tabel saat rollback.
     */
    public function down(): void
    {
        Schema::dropIfExists('meal_plans');
    }
};

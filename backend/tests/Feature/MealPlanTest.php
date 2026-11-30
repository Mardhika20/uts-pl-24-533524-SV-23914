<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MealPlanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Membuat resep pengujian menggunakan struktur RecipeBox yang sudah ada.
     */
    private function buatResep(int $nomor): Recipe
    {
        $kategori = Category::firstOrCreate(
            ['name' => 'Makanan Utama'],
            ['description' => 'Kategori untuk pengujian Rencana Masak']
        );

        return Recipe::create([
            'title' => 'Resep Uji ' . $nomor,
            'description' => 'Deskripsi resep uji ' . $nomor,
            'ingredients' => 'Bahan uji',
            'instructions' => 'Langkah memasak untuk pengujian',
            'cooking_time' => 20,
            'category_id' => $kategori->id,
        ]);
    }

    public function test_pengguna_dapat_menambahkan_dan_melihat_rencana_masak(): void
    {
        $pengguna = User::factory()->create(['role' => 'user']);
        $resep = $this->buatResep(1);
        Sanctum::actingAs($pengguna);

        $this->postJson('/api/meal-plans', [
            'recipe_id' => $resep->id,
        ])->assertCreated()
            ->assertJsonPath('data.recipe_id', $resep->id);

        $this->getJson('/api/meal-plans')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.recipe.id', $resep->id);

        $this->assertDatabaseHas('meal_plans', [
            'user_id' => $pengguna->id,
            'recipe_id' => $resep->id,
        ]);
    }

    public function test_resep_keempat_ditolak_dengan_status_422(): void
    {
        $pengguna = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($pengguna);

        for ($nomor = 1; $nomor <= 3; $nomor++) {
            $resep = $this->buatResep($nomor);
            $this->postJson('/api/meal-plans', [
                'recipe_id' => $resep->id,
            ])->assertCreated();
        }

        $resepKeempat = $this->buatResep(4);
        $this->postJson('/api/meal-plans', [
            'recipe_id' => $resepKeempat->id,
        ])->assertStatus(422);

        $this->assertDatabaseCount('meal_plans', 3);
        $this->assertDatabaseMissing('meal_plans', [
            'user_id' => $pengguna->id,
            'recipe_id' => $resepKeempat->id,
        ]);
    }

    public function test_resep_duplikat_ditolak_409_meski_daftar_penuh(): void
    {
        $pengguna = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($pengguna);

        $resepPertama = null;
        for ($nomor = 1; $nomor <= 3; $nomor++) {
            $resep = $this->buatResep($nomor);
            $resepPertama ??= $resep;

            $this->postJson('/api/meal-plans', [
                'recipe_id' => $resep->id,
            ])->assertCreated();
        }

        $this->postJson('/api/meal-plans', [
            'recipe_id' => $resepPertama->id,
        ])->assertStatus(409);

        $this->assertDatabaseCount('meal_plans', 3);
    }

    public function test_resep_dapat_dihapus_lalu_slot_dapat_diisi_kembali(): void
    {
        $pengguna = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($pengguna);

        $resepPertama = null;
        for ($nomor = 1; $nomor <= 3; $nomor++) {
            $resep = $this->buatResep($nomor);
            $resepPertama ??= $resep;

            $this->postJson('/api/meal-plans', [
                'recipe_id' => $resep->id,
            ])->assertCreated();
        }

        $this->deleteJson('/api/meal-plans/' . $resepPertama->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('meal_plans', [
            'user_id' => $pengguna->id,
            'recipe_id' => $resepPertama->id,
        ]);

        $resepPengganti = $this->buatResep(4);
        $this->postJson('/api/meal-plans', [
            'recipe_id' => $resepPengganti->id,
        ])->assertCreated();

        $this->assertDatabaseCount('meal_plans', 3);
    }

    public function test_pengguna_hanya_dapat_melihat_dan_menghapus_milik_sendiri(): void
    {
        $pemilik = User::factory()->create(['role' => 'user']);
        $penggunaLain = User::factory()->create(['role' => 'user']);
        $resep = $this->buatResep(1);

        Sanctum::actingAs($pemilik);
        $this->postJson('/api/meal-plans', [
            'recipe_id' => $resep->id,
        ])->assertCreated();

        Sanctum::actingAs($penggunaLain);
        $this->getJson('/api/meal-plans')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->deleteJson('/api/meal-plans/' . $resep->id)
            ->assertNotFound();

        $this->assertDatabaseHas('meal_plans', [
            'user_id' => $pemilik->id,
            'recipe_id' => $resep->id,
        ]);
    }

    public function test_pengguna_tanpa_login_ditolak_401(): void
    {
        $resep = $this->buatResep(1);

        $this->getJson('/api/meal-plans')->assertUnauthorized();
        $this->postJson('/api/meal-plans', [
            'recipe_id' => $resep->id,
        ])->assertUnauthorized();
        $this->deleteJson('/api/meal-plans/' . $resep->id)
            ->assertUnauthorized();
    }

    public function test_input_tidak_valid_422_dan_resep_tidak_ditemukan_404(): void
    {
        $pengguna = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($pengguna);

        $this->postJson('/api/meal-plans', [])->assertUnprocessable();
        $this->postJson('/api/meal-plans', [
            'recipe_id' => 'bukan-angka',
        ])->assertUnprocessable();
        $this->postJson('/api/meal-plans', [
            'recipe_id' => 99999999,
        ])->assertNotFound();
    }
}

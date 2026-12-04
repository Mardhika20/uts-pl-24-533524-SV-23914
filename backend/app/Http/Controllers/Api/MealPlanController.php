<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

class MealPlanController extends Controller
{
    /**
     * Menampilkan daftar Rencana Masak milik pengguna.
     */
    public function index(Request $request): JsonResponse
    {
        $mealPlans = $request->user()
            ->mealPlans()
            ->with('recipe')
            ->latest()
            ->get();

        return response()->json([
            'message' => 'Daftar Rencana Masak berhasil diambil.',
            'data' => $mealPlans,
        ], 200);
    }

    /**
     * Menambahkan resep ke Rencana Masak.
     */
    public function store(Request $request): JsonResponse
    {
        // Validasi input.
        $validated = $request->validate([
            'recipe_id' => ['required', 'integer', 'min:1'],
        ]);

        // Memeriksa keberadaan resep.
        $recipe = Recipe::find($validated['recipe_id']);

        if (!$recipe) {
            return response()->json([
                'message' => 'Resep tidak ditemukan.',
            ], 404);
        }

        try {
            $result = DB::transaction(function () use ($request, $recipe) {

                // Mengunci data pengguna selama transaksi.
                $user = User::whereKey($request->user()->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Memeriksa resep duplikat terlebih dahulu.
                $duplicate = MealPlan::where('user_id', $user->id)
                    ->where('recipe_id', $recipe->id)
                    ->exists();

                if ($duplicate) {
                    return [
                        'status' => 409,
                        'body' => [
                            'message' => 'Resep sudah ada dalam Rencana Masak.',
                        ],
                    ];
                }

                // Menghitung jumlah resep pengguna.
                $total = MealPlan::where('user_id', $user->id)
                    ->count();

                // Membatasi maksimal tiga resep per pengguna.
                if ($total >= 3) {
                    return [
                        'status' => 422,
                        'body' => [
                            'message' => 'Batas maksimal 3 resep sudah tercapai.',
                        ],
                    ];
                }

                // Menyimpan resep ke Rencana Masak.
                $mealPlan = $user->mealPlans()->create([
                    'recipe_id' => $recipe->id,
                ]);

                $mealPlan->load('recipe');

                return [
                    'status' => 201,
                    'body' => [
                        'message' => 'Resep berhasil ditambahkan.',
                        'data' => $mealPlan,
                    ],
                ];
            });

            return response()->json(
                $result['body'],
                $result['status']
            );

        } catch (QueryException $exception) {

            // Menangani duplikasi akibat permintaan bersamaan.
            $duplicate = MealPlan::where('user_id', $request->user()->id)
                ->where('recipe_id', $recipe->id)
                ->exists();

            if ($duplicate) {
                return response()->json([
                    'message' => 'Resep sudah ada dalam Rencana Masak.',
                ], 409);
            }

            throw $exception;
        }
    }

    /**
     * Menghapus resep dari Rencana Masak pengguna.
     */
    public function destroy(
        Request $request,
        int $recipe
    ): JsonResponse|Response {

        // Mencari resep berdasarkan pengguna yang sedang login.
        $mealPlan = $request->user()
            ->mealPlans()
            ->where('recipe_id', $recipe)
            ->first();

        // Jika resep bukan milik pengguna atau tidak ditemukan.
        if (!$mealPlan) {
            return response()->json([
                'message' => 'Resep tidak ditemukan dalam Rencana Masak.',
            ], 404);
        }

        // Menghapus resep dari Rencana Masak.
        $mealPlan->delete();

        return response()->noContent();
    }
}

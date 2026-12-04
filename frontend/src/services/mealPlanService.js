import api from './api'

// Mengambil daftar Rencana Masak pengguna
export async function getMealPlans() {
  const response = await api.get('/meal-plans')
  return response.data
}

// Menambahkan resep ke Rencana Masak
export async function addMealPlan(recipeId) {
  const response = await api.post('/meal-plans', {
    recipe_id: recipeId
  })

  return response.data
}

// Menghapus resep berdasarkan ID resep
export async function removeMealPlan(recipeId) {
  await api.delete(`/meal-plans/${recipeId}`)
}

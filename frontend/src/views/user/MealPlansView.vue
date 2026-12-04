
<script setup>
import { ref, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'

// [TAHAP 6d] Menambahkan import removeMealPlan
import {
  getMealPlans,
  removeMealPlan
} from '../../services/mealPlanService'

const mealPlans = ref([])
const loading = ref(true)
const errorMessage = ref('')
const brokenImages = ref(new Set())

// [TAHAP 6d] State penghapusan resep
const deletingId = ref(null)
const actionMessage = ref('')
const actionError = ref('')

// [TAHAP 6e] Batas maksimal resep
const MAX_MEAL_PLANS = 3

// Menghitung jumlah resep tersimpan
const totalRecipes = computed(() => mealPlans.value.length)

// [TAHAP 6e] Memeriksa apakah kapasitas sudah penuh
const isMealPlanFull = computed(() =>
  totalRecipes.value >= MAX_MEAL_PLANS
)

// Mengambil daftar Rencana Masak
async function loadMealPlans() {
  loading.value = true
  errorMessage.value = ''
  brokenImages.value = new Set()

  try {
    const response = await getMealPlans()

    mealPlans.value = Array.isArray(response?.data)
      ? response.data
      : []

  } catch (error) {
    mealPlans.value = []

    if (error.response?.status === 401) {
      errorMessage.value =
        'Silakan login terlebih dahulu.'
    } else {
      errorMessage.value =
        error.response?.data?.message ||
        'Gagal mengambil daftar Rencana Masak.'
    }

  } finally {
    loading.value = false
  }
}

// ==========================================
// [TAHAP 6d] Fungsi menghapus Rencana Masak
// ==========================================
async function deleteMealPlan(recipeId) {
  // Mencegah penghapusan secara bersamaan
  if (deletingId.value !== null) return

  // Menampilkan konfirmasi penghapusan
  const confirmed = window.confirm(
    'Apakah kamu yakin ingin menghapus resep ini dari Rencana Masak?'
  )

  // Membatalkan penghapusan jika memilih Cancel
  if (!confirmed) return

  deletingId.value = recipeId
  actionMessage.value = ''
  actionError.value = ''

  try {
    // Mengirim permintaan DELETE ke API
    await removeMealPlan(recipeId)

    // Memperbarui daftar resep setelah penghapusan
    mealPlans.value = mealPlans.value.filter(
      item => Number(item.recipe_id) !== Number(recipeId)
    )

    // Menampilkan pesan berhasil
    actionMessage.value =
      'Resep berhasil dihapus dari Rencana Masak.'

    // [TAHAP 6e]
    // Jumlah resep dan pesan kapasitas penuh
    // otomatis diperbarui melalui computed()

  } catch (error) {
    const status = error.response?.status

    if (status === 401) {
      actionError.value =
        'Silakan login terlebih dahulu.'

    } else if (status === 404) {
      actionError.value =
        'Resep tidak ditemukan dalam Rencana Masak.'

    } else {
      actionError.value =
        error.response?.data?.message ||
        'Gagal menghapus resep. Silakan coba lagi.'
    }

  } finally {
    deletingId.value = null
  }
}

// Memeriksa gambar resep
function hasImage(item) {
  return Boolean(item.recipe?.image_url) &&
    !brokenImages.value.has(item.recipe_id)
}

// Menangani gambar yang gagal dimuat
function markImageError(recipeId) {
  brokenImages.value = new Set([
    ...brokenImages.value,
    recipeId
  ])
}

onMounted(loadMealPlans)
</script>

<template>
  <main class="mealplans-page">
    <div class="mealplans-container">

      <!-- Judul halaman -->
      <div class="mealplans-heading">
        <div>
          <p class="mealplans-eyebrow">
            KOLEKSI PERSONAL ANDA
          </p>

          <h1>Rencana Masak Saya</h1>

          <p class="mealplans-description">
            Susun hingga tiga resep untuk rencana memasakmu.
          </p>
        </div>

        <RouterLink
          to="/recipes"
          class="mealplans-browse"
        >
          + Jelajahi Resep
        </RouterLink>
      </div>

      <!-- [TAHAP 6e] Jumlah resep tersimpan -->
      <p class="mealplans-count">
        <strong>{{ totalRecipes }}</strong>
        dari {{ MAX_MEAL_PLANS }} resep tersimpan
      </p>

      <!-- [TAHAP 6e] Pesan batas maksimal resep -->
      <div
        v-if="!loading && !errorMessage && isMealPlanFull"
        class="mealplans-warning"
        role="status"
      >
        <span class="mealplans-warning-icon">⚠</span>

        <div>
          <strong>
            Batas maksimal 3 resep sudah tercapai.
          </strong>

          <p>
            Hapus salah satu resep dari Rencana Masak
            untuk menambahkan resep baru.
          </p>
        </div>
      </div>

      <!-- [TAHAP 6d] Pesan berhasil menghapus -->
      <p
        v-if="actionMessage"
        class="mealplans-success"
        role="status"
      >
        {{ actionMessage }}
      </p>

      <!-- [TAHAP 6d] Pesan gagal menghapus -->
      <p
        v-if="actionError"
        class="mealplans-action-error"
        role="alert"
      >
        {{ actionError }}
      </p>

      <!-- Loading -->
      <div v-if="loading" class="mealplans-state">
        Memuat Rencana Masak...
      </div>

      <!-- Error -->
      <div
        v-else-if="errorMessage"
        class="mealplans-state"
        role="alert"
      >
        <p>{{ errorMessage }}</p>

        <button
          type="button"
          class="mealplans-browse"
          @click="loadMealPlans"
        >
          Coba Lagi
        </button>
      </div>

      <!-- Daftar kosong -->
      <div
        v-else-if="totalRecipes === 0"
        class="mealplans-state"
      >
        <div class="mealplans-empty-icon">🍲</div>

        <h2>Belum Ada Rencana Masak</h2>

        <p>
          Kamu belum menyimpan resep untuk dimasak.
          Yuk, jelajahi resep terlebih dahulu!
        </p>

        <RouterLink
          to="/recipes"
          class="mealplans-browse"
        >
          Jelajahi Resep
        </RouterLink>
      </div>

      <!-- Daftar resep -->
      <div v-else class="mealplans-grid">
        <article
          v-for="item in mealPlans"
          :key="item.id"
          class="mealplans-card"
        >

          <!-- Gambar resep -->
          <RouterLink
            :to="`/recipes/${item.recipe_id}`"
            class="mealplans-image"
          >
            <img
              v-if="hasImage(item)"
              :src="item.recipe.image_url"
              :alt="item.recipe.title"
              @error="markImageError(item.recipe_id)"
            />

            <div v-else class="mealplans-placeholder">
              🍲
            </div>
          </RouterLink>

          <!-- Informasi resep -->
          <div class="mealplans-card-content">
            <span class="mealplans-tag">
              Rencana Masak
            </span>

            <h2>
              {{ item.recipe?.title || 'Resep Tersimpan' }}
            </h2>

            <p class="mealplans-meta">
              ◷ {{ item.recipe?.cooking_time ?? '—' }} menit
              ·
              {{ item.recipe?.difficulty || '—' }}
            </p>

            <!-- =====================================
                 [TAHAP 6d] Tombol detail dan hapus
                 ===================================== -->
            <div class="mealplans-card-actions">

              <!-- Tombol detail resep -->
              <RouterLink
                :to="`/recipes/${item.recipe_id}`"
                class="mealplans-detail"
              >
                Lihat Detail Resep →
              </RouterLink>

              <!-- [TAHAP 6d] Tombol Hapus -->
              <button
                type="button"
                class="mealplans-delete"
                :disabled="deletingId !== null"
                @click="deleteMealPlan(item.recipe_id)"
              >
                {{
                  deletingId === item.recipe_id
                    ? 'Menghapus...'
                    : 'Hapus'
                }}
              </button>

            </div>
          </div>
        </article>
      </div>

    </div>
  </main>
</template>

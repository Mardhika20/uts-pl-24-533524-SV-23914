
<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'

// CSS utama RecipeBox
import '../../assets/styles/main.css'

import {
  getRecipeById,
  getRecipes,
  getCategories
} from '../../services/recipeService'

import {
  getFavorites,
  addFavorite,
  removeFavorite
} from '../../services/favoriteService'

// Integrasi API Rencana Masak
import {
  getMealPlans,
  addMealPlan
} from '../../services/mealPlanService'

import RecipeReviews from '../../components/recipe/RecipeReviews.vue'

const route = useRoute()
const router = useRouter()

const recipe = ref(null)
const recipes = ref([])
const categories = ref([])
const favorites = ref([])

const loading = ref(true)
const error = ref('')
const favoriteError = ref('')
const favoriteBusy = ref(false)

const imageFailed = ref(false)
const brokenRelated = ref(new Set())
const checkedIngredients = ref([])

// State Rencana Masak
const mealPlans = ref([])
const mealBusy = ref(false)
const mealError = ref('')
const mealMessage = ref('')

// Menentukan batas maksimal resep
const MAX_MEAL_PLANS = 3

function unwrap(response) {
  return response?.data ?? response
}

function arrayOf(response) {
  const value = unwrap(response)

  return Array.isArray(value)
    ? value
    : Array.isArray(value?.data)
      ? value.data
      : []
}

function parseItems(value) {
  if (Array.isArray(value)) {
    return value
      .map(item =>
        typeof item === 'string'
          ? item
          : item?.text ?? item?.name ?? item?.description ?? ''
      )
      .filter(Boolean)
  }

  if (!value) return []

  if (typeof value === 'string') {
    try {
      const parsed = JSON.parse(value)

      if (Array.isArray(parsed)) {
        return parseItems(parsed)
      }
    } catch {
      // Menggunakan teks biasa
    }

    return value
      .split(/\r?\n/)
      .map(item =>
        item.trim().replace(/^\s*(?:\d+[.)]|[-•])\s*/, '')
      )
      .filter(Boolean)
  }

  return []
}

// Daftar bahan resep
const ingredientItems = computed(() =>
  parseItems(recipe.value?.ingredients)
)

// Daftar langkah memasak
const instructionItems = computed(() =>
  parseItems(recipe.value?.instructions)
)

// Daftar ID resep favorit
const favoriteIds = computed(() =>
  new Set(
    favorites.value.map(item =>
      Number(item.recipe_id ?? item.recipe?.id ?? item.id)
    )
  )
)

// Memeriksa apakah resep sudah menjadi favorit
const isFavorite = computed(() =>
  recipe.value &&
  favoriteIds.value.has(Number(recipe.value.id))
)

// Memeriksa apakah resep sudah tersimpan di Rencana Masak
const isPlanned = computed(() =>
  recipe.value &&
  mealPlans.value.some(
    item => Number(item.recipe_id) === Number(recipe.value.id)
  )
)

// Memeriksa apakah batas maksimal tercapai
const isMealPlanFull = computed(() =>
  mealPlans.value.length >= MAX_MEAL_PLANS
)

// Menampilkan resep terkait
const relatedRecipes = computed(() => {
  if (!recipe.value) return []

  return recipes.value
    .filter(
      item => Number(item.id) !== Number(recipe.value.id)
    )
    .sort(
      (a, b) =>
        Number(b.category_id === recipe.value.category_id) -
        Number(a.category_id === recipe.value.category_id)
    )
    .slice(0, 4)
})

// Mengambil nama kategori
function categoryName(item) {
  return (
    item.category?.name ||
    categories.value.find(
      category =>
        Number(category.id) === Number(item.category_id)
    )?.name ||
    'Tanpa kategori'
  )
}

// Menangani gambar yang gagal dimuat
function markBroken(id) {
  brokenRelated.value = new Set([
    ...brokenRelated.value,
    id
  ])
}

// Membuka halaman detail resep
function openRecipe(id) {
  router.push(`/recipes/${id}`)
}

// Mengambil seluruh data detail resep
async function load() {
  loading.value = true
  error.value = ''
  recipe.value = null
  imageFailed.value = false
  checkedIngredients.value = []

  // [TAHAP 6e] Menghapus pesan sebelumnya
  // ketika membuka halaman detail resep
  mealError.value = ''
  mealMessage.value = ''
  mealPlans.value = []

  try {
    const [
      detail,
      allRecipes,
      allCategories,
      allFavorites,
      allMealPlans
    ] = await Promise.allSettled([
      getRecipeById(route.params.id),
      getRecipes(),
      getCategories(),
      getFavorites(),
      getMealPlans()
    ])

    if (detail.status !== 'fulfilled') {
      throw detail.reason
    }

    recipe.value = unwrap(detail.value)

    if (!recipe.value?.id) {
      throw new Error('Resep tidak ditemukan.')
    }

    recipes.value =
      allRecipes.status === 'fulfilled'
        ? arrayOf(allRecipes.value)
        : []

    categories.value =
      allCategories.status === 'fulfilled'
        ? arrayOf(allCategories.value)
        : []

    favorites.value =
      allFavorites.status === 'fulfilled'
        ? arrayOf(allFavorites.value)
        : []

    // Mengambil daftar Rencana Masak
    mealPlans.value =
      allMealPlans.status === 'fulfilled'
        ? arrayOf(allMealPlans.value)
        : []

    // [TAHAP 6e] Menangani kegagalan mengambil
    // daftar Rencana Masak
    if (allMealPlans.status === 'rejected') {
      const status = allMealPlans.reason?.response?.status

      mealError.value =
        status === 401
          ? 'Silakan login terlebih dahulu.'
          : 'Gagal memuat Rencana Masak. Coba muat ulang halaman.'
    }

  } catch (e) {
    error.value =
      e?.response?.data?.message ||
      e?.message ||
      'Gagal memuat resep.'

  } finally {
    loading.value = false
  }
}

// Menambahkan atau menghapus resep favorit
async function changeFavorite(id) {
  if (favoriteBusy.value) return

  favoriteBusy.value = true
  favoriteError.value = ''

  try {
    if (favoriteIds.value.has(Number(id))) {
      await removeFavorite(id)
    } else {
      await addFavorite(id)
    }

    favorites.value = arrayOf(await getFavorites())

  } catch (e) {
    favoriteError.value =
      e?.response?.data?.message ||
      'Gagal mengubah favorit. Coba lagi.'

  } finally {
    favoriteBusy.value = false
  }
}

// ==============================================
// [TAHAP 6e] Menyimpan resep ke Rencana Masak
// dan menampilkan pesan batas serta duplikasi
// ==============================================
async function saveToMealPlan() {
  if (!recipe.value || mealBusy.value) return

  // Menghapus pesan sebelumnya
  mealError.value = ''
  mealMessage.value = ''

  // Validasi resep sudah tersimpan
  if (isPlanned.value) {
    mealError.value =
      'Resep ini sudah tersimpan di Rencana Masak.'

    return
  }

  // Validasi batas maksimal tiga resep
  if (isMealPlanFull.value) {
    mealError.value =
      'Batas maksimal 3 resep sudah tercapai. Hapus salah satu resep terlebih dahulu.'

    return
  }

  mealBusy.value = true

  try {
    // Menambahkan resep melalui API
    await addMealPlan(recipe.value.id)

    // Memperbarui daftar Rencana Masak
    try {
      mealPlans.value = arrayOf(await getMealPlans())

      mealMessage.value =
        'Resep berhasil ditambahkan ke Rencana Masak.'
    } catch {
      mealMessage.value =
        'Resep berhasil disimpan. Muat ulang halaman untuk memperbarui daftar.'
    }

  } catch (error) {
    const status = error.response?.status

    // Resep sudah tersimpan
    if (status === 409) {
      mealError.value =
        'Resep ini sudah tersimpan di Rencana Masak.'

    // [TAHAP 6e] Batas maksimal atau validasi gagal
    } else if (status === 422) {
      mealError.value =
        error.response?.data?.message ||
        'Batas maksimal 3 resep sudah tercapai.'

    // Resep tidak ditemukan
    } else if (status === 404) {
      mealError.value =
        'Resep tidak ditemukan.'

    // Pengguna belum login
    } else if (status === 401) {
      mealError.value =
        'Silakan login terlebih dahulu.'

    // Kesalahan lainnya
    } else {
      mealError.value =
        error.response?.data?.message ||
        'Gagal menyimpan resep. Silakan coba lagi.'
    }

  } finally {
    mealBusy.value = false
  }
}

// Mengubah status favorit pada resep utama
function toggleFavorite() {
  if (recipe.value) {
    changeFavorite(recipe.value.id)
  }
}

// Mengubah status favorit pada resep terkait
function toggleRelated(item) {
  changeFavorite(item.id)
}

watch(() => route.params.id, load)

onMounted(load)
</script>

<template>
  <main class="detail-page">
    <div class="container">

      <!-- Tombol kembali -->
      <button
        class="back"
        @click="router.push('/recipes')"
      >
        ← &nbsp; Kembali ke Jelajahi Resep
      </button>

      <!-- Loading -->
      <p v-if="loading" class="status">
        Memuat detail resep...
      </p>

      <!-- Error -->
      <div v-else-if="error" class="status error">
        {{ error }}

        <button @click="load">
          Coba lagi
        </button>
      </div>

      <template v-else-if="recipe">

        <!-- Informasi utama resep -->
        <div class="hero">

          <!-- Gambar resep -->
          <div class="main-photo">
            <img
              v-if="recipe.image_url && !imageFailed"
              :src="recipe.image_url"
              :alt="recipe.title"
              @error="imageFailed = true"
            />

            <div v-else class="placeholder">
              🍲
            </div>
          </div>

          <div class="summary">
            <span class="tag">
              {{ categoryName(recipe) }}
            </span>

            <h1>{{ recipe.title }}</h1>

            <p class="description">
              {{
                recipe.description ||
                'Nikmati resep pilihan dari dapur RecipeBox.'
              }}
            </p>

            <!-- Informasi waktu, porsi, dan kesulitan -->
            <div class="stats">
              <div>
                <span class="stat-icon">◷</span>

                <strong>
                  {{ recipe.cooking_time ?? '—' }} menit
                </strong>

                <small>Waktu memasak</small>
              </div>

              <div>
                <span class="stat-icon">♙</span>

                <strong>
                  {{ recipe.servings ?? '—' }} porsi
                </strong>

                <small>Jumlah porsi</small>
              </div>

              <div>
                <span class="stat-icon">▥</span>

                <strong>
                  {{ recipe.difficulty || '—' }}
                </strong>

                <small>Kesulitan</small>
              </div>
            </div>

            <!-- Tombol Favorite dan Rencana Masak -->
            <div class="recipe-actions">

              <!-- Tombol Favorit -->
              <button
                class="favorite"
                :disabled="favoriteBusy"
                @click="toggleFavorite"
              >
                {{
                  isFavorite
                    ? '♡ Hapus dari Favorit'
                    : '♡ Tambah ke Favorit'
                }}
              </button>

              <!-- [TAHAP 6e] Tombol tetap dapat diklik
                   agar pesan batas atau duplikasi muncul -->
              <button
                class="meal-plan-button"
                type="button"
                :disabled="mealBusy"
                @click="saveToMealPlan"
              >
                {{
                  mealBusy
                    ? 'Menyimpan...'
                    : isPlanned
                      ? '✓ Sudah di Rencana Masak'
                      : '+ Tambah ke Rencana Masak'
                }}
              </button>
            </div>

            <!-- Pesan Favorite -->
            <p
              v-if="favoriteError"
              class="error small"
            >
              {{ favoriteError }}
            </p>

            <p
              v-else-if="isFavorite"
              class="subtle"
            >
              Tersimpan di Favorit Saya
            </p>

            <!-- Pesan kesalahan Rencana Masak-->
            <p
              v-if="mealError"
              class="meal-plan-error"
              role="alert"
            >
              {{ mealError }}
            </p>

            <!-- Pesan berhasil menyimpan resep -->
            <p
              v-else-if="mealMessage"
              class="meal-plan-success"
              role="status"
            >
              {{ mealMessage }}
            </p>

            <!-- Informasi resep sudah tersimpan -->
            <p
              v-else-if="isPlanned"
              class="meal-plan-success"
              role="status"
            >
              Resep ini sudah tersimpan di Rencana Masak.
            </p>

            <!-- Informasi kapasitas penuh -->
            <p
              v-else-if="isMealPlanFull"
              class="meal-plan-error"
              role="status"
            >
              Batas maksimal 3 resep sudah tercapai.
              Hapus salah satu resep terlebih dahulu.
            </p>

            <!-- Tautan menuju halaman Rencana Masak -->
            <RouterLink
              to="/meal-plans"
              class="meal-plan-link"
            >
              Lihat Rencana Masak
              ({{ mealPlans.length }}/{{ MAX_MEAL_PLANS }})
            </RouterLink>

          </div>
        </div>

        <!-- Bahan dan Langkah Memasak -->
        <div class="content-grid">

          <!-- Daftar bahan -->
          <section class="ingredients">
            <div class="section-heading">
              <h2>Bahan-bahan</h2>

              <span
                v-if="recipe.servings"
                class="tag"
              >
                {{ recipe.servings }} porsi
              </span>
            </div>

            <p class="hint">
              Siapkan semua bahan sebelum mulai memasak.
            </p>

            <ul>
              <li
                v-for="(item, index) in ingredientItems"
                :key="index"
              >
                <label>
                  <input
                    type="checkbox"
                    v-model="checkedIngredients"
                    :value="index"
                  />

                  <span>{{ item }}</span>
                </label>
              </li>
            </ul>

            <p
              v-if="!ingredientItems.length"
              class="hint"
            >
              Belum ada bahan yang dicantumkan.
            </p>
          </section>

          <!-- Langkah memasak -->
          <section class="instructions">
            <h2>Langkah Memasak</h2>

            <p class="hint">
              Ikuti langkah berikut untuk menyiapkan hidangan.
            </p>

            <ol>
              <li
                v-for="(step, index) in instructionItems"
                :key="index"
              >
                <span class="step-number">
                  {{ index + 1 }}
                </span>

                <div>
                  <h3>Langkah {{ index + 1 }}</h3>
                  <p>{{ step }}</p>
                </div>
              </li>
            </ol>

            <p
              v-if="!instructionItems.length"
              class="hint"
            >
              Langkah memasak belum tersedia.
            </p>
          </section>
        </div>

        <!-- Rating dan Review -->
        <RecipeReviews
          :key="recipe.id"
          :recipe-id="recipe.id"
        />

        <!-- Resep Terkait -->
        <section
          v-if="relatedRecipes.length"
          class="related"
        >
          <h2>Masakan lain untuk dicoba</h2>

          <p class="hint">
            Lengkapi meja makan dengan resep dari koleksi kami.
          </p>

          <div class="recipe-grid">
            <article
              v-for="item in relatedRecipes"
              :key="item.id"
              class="recipe-card"
            >

              <div
                class="card-photo"
                @click="openRecipe(item.id)"
              >
                <img
                  v-if="
                    item.image_url &&
                    !brokenRelated.has(item.id)
                  "
                  :src="item.image_url"
                  :alt="item.title"
                  @error="markBroken(item.id)"
                />

                <span v-else class="placeholder">
                  🍲
                </span>

                <button
                  class="heart"
                  :class="{
                    active: favoriteIds.has(Number(item.id))
                  }"
                  :disabled="favoriteBusy"
                  @click.stop="toggleRelated(item)"
                >
                  {{
                    favoriteIds.has(Number(item.id))
                      ? '♥'
                      : '♡'
                  }}
                </button>
              </div>

              <div
                class="card-body"
                @click="openRecipe(item.id)"
              >
                <span class="tag">
                  {{ categoryName(item) }}
                </span>

                <h3>{{ item.title }}</h3>

                <p>
                  ◷ {{ item.cooking_time ?? '—' }} menit
                  &nbsp; · &nbsp;
                  {{ item.difficulty || '—' }}
                </p>
              </div>
            </article>
          </div>
        </section>

      </template>
    </div>
  </main>
</template>

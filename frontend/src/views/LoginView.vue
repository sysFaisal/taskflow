<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { login } from '../api/auth'
import { pesanError } from '../api/api'

const router = useRouter()

// Variabel reaktif penyimpan input & status layar
const email = ref('')
const password = ref('')
const showPassword = ref(false)
const errorMessage = ref('')
const loading = ref(false)

// Validasi lokal
const handleLogin = async () => {
  errorMessage.value = ''

  if (!email.value.trim() || !password.value.trim()) {
    errorMessage.value = 'Email Address dan Password wajib diisi!'
    return
  }

  if (!email.value.includes('@')) {
    errorMessage.value = 'Format Email Address tidak valid (contoh: test@example.com).'
    return
  }

  loading.value = true
  try {
    const { user, token } = await login(email.value.trim(), password.value)
    localStorage.setItem('token', token)
    localStorage.setItem('user', JSON.stringify(user))
    router.push('/')
  } catch (err) {
    errorMessage.value = pesanError(err)
  } finally {
    loading.value = false
  }
}

// Fungsi pindah ke halaman Register saat tab "Create Account" diklik
const goToRegister = () => {
  router.push('/register')
}
</script>

<template>
  <div class="auth-page">
    <div class="auth-card">
      <!-- Header: Ikon Biru + Judul "Welcome Back" -->
      <div class="card-header">
        <div class="app-badge">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
            <path
              d="M5 12.5L9.5 17L19 7.5"
              stroke="#FFFFFF"
              stroke-width="2.8"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
          </svg>
        </div>
        <h1 class="card-title">Welcome Back</h1>
      </div>

      <!-- Tab Switcher: Sign In | Create Account -->
      <div class="tab-switcher">
        <button type="button" class="tab-btn active">
          Sign In
        </button>
        <button type="button" class="tab-btn" @click="goToRegister">
          Create Account
        </button>
      </div>

      <!-- Kotak Peringatan Error jika input kosong/salah -->
      <div v-if="errorMessage" class="alert-error">
        {{ errorMessage }}
      </div>

      <!-- Form Login -->
      <form @submit.prevent="handleLogin" class="auth-form">
        <!-- Input Email Address -->
        <div class="field-group">
          <label for="email">Email Address</label>
          <div class="input-box">
            <span class="input-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="5" width="18" height="14" rx="3" />
                <path d="M3 7l9 6 9-6" />
              </svg>
            </span>
            <input
              id="email"
              v-model="email"
              type="email"
              placeholder="test@example.com"
            />
          </div>
        </div>

        <!-- Input Password -->
        <div class="field-group">
          <label for="password">Password</label>
          <div class="input-box">
            <span class="input-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="5" y="11" width="14" height="10" rx="2" />
                <path d="M8 11V7a4 4 0 0 1 8 0v4" />
              </svg>
            </span>
            <input
              id="password"
              v-model="password"
              :type="showPassword ? 'text' : 'password'"
              placeholder="••••••••••••"
            />
            <button
              type="button"
              class="toggle-eye"
              @click="showPassword = !showPassword"
              :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
            >
              <!-- Ikon Mata Tertutup -->
              <svg v-if="!showPassword" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" />
                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" />
                <line x1="1" y1="1" x2="23" y2="23" />
              </svg>
              <!-- Ikon Mata Terbuka -->
              <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#374151" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Tombol Biru Sign In -->
        <button type="submit" class="btn-primary" :disabled="loading">
          {{ loading ? 'Signing in…' : 'Sign In' }}
        </button>
      </form>
    </div>
  </div>
</template>

<style scoped>
/* Latar belakang satu layar penuh tanpa scrollbar */
.auth-page {
  width: 100%;
  height: 100vh;
  overflow: hidden;
  background-color: #eef0f3;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

/* Kartu Putih di Tengah */
.auth-card {
  width: 100%;
  max-width: 410px;
  background-color: #ffffff;
  border-radius: 20px;
  padding: 36px 32px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
}

/* Header Ikon + Judul */
.card-header {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  margin-bottom: 26px;
}

.app-badge {
  width: 34px;
  height: 34px;
  background-color: #0066ff;
  border-radius: 9px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.card-title {
  font-size: 22px;
  font-weight: 700;
  color: #111827;
  margin: 0;
  letter-spacing: -0.3px;
}

/* Tab Switcher (Sign In | Create Account) */
.tab-switcher {
  display: flex;
  background-color: #f1f3f6;
  padding: 4px;
  border-radius: 10px;
  margin-bottom: 24px;
}

.tab-btn {
  flex: 1;
  height: 36px;
  border: none;
  border-radius: 8px;
  background: transparent;
  font-size: 13px;
  font-weight: 600;
  color: #6b7280;
  cursor: pointer;
  transition: all 0.2s ease;
}

.tab-btn.active {
  background-color: #ffffff;
  color: #111827;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}

.tab-btn:not(.active):hover {
  color: #111827;
}

/* Pesan Error */
.alert-error {
  background-color: #fef2f2;
  border: 1px solid #fecaca;
  color: #dc2626;
  font-size: 13px;
  padding: 10px 12px;
  border-radius: 10px;
  margin-bottom: 16px;
}

/* Form & Input */
.auth-form {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.field-group {
  display: flex;
  flex-direction: column;
  gap: 7px;
}

.field-group label {
  font-size: 13px;
  font-weight: 600;
  color: #1f2937;
}

.input-box {
  display: flex;
  align-items: center;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  height: 44px;
  padding: 0 12px;
  gap: 10px;
  transition: border-color 0.15s, background-color 0.15s;
}

.input-box:focus-within {
  border-color: #0066ff;
  background-color: #ffffff;
}

.input-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.input-box input {
  flex: 1;
  border: none;
  outline: none;
  background: transparent;
  font-size: 14px;
  color: #111827;
  width: 100%;
}

.input-box input::placeholder {
  color: #9ca3af;
}

.toggle-eye {
  background: none;
  border: none;
  padding: 4px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Tombol Utama Biru */
.btn-primary {
  margin-top: 8px;
  width: 100%;
  height: 46px;
  background-color: #0066ff;
  color: #ffffff;
  border: none;
  border-radius: 10px;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s;
}

.btn-primary:hover {
  background-color: #0052cc;
}
</style>
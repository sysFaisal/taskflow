<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { register } from '../api/auth'
import { pesanError } from '../api/api'

const router = useRouter()

const fullName = ref('')
const email = ref('')
const password = ref('')
const confirmPassword = ref('')
const showPassword = ref(false)
const showConfirmPassword = ref(false)
const errorMessage = ref('')
const loading = ref(false)

const handleRegister = async () => {
  errorMessage.value = ''
  const username = fullName.value.trim()
  const mail = email.value.trim()

  if (!username) {
    return (errorMessage.value = 'Username wajib diisi.')
  } 

  if (username.length > 50) {
    return (errorMessage.value = 'Username maksimal 50 karakter.')
  }

  if (!mail) { 
    return (errorMessage.value = 'Email wajib diisi.')
  }

  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail)) {
    return (errorMessage.value = 'Format email tidak valid (contoh: test@example.com).')
  }
  if (mail.length > 255) {
    return (errorMessage.value = 'Email maksimal 255 karakter.')
  }

  if (!password.value) {
    return (errorMessage.value = 'Password wajib diisi.')
  }
  if (password.value.length < 8){ 
    return (errorMessage.value = 'Password minimal 8 karakter.')
  }

  if (password.value !== confirmPassword.value) {
    return (errorMessage.value = 'Konfirmasi password tidak cocok.')
  }

  loading.value = true
  try {
    const { user, token } = await register(username, mail, password.value)
    localStorage.setItem('token', token)
    localStorage.setItem('user', JSON.stringify(user))
    router.push('/login')
  } catch (err) {
    errorMessage.value = pesanError(err)
  } finally {
    loading.value = false
  }
}

// Fungsi pindah ke halaman Login saat tab "Sign In" diklik
const goToLogin = () => {
  router.push('/login')
}
</script>

<template>
  <div class="auth-page">
    <div class="auth-card">
      <!-- Header: Ikon Biru + Judul "Create Account" -->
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
        <h1 class="card-title">Create Account</h1>
      </div>

      <!-- Tab Switcher: Sign In | Create Account -->
      <div class="tab-switcher">
        <button type="button" class="tab-btn" @click="goToLogin">
          Sign In
        </button>
        <button type="button" class="tab-btn active">
          Create Account
        </button>
      </div>

      <!-- Kotak Peringatan Error -->
      <div v-if="errorMessage" class="alert-error">
        {{ errorMessage }}
      </div>

      <!-- Form Register -->
      <form @submit.prevent="handleRegister" class="auth-form">
        <!-- Input Nama Lengkap -->
        <div class="field-group">
          <label for="fullName">Full Name</label>
          <div class="input-box">
            <span class="input-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="8" r="4" />
                <path d="M4 20c0-4 3.6-7 8-7s8 3 8 7" />
              </svg>
            </span>
            <input
              id="fullName"
              v-model="fullName"
              type="text"
              placeholder="Lukman Nur Hakim"
            />
          </div>
        </div>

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
              placeholder="Minimal 8 karakter"
            />
            <button
              type="button"
              class="toggle-eye"
              @click="showPassword = !showPassword"
              :title="showPassword ? 'Sembunyikan password' : 'Lihat password'"
            >
              <svg v-if="!showPassword" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" />
                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" />
                <line x1="1" y1="1" x2="23" y2="23" />
              </svg>
              <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#374151" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Input Confirm Password -->
        <div class="field-group">
          <label for="confirmPassword">Confirm Password</label>
          <div class="input-box">
            <span class="input-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="5" y="11" width="14" height="10" rx="2" />
                <path d="M8 11V7a4 4 0 0 1 8 0v4" />
              </svg>
            </span>
            <input
              id="confirmPassword"
              v-model="confirmPassword"
              :type="showConfirmPassword ? 'text' : 'password'"
              placeholder="Ulangi password"
            />
            <button
              type="button"
              class="toggle-eye"
              @click="showConfirmPassword = !showConfirmPassword"
              :title="showConfirmPassword ? 'Sembunyikan password' : 'Lihat password'"
            >
              <svg v-if="!showConfirmPassword" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" />
                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" />
                <line x1="1" y1="1" x2="23" y2="23" />
              </svg>
              <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#374151" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Tombol Biru Create Account -->
        <button type="submit" class="btn-primary" :disabled="loading">
          {{ loading ? 'Creating…' : 'Create Account' }}
        </button>
      </form>
    </div>
  </div>
</template>

<style scoped>
/* Satu layar penuh tanpa scrollbar di laptop */
.auth-page {
  width: 100%;
  height: 100vh;
  overflow: hidden;
  background-color: #eef0f3;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.auth-card {
  width: 100%;
  max-width: 410px;
  background-color: #ffffff;
  border-radius: 20px;
  padding: 24px 32px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
}

.card-header {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  margin-bottom: 16px;
}

.app-badge {
  width: 32px;
  height: 32px;
  background-color: #0066ff;
  border-radius: 9px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.card-title {
  font-size: 21px;
  font-weight: 700;
  color: #111827;
  margin: 0;
  letter-spacing: -0.3px;
}

/* Tab Switcher */
.tab-switcher {
  display: flex;
  background-color: #f1f3f6;
  padding: 4px;
  border-radius: 10px;
  margin-bottom: 16px;
}

.tab-btn {
  flex: 1;
  height: 34px;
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

/* Kotak Error */
.alert-error {
  background-color: #fef2f2;
  border: 1px solid #fecaca;
  color: #dc2626;
  font-size: 12px;
  padding: 8px 12px;
  border-radius: 8px;
  margin-bottom: 12px;
}

/* Form & Input (Jarak proporsional agar 4 kolom muat dalam 1 layar) */
.auth-form {
  display: flex;
  flex-direction: column;
  gap: 11px;
}

.field-group {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.field-group label {
  font-size: 12px;
  font-weight: 600;
  color: #1f2937;
}

.input-box {
  display: flex;
  align-items: center;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  height: 39px;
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
  font-size: 13px;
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

.btn-primary {
  margin-top: 6px;
  width: 100%;
  height: 42px;
  background-color: #0066ff;
  color: #ffffff;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s;
}

.btn-primary:hover {
  background-color: #0052cc;
}

@media (max-height: 600px) {
  .auth-page {
    height: auto;
    min-height: 100vh;
    overflow-y: auto;
  }
}
</style>
<template>
  <div class="login-page">
    <div class="login-card">
      <div class="login-logo">
        <div class="login-logo-icon">
          <svg viewBox="0 0 24 24" fill="white" width="36" height="36">
            <path d="M12 3L1 9l4 2.18v6L12 21l7-3.82v-6l2-1.09V17h2V9L12 3zm6.82 6L12 12.72 5.18 9 12 5.28 18.82 9zM17 15.99l-5 2.73-5-2.73v-3.72L12 15l5-2.73v3.72z"/>
          </svg>
        </div>
        <h1 class="login-title">School Management</h1>
        <p class="login-subtitle">Sign in to your account</p>
      </div>

      <form @submit.prevent="handleLogin" class="login-form">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input
            v-model="form.email"
            type="email"
            class="form-input"
            placeholder="admin@school.com"
            required
            autocomplete="email"
          />
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="password-wrapper">
            <input
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              class="form-input"
              placeholder="••••••••"
              required
              autocomplete="current-password"
            />
            <button type="button" class="password-toggle" @click="showPassword = !showPassword">
              <svg v-if="!showPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
              </svg>
              <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
                <path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24M1 1l22 22"/>
              </svg>
            </button>
          </div>
        </div>

        <div v-if="error" class="error-alert">{{ error }}</div>

        <button type="submit" class="btn btn-primary w-full login-btn" :disabled="loading">
          <span v-if="loading" class="spinner"></span>
          <span>{{ loading ? 'Signing in...' : 'Sign In' }}</span>
        </button>
      </form>

      <div class="login-hints">
        <p class="hint-title">Demo credentials:</p>
        <div v-for="cred in demoCredentials" :key="cred.email" class="hint-row" @click="fillCredentials(cred)">
          <span class="hint-role">{{ cred.role }}</span>
          <span class="hint-email">{{ cred.email }}</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const authStore = useAuthStore()
const router = useRouter()

const form = ref({ email: '', password: '' })
const loading = ref(false)
const error = ref('')
const showPassword = ref(false)

const demoCredentials = [
  { role: 'Super Admin', email: 'superadmin@school.com' },
  { role: 'Admin', email: 'admin@school.com' },
  { role: 'Principal', email: 'principal@school.com' },
  { role: 'Teacher', email: 'teacher@school.com' },
  { role: 'Student', email: 'student@school.com' },
  { role: 'Parent', email: 'parent@school.com' },
]

function fillCredentials(cred: { role: string; email: string }) {
  form.value.email = cred.email
  form.value.password = 'password'
  error.value = ''
}

function portalForRoles(roles: string[]): string {
  if (roles.includes('teacher') || roles.includes('class_teacher')) return '/teacher-portal/dashboard'
  if (roles.includes('student')) return '/student-portal/dashboard'
  if (roles.includes('parent')) return '/parent-portal/dashboard'
  return '/dashboard'
}

async function handleLogin() {
  error.value = ''
  loading.value = true
  try {
    await authStore.login(form.value.email, form.value.password)
    const roles: string[] = authStore.userRoles
    await router.push(portalForRoles(roles))
  } catch (e: any) {
    error.value = e?.response?.data?.message ?? 'Invalid email or password'
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #1e293b 0%, #0f172a 50%, #1e1b4b 100%);
  padding: 1rem;
}

.login-card {
  background: white;
  border-radius: 20px;
  padding: 2.5rem;
  width: 100%;
  max-width: 420px;
  box-shadow: 0 25px 60px rgba(0,0,0,0.3);
}

.login-logo {
  text-align: center;
  margin-bottom: 2rem;
}

.login-logo-icon {
  width: 64px;
  height: 64px;
  background: #4f46e5;
  border-radius: 16px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1rem;
}

.login-title {
  font-size: 1.5rem;
  font-weight: 700;
  color: #1e293b;
}

.login-subtitle {
  color: #64748b;
  font-size: 0.875rem;
  margin-top: 0.25rem;
}

.login-form {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.password-wrapper {
  position: relative;
}

.password-wrapper .form-input {
  padding-right: 2.75rem;
}

.password-toggle {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  cursor: pointer;
  color: #94a3b8;
  display: flex;
  align-items: center;
  padding: 0;
}

.password-toggle:hover {
  color: #64748b;
}

.error-alert {
  background: #fee2e2;
  border: 1px solid #fecaca;
  color: #dc2626;
  border-radius: 8px;
  padding: 0.75rem 1rem;
  font-size: 0.875rem;
}

.login-btn {
  margin-top: 0.5rem;
  justify-content: center;
  height: 44px;
  font-size: 0.9375rem;
}

.login-hints {
  margin-top: 1.5rem;
  background: #f8fafc;
  border-radius: 10px;
  padding: 1rem;
}

.hint-title {
  font-size: 0.75rem;
  font-weight: 600;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-bottom: 0.5rem;
}

.hint-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.375rem 0;
  cursor: pointer;
  border-radius: 6px;
  padding-inline: 0.5rem;
  transition: background 0.15s;
}

.hint-row:hover {
  background: #e2e8f0;
}

.hint-role {
  font-weight: 500;
  font-size: 0.8125rem;
  color: #374151;
}

.hint-email {
  font-size: 0.8125rem;
  color: #64748b;
}
</style>

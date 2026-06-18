<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">My Profile</h1>
      <p class="page-subtitle">Manage your account settings</p>
    </div>

    <div class="profile-layout">
      <!-- Profile Card -->
      <div class="card profile-sidebar">
        <div class="profile-photo-section">
          <div class="profile-photo">{{ userInitials }}</div>
          <h2 class="profile-name">{{ authStore.user?.name }}</h2>
          <p class="profile-email">{{ authStore.user?.email }}</p>
          <span class="badge badge-info">{{ userRole }}</span>
        </div>
        <div style="margin-top:1.5rem;display:flex;flex-direction:column;gap:0.25rem;">
          <button class="profile-tab-btn" :class="{ active: activeTab === 'profile' }" @click="activeTab = 'profile'">Personal Info</button>
          <button class="profile-tab-btn" :class="{ active: activeTab === 'password' }" @click="activeTab = 'password'">Change Password</button>
          <button class="profile-tab-btn" :class="{ active: activeTab === 'history' }" @click="switchToHistory">Login History</button>
        </div>
      </div>

      <!-- Content -->
      <div class="profile-main">
        <!-- Personal Info -->
        <div class="card" v-if="activeTab === 'profile'">
          <h2 class="section-title mb-4">Personal Information</h2>
          <form @submit.prevent="saveProfile">
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">Full Name</label>
                <input v-model="form.name" class="form-input" />
              </div>
              <div class="form-group">
                <label class="form-label">Phone</label>
                <input v-model="form.phone" class="form-input" />
              </div>
            </div>
            <div v-if="profileSuccess" class="success-alert mb-4">Profile updated!</div>
            <div v-if="profileError" class="error-alert mb-4">{{ profileError }}</div>
            <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Saving...' : 'Update Profile' }}</button>
          </form>
        </div>

        <!-- Change Password -->
        <div class="card" v-if="activeTab === 'password'">
          <h2 class="section-title mb-4">Change Password</h2>
          <form @submit.prevent="changePassword">
            <div class="form-group">
              <label class="form-label">Current Password</label>
              <input v-model="pwForm.current_password" type="password" class="form-input" required />
            </div>
            <div class="form-group">
              <label class="form-label">New Password</label>
              <input v-model="pwForm.password" type="password" class="form-input" required minlength="8" />
            </div>
            <div class="form-group">
              <label class="form-label">Confirm New Password</label>
              <input v-model="pwForm.password_confirmation" type="password" class="form-input" required />
            </div>
            <div v-if="pwSuccess" class="success-alert mb-4">Password changed successfully!</div>
            <div v-if="pwError" class="error-alert mb-4">{{ pwError }}</div>
            <button type="submit" class="btn btn-primary" :disabled="changingPw">{{ changingPw ? 'Changing...' : 'Change Password' }}</button>
          </form>
        </div>

        <!-- Login History -->
        <div class="card" v-if="activeTab === 'history'">
          <h2 class="section-title mb-4">Login History</h2>
          <div v-if="historyLoading" style="text-align:center;padding:2rem;color:var(--text-muted);">Loading...</div>
          <div v-else-if="!loginHistory.length" style="text-align:center;padding:2rem;color:var(--text-muted);">No login history found</div>
          <div v-else>
            <table class="data-table">
              <thead>
                <tr>
                  <th>Date & Time</th>
                  <th>IP Address</th>
                  <th>Device / Browser</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="h in loginHistory" :key="h.id">
                  <td style="font-size:0.875rem;white-space:nowrap;">{{ formatDate(h.login_at) }}</td>
                  <td style="font-size:0.875rem;">{{ h.ip_address || '—' }}</td>
                  <td>
                    <div style="font-size:0.8rem;">{{ h.browser || h.user_agent?.substring(0, 40) || '—' }}</div>
                    <div style="font-size:0.75rem;color:var(--text-muted);">{{ h.device_type || '' }}</div>
                  </td>
                  <td>
                    <span class="badge" :class="h.is_success ? 'badge-success' : 'badge-danger'">
                      {{ h.is_success ? 'Success' : 'Failed' }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>

            <div class="pagination" v-if="historyPagination.last_page > 1" style="margin-top:1rem;">
              <button class="btn btn-sm btn-ghost" :disabled="historyPagination.current_page === 1" @click="loadHistory(historyPagination.current_page - 1)">Prev</button>
              <span>Page {{ historyPagination.current_page }} of {{ historyPagination.last_page }}</span>
              <button class="btn btn-sm btn-ghost" :disabled="historyPagination.current_page === historyPagination.last_page" @click="loadHistory(historyPagination.current_page + 1)">Next</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, reactive } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { authService } from '@/services/api'

const authStore = useAuthStore()
const saving = ref(false)
const changingPw = ref(false)
const profileSuccess = ref(false)
const profileError = ref('')
const pwSuccess = ref(false)
const pwError = ref('')
const activeTab = ref<'profile' | 'password' | 'history'>('profile')
const historyLoading = ref(false)
const loginHistory = ref<any[]>([])
const historyPagination = reactive({ current_page: 1, last_page: 1 })

const form = ref({
  name: authStore.user?.name ?? '',
  phone: (authStore.user as any)?.phone ?? ''
})

const pwForm = ref({ current_password: '', password: '', password_confirmation: '' })

const userInitials = computed(() => {
  const name = authStore.user?.name ?? ''
  return name.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase()
})

const userRole = computed(() => {
  const roles = authStore.userRoles
  return roles.length > 0 ? roles[0].replace(/_/g, ' ').replace(/\b\w/g, (l: string) => l.toUpperCase()) : 'User'
})

async function saveProfile() {
  saving.value = true
  profileError.value = ''
  profileSuccess.value = false
  try {
    await authService.updateProfile(form.value)
    await authStore.fetchUser()
    profileSuccess.value = true
    setTimeout(() => profileSuccess.value = false, 3000)
  } catch (e: any) {
    profileError.value = e?.response?.data?.message ?? 'Failed to update profile'
  } finally {
    saving.value = false
  }
}

async function changePassword() {
  if (pwForm.value.password !== pwForm.value.password_confirmation) {
    pwError.value = 'Passwords do not match'
    return
  }
  changingPw.value = true
  pwError.value = ''
  pwSuccess.value = false
  try {
    await authService.changePassword(pwForm.value)
    pwSuccess.value = true
    pwForm.value = { current_password: '', password: '', password_confirmation: '' }
    setTimeout(() => pwSuccess.value = false, 3000)
  } catch (e: any) {
    pwError.value = e?.response?.data?.message ?? 'Failed to change password'
  } finally {
    changingPw.value = false
  }
}

function switchToHistory() {
  activeTab.value = 'history'
  if (!loginHistory.value.length) loadHistory()
}

async function loadHistory(page = 1) {
  historyLoading.value = true
  try {
    const res = await authService.getLoginHistory({ page })
    loginHistory.value = res.data.data
    Object.assign(historyPagination, res.data.pagination)
  } finally {
    historyLoading.value = false
  }
}

function formatDate(dt: string) {
  if (!dt) return ''
  return new Date(dt).toLocaleString('en-IN', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}
</script>

<style scoped>
.profile-layout { display: grid; grid-template-columns: 280px 1fr; gap: 1.5rem; }

.profile-photo-section { text-align: center; }
.profile-photo { width: 80px; height: 80px; background: #4f46e5; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; font-weight: 700; margin: 0 auto 1rem; }
.profile-name { font-size: 1.125rem; font-weight: 700; margin-bottom: 0.25rem; }
.profile-email { color: #64748b; font-size: 0.875rem; margin-bottom: 0.75rem; }

.profile-tab-btn { display: block; width: 100%; padding: 0.5rem 0.75rem; text-align: left; border-radius: 8px; border: none; background: none; cursor: pointer; font-size: 0.875rem; color: #374151; transition: background 0.15s; }
.profile-tab-btn:hover { background: #f1f5f9; }
.profile-tab-btn.active { background: #eef2ff; color: #4f46e5; font-weight: 600; }

.section-title { font-size: 1rem; font-weight: 600; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }

.success-alert { background: #dcfce7; border: 1px solid #bbf7d0; color: #15803d; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; }
.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; }
</style>

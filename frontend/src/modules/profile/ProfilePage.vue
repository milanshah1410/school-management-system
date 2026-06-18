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
      </div>

      <!-- Edit Form -->
      <div class="profile-main">
        <div class="card mb-4">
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
        <div class="card">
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
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { authService } from '@/services/api'

const authStore = useAuthStore()
const saving = ref(false)
const changingPw = ref(false)
const profileSuccess = ref(false)
const profileError = ref('')
const pwSuccess = ref(false)
const pwError = ref('')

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
</script>

<style scoped>
.profile-layout { display: grid; grid-template-columns: 280px 1fr; gap: 1.5rem; }

.profile-photo-section { text-align: center; }
.profile-photo { width: 80px; height: 80px; background: #4f46e5; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; font-weight: 700; margin: 0 auto 1rem; }
.profile-name { font-size: 1.125rem; font-weight: 700; margin-bottom: 0.25rem; }
.profile-email { color: #64748b; font-size: 0.875rem; margin-bottom: 0.75rem; }

.section-title { font-size: 1rem; font-weight: 600; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }

.success-alert { background: #dcfce7; border: 1px solid #bbf7d0; color: #15803d; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; }
.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; }
</style>

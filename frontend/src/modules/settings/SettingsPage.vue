<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Settings</h1>
        <p class="page-subtitle">School configuration and preferences</p>
      </div>
      <button class="btn btn-primary" @click="saveSettings" :disabled="saving">
        {{ saving ? 'Saving...' : 'Save Changes' }}
      </button>
    </div>

    <div v-if="loading" class="card loading-center"><div class="spinner"></div></div>
    <div v-else class="settings-layout">
      <!-- School Info -->
      <div class="card">
        <h2 class="section-title mb-4">School Information</h2>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">School Name</label>
            <input v-model="settings.school_name" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Short Name</label>
            <input v-model="settings.school_short_name" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input v-model="settings.school_phone" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input v-model="settings.school_email" type="email" class="form-input" />
          </div>
          <div class="form-group" style="grid-column:span 2">
            <label class="form-label">Address</label>
            <input v-model="settings.school_address" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">City</label>
            <input v-model="settings.school_city" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Country</label>
            <input v-model="settings.school_country" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Website</label>
            <input v-model="settings.school_website" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Registration No.</label>
            <input v-model="settings.school_registration_number" class="form-input" />
          </div>
        </div>
      </div>

      <!-- Academic Settings -->
      <div class="card">
        <h2 class="section-title mb-4">Academic Settings</h2>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Academic Year Start Month</label>
            <select v-model="settings.academic_year_start_month" class="form-select">
              <option v-for="m in months" :key="m.value" :value="m.value">{{ m.label }}</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Attendance Required (%)</label>
            <input v-model="settings.attendance_required_percentage" type="number" min="0" max="100" class="form-input" />
          </div>
          <div class="form-group">
            <label class="form-label">Default Grade Type</label>
            <select v-model="settings.default_grade_type" class="form-select">
              <option value="percentage">Percentage</option>
              <option value="grade">Grade</option>
              <option value="gpa">GPA</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Max Students per Class</label>
            <input v-model="settings.max_students_per_class" type="number" class="form-input" />
          </div>
        </div>
      </div>

      <!-- Other Settings -->
      <div class="card">
        <h2 class="section-title mb-4">Notifications & Misc</h2>
        <div class="settings-toggles">
          <div v-for="toggle in toggleSettings" :key="toggle.key" class="toggle-row">
            <div>
              <div class="toggle-label">{{ toggle.label }}</div>
              <div class="toggle-desc text-sm text-gray">{{ toggle.desc }}</div>
            </div>
            <label class="toggle">
              <input type="checkbox" v-model="settings[toggle.key as keyof typeof settings]" />
              <span class="toggle-slider"></span>
            </label>
          </div>
        </div>
      </div>
    </div>

    <div v-if="saveError" class="error-alert mt-4">{{ saveError }}</div>
    <div v-if="saveSuccess" class="success-alert mt-4">Settings saved successfully!</div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { settingsService } from '@/services/api'

const loading = ref(true)
const saving = ref(false)
const saveError = ref('')
const saveSuccess = ref(false)

const settings = ref<Record<string, any>>({
  school_name: '', school_short_name: '', school_phone: '', school_email: '',
  school_address: '', school_city: '', school_country: '', school_website: '',
  school_registration_number: '', academic_year_start_month: '1',
  attendance_required_percentage: '75', default_grade_type: 'percentage',
  max_students_per_class: '40', enable_sms_notifications: false,
  enable_email_notifications: true, enable_parent_portal: true,
  enable_student_portal: true
})

const months = [
  { value: '1', label: 'January' }, { value: '2', label: 'February' },
  { value: '3', label: 'March' }, { value: '4', label: 'April' },
  { value: '5', label: 'May' }, { value: '6', label: 'June' },
  { value: '7', label: 'July' }, { value: '8', label: 'August' },
  { value: '9', label: 'September' }, { value: '10', label: 'October' },
  { value: '11', label: 'November' }, { value: '12', label: 'December' }
]

const toggleSettings = [
  { key: 'enable_sms_notifications', label: 'SMS Notifications', desc: 'Send SMS alerts for attendance, fees, and events' },
  { key: 'enable_email_notifications', label: 'Email Notifications', desc: 'Send email alerts to parents and teachers' },
  { key: 'enable_parent_portal', label: 'Parent Portal', desc: 'Allow parents to log in and view student info' },
  { key: 'enable_student_portal', label: 'Student Portal', desc: 'Allow students to log in and view their records' },
]

async function loadSettings() {
  loading.value = true
  try {
    const res = await settingsService.getAll()
    const data: any[] = res.data.data ?? []
    data.forEach(s => { settings.value[s.key] = s.value })
  } finally {
    loading.value = false
  }
}

async function saveSettings() {
  saving.value = true
  saveError.value = ''
  saveSuccess.value = false
  try {
    await settingsService.update(settings.value)
    saveSuccess.value = true
    setTimeout(() => saveSuccess.value = false, 3000)
  } catch (e: any) {
    saveError.value = e?.response?.data?.message ?? 'Failed to save settings'
  } finally {
    saving.value = false
  }
}

onMounted(loadSettings)
</script>

<style scoped>
.settings-layout { display: flex; flex-direction: column; gap: 1.5rem; }
.loading-center { display: flex; justify-content: center; padding: 4rem; }
.section-title { font-size: 1rem; font-weight: 600; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }

.settings-toggles { display: flex; flex-direction: column; gap: 0; }
.toggle-row { display: flex; align-items: center; justify-content: space-between; padding: 1rem 0; border-bottom: 1px solid #f1f5f9; }
.toggle-row:last-child { border-bottom: none; }
.toggle-label { font-weight: 500; font-size: 0.875rem; }

.toggle { position: relative; display: inline-block; width: 44px; height: 24px; }
.toggle input { opacity: 0; width: 0; height: 0; }
.toggle-slider { position: absolute; inset: 0; background: #cbd5e1; border-radius: 12px; cursor: pointer; transition: 0.25s; }
.toggle-slider::before { content: ''; position: absolute; width: 18px; height: 18px; left: 3px; top: 3px; background: white; border-radius: 50%; transition: 0.25s; }
.toggle input:checked + .toggle-slider { background: #4f46e5; }
.toggle input:checked + .toggle-slider::before { transform: translateX(20px); }

.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; }
.success-alert { background: #dcfce7; border: 1px solid #bbf7d0; color: #15803d; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; }
</style>

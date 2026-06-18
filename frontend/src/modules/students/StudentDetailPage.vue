<template>
  <div>
    <div class="page-header flex items-center gap-4">
      <button class="btn btn-secondary btn-sm" @click="$router.back()">← Back</button>
      <h1 class="page-title">Student Detail</h1>
    </div>

    <div v-if="loading" class="loading-center">
      <div class="spinner"></div>
    </div>

    <div v-else-if="student" class="detail-layout">
      <!-- Profile Card -->
      <div class="card profile-card">
        <div class="profile-header">
          <div class="profile-avatar">{{ initials(student.user?.name) }}</div>
          <h2 class="profile-name">{{ student.user?.name }}</h2>
          <p class="profile-admission">{{ student.admission_number }}</p>
          <span class="badge" :class="statusBadge(student.status)">{{ student.status }}</span>
        </div>
        <div class="profile-details">
          <div class="detail-row" v-for="field in profileFields" :key="field.label">
            <span class="detail-label">{{ field.label }}</span>
            <span class="detail-value">{{ field.value }}</span>
          </div>
        </div>
      </div>

      <!-- Tabs -->
      <div class="detail-content">
        <div class="tabs">
          <button v-for="tab in tabs" :key="tab.id" class="tab-btn" :class="{ active: activeTab === tab.id }" @click="activeTab = tab.id">
            {{ tab.label }}
          </button>
        </div>

        <div class="tab-content card">
          <!-- Attendance Tab -->
          <div v-if="activeTab === 'attendance'">
            <p class="text-gray text-sm">Attendance records will be displayed here.</p>
          </div>
          <!-- Fees Tab -->
          <div v-if="activeTab === 'fees'">
            <p class="text-gray text-sm">Fee payment records will be displayed here.</p>
          </div>
          <!-- Results Tab -->
          <div v-if="activeTab === 'results'">
            <p class="text-gray text-sm">Exam results will be displayed here.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { studentService } from '@/services/api'

const route = useRoute()
const student = ref<any>(null)
const loading = ref(true)
const activeTab = ref('attendance')

const tabs = [
  { id: 'attendance', label: 'Attendance' },
  { id: 'fees', label: 'Fees' },
  { id: 'results', label: 'Exam Results' },
]

const profileFields = computed(() => {
  if (!student.value) return []
  return [
    { label: 'Email', value: student.value.user?.email },
    { label: 'Phone', value: student.value.user?.phone ?? '—' },
    { label: 'Class', value: `${student.value.schoolClass?.name ?? ''} ${student.value.section?.name ?? ''}` },
    { label: 'Gender', value: student.value.gender },
    { label: 'Date of Birth', value: student.value.date_of_birth },
    { label: 'Blood Group', value: student.value.blood_group ?? '—' },
    { label: 'Admission Date', value: student.value.admission_date },
  ]
})

function initials(name: string = '') {
  return name.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase()
}

function statusBadge(status: string) {
  const map: Record<string, string> = { active: 'badge-success', inactive: 'badge-gray', transferred: 'badge-warning', graduated: 'badge-info' }
  return map[status] ?? 'badge-gray'
}

onMounted(async () => {
  try {
    const res = await studentService.getById(route.params.id as string)
    student.value = res.data.data
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
.loading-center { display: flex; justify-content: center; padding: 4rem; }

.detail-layout {
  display: grid;
  grid-template-columns: 300px 1fr;
  gap: 1.5rem;
}

.profile-header {
  text-align: center;
  padding-bottom: 1.5rem;
  border-bottom: 1px solid #f1f5f9;
  margin-bottom: 1.5rem;
}

.profile-avatar {
  width: 80px;
  height: 80px;
  background: #4f46e5;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.75rem;
  font-weight: 700;
  margin: 0 auto 1rem;
}

.profile-name { font-size: 1.125rem; font-weight: 700; margin-bottom: 0.25rem; }
.profile-admission { color: #64748b; font-size: 0.875rem; margin-bottom: 0.5rem; }

.detail-row {
  display: flex;
  justify-content: space-between;
  padding: 0.5rem 0;
  border-bottom: 1px solid #f8fafc;
  font-size: 0.875rem;
}

.detail-label { color: #64748b; }
.detail-value { font-weight: 500; }

.tabs {
  display: flex;
  gap: 0.25rem;
  margin-bottom: 1rem;
  border-bottom: 2px solid #e2e8f0;
}

.tab-btn {
  padding: 0.625rem 1.25rem;
  border: none;
  background: none;
  cursor: pointer;
  font-size: 0.875rem;
  font-weight: 500;
  color: #64748b;
  border-bottom: 2px solid transparent;
  margin-bottom: -2px;
  transition: all 0.15s;
}

.tab-btn.active {
  color: #4f46e5;
  border-bottom-color: #4f46e5;
}
</style>

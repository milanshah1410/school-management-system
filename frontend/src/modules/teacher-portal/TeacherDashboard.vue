<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">Welcome, {{ data?.teacher?.name }}</h1>
      <p class="page-subtitle">{{ data?.teacher?.designation }} · {{ data?.teacher?.department }}</p>
    </div>

    <div v-if="loading" class="stats-grid" style="grid-template-columns:repeat(5,1fr);">
      <div class="stat-card" v-for="i in 5" :key="i"><div class="skeleton-block"></div></div>
    </div>

    <div v-else-if="data" class="stats-grid" style="grid-template-columns:repeat(auto-fill,minmax(180px,1fr));margin-bottom:1.5rem;">
      <div class="stat-card">
        <div class="stat-value" style="color:#2563eb;">{{ data.stats.my_classes }}</div>
        <div class="stat-label">My Classes</div>
      </div>
      <div class="stat-card">
        <div class="stat-value" style="color:#16a34a;">{{ data.stats.total_students }}</div>
        <div class="stat-label">My Students</div>
      </div>
      <div class="stat-card">
        <div class="stat-value" :style="{ color: data.stats.today_attendance_marked ? '#16a34a' : '#ef4444' }">
          {{ data.stats.today_attendance_marked ? '✓ Done' : '✗ Pending' }}
        </div>
        <div class="stat-label">Today's Attendance</div>
      </div>
      <div class="stat-card">
        <div class="stat-value" style="color:#9333ea;">{{ data.stats.homework_created }}</div>
        <div class="stat-label">Homework Created</div>
      </div>
      <div class="stat-card">
        <div class="stat-value" style="color:#d97706;">{{ data.stats.pending_leaves }}</div>
        <div class="stat-label">Pending Leaves</div>
      </div>
    </div>

    <div class="quick-links">
      <RouterLink to="/teacher-portal/attendance" class="quick-card blue">
        <span class="quick-icon">📋</span>
        <span class="quick-label">Mark Attendance</span>
      </RouterLink>
      <RouterLink to="/teacher-portal/homework" class="quick-card green">
        <span class="quick-icon">📝</span>
        <span class="quick-label">Manage Homework</span>
      </RouterLink>
      <RouterLink to="/teacher-portal/marks" class="quick-card purple">
        <span class="quick-icon">📊</span>
        <span class="quick-label">Enter Marks</span>
      </RouterLink>
      <RouterLink to="/teacher-portal/timetable" class="quick-card orange">
        <span class="quick-icon">🗓</span>
        <span class="quick-label">My Timetable</span>
      </RouterLink>
      <RouterLink to="/teacher-portal/leave" class="quick-card red">
        <span class="quick-icon">🏖</span>
        <span class="quick-label">Apply Leave</span>
      </RouterLink>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import api from '@/services/api'

const data = ref<any>(null)
const loading = ref(true)

onMounted(async () => {
  try {
    const res = await api.get('/teacher-portal/dashboard')
    data.value = res.data.data
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
.stats-grid { display: grid; gap: 1rem; margin-bottom: 1.5rem; }
.stat-card { background: white; border-radius: 12px; padding: 1.25rem; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
.stat-value { font-size: 1.75rem; font-weight: 700; }
.stat-label { color: #64748b; font-size: 0.8rem; margin-top: 0.25rem; }
.skeleton-block { height: 80px; background: linear-gradient(90deg,#f1f5f9 25%,#e2e8f0 50%,#f1f5f9 75%); background-size: 200% 100%; animation: shimmer 1.2s infinite; border-radius: 8px; }
@keyframes shimmer { 0%{background-position:200% 0} 100%{background-position:-200% 0} }

.quick-links { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 1rem; }
.quick-card { display: flex; flex-direction: column; align-items: center; gap: 0.5rem; padding: 1.5rem 1rem; border-radius: 12px; text-decoration: none; transition: transform 0.15s, box-shadow 0.15s; border: 1px solid transparent; }
.quick-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
.quick-icon { font-size: 2rem; }
.quick-label { font-weight: 600; font-size: 0.875rem; text-align: center; }
.blue { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
.green { background: #f0fdf4; color: #15803d; border-color: #bbf7d0; }
.purple { background: #faf5ff; color: #7e22ce; border-color: #e9d5ff; }
.orange { background: #fffbeb; color: #b45309; border-color: #fde68a; }
.red { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }

body.dark .stat-card { background: #1e293b; border-color: #334155; }
body.dark .stat-label { color: #94a3b8; }
</style>

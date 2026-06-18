<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">Hello, {{ data?.student?.name }}</h1>
      <p class="page-subtitle">{{ data?.student?.class }} {{ data?.student?.section }} · Roll No: {{ data?.student?.roll_number }}</p>
    </div>

    <div v-if="loading" class="stats-grid">
      <div class="stat-card" v-for="i in 4" :key="i"><div class="skeleton-block"></div></div>
    </div>

    <div v-else-if="data" class="stats-grid" style="grid-template-columns:repeat(auto-fill,minmax(180px,1fr));margin-bottom:1.5rem;">
      <div class="stat-card">
        <div class="stat-value" :style="{ color: data.stats.attendance_percentage >= 75 ? '#16a34a' : '#ef4444' }">
          {{ data.stats.attendance_percentage }}%
        </div>
        <div class="stat-label">Attendance</div>
        <div style="font-size:0.7rem;color:#94a3b8;margin-top:0.25rem;">{{ data.stats.present_days }} / {{ data.stats.total_days }} days</div>
      </div>
      <div class="stat-card">
        <div class="stat-value" style="color:#2563eb;">{{ data.stats.upcoming_exams }}</div>
        <div class="stat-label">Upcoming Exams</div>
      </div>
      <div class="stat-card">
        <div class="stat-value" style="color:#9333ea;">{{ data.stats.pending_homework }}</div>
        <div class="stat-label">Pending Homework</div>
      </div>
      <div class="stat-card">
        <div class="stat-value" :style="{ color: data.stats.outstanding_fees > 0 ? '#ef4444' : '#16a34a' }">
          ₹{{ Number(data.stats.outstanding_fees).toLocaleString('en-IN') }}
        </div>
        <div class="stat-label">Outstanding Fees</div>
      </div>
    </div>

    <div class="bottom-grid" v-if="data">
      <!-- Upcoming Exams -->
      <div class="card">
        <h3 class="section-title mb-4">Upcoming Exams</h3>
        <div v-if="!data.upcoming_exams?.length" class="empty-state">No upcoming exams</div>
        <div v-for="exam in data.upcoming_exams" :key="exam.exam_date + exam.subject" class="list-item">
          <div class="list-icon" style="background:#eff6ff;color:#2563eb;">📝</div>
          <div>
            <div style="font-weight:500;font-size:0.875rem;">{{ exam.subject }}</div>
            <div style="font-size:0.75rem;color:#94a3b8;">{{ exam.exam_name }} · {{ fmtDate(exam.exam_date) }}</div>
          </div>
        </div>
      </div>

      <!-- Recent Notices -->
      <div class="card">
        <h3 class="section-title mb-4">Recent Notices</h3>
        <div v-if="!data.recent_notices?.length" class="empty-state">No notices</div>
        <div v-for="n in data.recent_notices" :key="n.id" class="list-item">
          <span class="badge" :class="n.priority === 'urgent' ? 'badge-danger' : 'badge-info'">{{ n.priority }}</span>
          <div>
            <div style="font-weight:500;font-size:0.875rem;">{{ n.title }}</div>
            <div style="font-size:0.75rem;color:#94a3b8;">{{ fmtDate(n.published_at) }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'

const data = ref<any>(null)
const loading = ref(true)

function fmtDate(d: string) { return new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) }

onMounted(async () => {
  try { const res = await api.get('/student-portal/dashboard'); data.value = res.data.data }
  finally { loading.value = false }
})
</script>

<style scoped>
.stats-grid { display: grid; gap: 1rem; margin-bottom: 1.5rem; }
.stat-card { background: white; border-radius: 12px; padding: 1.25rem; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
.stat-value { font-size: 1.75rem; font-weight: 700; }
.stat-label { color: #64748b; font-size: 0.8rem; margin-top: 0.25rem; }
.skeleton-block { height: 80px; background: linear-gradient(90deg,#f1f5f9 25%,#e2e8f0 50%,#f1f5f9 75%); background-size: 200% 100%; animation: shimmer 1.2s infinite; border-radius: 8px; }
@keyframes shimmer { 0%{background-position:200% 0} 100%{background-position:-200% 0} }
.bottom-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
.section-title { font-size: 1rem; font-weight: 600; }
.empty-state { color: #94a3b8; font-size: 0.875rem; padding: 1rem 0; text-align: center; }
.list-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.625rem 0; border-bottom: 1px solid #f1f5f9; }
.list-item:last-child { border-bottom: none; }
.list-icon { width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; }
body.dark .stat-card { background: #1e293b; border-color: #334155; }
body.dark .stat-label { color: #94a3b8; }
body.dark .list-item { border-color: #1e293b; }
@media(max-width:768px) { .bottom-grid { grid-template-columns: 1fr; } }
</style>

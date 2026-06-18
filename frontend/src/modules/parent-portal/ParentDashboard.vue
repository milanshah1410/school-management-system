<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">Parent Dashboard</h1>
      <p class="page-subtitle">Overview of your children's progress</p>
    </div>

    <div v-if="loading" style="text-align:center;padding:3rem;">Loading…</div>

    <div v-else-if="data">
      <!-- Children cards -->
      <div class="children-grid">
        <div v-for="child in data.children" :key="child.id" class="child-card" @click="selectedChild = child.id">
          <div class="child-avatar">{{ initials(child.name) }}</div>
          <div class="child-info">
            <div class="child-name">{{ child.name }}</div>
            <div class="child-class">{{ child.class }} {{ child.section }} · {{ child.admission_number }}</div>
            <div class="child-relation badge badge-info" style="font-size:0.7rem;margin-top:0.25rem;">{{ child.relation }}</div>
          </div>
          <div class="child-stats">
            <div class="cstat">
              <span class="cstat-val" :style="{ color: child.attendance_pct >= 75 ? '#16a34a' : '#ef4444' }">{{ child.attendance_pct }}%</span>
              <span class="cstat-lbl">Attendance</span>
            </div>
            <div class="cstat">
              <span class="cstat-val" :style="{ color: child.outstanding_fees > 0 ? '#ef4444' : '#16a34a' }">₹{{ fmt(child.outstanding_fees) }}</span>
              <span class="cstat-lbl">Due</span>
            </div>
            <div class="cstat">
              <span class="cstat-val" style="color:#2563eb;">{{ child.upcoming_exams }}</span>
              <span class="cstat-lbl">Exams</span>
            </div>
          </div>
          <div class="child-actions">
            <RouterLink :to="`/parent-portal/attendance?child=${child.id}`" class="btn btn-sm btn-ghost">Attendance</RouterLink>
            <RouterLink :to="`/parent-portal/results?child=${child.id}`" class="btn btn-sm btn-ghost">Results</RouterLink>
            <RouterLink :to="`/parent-portal/fees?child=${child.id}`" class="btn btn-sm btn-ghost">Fees</RouterLink>
          </div>
        </div>
      </div>

      <!-- Notices -->
      <div class="card" style="margin-top:1.5rem;">
        <h3 style="font-weight:600;font-size:1rem;margin-bottom:1rem;">Recent School Notices</h3>
        <div v-if="!data.recent_notices?.length" style="color:#94a3b8;font-size:0.875rem;text-align:center;padding:1rem;">No recent notices</div>
        <div v-for="n in data.recent_notices" :key="n.id" class="notice-row">
          <span class="badge" :class="n.priority === 'urgent' ? 'badge-danger' : 'badge-info'" style="flex-shrink:0;">{{ n.priority }}</span>
          <div style="flex:1;">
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
import { RouterLink } from 'vue-router'
import api from '@/services/api'

const data = ref<any>(null)
const loading = ref(true)
const selectedChild = ref<number | null>(null)

function initials(name: string) { return (name ?? '').split(' ').map((n: string) => n[0]).slice(0, 2).join('').toUpperCase() }
function fmt(n: number) { return Number(n ?? 0).toLocaleString('en-IN') }
function fmtDate(d: string) { return new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) }

onMounted(async () => {
  try { const res = await api.get('/parent-portal/dashboard'); data.value = res.data.data }
  finally { loading.value = false }
})
</script>

<style scoped>
.children-grid { display: flex; flex-direction: column; gap: 1rem; }

.child-card {
  background: white; border-radius: 14px; padding: 1.25rem;
  border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);
  display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap;
  cursor: pointer; transition: box-shadow 0.15s;
}
.child-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08); }

.child-avatar {
  width: 52px; height: 52px; background: #9333ea; color: white; border-radius: 50%;
  display: flex; align-items: center; justify-content: center; font-weight: 700;
  font-size: 1.1rem; flex-shrink: 0;
}
.child-info { flex: 1; min-width: 160px; }
.child-name { font-weight: 600; font-size: 1rem; }
.child-class { font-size: 0.8rem; color: #64748b; margin-top: 2px; }
.child-stats { display: flex; gap: 1.5rem; }
.cstat { display: flex; flex-direction: column; align-items: center; }
.cstat-val { font-weight: 700; font-size: 1.1rem; }
.cstat-lbl { font-size: 0.7rem; color: #94a3b8; }
.child-actions { display: flex; gap: 0.5rem; flex-wrap: wrap; }

.notice-row { display: flex; align-items: flex-start; gap: 0.75rem; padding: 0.625rem 0; border-bottom: 1px solid #f1f5f9; }
.notice-row:last-child { border-bottom: none; }

body.dark .child-card { background: #1e293b; border-color: #334155; }
body.dark .child-name { color: #f1f5f9; }
body.dark .child-class { color: #94a3b8; }
body.dark .notice-row { border-color: #1e293b; }
</style>

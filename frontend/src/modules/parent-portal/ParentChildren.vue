<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">My Children</h1>
      <p class="page-subtitle">Registered children under your account</p>
    </div>

    <div v-if="loading" style="text-align:center;padding:3rem;">Loading…</div>
    <div v-else-if="!children.length" class="card" style="text-align:center;padding:3rem;color:#94a3b8;">No children linked to your account</div>
    <div v-else class="children-list">
      <div v-for="child in children" :key="child.id" class="child-card">
        <div class="child-avatar">{{ initials(child.name) }}</div>
        <div class="child-detail">
          <div class="child-name">{{ child.name }}</div>
          <div class="child-meta">Admission: {{ child.admission_number }} · Roll: {{ child.roll_number }}</div>
          <div class="child-meta">Class: {{ child.class }} {{ child.section }}</div>
          <div class="child-meta">{{ child.gender }} · DOB: {{ fmtDate(child.date_of_birth) }}</div>
          <div style="margin-top:0.5rem;">
            <span class="badge badge-info" style="font-size:0.7rem;">{{ child.relation || 'parent' }}</span>
          </div>
        </div>
        <div class="child-links">
          <RouterLink :to="`/parent-portal/attendance?child=${child.id}`" class="btn btn-sm btn-secondary">📋 Attendance</RouterLink>
          <RouterLink :to="`/parent-portal/results?child=${child.id}`" class="btn btn-sm btn-secondary">📊 Results</RouterLink>
          <RouterLink :to="`/parent-portal/fees?child=${child.id}`" class="btn btn-sm btn-secondary">💳 Fees</RouterLink>
          <RouterLink :to="`/parent-portal/homework?child=${child.id}`" class="btn btn-sm btn-secondary">📝 Homework</RouterLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import api from '@/services/api'

const children = ref<any[]>([])
const loading = ref(true)

function initials(name: string) { return (name ?? '').split(' ').map((n: string) => n[0]).slice(0, 2).join('').toUpperCase() }
function fmtDate(d: string) { return d ? new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '—' }

onMounted(async () => {
  try { const res = await api.get('/parent-portal/children'); children.value = res.data.data }
  finally { loading.value = false }
})
</script>

<style scoped>
.children-list { display: flex; flex-direction: column; gap: 1rem; }
.child-card { background: white; border-radius: 14px; padding: 1.5rem; border: 1px solid #e2e8f0; display: flex; gap: 1.5rem; align-items: flex-start; flex-wrap: wrap; }
.child-avatar { width: 56px; height: 56px; background: #9333ea; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.2rem; flex-shrink: 0; }
.child-detail { flex: 1; min-width: 200px; }
.child-name { font-weight: 600; font-size: 1.05rem; }
.child-meta { font-size: 0.8rem; color: #64748b; margin-top: 2px; }
.child-links { display: flex; flex-direction: column; gap: 0.5rem; }
body.dark .child-card { background: #1e293b; border-color: #334155; }
body.dark .child-name { color: #f1f5f9; }
body.dark .child-meta { color: #94a3b8; }
</style>

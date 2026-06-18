<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">My Attendance</h1>
      <p class="page-subtitle">Track your attendance records</p>
    </div>

    <!-- Summary cards -->
    <div v-if="summary" class="stats-grid" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr));margin-bottom:1rem;">
      <div class="stat-card" v-for="(val, key) in summary" :key="key">
        <div class="stat-value" :style="{ color: attColor(String(key)) }">{{ val }}</div>
        <div class="stat-label" style="text-transform:capitalize;">{{ key }}</div>
      </div>
    </div>

    <!-- Filters -->
    <div class="card" style="margin-bottom:1rem;">
      <div style="display:flex;gap:1rem;flex-wrap:wrap;padding:0.25rem 0;">
        <select v-model="filterMonth" class="form-input" style="width:140px;" @change="() => load()">
          <option value="">All Months</option>
          <option v-for="m in months" :key="m.value" :value="m.value">{{ m.label }}</option>
        </select>
        <select v-model="filterYear" class="form-input" style="width:110px;" @change="() => load()">
          <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
        </select>
      </div>
    </div>

    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Date</th><th>Day</th><th>Status</th><th>Remarks</th></tr></thead>
          <tbody>
            <tr v-if="loading"><td colspan="4" style="text-align:center;padding:2rem;">Loading…</td></tr>
            <tr v-else-if="!records.length"><td colspan="4" style="text-align:center;padding:2rem;color:#94a3b8;">No records found</td></tr>
            <tr v-for="r in records" :key="r.id">
              <td>{{ fmtDate(r.date) }}</td>
              <td style="color:#64748b;">{{ getDay(r.date) }}</td>
              <td><span class="badge" :class="badgeClass(r.status)">{{ r.status }}</span></td>
              <td style="color:#64748b;font-size:0.8rem;">{{ r.remarks || '—' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="pagination" v-if="pagination.last_page > 1" style="padding:1rem 1.5rem;">
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page===1" @click="load(pagination.current_page-1)">Prev</button>
        <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page===pagination.last_page" @click="load(pagination.current_page+1)">Next</button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import api from '@/services/api'

const records = ref<any[]>([])
const summary = ref<any>(null)
const loading = ref(false)
const filterMonth = ref('')
const filterYear = ref(String(new Date().getFullYear()))
const pagination = reactive({ current_page: 1, last_page: 1 })

const months = [
  { value: '1', label: 'January' }, { value: '2', label: 'February' }, { value: '3', label: 'March' },
  { value: '4', label: 'April' }, { value: '5', label: 'May' }, { value: '6', label: 'June' },
  { value: '7', label: 'July' }, { value: '8', label: 'August' }, { value: '9', label: 'September' },
  { value: '10', label: 'October' }, { value: '11', label: 'November' }, { value: '12', label: 'December' },
]
const years = Array.from({ length: 5 }, (_, i) => String(new Date().getFullYear() - i))

async function load(page = 1) {
  loading.value = true
  try {
    const res = await api.get('/student-portal/my-attendance', { params: { page, month: filterMonth.value, year: filterYear.value } })
    records.value = res.data.data.records?.data ?? []
    summary.value = res.data.data.summary
    Object.assign(pagination, res.data.data.records?.meta ?? { current_page: 1, last_page: 1 })
  } finally { loading.value = false }
}

function fmtDate(d: string) { return new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) }
function getDay(d: string) { return ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][new Date(d).getDay()] }
function badgeClass(s: string) { return { present: 'badge-success', absent: 'badge-danger', leave: 'badge-warning', half_day: 'badge-info' }[s] ?? 'badge-gray' }
function attColor(key: string) { return { present: '#16a34a', absent: '#ef4444', leave: '#d97706', half_day: '#2563eb' }[key] ?? '#64748b' }

onMounted(() => load())
</script>

<style scoped>
.stats-grid { display: grid; gap: 1rem; }
.stat-card { background: white; border-radius: 12px; padding: 1.25rem; border: 1px solid #e2e8f0; }
.stat-value { font-size: 1.75rem; font-weight: 700; }
.stat-label { color: #64748b; font-size: 0.8rem; margin-top: 0.25rem; }
body.dark .stat-card { background: #1e293b; border-color: #334155; }
body.dark .stat-label { color: #94a3b8; }
</style>

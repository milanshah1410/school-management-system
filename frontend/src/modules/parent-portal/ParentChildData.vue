<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">{{ pageTitle }}</h1>
        <p class="page-subtitle">{{ subtitle }}</p>
      </div>
    </div>

    <!-- Child selector -->
    <div class="card" style="margin-bottom:1rem;">
      <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center;padding:0.25rem 0;">
        <label class="form-label" style="margin:0;white-space:nowrap;">Select Child:</label>
        <select v-model="selectedChild" class="form-input" style="max-width:220px;" @change="load">
          <option value="">-- Select --</option>
          <option v-for="c in children" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
        <select v-if="props.type === 'attendance'" v-model="filterMonth" class="form-input" style="width:140px;" @change="load">
          <option value="">All Months</option>
          <option v-for="m in months" :key="m.value" :value="m.value">{{ m.label }}</option>
        </select>
      </div>
    </div>

    <div v-if="!selectedChild" class="card" style="text-align:center;padding:2rem;color:#94a3b8;">Select a child to view {{ props.type }}</div>
    <div v-else-if="loading" class="card" style="text-align:center;padding:2rem;">Loading…</div>

    <!-- Attendance view -->
    <template v-else-if="props.type === 'attendance' && attendanceData">
      <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1rem;">
        <div class="stat-card">
          <div class="stat-value" style="color:#16a34a;">{{ attendanceData.summary.present }}</div>
          <div class="stat-label">Present</div>
        </div>
        <div class="stat-card">
          <div class="stat-value" style="color:#ef4444;">{{ attendanceData.summary.absent }}</div>
          <div class="stat-label">Absent</div>
        </div>
        <div class="stat-card">
          <div class="stat-value" style="color:#d97706;">{{ attendanceData.summary.leave }}</div>
          <div class="stat-label">Leave</div>
        </div>
      </div>
      <div class="card">
        <table class="data-table">
          <thead><tr><th>Date</th><th>Day</th><th>Status</th></tr></thead>
          <tbody>
            <tr v-for="r in attendanceData.records?.data ?? []" :key="r.id">
              <td>{{ fmtDate(r.date) }}</td>
              <td style="color:#64748b;">{{ getDay(r.date) }}</td>
              <td><span class="badge" :class="badgeClass(r.status)">{{ r.status }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- Results view -->
    <template v-else-if="props.type === 'results'">
      <div class="card">
        <table class="data-table">
          <thead><tr><th>Exam</th><th>Subject</th><th>Date</th><th>Marks</th><th>%</th><th>Grade</th></tr></thead>
          <tbody>
            <tr v-if="!results.length"><td colspan="6" style="text-align:center;padding:2rem;color:#94a3b8;">No results</td></tr>
            <tr v-for="r in results" :key="r.exam_name+r.subject">
              <td>{{ r.exam_name }}</td>
              <td style="font-weight:500;">{{ r.subject }}</td>
              <td style="font-size:0.85rem;">{{ fmtDate(r.exam_date) }}</td>
              <td>{{ r.marks_obtained }} / {{ r.total_marks }}</td>
              <td :style="{ color: r.percentage >= 75 ? '#16a34a' : r.percentage >= 50 ? '#d97706' : '#ef4444' }">{{ r.percentage }}%</td>
              <td><span class="badge badge-info">{{ r.grade || '—' }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- Fees view -->
    <template v-else-if="props.type === 'fees' && feesData">
      <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1rem;">
        <div class="stat-card"><div class="stat-value">₹{{ fmt(feesData.summary.total) }}</div><div class="stat-label">Total</div></div>
        <div class="stat-card"><div class="stat-value" style="color:#16a34a;">₹{{ fmt(feesData.summary.paid) }}</div><div class="stat-label">Paid</div></div>
        <div class="stat-card"><div class="stat-value" :style="{ color: feesData.summary.outstanding > 0 ? '#ef4444' : '#16a34a' }">₹{{ fmt(feesData.summary.outstanding) }}</div><div class="stat-label">Due</div></div>
      </div>
      <div class="card">
        <table class="data-table">
          <thead><tr><th>Category</th><th>Amount</th><th>Paid</th><th>Due Date</th><th>Status</th></tr></thead>
          <tbody>
            <tr v-for="f in feesData.fees" :key="f.id">
              <td style="font-weight:500;">{{ f.category }}</td>
              <td>₹{{ fmt(f.amount) }}</td>
              <td>₹{{ fmt(f.paid_amount) }}</td>
              <td style="font-size:0.85rem;">{{ fmtDate(f.due_date) }}</td>
              <td><span class="badge" :class="f.status === 'paid' ? 'badge-success' : f.status === 'partial' ? 'badge-warning' : 'badge-danger'">{{ f.status }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <!-- Homework view -->
    <template v-else-if="props.type === 'homework'">
      <div class="card">
        <table class="data-table">
          <thead><tr><th>Title</th><th>Subject</th><th>Teacher</th><th>Due Date</th><th>Status</th></tr></thead>
          <tbody>
            <tr v-if="!homework.length"><td colspan="5" style="text-align:center;padding:2rem;color:#94a3b8;">No homework</td></tr>
            <tr v-for="h in homework" :key="h.id">
              <td style="font-weight:500;">{{ h.title }}</td>
              <td>{{ h.subject?.name }}</td>
              <td>{{ h.teacher?.user?.name }}</td>
              <td style="font-size:0.85rem;">{{ fmtDate(h.due_date) }}</td>
              <td><span class="badge" :class="new Date(h.due_date) < new Date() ? 'badge-danger' : 'badge-success'">{{ new Date(h.due_date) < new Date() ? 'Overdue' : 'Active' }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/services/api'

const props = defineProps<{ type: 'attendance' | 'results' | 'fees' | 'homework' }>()
const route = useRoute()

const children = ref<any[]>([])
const selectedChild = ref<string>(String(route.query.child ?? ''))
const loading = ref(false)
const filterMonth = ref('')
const attendanceData = ref<any>(null)
const results = ref<any[]>([])
const feesData = ref<any>(null)
const homework = ref<any[]>([])

const titleMap: Record<string, string> = { attendance: 'Child Attendance', results: "Child's Results", fees: 'Fee Status', homework: 'Homework' }
const subtitleMap: Record<string, string> = { attendance: 'Daily attendance records', results: 'Exam marks and grades', fees: 'Fee invoices and payments', homework: 'Assigned homework' }
const pageTitle = computed(() => titleMap[props.type] ?? '')
const subtitle = computed(() => subtitleMap[props.type] ?? '')

const months = [
  { value: '1', label: 'January' }, { value: '2', label: 'February' }, { value: '3', label: 'March' },
  { value: '4', label: 'April' }, { value: '5', label: 'May' }, { value: '6', label: 'June' },
  { value: '7', label: 'July' }, { value: '8', label: 'August' }, { value: '9', label: 'September' },
  { value: '10', label: 'October' }, { value: '11', label: 'November' }, { value: '12', label: 'December' },
]

async function load() {
  if (!selectedChild.value) return
  loading.value = true
  try {
    const id = selectedChild.value
    if (props.type === 'attendance') {
      const res = await api.get(`/parent-portal/children/${id}/attendance`, { params: { month: filterMonth.value } })
      attendanceData.value = res.data.data
    } else if (props.type === 'results') {
      const res = await api.get(`/parent-portal/children/${id}/results`)
      results.value = res.data.data.data ?? res.data.data
    } else if (props.type === 'fees') {
      const res = await api.get(`/parent-portal/children/${id}/fees`)
      feesData.value = res.data.data
    } else if (props.type === 'homework') {
      const res = await api.get(`/parent-portal/children/${id}/homework`)
      homework.value = res.data.data
    }
  } finally { loading.value = false }
}

function fmtDate(d: string) { return d ? new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '—' }
function getDay(d: string) { return ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][new Date(d).getDay()] }
function badgeClass(s: string) { return { present: 'badge-success', absent: 'badge-danger', leave: 'badge-warning' }[s] ?? 'badge-gray' }
function fmt(n: number) { return Number(n ?? 0).toLocaleString('en-IN') }

onMounted(async () => {
  try { const res = await api.get('/parent-portal/children'); children.value = res.data.data } catch {}
  if (selectedChild.value) load()
})
</script>

<style scoped>
.stats-grid { display: grid; gap: 1rem; }
.stat-card { background: white; border-radius: 12px; padding: 1.25rem; border: 1px solid #e2e8f0; }
.stat-value { font-size: 1.5rem; font-weight: 700; }
.stat-label { color: #64748b; font-size: 0.8rem; margin-top: 0.25rem; }
body.dark .stat-card { background: #1e293b; border-color: #334155; }
body.dark .stat-label { color: #94a3b8; }
</style>

<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">My Results</h1>
      <p class="page-subtitle">Exam marks and grades</p>
    </div>

    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Exam</th><th>Subject</th><th>Date</th><th>Marks</th><th>%</th><th>Grade</th></tr></thead>
          <tbody>
            <tr v-if="loading"><td colspan="6" style="text-align:center;padding:2rem;">Loading…</td></tr>
            <tr v-else-if="!results.length"><td colspan="6" style="text-align:center;padding:2rem;color:#94a3b8;">No results yet</td></tr>
            <tr v-for="r in results" :key="r.exam_name + r.subject + r.exam_date">
              <td>{{ r.exam_name }}</td>
              <td style="font-weight:500;">{{ r.subject }}</td>
              <td style="font-size:0.85rem;">{{ fmtDate(r.exam_date) }}</td>
              <td>{{ r.marks_obtained }} / {{ r.total_marks }}</td>
              <td>
                <span :style="{ color: pctColor(r.percentage) }">{{ r.percentage }}%</span>
              </td>
              <td>
                <span class="badge" :class="gradeClass(r.grade)">{{ r.grade || '—' }}</span>
              </td>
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

const results = ref<any[]>([])
const loading = ref(false)
const pagination = reactive({ current_page: 1, last_page: 1 })

async function load(page = 1) {
  loading.value = true
  try {
    const res = await api.get('/student-portal/my-results', { params: { page } })
    results.value = res.data.data.data ?? res.data.data
    Object.assign(pagination, res.data.data.meta ?? res.data.pagination ?? {})
  } finally { loading.value = false }
}

function fmtDate(d: string) { return new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) }
function pctColor(p: number) { return p >= 75 ? '#16a34a' : p >= 50 ? '#d97706' : '#ef4444' }
function gradeClass(g: string) { return { 'A+': 'badge-success', A: 'badge-success', B: 'badge-info', C: 'badge-warning', D: 'badge-danger', F: 'badge-danger' }[g] ?? 'badge-gray' }

onMounted(() => load())
</script>

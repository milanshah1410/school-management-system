<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">Homework</h1>
      <p class="page-subtitle">Assignments for your class</p>
    </div>

    <div class="card" style="margin-bottom:1rem;">
      <div style="display:flex;gap:0.5rem;flex-wrap:wrap;padding:0.25rem 0;">
        <button v-for="f in filters" :key="f.value" class="btn btn-sm" :class="filter === f.value ? 'btn-primary' : 'btn-ghost'" @click="filter=f.value;load()">{{ f.label }}</button>
      </div>
    </div>

    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead><tr><th>Title</th><th>Subject</th><th>Teacher</th><th>Due Date</th><th>Status</th></tr></thead>
          <tbody>
            <tr v-if="loading"><td colspan="5" style="text-align:center;padding:2rem;">Loading…</td></tr>
            <tr v-else-if="!homework.length"><td colspan="5" style="text-align:center;padding:2rem;color:#94a3b8;">No homework</td></tr>
            <tr v-for="h in homework" :key="h.id">
              <td>
                <div style="font-weight:500;">{{ h.title }}</div>
                <div style="font-size:0.75rem;color:#94a3b8;margin-top:2px;">{{ h.description }}</div>
              </td>
              <td>{{ h.subject?.name }}</td>
              <td>{{ h.teacher?.user?.name }}</td>
              <td style="font-size:0.85rem;">{{ fmtDate(h.due_date) }}</td>
              <td><span class="badge" :class="isOverdue(h.due_date) ? 'badge-danger' : 'badge-success'">{{ isOverdue(h.due_date) ? 'Overdue' : 'Pending' }}</span></td>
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

const homework = ref<any[]>([])
const loading = ref(false)
const filter = ref('')
const pagination = reactive({ current_page: 1, last_page: 1 })
const filters = [{ value: '', label: 'All' }, { value: 'pending', label: 'Pending' }, { value: 'overdue', label: 'Overdue' }]

async function load(page = 1) {
  loading.value = true
  try {
    const res = await api.get('/student-portal/my-homework', { params: { page, status: filter.value } })
    homework.value = res.data.data
    Object.assign(pagination, res.data.pagination)
  } finally { loading.value = false }
}

function fmtDate(d: string) { return new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) }
function isOverdue(d: string) { return new Date(d) < new Date() }

onMounted(() => load())
</script>

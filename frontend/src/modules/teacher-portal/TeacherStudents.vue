<template>
  <div>
    <div class="page-header">
      <h1 class="page-title">My Students</h1>
      <p class="page-subtitle">Students in your classes</p>
    </div>

    <div class="card" style="margin-bottom:1rem;">
      <div style="display:flex;gap:1rem;flex-wrap:wrap;padding:0.25rem 0;">
        <input v-model="search" class="form-input" placeholder="Search name or admission no..." style="max-width:260px;" @input="() => load()" />
        <select v-model="classFilter" class="form-input" style="width:160px;" @change="() => load()">
          <option value="">All Classes</option>
          <option v-for="c in classes" :key="c.class_id" :value="c.class_id">{{ c.label }}</option>
        </select>
      </div>
    </div>

    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Name</th>
              <th>Admission No</th>
              <th>Roll No</th>
              <th>Class</th>
              <th>Section</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="7" style="text-align:center;padding:2rem;">Loading…</td></tr>
            <tr v-else-if="!students.length"><td colspan="7" style="text-align:center;padding:2rem;color:#94a3b8;">No students found</td></tr>
            <tr v-for="(s, i) in students" :key="s.id">
              <td>{{ (pagination.current_page - 1) * 20 + i + 1 }}</td>
              <td style="font-weight:500;">{{ s.user?.name }}</td>
              <td style="font-family:monospace;font-size:0.85rem;">{{ s.admission_number }}</td>
              <td>{{ s.roll_number }}</td>
              <td>{{ s.class?.name }}</td>
              <td>{{ s.section?.name }}</td>
              <td><span class="badge badge-success">{{ s.status }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="pagination" v-if="pagination.last_page > 1" style="padding:1rem 1.5rem;">
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === 1" @click="load(pagination.current_page - 1)">Prev</button>
        <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === pagination.last_page" @click="load(pagination.current_page + 1)">Next</button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import api from '@/services/api'

const students = ref<any[]>([])
const classes = ref<any[]>([])
const loading = ref(false)
const search = ref('')
const classFilter = ref('')
const pagination = reactive({ current_page: 1, last_page: 1 })

async function load(page = 1) {
  loading.value = true
  try {
    const res = await api.get('/teacher-portal/my-students', { params: { page, search: search.value, class_id: classFilter.value } })
    students.value = res.data.data
    Object.assign(pagination, res.data.pagination)
  } finally { loading.value = false }
}

async function loadClasses() {
  try {
    const res = await api.get('/teacher-portal/my-classes')
    classes.value = res.data.data
  } catch {}
}

onMounted(() => Promise.all([load(), loadClasses()]))
</script>

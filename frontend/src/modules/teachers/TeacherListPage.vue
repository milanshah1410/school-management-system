<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Teachers</h1>
        <p class="page-subtitle">Manage teaching staff</p>
      </div>
      <button class="btn btn-primary" @click="openAdd">
        <PlusIcon width="18" height="18" /> Add Teacher
      </button>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
      <div class="filters-row">
        <input v-model="filters.search" class="form-input" placeholder="Search name, employee code, email..." @input="debouncedSearch" />
        <select v-model="filters.status" class="form-select" @change="loadTeachers">
          <option value="">All Status</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
          <option value="on_leave">On Leave</option>
        </select>
      </div>
    </div>

    <div class="card">
      <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
      <div v-else-if="teachers.length === 0" class="empty-state">No teachers found</div>
      <table v-else class="data-table">
        <thead>
          <tr>
            <th>Teacher</th>
            <th>Employee Code</th>
            <th>Designation</th>
            <th>Department</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="teacher in teachers" :key="teacher.id">
            <td>
              <div class="teacher-cell">
                <div class="teacher-avatar">{{ initials(teacher.user?.name) }}</div>
                <div>
                  <div class="font-semibold">{{ teacher.user?.name }}</div>
                  <div class="text-sm text-gray">{{ teacher.user?.email }}</div>
                </div>
              </div>
            </td>
            <td>{{ teacher.employee_code }}</td>
            <td>{{ teacher.designation ?? '—' }}</td>
            <td>{{ teacher.department ?? '—' }}</td>
            <td><span class="badge" :class="statusBadge(teacher.status)">{{ teacher.status }}</span></td>
            <td>
              <div class="flex gap-2">
                <button class="btn btn-secondary btn-sm" @click="openEdit(teacher)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="confirmDelete(teacher)">Delete</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <div v-if="pagination" class="pagination-row">
        <span class="text-sm text-gray">{{ pagination.total }} teachers</span>
        <div class="pagination">
          <button class="page-btn" :disabled="pagination.current_page <= 1" @click="changePage(pagination.current_page - 1)">‹</button>
          <button v-for="p in pages" :key="p" class="page-btn" :class="{ active: p === pagination.current_page }" @click="changePage(p)">{{ p }}</button>
          <button class="page-btn" :disabled="pagination.current_page >= pagination.last_page" @click="changePage(pagination.current_page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <Teleport to="body">
      <div class="modal-overlay" v-if="showModal" @click.self="showModal = false">
        <div class="modal">
          <div class="modal-header">
            <h3 class="modal-title">{{ editing ? 'Edit Teacher' : 'Add Teacher' }}</h3>
            <button class="close-btn" @click="showModal = false">×</button>
          </div>
          <form @submit.prevent="saveTeacher">
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">Full Name *</label>
                <input v-model="form.name" class="form-input" required />
              </div>
              <div class="form-group">
                <label class="form-label">Email *</label>
                <input v-model="form.email" type="email" class="form-input" required />
              </div>
              <div class="form-group" v-if="!editing">
                <label class="form-label">Password *</label>
                <input v-model="form.password" type="password" class="form-input" required />
              </div>
              <div class="form-group">
                <label class="form-label">Phone</label>
                <input v-model="form.phone" class="form-input" />
              </div>
              <div class="form-group">
                <label class="form-label">Designation</label>
                <input v-model="form.designation" class="form-input" />
              </div>
              <div class="form-group">
                <label class="form-label">Department</label>
                <input v-model="form.department" class="form-input" />
              </div>
              <div class="form-group">
                <label class="form-label">Joining Date</label>
                <input v-model="form.joining_date" type="date" class="form-input" />
              </div>
              <div class="form-group">
                <label class="form-label">Qualification</label>
                <input v-model="form.qualification" class="form-input" />
              </div>
            </div>
            <div v-if="formError" class="error-alert mt-4">{{ formError }}</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">
                {{ saving ? 'Saving...' : (editing ? 'Update' : 'Create') }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { PlusIcon } from '@heroicons/vue/24/outline'
import { teacherService } from '@/services/api'

const teachers = ref<any[]>([])
const pagination = ref<any>(null)
const loading = ref(false)
const showModal = ref(false)
const editing = ref<any>(null)
const saving = ref(false)
const formError = ref('')

const filters = ref({ search: '', status: '', page: 1 })

const form = ref({
  name: '', email: '', password: '', phone: '',
  designation: '', department: '', joining_date: '', qualification: ''
})

const pages = computed(() => {
  if (!pagination.value) return []
  const { current_page, last_page } = pagination.value
  const range = []
  for (let p = Math.max(1, current_page - 2); p <= Math.min(last_page, current_page + 2); p++) range.push(p)
  return range
})

function initials(name: string = '') {
  return name.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase()
}

function statusBadge(status: string) {
  const map: Record<string, string> = { active: 'badge-success', inactive: 'badge-gray', on_leave: 'badge-warning' }
  return map[status] ?? 'badge-gray'
}

let searchTimeout: ReturnType<typeof setTimeout>
function debouncedSearch() {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => loadTeachers(), 400)
}

async function loadTeachers() {
  loading.value = true
  try {
    const res = await teacherService.getAll({ ...filters.value })
    teachers.value = res.data.data
    pagination.value = res.data.pagination ?? null
  } finally {
    loading.value = false
  }
}

function changePage(p: number) {
  filters.value.page = p
  loadTeachers()
}

function openAdd() {
  editing.value = null
  form.value = { name: '', email: '', password: '', phone: '', designation: '', department: '', joining_date: '', qualification: '' }
  formError.value = ''
  showModal.value = true
}

function openEdit(teacher: any) {
  editing.value = teacher
  form.value = {
    name: teacher.user?.name ?? '',
    email: teacher.user?.email ?? '',
    password: '',
    phone: teacher.user?.phone ?? '',
    designation: teacher.designation ?? '',
    department: teacher.department ?? '',
    joining_date: teacher.joining_date ?? '',
    qualification: teacher.qualification ?? ''
  }
  formError.value = ''
  showModal.value = true
}

async function saveTeacher() {
  saving.value = true
  formError.value = ''
  try {
    if (editing.value) {
      await teacherService.update(editing.value.id, form.value)
    } else {
      await teacherService.create(form.value)
    }
    showModal.value = false
    loadTeachers()
  } catch (e: any) {
    formError.value = e?.response?.data?.message ?? 'Failed to save teacher'
  } finally {
    saving.value = false
  }
}

async function confirmDelete(teacher: any) {
  if (!confirm(`Delete teacher ${teacher.user?.name}? This cannot be undone.`)) return
  await teacherService.delete(teacher.id)
  loadTeachers()
}

onMounted(loadTeachers)
</script>

<style scoped>
.filters-row { display: grid; grid-template-columns: 2fr 1fr; gap: 0.75rem; }
.teacher-cell { display: flex; align-items: center; gap: 0.75rem; }
.teacher-avatar { width: 36px; height: 36px; background: #0ea5e9; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.8125rem; flex-shrink: 0; }
.loading-center { display: flex; justify-content: center; padding: 3rem; }
.empty-state { text-align: center; padding: 3rem; color: #94a3b8; }
.pagination-row { display: flex; align-items: center; justify-content: space-between; padding-top: 1rem; margin-top: 1rem; border-top: 1px solid #f1f5f9; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f1f5f9; }
.close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #94a3b8; line-height: 1; }
.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; }
</style>

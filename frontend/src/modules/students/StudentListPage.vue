<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Students</h1>
        <p class="page-subtitle">Manage enrolled students</p>
      </div>
      <div style="display:flex;gap:0.5rem;">
        <button class="btn btn-ghost" @click="exportStudents" title="Export CSV">Export CSV</button>
        <button class="btn btn-secondary" @click="openPromoteModal" :disabled="!selectedIds.length">Promote ({{ selectedIds.length }})</button>
        <button class="btn btn-primary" @click="openAdd">
          <PlusIcon width="18" height="18" /> Add Student
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
      <div class="filters-row">
        <input v-model="filters.search" class="form-input" placeholder="Search name, admission no, email..." @input="debouncedSearch" />
        <select v-model="filters.class_id" class="form-select" @change="loadStudents">
          <option value="">All Classes</option>
          <option v-for="cls in classes" :key="cls.id" :value="cls.id">{{ cls.name }}</option>
        </select>
        <select v-model="filters.status" class="form-select" @change="loadStudents">
          <option value="">All Status</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
          <option value="transferred">Transferred</option>
          <option value="graduated">Graduated</option>
        </select>
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div v-if="loading" class="loading-center">
        <div class="spinner"></div>
      </div>
      <div v-else-if="students.length === 0" class="empty-state">No students found</div>
      <table v-else class="data-table">
        <thead>
          <tr>
            <th>Student</th>
            <th>Admission No</th>
            <th>Class</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="student in students" :key="student.id">
            <td>
              <div class="student-cell">
                <input type="checkbox" :value="student.id" v-model="selectedIds" style="margin-right:0.5rem;" />
                <div class="student-avatar">{{ initials(student.user?.name) }}</div>
                <div>
                  <div class="font-semibold">{{ student.user?.name }}</div>
                  <div class="text-sm text-gray">{{ student.user?.email }}</div>
                </div>
              </div>
            </td>
            <td>{{ student.admission_number }}</td>
            <td>{{ student.schoolClass?.name }} {{ student.section?.name }}</td>
            <td><span class="badge" :class="statusBadge(student.status)">{{ student.status }}</span></td>
            <td>
              <div class="flex gap-2">
                <RouterLink :to="`/students/${student.id}`" class="btn btn-secondary btn-sm">View</RouterLink>
                <button class="btn btn-secondary btn-sm" @click="openEdit(student)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="confirmDelete(student)">Delete</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div v-if="pagination" class="pagination-row">
        <span class="text-sm text-gray">{{ pagination.total }} students</span>
        <div class="pagination">
          <button class="page-btn" :disabled="pagination.current_page <= 1" @click="changePage(pagination.current_page - 1)">‹</button>
          <button
            v-for="p in pages"
            :key="p"
            class="page-btn"
            :class="{ active: p === pagination.current_page }"
            @click="changePage(p)"
          >{{ p }}</button>
          <button class="page-btn" :disabled="pagination.current_page >= pagination.last_page" @click="changePage(pagination.current_page + 1)">›</button>
        </div>
      </div>
    </div>

    <!-- Promote Modal -->
    <Teleport to="body">
      <div class="modal-overlay" v-if="showPromoteModal" @click.self="showPromoteModal = false">
        <div class="modal" style="max-width:420px;">
          <div class="modal-header">
            <h3 class="modal-title">Promote {{ selectedIds.length }} Student(s)</h3>
            <button class="close-btn" @click="showPromoteModal = false">×</button>
          </div>
          <div class="form-grid" style="padding:1rem 1.5rem;">
            <div class="form-group">
              <label class="form-label">New Class *</label>
              <select v-model="promoteForm.new_class_id" class="form-input" required>
                <option value="">Select Class</option>
                <option v-for="cls in classes" :key="cls.id" :value="cls.id">{{ cls.name }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Academic Year ID *</label>
              <input v-model="promoteForm.new_academic_year_id" class="form-input" type="number" placeholder="Academic Year ID" />
            </div>
          </div>
          <div class="modal-footer" style="padding:0 1.5rem 1.5rem;">
            <button class="btn btn-secondary" @click="showPromoteModal = false">Cancel</button>
            <button class="btn btn-primary" :disabled="promoting" @click="promoteStudents">{{ promoting ? 'Promoting…' : 'Promote' }}</button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Add/Edit Modal -->
    <Teleport to="body">
      <div class="modal-overlay" v-if="showModal" @click.self="showModal = false">
        <div class="modal">
          <div class="modal-header">
            <h3 class="modal-title">{{ editing ? 'Edit Student' : 'Add Student' }}</h3>
            <button class="close-btn" @click="showModal = false">×</button>
          </div>
          <form @submit.prevent="saveStudent">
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
                <label class="form-label">Date of Birth *</label>
                <input v-model="form.date_of_birth" type="date" class="form-input" required />
              </div>
              <div class="form-group">
                <label class="form-label">Gender *</label>
                <select v-model="form.gender" class="form-select" required>
                  <option value="">Select</option>
                  <option value="male">Male</option>
                  <option value="female">Female</option>
                  <option value="other">Other</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Class *</label>
                <select v-model="form.class_id" class="form-select" required @change="loadSections">
                  <option value="">Select Class</option>
                  <option v-for="cls in classes" :key="cls.id" :value="cls.id">{{ cls.name }}</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Section</label>
                <select v-model="form.section_id" class="form-select">
                  <option value="">Select Section</option>
                  <option v-for="sec in sections" :key="sec.id" :value="sec.id">{{ sec.name }}</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Blood Group</label>
                <select v-model="form.blood_group" class="form-select">
                  <option value="">Select</option>
                  <option v-for="bg in bloodGroups" :key="bg" :value="bg">{{ bg }}</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Admission Date</label>
                <input v-model="form.admission_date" type="date" class="form-input" />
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
import { RouterLink } from 'vue-router'
import { PlusIcon } from '@heroicons/vue/24/outline'
import { studentService, classService } from '@/services/api'

const students = ref<any[]>([])
const classes = ref<any[]>([])
const sections = ref<any[]>([])
const pagination = ref<any>(null)
const loading = ref(false)
const showModal = ref(false)
const editing = ref<any>(null)
const saving = ref(false)
const formError = ref('')
const bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']

const selectedIds = ref<number[]>([])
const showPromoteModal = ref(false)
const promoting = ref(false)
const promoteForm = ref({ new_class_id: '', new_academic_year_id: '' })

const filters = ref({ search: '', class_id: '', status: '', page: 1 })

const form = ref({
  name: '', email: '', password: '', phone: '', date_of_birth: '',
  gender: '', class_id: '', section_id: '', blood_group: '', admission_date: ''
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
  const map: Record<string, string> = { active: 'badge-success', inactive: 'badge-gray', transferred: 'badge-warning', graduated: 'badge-info' }
  return map[status] ?? 'badge-gray'
}

let searchTimeout: ReturnType<typeof setTimeout>
function debouncedSearch() {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => loadStudents(), 400)
}

async function loadStudents() {
  loading.value = true
  try {
    const res = await studentService.getAll({ ...filters.value })
    students.value = res.data.data
    pagination.value = res.data.pagination ?? null
  } finally {
    loading.value = false
  }
}

async function loadClasses() {
  const res = await classService.getAll()
  classes.value = res.data.data ?? []
}

async function loadSections() {
  if (!form.value.class_id) { sections.value = []; return }
  const res = await classService.getSections(form.value.class_id)
  sections.value = res.data.data ?? []
}

function changePage(p: number) {
  filters.value.page = p
  loadStudents()
}

function openAdd() {
  editing.value = null
  form.value = { name: '', email: '', password: '', phone: '', date_of_birth: '', gender: '', class_id: '', section_id: '', blood_group: '', admission_date: '' }
  formError.value = ''
  showModal.value = true
}

function openEdit(student: any) {
  editing.value = student
  form.value = {
    name: student.user?.name ?? '',
    email: student.user?.email ?? '',
    password: '',
    phone: student.user?.phone ?? '',
    date_of_birth: student.date_of_birth ?? '',
    gender: student.gender ?? '',
    class_id: student.class_id ?? '',
    section_id: student.section_id ?? '',
    blood_group: student.blood_group ?? '',
    admission_date: student.admission_date ?? ''
  }
  formError.value = ''
  showModal.value = true
}

async function saveStudent() {
  saving.value = true
  formError.value = ''
  try {
    if (editing.value) {
      await studentService.update(editing.value.id, form.value)
    } else {
      await studentService.create(form.value)
    }
    showModal.value = false
    loadStudents()
  } catch (e: any) {
    formError.value = e?.response?.data?.message ?? 'Failed to save student'
  } finally {
    saving.value = false
  }
}

async function confirmDelete(student: any) {
  if (!confirm(`Delete student ${student.user?.name}? This cannot be undone.`)) return
  await studentService.delete(student.id)
  loadStudents()
}

function openPromoteModal() {
  promoteForm.value = { new_class_id: '', new_academic_year_id: '' }
  showPromoteModal.value = true
}

async function promoteStudents() {
  if (!promoteForm.value.new_class_id || !promoteForm.value.new_academic_year_id) {
    alert('Please select a class and academic year')
    return
  }
  promoting.value = true
  try {
    await studentService.promote({
      student_ids: selectedIds.value,
      new_class_id: promoteForm.value.new_class_id,
      new_academic_year_id: promoteForm.value.new_academic_year_id,
    })
    showPromoteModal.value = false
    selectedIds.value = []
    await loadStudents()
    alert('Students promoted successfully.')
  } catch (e: any) {
    alert(e?.response?.data?.message ?? 'Failed to promote students')
  } finally {
    promoting.value = false
  }
}

async function exportStudents() {
  try {
    const res = await studentService.export({ ...filters.value })
    const url = URL.createObjectURL(new Blob([res.data as BlobPart], { type: 'text/csv' }))
    const a = document.createElement('a')
    a.href = url
    a.download = 'students.csv'
    a.click()
    URL.revokeObjectURL(url)
  } catch {
    alert('Export failed')
  }
}

onMounted(() => {
  loadStudents()
  loadClasses()
})
</script>

<style scoped>
.filters-row {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr;
  gap: 0.75rem;
}

.student-cell {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.student-avatar {
  width: 36px;
  height: 36px;
  background: #4f46e5;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 600;
  font-size: 0.8125rem;
  flex-shrink: 0;
}

.loading-center {
  display: flex;
  justify-content: center;
  padding: 3rem;
}

.empty-state {
  text-align: center;
  padding: 3rem;
  color: #94a3b8;
}

.pagination-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-top: 1rem;
  margin-top: 1rem;
  border-top: 1px solid #f1f5f9;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.75rem;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  margin-top: 1.5rem;
  padding-top: 1.5rem;
  border-top: 1px solid #f1f5f9;
}

.close-btn {
  background: none;
  border: none;
  font-size: 1.5rem;
  cursor: pointer;
  color: #94a3b8;
  line-height: 1;
}

.error-alert {
  background: #fee2e2;
  border: 1px solid #fecaca;
  color: #dc2626;
  border-radius: 8px;
  padding: 0.75rem 1rem;
  font-size: 0.875rem;
}
</style>

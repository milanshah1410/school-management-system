<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Staff Management</h1>
        <p class="page-subtitle">Non-teaching staff members</p>
      </div>
      <button class="btn btn-primary" @click="openAdd">+ Add Staff</button>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 1.5rem;" v-if="stats">
      <div class="stat-card">
        <div class="stat-value">{{ stats.total }}</div>
        <div class="stat-label">Total Staff</div>
      </div>
      <div class="stat-card">
        <div class="stat-value">{{ stats.active }}</div>
        <div class="stat-label">Active</div>
      </div>
      <div class="stat-card">
        <div class="stat-value">{{ Object.keys(stats.by_department || {}).length }}</div>
        <div class="stat-label">Departments</div>
      </div>
    </div>

    <!-- Filters -->
    <div class="card" style="margin-bottom:1rem;">
      <div class="card-body" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;padding:0.75rem 1rem;">
        <input v-model="search" class="form-input" placeholder="Search name, code..." style="max-width:280px;" @input="() => loadStaff()" />
        <select v-model="deptFilter" class="form-input" style="width:160px;" @change="() => loadStaff()">
          <option value="">All Departments</option>
          <option v-for="(count, dept) in (stats?.by_department || {})" :key="dept" :value="dept">{{ dept }} ({{ count }})</option>
        </select>
        <select v-model="statusFilter" class="form-input" style="width:130px;" @change="() => loadStaff()">
          <option value="">All Status</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Employee Code</th>
              <th>Designation</th>
              <th>Department</th>
              <th>Joining Date</th>
              <th>Salary</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="8" class="text-center" style="padding:2rem;">Loading...</td></tr>
            <tr v-else-if="!staff.length"><td colspan="8" class="text-center" style="padding:2rem;color:var(--text-muted);">No staff found</td></tr>
            <tr v-for="s in staff" :key="s.id">
              <td>
                <div style="font-weight:500;">{{ s.user?.name }}</div>
                <div style="font-size:0.75rem;color:var(--text-muted);">{{ s.user?.email }}</div>
              </td>
              <td style="font-family:monospace;font-size:0.85rem;">{{ s.employee_code }}</td>
              <td>{{ s.designation }}</td>
              <td>{{ s.department || '—' }}</td>
              <td style="font-size:0.85rem;">{{ formatDate(s.joining_date) }}</td>
              <td>{{ s.basic_salary ? '₹' + Number(s.basic_salary).toLocaleString('en-IN') : '—' }}</td>
              <td>
                <span class="badge" :class="s.status === 'active' ? 'badge-success' : 'badge-gray'">{{ s.status }}</span>
              </td>
              <td>
                <div style="display:flex;gap:0.5rem;">
                  <button class="btn btn-sm btn-ghost" @click="openEdit(s)">Edit</button>
                  <button class="btn btn-sm btn-danger" @click="deleteStaff(s.id)">Delete</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="pagination" v-if="pagination.last_page > 1" style="padding:1rem 1.5rem;">
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === 1" @click="loadStaff(pagination.current_page - 1)">Prev</button>
        <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === pagination.last_page" @click="loadStaff(pagination.current_page + 1)">Next</button>
      </div>
    </div>

    <!-- Add/Edit Modal -->
    <div class="modal-overlay" v-if="showModal" @click.self="showModal = false">
      <div class="modal" style="max-width:560px;">
        <div class="modal-header">
          <h3>{{ editId ? 'Edit Staff' : 'Add Staff' }}</h3>
          <button class="modal-close" @click="showModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-grid-2">
            <div class="form-group" v-if="!editId">
              <label class="form-label">Full Name *</label>
              <input v-model="form.name" class="form-input" placeholder="Full name" />
            </div>
            <div class="form-group" v-if="!editId">
              <label class="form-label">Email *</label>
              <input v-model="form.email" type="email" class="form-input" placeholder="Email" />
            </div>
            <div class="form-group" v-if="!editId">
              <label class="form-label">Phone</label>
              <input v-model="form.phone" class="form-input" placeholder="Phone" />
            </div>
            <div class="form-group">
              <label class="form-label">Designation *</label>
              <input v-model="form.designation" class="form-input" placeholder="e.g. Accountant" />
            </div>
            <div class="form-group">
              <label class="form-label">Department</label>
              <input v-model="form.department" class="form-input" placeholder="e.g. Finance" />
            </div>
            <div class="form-group">
              <label class="form-label">Joining Date *</label>
              <input v-model="form.joining_date" type="date" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Date of Birth</label>
              <input v-model="form.date_of_birth" type="date" class="form-input" />
            </div>
            <div class="form-group">
              <label class="form-label">Gender</label>
              <select v-model="form.gender" class="form-input">
                <option value="">Select</option>
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Blood Group</label>
              <select v-model="form.blood_group" class="form-input">
                <option value="">Select</option>
                <option v-for="bg in ['A+','A-','B+','B-','AB+','AB-','O+','O-']" :key="bg">{{ bg }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Basic Salary</label>
              <input v-model="form.basic_salary" type="number" class="form-input" placeholder="Monthly salary" />
            </div>
            <div class="form-group" v-if="editId">
              <label class="form-label">Status</label>
              <select v-model="form.status" class="form-input">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
            <div class="form-group" style="grid-column:1/-1">
              <label class="form-label">Address</label>
              <input v-model="form.address" class="form-input" placeholder="Address" />
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showModal = false">Cancel</button>
          <button class="btn btn-primary" :disabled="saving" @click="saveStaff">{{ saving ? 'Saving…' : (editId ? 'Update' : 'Create') }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { staffService } from '@/services/api'

const staff = ref<any[]>([])
const stats = ref<any>(null)
const loading = ref(false)
const saving = ref(false)
const showModal = ref(false)
const editId = ref<number | null>(null)
const search = ref('')
const deptFilter = ref('')
const statusFilter = ref('')
const pagination = reactive({ current_page: 1, last_page: 1 })

const form = reactive({
  name: '', email: '', phone: '',
  designation: '', department: '',
  joining_date: '', date_of_birth: '',
  gender: '', blood_group: '',
  basic_salary: '', address: '',
  status: 'active',
})

async function loadStaff(page = 1) {
  loading.value = true
  try {
    const res = await staffService.getAll({ search: search.value, department: deptFilter.value, status: statusFilter.value, page })
    staff.value = res.data.data
    Object.assign(pagination, res.data.pagination)
  } finally {
    loading.value = false
  }
}

async function loadStats() {
  try {
    const res = await staffService.getStats()
    stats.value = res.data.data
  } catch {}
}

function openAdd() {
  editId.value = null
  Object.assign(form, { name: '', email: '', phone: '', designation: '', department: '', joining_date: '', date_of_birth: '', gender: '', blood_group: '', basic_salary: '', address: '', status: 'active' })
  showModal.value = true
}

function openEdit(s: any) {
  editId.value = s.id
  Object.assign(form, {
    name: s.user?.name, email: s.user?.email, phone: s.user?.phone,
    designation: s.designation, department: s.department || '',
    joining_date: s.joining_date, date_of_birth: s.date_of_birth || '',
    gender: s.gender || '', blood_group: s.blood_group || '',
    basic_salary: s.basic_salary || '', address: s.address || '',
    status: s.status,
  })
  showModal.value = true
}

async function saveStaff() {
  saving.value = true
  try {
    if (editId.value) {
      await staffService.update(editId.value, form)
    } else {
      await staffService.create(form)
    }
    showModal.value = false
    await loadStaff()
    await loadStats()
  } catch (e: any) {
    alert(e.response?.data?.message || 'Error saving staff')
  } finally {
    saving.value = false
  }
}

async function deleteStaff(id: number) {
  if (!confirm('Remove this staff member?')) return
  await staffService.delete(id)
  await loadStaff()
  await loadStats()
}

function formatDate(d: string) {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })
}

onMounted(() => Promise.all([loadStaff(), loadStats()]))
</script>

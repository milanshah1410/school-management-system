<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Parents</h1>
        <p class="page-subtitle">Manage parent accounts and student links</p>
      </div>
      <button class="btn btn-primary" @click="openAddModal">+ Add Parent</button>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 1.5rem;" v-if="stats">
      <div class="stat-card">
        <div class="stat-value">{{ stats.total_parents }}</div>
        <div class="stat-label">Total Parents</div>
      </div>
      <div class="stat-card">
        <div class="stat-value">{{ stats.with_children }}</div>
        <div class="stat-label">With Children</div>
      </div>
      <div class="stat-card">
        <div class="stat-value">{{ stats.without_children }}</div>
        <div class="stat-label">Without Children</div>
      </div>
    </div>

    <!-- Search -->
    <div class="card" style="margin-bottom: 1rem;">
      <div class="card-body" style="padding: 0.75rem 1rem;">
        <input v-model="search" class="form-input" placeholder="Search by name, email..." style="max-width: 360px;" @input="() => loadParents()" />
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Name / Email</th>
              <th>Father</th>
              <th>Mother</th>
              <th>Phone</th>
              <th>Children</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="6" class="text-center" style="padding:2rem;">Loading...</td></tr>
            <tr v-else-if="!parents.length"><td colspan="6" class="text-center" style="padding:2rem; color:var(--text-muted);">No parents found</td></tr>
            <tr v-for="p in parents" :key="p.id">
              <td>
                <div style="font-weight:500;">{{ p.user?.name }}</div>
                <div style="font-size:0.75rem;color:var(--text-muted);">{{ p.user?.email }}</div>
              </td>
              <td>
                <div>{{ p.father_name || '—' }}</div>
                <div style="font-size:0.75rem;color:var(--text-muted);">{{ p.father_phone }}</div>
              </td>
              <td>
                <div>{{ p.mother_name || '—' }}</div>
                <div style="font-size:0.75rem;color:var(--text-muted);">{{ p.mother_phone }}</div>
              </td>
              <td>{{ p.user?.phone || '—' }}</td>
              <td>
                <div v-if="p.students?.length" style="display:flex;gap:4px;flex-wrap:wrap;">
                  <span v-for="s in p.students" :key="s.id" class="badge badge-secondary" style="font-size:0.7rem;">{{ s.user?.name }}</span>
                </div>
                <span v-else style="color:var(--text-muted);font-size:0.8rem;">None</span>
              </td>
              <td>
                <div style="display:flex;gap:0.5rem;">
                  <button class="btn btn-sm btn-ghost" @click="openLinkModal(p)">Link Child</button>
                  <button class="btn btn-sm btn-ghost" @click="openEditModal(p)">Edit</button>
                  <button class="btn btn-sm btn-danger" @click="deleteParent(p.id)">Delete</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="pagination" v-if="pagination.last_page > 1">
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === 1" @click="loadParents(pagination.current_page - 1)">Prev</button>
        <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === pagination.last_page" @click="loadParents(pagination.current_page + 1)">Next</button>
      </div>
    </div>

    <!-- Add/Edit Modal -->
    <div class="modal-overlay" v-if="showModal" @click.self="showModal = false">
      <div class="modal" style="max-width: 520px;">
        <div class="modal-header">
          <h3>{{ editId ? 'Edit Parent' : 'Add Parent' }}</h3>
          <button class="modal-close" @click="showModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-grid-2">
            <div class="form-group" v-if="!editId">
              <label class="form-label">Full Name *</label>
              <input v-model="form.name" class="form-input" placeholder="Parent name" />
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
              <label class="form-label">Father Name</label>
              <input v-model="form.father_name" class="form-input" placeholder="Father's name" />
            </div>
            <div class="form-group">
              <label class="form-label">Father Phone</label>
              <input v-model="form.father_phone" class="form-input" placeholder="Father phone" />
            </div>
            <div class="form-group">
              <label class="form-label">Father Occupation</label>
              <input v-model="form.father_occupation" class="form-input" placeholder="Occupation" />
            </div>
            <div class="form-group">
              <label class="form-label">Mother Name</label>
              <input v-model="form.mother_name" class="form-input" placeholder="Mother's name" />
            </div>
            <div class="form-group">
              <label class="form-label">Mother Phone</label>
              <input v-model="form.mother_phone" class="form-input" placeholder="Mother phone" />
            </div>
            <div class="form-group" style="grid-column:1/-1">
              <label class="form-label">Address</label>
              <input v-model="form.address" class="form-input" placeholder="Address" />
            </div>
            <div class="form-group">
              <label class="form-label">City</label>
              <input v-model="form.city" class="form-input" placeholder="City" />
            </div>
            <div class="form-group">
              <label class="form-label">State</label>
              <input v-model="form.state" class="form-input" placeholder="State" />
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showModal = false">Cancel</button>
          <button class="btn btn-primary" :disabled="saving" @click="saveParent">{{ saving ? 'Saving…' : (editId ? 'Update' : 'Create') }}</button>
        </div>
      </div>
    </div>

    <!-- Link Child Modal -->
    <div class="modal-overlay" v-if="showLinkModal" @click.self="showLinkModal = false">
      <div class="modal" style="max-width: 400px;">
        <div class="modal-header">
          <h3>Link Student to {{ linkParent?.user?.name }}</h3>
          <button class="modal-close" @click="showLinkModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Student Admission Number / ID</label>
            <input v-model="linkStudentId" class="form-input" placeholder="Enter student ID" type="number" />
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showLinkModal = false">Cancel</button>
          <button class="btn btn-primary" :disabled="saving" @click="linkChild">Link Student</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { parentService } from '@/services/api'

const parents = ref<any[]>([])
const stats = ref<any>(null)
const loading = ref(false)
const saving = ref(false)
const search = ref('')
const pagination = reactive({ current_page: 1, last_page: 1 })
const showModal = ref(false)
const showLinkModal = ref(false)
const editId = ref<number | null>(null)
const linkParent = ref<any>(null)
const linkStudentId = ref('')

const form = reactive({
  name: '', email: '', phone: '',
  father_name: '', father_phone: '', father_occupation: '',
  mother_name: '', mother_phone: '',
  address: '', city: '', state: '',
})

async function loadParents(page = 1) {
  loading.value = true
  try {
    const res = await parentService.getAll({ search: search.value, page })
    parents.value = res.data.data
    Object.assign(pagination, res.data.pagination)
  } finally {
    loading.value = false
  }
}

async function loadStats() {
  try {
    const res = await parentService.getStats()
    stats.value = res.data.data
  } catch {}
}

function openAddModal() {
  editId.value = null
  Object.assign(form, { name: '', email: '', phone: '', father_name: '', father_phone: '', father_occupation: '', mother_name: '', mother_phone: '', address: '', city: '', state: '' })
  showModal.value = true
}

function openEditModal(p: any) {
  editId.value = p.id
  Object.assign(form, {
    name: p.user?.name, email: p.user?.email, phone: p.user?.phone,
    father_name: p.father_name, father_phone: p.father_phone, father_occupation: p.father_occupation,
    mother_name: p.mother_name, mother_phone: p.mother_phone,
    address: p.address, city: p.city, state: p.state,
  })
  showModal.value = true
}

function openLinkModal(p: any) {
  linkParent.value = p
  linkStudentId.value = ''
  showLinkModal.value = true
}

async function saveParent() {
  saving.value = true
  try {
    if (editId.value) {
      await parentService.update(editId.value, form)
    } else {
      await parentService.create(form)
    }
    showModal.value = false
    await loadParents()
    await loadStats()
  } catch (e: any) {
    alert(e.response?.data?.message || 'Error saving parent')
  } finally {
    saving.value = false
  }
}

async function deleteParent(id: number) {
  if (!confirm('Delete this parent? Their account will be removed.')) return
  await parentService.delete(id)
  await loadParents()
  await loadStats()
}

async function linkChild() {
  if (!linkStudentId.value || !linkParent.value) return
  saving.value = true
  try {
    await parentService.linkChild(linkParent.value.id, linkStudentId.value)
    showLinkModal.value = false
    await loadParents()
    alert('Student linked successfully.')
  } catch (e: any) {
    alert(e.response?.data?.message || 'Error linking student')
  } finally {
    saving.value = false
  }
}

onMounted(() => Promise.all([loadParents(), loadStats()]))
</script>

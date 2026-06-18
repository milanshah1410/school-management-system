<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Academic Years</h1>
        <p class="page-subtitle">Manage academic years and terms</p>
      </div>
      <button class="btn btn-primary" @click="openAdd">
        <PlusIcon width="18" height="18" /> Add Year
      </button>
    </div>

    <div class="card">
      <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
      <div v-else-if="years.length === 0" class="empty-state">No academic years found</div>
      <table v-else class="data-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Start Date</th>
            <th>End Date</th>
            <th>Status</th>
            <th>Current</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="year in years" :key="year.id">
            <td class="font-semibold">{{ year.name }}</td>
            <td>{{ year.start_date }}</td>
            <td>{{ year.end_date }}</td>
            <td><span class="badge" :class="year.is_active ? 'badge-success' : 'badge-gray'">{{ year.is_active ? 'Active' : 'Inactive' }}</span></td>
            <td><span class="badge badge-info" v-if="year.is_current">Current</span><span v-else class="text-gray text-sm">—</span></td>
            <td>
              <div class="flex gap-2">
                <button class="btn btn-secondary btn-sm" @click="openEdit(year)">Edit</button>
                <button v-if="!year.is_current" class="btn btn-secondary btn-sm" @click="setCurrent(year)">Set Current</button>
                <button class="btn btn-danger btn-sm" @click="confirmDelete(year)">Delete</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <Teleport to="body">
      <div class="modal-overlay" v-if="showModal" @click.self="showModal = false">
        <div class="modal">
          <div class="modal-header">
            <h3 class="modal-title">{{ editing ? 'Edit Academic Year' : 'Add Academic Year' }}</h3>
            <button class="close-btn" @click="showModal = false">×</button>
          </div>
          <form @submit.prevent="save">
            <div class="form-group">
              <label class="form-label">Name *</label>
              <input v-model="form.name" class="form-input" placeholder="e.g. 2024-2025" required />
            </div>
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">Start Date *</label>
                <input v-model="form.start_date" type="date" class="form-input" required />
              </div>
              <div class="form-group">
                <label class="form-label">End Date *</label>
                <input v-model="form.end_date" type="date" class="form-input" required />
              </div>
            </div>
            <div class="form-group">
              <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer;">
                <input type="checkbox" v-model="form.is_active" /> Active
              </label>
            </div>
            <div v-if="formError" class="error-alert">{{ formError }}</div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" @click="showModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Saving...' : 'Save' }}</button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { PlusIcon } from '@heroicons/vue/24/outline'
import { academicYearService } from '@/services/api'

const years = ref<any[]>([])
const loading = ref(false)
const showModal = ref(false)
const editing = ref<any>(null)
const saving = ref(false)
const formError = ref('')

const form = ref({ name: '', start_date: '', end_date: '', is_active: true })

async function loadYears() {
  loading.value = true
  try {
    const res = await academicYearService.getAll()
    years.value = res.data.data ?? []
  } finally {
    loading.value = false
  }
}

function openAdd() {
  editing.value = null
  form.value = { name: '', start_date: '', end_date: '', is_active: true }
  formError.value = ''
  showModal.value = true
}

function openEdit(year: any) {
  editing.value = year
  form.value = { name: year.name, start_date: year.start_date, end_date: year.end_date, is_active: year.is_active }
  formError.value = ''
  showModal.value = true
}

async function save() {
  saving.value = true
  formError.value = ''
  try {
    if (editing.value) {
      await academicYearService.update(editing.value.id, form.value)
    } else {
      await academicYearService.create(form.value)
    }
    showModal.value = false
    loadYears()
  } catch (e: any) {
    formError.value = e?.response?.data?.message ?? 'Failed to save'
  } finally {
    saving.value = false
  }
}

async function setCurrent(year: any) {
  await academicYearService.setCurrent(year.id)
  loadYears()
}

async function confirmDelete(year: any) {
  if (!confirm(`Delete academic year "${year.name}"?`)) return
  await academicYearService.delete(year.id)
  loadYears()
}

onMounted(loadYears)
</script>

<style scoped>
.loading-center { display: flex; justify-content: center; padding: 3rem; }
.empty-state { text-align: center; padding: 3rem; color: #94a3b8; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f1f5f9; }
.close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #94a3b8; line-height: 1; }
.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; margin-top: 0.75rem; }
</style>

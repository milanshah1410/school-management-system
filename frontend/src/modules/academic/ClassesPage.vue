<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Classes</h1>
        <p class="page-subtitle">Manage school classes and sections</p>
      </div>
      <button class="btn btn-primary" @click="openAdd">
        <PlusIcon width="18" height="18" /> Add Class
      </button>
    </div>

    <div class="card">
      <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
      <div v-else-if="classes.length === 0" class="empty-state">No classes found</div>
      <table v-else class="data-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Numeric Name</th>
            <th>Capacity</th>
            <th>Sections</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="cls in classes" :key="cls.id">
            <td class="font-semibold">{{ cls.name }}</td>
            <td>{{ cls.numeric_name ?? '—' }}</td>
            <td>{{ cls.capacity ?? '—' }}</td>
            <td>
              <div class="sections-list">
                <span v-for="sec in (cls.sections ?? [])" :key="sec.id" class="badge badge-info">{{ sec.name }}</span>
                <span v-if="!cls.sections?.length" class="text-gray text-sm">No sections</span>
              </div>
            </td>
            <td><span class="badge" :class="cls.is_active ? 'badge-success' : 'badge-gray'">{{ cls.is_active ? 'Active' : 'Inactive' }}</span></td>
            <td>
              <div class="flex gap-2">
                <button class="btn btn-secondary btn-sm" @click="openEdit(cls)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="confirmDelete(cls)">Delete</button>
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
            <h3 class="modal-title">{{ editing ? 'Edit Class' : 'Add Class' }}</h3>
            <button class="close-btn" @click="showModal = false">×</button>
          </div>
          <form @submit.prevent="save">
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">Name *</label>
                <input v-model="form.name" class="form-input" placeholder="e.g. Class 10" required />
              </div>
              <div class="form-group">
                <label class="form-label">Numeric Name</label>
                <input v-model="form.numeric_name" type="number" class="form-input" placeholder="10" />
              </div>
              <div class="form-group">
                <label class="form-label">Capacity</label>
                <input v-model="form.capacity" type="number" class="form-input" />
              </div>
              <div class="form-group">
                <label class="form-label">Order</label>
                <input v-model="form.order_sequence" type="number" class="form-input" />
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
import { classService } from '@/services/api'

const classes = ref<any[]>([])
const loading = ref(false)
const showModal = ref(false)
const editing = ref<any>(null)
const saving = ref(false)
const formError = ref('')

const form = ref({ name: '', numeric_name: '', capacity: '', order_sequence: '', is_active: true })

async function loadClasses() {
  loading.value = true
  try {
    const res = await classService.getAll()
    classes.value = res.data.data ?? []
  } finally {
    loading.value = false
  }
}

function openAdd() {
  editing.value = null
  form.value = { name: '', numeric_name: '', capacity: '', order_sequence: '', is_active: true }
  formError.value = ''
  showModal.value = true
}

function openEdit(cls: any) {
  editing.value = cls
  form.value = { name: cls.name, numeric_name: cls.numeric_name ?? '', capacity: cls.capacity ?? '', order_sequence: cls.order_sequence ?? '', is_active: cls.is_active }
  formError.value = ''
  showModal.value = true
}

async function save() {
  saving.value = true
  formError.value = ''
  try {
    if (editing.value) {
      await classService.update(editing.value.id, form.value)
    } else {
      await classService.create(form.value)
    }
    showModal.value = false
    loadClasses()
  } catch (e: any) {
    formError.value = e?.response?.data?.message ?? 'Failed to save'
  } finally {
    saving.value = false
  }
}

async function confirmDelete(cls: any) {
  if (!confirm(`Delete class "${cls.name}"?`)) return
  await classService.delete(cls.id)
  loadClasses()
}

onMounted(loadClasses)
</script>

<style scoped>
.loading-center { display: flex; justify-content: center; padding: 3rem; }
.empty-state { text-align: center; padding: 3rem; color: #94a3b8; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.sections-list { display: flex; flex-wrap: wrap; gap: 0.25rem; }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f1f5f9; }
.close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #94a3b8; line-height: 1; }
.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; margin-top: 0.75rem; }
</style>

<template>
  <div>
    <div class="page-header flex justify-between items-center">
      <div>
        <h1 class="page-title">Subjects</h1>
        <p class="page-subtitle">Manage subjects and subject groups</p>
      </div>
      <button class="btn btn-primary" @click="openAdd">
        <PlusIcon width="18" height="18" /> Add Subject
      </button>
    </div>

    <div class="card">
      <div v-if="loading" class="loading-center"><div class="spinner"></div></div>
      <div v-else-if="subjects.length === 0" class="empty-state">No subjects found</div>
      <table v-else class="data-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Code</th>
            <th>Type</th>
            <th>Pass Marks</th>
            <th>Full Marks</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="subject in subjects" :key="subject.id">
            <td class="font-semibold">{{ subject.name }}</td>
            <td>{{ subject.code }}</td>
            <td><span class="badge badge-info">{{ subject.type }}</span></td>
            <td>{{ subject.pass_marks ?? '—' }}</td>
            <td>{{ subject.full_marks ?? '—' }}</td>
            <td><span class="badge" :class="subject.is_active ? 'badge-success' : 'badge-gray'">{{ subject.is_active ? 'Active' : 'Inactive' }}</span></td>
            <td>
              <div class="flex gap-2">
                <button class="btn btn-secondary btn-sm" @click="openEdit(subject)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="confirmDelete(subject)">Delete</button>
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
            <h3 class="modal-title">{{ editing ? 'Edit Subject' : 'Add Subject' }}</h3>
            <button class="close-btn" @click="showModal = false">×</button>
          </div>
          <form @submit.prevent="save">
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">Name *</label>
                <input v-model="form.name" class="form-input" required />
              </div>
              <div class="form-group">
                <label class="form-label">Code *</label>
                <input v-model="form.code" class="form-input" required />
              </div>
              <div class="form-group">
                <label class="form-label">Type</label>
                <select v-model="form.type" class="form-select">
                  <option value="theory">Theory</option>
                  <option value="practical">Practical</option>
                  <option value="both">Both</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Full Marks</label>
                <input v-model="form.full_marks" type="number" class="form-input" />
              </div>
              <div class="form-group">
                <label class="form-label">Pass Marks</label>
                <input v-model="form.pass_marks" type="number" class="form-input" />
              </div>
              <div class="form-group">
                <label class="form-label">Credit Hours</label>
                <input v-model="form.credit_hours" type="number" class="form-input" />
              </div>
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
import { subjectService } from '@/services/api'

const subjects = ref<any[]>([])
const loading = ref(false)
const showModal = ref(false)
const editing = ref<any>(null)
const saving = ref(false)
const formError = ref('')

const form = ref({ name: '', code: '', type: 'theory', full_marks: '', pass_marks: '', credit_hours: '' })

async function loadSubjects() {
  loading.value = true
  try {
    const res = await subjectService.getAll()
    subjects.value = res.data.data ?? []
  } finally {
    loading.value = false
  }
}

function openAdd() {
  editing.value = null
  form.value = { name: '', code: '', type: 'theory', full_marks: '', pass_marks: '', credit_hours: '' }
  formError.value = ''
  showModal.value = true
}

function openEdit(subject: any) {
  editing.value = subject
  form.value = { name: subject.name, code: subject.code, type: subject.type, full_marks: subject.full_marks ?? '', pass_marks: subject.pass_marks ?? '', credit_hours: subject.credit_hours ?? '' }
  formError.value = ''
  showModal.value = true
}

async function save() {
  saving.value = true
  formError.value = ''
  try {
    if (editing.value) {
      await subjectService.update(editing.value.id, form.value)
    } else {
      await subjectService.create(form.value)
    }
    showModal.value = false
    loadSubjects()
  } catch (e: any) {
    formError.value = e?.response?.data?.message ?? 'Failed to save'
  } finally {
    saving.value = false
  }
}

async function confirmDelete(subject: any) {
  if (!confirm(`Delete subject "${subject.name}"?`)) return
  await subjectService.delete(subject.id)
  loadSubjects()
}

onMounted(loadSubjects)
</script>

<style scoped>
.loading-center { display: flex; justify-content: center; padding: 3rem; }
.empty-state { text-align: center; padding: 3rem; color: #94a3b8; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #f1f5f9; }
.close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #94a3b8; line-height: 1; }
.error-alert { background: #fee2e2; border: 1px solid #fecaca; color: #dc2626; border-radius: 8px; padding: 0.75rem 1rem; font-size: 0.875rem; margin-top: 0.75rem; }
</style>

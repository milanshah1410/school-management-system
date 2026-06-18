<template>
  <div class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Documents</h1>
        <p class="page-subtitle">Manage student and teacher documents</p>
      </div>
      <button class="btn btn-primary" @click="openAddModal">+ Add Document</button>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 1.5rem;" v-if="stats">
      <div class="stat-card">
        <div class="stat-value">{{ stats.total }}</div>
        <div class="stat-label">Total Documents</div>
      </div>
      <div class="stat-card" v-for="(count, cat) in stats.by_category" :key="cat">
        <div class="stat-value">{{ count }}</div>
        <div class="stat-label">{{ String(cat).replace(/_/g, ' ') }}</div>
      </div>
    </div>

    <!-- Filters -->
    <div class="card" style="margin-bottom: 1rem;">
      <div class="card-body" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;padding:0.75rem 1rem;">
        <div class="form-group" style="margin:0;">
          <label class="form-label" style="font-size:0.8rem;">Category</label>
          <select v-model="filters.category" class="form-input" style="width:140px;" @change="() => loadDocs()">
            <option value="">All</option>
            <option value="id_proof">ID Proof</option>
            <option value="academic">Academic</option>
            <option value="medical">Medical</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="form-group" style="margin:0;">
          <label class="form-label" style="font-size:0.8rem;">Type</label>
          <select v-model="filters.documentable_type" class="form-input" style="width:140px;" @change="() => loadDocs()">
            <option value="">All</option>
            <option value="student">Student</option>
            <option value="teacher">Teacher</option>
            <option value="staff">Staff</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Title</th>
              <th>Category</th>
              <th>Type</th>
              <th>File</th>
              <th>Uploaded By</th>
              <th>Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading"><td colspan="7" class="text-center" style="padding:2rem;">Loading...</td></tr>
            <tr v-else-if="!docs.length"><td colspan="7" class="text-center" style="padding:2rem;color:var(--text-muted);">No documents found</td></tr>
            <tr v-for="d in docs" :key="d.id">
              <td><div style="font-weight:500;">{{ d.title }}</div></td>
              <td><span class="badge badge-secondary">{{ d.category }}</span></td>
              <td style="font-size:0.8rem;">{{ shortType(d.documentable_type) }} #{{ d.documentable_id }}</td>
              <td style="font-size:0.8rem;">{{ d.file_name }}</td>
              <td style="font-size:0.8rem;">{{ d.uploaded_by_user?.name || '—' }}</td>
              <td style="font-size:0.8rem;">{{ formatDate(d.created_at) }}</td>
              <td>
                <button class="btn btn-sm btn-danger" @click="deleteDoc(d.id)">Delete</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="pagination" v-if="pagination.last_page > 1">
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === 1" @click="loadDocs(pagination.current_page - 1)">Prev</button>
        <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
        <button class="btn btn-sm btn-ghost" :disabled="pagination.current_page === pagination.last_page" @click="loadDocs(pagination.current_page + 1)">Next</button>
      </div>
    </div>

    <!-- Add Modal -->
    <div class="modal-overlay" v-if="showModal" @click.self="showModal = false">
      <div class="modal" style="max-width: 480px;">
        <div class="modal-header">
          <h3>Add Document</h3>
          <button class="modal-close" @click="showModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label class="form-label">Title *</label>
            <input v-model="form.title" class="form-input" placeholder="Document title" />
          </div>
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label">For *</label>
              <select v-model="form.documentable_type" class="form-input">
                <option value="student">Student</option>
                <option value="teacher">Teacher</option>
                <option value="staff">Staff</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">ID *</label>
              <input v-model="form.documentable_id" class="form-input" type="number" placeholder="Person ID" />
            </div>
            <div class="form-group">
              <label class="form-label">Category</label>
              <select v-model="form.category" class="form-input">
                <option value="id_proof">ID Proof</option>
                <option value="academic">Academic</option>
                <option value="medical">Medical</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">File Name *</label>
              <input v-model="form.file_name" class="form-input" placeholder="document.pdf" />
            </div>
            <div class="form-group" style="grid-column:1/-1">
              <label class="form-label">File Path / URL *</label>
              <input v-model="form.file_path" class="form-input" placeholder="/uploads/documents/..." />
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showModal = false">Cancel</button>
          <button class="btn btn-primary" :disabled="saving" @click="saveDoc">{{ saving ? 'Saving…' : 'Save' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { documentService } from '@/services/api'

const docs = ref<any[]>([])
const stats = ref<any>(null)
const loading = ref(false)
const saving = ref(false)
const showModal = ref(false)
const pagination = reactive({ current_page: 1, last_page: 1 })
const filters = reactive({ category: '', documentable_type: '' })

const form = reactive({
  title: '', file_name: '', file_path: '',
  documentable_type: 'student', documentable_id: '',
  category: 'other',
})

async function loadDocs(page = 1) {
  loading.value = true
  try {
    const res = await documentService.getAll({ ...filters, page })
    docs.value = res.data.data
    Object.assign(pagination, res.data.pagination)
  } finally {
    loading.value = false
  }
}

async function loadStats() {
  try {
    const res = await documentService.getStats()
    stats.value = res.data.data
  } catch {}
}

function openAddModal() {
  Object.assign(form, { title: '', file_name: '', file_path: '', documentable_type: 'student', documentable_id: '', category: 'other' })
  showModal.value = true
}

async function saveDoc() {
  saving.value = true
  try {
    await documentService.create(form)
    showModal.value = false
    await loadDocs()
    await loadStats()
  } catch (e: any) {
    alert(e.response?.data?.message || 'Error saving document')
  } finally {
    saving.value = false
  }
}

async function deleteDoc(id: number) {
  if (!confirm('Delete this document?')) return
  await documentService.delete(id)
  await loadDocs()
  await loadStats()
}

function shortType(t: string) {
  if (!t) return '—'
  return t.split('\\').pop() || t
}

function formatDate(dt: string) {
  if (!dt) return ''
  return new Date(dt).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })
}

onMounted(() => Promise.all([loadDocs(), loadStats()]))
</script>
